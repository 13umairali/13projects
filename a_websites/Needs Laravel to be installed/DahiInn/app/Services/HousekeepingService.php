<?php
// Dahiinn P3.S1 ID-0005 LOCKED R3

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Housekeeping & Laundry.
 *
 *  - Room status: dirty -> clean -> inspected. "Inspected" needs a clean room (and a supervisor). A room that is out of order or out of
 *    service comes back only as DIRTY (it must be cleaned first). Out of order / out of service needs a reason and an EMPTY room.
 *    Rooms out of order or out of service are not sold (the inventory of 2.1 already leaves them out).
 *  - Tasks: open -> in progress -> done (or cancelled). Finishing a cleaning task makes a dirty room clean.
 *  - Inspection: a pass makes a clean room "inspected"; a fail makes it dirty again and opens a high-priority cleaning task.
 *  - Minibar: consumption is charged to the folio of the guest who is in the room (window A, category minibar).
 *  - Laundry: received -> in process -> ready -> delivered. A guest order with an amount is charged to the guest folio when delivered, once.
 */
class HousekeepingService
{
    public const STATUSES = ['clean', 'dirty', 'inspected', 'out_of_order', 'out_of_service'];
    public const OUT = ['out_of_order', 'out_of_service'];
    public const LAUNDRY_FLOW = ['received', 'in_process', 'ready', 'delivered'];

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    private function make(string $register, string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        $rec->property_id = $propertyId;
        $rec->save();
        app(AuditService::class)->log('record.created', $rec, ['register' => $register, 'fields' => array_keys($data)], app(TenantContext::class)->accountId(), $propertyId);
        app(RecordService::class)->flushCache();
        return $rec;
    }

    private function touch(Record $rec, array $changes, string $register, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => $register, 'fields' => array_keys($changes), 'action' => $action], app(TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    /** The in-house reservation that uses this room now, or null. */
    public function occupant(string $roomId): ?Record
    {
        return Record::query()->where('register', 'reservations')->where('data->status', 'checked_in')->where('data->room', $roomId)->first();
    }

    /* ------------------------------ room status board ------------------------------ */

    /** @return array{rows:array,counts:array} every room with its status, guest and open task */
    public function board(?string $only = null): array
    {
        $guests = [];
        foreach (Record::query()->where('register', 'reservations')->where('data->status', 'checked_in')->get(['data']) as $r) {
            if (!empty($r->data['room'])) {
                $guests[(string) $r->data['room']] = ['guest' => (string) ($r->data['guest_name'] ?? ''), 'out' => (string) ($r->data['check_out'] ?? '')];
            }
        }
        $tasks = [];
        foreach (Record::query()->where('register', 'hk_tasks')->whereIn('data->status', ['open', 'in_progress'])->get(['data']) as $t) {
            $tasks[(string) ($t->data['room'] ?? '')] = true;
        }
        $records = app(RecordService::class);
        $counts = array_fill_keys(self::STATUSES, 0);
        $rows = [];
        foreach (Record::query()->where('register', 'rooms')->orderBy('title')->limit(1000)->get() as $room) {
            $d = (array) $room->data;
            $st = (string) ($d['status'] ?? 'clean');
            $counts[$st] = ($counts[$st] ?? 0) + 1;
            if ($only !== null && $only !== '' && $st !== $only) {
                continue;
            }
            $g = $guests[(string) $room->id] ?? null;
            $rows[] = [
                'id' => (string) $room->id, 'number' => (string) $room->title, 'floor' => (string) ($d['floor'] ?? ''),
                'type' => $records->titleOf('room_types', $d['room_type'] ?? null), 'status' => $st, 'note' => (string) ($d['hk_note'] ?? ''),
                'occupied' => $g !== null, 'guest' => $g['guest'] ?? '', 'out' => $g['out'] ?? '', 'task' => isset($tasks[(string) $room->id]),
            ];
        }
        return ['rows' => $rows, 'counts' => $counts];
    }

    /** The statuses a room can be changed to from where it is now. */
    public function targets(string $status, bool $occupied, bool $canApprove): array
    {
        if (in_array($status, self::OUT, true)) {
            return ['dirty'];
        }
        $to = $status === 'dirty' ? ['clean'] : ['dirty'];
        if ($status === 'clean' && $canApprove) {
            $to[] = 'inspected';
        }
        if ($status === 'inspected') {
            $to = ['dirty', 'clean'];
        }
        if (!$occupied) {
            $to[] = 'out_of_order';
            $to[] = 'out_of_service';
        }
        return array_values(array_unique($to));
    }

    public function setStatus(Record $room, string $to, ?string $note = null, ?User $by = null): void
    {
        $from = (string) ($room->data['status'] ?? 'clean');
        if (!in_array($to, self::STATUSES, true)) {
            $this->fail('Choose a room status.');
        }
        if ($from === $to) {
            $this->fail('Room ' . $room->title . ' is already ' . str_replace('_', ' ', $to) . '.');
        }
        if (in_array($from, self::OUT, true) && $to !== 'dirty') {
            $this->fail('A room that is ' . str_replace('_', ' ', $from) . ' comes back as dirty: it must be cleaned first.');
        }
        if ($to === 'inspected' && $from !== 'clean') {
            $this->fail('Clean the room first: only a clean room can be inspected.');
        }
        if (in_array($to, self::OUT, true)) {
            if (trim((string) $note) === '') {
                $this->fail('Write the reason why the room is ' . str_replace('_', ' ', $to) . '.');
            }
            $g = $this->occupant((string) $room->id);
            if ($g) {
                $this->fail('A guest is in room ' . $room->title . ' (' . ($g->data['guest_name'] ?? '') . '): move the guest first.');
            }
        }
        $this->touch($room, ['status' => $to, 'hk_note' => in_array($to, self::OUT, true) ? mb_substr(trim((string) $note), 0, 190) : '', 'hk_changed_on' => $this->today($by)], 'rooms', 'housekeeping');
    }

    /* ------------------------------ tasks ------------------------------ */

    /** One cleaning task for every dirty room that has none open. @return int tasks made */
    public function generateTasks(?User $by = null): int
    {
        $propertyId = app(ReservationService::class)->propertyFor(null);
        $made = 0;
        $open = [];
        foreach (Record::query()->where('register', 'hk_tasks')->where('property_id', $propertyId)->whereIn('data->status', ['open', 'in_progress'])->get(['data']) as $t) {
            $open[(string) ($t->data['room'] ?? '')] = true;
        }
        foreach (Record::query()->where('register', 'rooms')->where('property_id', $propertyId)->where('data->status', 'dirty')->orderBy('title')->get() as $room) {
            if (isset($open[(string) $room->id])) {
                continue;
            }
            $this->newTask($room, 'cleaning', 'normal', 'Dirty room', $by);
            $made++;
        }
        return $made;
    }

    private function newTask(Record $room, string $type, string $priority, string $notes, ?User $by): Record
    {
        return $this->make('hk_tasks', (string) $room->property_id, [
            'room' => (string) $room->id, 'task_type' => $type, 'priority' => $priority, 'due' => $this->today($by), 'notes' => $notes, 'status' => 'open',
        ], 'Room ' . $room->title . ' - ' . $type);
    }

    public function prepareTask(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['status'] = 'open';
            if (empty($data['due'])) {
                $data['due'] = $this->today($by);
            }
        }
        return $data;
    }

    public function taskStart(Record $task): void
    {
        if (($task->data['status'] ?? '') !== 'open') {
            $this->fail('Only an open task can be started.');
        }
        $this->touch($task, ['status' => 'in_progress'], 'hk_tasks', 'start');
    }

    public function taskDone(Record $task, ?User $by = null): void
    {
        if (!in_array($task->data['status'] ?? '', ['open', 'in_progress'], true)) {
            $this->fail('This task is ' . str_replace('_', ' ', (string) ($task->data['status'] ?? '')) . ': it cannot be finished.');
        }
        DB::transaction(function () use ($task, $by) {
            $this->touch($task, ['status' => 'done', 'completed_at' => app(FrontDeskService::class)->stamp($by)], 'hk_tasks', 'done');
            if (in_array($task->data['task_type'] ?? '', ['cleaning', 'deep_clean'], true)) {
                $room = Record::query()->where('register', 'rooms')->find($task->data['room'] ?? '');
                if ($room && ($room->data['status'] ?? '') === 'dirty') {
                    $this->setStatus($room, 'clean', null, $by);
                }
            }
        });
    }

    public function taskCancel(Record $task): void
    {
        if (!in_array($task->data['status'] ?? '', ['open', 'in_progress'], true)) {
            $this->fail('This task is ' . str_replace('_', ' ', (string) ($task->data['status'] ?? '')) . ': it cannot be cancelled.');
        }
        $this->touch($task, ['status' => 'cancelled'], 'hk_tasks', 'cancel');
    }

    /* ------------------------------ inspections ------------------------------ */

    public function checkInspection(array $clean, ?Record $ignore): void
    {
        if ($ignore) {
            return;
        }
        $room = Record::query()->where('register', 'rooms')->find($clean['room'] ?? '');
        if (!$room || !in_array($room->data['status'] ?? '', ['clean', 'inspected'], true)) {
            throw ValidationException::withMessages(['room' => 'Clean the room first: only a clean room can be inspected.']);
        }
        if (($clean['result'] ?? '') === 'fail' && trim((string) ($clean['notes'] ?? '')) === '') {
            throw ValidationException::withMessages(['notes' => 'Write what failed in the notes.']);
        }
    }

    /** A new inspection: the inspector is the signed-in person; a pass inspects the room, a fail makes it dirty with a new cleaning task. */
    public function prepareInspection(array $data, ?Record $rec, User $by): array
    {
        if ($rec !== null) {
            return $data;
        }
        $data['inspector'] = (string) ($by->name ?? $by->user_code ?? '');
        $room = Record::query()->where('register', 'rooms')->find($data['room'] ?? '');
        if ($room) {
            if (($data['result'] ?? '') === 'pass' && ($room->data['status'] ?? '') === 'clean') {
                $this->setStatus($room, 'inspected', null, $by);
            } elseif (($data['result'] ?? '') === 'fail') {
                $this->setStatus($room, 'dirty', null, $by);
                $this->newTask($room, 'cleaning', 'high', 'Failed inspection: ' . mb_substr((string) ($data['notes'] ?? ''), 0, 120), $by);
            }
        }
        return $data;
    }

    /* ------------------------------ lost and found ------------------------------ */

    public function checkLost(array $clean, ?Record $ignore): void
    {
        if (($clean['status'] ?? '') === 'claimed') {
            if (trim((string) ($clean['claimed_by'] ?? '')) === '') {
                throw ValidationException::withMessages(['claimed_by' => 'Write who took the item.']);
            }
            if (empty($clean['claimed_on'])) {
                throw ValidationException::withMessages(['claimed_on' => 'Write the date the item was taken.']);
            }
        }
    }

    /* ------------------------------ minibar ------------------------------ */

    public function postMinibar(Record $room, Record $item, int $qty, ?User $by = null): Record
    {
        if ($qty < 1 || $qty > 50) {
            $this->fail('The quantity must be between 1 and 50.');
        }
        if (($item->data['active'] ?? true) === false) {
            $this->fail('This minibar item is not active.');
        }
        $res = $this->occupant((string) $room->id);
        if (!$res) {
            $this->fail('No guest is in room ' . $room->title . ': nothing can be charged.');
        }
        $price = (int) ($item->data['price'] ?? 0);
        if ($price <= 0) {
            $this->fail('This item has no price.');
        }
        $bill = app(BillingService::class);
        return DB::transaction(function () use ($room, $item, $qty, $res, $price, $bill, $by) {
            $folio = $bill->folioFor($res);
            $bill->postCharge($folio, 'A', 'Minibar: ' . $item->title . ' x ' . $qty . ' (room ' . $room->title . ')', 'minibar', $price * $qty, null, $by);
            return $this->make('minibar_log', (string) $room->property_id, [
                'room' => (string) $room->id, 'item' => (string) $item->id, 'quantity' => $qty, 'amount' => $price * $qty,
                'date' => $this->today($by), 'guest' => (string) ($res->data['guest_name'] ?? ''),
            ], 'Room ' . $room->title . ' - ' . $item->title . ' x ' . $qty);
        });
    }

    /* ------------------------------ laundry ------------------------------ */

    public function checkLaundry(array $clean, ?Record $ignore): void
    {
        if (($clean['kind'] ?? '') === 'guest' && empty($clean['room'])) {
            throw ValidationException::withMessages(['room' => 'A guest order needs the room of the guest.']);
        }
        if (($clean['kind'] ?? '') === 'house' && !empty($clean['amount']) && (float) $clean['amount'] > 0) {
            throw ValidationException::withMessages(['amount' => 'House laundry is not charged: leave the amount empty.']);
        }
    }

    public function prepareLaundry(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['status'] = 'received';
            $data['charged'] = false;
        }
        return $data;
    }

    /** @return string a sentence about what happened to the money */
    public function laundryAdvance(Record $order, ?User $by = null): string
    {
        $i = array_search($order->data['status'] ?? '', self::LAUNDRY_FLOW, true);
        if ($i === false || $i >= count(self::LAUNDRY_FLOW) - 1) {
            $this->fail('This order is already delivered.');
        }
        $next = self::LAUNDRY_FLOW[$i + 1];
        $msg = '';
        DB::transaction(function () use ($order, $next, $by, &$msg) {
            $changes = ['status' => $next];
            if ($next === 'delivered' && ($order->data['kind'] ?? '') === 'guest' && (int) ($order->data['amount'] ?? 0) > 0 && empty($order->data['charged'])) {
                $res = $this->occupant((string) ($order->data['room'] ?? ''));
                if ($res) {
                    $bill = app(BillingService::class);
                    $bill->postCharge($bill->folioFor($res), 'A', 'Laundry (' . ($order->data['pieces'] ?? '?') . ' pieces)', 'laundry', (int) $order->data['amount'], null, $by);
                    $changes['charged'] = true;
                    $msg = ' The amount is charged to the guest folio.';
                } else {
                    $msg = ' No guest is in the room now, so nothing was charged: post it by hand on the folio if needed.';
                }
            }
            $this->touch($order, $changes, 'laundry_orders', 'advance');
        });
        return 'Now: ' . str_replace('_', ' ', $next) . '.' . $msg;
    }

    /** Linen items whose clean stock is below the par level. */
    public function belowPar(): int
    {
        return Record::query()->where('register', 'linen_stock')->get(['data'])->filter(fn ($r) => (int) ($r->data['in_stock'] ?? 0) < (int) ($r->data['par_level'] ?? 0))->count();
    }
}
