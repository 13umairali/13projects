<?php
// Dahiinn P7.S2 ID-0004 LOCKED R3

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use App\Support\Registers;
use Illuminate\Validation\ValidationException;

/**
 * Revenue Management (sub-phase 7.2).
 *  - Rate Strategy: rules "when the occupancy of a date is between A and B percent, move the rate by X percent". They SUGGEST rates (page) and
 *    a button writes the suggestions as one-day rates. Nothing changes a price by itself.
 *  - Restrictions: minimum / maximum stay, closed to arrival, closed to departure. They are CHECKED for every NEW reservation (also those
 *    coming from the Channel Manager) and shown in the channel push.
 *  - Forecast: what is on the books (rooms sold, occupancy, ADR, RevPAR). It is not a prediction.
 *  - Competitor Rates: rates typed by hand, compared with your own on a page.
 *  - Overbooking Rules: extra rooms that may be sold above the real rooms (InventoryService adds them to the free rooms).
 */
class RevenueService
{
    public const KINDS = ['min_stay', 'max_stay', 'closed_arrival', 'closed_departure'];
    public const MAX_DAYS = 120;

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function isDate(string $d): bool
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }

    private function find(string $register, $id): ?Record
    {
        return $id === null || $id === '' ? null : Record::query()->where('register', $register)->find($id);
    }

    private function pid(): string
    {
        return app(ReservationService::class)->propertyFor();
    }

    /* ============================== register hooks ============================== */

    private function num(array $clean, string $f, float $lo, float $hi, string $msg, bool $required = true): ?float
    {
        $v = trim((string) ($clean[$f] ?? ''));
        if ($v === '') {
            if ($required) {
                $this->bad($f, $msg);
            }
            return null;
        }
        if (!is_numeric($v) || (float) $v < $lo || (float) $v > $hi) {
            $this->bad($f, $msg);
        }
        return (float) $v;
    }

    private function roomTypeOk(array $clean): void
    {
        $t = (string) ($clean['room_type'] ?? '');
        if ($t !== '' && !$this->find('room_types', $t)) {
            $this->bad('room_type', 'Choose a room type of this hotel, or leave it blank for all.');
        }
    }

    public function checkRule(array $clean, ?Record $existing): void
    {
        $this->roomTypeOk($clean);
        $a = $this->num($clean, 'occ_from', 0, 100, 'Occupancy from: write 0 to 100.');
        $b = $this->num($clean, 'occ_to', 0, 100, 'Occupancy to: write 0 to 100.');
        if ($a > $b) {
            $this->bad('occ_to', 'The upper occupancy must not be lower than the lower one.');
        }
        $this->num($clean, 'adjust_percent', -50, 200, 'The change is from -50 to 200 percent.');
        $this->num($clean, 'priority', 0, 99, 'Priority is from 0 to 99.', false);
    }

    public function checkRestriction(array $clean, ?Record $existing): void
    {
        $this->roomTypeOk($clean);
        $p = (string) ($clean['rate_plan'] ?? '');
        if ($p !== '' && !$this->find('rate_plans', $p)) {
            $this->bad('rate_plan', 'Choose a rate plan of this hotel, or leave it blank for all.');
        }
        if (!in_array($clean['kind'] ?? '', self::KINDS, true)) {
            $this->bad('kind', 'Choose the kind of restriction.');
        }
        if (in_array($clean['kind'], ['min_stay', 'max_stay'], true)) {
            $v = trim((string) ($clean['value'] ?? ''));
            if (!ctype_digit($v) || (int) $v < 1 || (int) $v > 365) {
                $this->bad('value', 'Write the number of nights, 1 to 365.');
            }
        }
    }

    public function checkCompetitor(array $clean, ?Record $existing): void
    {
        if ((int) ($clean['rate'] ?? 0) <= 0) {
            $this->bad('rate', 'Write the competitor rate above zero.');
        }
        if (mb_strlen(trim((string) ($clean['competitor'] ?? ''))) < 2) {
            $this->bad('competitor', 'Write the name of the competitor.');
        }
    }

    public function checkOverbook(array $clean, ?Record $existing): void
    {
        $this->roomTypeOk($clean);
        $p = $this->num($clean, 'allow_percent', 0, 30, 'The percent is from 0 to 30.', false);
        $r = $this->num($clean, 'allow_rooms', 0, 50, 'The rooms are from 0 to 50.', false);
        if (($p ?? 0) <= 0 && ($r ?? 0) <= 0) {
            $this->bad('allow_percent', 'Write the extra percent, or the extra rooms, or both.');
        }
        if ($r !== null && floor($r) !== $r) {
            $this->bad('allow_rooms', 'Write whole rooms.');
        }
    }

    /* ============================== restrictions ============================== */

    private function active(string $register, string $propertyId): array
    {
        $out = [];
        foreach (Record::query()->where('register', $register)->where('property_id', $propertyId)->get() as $r) {
            $d = (array) $r->data;
            if (empty($d['active'])) {
                continue;
            }
            $out[] = $d + ['_id' => (string) $r->id];
        }
        return $out;
    }

    /** Restrictions that apply to a room type (and plan) on a date: kind => value (the strictest). */
    public function restrictionsOn(string $propertyId, string $typeId, ?string $planId, string $date, ?array $rows = null): array
    {
        $out = [];
        foreach ($rows ?? $this->active('stay_restrictions', $propertyId) as $d) {
            if (($d['room_type'] ?? '') !== '' && $d['room_type'] !== $typeId) {
                continue;
            }
            if (($d['rate_plan'] ?? '') !== '' && $d['rate_plan'] !== (string) $planId) {
                continue;
            }
            if (empty($d['start']) || empty($d['end']) || $date < $d['start'] || $date > $d['end']) {
                continue;
            }
            $k = (string) ($d['kind'] ?? '');
            $v = in_array($k, ['min_stay', 'max_stay'], true) ? (int) ($d['value'] ?? 0) : 1;
            if ($k === 'min_stay') {
                $out[$k] = max($out[$k] ?? 0, $v);
            } elseif ($k === 'max_stay') {
                $out[$k] = isset($out[$k]) ? min($out[$k], $v) : $v;
            } else {
                $out[$k] = 1;
            }
        }
        return $out;
    }

    /** Why a NEW stay is not allowed (first problem), or null. $dates are the nights. */
    public function stayProblem(string $propertyId, string $typeId, string $planId, array $dates): ?string
    {
        if (!$dates) {
            return null;
        }
        $rows = $this->active('stay_restrictions', $propertyId);
        if (!$rows) {
            return null;
        }
        $nights = count($dates);
        $arrival = $dates[0];
        $departure = (new \DateTimeImmutable($dates[$nights - 1], new \DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
        $on = $this->restrictionsOn($propertyId, $typeId, $planId, $arrival, $rows);
        if (isset($on['closed_arrival'])) {
            return 'This room type is closed to arrival on ' . $arrival . '.';
        }
        if (isset($on['min_stay']) && $nights < $on['min_stay']) {
            return 'For arrival on ' . $arrival . ' the minimum stay is ' . $on['min_stay'] . ' nights.';
        }
        if (isset($on['max_stay']) && $nights > $on['max_stay']) {
            return 'For arrival on ' . $arrival . ' the maximum stay is ' . $on['max_stay'] . ' nights.';
        }
        $off = $this->restrictionsOn($propertyId, $typeId, $planId, $departure, $rows);
        if (isset($off['closed_departure'])) {
            return 'This room type is closed to departure on ' . $departure . '.';
        }
        return null;
    }

    /* ============================== overbooking ============================== */

    /** Extra rooms that may be sold per date (date => rooms) for a room type with $total real rooms. Used by InventoryService. */
    public function overbookAllowance(string $propertyId, string $typeId, array $dates, int $total): array
    {
        $out = [];
        $rows = $this->active('overbooking_rules', $propertyId);
        foreach ($dates as $d) {
            $best = 0;
            foreach ($rows as $r) {
                if (($r['room_type'] ?? '') !== '' && $r['room_type'] !== $typeId) {
                    continue;
                }
                if (empty($r['start']) || empty($r['end']) || $d < $r['start'] || $d > $r['end']) {
                    continue;
                }
                $pct = is_numeric($r['allow_percent'] ?? null) ? (float) $r['allow_percent'] : 0.0;
                $best = max($best, (int) ($r['allow_rooms'] ?? 0), (int) floor($total * $pct / 100));
            }
            $out[$d] = $best;
        }
        return $out;
    }

    /* ============================== forecast ============================== */

    private function range(string $from, int $days): array
    {
        if (!$this->isDate($from)) {
            $this->fail('Write the first date as year-month-day.');
        }
        if ($days < 1 || $days > self::MAX_DAYS) {
            $this->fail('Write the number of days from 1 to ' . self::MAX_DAYS . '.');
        }
        return InventoryService::dates($from, $days);
    }

    /** On the books per date: rooms, sold, occupancy %, room nights of reservations, revenue (total / nights), ADR, RevPAR. */
    public function forecast(string $from, int $days): array
    {
        $dates = $this->range($from, $days);
        $pid = $this->pid();
        $inv = app(InventoryService::class)->forProperty($pid);
        $rooms = 0;
        foreach ($inv->counts() as $c) {
            $rooms += $c['total'];
        }
        $sold = array_fill_keys($dates, 0);
        foreach ($inv->bookedMap($dates) as $byDate) {
            foreach ($byDate as $d => $n) {
                $sold[$d] += $n;
            }
        }
        $nightsSold = array_fill_keys($dates, 0);
        $revenue = array_fill_keys($dates, 0);
        $last = end($dates);
        foreach (Record::query()->where('register', 'reservations')->where('property_id', $pid)->whereIn('data->status', ReservationService::HOLDING)
            ->where('data->check_in', '<=', $last)->where('data->check_out', '>', $dates[0])->get(['data']) as $r) {
            $d = (array) $r->data;
            $n = max(1, (int) round((strtotime((string) $d['check_out']) - strtotime((string) $d['check_in'])) / 86400));
            $per = intdiv((int) ($d['total'] ?? 0), $n);
            foreach ($dates as $day) {
                if ($day >= $d['check_in'] && $day < $d['check_out']) {
                    $nightsSold[$day]++;
                    $revenue[$day] += $per;
                }
            }
        }
        $rows = [];
        foreach ($dates as $day) {
            $rows[] = [
                'date' => $day, 'rooms' => $rooms, 'sold' => $sold[$day], 'available' => max(0, $rooms - $sold[$day]),
                'occupancy' => $rooms > 0 ? (int) round($sold[$day] * 100 / $rooms) : 0,
                'revenue' => $revenue[$day], 'adr' => $nightsSold[$day] > 0 ? intdiv($revenue[$day], $nightsSold[$day]) : 0,
                'revpar' => $rooms > 0 ? intdiv($revenue[$day], $rooms) : 0,
            ];
        }
        $tot = ['sold' => array_sum($sold), 'rooms' => $rooms * count($dates), 'revenue' => array_sum($revenue), 'nights' => array_sum($nightsSold)];
        $summary = [
            'occupancy' => $tot['rooms'] > 0 ? (int) round($tot['sold'] * 100 / $tot['rooms']) : 0,
            'adr' => $tot['nights'] > 0 ? intdiv($tot['revenue'], $tot['nights']) : 0,
            'revpar' => $tot['rooms'] > 0 ? intdiv($tot['revenue'], $tot['rooms']) : 0,
            'revenue' => $tot['revenue'],
        ];
        return ['rows' => $rows, 'summary' => $summary];
    }

    /* ============================== rate strategy ============================== */

    /** The rule that applies to a room type on a date at an occupancy: highest priority, then the bigger change. */
    public function ruleFor(array $rules, string $typeId, string $date, int $occupancy): ?array
    {
        $best = null;
        foreach ($rules as $r) {
            if (($r['room_type'] ?? '') !== '' && $r['room_type'] !== $typeId) {
                continue;
            }
            if (empty($r['start']) || empty($r['end']) || $date < $r['start'] || $date > $r['end']) {
                continue;
            }
            if ($occupancy < (float) ($r['occ_from'] ?? 0) || $occupancy > (float) ($r['occ_to'] ?? 0)) {
                continue;
            }
            $key = [(int) ($r['priority'] ?? 0), abs((float) ($r['adjust_percent'] ?? 0))];
            if ($best === null || $key > $best['key']) {
                $best = ['key' => $key, 'rule' => $r];
            }
        }
        return $best['rule'] ?? null;
    }

    /** For each room type (or the chosen one) and date: occupancy of that type, today's rate, the rule that fits and the suggested rate. */
    public function strategy(?string $typeId, string $from, int $days): array
    {
        $dates = $this->range($from, min($days, 60));
        $pid = $this->pid();
        $rates = app(RateService::class)->forProperty($pid);
        $inv = $rates->inventory();
        $rules = $this->active('rate_rules', $pid);
        $counts = $inv->counts();
        $rows = [];
        foreach ($inv->types() as $id => $t) {
            if ($typeId !== null && $typeId !== '' && $typeId !== $id) {
                continue;
            }
            $total = $counts[$id]['total'] ?? 0;
            if ($total < 1) {
                continue;
            }
            $booked = $inv->bookedMap($dates)[$id] ?? [];
            foreach ($dates as $day) {
                $occ = (int) round(($booked[$day] ?? 0) * 100 / $total);
                $cur = (int) $rates->nightRate($id, null, $day)['amount'];
                $rule = $this->ruleFor($rules, $id, $day, $occ);
                $sug = $rule ? RateService::percent($cur, $rule['adjust_percent'] ?? 0) : $cur;
                $rows[] = ['type' => $id, 'type_name' => $t['name'], 'date' => $day, 'occupancy' => $occ, 'current' => $cur, 'rule' => $rule['name'] ?? '', 'suggested' => $sug, 'change' => $sug !== $cur];
            }
        }
        return ['rows' => $rows, 'rules' => count($rules)];
    }

    /** Writes the suggestions that differ from today's rate as one-day rates (an existing one-day rate of this tool is updated). */
    public function applyStrategy(string $typeId, string $from, int $days, User $by): int
    {
        if (!$this->find('room_types', $typeId)) {
            $this->fail('Choose the room type.');
        }
        $plan = $this->strategy($typeId, $from, $days);
        $svc = app(RecordService::class);
        $reg = Registers::get('rates');
        $cur = $svc->currency();
        $n = 0;
        foreach ($plan['rows'] as $r) {
            if (!$r['change']) {
                continue;
            }
            $existing = Record::query()->where('register', 'rates')->where('data->room_type', $typeId)->where('data->start', $r['date'])->where('data->end', $r['date'])->get()
                ->first(fn ($x) => (string) ($x->data['rate_plan'] ?? '') === '');
            $input = ['room_type' => $typeId, 'rate_plan' => '', 'start' => $r['date'], 'end' => $r['date'], 'rate' => Money::fromMinor($r['suggested'], $cur)];
            $svc->save($reg, $existing, $svc->validate($reg, $input, $existing === null, $existing), $by);
            $n++;
        }
        $svc->flushCache();
        return $n;
    }

    /* ============================== competitors ============================== */

    /** Per date: my rate for a room type (no plan) against the competitors' rates typed in. */
    public function compare(string $typeId, string $from, int $days): array
    {
        $dates = $this->range($from, min($days, 60));
        $pid = $this->pid();
        if (!$this->find('room_types', $typeId)) {
            $this->fail('Choose the room type.');
        }
        $rates = app(RateService::class)->forProperty($pid);
        $by = [];
        foreach (Record::query()->where('register', 'competitor_rates')->where('property_id', $pid)->whereBetween('data->day', [$dates[0], end($dates)])->get() as $c) {
            $by[(string) $c->data['day']][] = ['name' => (string) $c->data['competitor'], 'rate' => (int) $c->data['rate']];
        }
        $rows = [];
        foreach ($dates as $day) {
            $mine = (int) $rates->nightRate($typeId, null, $day)['amount'];
            $list = $by[$day] ?? [];
            $avg = $list ? intdiv(array_sum(array_column($list, 'rate')), count($list)) : 0;
            $rows[] = ['date' => $day, 'mine' => $mine, 'count' => count($list), 'min' => $list ? min(array_column($list, 'rate')) : 0, 'max' => $list ? max(array_column($list, 'rate')) : 0, 'avg' => $avg,
                'diff' => $avg > 0 ? (int) round(($mine - $avg) * 100 / $avg) : null];
        }
        return $rows;
    }

    public function facts(): array
    {
        $q = fn (string $reg) => Record::query()->where('register', $reg)->where('data->active', true)->count();
        $today = now()->utc()->format('Y-m-d');
        $occ = 0;
        try {
            $occ = $this->forecast($today, 1)['rows'][0]['occupancy'];
        } catch (\Throwable $e) {
            $occ = 0;
        }
        return [
            'rules' => $q('rate_rules'), 'restrictions' => $q('stay_restrictions'), 'overbooking' => $q('overbooking_rules'),
            'competitor' => Record::query()->where('register', 'competitor_rates')->where('data->day', '>=', $today)->count(), 'occupancy' => $occ,
        ];
    }
}
