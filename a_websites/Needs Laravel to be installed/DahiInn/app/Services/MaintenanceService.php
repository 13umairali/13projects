<?php
// Dahiinn P5.S4 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Maintenance & Assets (sub-phase 5.4): vendors, assets, work orders, preventive schedules and warranty.
 *
 *  - Work order: open -> in progress -> completed, or on hold, or cancelled. The status is never typed, only the buttons move it.
 *    Starting a work order that has "take the room out of order" ticked puts the room out of order (Housekeeping rules: not while a guest is in it);
 *    completing (or cancelling a started one) brings the room back as dirty. Starting marks the asset "under repair", completing brings it back in service
 *    when no other work is going on for it.
 *  - Preventive schedule: an asset + how often. When it is due, "make the work order" creates a work order; completing that work order sets the
 *    next due date from the day it was done.
 *  - Warranty: an asset has a warranty end date. A work order raised while the asset is under warranty says so.
 */
class MaintenanceService
{
    public const TRADES = ['general', 'electrical', 'plumbing', 'hvac', 'lift', 'carpentry', 'it', 'kitchen', 'other'];
    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];
    public const FREQUENCY = ['weekly' => '+7 day', 'monthly' => '+1 month', 'quarterly' => '+3 month', 'half_yearly' => '+6 month', 'yearly' => '+1 year'];
    public const OPEN = ['open', 'in_progress', 'on_hold'];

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

    private function hk(): HousekeepingService
    {
        return app(HousekeepingService::class);
    }

    /* ============================== vendors and assets ============================== */

    public function checkVendor(array $clean, ?Record $existing): void
    {
        if (!in_array($clean['trade'] ?? '', self::TRADES, true)) {
            $this->bad('trade', 'Choose the trade.');
        }
        if (!in_array($clean['status'] ?? '', ['active', 'inactive'], true)) {
            $this->bad('status', 'Choose active or inactive.');
        }
        $c = (string) ($clean['contract_until'] ?? '');
        if ($c !== '' && !$this->isDate($c)) {
            $this->bad('contract_until', 'Write the date as year-month-day.');
        }
    }

    public function checkAsset(array $clean, ?Record $existing): void
    {
        $cat = (string) ($clean['category'] ?? '');
        if (!in_array($cat, ['hvac', 'plumbing', 'electrical', 'kitchen', 'laundry', 'furniture', 'it', 'lift', 'generator', 'other'], true)) {
            $this->bad('category', 'Choose the category.');
        }
        if (!in_array($clean['status'] ?? '', ['in_service', 'under_repair', 'retired'], true)) {
            $this->bad('status', 'Choose in service, under repair or retired.');
        }
        $p = (string) ($clean['purchase_date'] ?? '');
        $w = (string) ($clean['warranty_until'] ?? '');
        foreach (['purchase_date' => $p, 'warranty_until' => $w] as $f => $v) {
            if ($v !== '' && !$this->isDate($v)) {
                $this->bad($f, 'Write the date as year-month-day.');
            }
        }
        if ($p !== '' && $w !== '' && $w < $p) {
            $this->bad('warranty_until', 'The warranty cannot end before the purchase date.');
        }
        $v = (string) ($clean['vendor'] ?? '');
        if ($v !== '' && !$this->find('maintenance_vendors', $v)) {
            $this->bad('vendor', 'Choose a vendor from the list.');
        }
        if (($clean['status'] ?? '') === 'retired' && $existing) {
            foreach (Record::query()->where('register', 'work_orders')->where('data->asset', (string) $existing->id)->whereIn('data->status', self::OPEN)->get() as $o) {
                $this->bad('status', 'Work order ' . $o->data['number'] . ' is still open on this asset: finish or cancel it before retiring the asset.');
            }
        }
    }

    /** Warranty of an asset on a day: 'none', 'active', 'ending' (60 days or less) or 'expired'. */
    public function warrantyState(Record $asset, string $on): string
    {
        $w = (string) ($asset->data['warranty_until'] ?? '');
        if ($w === '') {
            return 'none';
        }
        if ($w < $on) {
            return 'expired';
        }
        return $w <= date('Y-m-d', strtotime($on . ' +60 day')) ? 'ending' : 'active';
    }

    /** Assets with a warranty, soonest end first. @return array<int,array{asset:Record,state:string,days:int}> */
    public function warrantyList(?string $today = null): array
    {
        $today = $today ?? $this->today();
        $out = [];
        foreach (Record::query()->where('register', 'assets')->get() as $a) {
            $w = (string) ($a->data['warranty_until'] ?? '');
            if ($w === '' || ($a->data['status'] ?? '') === 'retired') {
                continue;
            }
            $out[] = ['asset' => $a, 'state' => $this->warrantyState($a, $today), 'days' => (int) ((strtotime($w) - strtotime($today)) / 86400)];
        }
        usort($out, fn ($x, $y) => $x['days'] <=> $y['days']);
        return $out;
    }

    /** Work orders of an asset, newest first. @return array<int,Record> */
    public function historyOf(Record $asset): array
    {
        return Record::query()->where('register', 'work_orders')->where('data->asset', (string) $asset->id)->get()
            ->sortByDesc(fn ($w) => (string) ($w->data['reported_on'] ?? '') . $w->data['number'])->values()->all();
    }

    /* ============================== work orders ============================== */

    public function checkWorkOrder(array $clean, ?Record $existing): void
    {
        if ($existing && !in_array($existing->data['status'] ?? 'open', ['open', 'on_hold'], true)) {
            $this->bad('title', 'Only a work order that is open or on hold can be changed.');
        }
        if (!in_array($clean['priority'] ?? '', self::PRIORITIES, true)) {
            $this->bad('priority', 'Choose the priority.');
        }
        if (!in_array($clean['category'] ?? '', self::TRADES, true)) {
            $this->bad('category', 'Choose the trade.');
        }
        $asset = (string) ($clean['asset'] ?? '');
        $room = (string) ($clean['room'] ?? '');
        $loc = trim((string) ($clean['location'] ?? ''));
        if ($asset === '' && $room === '' && $loc === '') {
            $this->bad('location', 'Say where: choose an asset, a room, or write the place.');
        }
        if ($asset !== '') {
            $a = $this->find('assets', $asset);
            if (!$a) {
                $this->bad('asset', 'Choose an asset from the list.');
            }
            if (($a->data['status'] ?? '') === 'retired') {
                $this->bad('asset', 'This asset is retired.');
            }
        }
        if ($room !== '' && !$this->find('rooms', $room)) {
            $this->bad('room', 'Choose a room from the list.');
        }
        if (!empty($clean['block_room']) && $room === '') {
            $this->bad('block_room', 'To take a room out of order, choose the room.');
        }
        $rep = trim((string) ($clean['reported_on'] ?? ''));
        $due = trim((string) ($clean['due_date'] ?? ''));
        if ($rep !== '' && !$this->isDate($rep)) {
            $this->bad('reported_on', 'Write the date as year-month-day.');
        }
        if ($rep !== '' && $rep > $this->today()) {
            $this->bad('reported_on', 'The problem cannot be reported on a day that has not come yet.');
        }
        if ($due !== '') {
            if (!$this->isDate($due)) {
                $this->bad('due_date', 'Write the date as year-month-day.');
            }
            if ($due < ($rep !== '' ? $rep : $this->today())) {
                $this->bad('due_date', 'The due date cannot be before the day it was reported.');
            }
        }
        $v = (string) ($clean['vendor'] ?? '');
        if ($v !== '') {
            $vr = $this->find('maintenance_vendors', $v);
            if (!$vr || ($vr->data['status'] ?? '') !== 'active') {
                $this->bad('vendor', 'Choose an active vendor.');
            }
        }
        $t = (string) ($clean['technician'] ?? '');
        if ($t !== '' && !$this->find('staff_members', $t)) {
            $this->bad('technician', 'Choose a person from the staff register.');
        }
    }

    public function prepareWorkOrder(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'open', 'started_on' => '', 'completed_on' => '', 'resolution' => '', 'hold_reason' => '', 'blocked' => '', 'schedule' => '', 'cost' => 0]);
        if (trim((string) ($data['reported_on'] ?? '')) === '') {
            $data['reported_on'] = $this->today($by);
        }
        $a = $this->find('assets', $data['asset'] ?? '');
        $data['warranty'] = ($a && $this->warrantyState($a, (string) $data['reported_on']) !== 'none' && $this->warrantyState($a, (string) $data['reported_on']) !== 'expired') ? 'yes' : '';
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('work_orders', 'WO');
        }
        return $data;
    }

    private function blockRoom(Record $wo, User $by): array
    {
        if (empty($wo->data['block_room']) || !empty($wo->data['blocked'])) {
            return [];
        }
        $room = $this->find('rooms', $wo->data['room'] ?? '');
        if (!$room || in_array($room->data['status'] ?? '', HousekeepingService::OUT, true)) {
            return [];
        }
        $this->hk()->setStatus($room, 'out_of_order', 'Work order ' . $wo->data['number'], $by);
        return ['blocked' => 'yes'];
    }

    private function releaseRoom(Record $wo, User $by): array
    {
        if (empty($wo->data['blocked'])) {
            return [];
        }
        $room = $this->find('rooms', $wo->data['room'] ?? '');
        if ($room && ($room->data['status'] ?? '') === 'out_of_order') {
            $this->hk()->setStatus($room, 'dirty', 'Work order ' . $wo->data['number'] . ' finished', $by);
        }
        return ['blocked' => ''];
    }

    private function otherWorkOn(Record $asset, Record $except): bool
    {
        foreach (Record::query()->where('register', 'work_orders')->where('data->asset', (string) $asset->id)->where('data->status', 'in_progress')->get() as $o) {
            if ($o->id !== $except->id) {
                return true;
            }
        }
        return false;
    }

    public function woStart(Record $wo, User $by): void
    {
        $st = (string) ($wo->data['status'] ?? '');
        if (!in_array($st, ['open', 'on_hold'], true)) {
            $this->fail('A work order that is ' . str_replace('_', ' ', $st) . ' cannot be started.');
        }
        $changes = $this->blockRoom($wo, $by);
        $changes['status'] = 'in_progress';
        $changes['hold_reason'] = '';
        if (trim((string) ($wo->data['started_on'] ?? '')) === '') {
            $changes['started_on'] = $this->today($by);
        }
        $asset = $this->find('assets', $wo->data['asset'] ?? '');
        if ($asset && ($asset->data['status'] ?? '') === 'in_service') {
            $this->touch($asset, ['status' => 'under_repair'], 'asset_under_repair');
        }
        $this->touch($wo, $changes, 'wo_started');
    }

    public function woHold(Record $wo, ?string $reason, User $by): void
    {
        if (($wo->data['status'] ?? '') !== 'in_progress') {
            $this->fail('Only work in progress can be put on hold.');
        }
        $reason = trim((string) $reason);
        if ($reason === '') {
            $this->fail('Write why the work is on hold (for example: waiting for a part).');
        }
        $this->touch($wo, ['status' => 'on_hold', 'hold_reason' => mb_substr($reason, 0, 190)], 'wo_on_hold');
    }

    public function woComplete(Record $wo, ?string $resolution, ?string $cost, User $by): void
    {
        if (($wo->data['status'] ?? '') !== 'in_progress') {
            $this->fail('Only work in progress can be completed (this one is ' . str_replace('_', ' ', (string) ($wo->data['status'] ?? '')) . '). Start it first.');
        }
        $resolution = trim((string) $resolution);
        if ($resolution === '') {
            $this->fail('Write what was done.');
        }
        $minor = (int) ($wo->data['cost'] ?? 0);
        $cost = trim((string) $cost);
        if ($cost !== '') {
            try {
                $p = \App\Support\Money::toMinor($cost, app(RecordService::class)->currency());
            } catch (\InvalidArgumentException) {
                $p = null;
            }
            if ($p === null || $p < 0) {
                $this->fail('Write the cost like 25.00.');
            }
            $minor = $p;
        }
        $changes = $this->releaseRoom($wo, $by);
        $today = $this->today($by);
        $changes += ['status' => 'completed', 'completed_on' => $today, 'resolution' => mb_substr($resolution, 0, 500), 'cost' => $minor];
        $asset = $this->find('assets', $wo->data['asset'] ?? '');
        if ($asset && ($asset->data['status'] ?? '') === 'under_repair' && !$this->otherWorkOn($asset, $wo)) {
            $this->touch($asset, ['status' => 'in_service'], 'asset_in_service');
        }
        $this->touch($wo, $changes, 'wo_completed');
        $sch = $this->find('pm_schedules', $wo->data['schedule'] ?? '');
        if ($sch) {
            $this->touch($sch, ['last_done' => $today, 'next_due' => date('Y-m-d', strtotime($today . ' ' . (self::FREQUENCY[$sch->data['frequency'] ?? 'monthly'] ?? '+1 month')))], 'schedule_done');
        }
    }

    public function woCancel(Record $wo, ?string $reason, User $by): void
    {
        $st = (string) ($wo->data['status'] ?? '');
        if (!in_array($st, ['open', 'on_hold'], true)) {
            $this->fail('A work order that is ' . str_replace('_', ' ', $st) . ' cannot be cancelled.');
        }
        $reason = trim((string) $reason);
        if ($reason === '') {
            $this->fail('Write the reason for cancelling.');
        }
        $changes = $this->releaseRoom($wo, $by);
        $asset = $this->find('assets', $wo->data['asset'] ?? '');
        if ($asset && ($asset->data['status'] ?? '') === 'under_repair' && !$this->otherWorkOn($asset, $wo)) {
            $this->touch($asset, ['status' => 'in_service'], 'asset_in_service');
        }
        $this->touch($wo, $changes + ['status' => 'cancelled', 'resolution' => mb_substr('Cancelled: ' . $reason, 0, 500)], 'wo_cancelled');
    }

    /* ============================== preventive schedules ============================== */

    public function checkSchedule(array $clean, ?Record $existing): void
    {
        if (!isset(self::FREQUENCY[$clean['frequency'] ?? ''])) {
            $this->bad('frequency', 'Choose how often.');
        }
        if (!$this->isDate((string) ($clean['start_date'] ?? ''))) {
            $this->bad('start_date', 'Write the date as year-month-day.');
        }
        $a = $this->find('assets', $clean['asset'] ?? '');
        if (!$a) {
            $this->bad('asset', 'Choose an asset from the list.');
        }
        if (($a->data['status'] ?? '') === 'retired') {
            $this->bad('asset', 'This asset is retired.');
        }
        if (!in_array($clean['status'] ?? '', ['active', 'paused'], true)) {
            $this->bad('status', 'Choose active or paused.');
        }
        $v = (string) ($clean['vendor'] ?? '');
        if ($v !== '' && !$this->find('maintenance_vendors', $v)) {
            $this->bad('vendor', 'Choose a vendor from the list.');
        }
    }

    public function prepareSchedule(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['last_done' => '', 'next_due' => '']);
        if ((string) $data['last_done'] === '') {
            $data['next_due'] = (string) $data['start_date'];
        }
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('pm_schedules', 'PM');
        }
        return $data;
    }

    /** Active schedules that are due on or before a day plus the look-ahead. @return array<int,array{schedule:Record,overdue:bool,open:?Record}> */
    public function dueList(?string $today = null, int $ahead = 7): array
    {
        $today = $today ?? $this->today();
        $limit = date('Y-m-d', strtotime($today . ' +' . $ahead . ' day'));
        $out = [];
        foreach (Record::query()->where('register', 'pm_schedules')->where('data->status', 'active')->get() as $s) {
            $due = (string) ($s->data['next_due'] ?? '');
            if ($due === '' || $due > $limit) {
                continue;
            }
            $out[] = ['schedule' => $s, 'overdue' => $due < $today, 'open' => $this->openOrderOf($s)];
        }
        usort($out, fn ($a, $b) => strcmp((string) $a['schedule']->data['next_due'], (string) $b['schedule']->data['next_due']));
        return $out;
    }

    public function openOrderOf(Record $schedule): ?Record
    {
        return Record::query()->where('register', 'work_orders')->where('data->schedule', (string) $schedule->id)->whereIn('data->status', self::OPEN)->first();
    }

    /** Makes the work order of a schedule. */
    public function scheduleMake(Record $s, User $by): Record
    {
        if (($s->data['status'] ?? '') !== 'active') {
            $this->fail('This schedule is paused.');
        }
        if ($o = $this->openOrderOf($s)) {
            $this->fail('This schedule already has an open work order (' . $o->data['number'] . ').');
        }
        $asset = $this->find('assets', $s->data['asset'] ?? '');
        if (!$asset || ($asset->data['status'] ?? '') === 'retired') {
            $this->fail('The asset of this schedule is missing or retired.');
        }
        $today = $this->today($by);
        $due = (string) ($s->data['next_due'] ?? '');
        $number = $this->hr()->next('work_orders', 'WO');
        return $this->make('work_orders', $s->property_id, [
            'number' => $number, 'title' => 'Routine: ' . $s->data['title'], 'description' => (string) ($s->data['checklist'] ?? ''), 'priority' => 'normal',
            'category' => $this->tradeOf($asset), 'asset' => (string) $asset->id, 'room' => (string) ($asset->data['room'] ?? ''), 'location' => (string) ($asset->data['location'] ?? ''),
            'block_room' => '', 'reported_by' => 'Preventive schedule ' . $s->data['number'], 'reported_on' => $today, 'due_date' => $due !== '' && $due >= $today ? $due : $today,
            'vendor' => (string) ($s->data['vendor'] ?? ''), 'technician' => '', 'cost' => 0, 'status' => 'open', 'started_on' => '', 'completed_on' => '', 'resolution' => '',
            'hold_reason' => '', 'blocked' => '', 'schedule' => (string) $s->id,
            'warranty' => $this->warrantyState($asset, $today) !== 'none' && $this->warrantyState($asset, $today) !== 'expired' ? 'yes' : '',
        ], $number . ' - Routine: ' . $s->data['title']);
    }

    /** Makes the work orders of all due schedules that have none open. Returns how many were made. */
    public function makeAllDue(User $by): int
    {
        $n = 0;
        foreach ($this->dueList($this->today($by), 0) as $row) {
            if ($row['open'] === null) {
                $this->scheduleMake($row['schedule'], $by);
                $n++;
            }
        }
        return $n;
    }

    private function tradeOf(Record $asset): string
    {
        $c = (string) ($asset->data['category'] ?? '');
        return ['hvac' => 'hvac', 'plumbing' => 'plumbing', 'electrical' => 'electrical', 'kitchen' => 'kitchen', 'lift' => 'lift', 'it' => 'it'][$c] ?? 'general';
    }

    /* ============================== overview ============================== */

    /** @return array{open:int,urgent:int,overdue:int,due_pm:int,warranty:int,under_repair:int} */
    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        $open = Record::query()->where('register', 'work_orders')->whereIn('data->status', self::OPEN)->get();
        return [
            'open' => $open->count(),
            'urgent' => $open->filter(fn ($w) => ($w->data['priority'] ?? '') === 'urgent')->count(),
            'overdue' => $open->filter(fn ($w) => (string) ($w->data['due_date'] ?? '') !== '' && (string) $w->data['due_date'] < $today)->count(),
            'due_pm' => count($this->dueList($today, 0)),
            'warranty' => count(array_filter($this->warrantyList($today), fn ($x) => $x['state'] === 'ending')),
            'under_repair' => Record::query()->where('register', 'assets')->where('data->status', 'under_repair')->count(),
        ];
    }
}
