<?php
// Dahiinn P3.S1 ID-0006 LOCKED R3

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\HousekeepingService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Pages and buttons of Housekeeping & Laundry: the room status board, creating and finishing tasks, the minibar and the laundry steps.
 * Changing a room to "inspected" needs "approve" (a supervisor); everything else on these pages needs "edit" (the housekeeper has it).
 */
class HousekeepingController extends Controller
{
    public function __construct(private HousekeepingService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'housekeeping', 'housekeeping.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_housekeeping', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function can(string $action): bool
    {
        return app(PermissionService::class)->can(Auth::user(), 'mod_housekeeping', $action);
    }

    public function board(Request $r)
    {
        $this->gate('room_status_board', 'view');
        $only = (string) $r->query('status', '');
        $only = in_array($only, HousekeepingService::STATUSES, true) ? $only : '';
        $b = $this->svc->board($only);
        $approve = $this->can('approve');
        foreach ($b['rows'] as &$row) {
            $row['targets'] = $this->svc->targets($row['status'], $row['occupied'], $approve);
        }
        unset($row);
        return view('housekeeping.board', ['rows' => $b['rows'], 'counts' => $b['counts'], 'only' => $only, 'canEdit' => $this->can('edit'), 'canAdd' => $this->can('add')]);
    }

    public function status(Request $r, string $id)
    {
        $this->gate('room_status_board', 'edit');
        $in = $r->validate(['to' => 'required|in:clean,dirty,inspected,out_of_order,out_of_service', 'note' => 'nullable|string|max:190']);
        if ($in['to'] === 'inspected' && !$this->can('approve')) {
            abort(403, 'Only a supervisor may mark a room as inspected.');
        }
        $room = Record::query()->where('register', 'rooms')->findOrFail($id);
        try {
            $this->svc->setStatus($room, $in['to'], $in['note'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('housekeeping.board')->with('warn', $e->getMessage());
        }
        return redirect()->route('housekeeping.board')->with('ok', 'Room ' . $room->title . ' is now ' . str_replace('_', ' ', $in['to']) . '.');
    }

    public function generate()
    {
        $this->gate('task_assignment', 'add');
        try {
            $n = $this->svc->generateTasks(Auth::user());
        } catch (ValidationException $e) {
            return redirect()->route('housekeeping.board')->with('warn', collect($e->errors())->flatten()->first());
        }
        return redirect()->route('housekeeping.board')->with('ok', $n . ' cleaning task(s) made for dirty rooms.');
    }

    private function task(string $id): Record
    {
        return Record::query()->where('register', 'hk_tasks')->findOrFail($id);
    }

    private function backToTask(Record $t, string $ok, ?\Closure $fn)
    {
        $go = redirect()->route('records.show', ['register' => 'hk_tasks', 'id' => $t->id]);
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', $ok);
    }

    public function taskStart(string $id)
    {
        $this->gate('task_assignment', 'edit');
        $t = $this->task($id);
        return $this->backToTask($t, 'The task is started.', fn () => $this->svc->taskStart($t));
    }

    public function taskDone(string $id)
    {
        $this->gate('task_assignment', 'edit');
        $t = $this->task($id);
        return $this->backToTask($t, 'The task is finished. A dirty room is now clean.', fn () => $this->svc->taskDone($t, Auth::user()));
    }

    public function taskCancel(string $id)
    {
        $this->gate('task_assignment', 'edit');
        $t = $this->task($id);
        return $this->backToTask($t, 'The task is cancelled.', fn () => $this->svc->taskCancel($t));
    }

    public function minibar()
    {
        $this->gate('minibar', 'view');
        $ready = true;
        $rooms = [];
        foreach (Record::query()->where('register', 'reservations')->where('data->status', 'checked_in')->get(['data']) as $res) {
            if (!empty($res->data['room'])) {
                $rooms[(string) $res->data['room']] = $this->records->titleOf('rooms', $res->data['room']) . ' - ' . ($res->data['guest_name'] ?? '');
            }
        }
        asort($rooms);
        $items = Record::query()->where('register', 'minibar_items')->orderBy('title')->get()->filter(fn ($i) => ($i->data['active'] ?? true) !== false);
        $log = Record::query()->where('register', 'minibar_log')->orderByDesc('created_at')->limit(20)->get();
        return view('housekeeping.minibar', [
            'rooms' => $rooms, 'items' => $items, 'log' => $log, 'currency' => $this->records->currency(), 'canAdd' => $this->can('add'),
        ]);
    }

    public function minibarPost(Request $r)
    {
        $this->gate('minibar', 'add');
        $in = $r->validate(['room' => 'required|string', 'item' => 'required|string', 'quantity' => 'required|integer|min:1|max:50']);
        $room = Record::query()->where('register', 'rooms')->find($in['room']);
        $item = Record::query()->where('register', 'minibar_items')->find($in['item']);
        if (!$room || !$item) {
            return redirect()->route('housekeeping.minibar')->with('warn', 'Choose a room and an item.');
        }
        try {
            $this->svc->postMinibar($room, $item, (int) $in['quantity'], Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('housekeeping.minibar')->with('warn', $e->getMessage());
        }
        return redirect()->route('housekeeping.minibar')->with('ok', 'Charged to the guest folio of room ' . $room->title . '.');
    }

    public function laundryAdvance(string $id)
    {
        $this->gate('laundry', 'edit');
        $o = Record::query()->where('register', 'laundry_orders')->findOrFail($id);
        $go = redirect()->route('records.show', ['register' => 'laundry_orders', 'id' => $o->id]);
        try {
            $msg = $this->svc->laundryAdvance($o, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', $msg);
    }
}
