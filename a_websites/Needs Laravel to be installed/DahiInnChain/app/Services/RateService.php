<?php
// Dahiinn P2.S3 ID-0006 LOCKED R1

namespace App\Services;

use App\Models\Record;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Prices a stay. The rule for ONE night, first match wins:
 *   1. a rate row (register "Rates") for the room type whose dates cover the night. A row for the chosen plan beats a row for
 *      every plan; among equals the row that starts later wins. Weekend nights (Friday and Saturday) use the weekend rate if the
 *      row has one. A row for "every plan" is then moved by the plan's adjustment; a row for the chosen plan is used as it is.
 *   2. otherwise the base rate of the room type, moved by the season that covers the night (highest priority, then the later start)
 *      and then by the adjustment of the rate plan.
 * All money is whole minor units (cents). Percentages are applied with exact decimal arithmetic and rounded half up.
 * Assumption to confirm: weekend nights are Friday and Saturday.
 */
class RateService
{
    public const WEEKEND_ISO_DAYS = [5, 6];
    public const MAX_NIGHTS = 365;

    private array $cache = [];
    private ?string $property = null;

    public function __construct(private InventoryService $inventory)
    {
    }

    /** Use the rates of one property (rate rows belong to a property; everything else is shared by the hotel or chain). */
    public function forProperty(?string $propertyId): static
    {
        $this->property = $propertyId;
        $this->inventory->forProperty($propertyId);
        $this->cache = [];
        return $this;
    }

    public function inventory(): InventoryService
    {
        return $this->inventory;
    }

    /** All records of a register as plain arrays (id + fields), loaded once per object. */
    private function rows(string $register): array
    {
        if (!isset($this->cache[$register])) {
            $this->cache[$register] = [];
            foreach (Record::query()->where('register', $register)->get() as $r) {
                $this->cache[$register][(string) $r->id] = ['id' => (string) $r->id, 'title' => (string) $r->title, '_property' => $r->property_id === null ? null : (string) $r->property_id] + (array) $r->data;
            }
        }
        return $this->cache[$register];
    }

    /** Amount moved by a percentage, rounded half up to a whole minor unit (never below 0). */
    public static function percent(int $amount, $pct): int
    {
        $factor = bcadd('100', (string) ($pct ?? 0), 6);
        $v = (int) bcadd(bcdiv(bcmul((string) $amount, $factor, 6), '100', 6), '0.5', 0);
        return max(0, $v);
    }

    public static function isWeekend(string $date): bool
    {
        return in_array((int) (new DateTimeImmutable($date, new DateTimeZone('UTC')))->format('N'), self::WEEKEND_ISO_DAYS, true);
    }

    /** @return array{amount:int,source:string} the room rate of one night (without extras and packages) */
    public function nightRate(string $roomTypeId, ?string $planId, string $date): array
    {
        $type = $this->rows('room_types')[$roomTypeId] ?? null;
        if (!$type) {
            return ['amount' => 0, 'source' => 'unknown room type'];
        }
        $plan = ($planId !== null && $planId !== '') ? ($this->rows('rate_plans')[$planId] ?? null) : null;
        $weekend = self::isWeekend($date);

        $best = null;
        foreach ($this->rows('rates') as $r) {
            if (($r['room_type'] ?? null) !== $roomTypeId || empty($r['start']) || empty($r['end']) || $date < $r['start'] || $date > $r['end']) {
                continue;
            }
            if ($this->property !== null && $r['_property'] !== null && $r['_property'] !== $this->property) {
                continue;
            }
            $rowPlan = $r['rate_plan'] ?? null;
            if ($rowPlan !== null && $rowPlan !== '' && $rowPlan !== $planId) {
                continue;
            }
            $score = ($rowPlan !== null && $rowPlan !== '' ? '1' : '0') . $r['start'];
            if ($best === null || $score > $best['score']) {
                $best = ['score' => $score, 'row' => $r, 'specific' => $rowPlan !== null && $rowPlan !== ''];
            }
        }
        if ($best) {
            $r = $best['row'];
            $amount = (int) (($weekend && isset($r['weekend_rate']) && $r['weekend_rate'] !== '') ? $r['weekend_rate'] : ($r['rate'] ?? 0));
            if (!$best['specific'] && $plan) {
                $amount = self::percent($amount, $plan['adjust_percent'] ?? 0);
            }
            return ['amount' => $amount, 'source' => 'rate ' . $r['start'] . ' to ' . $r['end'] . ($weekend && isset($r['weekend_rate']) ? ' (weekend)' : '')];
        }

        $amount = (int) ($type['base_rate'] ?? 0);
        $source = 'base rate';
        $season = null;
        foreach ($this->rows('seasons') as $s) {
            if (empty($s['start']) || empty($s['end']) || $date < $s['start'] || $date > $s['end']) {
                continue;
            }
            if ($season === null || [(int) ($s['priority'] ?? 0), $s['start']] > [(int) ($season['priority'] ?? 0), $season['start']]) {
                $season = $s;
            }
        }
        if ($season) {
            $amount = self::percent($amount, $season['adjust_percent'] ?? 0);
            $source .= ' + season ' . $season['title'];
        }
        if ($plan) {
            $amount = self::percent($amount, $plan['adjust_percent'] ?? 0);
            $source .= ' + plan ' . $plan['title'];
        }
        return ['amount' => $amount, 'source' => $source];
    }

    /**
     * Prices a stay. $in: room_type, rate_plan (optional), check_in, check_out (Y-m-d), adults, children, package (optional),
     * discount_percent (optional, an agreed corporate discount on the normal nightly rate), in_block (optional, true for a stay that uses a group block), night_rate (optional, minor units: a fixed price per night, such as a group rate, instead of the normal rate).
     * Returns the nights, the totals and a list of errors; when "errors" is not empty the numbers must not be used.
     */
    public function quote(array $in): array
    {
        $cur = app(RecordService::class)->currency();
        $out = ['errors' => [], 'nights' => [], 'room_total' => 0, 'extra_total' => 0, 'package_total' => 0, 'total' => 0, 'currency' => $cur, 'type' => null, 'plan' => null, 'package' => null];

        $typeId = (string) ($in['room_type'] ?? '');
        $type = $this->rows('room_types')[$typeId] ?? null;
        if (!$type) {
            $out['errors'][] = 'Choose a room type.';
            return $out;
        }
        $out['type'] = $type['title'];
        if (($type['active'] ?? true) === false) {
            $out['errors'][] = 'This room type is not active.';
        }

        $planId = (string) ($in['rate_plan'] ?? '');
        $plan = null;
        if ($planId !== '') {
            $plan = $this->rows('rate_plans')[$planId] ?? null;
            if (!$plan) {
                $out['errors'][] = 'Unknown rate plan.';
            } elseif (($plan['active'] ?? true) === false) {
                $out['errors'][] = 'This rate plan is not active.';
            } else {
                $out['plan'] = $plan['title'];
            }
        }

        $a = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($in['check_in'] ?? ''), new DateTimeZone('UTC'));
        $b = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($in['check_out'] ?? ''), new DateTimeZone('UTC'));
        if (!$a || !$b) {
            $out['errors'][] = 'Enter the check-in and check-out dates.';
            return $out;
        }
        $nights = (int) $a->diff($b)->format('%r%a');
        if ($nights < 1) {
            $out['errors'][] = 'Check-out must be after check-in.';
            return $out;
        }
        if ($nights > self::MAX_NIGHTS) {
            $out['errors'][] = 'A stay can have at most ' . self::MAX_NIGHTS . ' nights.';
            return $out;
        }

        $adults = (int) ($in['adults'] ?? 0);
        $children = (int) ($in['children'] ?? 0);
        $maxA = (int) ($type['max_adults'] ?? 0);
        $maxC = (int) ($type['max_children'] ?? 0);
        if ($adults < 1) {
            $out['errors'][] = 'At least one adult.';
        }
        if ($children < 0) {
            $out['errors'][] = 'Children cannot be negative.';
        }
        if ($adults > $maxA) {
            $out['errors'][] = 'This room type takes at most ' . $maxA . ' adults.';
        }
        if ($adults + $children > $maxA + $maxC) {
            $out['errors'][] = 'This room type takes at most ' . ($maxA + $maxC) . ' people.';
        }
        if ($plan && (int) ($plan['min_stay'] ?? 0) > $nights) {
            $out['errors'][] = 'This rate plan needs at least ' . (int) $plan['min_stay'] . ' nights.';
        }

        $dates = InventoryService::dates($a->format('Y-m-d'), $nights);
        $stopped = $this->inventory->stopSoldDates($typeId, $dates);   // (a closed night refuses the stay)
        if ($stopped && empty($in['in_block'])) {      // rooms of a group block are already sold to the group: a closed night does not stop them
            $out['errors'][] = 'This room type is closed for sale on ' . implode(', ', $stopped) . '.';
        }

        foreach ($dates as $d) {
            $fixed = isset($in['night_rate']) && $in['night_rate'] !== '' && $in['night_rate'] !== null;
            $r = $fixed ? ['amount' => (int) $in['night_rate'], 'source' => 'group rate'] : $this->nightRate($typeId, $planId !== '' ? $planId : null, $d);
            if (!$fixed && !empty($in['discount_percent'])) {
                $r['amount'] = self::percent($r['amount'], '-' . ltrim((string) $in['discount_percent'], '-'));
                $r['source'] .= ' - corporate discount ' . (float) $in['discount_percent'] . '%';
            }
            $out['nights'][] = ['date' => $d, 'amount' => $r['amount'], 'source' => $r['source']];
            $out['room_total'] += $r['amount'];
        }

        $extraAdults = max(0, $adults - (int) ($type['base_occupancy'] ?? $maxA));
        $out['extra_total'] = ($extraAdults * (int) ($type['extra_adult'] ?? 0) + max(0, $children) * (int) ($type['extra_child'] ?? 0)) * $nights;

        $pkgId = (string) ($in['package'] ?? '');
        if ($pkgId !== '') {
            $pkg = $this->rows('packages')[$pkgId] ?? null;
            if (!$pkg || ($pkg['active'] ?? true) === false) {
                $out['errors'][] = 'This package is not available.';
            } elseif (!empty($pkg['room_type']) && $pkg['room_type'] !== $typeId) {
                $out['errors'][] = 'This package is not for this room type.';
            } elseif (empty($pkg['start']) || empty($pkg['end']) || $dates[0] < $pkg['start'] || end($dates) > $pkg['end']) {
                $out['errors'][] = 'This package is valid ' . ($pkg['start'] ?? '?') . ' to ' . ($pkg['end'] ?? '?') . ' only.';
            } else {
                $price = (int) ($pkg['price'] ?? 0);
                $out['package'] = $pkg['title'];
                $out['package_total'] = match ($pkg['price_mode'] ?? 'per_night') {
                    'per_stay' => $price,
                    'per_person_night' => $price * ($adults + max(0, $children)) * $nights,
                    default => $price * $nights,
                };
            }
        }

        $out['total'] = $out['room_total'] + $out['extra_total'] + $out['package_total'];
        return $out;
    }
}
