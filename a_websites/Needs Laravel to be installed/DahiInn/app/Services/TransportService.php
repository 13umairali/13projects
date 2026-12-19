<?php
// Dahiinn P5.S3 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Transport (sub-phase 5.3): vehicles, drivers, price lists, trips and airport pickups.
 *
 *  - A trip is "requested" until it has both a vehicle and a driver ("assigned"). Then Start -> started, Complete -> completed, or Cancel (with a reason).
 *    The status is never typed: it follows the form (vehicle + driver) and the buttons.
 *  - A vehicle must be available, big enough, with insurance and fitness valid on the trip day. A driver must be active with a licence valid on the trip day.
 *    A vehicle or a driver cannot be on two trips less than 2 hours apart.
 *  - The price comes from a price list (base + per km x km) unless it is typed.
 *  - A completed trip of a guest who is in the hotel can be charged to the folio (category "transport", window A), once.
 *  - An airport pickup (flight, arrival time) becomes a trip with one button; completing the trip marks the pickup as met.
 */
class TransportService
{
    public const SERVICES = ['airport_pickup', 'airport_drop', 'city_transfer', 'hourly', 'outstation'];
    public const VEHICLE_KINDS = ['sedan', 'suv', 'van', 'minibus', 'bus'];
    public const SLOT_MINUTES = 120;

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    private function hr(): HrService
    {
        return app(HrService::class);
    }

    private function find(string $register, $id): ?Record
    {
        return $id === null || $id === '' ? null : Record::query()->where('register', $register)->find($id);
    }

    private function touch(Record $rec, array $changes, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => $rec->register, 'fields' => array_keys($changes), 'action' => $action], app(\App\Support\TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    private function keep(array $data, ?Record $rec, array $defaults): array
    {
        $old = $rec ? (array) $rec->data : [];
        foreach ($defaults as $k => $v) {
            $data[$k] = $old[$k] ?? $v;
        }
        return $data;
    }

    private function isDate(string $d): bool
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }

    private function isTime(string $t): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
    }

    private function minutes(string $t): int
    {
        return (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
    }

    private function money(int $minor): string
    {
        return \App\Support\Money::format($minor, app(RecordService::class)->currency());
    }

    /* ============================== vehicles and drivers ============================== */

    public function checkVehicle(array $clean, ?Record $existing): void
    {
        if (!in_array($clean['kind'] ?? '', self::VEHICLE_KINDS, true)) {
            $this->bad('kind', 'Choose the kind of vehicle.');
        }
        $seats = (string) ($clean['seats'] ?? '');
        if (!ctype_digit($seats) || (int) $seats < 1 || (int) $seats > 60) {
            $this->bad('seats', 'Seats is a whole number from 1 to 60.');
        }
        if (!in_array($clean['status'] ?? '', ['available', 'maintenance', 'retired'], true)) {
            $this->bad('status', 'Choose available, in maintenance or retired.');
        }
        foreach (['insurance_expiry', 'fitness_expiry'] as $f) {
            $v = (string) ($clean[$f] ?? '');
            if ($v !== '' && !$this->isDate($v)) {
                $this->bad($f, 'Write the date as year-month-day.');
            }
        }
    }

    public function checkDriver(array $clean, ?Record $existing): void
    {
        $status = (string) ($clean['status'] ?? '');
        if (!in_array($status, ['active', 'on_leave', 'inactive'], true)) {
            $this->bad('status', 'Choose active, on leave or inactive.');
        }
        $exp = (string) ($clean['license_expiry'] ?? '');
        if (!$this->isDate($exp)) {
            $this->bad('license_expiry', 'Write the date as year-month-day.');
        }
        if ($status === 'active' && $exp < $this->today()) {
            $this->bad('license_expiry', 'An active driver needs a valid licence (this one ended on ' . $exp . '). Renew it or set the driver inactive.');
        }
        $staff = (string) ($clean['staff'] ?? '');
        if ($staff !== '' && !$this->find('staff_members', $staff)) {
            $this->bad('staff', 'Choose a person from the staff register or leave it empty.');
        }
    }

    public function checkRate(array $clean, ?Record $existing): void
    {
        if (!in_array($clean['service'] ?? '', self::SERVICES, true)) {
            $this->bad('service', 'Choose the service.');
        }
        if (!in_array($clean['vehicle_kind'] ?? '', array_merge(['any'], self::VEHICLE_KINDS), true)) {
            $this->bad('vehicle_kind', 'Choose the kind of vehicle or "any".');
        }
        $base = (int) ($clean['base'] ?? 0);
        $km = (int) ($clean['per_km'] ?? 0);
        if ($base < 0 || $km < 0 || ($base + $km) <= 0) {
            $this->bad('base', 'Write a base price, a price per km, or both (not negative, not both zero).');
        }
    }

    /** Price of a trip from a price list. */
    public function priceFor(Record $rate, int $km): int
    {
        return (int) ($rate->data['base'] ?? 0) + (int) ($rate->data['per_km'] ?? 0) * max(0, $km);
    }

    /** Warnings about papers that end soon. @return array<int,string> */
    public function expiring(int $days = 30): array
    {
        $today = $this->today();
        $limit = date('Y-m-d', strtotime($today . ' +' . $days . ' day'));
        $out = [];
        foreach (Record::query()->where('register', 'vehicles')->get() as $v) {
            if (($v->data['status'] ?? '') === 'retired') {
                continue;
            }
            foreach (['insurance_expiry' => 'insurance', 'fitness_expiry' => 'fitness certificate'] as $f => $label) {
                $d = (string) ($v->data[$f] ?? '');
                if ($d !== '' && $d <= $limit) {
                    $out[] = 'Vehicle ' . $v->data['plate'] . ': ' . $label . ($d < $today ? ' ended on ' : ' ends on ') . $d;
                }
            }
        }
        foreach (Record::query()->where('register', 'drivers')->get() as $d) {
            if (($d->data['status'] ?? '') === 'inactive') {
                continue;
            }
            $e = (string) ($d->data['license_expiry'] ?? '');
            if ($e !== '' && $e <= $limit) {
                $out[] = 'Driver ' . $d->data['name'] . ': licence' . ($e < $today ? ' ended on ' : ' ends on ') . $e;
            }
        }
        return $out;
    }

    /** Trips of a vehicle or a driver that are not finished, newest first. @return array<int,Record> */
    public function tripsOf(Record $resource, string $field): array
    {
        return Record::query()->where('register', 'trips')->where('data->' . $field, (string) $resource->id)
            ->whereIn('data->status', ['assigned', 'started'])->get()->sortBy(fn ($t) => $t->data['date'] . ' ' . $t->data['time'])->values()->all();
    }

    /* ============================== trips ============================== */

    private function clash(string $field, string $id, string $date, string $time, ?Record $except): ?Record
    {
        foreach (Record::query()->where('register', 'trips')->where('data->' . $field, $id)->where('data->date', $date)->whereIn('data->status', ['assigned', 'started'])->get() as $o) {
            if ($except && $o->id === $except->id) {
                continue;
            }
            if (abs($this->minutes((string) $o->data['time']) - $this->minutes($time)) < self::SLOT_MINUTES) {
                return $o;
            }
        }
        return null;
    }

    public function checkTrip(array $clean, ?Record $existing): void
    {
        if ($existing && !in_array($existing->data['status'] ?? 'requested', ['requested', 'assigned'], true)) {
            $this->bad('passenger', 'Only a trip that has not started can be changed.');
        }
        if (!in_array($clean['kind'] ?? '', self::SERVICES, true)) {
            $this->bad('kind', 'Choose the service.');
        }
        $date = (string) ($clean['date'] ?? '');
        $time = trim((string) ($clean['time'] ?? ''));
        if (!$this->isDate($date)) {
            $this->bad('date', 'Write the date as year-month-day.');
        }
        if (!$existing && $date < $this->today()) {
            $this->bad('date', 'A new trip cannot be for a day that has passed.');
        }
        if (!$this->isTime($time)) {
            $this->bad('time', 'Write the time like 14:30.');
        }
        $pax = (string) ($clean['pax'] ?? '');
        if (!ctype_digit($pax) || (int) $pax < 1 || (int) $pax > 60) {
            $this->bad('pax', 'Passengers is a whole number from 1 to 60.');
        }
        $km = trim((string) ($clean['distance_km'] ?? ''));
        if ($km !== '' && (!ctype_digit($km) || (int) $km > 5000)) {
            $this->bad('distance_km', 'Distance is a whole number of km (up to 5000).');
        }
        $res = (string) ($clean['reservation'] ?? '');
        if ($res !== '') {
            $r = $this->find('reservations', $res);
            if (!$r || in_array($r->data['status'] ?? '', ['cancelled', 'no_show'], true)) {
                $this->bad('reservation', 'Choose a reservation that is not cancelled.');
            }
        }
        $vehicle = (string) ($clean['vehicle'] ?? '');
        $driver = (string) ($clean['driver'] ?? '');
        if (($vehicle === '') !== ($driver === '')) {
            $this->bad('driver', 'Choose both a vehicle and a driver, or neither.');
        }
        $v = null;
        if ($vehicle !== '') {
            $v = $this->find('vehicles', $vehicle);
            if (!$v) {
                $this->bad('vehicle', 'Choose the vehicle.');
            }
            if (($v->data['status'] ?? '') !== 'available') {
                $this->bad('vehicle', 'Vehicle ' . $v->data['plate'] . ' is ' . ($v->data['status'] ?? '') . ', not available.');
            }
            if ((int) ($v->data['seats'] ?? 0) < (int) $pax) {
                $this->bad('vehicle', 'Vehicle ' . $v->data['plate'] . ' has ' . $v->data['seats'] . ' seats: not enough for ' . $pax . ' passenger(s).');
            }
            foreach (['insurance_expiry' => 'insurance', 'fitness_expiry' => 'fitness certificate'] as $f => $label) {
                $e = (string) ($v->data[$f] ?? '');
                if ($e !== '' && $e < $date) {
                    $this->bad('vehicle', 'The ' . $label . ' of vehicle ' . $v->data['plate'] . ' ends on ' . $e . ', before the trip.');
                }
            }
            if ($o = $this->clash('vehicle', (string) $v->id, $date, $time, $existing)) {
                $this->bad('vehicle', 'Vehicle ' . $v->data['plate'] . ' is already on trip ' . $o->data['number'] . ' at ' . $o->data['time'] . ' (trips need ' . (self::SLOT_MINUTES / 60) . ' hours between them).');
            }
        }
        if ($driver !== '') {
            $d = $this->find('drivers', $driver);
            if (!$d) {
                $this->bad('driver', 'Choose the driver.');
            }
            if (($d->data['status'] ?? '') !== 'active') {
                $this->bad('driver', 'Driver ' . $d->data['name'] . ' is ' . str_replace('_', ' ', (string) ($d->data['status'] ?? '')) . ', not active.');
            }
            if ((string) ($d->data['license_expiry'] ?? '') < $date) {
                $this->bad('driver', 'The licence of ' . $d->data['name'] . ' ends on ' . $d->data['license_expiry'] . ', before the trip.');
            }
            if ($o = $this->clash('driver', (string) $d->id, $date, $time, $existing)) {
                $this->bad('driver', 'Driver ' . $d->data['name'] . ' is already on trip ' . $o->data['number'] . ' at ' . $o->data['time'] . ' (trips need ' . (self::SLOT_MINUTES / 60) . ' hours between them).');
            }
        }
        $rate = (string) ($clean['rate'] ?? '');
        if ($rate !== '') {
            $r = $this->find('transport_rates', $rate);
            if (!$r || ($r->data['active'] ?? true) === false) {
                $this->bad('rate', 'Choose an active price list.');
            }
            if (($r->data['service'] ?? '') !== $clean['kind']) {
                $this->bad('rate', 'This price list is for ' . str_replace('_', ' ', (string) $r->data['service']) . ' trips.');
            }
            if ($v && ($r->data['vehicle_kind'] ?? 'any') !== 'any' && $r->data['vehicle_kind'] !== ($v->data['kind'] ?? '')) {
                $this->bad('rate', 'This price list is for a ' . $r->data['vehicle_kind'] . ', the vehicle is a ' . ($v->data['kind'] ?? '') . '.');
            }
        }
        if ((int) ($clean['price'] ?? 0) < 0) {
            $this->bad('price', 'The price cannot be negative.');
        }
    }

    public function prepareTrip(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['started_at' => '', 'completed_at' => '', 'charged' => '', 'pickup_ref' => '', 'cancel_reason' => '']);
        $data['status'] = (!empty($data['vehicle']) && !empty($data['driver'])) ? 'assigned' : 'requested';
        if ((int) ($data['price'] ?? 0) <= 0 && !empty($data['rate']) && trim((string) ($data['distance_km'] ?? '')) !== '') {
            $rate = $this->find('transport_rates', $data['rate']);
            if ($rate) {
                $data['price'] = $this->priceFor($rate, (int) $data['distance_km']);
            }
        }
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('trips', 'TP');
        }
        return $data;
    }

    public function tripStart(Record $t, User $by): void
    {
        $st = (string) ($t->data['status'] ?? '');
        if ($st === 'requested') {
            $this->fail('Choose a vehicle and a driver first (edit the trip).');
        }
        if ($st !== 'assigned') {
            $this->fail('This trip is already ' . $st . '.');
        }
        if ((string) $t->data['date'] > $this->today($by)) {
            $this->fail('This trip is on ' . $t->data['date'] . ': it can be started on that day.');
        }
        $this->touch($t, ['status' => 'started', 'started_at' => $this->today($by)], 'trip_started');
    }

    /** Completes a trip. The real distance (whole km) and a price can be given; without a price the price list is used. */
    public function tripComplete(Record $t, ?string $km, ?string $price, User $by): void
    {
        if (($t->data['status'] ?? '') !== 'started') {
            $this->fail('Only a started trip can be completed (this one is ' . ($t->data['status'] ?? '') . ').');
        }
        $changes = ['status' => 'completed', 'completed_at' => $this->today($by)];
        $km = trim((string) $km);
        if ($km !== '') {
            if (!ctype_digit($km) || (int) $km > 5000) {
                $this->fail('Distance is a whole number of km (up to 5000).');
            }
            $changes['distance_km'] = $km;
        }
        $price = trim((string) $price);
        if ($price !== '') {
            try {
                $p = \App\Support\Money::toMinor($price, app(RecordService::class)->currency());
            } catch (\InvalidArgumentException) {
                $p = null;
            }
            if ($p === null || $p < 0) {
                $this->fail('Write the price like 25.00.');
            }
            $changes['price'] = $p;
        } elseif ((int) ($t->data['price'] ?? 0) <= 0 && !empty($t->data['rate'])) {
            $rate = $this->find('transport_rates', $t->data['rate']);
            if ($rate) {
                $changes['price'] = $this->priceFor($rate, (int) ($changes['distance_km'] ?? $t->data['distance_km'] ?? 0));
            }
        }
        $this->touch($t, $changes, 'trip_completed');
        $pk = $this->find('airport_pickups', $t->data['pickup_ref'] ?? '');
        if ($pk && in_array($pk->data['status'] ?? '', ['expected', 'landed'], true)) {
            $this->touch($pk, ['status' => 'met'], 'pickup_met');
        }
    }

    public function tripCancel(Record $t, ?string $reason, User $by): void
    {
        $st = (string) ($t->data['status'] ?? '');
        if (!in_array($st, ['requested', 'assigned'], true)) {
            $this->fail('A trip that is ' . $st . ' cannot be cancelled.');
        }
        $reason = trim((string) $reason);
        if ($reason === '') {
            $this->fail('Write the reason for cancelling the trip.');
        }
        $this->touch($t, ['status' => 'cancelled', 'cancel_reason' => mb_substr($reason, 0, 190)], 'trip_cancelled');
        $pk = $this->find('airport_pickups', $t->data['pickup_ref'] ?? '');
        if ($pk && (string) ($pk->data['trip'] ?? '') === (string) $t->id) {
            $this->touch($pk, ['trip' => ''], 'pickup_trip_cleared');
        }
    }

    /** Charges a completed trip to the folio of the guest (once). Returns the charge. */
    public function tripCharge(Record $t, User $by): Record
    {
        if (($t->data['status'] ?? '') !== 'completed') {
            $this->fail('Only a completed trip can be charged.');
        }
        if (!empty($t->data['charged'])) {
            $this->fail('This trip was already charged to the folio.');
        }
        $price = (int) ($t->data['price'] ?? 0);
        if ($price <= 0) {
            $this->fail('This trip has no price. Edit the trip or complete it again with a price.');
        }
        $res = $this->find('reservations', $t->data['reservation'] ?? '');
        if (!$res) {
            $this->fail('This trip has no reservation: the guest pays directly.');
        }
        if (($res->data['status'] ?? '') !== 'checked_in') {
            $this->fail('The guest is not in the hotel (the reservation is ' . str_replace('_', ' ', (string) ($res->data['status'] ?? '')) . '): collect the money another way.');
        }
        $bill = app(BillingService::class);
        $charge = $bill->postCharge($bill->folioFor($res), 'A', 'Transport ' . $t->data['number'] . ' (' . str_replace('_', ' ', (string) $t->data['kind']) . ': ' . $t->data['pickup'] . ' to ' . $t->data['dropoff'] . ')', 'transport', $price, null, $by);
        $this->touch($t, ['charged' => (string) $charge->id], 'trip_charged');
        return $charge;
    }

    /** Trips of a day, by time. @return array<int,Record> */
    public function board(string $date): array
    {
        return Record::query()->where('register', 'trips')->where('data->date', $date)->get()->sortBy(fn ($t) => (string) $t->data['time'])->values()->all();
    }

    /* ============================== airport pickups ============================== */

    public function checkPickup(array $clean, ?Record $existing): void
    {
        if ($existing && !in_array($existing->data['status'] ?? 'expected', ['expected', 'landed'], true)) {
            $this->bad('passenger', 'Only an expected or landed pickup can be changed.');
        }
        $flight = trim((string) ($clean['flight_no'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9]{2,3}\s?\d{1,4}[A-Za-z]?$/', $flight)) {
            $this->bad('flight_no', 'Write the flight number like PK 301.');
        }
        $date = (string) ($clean['arrival_date'] ?? '');
        if (!$this->isDate($date)) {
            $this->bad('arrival_date', 'Write the date as year-month-day.');
        }
        if (!$existing && $date < $this->today()) {
            $this->bad('arrival_date', 'A new pickup cannot be for a day that has passed.');
        }
        if (!$this->isTime(trim((string) ($clean['arrival_time'] ?? '')))) {
            $this->bad('arrival_time', 'Write the arrival time like 14:30.');
        }
        $pax = (string) ($clean['pax'] ?? '');
        if (!ctype_digit($pax) || (int) $pax < 1 || (int) $pax > 60) {
            $this->bad('pax', 'Passengers is a whole number from 1 to 60.');
        }
        $lug = trim((string) ($clean['luggage'] ?? ''));
        if ($lug !== '' && (!ctype_digit($lug) || (int) $lug > 200)) {
            $this->bad('luggage', 'Luggage is a whole number of pieces.');
        }
        $res = (string) ($clean['reservation'] ?? '');
        if ($res !== '') {
            $r = $this->find('reservations', $res);
            if (!$r || in_array($r->data['status'] ?? '', ['cancelled', 'no_show'], true)) {
                $this->bad('reservation', 'Choose a reservation that is not cancelled.');
            }
        }
    }

    public function preparePickup(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'expected', 'trip' => '']);
        $data['flight_no'] = strtoupper(trim((string) ($data['flight_no'] ?? '')));
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('airport_pickups', 'PU');
        }
        return $data;
    }

    public function pickupLanded(Record $p, User $by): void
    {
        if (($p->data['status'] ?? '') !== 'expected') {
            $this->fail('This pickup is already ' . ($p->data['status'] ?? '') . '.');
        }
        $this->touch($p, ['status' => 'landed'], 'pickup_landed');
    }

    /** Cancels or marks no-show. A linked trip that has not started is cancelled with it. */
    public function pickupClose(Record $p, string $to, User $by): void
    {
        if (!in_array($to, ['no_show', 'cancelled'], true)) {
            $this->fail('Unknown action.');
        }
        $st = (string) ($p->data['status'] ?? '');
        if (!in_array($st, ['expected', 'landed'], true)) {
            $this->fail('This pickup is already ' . $st . '.');
        }
        $trip = $this->find('trips', $p->data['trip'] ?? '');
        if ($trip && in_array($trip->data['status'] ?? '', ['started', 'completed'], true)) {
            $this->fail('The trip of this pickup is already ' . $trip->data['status'] . '.');
        }
        if ($trip && in_array($trip->data['status'] ?? '', ['requested', 'assigned'], true)) {
            $this->tripCancel($trip, $to === 'no_show' ? 'Passenger did not arrive' : 'Pickup cancelled', $by);
            $p->refresh();
        }
        $this->touch($p, ['status' => $to], 'pickup_' . $to);
    }

    /** Makes the trip of a pickup (airport pickup, to the hotel). Returns the trip. */
    public function pickupMakeTrip(Record $p, ?string $rate, User $by): Record
    {
        if (!in_array($p->data['status'] ?? '', ['expected', 'landed'], true)) {
            $this->fail('This pickup is already ' . ($p->data['status'] ?? '') . '.');
        }
        if (!empty($p->data['trip']) && $this->find('trips', $p->data['trip'])) {
            $this->fail('This pickup already has a trip.');
        }
        $input = [
            'kind' => 'airport_pickup', 'date' => (string) $p->data['arrival_date'], 'time' => (string) $p->data['arrival_time'],
            'passenger' => (string) $p->data['passenger'], 'phone' => (string) ($p->data['phone'] ?? ''), 'pax' => (string) $p->data['pax'],
            'pickup' => 'Airport' . (trim((string) ($p->data['terminal'] ?? '')) !== '' ? ' ' . $p->data['terminal'] : '') . ' (flight ' . $p->data['flight_no'] . ')', 'dropoff' => 'Hotel',
            'reservation' => (string) ($p->data['reservation'] ?? ''), 'notes' => 'Airport pickup ' . $p->data['number'],
        ];
        if ($rate !== null && trim($rate) !== '') {
            $input['rate'] = trim($rate);
        }
        $svc = app(RecordService::class);
        $reg = \App\Support\Registers::get('trips');
        try {
            $trip = $svc->save($reg, null, $svc->validate($reg, $input, true), $by);
        } catch (ValidationException $e) {
            $this->fail((string) collect($e->errors())->flatten()->first());
        }
        $svc->flushCache();
        $this->touch($trip, ['pickup_ref' => (string) $p->id], 'trip_from_pickup');
        $this->touch($p, ['trip' => (string) $trip->id], 'pickup_trip');
        return $trip->refresh();
    }

    /* ============================== overview ============================== */

    /** @return array{trips_today:int,trips_open:int,vehicles:int,pickups_today:int,expiring:int} */
    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        return [
            'trips_today' => Record::query()->where('register', 'trips')->where('data->date', $today)->whereIn('data->status', ['requested', 'assigned', 'started', 'completed'])->count(),
            'trips_open' => Record::query()->where('register', 'trips')->whereIn('data->status', ['requested', 'assigned', 'started'])->count(),
            'vehicles' => Record::query()->where('register', 'vehicles')->where('data->status', 'available')->count(),
            'pickups_today' => Record::query()->where('register', 'airport_pickups')->where('data->arrival_date', $today)->whereIn('data->status', ['expected', 'landed'])->count(),
            'expiring' => count($this->expiring()),
        ];
    }
}
