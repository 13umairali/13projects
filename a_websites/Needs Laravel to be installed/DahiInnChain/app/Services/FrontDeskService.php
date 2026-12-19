<?php
// Dahiinn P2.S5 ID-0006 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Registers;
use App\Support\TenantContext;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of the Front Desk (arrivals, check-in, check-out, room move, walk-in, night audit, shift handover).
 *
 *  - "Today" is the business date in the time zone of the person (their own, else the property's, else the chain's, else UTC).
 *  - Check-in: a CONFIRMED reservation, on or after its arrival date and before its departure date, into a room of the booked type that is
 *    sellable (not out of order / out of service), clean or inspected (a dirty room only with a manager's approval) and not occupied.
 *    A registration card (nationality, ID, signature) is written in the same step.
 *  - Check-out: the reservation becomes "checked out", the room becomes DIRTY (housekeeping cleans it), and loyalty points are earned
 *    (assumption, confirm please: 10 points per night stayed when the reservation has a guest profile). An early departure is allowed.
 *  - Room move: only for a guest who is in-house; the new room must be free and clean; the old room becomes dirty; every move is kept in the
 *    reservation's room history with its reason. The price is not changed by a move.
 *  - Night audit: closes the business day one day at a time, in order and posts the room charge of the night to every in-house folio. It is blocked while a guest who should have left is still in-house,
 *    and while arrivals of that day are unresolved (unless the person chooses to mark them as no-shows).
 *  - Shift handover: written by one shift, acknowledged by a DIFFERENT person.
 */
class FrontDeskService
{
    public const POINTS_PER_NIGHT = 10;
    public const UNSELLABLE = ['out_of_order', 'out_of_service'];

    /** The business date (Y-m-d) in the time zone of the person. */
    public function today(?User $user = null): string
    {
        return $this->now($user)->format('Y-m-d');
    }

    /** Now, as the text a date-time field keeps (Y-m-dTH:i). */
    public function stamp(?User $user = null): string
    {
        return $this->now($user)->format('Y-m-d\TH:i');
    }

    private function now(?User $user = null): DateTimeImmutable
    {
        $user = $user ?? Auth::user();
        try {
            $tz = new DateTimeZone(app(FormatService::class)->zoneFor($user));
        } catch (\Throwable $e) {
            $tz = new DateTimeZone('UTC');
        }
        return new DateTimeImmutable('now', $tz);
    }

    private function res(): ReservationService
    {
        return app(ReservationService::class);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function nightsBetween(string $in, string $out): int
    {
        $a = new DateTimeImmutable($in, new DateTimeZone('UTC'));
        $b = new DateTimeImmutable($out, new DateTimeZone('UTC'));
        return max(0, (int) $a->diff($b)->format('%r%a'));
    }

    /* ------------------------------ lists ------------------------------ */

    private function row(Record $r): array
    {
        $d = (array) $r->data;
        $records = app(RecordService::class);
        return [
            'id' => (string) $r->id, 'number' => (string) ($d['number'] ?? ''), 'guest' => (string) ($d['guest_name'] ?? ''),
            'status' => (string) ($d['status'] ?? ''), 'in' => (string) ($d['check_in'] ?? ''), 'out' => (string) ($d['check_out'] ?? ''),
            'type' => $records->titleOf('room_types', $d['room_type'] ?? null),
            'room' => !empty($d['room']) ? $records->titleOf('rooms', $d['room']) : '',
            'heads' => (int) ($d['adults'] ?? 0) + (int) ($d['children'] ?? 0), 'total' => (int) ($d['total'] ?? 0),
            'phone' => (string) ($d['phone'] ?? ''), 'arrived' => (string) ($d['arrived_at'] ?? ''), 'departed' => (string) ($d['departed_at'] ?? ''),
        ];
    }

    private function q()
    {
        return Record::query()->where('register', 'reservations');
    }

    /** Guests expected on $day (and, for today, the late ones whose arrival date has passed), plus the ones already in. */
    public function arrivals(string $day, string $today): array
    {
        $rows = [];
        $q = $this->q()->whereIn('data->status', ['tentative', 'confirmed']);
        $day === $today ? $q->where('data->check_in', '<=', $day) : $q->where('data->check_in', $day);
        foreach ($q->orderBy('data->check_in')->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            $row['state'] = $row['in'] < $day ? 'late' : 'expected';
            $rows[] = $row;
        }
        foreach ($this->q()->whereIn('data->status', ['checked_in', 'checked_out'])->where('data->check_in', $day)->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            $row['state'] = 'arrived';
            $rows[] = $row;
        }
        return $rows;
    }

    /** Guests due to leave on $day (and, for today, the ones who should have left already), plus the ones already gone. */
    public function departures(string $day, string $today): array
    {
        $rows = [];
        $q = $this->q()->where('data->status', 'checked_in');
        $day === $today ? $q->where('data->check_out', '<=', $day) : $q->where('data->check_out', $day);
        foreach ($q->orderBy('data->check_out')->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            $row['state'] = $row['out'] < $day ? 'overdue' : 'due';
            $rows[] = $row;
        }
        foreach ($this->q()->where('data->status', 'checked_out')->where('data->departed_at', 'like', $day . '%')->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            $row['state'] = 'left';
            $rows[] = $row;
        }
        return $rows;
    }

    public function inHouse(): array
    {
        $rows = [];
        foreach ($this->q()->where('data->status', 'checked_in')->orderBy('title')->limit(500)->get() as $r) {
            $rows[] = $this->row($r);
        }
        return $rows;
    }

    /** Search page of check-in / check-out / room move: reservations of one status whose number, guest or room matches the text. */
    public function find(string $mode, string $text, string $today): array
    {
        $text = mb_strtolower(trim($text));
        $q = $this->q();
        if ($mode === 'check_in') {
            $q->where('data->status', 'confirmed')->where('data->check_in', '<=', $today)->where('data->check_out', '>', $today);
        } else {
            $q->where('data->status', 'checked_in');
        }
        $rows = [];
        foreach ($q->orderBy('data->check_in')->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            if ($text !== '' && strpos(mb_strtolower($row['number'] . ' ' . $row['guest'] . ' ' . $row['room']), $text) === false) {
                continue;
            }
            $rows[] = $row;
        }
        return $rows;
    }

    /* ------------------------------ rooms ------------------------------ */

    /** The room of this property, or a ValidationException. */
    private function roomOf(string $roomId, string $propertyId, string $field): Record
    {
        $room = Record::query()->where('register', 'rooms')->where('property_id', $propertyId)->find($roomId);
        if (!$room) {
            $this->fail($field, 'Choose a room of this property.');
        }
        return $room;
    }

    /** The in-house reservation that uses this room right now, other than $ignoreId. */
    public function occupant(string $roomId, ?string $ignoreId = null): ?Record
    {
        $q = $this->q()->where('data->status', 'checked_in')->where('data->room', $roomId);
        if ($ignoreId !== null) {
            $q->where('id', '!=', $ignoreId);
        }
        return $q->first();
    }

    /** Rooms the guest could be given: room id => [number, status, occupied, type id, usable]. */
    public function roomChoices(string $propertyId, ?string $typeId, ?string $ignoreId = null): array
    {
        $out = [];
        $q = Record::query()->where('register', 'rooms')->where('property_id', $propertyId);
        if ($typeId !== null) {
            $q->where('data->room_type', $typeId);
        }
        $taken = [];
        foreach ($this->q()->where('property_id', $propertyId)->where('data->status', 'checked_in')->get(['id', 'data']) as $r) {
            if (!empty($r->data['room'])) {
                $taken[(string) $r->data['room']] = (string) $r->id;
            }
        }
        foreach ($q->orderBy('title')->limit(500)->get() as $room) {
            $d = (array) $room->data;
            $status = (string) ($d['status'] ?? 'clean');
            $occ = isset($taken[(string) $room->id]) && (string) $taken[(string) $room->id] !== (string) $ignoreId;
            $out[(string) $room->id] = [
                'number' => (string) $room->title, 'status' => $status, 'occupied' => $occ, 'type' => (string) ($d['room_type'] ?? ''),
                'usable' => !$occ && !in_array($status, self::UNSELLABLE, true),
            ];
        }
        return $out;
    }

    /** The room must be usable now. A dirty room needs $override (a manager's approval). */
    private function mustBeReady(Record $room, bool $override, string $field, ?string $ignoreResId = null): void
    {
        $status = (string) ($room->data['status'] ?? 'clean');
        if (in_array($status, self::UNSELLABLE, true)) {
            $this->fail($field, 'Room ' . $room->title . ' is ' . str_replace('_', ' ', $status) . ' and cannot be given to a guest.');
        }
        $by = $this->occupant((string) $room->id, $ignoreResId);
        if ($by) {
            $this->fail($field, 'Room ' . $room->title . ' is occupied by ' . ($by->data['guest_name'] ?? 'another guest') . ' (' . ($by->data['number'] ?? '') . ').');
        }
        if (!in_array($status, ['clean', 'inspected'], true) && !$override) {
            $this->fail($field, 'Room ' . $room->title . ' is not clean yet (' . $status . '). Choose a clean room, or ask a manager to approve a dirty room.');
        }
    }

    private function setRoomStatus(?string $roomId, string $status): void
    {
        if (!$roomId) {
            return;
        }
        $room = Record::query()->where('register', 'rooms')->find($roomId);
        if ($room && !in_array($room->data['status'] ?? '', self::UNSELLABLE, true)) {
            $room->fill(['data' => array_merge((array) $room->data, ['status' => $status])])->save();
            app(AuditService::class)->log('record.updated', $room, ['register' => 'rooms', 'fields' => ['status'], 'action' => 'front_desk'], app(TenantContext::class)->accountId(), $room->property_id);
            app(RecordService::class)->flushCache();
        }
    }

    /* ------------------------------ check-in ------------------------------ */

    /** The stored ID number of the guest profile (kept encrypted), or ''. */
    private function storedId(array $d): string
    {
        if (empty($d['guest'])) {
            return '';
        }
        $g = Record::query()->where('register', 'guests')->find($d['guest']);
        return $g ? (string) (app(RecordService::class)->decrypt($g)['id_number'] ?? '') : '';
    }

    /**
     * Checks a guest in. $card = the registration card fields (guest_name, nationality, id_type, id_number, address, purpose, companions, vehicle, signed_name).
     * @return Record the registration card
     */
    public function checkIn(Record $rec, string $roomId, array $card, User $by, bool $override = false): Record
    {
        $d = (array) $rec->data;
        $status = (string) ($d['status'] ?? '');
        if ($status === 'tentative') {
            throw new \InvalidArgumentException('This reservation is still tentative: confirm it first.');
        }
        if ($status !== 'confirmed') {
            throw new \InvalidArgumentException('This reservation is ' . str_replace('_', '-', $status) . ': it cannot be checked in.');
        }
        $today = $this->today($by);
        if ($today < (string) $d['check_in']) {
            throw new \InvalidArgumentException('The guest arrives on ' . $d['check_in'] . ': check-in opens on that day.');
        }
        if ($today >= (string) $d['check_out']) {
            throw new \InvalidArgumentException('The planned departure (' . $d['check_out'] . ') has passed: change the dates of the reservation first.');
        }
        $room = $this->roomOf($roomId, (string) $rec->property_id, 'room');
        if ((string) ($room->data['room_type'] ?? '') !== (string) ($d['room_type'] ?? '')) {
            $this->fail('room', 'Room ' . $room->title . ' is not of the booked type.');
        }
        $this->mustBeReady($room, $override, 'room', (string) $rec->id);

        $records = app(RecordService::class);
        $reg = Registers::get('registration_cards');
        $input = [
            'guest_name' => trim((string) ($card['guest_name'] ?? '')) !== '' ? $card['guest_name'] : ($d['guest_name'] ?? ''),
            'nationality' => strtoupper(trim((string) ($card['nationality'] ?? ''))),
            'id_type' => $card['id_type'] ?? '', 'id_number' => trim((string) ($card['id_number'] ?? '')),
            'address' => $card['address'] ?? '', 'purpose' => $card['purpose'] ?? '', 'companions' => $card['companions'] ?? '',
            'vehicle' => $card['vehicle'] ?? '', 'signed_name' => $card['signed_name'] ?? '', 'signed_on' => $today,
        ];
        if ($input['id_number'] === '') {
            $input['id_number'] = $this->storedId($d);
        }
        if ($input['id_number'] === '') {
            $this->fail('id_number', 'Write the ID or passport number of the guest.');
        }
        if (trim((string) $input['signed_name']) === '') {
            $this->fail('signed_name', 'The guest must sign the card: type the signature (name) of the guest.');
        }
        if ($input['nationality'] === '') {
            $this->fail('nationality', 'Write the nationality of the guest (2 letters, for example PK).');
        }
        $input = array_filter($input, fn ($v) => $v !== null && $v !== '');
        $clean = $records->validate($reg, $input, true);

        return DB::transaction(function () use ($records, $reg, $clean, $rec, $d, $room, $by, $today) {
            $card = $records->save($reg, null, $clean, $by);
            $card->fill(['data' => array_merge((array) $card->data, ['reservation' => (string) $rec->id])])->save();
            $history = (array) ($d['room_history'] ?? []);
            $history[] = ['room' => (string) $room->title, 'from' => $today, 'reason' => 'Check-in'];
            $this->res()->update($rec, [
                'status' => 'checked_in', 'room' => (string) $room->id, 'arrived_at' => $this->stamp($by), 'room_history' => $history,
            ], 'check_in');
            return $card;
        });
    }

    /* ------------------------------ check-out ------------------------------ */

    /** @return array{points:int,early:bool,late:bool} */
    public function checkOut(Record $rec, User $by): array
    {
        $d = (array) $rec->data;
        if (($d['status'] ?? '') !== 'checked_in') {
            throw new \InvalidArgumentException('This reservation is ' . str_replace('_', '-', (string) ($d['status'] ?? '?')) . ': only a guest who is in-house can be checked out.');
        }
        $open = app(BillingService::class)->unsettled($rec);
        if ($open) {
            $bill = app(BillingService::class);
            throw new \InvalidArgumentException('The folio is not settled (' . implode(', ', array_map(fn ($w, $v) => 'window ' . $w . ': ' . $bill->money($v), array_keys($open), $open)) . '): take the payment before checking the guest out.');
        }
        $today = $this->today($by);
        $early = $today < (string) $d['check_out'];
        $late = $today > (string) $d['check_out'];
        $nights = $early ? $this->nightsBetween((string) $d['check_in'], $today) : $this->nightsBetween((string) $d['check_in'], (string) $d['check_out']);
        $nights = max(1, $nights);
        DB::transaction(function () use ($rec, $d, $by) {
            $this->res()->update($rec, ['status' => 'checked_out', 'departed_at' => $this->stamp($by)], 'check_out');
            $this->setRoomStatus($d['room'] ?? null, 'dirty');
        });

        $points = 0;
        if (!empty($d['guest']) && empty($d['points_earned'])) {
            try {
                $points = $nights * self::POINTS_PER_NIGHT;
                $records = app(RecordService::class);
                $reg = Registers::get('loyalty');
                $records->save($reg, null, $records->validate($reg, [
                    'guest' => (string) $d['guest'], 'date' => $today, 'points' => (string) $points, 'reason' => 'Stay ' . ($d['number'] ?? ''),
                ], true), $by);
                $this->res()->update($rec->refresh(), ['points_earned' => $points], 'loyalty');
            } catch (\Throwable $e) {
                $points = 0;     // a loyalty problem never blocks a check-out
            }
        }
        return ['points' => $points, 'early' => $early, 'late' => $late];
    }

    /* ------------------------------ room move ------------------------------ */

    public function moveRoom(Record $rec, string $roomId, string $reason, User $by, bool $override = false): void
    {
        $d = (array) $rec->data;
        if (($d['status'] ?? '') !== 'checked_in') {
            throw new \InvalidArgumentException('Only a guest who is in-house can be moved to another room.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            $this->fail('reason', 'Write the reason for the move.');
        }
        if ($roomId === (string) ($d['room'] ?? '')) {
            $this->fail('room', 'The guest is already in this room.');
        }
        $room = $this->roomOf($roomId, (string) $rec->property_id, 'room');
        $this->mustBeReady($room, $override, 'room', (string) $rec->id);

        $today = $this->today($by);
        $newType = (string) ($room->data['room_type'] ?? '');
        if ($newType !== (string) ($d['room_type'] ?? '') && $today < (string) $d['check_out']) {
            $dates = InventoryService::dates($today, $this->nightsBetween($today, (string) $d['check_out']));
            $avail = app(InventoryService::class)->forProperty((string) $rec->property_id)->availability($newType, $dates, (string) $rec->id);
            $none = array_keys(array_filter($avail, fn ($a) => $a['available'] < 1));
            if ($none) {
                $this->fail('room', 'That room type is fully booked on ' . implode(', ', array_slice($none, 0, 3)) . ': later arrivals need it.');
            }
        }
        $old = $d['room'] ?? null;
        $history = (array) ($d['room_history'] ?? []);
        $history[] = ['room' => (string) $room->title, 'from' => $today, 'reason' => mb_substr($reason, 0, 190)];
        DB::transaction(function () use ($rec, $room, $newType, $history, $old) {
            $this->res()->update($rec, ['room' => (string) $room->id, 'room_type' => $newType, 'room_history' => $history], 'room_move');
            $this->setRoomStatus($old, 'dirty');
        });
    }

    /* ------------------------------ walk-in ------------------------------ */

    /**
     * A guest without a booking: the reservation, the registration card and the check-in in one step.
     * $in = guest_name, phone, email, room, check_out, adults, children, rate_plan, plus the registration card fields.
     * @return array{0:Record,1:Record} reservation, card
     */
    public function walkIn(array $in, User $by, bool $override = false): array
    {
        $propertyId = $this->res()->propertyFor(null);
        $room = $this->roomOf((string) ($in['room'] ?? ''), $propertyId, 'room');
        $today = $this->today($by);
        $guest = null;
        if (trim((string) ($in['email'] ?? '')) !== '') {
            $guest = Record::query()->where('register', 'guests')->where('data->email', trim((string) $in['email']))->first();
        }
        $records = app(RecordService::class);
        $reg = Registers::get('reservations');
        $input = array_filter([
            'guest_name' => $in['guest_name'] ?? '', 'guest' => $guest ? (string) $guest->id : '', 'phone' => $in['phone'] ?? '', 'email' => $in['email'] ?? '',
            'room_type' => (string) ($room->data['room_type'] ?? ''), 'rate_plan' => $in['rate_plan'] ?? '',
            'check_in' => $today, 'check_out' => $in['check_out'] ?? '', 'adults' => $in['adults'] ?? '1', 'children' => $in['children'] ?? '0',
            'source' => 'walk_in',
        ], fn ($v) => $v !== null && $v !== '');
        return DB::transaction(function () use ($records, $reg, $input, $room, $in, $by, $override) {
            $res = $records->save($reg, null, $records->validate($reg, $input, true), $by);
            $card = $this->checkIn($res->refresh(), (string) $room->id, $in, $by, $override);
            return [$res->refresh(), $card];
        });
    }

    /* ------------------------------ night audit ------------------------------ */

    public function lastAudit(string $propertyId): ?string
    {
        $v = Record::query()->where('register', 'night_audits')->where('property_id', $propertyId)->max('data->day');
        return $v ? (string) $v : null;
    }

    /** The day the next audit closes: the day after the last closed one, or today for the first audit. */
    public function nextAuditDay(string $propertyId, string $today): string
    {
        $last = $this->lastAudit($propertyId);
        return $last === null ? $today : (new DateTimeImmutable($last, new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
    }

    /** What stands in the way of closing $day, and the numbers of the day. */
    public function auditPreview(string $propertyId, string $day): array
    {
        $q = fn () => $this->q()->where('property_id', $propertyId);
        $overdue = $q()->where('data->status', 'checked_in')->where('data->check_out', '<=', $day)->count();
        $open = $q()->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_in', '<=', $day)->get(['id']);
        $inHouse = $q()->where('data->status', 'checked_in')->get(['id', 'data']);
        $sellable = Record::query()->where('register', 'rooms')->where('property_id', $propertyId)->whereNotIn('data->status', self::UNSELLABLE)->count();
        $heads = 0;
        $revenue = 0;
        foreach ($inHouse as $r) {
            $d = (array) $r->data;
            $heads += (int) ($d['adults'] ?? 0) + (int) ($d['children'] ?? 0);
            $n = max(1, $this->nightsBetween((string) $d['check_in'], (string) $d['check_out']));
            $revenue += intdiv(2 * (int) ($d['total'] ?? 0) + $n, 2 * $n);       // total / nights, half up
        }
        $rooms = $inHouse->count();
        return [
            'overdue' => $overdue, 'unresolved' => $open->count(), 'in_house' => $rooms, 'heads' => $heads, 'sellable' => $sellable,
            'occupancy_tenths' => $sellable > 0 ? (int) round($rooms * 1000 / $sellable) : 0, 'room_revenue' => $revenue,
            'arrivals' => $q()->whereIn('data->status', ['checked_in', 'checked_out'])->where('data->arrived_at', 'like', $day . '%')->count(),
            'departures' => $q()->where('data->status', 'checked_out')->where('data->departed_at', 'like', $day . '%')->count(),
        ];
    }

    public function closeAudit(User $by, bool $markNoShows = false): Record
    {
        $propertyId = $this->res()->propertyFor(null);
        $today = $this->today($by);
        $day = $this->nextAuditDay($propertyId, $today);
        if ($day > $today) {
            throw new \InvalidArgumentException('The business day ' . $this->lastAudit($propertyId) . ' is already closed; the next one can be closed on ' . $day . '.');
        }
        $p = $this->auditPreview($propertyId, $day);
        if ($p['overdue'] > 0) {
            throw new \InvalidArgumentException($p['overdue'] . ' guest(s) who should have left by ' . $day . ' are still in-house: check them out, or move their departure date.');
        }
        if ($p['unresolved'] > 0 && !$markNoShows) {
            throw new \InvalidArgumentException($p['unresolved'] . ' arrival(s) of ' . $day . ' or earlier were not checked in. Check them in, cancel them, or tick "mark the remaining arrivals as no-shows".');
        }
        return DB::transaction(function () use ($propertyId, $day, $by, $markNoShows) {
            $noShows = 0;
            if ($markNoShows) {
                foreach ($this->q()->where('property_id', $propertyId)->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_in', '<=', $day)->get() as $r) {
                    $this->res()->noShow($r, $day);
                    $noShows++;
                }
            }
            $charged = app(BillingService::class)->postRoomCharges($propertyId, $day, $by);
            $p = $this->auditPreview($propertyId, $day);
            $data = [
                'day' => $day, 'arrivals' => $p['arrivals'], 'departures' => $p['departures'], 'in_house' => $p['in_house'], 'heads' => $p['heads'],
                'no_shows' => $noShows, 'room_charges' => $charged, 'sellable' => $p['sellable'], 'occupancy_tenths' => $p['occupancy_tenths'], 'room_revenue' => $p['room_revenue'],
                'closed_by' => (string) ($by->name ?? $by->user_code ?? ''), 'closed_at' => $this->stamp($by),
            ];
            $rec = new Record(['title' => $day, 'data' => $data, 'search_text' => $day]);
            $rec->register = 'night_audits';
            $rec->property_id = $propertyId;
            $rec->save();
            app(AuditService::class)->log('record.created', $rec, ['register' => 'night_audits', 'fields' => ['day']], app(TenantContext::class)->accountId(), $propertyId);
            app(RecordService::class)->flushCache();
            return $rec;
        });
    }

    public function audits(int $limit = 14): array
    {
        $out = [];
        foreach (Record::query()->where('register', 'night_audits')->orderByDesc('data->day')->limit($limit)->get() as $r) {
            $out[] = (array) $r->data + ['id' => (string) $r->id];
        }
        return $out;
    }

    /* ------------------------------ shift handover ------------------------------ */

    /** Save hook of the Shift Handover register: a new handover is "open". */
    public function prepareHandover(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['status'] = 'open';
            $data['acknowledged_by'] = null;
            $data['acknowledged_on'] = null;
        }
        return $data;
    }

    public function acknowledge(Record $rec, User $by): void
    {
        if (($rec->data['status'] ?? '') !== 'open') {
            throw new \InvalidArgumentException('This handover is already acknowledged.');
        }
        if ((string) $rec->created_by === (string) $by->id) {
            throw new \InvalidArgumentException('The person who wrote the handover cannot acknowledge it: the next shift must.');
        }
        $rec->fill(['data' => array_merge((array) $rec->data, [
            'status' => 'acknowledged', 'acknowledged_by' => (string) ($by->name ?? $by->user_code ?? ''), 'acknowledged_on' => $this->stamp($by),
        ])])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => 'shift_handovers', 'fields' => ['status'], 'action' => 'acknowledge'], app(TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }
}
