<?php
// Dahiinn P7.S2 ID-0006 LOCKED R3

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Registers;
use App\Support\TenantContext;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Inventory of rooms by room type and date.
 *   total    = rooms of the type that are not "out of order" or "out of service"
 *   sellable = 0 when stop-sell is set for that date, otherwise the smaller of total and the "sell at most" limit
 * booked    = reservations that are tentative, confirmed or checked in (a tentative booking holds its room) plus the rooms held by group blocks
 *             (a block holds its rooms until its release date; after it, only the rooms already picked up by reservations)
 * available = sellable - booked (never below 0)
 * The stop-sell and limit settings are stored as records of the hidden register "inventory_overrides", one per room type and date.
 */
class InventoryService
{
    public const MAX_DAYS_PER_CHANGE = 120;
    public const UNSELLABLE = ['out_of_order', 'out_of_service'];

    /** When set, rooms, calendar settings, reservations and blocks of this one property are used (a chain owner may see all). */
    private ?string $property = null;

    public function __construct(private RecordService $records)
    {
    }

    public function forProperty(?string $propertyId): static
    {
        $this->property = $propertyId;
        return $this;
    }

    /** A query on one register; property-bound registers are narrowed to the chosen property. */
    private function q(string $register)
    {
        $q = Record::query()->where('register', $register);
        if ($this->property !== null) {
            $q->where('property_id', $this->property);
        }
        return $q;
    }

    /**
     * Rooms taken per room type and date: type id => date => count.
     * @param string[] $dates
     */
    public function bookedMap(array $dates, ?string $ignoreReservationId = null, ?string $ignoreBlockId = null): array
    {
        $out = [];
        if (!$dates) {
            return $out;
        }
        $first = $dates[0];
        $last = end($dates);
        $today = now()->utc()->format('Y-m-d');

        $blocks = [];
        foreach ($this->q('group_blocks')->whereIn('data->status', ['tentative', 'definite'])->where('data->start', '<=', $last)->where('data->end', '>=', $first)->get() as $b) {
            if ($ignoreBlockId !== null && (string) $b->id === $ignoreBlockId) {
                continue;
            }
            $blocks[(string) $b->id] = (array) $b->data;
        }

        $picked = [];
        $q = $this->q('reservations')->whereIn('data->status', ReservationService::HOLDING)->where('data->check_in', '<=', $last)->where('data->check_out', '>', $first);
        if ($ignoreReservationId !== null) {
            $q->where('id', '!=', $ignoreReservationId);
        }
        foreach ($q->get(['id', 'data']) as $r) {
            $d = (array) $r->data;
            $type = (string) ($d['room_type'] ?? '');
            $blk = (string) ($d['group_block'] ?? '');
            foreach ($dates as $day) {
                if ($day < ($d['check_in'] ?? '9999') || $day >= ($d['check_out'] ?? '0000')) {
                    continue;
                }
                if ($blk !== '' && isset($blocks[$blk])) {
                    $picked[$blk][$day] = ($picked[$blk][$day] ?? 0) + 1;      // counted inside its block
                } else {
                    $out[$type][$day] = ($out[$type][$day] ?? 0) + 1;
                }
            }
        }
        foreach ($blocks as $id => $b) {
            $type = (string) ($b['room_type'] ?? '');
            $before = empty($b['cutoff']) || $today <= $b['cutoff'];
            foreach ($dates as $day) {
                if ($day < $b['start'] || $day > $b['end']) {
                    continue;
                }
                $p = $picked[$id][$day] ?? 0;
                $out[$type][$day] = ($out[$type][$day] ?? 0) + ($before ? max((int) $b['rooms'], $p) : $p);
            }
        }
        return $out;
    }

    /**
     * Free rooms of one type on the given dates: date => [sellable, booked, available, stop].
     * @param string[] $dates
     */
    public function availability(string $roomTypeId, array $dates, ?string $ignoreReservationId = null, ?string $ignoreBlockId = null): array
    {
        $total = $this->counts()[$roomTypeId]['total'] ?? 0;
        $over = $this->overrides($roomTypeId)[$roomTypeId] ?? [];
        $booked = $this->bookedMap($dates, $ignoreReservationId, $ignoreBlockId)[$roomTypeId] ?? [];
        $out = [];
        $extra = $this->property !== null ? app(RevenueService::class)->overbookAllowance($this->property, $roomTypeId, $dates, $total) : [];   // Overbooking Rules (7.2)
        foreach ($dates as $d) {
            $o = $over[$d] ?? null;
            $sellable = ($o && $o['stop']) ? 0 : ($o && $o['limit'] !== null ? min($total, max(0, $o['limit'])) : $total);
            $b = $booked[$d] ?? 0;
            $more = $sellable > 0 ? (int) ($extra[$d] ?? 0) : 0;
            $out[$d] = ['sellable' => $sellable, 'booked' => $b, 'available' => max(0, $sellable + $more - $b), 'stop' => (bool) ($o['stop'] ?? false), 'overbook' => $more];
        }
        return $out;
    }

    /** @return array<string,array{id:string,name:string,code:string,base:int}> active room types, by name */
    public function types(): array
    {
        $out = [];
        foreach (Record::query()->where('register', 'room_types')->orderBy('title')->get() as $t) {   // room types are shared by the whole hotel or chain
            if (($t->data['active'] ?? true) === false) {
                continue;
            }
            $out[(string) $t->id] = ['id' => (string) $t->id, 'name' => (string) $t->title, 'code' => (string) ($t->data['code'] ?? ''), 'base' => (int) ($t->data['base_rate'] ?? 0)];
        }
        return $out;
    }

    /** @return array<string,array{total:int,unsellable:int}> by room type id */
    public function counts(): array
    {
        $out = [];
        foreach ($this->q('rooms')->get(['id', 'data']) as $r) {
            $t = (string) ($r->data['room_type'] ?? '');
            if ($t === '') {
                continue;
            }
            $out[$t] ??= ['total' => 0, 'unsellable' => 0];
            if (in_array($r->data['status'] ?? '', self::UNSELLABLE, true)) {
                $out[$t]['unsellable']++;
            } else {
                $out[$t]['total']++;
            }
        }
        return $out;
    }

    /** @return array<string,array<string,array{stop:bool,limit:?int,id:string}>> room type => date => setting */
    public function overrides(?string $roomTypeId = null): array
    {
        $out = [];
        $q = $this->q('inventory_overrides');
        if ($roomTypeId !== null) {
            $q->where('data->room_type', $roomTypeId);
        }
        foreach ($q->get(['id', 'data']) as $r) {
            $d = (array) $r->data;
            if (empty($d['room_type']) || empty($d['day'])) {
                continue;
            }
            $out[(string) $d['room_type']][(string) $d['day']] = [
                'stop' => !empty($d['stop_sell']),
                'limit' => isset($d['sell_limit']) ? (int) $d['sell_limit'] : null,
                'id' => (string) $r->id,
            ];
        }
        return $out;
    }

    /** The dates (Y-m-d) among $dates on which the room type is stop-sold. */
    public function stopSoldDates(string $roomTypeId, array $dates): array
    {
        $set = $this->overrides($roomTypeId)[$roomTypeId] ?? [];
        return array_values(array_filter($dates, fn ($d) => !empty($set[$d]['stop'])));
    }

    /** Dates of a window: [Y-m-d, ...]. */
    public static function dates(string $from, int $days): array
    {
        $d = new DateTimeImmutable($from, new DateTimeZone('UTC'));
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $out[] = $d->modify('+' . $i . ' day')->format('Y-m-d');
        }
        return $out;
    }

    /**
     * The calendar grid: for every active room type and every date the sellable rooms, the setting and the rate.
     * @return array{dates:array,rows:array}
     */
    public function grid(string $from, int $days, ?string $planId, RateService $rates): array
    {
        $dates = self::dates($from, $days);
        $counts = $this->counts();
        $over = $this->overrides();
        $booked = $this->bookedMap($dates);
        $rows = [];
        foreach ($this->types() as $id => $t) {
            $total = $counts[$id]['total'] ?? 0;
            $cells = [];
            foreach ($dates as $d) {
                $o = $over[$id][$d] ?? null;
                $sellable = ($o && $o['stop']) ? 0 : ($o && $o['limit'] !== null ? min($total, max(0, $o['limit'])) : $total);
                $rate = $rates->nightRate($id, $planId, $d);
                $cells[$d] = [
                    'sellable' => $sellable,
                    'booked' => $booked[$id][$d] ?? 0,
                    'available' => max(0, $sellable - ($booked[$id][$d] ?? 0)),
                    'stop' => (bool) ($o['stop'] ?? false),
                    'limit' => $o['limit'] ?? null,
                    'rate' => $rate['amount'],
                    'source' => $rate['source'],
                ];
            }
            $rows[$id] = ['id' => $id, 'name' => $t['name'], 'code' => $t['code'], 'total' => $total, 'unsellable' => $counts[$id]['unsellable'] ?? 0, 'cells' => $cells];
        }
        return ['dates' => $dates, 'rows' => $rows];
    }

    /**
     * Applies stop / open / limit to a room type for a range of dates (at most 120 days at a time).
     * "open" removes the settings. Returns how many dates were changed.
     */
    public function apply(string $roomTypeId, string $from, string $to, string $mode, ?int $limit, User $by): int
    {
        if (!in_array($mode, ['stop', 'open', 'limit'], true)) {
            throw new \InvalidArgumentException('Unknown mode.');
        }
        $a = new DateTimeImmutable($from, new DateTimeZone('UTC'));
        $b = new DateTimeImmutable($to, new DateTimeZone('UTC'));
        if ($b < $a) {
            throw new \InvalidArgumentException('The end date is before the start date.');
        }
        $n = (int) $a->diff($b)->days + 1;
        if ($n > self::MAX_DAYS_PER_CHANGE) {
            throw new \InvalidArgumentException('Change at most ' . self::MAX_DAYS_PER_CHANGE . ' days at a time.');
        }
        if ($mode === 'limit' && ($limit === null || $limit < 0)) {
            throw new \InvalidArgumentException('Enter how many rooms may be sold (0 or more).');
        }

        $reg = Registers::get('inventory_overrides');
        $existing = $this->overrides($roomTypeId)[$roomTypeId] ?? [];
        $changed = 0;
        foreach (self::dates($from, $n) as $day) {
            $old = $existing[$day] ?? null;
            if ($mode === 'open') {
                if ($old) {
                    $rec = Record::query()->find($old['id']);
                    if ($rec) {
                        $this->records->delete($reg, $rec);
                        $changed++;
                    }
                }
                continue;
            }
            $input = ['room_type' => $roomTypeId, 'day' => $day, 'stop_sell' => $mode === 'stop' ? '1' : '0'];
            if ($mode === 'limit') {
                $input['sell_limit'] = (string) $limit;
            }
            $rec = $old ? Record::query()->find($old['id']) : null;
            $clean = $this->records->validate($reg, $input, $rec === null, $rec);
            if ($rec) {
                // a "stop" or "open" change must clear the old limit: the plain fields of the form replace the old ones
                $this->records->save($reg, $rec, $clean, $by);
            } else {
                $this->records->save($reg, null, $clean, $by);
            }
            $changed++;
        }
        return $changed;
    }
}
