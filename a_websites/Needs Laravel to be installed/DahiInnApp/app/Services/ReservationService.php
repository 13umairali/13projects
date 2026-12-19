<?php
// Dahiinn P7.S2 ID-0007 LOCKED R3

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Reservations, Group Blocks and their status changes.
 *
 *  - A reservation needs a free room of its type on every night (tentative bookings hold rooms too), a price from the Rate Service,
 *    and it must not start in the past (yesterday is allowed because of time zones).
 *  - A reservation inside a group block uses a room of the block: the block's rooms are counted once, never twice.
 *  - Status: tentative -> confirmed -> cancelled / no-show; a cancelled or no-show booking can be reinstated when rooms are free.
 *  - Cancellation fee (assumption, confirm please): none for a tentative booking; for a confirmed booking the price of the FIRST night when
 *    the rate plan is not refundable or the guest cancels fewer days before arrival than the plan allows; no-show: first night.
 */
class ReservationService
{
    public const ACTIVE = ['tentative', 'confirmed'];
    /** Statuses that hold a room: a guest who is in-house holds it until the check-out date. */
    public const HOLDING = ['tentative', 'confirmed', 'checked_in'];

    private function today(): string
    {
        return app(FrontDeskService::class)->today();
    }

    /** The one property a reservation or block belongs to, or a ValidationException that tells the person to choose one. */
    public function propertyFor(?Record $existing = null): string
    {
        if ($existing && $existing->property_id) {
            return (string) $existing->property_id;
        }
        $ctx = app(TenantContext::class);
        if ($ctx->propertyId() !== null) {
            return (string) $ctx->propertyId();
        }
        $ids = $ctx->scopedPropertyIds();
        if (count($ids) === 1) {
            return (string) $ids[0];
        }
        throw ValidationException::withMessages(['property' => 'Choose one property in the top bar first: these records belong to a single property.']);
    }

    public function settings(string $propertyId): array
    {
        $r = Record::query()->where('register', 'booking_engine')->where('property_id', $propertyId)->first();
        return $r ? (array) $r->data : [];
    }

    private function nights(string $in, string $out): array
    {
        $a = DateTimeImmutable::createFromFormat('!Y-m-d', $in, new DateTimeZone('UTC'));
        $b = DateTimeImmutable::createFromFormat('!Y-m-d', $out, new DateTimeZone('UTC'));
        if (!$a || !$b || $b <= $a) {
            return [];
        }
        $n = (int) $a->diff($b)->days;
        return $n > 400 ? [] : InventoryService::dates($in, $n);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function list(array $dates): string
    {
        return implode(', ', array_slice($dates, 0, 5)) . (count($dates) > 5 ? ' and ' . (count($dates) - 5) . ' more' : '');
    }

    /** Reservations that sit inside a block on the given nights, other than $ignoreId: night => count. */
    private function pickedUp(string $propertyId, string $blockId, array $dates, ?string $ignoreId): array
    {
        $out = [];
        $q = Record::query()->where('register', 'reservations')->where('property_id', $propertyId)
            ->where('data->group_block', $blockId)->whereIn('data->status', self::HOLDING);
        if ($ignoreId !== null) {
            $q->where('id', '!=', $ignoreId);
        }
        foreach ($q->get(['id', 'data']) as $r) {
            foreach ($dates as $d) {
                if ($d >= ($r->data['check_in'] ?? '9999') && $d < ($r->data['check_out'] ?? '0000')) {
                    $out[$d] = ($out[$d] ?? 0) + 1;
                }
            }
        }
        return $out;
    }

    /**
     * The stay rules shared by saving and reinstating. $in = the reservation fields. Throws ValidationException.
     * @return array the price quote (nights, totals)
     */
    public function validateStay(array $in, string $propertyId, ?string $ignoreId, bool $isNew): array
    {
        $dates = $this->nights((string) ($in['check_in'] ?? ''), (string) ($in['check_out'] ?? ''));
        if (!$dates) {
            $this->fail('check_out', 'Check-out must be after check-in (at most 365 nights).');
        }
        if ($isNew && $dates[0] < (new DateTimeImmutable($this->today(), new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d')) {
            $this->fail('check_in', 'A new reservation cannot start in the past.');
        }

        $rates = app(RateService::class)->forProperty($propertyId);
        $inv = $rates->inventory();
        $typeId = (string) ($in['room_type'] ?? '');
        $blockId = (string) ($in['group_block'] ?? '');
        $price = [];

        if ($blockId !== '') {
            $block = Record::query()->where('register', 'group_blocks')->where('property_id', $propertyId)->find($blockId);
            if (!$block) {
                $this->fail('group_block', 'This group block does not exist for this property.');
            }
            $b = (array) $block->data;
            if (!in_array($b['status'] ?? '', ['tentative', 'definite'], true)) {
                $this->fail('group_block', 'This group block is released: choose another block or none.');
            }
            if (($b['room_type'] ?? '') !== $typeId) {
                $this->fail('group_block', 'The block is for another room type.');
            }
            if ($dates[0] < $b['start'] || end($dates) > $b['end']) {
                $this->fail('group_block', 'The stay must be inside the block dates (' . $b['start'] . ' to ' . $b['end'] . ').');
            }
            $used = $this->pickedUp($propertyId, $blockId, $dates, $ignoreId);
            $full = array_keys(array_filter($used, fn ($n) => $n >= (int) $b['rooms']));
            if ($full) {
                $this->fail('group_block', 'The block has no room left on ' . $this->list($full) . '.');
            }
            if (isset($b['rate']) && $b['rate'] !== '') {
                $price['night_rate'] = (int) $b['rate'];
            }
            $price['in_block'] = true;
        }

        $price += $this->partners($in, $propertyId);

        $quote = $rates->quote([
            'room_type' => $typeId, 'rate_plan' => $in['rate_plan'] ?? '', 'package' => $in['package'] ?? '',
            'check_in' => $in['check_in'], 'check_out' => $in['check_out'],
            'adults' => (int) ($in['adults'] ?? 0), 'children' => (int) ($in['children'] ?? 0),
        ] + $price);
        if ($quote['errors']) {
            $this->fail('room_type', implode(' ', $quote['errors']));
        }

        if ($blockId === '') {
            $avail = $inv->availability($typeId, $dates, $ignoreId);
            $none = array_keys(array_filter($avail, fn ($a) => $a['available'] < 1));
            if ($none) {
                $this->fail('check_in', 'No room of this type is free on ' . $this->list($none) . '.');
            }
        }

        if ($isNew && $blockId === '') {
            $why = app(RevenueService::class)->stayProblem($propertyId, $typeId, (string) ($in['rate_plan'] ?? ''), $dates);   // Restrictions (7.2)
            if ($why !== null) {
                $this->fail('check_in', $why);
            }
        }

        if (($in['source'] ?? '') === 'online') {
            $s = $this->settings($propertyId);
            $n = count($dates);
            if (!empty($s['min_nights']) && $n < (int) $s['min_nights']) {
                $this->fail('check_out', 'Online bookings need at least ' . (int) $s['min_nights'] . ' nights.');
            }
            if (!empty($s['max_nights']) && $n > (int) $s['max_nights']) {
                $this->fail('check_out', 'Online bookings allow at most ' . (int) $s['max_nights'] . ' nights.');
            }
            if (!empty($s['window_days'])) {
                $limit = (new DateTimeImmutable($this->today(), new DateTimeZone('UTC')))->modify('+' . (int) $s['window_days'] . ' day')->format('Y-m-d');
                if ($dates[0] > $limit) {
                    $this->fail('check_in', 'Online bookings open ' . (int) $s['window_days'] . ' days ahead at most.');
                }
            }
        }
        return $quote;
    }

    /** Corporate account and agent of a stay: they must be active; the corporate discount goes into the price. */
    private function partners(array $in, string $propertyId): array
    {
        $extra = [];
        $corp = (string) ($in['corporate'] ?? '');
        if ($corp !== '') {
            $c = Record::query()->where('register', 'corporate_accounts')->find($corp);
            if (!$c || ($c->data['active'] ?? true) === false) {
                $this->fail('corporate', 'This corporate account is not active.');
            }
            if (!empty($c->data['discount_percent'])) {
                $extra['discount_percent'] = (string) $c->data['discount_percent'];
            }
        }
        $agent = (string) ($in['agent'] ?? '');
        if ($agent !== '') {
            $a = Record::query()->where('register', 'agents')->find($agent);
            if (!$a || ($a->data['active'] ?? true) === false) {
                $this->fail('agent', 'This agent is not active.');
            }
        }
        return $extra;
    }

    /** Validation hook of the Reservations register. */
    public function check(array $clean, ?Record $ignore): void
    {
        $pid = $this->propertyFor($ignore);
        $oldGuest = $ignore ? (string) ($ignore->data['guest'] ?? '') : '';
        $oldEmail = $ignore ? mb_strtolower((string) ($ignore->data['email'] ?? '')) : '';
        if ($ignore === null || (string) ($clean['guest'] ?? '') !== $oldGuest || mb_strtolower((string) ($clean['email'] ?? '')) !== $oldEmail) {
            $bad = app(GuestService::class)->blacklistedFor($clean['guest'] ?? null, $clean['email'] ?? null);
            if ($bad) {
                $this->fail('guest_name', 'This guest is blacklisted (' . ($bad->data['flag_reason'] ?? 'no reason written') . '). A manager must lift the blacklist before a booking is made.');
            }
        }
        if ($ignore && !in_array($ignore->data['status'] ?? 'confirmed', self::HOLDING, true)) {
            $what = (string) $ignore->data['status'] === 'checked_out' ? 'The guest has checked out: this reservation can no longer be changed.' : 'This reservation is ' . str_replace('_', '-', (string) $ignore->data['status']) . '. Reinstate it before changing it.';
            $this->fail('guest_name', $what);
        }
        if ($ignore && ($ignore->data['status'] ?? '') === 'checked_in') {
            // an in-house guest: the stay may be shortened or extended, but the guest, the arrival date and the room type stay
            foreach (['guest' => 'guest profile', 'room_type' => 'room type', 'check_in' => 'check-in date'] as $k => $label) {
                if ((string) ($clean[$k] ?? '') !== (string) ($ignore->data[$k] ?? '')) {
                    $this->fail($k === 'guest' ? 'guest_name' : $k, 'The guest is in-house: the ' . $label . ' cannot be changed. Use Room Move for another room.');
                }
            }
        }
        $in = $clean;
        if (($in['source'] ?? '') === '' && $ignore) {
            $in['source'] = $ignore->data['source'] ?? '';
        }
        $this->validateStay($in, $pid, $ignore ? (string) $ignore->id : null, $ignore === null);
    }

    private function nextNumber(): string
    {
        $n = Record::withTrashed()->where('register', 'reservations')->count() + 1;
        do {
            $number = 'R' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
            $n++;
        } while (Record::withTrashed()->where('register', 'reservations')->where('data->number', $number)->exists());
        return $number;
    }

    /** Save hook of the Reservations register: number, status and price. */
    public function prepare(array $data, ?Record $rec, User $by): array
    {
        $old = $rec ? (array) $rec->data : [];
        if ($rec === null) {
            $data['number'] = $this->nextNumber();
            $data['status'] = !empty($data['tentative']) ? 'tentative' : 'confirmed';
        } else {
            $data['number'] = $old['number'] ?? $this->nextNumber();
            $status = $old['status'] ?? 'confirmed';
            $data['status'] = in_array($status, self::ACTIVE, true) ? (!empty($data['tentative']) ? 'tentative' : 'confirmed') : $status;
        }
        $keys = ['room_type', 'rate_plan', 'package', 'group_block', 'corporate', 'check_in', 'check_out', 'adults', 'children'];
        $changed = $rec === null || !isset($old['total']);
        foreach ($keys as $k) {
            if (($old[$k] ?? null) !== ($data[$k] ?? null)) {
                $changed = true;
            }
        }
        if ($changed) {
            $data['total'] = $this->quote($data, $rec ? (string) $rec->property_id : $this->propertyFor(null))['total'];
        } else {
            $data['total'] = $old['total'];
        }
        // commission of the agent on the total (half up); recalculated every time
        $data['commission'] = 0;
        if (!empty($data['agent'])) {
            $a = Record::query()->where('register', 'agents')->find($data['agent']);
            $pct = $a ? (string) ($a->data['commission_percent'] ?? '0') : '0';
            $data['commission'] = (int) bcadd(bcdiv(bcmul((string) $data['total'], $pct, 6), '100', 6), '0.5', 0);
        }
        return $data;
    }

    /** Price of a reservation's stay (the same rules as the price check, with a group rate when the block has one). */
    public function quote(array $d, string $propertyId): array
    {
        $extra = [];
        if (!empty($d['group_block'])) {
            $block = Record::query()->where('register', 'group_blocks')->find($d['group_block']);
            $extra['in_block'] = true;
            if ($block && isset($block->data['rate']) && $block->data['rate'] !== '') {
                $extra['night_rate'] = (int) $block->data['rate'];
            }
        }
        $discount = [];
        if (!empty($d['corporate'])) {
            $c = Record::query()->where('register', 'corporate_accounts')->find($d['corporate']);
            if ($c && !empty($c->data['discount_percent'])) {
                $discount['discount_percent'] = (string) $c->data['discount_percent'];
            }
        }
        $extra += $discount;
        return app(RateService::class)->forProperty($propertyId)->quote([
            'room_type' => $d['room_type'] ?? '', 'rate_plan' => $d['rate_plan'] ?? '', 'package' => $d['package'] ?? '',
            'check_in' => $d['check_in'] ?? '', 'check_out' => $d['check_out'] ?? '',
            'adults' => (int) ($d['adults'] ?? 1), 'children' => (int) ($d['children'] ?? 0),
        ] + $extra);
    }

    /** Validation hook of the Group Blocks register. */
    public function checkBlock(array $clean, ?Record $ignore): void
    {
        $pid = $this->propertyFor($ignore);
        $dates = $this->nights((string) ($clean['start'] ?? ''), date('Y-m-d', strtotime(($clean['end'] ?? '') . ' +1 day')));
        if (!$dates) {
            $this->fail('end', 'The last night must not be before the first night (at most 365 nights).');
        }
        $rooms = (int) ($clean['rooms'] ?? 0);
        if ($rooms < 1) {
            $this->fail('rooms', 'Hold at least 1 room.');
        }
        if (($clean['status'] ?? '') === 'released') {
            return;
        }
        $inv = app(RateService::class)->forProperty($pid)->inventory();
        $avail = $inv->availability((string) $clean['room_type'], $dates, null, $ignore ? (string) $ignore->id : null);
        $short = array_keys(array_filter($avail, fn ($a) => $a['available'] < $rooms));
        if ($short) {
            $this->fail('rooms', 'Not enough free rooms of this type on ' . $this->list($short) . '.');
        }
        if ($ignore) {
            $picked = $this->pickedUp($pid, (string) $ignore->id, $dates, null);
            if ($picked && max($picked) > $rooms) {
                $this->fail('rooms', max($picked) . ' reservations already use this block on one night: you cannot hold fewer rooms.');
            }
        }
    }

    /* ------------------------------ status changes ------------------------------ */

    /** Writes status/room fields of a reservation and logs the change (used by the status buttons and by the Front Desk). */
    public function update(Record $rec, array $changes, string $action): void
    {
        $this->patch($rec, $changes, $action);
    }

    private function patch(Record $rec, array $changes, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        $ctx = app(TenantContext::class);
        app(AuditService::class)->log('record.updated', $rec, ['register' => 'reservations', 'fields' => array_keys($changes), 'action' => $action], $ctx->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    /** Price of the first night as the guest was quoted it (group rate and corporate discount included). */
    private function firstNight(Record $rec): int
    {
        $d = (array) $rec->data;
        $q = $this->quote($d, (string) $rec->property_id);
        if (!empty($q['nights'])) {
            return (int) $q['nights'][0]['amount'];
        }
        return app(RateService::class)->forProperty((string) $rec->property_id)
            ->nightRate((string) ($d['room_type'] ?? ''), ($d['rate_plan'] ?? '') !== '' ? (string) $d['rate_plan'] : null, (string) $d['check_in'])['amount'];
    }

    /** What cancelling now would cost, in minor units. */
    public function cancellationFee(Record $rec, bool $noShow = false): int
    {
        $d = (array) $rec->data;
        if (($d['status'] ?? '') !== 'confirmed') {
            return 0;
        }
        if ($noShow) {
            return $this->firstNight($rec);
        }
        $plan = !empty($d['rate_plan']) ? Record::query()->where('register', 'rate_plans')->find($d['rate_plan']) : null;
        if (!$plan) {
            return 0;
        }
        $pd = (array) $plan->data;
        $days = (int) (new DateTimeImmutable($this->today(), new DateTimeZone('UTC')))->diff(new DateTimeImmutable((string) $d['check_in'], new DateTimeZone('UTC')))->format('%r%a');
        $late = ($pd['refundable'] ?? true) === false || $days < (int) ($pd['cancel_days'] ?? 0);
        return $late ? $this->firstNight($rec) : 0;
    }

    private function mustBe(Record $rec, array $statuses, string $what): void
    {
        if (!in_array($rec->data['status'] ?? '', $statuses, true)) {
            throw new \InvalidArgumentException('This reservation is ' . str_replace('_', '-', (string) ($rec->data['status'] ?? '?')) . ': it cannot be ' . $what . '.');
        }
    }

    public function confirm(Record $rec): void
    {
        $this->mustBe($rec, ['tentative'], 'confirmed');
        $this->patch($rec, ['status' => 'confirmed', 'tentative' => false], 'confirm');
    }

    public function cancel(Record $rec, string $reason): int
    {
        $this->mustBe($rec, self::ACTIVE, 'cancelled');
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Write the reason for the cancellation.');
        }
        $fee = $this->cancellationFee($rec);
        $this->patch($rec, ['status' => 'cancelled', 'cancel_reason' => mb_substr($reason, 0, 190), 'cancel_fee' => $fee, 'cancelled_on' => $this->today()], 'cancel');
        return $fee;
    }

    public function noShow(Record $rec, ?string $day = null): int
    {
        $this->mustBe($rec, self::ACTIVE, 'marked as a no-show');
        $day = $day ?? $this->today();
        if ($day < (string) $rec->data['check_in']) {
            throw new \InvalidArgumentException('A no-show can only be recorded from the arrival date (' . $rec->data['check_in'] . ').');
        }
        $fee = $this->cancellationFee($rec, true);
        $this->patch($rec, ['status' => 'no_show', 'cancel_reason' => 'Did not arrive', 'cancel_fee' => $fee, 'cancelled_on' => $day], 'no_show');
        return $fee;
    }

    public function reinstate(Record $rec): void
    {
        $this->mustBe($rec, ['cancelled', 'no_show'], 'reinstated');
        $d = (array) $rec->data;
        $this->validateStay($d, (string) $rec->property_id, (string) $rec->id, false);
        $this->patch($rec, ['status' => 'confirmed', 'tentative' => false, 'cancel_reason' => null, 'cancel_fee' => null, 'cancelled_on' => null], 'reinstate');
    }
}
