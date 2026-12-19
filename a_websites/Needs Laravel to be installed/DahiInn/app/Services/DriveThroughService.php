<?php
// Dahiinn P11.S1 ID-0020 LOCKED R2
// Dahiinn P11.S1 ID-0040 LOCKED R1 (Kitchen: Drive-Through tickets, stages, window hand-over, report)

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Drive-Through. Every car is an ordinary take-away order of Kitchen & Restaurant (so the menu, the kitchen display, stock, recipes and food cost all work as before),
 * plus a ticket (D-001, D-002 ... restarting each day) that remembers the lane, the car, the times and where the car is:
 *   ordering -> preparing -> ready -> handed over   (or: car left)
 * The stage is read from the order, never typed. The window staff press "Hand over and pay": the ready dishes are served and the order is paid in one step.
 */
class DriveThroughService
{
    public const MAX_LANES = 3;
    public const DEFAULT_TARGET = 300;
    public const MIN_TARGET = 60;
    public const MAX_TARGET = 1800;
    public const MAX_ACTIVE = 60;
    public const MANAGE_RANK = 70;
    public const STAGES = ['ordering' => 'Ordering', 'preparing' => 'Preparing', 'ready' => 'Ready', 'handed' => 'Handed over', 'left' => 'Car left'];

    private function ctx(): TenantContext
    {
        return app(TenantContext::class);
    }

    public function allowed(?User $u): bool
    {
        if (!$u || !$this->ctx()->accountId()) {
            return false;
        }
        return app(FeatureService::class)->denial($u, 'kitchen', 'kitchen.drive_through') === null
            && app(PermissionService::class)->can($u, 'mod_kitchen', 'view');
    }

    public function mayWork(?User $u): bool
    {
        return $this->allowed($u) && app(PermissionService::class)->can($u, 'mod_kitchen', 'add');
    }

    public function mayManage(?User $u): bool
    {
        return $this->allowed($u) && (int) $u->rank >= self::MANAGE_RANK;
    }

    private function propertyId(): ?string
    {
        $p = $this->ctx()->propertyId();
        return is_string($p) && $p !== '' ? $p : null;
    }

    private function tidy($s, int $max): string
    {
        $s = strip_tags((string) $s);
        $s = preg_replace('/[\x00-\x1F]+/', ' ', $s) ?? $s;
        $s = preg_replace('/\s+/', ' ', $s) ?? $s;
        return trim(mb_substr($s, 0, $max));
    }

    public function settings(string $propertyId): array
    {
        $r = DB::table('drive_settings')->where('property_id', $propertyId)->first();
        return $r ? ['lanes' => (int) $r->lanes, 'target_seconds' => (int) $r->target_seconds] : ['lanes' => 1, 'target_seconds' => self::DEFAULT_TARGET];
    }

    /** @return array{ok:bool,error?:string} */
    public function saveSettings(User $u, $lanes, $target): array
    {
        $prop = $this->propertyId();
        if (!$this->mayManage($u) || !$prop) {
            return ['ok' => false, 'error' => 'Only an owner can change the lanes, and a property must be chosen (top bar).'];
        }
        $lanes = (int) $lanes;
        $target = (int) $target;
        if ($lanes < 1 || $lanes > self::MAX_LANES) {
            return ['ok' => false, 'error' => 'Use 1 to ' . self::MAX_LANES . ' lanes.'];
        }
        if ($target < self::MIN_TARGET || $target > self::MAX_TARGET) {
            return ['ok' => false, 'error' => 'The target time must be between ' . self::MIN_TARGET . ' and ' . self::MAX_TARGET . ' seconds.'];
        }
        $now = gmdate('Y-m-d H:i:s');
        $has = DB::table('drive_settings')->where('property_id', $prop)->exists();
        if ($has) {
            DB::table('drive_settings')->where('property_id', $prop)->update(['lanes' => $lanes, 'target_seconds' => $target, 'updated_at' => $now]);
        } else {
            DB::table('drive_settings')->insert(['property_id' => $prop, 'hotel_account_id' => (string) $this->ctx()->accountId(), 'lanes' => $lanes, 'target_seconds' => $target, 'created_at' => $now, 'updated_at' => $now]);
        }
        app(AuditService::class)->log('drive.settings', null, ['lanes' => $lanes, 'target' => $target], (string) $this->ctx()->accountId(), $prop);
        return ['ok' => true];
    }

    private function order(string $id): ?Record
    {
        return Record::query()->where('register', 'rest_orders')->find($id);
    }

    /** A new car: the take-away order and its ticket. @return array{ok:bool,error?:string,order_id?:string,ticket?:string} */
    public function openTicket(User $u, $lane, $car, $plate, $name): array
    {
        $prop = $this->propertyId();
        if (!$this->mayWork($u) || !$prop) {
            return ['ok' => false, 'error' => 'A property must be chosen (top bar), and you need permission to add orders.'];
        }
        $set = $this->settings($prop);
        $lane = (int) $lane;
        if ($lane < 1 || $lane > $set['lanes']) {
            return ['ok' => false, 'error' => 'Choose a lane from 1 to ' . $set['lanes'] . '.'];
        }
        if (DB::table('drive_tickets')->where('property_id', $prop)->where('status', 'active')->count() >= self::MAX_ACTIVE) {
            return ['ok' => false, 'error' => 'There are already ' . self::MAX_ACTIVE . ' cars waiting. Hand over or close some first.'];
        }
        $date = app(FrontDeskService::class)->today($u);
        $acc = (string) $this->ctx()->accountId();
        $car = $this->tidy($car, 60);
        $plate = mb_strtoupper($this->tidy($plate, 20));
        $name = $this->tidy($name, 60);
        for ($try = 0; $try < 4; $try++) {
            $seq = (int) DB::table('drive_tickets')->where('property_id', $prop)->where('business_date', $date)->max('seq') + 1;
            $no = 'D-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            try {
                $order = app(KitchenService::class)->openOrder('take_away', ['customer' => 'DRIVE-THRU ' . $no . ' L' . $lane . ($name !== '' ? ' ' . $name : '')], $u);
            } catch (\InvalidArgumentException $e) {
                return ['ok' => false, 'error' => $e->getMessage()];
            }
            $now = gmdate('Y-m-d H:i:s');
            try {
                DB::table('drive_tickets')->insert([
                    'id' => (string) Str::uuid(), 'hotel_account_id' => $acc, 'property_id' => (string) $order->property_id, 'order_id' => (string) $order->id, 'business_date' => $date,
                    'seq' => $seq, 'ticket_no' => $no, 'lane' => $lane, 'car' => $car, 'plate' => $plate, 'customer' => $name, 'status' => 'active',
                    'created_by' => (string) ($u->name ?? $u->user_code ?? ''), 'created_at' => $now, 'updated_at' => $now,
                ]);
            } catch (\Throwable $e) {
                try {
                    app(KitchenService::class)->cancelOrder($order->refresh());
                } catch (\Throwable $e2) {
                }
                continue;
            }
            app(AuditService::class)->log('drive.ticket.opened', null, ['ticket' => $no, 'lane' => $lane], $acc, (string) $order->property_id);
            return ['ok' => true, 'order_id' => (string) $order->id, 'ticket' => $no];
        }
        return ['ok' => false, 'error' => 'The ticket could not be made. Try again.'];
    }

    private function seconds(?string $from, ?string $to = null): int
    {
        if (!$from) {
            return 0;
        }
        $a = strtotime($from . ' UTC');
        $b = $to ? strtotime($to . ' UTC') : time();
        return max(0, (int) ($b - $a));
    }

    /** The stage of an active ticket, read from its order. */
    private function stageOf(object $t, ?Record $order, array $lines): string
    {
        if ($t->status === 'handed') {
            return 'handed';
        }
        if ($t->status === 'left') {
            return 'left';
        }
        if (!$order || ($order->data['status'] ?? '') === 'cancelled') {
            return 'left';
        }
        if (($order->data['status'] ?? '') === 'paid') {
            return 'handed';
        }
        $active = array_values(array_filter($lines, fn ($l) => ($l->data['status'] ?? '') !== 'cancelled'));
        $st = array_map(fn ($l) => (string) ($l->data['status'] ?? ''), $active);
        if (!$st || !array_diff($st, ['draft'])) {
            return 'ordering';
        }
        if (array_intersect($st, ['draft', 'new', 'preparing'])) {
            return array_intersect($st, ['new', 'preparing']) ? 'preparing' : 'ordering';
        }
        return 'ready';
    }

    /** Closes tickets whose order was paid or cancelled elsewhere, and stamps the moment a car became ready. Returns the stage. */
    private function refresh(object $t): string
    {
        $order = $this->order((string) $t->order_id);
        $lines = $order ? app(KitchenService::class)->lines($order, false) : [];
        $stage = $this->stageOf($t, $order, $lines);
        $now = gmdate('Y-m-d H:i:s');
        if ($t->status === 'active') {
            if ($stage === 'handed') {
                DB::table('drive_tickets')->where('id', $t->id)->update(['status' => 'handed', 'handed_at' => $now, 'ready_at' => $t->ready_at ?: $now, 'updated_at' => $now]);
                $t->status = 'handed';
            } elseif ($stage === 'left') {
                DB::table('drive_tickets')->where('id', $t->id)->update(['status' => 'left', 'left_at' => $now, 'updated_at' => $now]);
                $t->status = 'left';
            } elseif ($stage === 'ready' && !$t->ready_at) {
                DB::table('drive_tickets')->where('id', $t->id)->update(['ready_at' => $now, 'updated_at' => $now]);
                $t->ready_at = $now;
            } elseif ($stage !== 'ready' && $t->ready_at) {
                DB::table('drive_tickets')->where('id', $t->id)->update(['ready_at' => null, 'updated_at' => $now]);
                $t->ready_at = null;
            }
        }
        return $stage;
    }

    /** The cars waiting now at this property, oldest first. */
    public function board(string $propertyId): array
    {
        $set = $this->settings($propertyId);
        $rows = DB::table('drive_tickets')->where('property_id', $propertyId)->where('status', 'active')->orderBy('created_at')->get()->all();
        $out = [];
        foreach ($rows as $t) {
            $stage = $this->refresh($t);
            if ($t->status !== 'active') {
                continue;
            }
            $wait = $this->seconds($t->created_at);
            $order = $this->order((string) $t->order_id);
            $out[] = [
                'id' => $t->id, 'order_id' => $t->order_id, 'ticket' => $t->ticket_no, 'lane' => (int) $t->lane, 'car' => $t->car, 'plate' => $t->plate, 'customer' => $t->customer,
                'stage' => $stage, 'stage_label' => self::STAGES[$stage] ?? $stage, 'wait' => $wait, 'over' => $wait > $set['target_seconds'],
                'total' => $order ? (int) ($order->data['total'] ?? 0) : 0,
            ];
        }
        return $out;
    }

    private function ticket(string $id): ?object
    {
        $prop = $this->propertyId();
        if (!Str::isUuid($id) || !$prop) {
            return null;
        }
        return DB::table('drive_tickets')->where('id', $id)->where('property_id', $prop)->first() ?: null;
    }

    /** The window: serve what is ready and take the payment in one step. @return array{ok:bool,error?:string} */
    public function handOver(User $u, string $id, string $method): array
    {
        $t = $this->mayWork($u) ? $this->ticket($id) : null;
        if (!$t || $t->status !== 'active') {
            return ['ok' => false, 'error' => 'That car is not waiting any more.'];
        }
        if (!in_array($method, ['cash', 'card'], true)) {
            return ['ok' => false, 'error' => 'Choose cash or card.'];
        }
        $order = $this->order((string) $t->order_id);
        if (!$order) {
            return ['ok' => false, 'error' => 'The order was not found.'];
        }
        $kit = app(KitchenService::class);
        if ($this->refresh($t) !== 'ready') {
            return ['ok' => false, 'error' => 'The order is not ready yet.'];
        }
        try {
            foreach ($kit->lines($order, false) as $l) {
                if (($l->data['status'] ?? '') === 'ready') {
                    $kit->serve($l);
                }
            }
            $kit->settle($order->refresh(), $method, $u);
        } catch (\InvalidArgumentException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
        $now = gmdate('Y-m-d H:i:s');
        DB::table('drive_tickets')->where('id', $t->id)->update(['status' => 'handed', 'handed_at' => $now, 'ready_at' => $t->ready_at ?: $now, 'updated_at' => $now]);
        app(AuditService::class)->log('drive.ticket.handed', null, ['ticket' => $t->ticket_no, 'method' => $method], (string) $this->ctx()->accountId(), (string) $t->property_id);
        return ['ok' => true];
    }

    /** The car drove away before it was made. @return array{ok:bool,error?:string} */
    public function carLeft(User $u, string $id): array
    {
        $t = $this->mayWork($u) ? $this->ticket($id) : null;
        if (!$t || $t->status !== 'active') {
            return ['ok' => false, 'error' => 'That car is not waiting any more.'];
        }
        $order = $this->order((string) $t->order_id);
        try {
            if ($order && ($order->data['status'] ?? '') === 'open') {
                app(KitchenService::class)->cancelOrder($order);
            }
        } catch (\InvalidArgumentException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
        $now = gmdate('Y-m-d H:i:s');
        DB::table('drive_tickets')->where('id', $t->id)->update(['status' => 'left', 'left_at' => $now, 'updated_at' => $now]);
        app(AuditService::class)->log('drive.ticket.left', null, ['ticket' => $t->ticket_no], (string) $this->ctx()->accountId(), (string) $t->property_id);
        return ['ok' => true];
    }

    /** Figures for the last $days days at this property. */
    public function report(string $propertyId, int $days): array
    {
        $days = max(1, min(90, $days));
        $set = $this->settings($propertyId);
        $from = gmdate('Y-m-d', time() - ($days + 1) * 86400);
        $rows = DB::table('drive_tickets')->where('property_id', $propertyId)->where('business_date', '>=', $from)->get()->all();
        $tz = (string) (DB::table('properties')->where('id', $propertyId)->value('timezone') ?: 'UTC');
        if (!in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            $tz = 'UTC';
        }
        $zone = new \DateTimeZone($tz);
        $cut = gmdate('Y-m-d H:i:s', time() - $days * 86400);
        $cars = 0; $handed = 0; $left = 0; $over = 0; $sum = 0;
        $lane = []; $hour = array_fill(0, 24, 0); $slow = [];
        foreach ($rows as $t) {
            if ($t->created_at < $cut) {
                continue;
            }
            $cars++;
            $lane[(int) $t->lane] = ($lane[(int) $t->lane] ?? 0) + 1;
            $h = (int) (new \DateTimeImmutable((string) $t->created_at . ' UTC'))->setTimezone($zone)->format('G');
            $hour[$h]++;
            if ($t->status === 'left') {
                $left++;
            } elseif ($t->status === 'handed' && $t->handed_at) {
                $handed++;
                $s = $this->seconds($t->created_at, $t->handed_at);
                $sum += $s;
                if ($s > $set['target_seconds']) {
                    $over++;
                }
                $slow[] = ['ticket' => $t->ticket_no, 'date' => (string) $t->business_date, 'seconds' => $s];
            }
        }
        usort($slow, fn ($a, $b) => $b['seconds'] <=> $a['seconds']);
        ksort($lane);
        return ['days' => $days, 'cars' => $cars, 'handed' => $handed, 'left' => $left, 'over' => $over, 'avg' => $handed ? (int) round($sum / $handed) : 0,
            'target' => $set['target_seconds'], 'lanes' => $lane, 'hours' => $hour, 'slowest' => array_slice($slow, 0, 5), 'tz' => $tz];
    }

    public static function clock(int $s): string
    {
        return intdiv($s, 60) . ':' . str_pad((string) ($s % 60), 2, '0', STR_PAD_LEFT);
    }
}
