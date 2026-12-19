<?php
// Dahiinn P5.S5 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Security (sub-phase 5.5): visitors, incidents, patrols, key events and the access log.
 *
 *  - Visitor: expected -> in -> out, or refused. Only the buttons move the status ("arrived now" at the time of adding starts it as "in").
 *    A visitor who comes to see an in-house guest needs that guest's reservation to be checked in.
 *  - Incident: open -> investigating -> closed. Only open ones can be edited; closing needs the outcome.
 *  - Patrol: planned -> in progress -> completed. The checkpoints (one per line) are ticked one by one; finishing with missed checkpoints needs a note.
 *  - Key event: a log (issued, returned, lost, found). The program works out which keys are out now from the last event of each key.
 *  - Access log: who entered a restricted area; "Mark left" closes the entry.
 */
class SecurityService
{
    public const KINDS = ['theft', 'injury', 'fire', 'disturbance', 'damage', 'suspicious', 'other'];
    public const SEVERITY = ['low', 'medium', 'high'];
    public const PURPOSES = ['guest_visit', 'delivery', 'contractor', 'interview', 'meeting', 'other'];
    public const AREAS = ['server_room', 'cash_office', 'store', 'roof', 'kitchen', 'plant_room', 'other'];
    public const KEY_EVENTS = ['issued', 'returned', 'lost', 'found'];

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

    private function nowTime(): string
    {
        return date('H:i');
    }

    private function isTime(string $t): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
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

    private function isDate(string $d): bool
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }


    /** Lines of a text, trimmed, empty ones dropped. @return array<int,string> */
    private function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), fn ($l) => $l !== ''));
    }

    /* ============================== visitors ============================== */

    public function checkVisitor(array $clean, ?Record $existing): void
    {
        if ($existing && !in_array($existing->data['status'] ?? 'expected', ['expected'], true)) {
            $this->bad('name', 'Only a visitor who has not arrived yet can be changed.');
        }
        if (!in_array($clean['purpose'] ?? '', self::PURPOSES, true)) {
            $this->bad('purpose', 'Choose the purpose of the visit.');
        }
        $d = trim((string) ($clean['visit_date'] ?? ''));
        if ($d !== '' && !$this->isDate($d)) {
            $this->bad('visit_date', 'Write the date as year-month-day.');
        }
        $t = trim((string) ($clean['expected_time'] ?? ''));
        if ($t !== '' && !$this->isTime($t)) {
            $this->bad('expected_time', 'Write the time like 14:30.');
        }
        $res = (string) ($clean['reservation'] ?? '');
        if ($res !== '' && !$this->find('reservations', $res)) {
            $this->bad('reservation', 'Choose a reservation from the list.');
        }
        if (($clean['purpose'] ?? '') === 'guest_visit' && $res === '') {
            $this->bad('reservation', 'A guest visit needs the reservation of the guest who is visited.');
        }
        if ($res === '' && trim((string) ($clean['host_staff'] ?? '')) === '' && ($clean['purpose'] ?? '') !== 'guest_visit') {
            $this->bad('host_staff', 'Write who in the hotel is receiving the visitor.');
        }
        if (!empty($clean['arrived_now']) && $res !== '') {
            $this->mustBeInHouse($this->find('reservations', $res));
        }
    }

    private function mustBeInHouse(?Record $res): void
    {
        if (!$res || ($res->data['status'] ?? '') !== 'checked_in') {
            $this->bad('reservation', 'The guest is not checked in: a visitor can only be received for an in-house guest.');
        }
    }

    public function prepareVisitor(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'expected', 'time_in' => '', 'time_out' => '', 'on_day' => '', 'refused_reason' => '']);
        if (trim((string) ($data['visit_date'] ?? '')) === '') {
            $data['visit_date'] = $this->today($by);
        }
        if (!$rec && !empty($data['arrived_now'])) {
            $data['status'] = 'in';
            $data['time_in'] = $this->nowTime();
            $data['on_day'] = $this->today($by);
        }
        $data['arrived_now'] = '';
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('visitors', 'VS');
        }
        return $data;
    }

    public function visitorIn(Record $v, User $by): void
    {
        if (($v->data['status'] ?? '') !== 'expected') {
            $this->fail('A visitor who is ' . str_replace('_', ' ', (string) ($v->data['status'] ?? '')) . ' cannot be checked in.');
        }
        $res = $this->find('reservations', $v->data['reservation'] ?? '');
        if ($res && ($res->data['status'] ?? '') !== 'checked_in') {
            $this->fail('The guest ' . ($res->data['guest_name'] ?? '') . ' is not checked in: a visitor can only be received for an in-house guest.');
        }
        $this->touch($v, ['status' => 'in', 'time_in' => $this->nowTime(), 'on_day' => $this->today($by)], 'visitor_in');
    }

    public function visitorOut(Record $v, User $by): void
    {
        if (($v->data['status'] ?? '') !== 'in') {
            $this->fail('Only a visitor who is inside can be checked out.');
        }
        $this->touch($v, ['status' => 'out', 'time_out' => $this->nowTime()], 'visitor_out');
    }

    public function visitorRefuse(Record $v, ?string $reason, User $by): void
    {
        if (($v->data['status'] ?? '') !== 'expected') {
            $this->fail('Only a visitor who has not arrived can be refused.');
        }
        if (trim((string) $reason) === '') {
            $this->fail('Write the reason for refusing the visitor.');
        }
        $this->touch($v, ['status' => 'refused', 'refused_reason' => mb_substr(trim((string) $reason), 0, 190)], 'visitor_refused');
    }

    /** Visitors inside now. @return array<int,Record> */
    public function insideNow(): array
    {
        return Record::query()->where('register', 'visitors')->where('data->status', 'in')->get()->all();
    }

    /* ============================== incidents ============================== */

    public function checkIncident(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'open') !== 'open') {
            $this->bad('title', 'Only an incident that is still open can be changed.');
        }
        if (!in_array($clean['kind'] ?? '', self::KINDS, true)) {
            $this->bad('kind', 'Choose the kind of incident.');
        }
        if (!in_array($clean['severity'] ?? '', self::SEVERITY, true)) {
            $this->bad('severity', 'Choose the severity.');
        }
        $d = (string) ($clean['occurred_on'] ?? '');
        if (!$this->isDate($d)) {
            $this->bad('occurred_on', 'Write the date as year-month-day.');
        }
        if ($d > $this->today()) {
            $this->bad('occurred_on', 'An incident cannot happen on a day that has not come yet.');
        }
        $t = trim((string) ($clean['occurred_time'] ?? ''));
        if ($t !== '' && !$this->isTime($t)) {
            $this->bad('occurred_time', 'Write the time like 14:30.');
        }
        $room = (string) ($clean['room'] ?? '');
        if ($room !== '' && !$this->find('rooms', $room)) {
            $this->bad('room', 'Choose a room from the list.');
        }
        if ($room === '' && trim((string) ($clean['location'] ?? '')) === '') {
            $this->bad('location', 'Say where it happened: choose the room or write the place.');
        }
        if (!empty($clean['police_informed']) && trim((string) ($clean['police_ref'] ?? '')) === '') {
            $this->bad('police_ref', 'Write the police report or reference number.');
        }
    }

    public function prepareIncident(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'open', 'outcome' => '', 'closed_on' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('incidents', 'IN');
        }
        return $data;
    }

    public function incidentInvestigate(Record $i, User $by): void
    {
        if (($i->data['status'] ?? '') !== 'open') {
            $this->fail('Only an open incident can go to investigation.');
        }
        $this->touch($i, ['status' => 'investigating'], 'incident_investigating');
    }

    public function incidentClose(Record $i, ?string $outcome, User $by): void
    {
        if (!in_array($i->data['status'] ?? '', ['open', 'investigating'], true)) {
            $this->fail('This incident is already ' . (string) ($i->data['status'] ?? '') . '.');
        }
        if (trim((string) $outcome) === '') {
            $this->fail('Write the outcome: what was found and what was done.');
        }
        $this->touch($i, ['status' => 'closed', 'outcome' => mb_substr(trim((string) $outcome), 0, 500), 'closed_on' => $this->today($by)], 'incident_closed');
    }

    /* ============================== patrols ============================== */

    public function checkPatrol(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'planned') !== 'planned') {
            $this->bad('title', 'Only a patrol that has not started can be changed.');
        }
        if (!$this->isDate((string) ($clean['date'] ?? ''))) {
            $this->bad('date', 'Write the date as year-month-day.');
        }
        $t = (string) ($clean['start_time'] ?? '');
        if ($t !== '' && !$this->isTime($t)) {
            $this->bad('start_time', 'Write the time like 22:00.');
        }
        $pts = $this->lines((string) ($clean['checkpoints'] ?? ''));
        if (count($pts) < 1 || count($pts) > 30) {
            $this->bad('checkpoints', 'Write from 1 to 30 checkpoints, one on each line.');
        }
        if (count($pts) !== count(array_unique(array_map('mb_strtolower', $pts)))) {
            $this->bad('checkpoints', 'A checkpoint is written twice.');
        }
        $o = (string) ($clean['officer'] ?? '');
        if ($o !== '' && !$this->find('staff_members', $o)) {
            $this->bad('officer', 'Choose a person from the staff register.');
        }
    }

    public function preparePatrol(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'planned', 'checked' => '', 'missed_note' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('patrols', 'PT');
        }
        return $data;
    }

    /** @return array<int,array{name:string,done:bool}> */
    public function checkpointsOf(Record $p): array
    {
        $done = array_filter(explode(',', (string) ($p->data['checked'] ?? '')), fn ($x) => $x !== '');
        $out = [];
        foreach ($this->lines((string) ($p->data['checkpoints'] ?? '')) as $i => $name) {
            $out[] = ['name' => $name, 'done' => in_array((string) $i, $done, true)];
        }
        return $out;
    }

    public function patrolStart(Record $p, User $by): void
    {
        if (($p->data['status'] ?? '') !== 'planned') {
            $this->fail('A patrol that is ' . str_replace('_', ' ', (string) ($p->data['status'] ?? '')) . ' cannot be started.');
        }
        $this->touch($p, ['status' => 'in_progress', 'started_at' => $this->today($by) . ' ' . $this->nowTime()], 'patrol_started');
    }

    public function patrolTick(Record $p, int $index, User $by): void
    {
        if (($p->data['status'] ?? '') !== 'in_progress') {
            $this->fail('Start the patrol before ticking checkpoints.');
        }
        $cps = $this->checkpointsOf($p);
        if (!isset($cps[$index])) {
            $this->fail('This checkpoint does not exist.');
        }
        if ($cps[$index]['done']) {
            $this->fail('The checkpoint "' . $cps[$index]['name'] . '" is already ticked.');
        }
        $done = array_filter(explode(',', (string) ($p->data['checked'] ?? '')), fn ($x) => $x !== '');
        $done[] = (string) $index;
        sort($done, SORT_NUMERIC);
        $this->touch($p, ['checked' => implode(',', $done)], 'patrol_tick');
    }

    public function patrolComplete(Record $p, ?string $note, User $by): void
    {
        if (($p->data['status'] ?? '') !== 'in_progress') {
            $this->fail('Only a patrol in progress can be completed.');
        }
        $missed = array_filter($this->checkpointsOf($p), fn ($c) => !$c['done']);
        if ($missed && trim((string) $note) === '') {
            $this->fail(count($missed) . ' checkpoint(s) were not ticked: write why (for example: area locked).');
        }
        $this->touch($p, ['status' => 'completed', 'completed_at' => $this->today($by) . ' ' . $this->nowTime(), 'missed_note' => mb_substr(trim((string) $note), 0, 190)], 'patrol_completed');
    }

    /* ============================== key events ============================== */

    public function checkKeyEvent(array $clean, ?Record $existing): void
    {
        if (!in_array($clean['event'] ?? '', self::KEY_EVENTS, true)) {
            $this->bad('event', 'Choose what happened to the key.');
        }
        $d = (string) ($clean['occurred_on'] ?? '');
        if (!$this->isDate($d)) {
            $this->bad('occurred_on', 'Write the date as year-month-day.');
        }
        if ($d > $this->today()) {
            $this->bad('occurred_on', 'A key event cannot be on a day that has not come yet.');
        }
        $room = (string) ($clean['room'] ?? '');
        if ($room !== '' && !$this->find('rooms', $room)) {
            $this->bad('room', 'Choose a room from the list.');
        }
        $ev = (string) ($clean['event'] ?? '');
        if ($ev === 'issued' && trim((string) ($clean['holder'] ?? '')) === '') {
            $this->bad('holder', 'Write who received the key.');
        }
        if ($ev === 'lost' && trim((string) ($clean['reason'] ?? '')) === '') {
            $this->bad('reason', 'Write how the key was lost.');
        }
        if ($ev === 'issued' && $existing === null && in_array($this->keyState((string) ($clean['key_ref'] ?? '')), ['out'], true)) {
            $this->bad('key_ref', 'This key is already out: it must be returned (or marked lost) first.');
        }
        if ($ev === 'returned' && $existing === null && $this->keyState((string) ($clean['key_ref'] ?? '')) !== 'out') {
            $this->bad('key_ref', 'This key is not out: only a key that was issued can be returned.');
        }
    }

    public function prepareKeyEvent(array $data, ?Record $rec, User $by): array
    {
        $data['key_ref_lc'] = mb_strtolower(trim((string) ($data['key_ref'] ?? '')));
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('key_events', 'KE');
        }
        return $data;
    }

    /** 'out' (issued, not back), 'lost', or 'in' (nothing or last event closed). Uses the latest event of the key. */
    public function keyState(string $ref): string
    {
        $ref = mb_strtolower(trim($ref));
        if ($ref === '') {
            return 'in';
        }
        $last = Record::query()->where('register', 'key_events')->where('data->key_ref_lc', $ref)->get()
            ->sortBy(fn ($e) => (string) ($e->data['occurred_on'] ?? '') . $e->data['number'])->last();
        if (!$last) {
            return 'in';
        }
        return match ($last->data['event'] ?? '') {
            'issued' => 'out',
            'lost' => 'lost',
            default => 'in',
        };
    }

    /** Keys out or lost now, from the latest event of each key. @return array<int,Record> */
    public function keysOut(): array
    {
        $latest = [];
        foreach (Record::query()->where('register', 'key_events')->get() as $e) {
            $k = (string) ($e->data['key_ref_lc'] ?? '');
            $stamp = (string) ($e->data['occurred_on'] ?? '') . $e->data['number'];
            if (!isset($latest[$k]) || $stamp > $latest[$k][0]) {
                $latest[$k] = [$stamp, $e];
            }
        }
        $out = [];
        foreach ($latest as [, $e]) {
            if (in_array($e->data['event'] ?? '', ['issued', 'lost'], true)) {
                $out[] = $e;
            }
        }
        return $out;
    }

    /* ============================== access log ============================== */

    public function checkAccess(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'inside') !== 'inside') {
            $this->bad('person', 'An entry of someone who has left cannot be changed.');
        }
        if (!in_array($clean['area'] ?? '', self::AREAS, true)) {
            $this->bad('area', 'Choose the area.');
        }
        if (!in_array($clean['kind'] ?? '', ['staff', 'contractor', 'vendor', 'visitor'], true)) {
            $this->bad('kind', 'Choose who entered.');
        }
        $t = trim((string) ($clean['time_in'] ?? ''));
        if ($t !== '' && !$this->isTime($t)) {
            $this->bad('time_in', 'Write the time like 14:30.');
        }
        if (($clean['area'] ?? '') === 'other' && trim((string) ($clean['area_note'] ?? '')) === '') {
            $this->bad('area_note', 'Write which area.');
        }
    }

    public function prepareAccess(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'inside', 'time_out' => '', 'on_day' => '']);
        if (trim((string) ($data['time_in'] ?? '')) === '') {
            $data['time_in'] = $this->nowTime();
        }
        if ((string) $data['on_day'] === '') {
            $data['on_day'] = $this->today($by);
        }
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('access_log', 'AC');
        }
        return $data;
    }

    public function accessLeft(Record $a, User $by): void
    {
        if (($a->data['status'] ?? '') !== 'inside') {
            $this->fail('This person has already left.');
        }
        $this->touch($a, ['status' => 'left', 'time_out' => $this->nowTime()], 'access_left');
    }

    /* ============================== dashboard ============================== */

    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        $inc = Record::query()->where('register', 'incidents')->whereIn('data->status', ['open', 'investigating'])->get();
        return [
            'visitors_in' => Record::query()->where('register', 'visitors')->where('data->status', 'in')->count(),
            'visitors_expected' => Record::query()->where('register', 'visitors')->where('data->status', 'expected')->where('data->visit_date', $today)->count(),
            'incidents_open' => $inc->count(),
            'incidents_high' => $inc->filter(fn ($i) => ($i->data['severity'] ?? '') === 'high')->count(),
            'patrols_today' => Record::query()->where('register', 'patrols')->where('data->date', $today)->count(),
            'keys_out' => count($this->keysOut()),
            'inside' => Record::query()->where('register', 'access_log')->where('data->status', 'inside')->count(),
        ];
    }
}
