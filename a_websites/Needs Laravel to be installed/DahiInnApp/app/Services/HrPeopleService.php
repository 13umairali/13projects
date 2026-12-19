<?php
// Dahiinn P5.S2 ID-0006 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

/**
 * HR & Recruitment, part two (sub-phase 5.2): the people side of the staff register.
 *
 *   Attendance      one record per person per day (present / late / absent / on leave / day off), with check-in and check-out.
 *   Rosters         one record per person per day: the shift (morning, general, evening, night, off).
 *   Leave           request (pending) -> approved / rejected / cancelled; yearly limits for annual, sick, casual and maternity leave.
 *   Payroll         a run for one month (draft -> calculated -> approved -> paid). Payslips are made by the program from the staff register,
 *                   the approved unpaid leave and the absent days. Approving posts Dr 5100 Salaries & Wages, Cr 2300 Accrued Expenses;
 *                   paying posts Dr 2300, Cr cash or bank.
 *   Training        a training session (planned -> done / cancelled) and who took part.
 *   Appraisal       four scores from 1 to 5, an average and a rating (draft -> submitted -> final).
 *   Disciplinary    warnings and suspensions (open -> closed / withdrawn).
 *   Exit            resignation, termination and so on (pending -> approved -> completed); completing it closes the staff record and the active contract.
 *
 * Forms are checked by the check* methods; the status of a record is never typed, it only moves through the buttons.
 */
class HrPeopleService
{
    public const ENTITLEMENT = ['annual' => 14, 'sick' => 10, 'casual' => 7, 'maternity' => 90];
    public const LEAVE_KINDS = ['annual', 'sick', 'casual', 'unpaid', 'maternity'];
    public const SHIFTS = ['morning' => ['06:00', '14:00'], 'general' => ['09:00', '17:00'], 'evening' => ['14:00', '22:00'], 'night' => ['22:00', '06:00'], 'off' => ['', '']];
    public const DAY_STATUS = ['present', 'late', 'absent', 'leave', 'off'];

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

    private function money(): string
    {
        return app(RecordService::class)->currency();
    }

    private function hr(): HrService
    {
        return app(HrService::class);
    }

    private function acc(): AccountingService
    {
        return app(AccountingService::class);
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

    private function isTime(string $t): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
    }

    private function minutes(string $t): int
    {
        return (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
    }

    /** Whole days from a date to another one, both counted. */
    private function dayCount(string $from, string $to): int
    {
        return (int) (new \DateTimeImmutable($from))->diff(new \DateTimeImmutable($to))->days + 1;
    }

    /** @return array{0:string,1:string,2:int} first day, last day, number of days of a month "YYYY-MM" */
    private function monthRange(string $month): array
    {
        $first = new \DateTimeImmutable($month . '-01');
        return [$first->format('Y-m-d'), $first->format('Y-m-t'), (int) $first->format('t')];
    }

    private function minor(string $text): ?int
    {
        try {
            return Money::toMinor(trim($text), $this->money());
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function activeStaff($id, string $field = 'staff'): Record
    {
        $s = $this->find('staff_members', $id);
        if (!$s) {
            $this->bad($field, 'Choose the staff member.');
        }
        if (($s->data['status'] ?? '') === 'exited') {
            $this->bad($field, 'This person has left the hotel.');
        }
        return $s;
    }

    /* ============================== attendance ============================== */

    public function checkAttendance(array $clean, ?Record $existing): void
    {
        $staff = $this->activeStaff($clean['staff'] ?? '');
        $date = (string) ($clean['date'] ?? '');
        if ($date > $this->today()) {
            $this->bad('date', 'Attendance cannot be recorded for a day that has not come yet.');
        }
        $status = (string) ($clean['status'] ?? '');
        if (!in_array($status, self::DAY_STATUS, true)) {
            $this->bad('status', 'Choose present, late, absent, on leave or day off.');
        }
        $in = trim((string) ($clean['check_in'] ?? ''));
        $out = trim((string) ($clean['check_out'] ?? ''));
        if (in_array($status, ['absent', 'leave', 'off'], true)) {
            if ($in !== '' || $out !== '') {
                $this->bad('check_in', 'A day marked absent, on leave or day off has no check-in or check-out.');
            }
        } else {
            if (!$this->isTime($in)) {
                $this->bad('check_in', 'Write the check-in time like 09:00.');
            }
            if ($out !== '' && !$this->isTime($out)) {
                $this->bad('check_out', 'Write the check-out time like 17:30.');
            }
            if ($out !== '' && $out <= $in) {
                $this->bad('check_out', 'The check-out must be after the check-in.');
            }
        }
        $q = Record::query()->where('register', 'attendance')->where('data->staff', (string) $staff->id)->where('data->date', $date);
        if ($existing) {
            $q->where('id', '!=', $existing->id);
        }
        if ($q->exists()) {
            $this->bad('date', 'The attendance of this person for that day is already recorded.');
        }
    }

    public function prepareAttendance(array $data, ?Record $rec, User $by): array
    {
        $staff = $this->find('staff_members', $data['staff'] ?? '');
        $data['name'] = (string) ($staff->data['name'] ?? '');
        $in = trim((string) ($data['check_in'] ?? ''));
        $out = trim((string) ($data['check_out'] ?? ''));
        $data['minutes'] = ($in !== '' && $out !== '') ? $this->minutes($out) - $this->minutes($in) : 0;
        return $data;
    }

    /** Per person counts for a month. @return array{month:string,rows:array<int,array<string,mixed>>} */
    public function attendanceMonth(string $month): array
    {
        [$first, $last] = $this->monthRange($month);
        $rows = [];
        foreach (Record::query()->where('register', 'staff_members')->get() as $s) {
            if (($s->data['status'] ?? '') === 'exited') {
                continue;
            }
            $rows[$s->id] = ['staff' => $s, 'present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'off' => 0, 'minutes' => 0];
        }
        foreach (Record::query()->where('register', 'attendance')->where('data->date', '>=', $first)->where('data->date', '<=', $last)->get() as $a) {
            $k = $a->data['staff'] ?? '';
            if (!isset($rows[$k])) {
                continue;
            }
            $st = (string) ($a->data['status'] ?? '');
            if (isset($rows[$k][$st])) {
                $rows[$k][$st]++;
            }
            $rows[$k]['minutes'] += (int) ($a->data['minutes'] ?? 0);
        }
        uasort($rows, fn ($a, $b) => strcmp((string) $a['staff']->data['name'], (string) $b['staff']->data['name']));
        return ['month' => $month, 'rows' => array_values($rows)];
    }

    /* ============================== rosters ============================== */

    public function checkRoster(array $clean, ?Record $existing): void
    {
        $staff = $this->activeStaff($clean['staff'] ?? '');
        $date = (string) ($clean['date'] ?? '');
        if (!$existing && $date < $this->today()) {
            $this->bad('date', 'A roster cannot be made for a day that has passed.');
        }
        $shift = (string) ($clean['shift'] ?? '');
        if (!isset(self::SHIFTS[$shift])) {
            $this->bad('shift', 'Choose the shift.');
        }
        $start = trim((string) ($clean['start'] ?? ''));
        $end = trim((string) ($clean['end'] ?? ''));
        if ($shift === 'off') {
            if ($start !== '' || $end !== '') {
                $this->bad('start', 'A day off has no start or end time.');
            }
        } else {
            if ($start !== '' && !$this->isTime($start)) {
                $this->bad('start', 'Write the start time like 06:00.');
            }
            if ($end !== '' && !$this->isTime($end)) {
                $this->bad('end', 'Write the end time like 14:00.');
            }
        }
        $q = Record::query()->where('register', 'rosters')->where('data->staff', (string) $staff->id)->where('data->date', $date);
        if ($existing) {
            $q->where('id', '!=', $existing->id);
        }
        if ($q->exists()) {
            $this->bad('date', 'This person already has a roster for that day.');
        }
    }

    public function prepareRoster(array $data, ?Record $rec, User $by): array
    {
        $staff = $this->find('staff_members', $data['staff'] ?? '');
        $data['name'] = (string) ($staff->data['name'] ?? '');
        $shift = (string) ($data['shift'] ?? '');
        [$s, $e] = self::SHIFTS[$shift] ?? ['', ''];
        $data['start'] = $shift === 'off' ? '' : (trim((string) ($data['start'] ?? '')) !== '' ? trim((string) $data['start']) : $s);
        $data['end'] = $shift === 'off' ? '' : (trim((string) ($data['end'] ?? '')) !== '' ? trim((string) $data['end']) : $e);
        return $data;
    }

    /* ============================== leave ============================== */

    /** First problem of a leave request (null when it is fine). $data holds staff, kind, from_date, to_date; $except is the request itself. */
    private function leaveProblem(array $data, ?Record $except): ?string
    {
        $staff = (string) ($data['staff'] ?? '');
        $from = (string) ($data['from_date'] ?? '');
        $to = (string) ($data['to_date'] ?? '');
        $kind = (string) ($data['kind'] ?? '');
        $days = $this->dayCount($from, $to);
        foreach (Record::query()->where('register', 'leaves')->where('data->staff', $staff)->get() as $o) {
            if ($except && $o->id === $except->id) {
                continue;
            }
            if (!in_array($o->data['status'] ?? '', ['pending', 'approved'], true)) {
                continue;
            }
            if ((string) $o->data['from_date'] <= $to && (string) $o->data['to_date'] >= $from) {
                return 'This person already has leave (' . $o->data['number'] . ') on some of these days.';
            }
        }
        if (isset(self::ENTITLEMENT[$kind])) {
            $year = substr($from, 0, 4);
            $used = 0;
            foreach (Record::query()->where('register', 'leaves')->where('data->staff', $staff)->where('data->kind', $kind)->get() as $o) {
                if (($except && $o->id === $except->id) || !in_array($o->data['status'] ?? '', ['pending', 'approved'], true)) {
                    continue;
                }
                if (substr((string) $o->data['from_date'], 0, 4) === $year) {
                    $used += (int) $o->data['days'];
                }
            }
            $left = self::ENTITLEMENT[$kind] - $used;
            if ($days > $left) {
                return 'Only ' . max(0, $left) . ' day(s) of ' . $kind . ' leave are left in ' . $year . ' (the limit is ' . self::ENTITLEMENT[$kind] . ' days a year).';
            }
        }
        return null;
    }

    public function checkLeave(array $clean, ?Record $existing): void
    {
        $this->activeStaff($clean['staff'] ?? '');
        if (!in_array($clean['kind'] ?? '', self::LEAVE_KINDS, true)) {
            $this->bad('kind', 'Choose the kind of leave.');
        }
        $from = (string) ($clean['from_date'] ?? '');
        $to = (string) ($clean['to_date'] ?? '');
        if (!$this->isDate($from) || !$this->isDate($to)) {
            $this->bad('from_date', 'Write the first and the last day of the leave.');
        }
        if ($to < $from) {
            $this->bad('to_date', 'The last day cannot be before the first day.');
        }
        if (substr($from, 0, 4) !== substr($to, 0, 4)) {
            $this->bad('to_date', 'A leave cannot run over the new year: make one request for each year.');
        }
        if ($this->dayCount($from, $to) > 90) {
            $this->bad('to_date', 'A leave request is for 90 days at most.');
        }
        if ($existing && ($existing->data['status'] ?? 'pending') !== 'pending') {
            $this->bad('staff', 'Only a pending leave request can be changed.');
        }
        $p = $this->leaveProblem($clean, $existing);
        if ($p !== null) {
            $this->bad('from_date', $p);
        }
    }

    public function prepareLeave(array $data, ?Record $rec, User $by): array
    {
        $staff = $this->find('staff_members', $data['staff'] ?? '');
        $data['name'] = (string) ($staff->data['name'] ?? '');
        $data['days'] = $this->dayCount((string) $data['from_date'], (string) $data['to_date']);
        $data = $this->keep($data, $rec, ['status' => 'pending', 'decision' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('leaves', 'LV');
        }
        return $data;
    }

    public function leaveDecide(Record $l, string $to, ?string $note, User $by): void
    {
        if (($l->data['status'] ?? '') !== 'pending') {
            $this->fail('This leave request is already ' . ($l->data['status'] ?? '') . '.');
        }
        if (!in_array($to, ['approved', 'rejected'], true)) {
            $this->fail('Unknown action.');
        }
        $note = trim((string) $note);
        if ($to === 'rejected' && $note === '') {
            $this->fail('Write the reason for rejecting this leave.');
        }
        if ($to === 'approved') {
            $staff = $this->find('staff_members', $l->data['staff'] ?? '');
            if (!$staff || ($staff->data['status'] ?? '') === 'exited') {
                $this->fail('This person has left the hotel.');
            }
            $p = $this->leaveProblem((array) $l->data, $l);
            if ($p !== null) {
                $this->fail($p);
            }
        }
        $this->touch($l, ['status' => $to, 'decision' => $note], 'leave_' . $to);
    }

    public function leaveCancel(Record $l, User $by): void
    {
        $st = (string) ($l->data['status'] ?? '');
        if (!in_array($st, ['pending', 'approved'], true)) {
            $this->fail('This leave request is already ' . $st . '.');
        }
        if ($st === 'approved' && (string) $l->data['from_date'] <= $this->today($by)) {
            $this->fail('Leave that has already started cannot be cancelled.');
        }
        $this->touch($l, ['status' => 'cancelled'], 'leave_cancelled');
    }

    /** @return array<string,array{entitled:int,used:int,pending:int,left:int}> */
    public function leaveBalance(Record $staff, string $year): array
    {
        $out = [];
        foreach (self::ENTITLEMENT as $k => $n) {
            $out[$k] = ['entitled' => $n, 'used' => 0, 'pending' => 0, 'left' => $n];
        }
        foreach (Record::query()->where('register', 'leaves')->where('data->staff', (string) $staff->id)->get() as $o) {
            $k = (string) ($o->data['kind'] ?? '');
            if (!isset($out[$k]) || substr((string) $o->data['from_date'], 0, 4) !== $year) {
                continue;
            }
            if (($o->data['status'] ?? '') === 'approved') {
                $out[$k]['used'] += (int) $o->data['days'];
            } elseif (($o->data['status'] ?? '') === 'pending') {
                $out[$k]['pending'] += (int) $o->data['days'];
            }
        }
        foreach ($out as $k => $v) {
            $out[$k]['left'] = $v['entitled'] - $v['used'] - $v['pending'];
        }
        return $out;
    }

    /* ============================== payroll ============================== */

    public function checkRun(array $clean, ?Record $existing): void
    {
        $month = (string) ($clean['month'] ?? '');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->bad('month', 'Write the month like 2026-10.');
        }
        if ($month > substr($this->today(), 0, 7)) {
            $this->bad('month', 'Payroll cannot be prepared for a month that has not come yet.');
        }
        if ($existing && ($existing->data['status'] ?? 'draft') !== 'draft') {
            $this->bad('month', 'Only a draft payroll can be changed.');
        }
        $property = $existing ? $existing->property_id : app(\App\Support\TenantContext::class)->propertyId();
        $q = Record::query()->where('register', 'payroll_runs')->where('data->month', $month);
        if ($property !== null) {
            $q->where('property_id', $property);
        }
        if ($existing) {
            $q->where('id', '!=', $existing->id);
        }
        if ($q->exists()) {
            $this->bad('month', 'There is already a payroll for ' . $month . '.');
        }
    }

    public function prepareRun(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'draft', 'staff_count' => 0, 'total' => 0, 'voucher' => '', 'paid_voucher' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('payroll_runs', 'PR');
        }
        return $data;
    }

    /** @return array<int,Record> */
    public function payslipsOf(Record $run): array
    {
        return Record::query()->where('register', 'payslips')->where('data->run', (string) $run->id)->get()->sortBy(fn ($p) => (string) ($p->data['name'] ?? ''))->values()->all();
    }

    /** Days of approved unpaid leave of a person inside a month. */
    private function unpaidDays(Record $staff, string $first, string $last): int
    {
        $n = 0;
        foreach (Record::query()->where('register', 'leaves')->where('data->staff', (string) $staff->id)->get() as $l) {
            if (($l->data['status'] ?? '') !== 'approved' || ($l->data['kind'] ?? '') !== 'unpaid') {
                continue;
            }
            $a = max((string) $l->data['from_date'], $first);
            $b = min((string) $l->data['to_date'], $last);
            if ($a <= $b) {
                $n += $this->dayCount($a, $b);
            }
        }
        return $n;
    }

    private function absentDays(Record $staff, string $first, string $last): int
    {
        return Record::query()->where('register', 'attendance')->where('data->staff', (string) $staff->id)->where('data->status', 'absent')
            ->where('data->date', '>=', $first)->where('data->date', '<=', $last)->count();
    }

    /** Makes (or makes again) the payslips of a run. Returns the number of payslips. */
    public function runCalculate(Record $run, User $by): int
    {
        $st = (string) ($run->data['status'] ?? '');
        if (!in_array($st, ['draft', 'calculated'], true)) {
            $this->fail('A payroll that is ' . $st . ' cannot be calculated again.');
        }
        [$first, $last, $dim] = $this->monthRange((string) $run->data['month']);
        $kept = [];
        foreach ($this->payslipsOf($run) as $p) {
            $kept[$p->data['staff'] ?? ''] = ['bonus' => (int) ($p->data['bonus'] ?? 0), 'other' => (int) ($p->data['other_deduction'] ?? 0), 'note' => (string) ($p->data['note'] ?? '')];
            $p->delete();
        }
        $count = 0;
        $total = 0;
        $staffList = Record::query()->where('register', 'staff_members')->where('property_id', $run->property_id)->get()
            ->sortBy(fn ($s) => (string) ($s->data['name'] ?? ''));
        foreach ($staffList as $s) {
            $d = (array) $s->data;
            if (!in_array($d['status'] ?? '', ['active', 'on_leave'], true) || (string) ($d['join_date'] ?? '') > $last || (int) ($d['salary'] ?? 0) <= 0) {
                continue;
            }
            $salary = (int) $d['salary'];
            $basic = $salary;
            if ((string) $d['join_date'] >= $first) {
                $basic = intdiv($salary * ($dim - (int) substr((string) $d['join_date'], 8, 2) + 1), $dim);
            }
            $perDay = intdiv($salary, 30);
            $unpaid = $this->unpaidDays($s, $first, $last);
            $absent = $this->absentDays($s, $first, $last);
            $dedUnpaid = min($basic, $perDay * $unpaid);
            $dedAbsent = min($basic - $dedUnpaid, $perDay * $absent);
            $k = $kept[(string) $s->id] ?? ['bonus' => 0, 'other' => 0, 'note' => ''];
            $net = max(0, $basic + $k['bonus'] - $dedUnpaid - $dedAbsent - $k['other']);
            $number = $this->hr()->next('payslips', 'PS');
            $this->make('payslips', (string) $run->property_id, [
                'number' => $number, 'run' => (string) $run->id, 'staff' => (string) $s->id, 'name' => (string) $d['name'], 'month' => (string) $run->data['month'],
                'basic' => $basic, 'unpaid_days' => $unpaid, 'absent_days' => $absent, 'deduction_unpaid' => $dedUnpaid, 'deduction_absent' => $dedAbsent,
                'bonus' => $k['bonus'], 'other_deduction' => $k['other'], 'net' => $net, 'note' => $k['note'],
            ], $number . ' - ' . $d['name']);
            $count++;
            $total += $net;
        }
        if ($count === 0) {
            $this->fail('There is no staff member with a salary to pay in ' . $run->data['month'] . ' for this property.');
        }
        $this->touch($run, ['status' => 'calculated', 'staff_count' => $count, 'total' => $total], 'payroll_calculated');
        return $count;
    }

    /** Bonus and other deduction of one payslip, while the payroll is calculated. Amounts are written like 25.00. */
    public function payslipAdjust(Record $p, string $bonus, string $other, string $note, User $by): void
    {
        $run = $this->find('payroll_runs', $p->data['run'] ?? '');
        if (!$run || ($run->data['status'] ?? '') !== 'calculated') {
            $this->fail('Payslips can be changed only while the payroll is "calculated".');
        }
        $b = trim($bonus) === '' ? 0 : $this->minor($bonus);
        $o = trim($other) === '' ? 0 : $this->minor($other);
        if ($b === null || $o === null || $b < 0 || $o < 0) {
            $this->fail('Write the amounts like 25.00 (not negative).');
        }
        $d = (array) $p->data;
        $net = max(0, (int) $d['basic'] + $b - (int) $d['deduction_unpaid'] - (int) $d['deduction_absent'] - $o);
        $this->touch($p, ['bonus' => $b, 'other_deduction' => $o, 'net' => $net, 'note' => mb_substr(trim($note), 0, 190)], 'payslip_adjusted');
        $total = 0;
        foreach ($this->payslipsOf($run) as $x) {
            $total += (int) $x->data['net'];
        }
        $this->touch($run, ['total' => $total], 'payroll_total');
    }

    private function account(string $code): Record
    {
        $a = $this->acc()->accountByCode($code);
        if (!$a || ($a->data['active'] ?? true) === false) {
            $this->fail('The account ' . $code . ' is missing or switched off. Open Chart of Accounts and press "Load the standard chart".');
        }
        return $a;
    }

    /** Approves the payroll and posts the cost: Dr 5100 Salaries & Wages, Cr 2300 Accrued Expenses. */
    public function runApprove(Record $run, User $by): Record
    {
        if (($run->data['status'] ?? '') !== 'calculated') {
            $this->fail('Only a calculated payroll can be approved (this one is ' . ($run->data['status'] ?? '') . ').');
        }
        $total = 0;
        foreach ($this->payslipsOf($run) as $x) {
            $total += (int) $x->data['net'];
        }
        if ($total <= 0) {
            $this->fail('There is nothing to pay in this payroll.');
        }
        [, $last] = $this->monthRange((string) $run->data['month']);
        $date = min($last, $this->today($by));
        $v = $this->acc()->post('journal', $date, 'Payroll ' . $run->data['month'] . ' (' . $run->data['number'] . ')', [
            ['account' => (string) $this->account('5100')->id, 'debit' => $total, 'memo' => 'Salaries ' . $run->data['month']],
            ['account' => (string) $this->account('2300')->id, 'credit' => $total, 'memo' => 'Salaries to pay'],
        ], (string) $run->data['number'], $by, [], (string) $run->property_id);
        $this->touch($run, ['status' => 'approved', 'total' => $total, 'voucher' => (string) $v->id, 'approved_on' => $date], 'payroll_approved');
        return $v;
    }

    /** Pays the approved payroll out of a cash or bank account: Dr 2300, Cr cash or bank. */
    public function runPay(Record $run, string $from, ?string $date, User $by): Record
    {
        if (($run->data['status'] ?? '') !== 'approved') {
            $this->fail('Only an approved payroll can be paid (this one is ' . ($run->data['status'] ?? '') . ').');
        }
        $bank = Record::query()->where('register', 'accounts')->find($from);
        if (!$bank || empty($bank->data['bank']) || ($bank->data['active'] ?? true) === false) {
            $this->fail('Choose an active cash or bank account to pay from.');
        }
        $date = $date !== null && $date !== '' ? $date : $this->today($by);
        $total = (int) $run->data['total'];
        $v = $this->acc()->post('payment', $date, 'Salaries paid ' . $run->data['month'] . ' (' . $run->data['number'] . ')', [
            ['account' => (string) $this->account('2300')->id, 'debit' => $total, 'memo' => 'Salaries ' . $run->data['month']],
            ['account' => (string) $bank->id, 'credit' => $total, 'memo' => 'Salaries paid'],
        ], (string) $run->data['number'], $by, [], (string) $run->property_id);
        $this->touch($run, ['status' => 'paid', 'paid_voucher' => (string) $v->id, 'paid_on' => $date], 'payroll_paid');
        return $v;
    }

    public function payslipText(Record $p, User $by): string
    {
        $c = $this->money();
        $d = (array) $p->data;
        $m = fn ($v) => Money::format((int) $v, $c);
        $t = 'Payslip ' . $d['number'] . ' for ' . $d['month'] . "\n\nName: " . $d['name'] . "\n\n"
            . 'Basic salary: ' . $m($d['basic']) . "\n"
            . 'Bonus: ' . $m($d['bonus'] ?? 0) . "\n"
            . 'Unpaid leave (' . ($d['unpaid_days'] ?? 0) . " day(s)): -" . $m($d['deduction_unpaid'] ?? 0) . "\n"
            . 'Absent (' . ($d['absent_days'] ?? 0) . " day(s)): -" . $m($d['deduction_absent'] ?? 0) . "\n"
            . 'Other deduction: -' . $m($d['other_deduction'] ?? 0) . "\n"
            . "\nNet pay: " . $m($d['net']) . "\n";
        if (trim((string) ($d['note'] ?? '')) !== '') {
            $t .= "\nNote: " . $d['note'] . "\n";
        }
        return $t;
    }

    /* ============================== training ============================== */

    public function checkTraining(array $clean, ?Record $existing): void
    {
        if (!in_array($clean['kind'] ?? '', ['induction', 'safety', 'skill', 'compliance', 'other'], true)) {
            $this->bad('kind', 'Choose the kind of training.');
        }
        $h = (string) ($clean['hours'] ?? '');
        if (!ctype_digit($h) || (int) $h < 1 || (int) $h > 200) {
            $this->bad('hours', 'Hours is a whole number from 1 to 200.');
        }
        if (!$existing && (string) ($clean['date'] ?? '') < $this->today()) {
            $this->bad('date', 'A new training cannot be planned for a day that has passed.');
        }
        if ($existing && ($existing->data['status'] ?? 'planned') !== 'planned') {
            $this->bad('title', 'Only a planned training can be changed.');
        }
    }

    public function prepareTraining(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'planned']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('trainings', 'TR');
        }
        return $data;
    }

    public function trainingFinish(Record $t, User $by): void
    {
        if (($t->data['status'] ?? '') !== 'planned') {
            $this->fail('This training is already ' . ($t->data['status'] ?? '') . '.');
        }
        if ((string) $t->data['date'] > $this->today($by)) {
            $this->fail('This training is on ' . $t->data['date'] . ': it can be finished on that day or after.');
        }
        $this->touch($t, ['status' => 'done'], 'training_done');
    }

    public function trainingCancel(Record $t, User $by): void
    {
        if (($t->data['status'] ?? '') !== 'planned') {
            $this->fail('This training is already ' . ($t->data['status'] ?? '') . '.');
        }
        $this->touch($t, ['status' => 'cancelled'], 'training_cancelled');
    }

    /** @return array<int,Record> */
    public function participantsOf(Record $t): array
    {
        return Record::query()->where('register', 'training_records')->where('data->training', (string) $t->id)->get()->sortBy(fn ($r) => (string) ($r->data['name'] ?? ''))->values()->all();
    }

    public function checkTrainingRecord(array $clean, ?Record $existing): void
    {
        $staff = $this->activeStaff($clean['staff'] ?? '');
        $t = $this->find('trainings', $clean['training'] ?? '');
        if (!$t) {
            $this->bad('training', 'Choose the training.');
        }
        $result = (string) ($clean['result'] ?? '');
        if (!in_array($result, ['enrolled', 'completed', 'absent', 'failed'], true)) {
            $this->bad('result', 'Choose the result.');
        }
        $status = (string) ($t->data['status'] ?? '');
        if ($existing) {
            if ((string) $existing->data['staff'] !== (string) $staff->id || (string) $existing->data['training'] !== (string) $t->id) {
                $this->bad('training', 'The person and the training of an enrolment cannot be changed.');
            }
        } else {
            if ($status !== 'planned') {
                $this->bad('training', 'Staff can be enrolled only in a planned training.');
            }
            if ($result !== 'enrolled') {
                $this->bad('result', 'A new enrolment starts as "enrolled". Change the result after the training is done.');
            }
        }
        if ($status === 'cancelled') {
            $this->bad('training', 'This training was cancelled.');
        }
        if ($existing && $status === 'planned' && $result !== 'enrolled') {
            $this->bad('result', 'The result can be given after the training is done.');
        }
        if ($existing && $status === 'done' && $result === 'enrolled') {
            $this->bad('result', 'The training is done: choose completed, absent or failed.');
        }
        $score = trim((string) ($clean['score'] ?? ''));
        if ($score !== '' && (!ctype_digit($score) || (int) $score > 100)) {
            $this->bad('score', 'The score is a whole number from 0 to 100.');
        }
        $q = Record::query()->where('register', 'training_records')->where('data->training', (string) $t->id)->where('data->staff', (string) $staff->id);
        if ($existing) {
            $q->where('id', '!=', $existing->id);
        }
        if ($q->exists()) {
            $this->bad('staff', 'This person is already enrolled in this training.');
        }
    }

    public function prepareTrainingRecord(array $data, ?Record $rec, User $by): array
    {
        $staff = $this->find('staff_members', $data['staff'] ?? '');
        $t = $this->find('trainings', $data['training'] ?? '');
        $data['name'] = (string) ($staff->data['name'] ?? '');
        $data['training_title'] = (string) ($t->data['title'] ?? '');
        return $data;
    }

    /* ============================== appraisal ============================== */

    private const SCORES = ['quality', 'punctuality', 'teamwork', 'service'];

    public function checkAppraisal(array $clean, ?Record $existing): void
    {
        $staff = $this->activeStaff($clean['staff'] ?? '');
        foreach (self::SCORES as $f) {
            $v = (string) ($clean[$f] ?? '');
            if (!ctype_digit($v) || (int) $v < 1 || (int) $v > 5) {
                $this->bad($f, 'Each score is a whole number from 1 to 5.');
            }
        }
        $period = trim((string) ($clean['period'] ?? ''));
        if (!preg_match('/^[0-9A-Za-z\- ]{2,20}$/', $period)) {
            $this->bad('period', 'Write the period like 2026-H1 (up to 20 letters or digits).');
        }
        if ((string) ($clean['date'] ?? '') > $this->today()) {
            $this->bad('date', 'The appraisal date cannot be in the future.');
        }
        if ($existing && ($existing->data['status'] ?? 'draft') !== 'draft') {
            $this->bad('period', 'Only a draft appraisal can be changed.');
        }
        $q = Record::query()->where('register', 'appraisals')->where('data->staff', (string) $staff->id)->where('data->period', $period);
        if ($existing) {
            $q->where('id', '!=', $existing->id);
        }
        if ($q->exists()) {
            $this->bad('period', 'This person already has an appraisal for ' . $period . '.');
        }
    }

    public function prepareAppraisal(array $data, ?Record $rec, User $by): array
    {
        $staff = $this->find('staff_members', $data['staff'] ?? '');
        $data['name'] = (string) ($staff->data['name'] ?? '');
        $sum = 0;
        foreach (self::SCORES as $f) {
            $sum += (int) ($data[$f] ?? 0);
        }
        $data['overall'] = number_format($sum / 4, 1, '.', '');
        $data['rating'] = $sum >= 18 ? 'excellent' : ($sum >= 14 ? 'good' : ($sum >= 10 ? 'satisfactory' : 'poor'));
        $data = $this->keep($data, $rec, ['status' => 'draft']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('appraisals', 'AR');
        }
        return $data;
    }

    public function appraisalMove(Record $a, string $to, User $by): void
    {
        $from = (string) ($a->data['status'] ?? '');
        $ok = ['draft' => ['submitted'], 'submitted' => ['final', 'draft']];
        if (!in_array($to, $ok[$from] ?? [], true)) {
            $this->fail('An appraisal that is ' . $from . ' cannot become ' . $to . '.');
        }
        $this->touch($a, ['status' => $to], 'appraisal_' . $to);
    }

    /* ============================== disciplinary ============================== */

    public function checkDiscipline(array $clean, ?Record $existing): void
    {
        $staff = $this->activeStaff($clean['staff'] ?? '');
        $kind = (string) ($clean['kind'] ?? '');
        if (!in_array($kind, ['verbal', 'written', 'final', 'suspension', 'termination_notice'], true)) {
            $this->bad('kind', 'Choose the kind of action.');
        }
        if ((string) ($clean['date'] ?? '') > $this->today()) {
            $this->bad('date', 'The date cannot be in the future.');
        }
        if (trim((string) ($clean['reason'] ?? '')) === '') {
            $this->bad('reason', 'Write the reason.');
        }
        $days = trim((string) ($clean['days'] ?? ''));
        if ($kind === 'suspension') {
            if (!ctype_digit($days) || (int) $days < 1 || (int) $days > 30) {
                $this->bad('days', 'A suspension needs the number of days, from 1 to 30.');
            }
        } elseif ($days !== '') {
            $this->bad('days', 'Days are only for a suspension.');
        }
        if ($existing && ($existing->data['status'] ?? 'open') !== 'open') {
            $this->bad('reason', 'Only an open case can be changed.');
        }
        if ($kind === 'final') {
            $earlier = false;
            foreach (Record::query()->where('register', 'disciplinary')->where('data->staff', (string) $staff->id)->get() as $o) {
                if ((!$existing || $o->id !== $existing->id) && ($o->data['kind'] ?? '') === 'written' && ($o->data['status'] ?? '') !== 'withdrawn') {
                    $earlier = true;
                }
            }
            if (!$earlier) {
                $this->bad('kind', 'A final warning needs an earlier written warning for this person.');
            }
        }
    }

    public function prepareDiscipline(array $data, ?Record $rec, User $by): array
    {
        $staff = $this->find('staff_members', $data['staff'] ?? '');
        $data['name'] = (string) ($staff->data['name'] ?? '');
        $data = $this->keep($data, $rec, ['status' => 'open', 'outcome' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('disciplinary', 'DC');
        }
        return $data;
    }

    public function disciplineClose(Record $d, string $to, ?string $note, User $by): void
    {
        if (($d->data['status'] ?? '') !== 'open') {
            $this->fail('This case is already ' . ($d->data['status'] ?? '') . '.');
        }
        if (!in_array($to, ['closed', 'withdrawn'], true)) {
            $this->fail('Unknown action.');
        }
        $note = trim((string) $note);
        if ($note === '') {
            $this->fail($to === 'closed' ? 'Write the outcome of the case.' : 'Write why the case is withdrawn.');
        }
        $this->touch($d, ['status' => $to, 'outcome' => mb_substr($note, 0, 500)], 'discipline_' . $to);
    }

    /** Earlier cases of the same person (for the case page). @return array<int,Record> */
    public function casesOf(Record $d): array
    {
        return Record::query()->where('register', 'disciplinary')->where('data->staff', (string) ($d->data['staff'] ?? ''))->where('id', '!=', $d->id)->orderBy('created_at')->get()->all();
    }

    /* ============================== exit ============================== */

    public function checkExit(array $clean, ?Record $existing): void
    {
        if ($existing && !in_array($existing->data['status'] ?? 'pending', ['pending', 'approved'], true)) {
            $this->bad('kind', 'A finished exit cannot be changed.');
        }
        $staff = $this->activeStaff($clean['staff'] ?? '');
        if (!in_array($clean['kind'] ?? '', ['resignation', 'termination', 'end_of_contract', 'retirement', 'other'], true)) {
            $this->bad('kind', 'Choose the kind of exit.');
        }
        $n = (string) ($clean['notice_date'] ?? '');
        $l = (string) ($clean['last_day'] ?? '');
        if ($n > $this->today()) {
            $this->bad('notice_date', 'The notice date cannot be in the future.');
        }
        if ($l < $n) {
            $this->bad('last_day', 'The last working day cannot be before the notice date.');
        }
        if ($existing && (string) $existing->data['staff'] !== (string) $staff->id) {
            $this->bad('staff', 'The person of an exit cannot be changed.');
        }
        $q = Record::query()->where('register', 'exits')->where('data->staff', (string) $staff->id)->whereIn('data->status', ['pending', 'approved']);
        if ($existing) {
            $q->where('id', '!=', $existing->id);
        }
        if ($q->exists()) {
            $this->bad('staff', 'This person already has an exit in progress.');
        }
    }

    public function prepareExit(array $data, ?Record $rec, User $by): array
    {
        $staff = $this->find('staff_members', $data['staff'] ?? '');
        $data['name'] = (string) ($staff->data['name'] ?? '');
        $data = $this->keep($data, $rec, ['status' => 'pending', 'final_pay' => 0]);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('exits', 'EXT');
        }
        return $data;
    }

    public function exitApprove(Record $e, User $by): void
    {
        if (($e->data['status'] ?? '') !== 'pending') {
            $this->fail('Only a pending exit can be approved (this one is ' . ($e->data['status'] ?? '') . ').');
        }
        $this->touch($e, ['status' => 'approved'], 'exit_approved');
    }

    public function exitCancel(Record $e, User $by): void
    {
        if (!in_array($e->data['status'] ?? '', ['pending', 'approved'], true)) {
            $this->fail('This exit is already ' . ($e->data['status'] ?? '') . '.');
        }
        $this->touch($e, ['status' => 'cancelled'], 'exit_cancelled');
    }

    /** Pay for the days worked in the last month: salary x day of the month / days of the month. */
    public function finalPay(int $salary, string $lastDay): int
    {
        $dim = (int) (new \DateTimeImmutable($lastDay))->format('t');
        return intdiv($salary * (int) substr($lastDay, 8, 2), $dim);
    }

    /** Completes the exit: the person is marked as left, the active contract ends on the last day. */
    public function exitComplete(Record $e, User $by): void
    {
        if (($e->data['status'] ?? '') !== 'approved') {
            $this->fail('Only an approved exit can be completed (this one is ' . ($e->data['status'] ?? '') . ').');
        }
        if (empty($e->data['clr_assets']) || empty($e->data['clr_keys']) || empty($e->data['clr_accounts'])) {
            $this->fail('Tick all three clearance boxes first: assets returned, keys returned, dues cleared.');
        }
        $last = (string) $e->data['last_day'];
        if ($last > $this->today($by)) {
            $this->fail('The last working day is ' . $last . ': the exit can be completed on that day or after.');
        }
        $staff = $this->find('staff_members', $e->data['staff'] ?? '');
        if (!$staff || ($staff->data['status'] ?? '') === 'exited') {
            $this->fail('This person is not on the staff register or has already left.');
        }
        foreach ($this->hr()->contractsOf($staff) as $c) {
            if (($c->data['status'] ?? '') === 'active') {
                $this->hr()->contractEnd($c, max($last, (string) $c->data['start_date']), $by);
            }
        }
        $pay = $this->finalPay((int) ($staff->data['salary'] ?? 0), $last);
        $this->touch($staff, ['status' => 'exited', 'exit_date' => $last, 'exit' => (string) $e->id], 'staff_exited');
        $this->touch($e, ['status' => 'completed', 'final_pay' => $pay, 'completed_on' => $this->today($by)], 'exit_completed');
    }

    /* ============================== overview ============================== */

    /** @return array{pending_leave:int,absent_today:int,planned_training:int,open_cases:int,exits:int} */
    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        return [
            'pending_leave' => Record::query()->where('register', 'leaves')->where('data->status', 'pending')->count(),
            'absent_today' => Record::query()->where('register', 'attendance')->where('data->date', $today)->where('data->status', 'absent')->count(),
            'planned_training' => Record::query()->where('register', 'trainings')->where('data->status', 'planned')->count(),
            'open_cases' => Record::query()->where('register', 'disciplinary')->where('data->status', 'open')->count(),
            'exits' => Record::query()->where('register', 'exits')->whereIn('data->status', ['pending', 'approved'])->count(),
        ];
    }
}
