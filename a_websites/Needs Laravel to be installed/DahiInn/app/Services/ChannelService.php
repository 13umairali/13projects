<?php
// Dahiinn P7.S2 ID-0008 LOCKED R3

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Registers;
use Illuminate\Validation\ValidationException;

/**
 * Channel Manager (sub-phase 7.1). There is NO live connection to any booking site: a channel is a record with its own codes, a mapping
 * of Dahiinn room types to the channel's room codes, a PUSH that prepares the rates and free rooms for a date range (downloaded as a file
 * and uploaded to the channel by hand, then marked as sent), and a list of channel bookings (typed or imported) that become real
 * reservations with one button. Everything that happens is written to the sync log.
 *
 *  - Channel: active / paused / closed. A paused or closed channel gets no push and no new booking.
 *  - Channel booking: waiting -> booked (a reservation exists) | failed (the reason is kept; fix and try again) | cancelled.
 *  - Overbooking cannot happen through this screen: the reservation is made by the normal reservation rules, which refuse a full night.
 */
class ChannelService
{
    public const KINDS = ['ota', 'gds', 'metasearch', 'own', 'wholesaler', 'other'];
    public const STATUS = ['active', 'paused', 'closed'];
    public const MAX_DAYS = 366;

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function find(string $register, $id): ?Record
    {
        return $id === null || $id === '' ? null : Record::query()->where('register', $register)->find($id);
    }

    private function isDate(string $d): bool
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }

    private function now(): string
    {
        return now()->utc()->format('Y-m-d H:i');
    }

    private function nameOf(?User $u): string
    {
        return $u ? (string) ($u->name ?? $u->user_code ?? '') : '';
    }

    private function touch(Record $rec, array $changes, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => $rec->register, 'fields' => array_keys($changes), 'action' => $action], app(\App\Support\TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    private function make(string $register, ?string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        if ($propertyId !== null && $propertyId !== '') {
            $rec->property_id = $propertyId;
        }
        $rec->save();
        app(AuditService::class)->log('record.created', $rec, ['register' => $register, 'fields' => array_keys($data)], app(\App\Support\TenantContext::class)->accountId(), $propertyId);
        app(RecordService::class)->flushCache();
        return $rec;
    }

    private function keep(array $data, ?Record $rec, array $defaults): array
    {
        $old = $rec ? (array) $rec->data : [];
        foreach ($defaults as $k => $v) {
            $data[$k] = $old[$k] ?? $v;
        }
        return $data;
    }

    private function pid(?Record $rec = null): string
    {
        return app(ReservationService::class)->propertyFor($rec);
    }

    /* ============================== register hooks ============================== */

    public function checkChannel(array $clean, ?Record $existing): void
    {
        if (!preg_match('/^[A-Za-z0-9_-]{2,20}$/', trim((string) ($clean['code'] ?? '')))) {
            $this->bad('code', 'The code has 2 to 20 letters, digits, - or _ (no spaces).');
        }
        foreach (Record::query()->where('register', 'channels')->get() as $o) {
            if ((!$existing || $o->id !== $existing->id) && strcasecmp((string) ($o->data['code'] ?? ''), trim((string) $clean['code'])) === 0) {
                $this->bad('code', 'This code is already used by another channel.');
            }
        }
        if (!in_array($clean['kind'] ?? '', self::KINDS, true)) {
            $this->bad('kind', 'Choose the kind of channel.');
        }
        if (!in_array($clean['status'] ?? '', self::STATUS, true)) {
            $this->bad('status', 'Choose active, paused or closed.');
        }
        foreach (['rate_adjust' => [-90, 300, 'The rate adjustment is from -90 to 300 percent.'], 'commission_percent' => [0, 100, 'The commission is from 0 to 100 percent.']] as $f => [$lo, $hi, $msg]) {
            $v = trim((string) ($clean[$f] ?? ''));
            if ($v !== '' && (!is_numeric($v) || (float) $v < $lo || (float) $v > $hi)) {
                $this->bad($f, $msg);
            }
        }
    }

    public function prepareChannel(array $data, ?Record $rec, User $by): array
    {
        $data['code'] = strtoupper(trim((string) ($data['code'] ?? '')));
        return $this->keep($data, $rec, ['last_push' => '']);
    }

    public function checkMap(array $clean, ?Record $existing): void
    {
        $ch = $this->find('channels', $clean['channel'] ?? null);
        if (!$ch) {
            $this->bad('channel', 'Choose the channel.');
        }
        $rt = $this->find('room_types', $clean['room_type'] ?? null);
        if (!$rt) {
            $this->bad('room_type', 'Choose the room type.');
        }
        $plan = (string) ($clean['rate_plan'] ?? '');
        if ($plan !== '' && !$this->find('rate_plans', $plan)) {
            $this->bad('rate_plan', 'Choose a rate plan of this hotel, or leave it blank.');
        }
        $er = trim((string) ($clean['external_room'] ?? ''));
        $ep = trim((string) ($clean['external_rate'] ?? ''));
        if (!preg_match('/^[\w.\-\/ ]{1,40}$/u', $er) || ($ep !== '' && !preg_match('/^[\w.\-\/ ]{1,40}$/u', $ep))) {
            $this->bad('external_room', 'The channel codes are up to 40 letters, digits, space, - . _ or /.');
        }
        foreach (Record::query()->where('register', 'channel_maps')->get() as $m) {
            if ($existing && $m->id === $existing->id) {
                continue;
            }
            $d = (array) $m->data;
            if (($d['channel'] ?? '') !== (string) $ch->id) {
                continue;
            }
            if (($d['room_type'] ?? '') === (string) $rt->id && (string) ($d['rate_plan'] ?? '') === $plan) {
                $this->bad('room_type', 'This room type and rate plan are already mapped on this channel.');
            }
            if (strcasecmp((string) ($d['external_room'] ?? ''), $er) === 0 && strcasecmp(trim((string) ($d['external_rate'] ?? '')), $ep) === 0) {
                $this->bad('external_room', 'This room and rate code of the channel is already used by another mapping.');
            }
        }
    }

    public function checkBooking(array $clean, ?Record $existing): void
    {
        $ch = $this->find('channels', $clean['channel'] ?? null);
        if (!$ch) {
            $this->bad('channel', 'Choose the channel.');
        }
        if (($ch->data['status'] ?? '') === 'closed') {
            $this->bad('channel', 'This channel is closed: no booking can be added.');
        }
        $ref = trim((string) ($clean['external_ref'] ?? ''));
        if ($ref === '' || mb_strlen($ref) > 60) {
            $this->bad('external_ref', 'Write the booking number of the channel (up to 60 characters).');
        }
        foreach (Record::query()->where('register', 'channel_bookings')->get() as $b) {
            if ($existing && $b->id === $existing->id) {
                continue;
            }
            if (($b->data['channel'] ?? '') === (string) $ch->id && strcasecmp((string) ($b->data['external_ref'] ?? ''), $ref) === 0) {
                $this->bad('external_ref', 'This booking number is already recorded for this channel.');
            }
        }
        $a = trim((string) ($clean['adults'] ?? ''));
        if (!ctype_digit($a) || (int) $a < 1 || (int) $a > 20) {
            $this->bad('adults', 'Write the adults from 1 to 20.');
        }
        $c = trim((string) ($clean['children'] ?? ''));
        if ($c !== '' && (!ctype_digit($c) || (int) $c > 20)) {
            $this->bad('children', 'Write the children from 0 to 20.');
        }
        if ($existing && in_array($existing->data['status'] ?? 'new', ['booked', 'cancelled'], true)) {
            foreach (['channel', 'external_ref', 'guest_name', 'external_room', 'external_rate', 'check_in', 'check_out', 'adults', 'children'] as $k) {
                if ((string) ($clean[$k] ?? '') !== (string) ($existing->data[$k] ?? '')) {
                    $this->bad($k, 'This booking is already ' . $existing->data['status'] . ': only the phone, e-mail and notes can change. Change the reservation itself at Reservations.');
                }
            }
        }
    }

    public function prepareBooking(array $data, ?Record $rec, User $by): array
    {
        $data['external_ref'] = trim((string) ($data['external_ref'] ?? ''));
        return $this->keep($data, $rec, ['status' => 'new', 'reservation' => '', 'message' => '']);
    }

    /* ============================== mapping ============================== */

    public function mapFor(string $channelId, string $room, ?string $rate): ?Record
    {
        $best = null;
        foreach (Record::query()->where('register', 'channel_maps')->get() as $m) {
            $d = (array) $m->data;
            if (($d['channel'] ?? '') !== $channelId || empty($d['active']) || strcasecmp((string) ($d['external_room'] ?? ''), trim($room)) !== 0) {
                continue;
            }
            $mr = trim((string) ($d['external_rate'] ?? ''));
            if ($mr === '' ) {
                $best = $best ?? $m;
            } elseif ($rate !== null && strcasecmp($mr, trim($rate)) === 0) {
                return $m;
            }
        }
        return $best;
    }

    /* ============================== push (rates and free rooms) ============================== */

    private function checkRange(string $from, int $days): void
    {
        if (!$this->isDate($from)) {
            $this->fail('Write the first date as year-month-day.');
        }
        if ($days < 1 || $days > self::MAX_DAYS) {
            $this->fail('Write the number of days from 1 to ' . self::MAX_DAYS . '.');
        }
    }

    /** The rows a channel would receive: for each active mapping and date the free rooms, the rate and the minimum stay. */
    public function pushPlan(Record $ch, string $from, int $days): array
    {
        $this->checkRange($from, $days);
        $pid = $this->pid($ch);
        $rates = app(RateService::class)->forProperty($pid);
        $inv = $rates->inventory();
        $dates = \App\Services\InventoryService::dates($from, $days);
        $adjust = trim((string) ($ch->data['rate_adjust'] ?? '')) === '' ? 0 : $ch->data['rate_adjust'];
        $rows = [];
        $maps = 0;
        $rev = app(RevenueService::class);
        foreach (Record::query()->where('register', 'channel_maps')->get() as $m) {
            $d = (array) $m->data;
            if (($d['channel'] ?? '') !== (string) $ch->id || empty($d['active'])) {
                continue;
            }
            $rt = $this->find('room_types', $d['room_type'] ?? null);
            if (!$rt || empty($rt->data['active'])) {
                continue;
            }
            $maps++;
            $plan = !empty($d['rate_plan']) ? $this->find('rate_plans', $d['rate_plan']) : null;
            $minStay = $plan && ctype_digit((string) ($plan->data['min_stay'] ?? '')) && (int) $plan->data['min_stay'] > 0 ? (int) $plan->data['min_stay'] : 1;
            $av = $inv->availability((string) $rt->id, $dates);
            foreach ($dates as $date) {
                $base = $rates->nightRate((string) $rt->id, $plan ? (string) $plan->id : null, $date)['amount'];
                $res = $rev->restrictionsOn($pid, (string) $rt->id, $plan ? (string) $plan->id : null, $date);   // Restrictions (7.2)
                $rows[] = [
                    'date' => $date, 'room_type' => (string) $rt->title, 'room_code' => (string) ($d['external_room'] ?? ''), 'rate_code' => trim((string) ($d['external_rate'] ?? '')),
                    'available' => (int) $av[$date]['available'], 'stop_sell' => (bool) $av[$date]['stop'] || (int) $av[$date]['available'] === 0,
                    'rate_minor' => \App\Services\RateService::percent((int) $base, $adjust), 'min_stay' => max($minStay, (int) ($res['min_stay'] ?? 0)),
                    'max_stay' => (int) ($res['max_stay'] ?? 0), 'closed_arrival' => isset($res['closed_arrival']), 'closed_departure' => isset($res['closed_departure']),
                ];
            }
        }
        return ['rows' => $rows, 'maps' => $maps, 'dates' => $dates, 'checksum' => sha1(json_encode($rows))];
    }

    /** Prepares a push and writes it to the sync log. The channel is NOT contacted. */
    public function pushPrepare(Record $ch, string $from, int $days, User $by): array
    {
        if (($ch->data['status'] ?? '') !== 'active') {
            $this->fail('This channel is ' . ($ch->data['status'] ?? '?') . ': only an active channel gets a push.');
        }
        $plan = $this->pushPlan($ch, $from, $days);
        if ($plan['maps'] === 0) {
            $this->fail('This channel has no active mapping with an active room type. Map at least one room type first.');
        }
        $to = end($plan['dates']);
        $log = $this->log($ch, 'push', 'rates and availability', 'prepared', $from, (string) $to, count($plan['rows']), $plan['checksum'], count($plan['rows']) . ' rows for ' . $plan['maps'] . ' mapped room(s), ' . $from . ' to ' . $to . '. Upload the file to the channel, then mark it as sent.', $by);
        $this->touch($ch, ['last_push' => $this->now() . ' (' . $days . ' days, ' . count($plan['rows']) . ' rows)'], 'push_prepared');
        return ['plan' => $plan, 'log' => $log];
    }

    /** The file for the channel's own extranet or import tool. Amounts are decimal strings in the hotel's currency. */
    public function pushFile(Record $ch, string $from, int $days): array
    {
        $plan = $this->pushPlan($ch, $from, $days);
        $cur = app(RecordService::class)->currency();
        $rows = array_map(fn ($r) => [
            'date' => $r['date'], 'room_code' => $r['room_code'], 'rate_code' => $r['rate_code'], 'available' => $r['available'], 'stop_sell' => $r['stop_sell'],
            'rate' => \App\Support\Money::fromMinor($r['rate_minor'], $cur), 'currency' => $cur, 'min_stay' => $r['min_stay'],
            'max_stay' => $r['max_stay'], 'closed_arrival' => $r['closed_arrival'], 'closed_departure' => $r['closed_departure'],
        ], $plan['rows']);
        return ['channel' => (string) ($ch->data['code'] ?? ''), 'generated_at' => $this->now() . ' UTC', 'from' => $from, 'days' => $days, 'checksum' => $plan['checksum'], 'rows' => $rows];
    }

    public function markSent(string $logId, User $by): void
    {
        $l = $this->find('channel_log', $logId);
        if (!$l || ($l->data['kind'] ?? '') !== 'rates and availability') {
            $this->fail('This sync line was not found.');
        }
        if (($l->data['status'] ?? '') !== 'prepared') {
            $this->fail('Only a prepared push can be marked as sent.');
        }
        $this->touch($l, ['status' => 'sent', 'message' => rtrim((string) $l->data['message']) . ' Marked as sent by ' . $this->nameOf($by) . ' on ' . $this->now() . '.'], 'push_sent');
    }

    /* ============================== channel bookings ============================== */

    private function problem(Record $b, string $message, User $by): array
    {
        $this->touch($b, ['status' => 'failed', 'message' => mb_substr($message, 0, 190)], 'booking_failed');
        $this->log($this->find('channels', $b->data['channel'] ?? null), 'pull', 'booking', 'failed', (string) ($b->data['check_in'] ?? ''), (string) ($b->data['check_out'] ?? ''), 1, '', (string) ($b->data['external_ref'] ?? '') . ': ' . $message, $by);
        return ['ok' => false, 'message' => $message, 'reservation' => null];
    }

    /** Makes the reservation of a waiting (or failed) channel booking through the normal reservation rules. */
    public function book(Record $b, User $by): array
    {
        $st = (string) ($b->data['status'] ?? 'new');
        if (!in_array($st, ['new', 'failed'], true)) {
            $this->fail('This booking is ' . $st . ': it cannot be booked again.');
        }
        $ch = $this->find('channels', $b->data['channel'] ?? null);
        if (!$ch || ($ch->data['status'] ?? '') !== 'active') {
            return $this->problem($b, 'The channel is ' . ($ch ? $ch->data['status'] : 'missing') . ': only an active channel can book.', $by);
        }
        $map = $this->mapFor((string) $ch->id, (string) ($b->data['external_room'] ?? ''), $b->data['external_rate'] ?? null);
        if (!$map) {
            return $this->problem($b, 'No active mapping for the room code "' . ($b->data['external_room'] ?? '') . '". Add it under Mapping, then try again.', $by);
        }
        $d = (array) $b->data;
        $input = array_filter([
            'guest_name' => $d['guest_name'] ?? '', 'phone' => $d['phone'] ?? '', 'email' => $d['email'] ?? '',
            'room_type' => $map->data['room_type'] ?? '', 'rate_plan' => $map->data['rate_plan'] ?? '',
            'check_in' => $d['check_in'] ?? '', 'check_out' => $d['check_out'] ?? '', 'adults' => (string) ($d['adults'] ?? '1'), 'children' => (string) ($d['children'] ?? ''),
            'source' => 'online', 'notes' => 'Booked through ' . ($ch->data['name'] ?? 'a channel') . ', booking number ' . ($d['external_ref'] ?? ''),
        ], fn ($v) => $v !== '' && $v !== null);
        $svc = app(RecordService::class);
        $reg = Registers::get('reservations');
        try {
            $res = $svc->save($reg, null, $svc->validate($reg, $input, true), $by);
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();
            return $this->problem($b, (string) ($first ?: 'The reservation was refused.'), $by);
        }
        $svc->flushCache();
        $this->touch($b, ['status' => 'booked', 'reservation' => (string) $res->id, 'message' => 'Reservation ' . ($res->data['number'] ?? '') . ' made on ' . $this->now() . '.'], 'booked');
        $this->log($ch, 'pull', 'booking', 'ok', (string) $d['check_in'], (string) $d['check_out'], 1, '', (string) ($d['external_ref'] ?? '') . ': reservation ' . ($res->data['number'] ?? '') . ' made.', $by);
        return ['ok' => true, 'message' => 'Reservation ' . ($res->data['number'] ?? '') . ' is made.', 'reservation' => $res];
    }

    /** The channel cancelled the booking: the reservation is cancelled too (when it can still be). */
    public function cancelBooking(Record $b, ?string $reason, User $by): void
    {
        $st = (string) ($b->data['status'] ?? 'new');
        if ($st === 'cancelled') {
            $this->fail('This booking is already cancelled.');
        }
        $reason = trim((string) $reason) !== '' ? trim((string) $reason) : 'Cancelled by the channel';
        if ($st === 'booked') {
            $res = $this->find('reservations', $b->data['reservation'] ?? null);
            if ($res) {
                try {
                    app(ReservationService::class)->cancel($res, 'Channel: ' . $reason);
                } catch (\InvalidArgumentException $e) {
                    $this->fail($e->getMessage() . ' Handle it at the front desk.');
                }
            }
        }
        $this->touch($b, ['status' => 'cancelled', 'message' => mb_substr('Cancelled on ' . $this->now() . ': ' . $reason, 0, 190)], 'cancelled');
        $this->log($this->find('channels', $b->data['channel'] ?? null), 'pull', 'booking', 'ok', (string) ($b->data['check_in'] ?? ''), (string) ($b->data['check_out'] ?? ''), 1, '', (string) ($b->data['external_ref'] ?? '') . ': cancelled (' . $reason . ').', $by);
    }

    /* ============================== log, facts ============================== */

    public function log(?Record $ch, string $direction, string $kind, string $status, string $from, string $to, int $rows, string $checksum, string $message, ?User $by): Record
    {
        return $this->make('channel_log', $ch && $ch->property_id ? (string) $ch->property_id : null, [
            'channel' => $ch ? (string) $ch->id : '', 'direction' => $direction, 'kind' => $kind, 'status' => $status, 'from' => $from, 'to' => $to,
            'rows' => $rows, 'checksum' => $checksum, 'message' => mb_substr($message, 0, 190), 'by' => $this->nameOf($by), 'at' => $this->now(),
        ], $message);
    }

    public function logs(int $limit = 200): array
    {
        return Record::query()->where('register', 'channel_log')->orderByDesc('created_at')->limit($limit)->get()->all();
    }

    public function facts(?User $u = null): array
    {
        $count = fn (string $reg, ?string $field = null, ?string $val = null) => $field === null
            ? Record::query()->where('register', $reg)->count()
            : Record::query()->where('register', $reg)->where('data->' . $field, $val)->count();
        return [
            'active' => $count('channels', 'status', 'active'), 'paused' => $count('channels', 'status', 'paused'), 'maps' => $count('channel_maps'),
            'waiting' => $count('channel_bookings', 'status', 'new'), 'failed' => $count('channel_bookings', 'status', 'failed'),
            'prepared' => $count('channel_log', 'status', 'prepared'),
        ];
    }
}
