<?php
// Dahiinn P7.S4 ID-0004 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Support\Money;

/**
 * Reports & Analytics (sub-phase 7.4). Every report reads the data already in the system and writes nothing.
 * A report is an array: title, note, params (which date boxes it uses), summary (label, value, type) and tables (title, cols (name, type), rows, optional total row).
 * Types: text, int, money (minor units), pct (whole percent). The same array is shown on a page and written as CSV.
 *
 * Rules used everywhere:
 *  - Room nights sold are counted for reservations that are confirmed, checked in or checked out (cancelled, no-show and tentative are not sold).
 *  - Revenue of a reservation is its total divided over its nights; a left-over cent goes to the first nights, so the nights add up exactly.
 *  - The number of rooms is today's number of sellable rooms (history of room counts is not kept).
 */
class ReportsService
{
    public const MAX_DAYS = 366;
    public const SOLD = ['confirmed', 'checked_in', 'checked_out'];
    public const BOOKED = ['tentative', 'confirmed', 'checked_in'];
    public const REPORTS = [
        'occupancy' => ['Occupancy, ADR and RevPAR', 'occupancy_adr_revpar', ['from', 'to']],
        'departments' => ['Revenue by department', 'revenue_by_department', ['from', 'to']],
        'flash' => ['Daily and monthly flash', 'daily_monthly_flash', ['day']],
        'pace' => ['Pickup and pace', 'pickup_pace', ['asof']],
        'costs' => ['Cost report', 'cost_reports', ['from', 'to']],
        'ageing' => ['Receivables and payables ageing', 'receivables_payables_ageing', ['asof']],
    ];
    public const DEPARTMENTS = ['room' => 'Rooms', 'food' => 'Food and beverage', 'minibar' => 'Minibar', 'laundry' => 'Laundry', 'phone' => 'Phone', 'transport' => 'Transport', 'tax' => 'Taxes', 'adjustment' => 'Adjustments', 'other' => 'Other'];

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function pid(): string
    {
        return app(ReservationService::class)->propertyFor();
    }

    private function isDate(string $d): bool
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }

    private function range(string $from, string $to): void
    {
        if (!$this->isDate($from) || !$this->isDate($to)) {
            $this->fail('Write the dates as year-month-day.');
        }
        if ($to < $from) {
            $this->fail('The last date must not be before the first date.');
        }
        if ((int) ((strtotime($to) - strtotime($from)) / 86400) + 1 > self::MAX_DAYS) {
            $this->fail('A report can cover up to ' . self::MAX_DAYS . ' days.');
        }
    }

    private function day(string $d): void
    {
        if (!$this->isDate($d)) {
            $this->fail('Write the date as year-month-day.');
        }
    }

    private function add(string $d, int $n): string
    {
        return (new \DateTimeImmutable($d))->modify(($n >= 0 ? '+' : '') . $n . ' days')->format('Y-m-d');
    }

    private function nights(string $in, string $out): int
    {
        return max(1, (int) round((strtotime($out) - strtotime($in)) / 86400));
    }

    private function pct(int $a, int $b): int
    {
        return $b > 0 ? (int) round($a * 100 / $b) : 0;
    }

    private function rooms(): int
    {
        $n = 0;
        foreach (app(InventoryService::class)->forProperty($this->pid())->counts() as $c) {
            $n += (int) $c['total'];
        }
        return $n;
    }

    /** date => [sold rooms, revenue minor] for the days between $from and $to, from reservations with one of $statuses. */
    private function nightsMap(string $from, string $to, array $statuses): array
    {
        $map = [];
        for ($d = $from; $d <= $to; $d = $this->add($d, 1)) {
            $map[$d] = [0, 0];
        }
        $rows = Record::query()->where('register', 'reservations')->where('property_id', $this->pid())->whereIn('data->status', $statuses)
            ->where('data->check_in', '<=', $to)->where('data->check_out', '>', $from)->get(['data']);
        foreach ($rows as $r) {
            $in = (string) $r->data['check_in'];
            $out = (string) $r->data['check_out'];
            $n = $this->nights($in, $out);
            $total = (int) ($r->data['total'] ?? 0);
            $base = intdiv($total, $n);
            $rest = $total - $base * $n;
            for ($i = 0; $i < $n; $i++) {
                $d = $this->add($in, $i);
                if (isset($map[$d])) {
                    $map[$d][0]++;
                    $map[$d][1] += $base + ($i < $rest ? 1 : 0);
                }
            }
        }
        return $map;
    }

    /* ============================== occupancy, ADR, RevPAR ============================== */

    public function occupancy(string $from, string $to): array
    {
        $this->range($from, $to);
        $rooms = $this->rooms();
        $map = $this->nightsMap($from, $to, self::SOLD);
        $daily = [];
        $months = [];
        $sold = 0;
        $rev = 0;
        $avail = 0;
        foreach ($map as $d => [$s, $r]) {
            $daily[] = [$d, $rooms, $s, $this->pct($s, $rooms), $s ? intdiv($r + intdiv($s, 2), $s) : 0, $rooms ? intdiv($r + intdiv($rooms, 2), $rooms) : 0, $r];
            $m = substr($d, 0, 7);
            $months[$m] ??= [0, 0, 0];
            $months[$m][0] += $s;
            $months[$m][1] += $rooms;
            $months[$m][2] += $r;
            $sold += $s;
            $avail += $rooms;
            $rev += $r;
        }
        $mrows = [];
        foreach ($months as $m => [$s, $a, $r]) {
            $mrows[] = [$m, $a, $s, $this->pct($s, $a), $s ? intdiv($r + intdiv($s, 2), $s) : 0, $a ? intdiv($r + intdiv($a, 2), $a) : 0, $r];
        }
        $cols = [['Rooms', 'int'], ['Sold', 'int'], ['Occupancy', 'pct'], ['ADR', 'money'], ['RevPAR', 'money'], ['Room revenue', 'money']];
        return [
            'title' => 'Occupancy, ADR and RevPAR', 'params' => ['from', 'to'],
            'note' => 'Sold = confirmed, checked-in and checked-out reservations. ADR = room revenue / rooms sold. RevPAR = room revenue / rooms available. Rooms are today\'s sellable rooms.',
            'summary' => [['Room nights sold', $sold, 'int'], ['Room nights available', $avail, 'int'], ['Occupancy', $this->pct($sold, $avail), 'pct'],
                ['ADR', $sold ? intdiv($rev + intdiv($sold, 2), $sold) : 0, 'money'], ['RevPAR', $avail ? intdiv($rev + intdiv($avail, 2), $avail) : 0, 'money'], ['Room revenue', $rev, 'money']],
            'tables' => [
                ['title' => 'By month', 'cols' => array_merge([['Month', 'text']], [['Room nights available', 'int']], array_slice($cols, 1)), 'rows' => $mrows],
                ['title' => 'By day', 'cols' => array_merge([['Date', 'text']], $cols), 'rows' => $daily],
            ],
        ];
    }

    /* ============================== revenue by department ============================== */

    public function departments(string $from, string $to): array
    {
        $this->range($from, $to);
        $pid = $this->pid();
        $by = [];
        $cnt = [];
        foreach (Record::query()->where('register', 'folio_charges')->where('property_id', $pid)->whereBetween('data->date', [$from, $to])->get(['data']) as $c) {
            if (!empty($c->data['voided'])) {
                continue;
            }
            $k = (string) ($c->data['category'] ?? 'other');
            $by[$k] = ($by[$k] ?? 0) + (int) $c->data['amount'];
            $cnt[$k] = ($cnt[$k] ?? 0) + 1;
        }
        $spa = 0;
        $spaN = 0;
        foreach (Record::query()->where('register', 'spa_bookings')->where('property_id', $pid)->where('data->status', 'done')->whereBetween('data->day', [$from, $to])->get(['data']) as $b) {
            $spa += (int) ($b->data['price'] ?? 0);
            $spaN++;
        }
        $total = array_sum($by) + $spa;
        $rows = [];
        foreach (self::DEPARTMENTS as $k => $label) {
            if (isset($by[$k])) {
                $rows[] = [$label, $cnt[$k], $by[$k], $this->pct($by[$k], $total)];
            }
        }
        if ($spaN > 0) {
            $rows[] = ['Spa treatments done (not posted to folios)', $spaN, $spa, $this->pct($spa, $total)];
        }
        $pay = [];
        foreach (Record::query()->where('register', 'payments')->where('property_id', $pid)->whereBetween('data->date', [$from, $to])->get(['data']) as $p) {
            $k = (string) ($p->data['method'] ?? 'other');
            $pay[$k] = ($pay[$k] ?? 0) + (($p->data['kind'] ?? 'payment') === 'refund' ? -1 : 1) * (int) $p->data['amount'];
        }
        ksort($pay);
        $prow = [];
        foreach ($pay as $k => $v) {
            $prow[] = [ucfirst($k), $v];
        }
        return [
            'title' => 'Revenue by department', 'params' => ['from', 'to'],
            'note' => 'Charges posted to guest folios in the period, by category, not counting voided charges, plus spa treatments marked done. Payments are shown by method, refunds taken off.',
            'summary' => [['Total revenue', $total, 'money'], ['Taxes inside the total', $by['tax'] ?? 0, 'money'], ['Payments received', array_sum($pay), 'money']],
            'tables' => [
                ['title' => 'Revenue', 'cols' => [['Department', 'text'], ['Charges', 'int'], ['Amount', 'money'], ['Share', 'pct']], 'rows' => $rows],
                ['title' => 'Payments received', 'cols' => [['Method', 'text'], ['Amount', 'money']], 'rows' => $prow],
            ],
        ];
    }

    /* ============================== daily and monthly flash ============================== */

    public function flash(string $day): array
    {
        $this->day($day);
        $first = substr($day, 0, 8) . '01';
        $pid = $this->pid();
        $rooms = $this->rooms();
        $map = $this->nightsMap($first, $day, self::SOLD);
        $tS = $map[$day][0];
        $tR = $map[$day][1];
        $mS = array_sum(array_column($map, 0));
        $mR = array_sum(array_column($map, 1));
        $mDays = count($map);
        $res = fn () => Record::query()->where('register', 'reservations')->where('property_id', $pid);
        $arr = $res()->whereIn('data->status', self::SOLD)->where('data->check_in', $day)->count();
        $dep = $res()->where('data->status', 'checked_out')->where('data->check_out', $day)->count();
        $house = $res()->whereIn('data->status', ['checked_in', 'checked_out'])->where('data->check_in', '<=', $day)->where('data->check_out', '>', $day)->count();
        $ns = $res()->where('data->status', 'no_show')->where('data->check_in', $day)->count();
        $can = $res()->where('data->status', 'cancelled')->where('data->cancelled_on', $day)->count();
        $mArr = $res()->whereIn('data->status', self::SOLD)->whereBetween('data->check_in', [$first, $day])->count();
        $mDep = $res()->where('data->status', 'checked_out')->whereBetween('data->check_out', [$first, $day])->count();
        $mNs = $res()->where('data->status', 'no_show')->whereBetween('data->check_in', [$first, $day])->count();
        $mCan = $res()->where('data->status', 'cancelled')->whereBetween('data->cancelled_on', [$first, $day])->count();
        $chg = fn (string $a, string $b) => (int) Record::query()->where('register', 'folio_charges')->where('property_id', $pid)->whereBetween('data->date', [$a, $b])->get(['data'])->filter(fn ($c) => empty($c->data['voided']))->sum(fn ($c) => (int) $c->data['amount']);
        $pay = fn (string $a, string $b) => (int) Record::query()->where('register', 'payments')->where('property_id', $pid)->whereBetween('data->date', [$a, $b])->get(['data'])->sum(fn ($p) => (($p->data['kind'] ?? 'payment') === 'refund' ? -1 : 1) * (int) $p->data['amount']);
        $adr = fn (int $r, int $s) => $s ? intdiv($r + intdiv($s, 2), $s) : 0;
        $rows = [
            ['Rooms sold', $tS, $mS, 'int'],
            ['Occupancy', $this->pct($tS, $rooms), $this->pct($mS, $rooms * $mDays), 'pct'],
            ['ADR', $adr($tR, $tS), $adr($mR, $mS), 'money'],
            ['RevPAR', $rooms ? $adr($tR, $rooms) : 0, $rooms ? $adr($mR, $rooms * $mDays) : 0, 'money'],
            ['Room revenue', $tR, $mR, 'money'],
            ['All charges posted to folios', $chg($day, $day), $chg($first, $day), 'money'],
            ['Payments received', $pay($day, $day), $pay($first, $day), 'money'],
            ['Arrivals', $arr, $mArr, 'int'],
            ['Departures', $dep, $mDep, 'int'],
            ['No-shows', $ns, $mNs, 'int'],
            ['Cancellations', $can, $mCan, 'int'],
            ['Guests in house tonight (reservations)', $house, null, 'int'],
        ];
        return [
            'title' => 'Flash report for ' . $day, 'params' => ['day'],
            'note' => 'Today = the day chosen. Month to date = from the 1st of that month to the day chosen. Rooms are today\'s sellable rooms.',
            'summary' => [['Occupancy', $this->pct($tS, $rooms), 'pct'], ['Room revenue', $tR, 'money'], ['Arrivals', $arr, 'int'], ['Departures', $dep, 'int']],
            'tables' => [['title' => 'Day and month to date', 'cols' => [['Measure', 'text'], ['Day', 'mixed'], ['Month to date', 'mixed']], 'rows' => $rows, 'typed' => true]],
        ];
    }

    /* ============================== pickup and pace ============================== */

    public function pace(string $asof): array
    {
        $this->day($asof);
        $rooms = $this->rooms();
        $pid = $this->pid();
        $end = (new \DateTimeImmutable($asof))->modify('first day of +12 months')->format('Y-m-d');
        $map = $this->nightsMap($asof, $this->add($end, -1), self::BOOKED);
        $months = [];
        foreach ($map as $d => [$s, $r]) {
            $m = substr($d, 0, 7);
            $months[$m] ??= [0, 0, 0];
            $months[$m][0] += $s;
            $months[$m][1] += $rooms;
            $months[$m][2] += $r;
        }
        $mrows = [];
        foreach ($months as $m => [$s, $a, $r]) {
            $mrows[] = [$m, $s, $a, $this->pct($s, $a), $s ? intdiv($r + intdiv($s, 2), $s) : 0, $r];
        }
        $from = $this->add($asof, -29);
        $pick = [];
        for ($d = $from; $d <= $asof; $d = $this->add($d, 1)) {
            $pick[$d] = [0, 0, 0, 0];
        }
        foreach (Record::query()->where('register', 'reservations')->where('property_id', $pid)->whereBetween('created_at', [$from . ' 00:00:00', $asof . ' 23:59:59'])->get(['data', 'created_at']) as $r) {
            $d = substr((string) $r->created_at, 0, 10);
            if (!isset($pick[$d])) {
                continue;
            }
            $pick[$d][0]++;
            $pick[$d][1] += $this->nights((string) $r->data['check_in'], (string) $r->data['check_out']);
            $pick[$d][2] += (int) ($r->data['total'] ?? 0);
            if (($r->data['status'] ?? '') === 'cancelled') {
                $pick[$d][3]++;
            }
        }
        $prow = [];
        foreach ($pick as $d => $v) {
            $prow[] = [$d, $v[0], $v[1], $v[2], $v[3]];
        }
        $b = array_sum(array_column($mrows, 1));
        return [
            'title' => 'Pickup and pace from ' . $asof, 'params' => ['asof'],
            'note' => 'Pace = room nights on the books (tentative, confirmed, checked in) for each coming month. Pickup = reservations created on each of the last 30 days. There is no history of last year, so there is no comparison with last year.',
            'summary' => [['Room nights on the books, next 12 months', $b, 'int'], ['New reservations, last 30 days', array_sum(array_column($prow, 1)), 'int'], ['Value of new reservations', array_sum(array_column($prow, 3)), 'money']],
            'tables' => [
                ['title' => 'Pace: coming months', 'cols' => [['Month', 'text'], ['Room nights on books', 'int'], ['Room nights available', 'int'], ['Occupancy', 'pct'], ['ADR', 'money'], ['Revenue on books', 'money']], 'rows' => $mrows],
                ['title' => 'Pickup: reservations created', 'cols' => [['Created on', 'text'], ['Reservations', 'int'], ['Room nights', 'int'], ['Value', 'money'], ['Since cancelled', 'int']], 'rows' => $prow],
            ],
        ];
    }

    /* ============================== costs ============================== */

    public function costs(string $from, string $to): array
    {
        $this->range($from, $to);
        $pid = $this->pid();
        $rec = app(RecordService::class);
        $sup = [];
        foreach (Record::query()->where('register', 'supplier_bills')->where('property_id', $pid)->whereBetween('data->bill_date', [$from, $to])->get(['data']) as $b) {
            $k = (string) ($b->data['supplier'] ?? '');
            $sup[$k] ??= [0, 0, 0];
            $sup[$k][0]++;
            $sup[$k][1] += (int) $b->data['amount'];
            $sup[$k][2] += (int) ($b->data['paid'] ?? 0);
        }
        $srows = [];
        foreach ($sup as $k => [$n, $a, $p]) {
            $srows[] = [$rec->titleOf('suppliers', $k) ?: '(no supplier)', $n, $a, $p, $a - $p];
        }
        usort($srows, fn ($x, $y) => $y[2] <=> $x[2]);
        $wo = [];
        foreach (Record::query()->where('register', 'work_orders')->where('property_id', $pid)->where('data->status', 'completed')->whereBetween('data->completed_on', [$from, $to])->get(['data']) as $w) {
            $k = (string) ($w->data['category'] ?? 'general');
            $wo[$k] ??= [0, 0];
            $wo[$k][0]++;
            $wo[$k][1] += (int) ($w->data['cost'] ?? 0);
        }
        ksort($wo);
        $wrows = [];
        foreach ($wo as $k => [$n, $c]) {
            $wrows[] = [ucfirst($k), $n, $c];
        }
        $billed = array_sum(array_column($srows, 2));
        $maint = array_sum(array_column($wrows, 2));
        return [
            'title' => 'Cost report', 'params' => ['from', 'to'],
            'note' => 'Supplier bills by bill date, and completed maintenance work orders by completion date. Payroll and other expenses are in Accounting (Profit and Loss).',
            'summary' => [['Supplier bills', $billed, 'money'], ['Still to pay on these bills', array_sum(array_column($srows, 4)), 'money'], ['Maintenance work done', $maint, 'money'], ['Total of the two', $billed + $maint, 'money']],
            'tables' => [
                ['title' => 'Supplier bills by supplier', 'cols' => [['Supplier', 'text'], ['Bills', 'int'], ['Billed', 'money'], ['Paid', 'money'], ['Outstanding', 'money']], 'rows' => $srows],
                ['title' => 'Maintenance cost by trade', 'cols' => [['Trade', 'text'], ['Work orders', 'int'], ['Cost', 'money']], 'rows' => $wrows],
            ],
        ];
    }

    /* ============================== receivables and payables ageing ============================== */

    public const BUCKETS = ['Not yet due or 0-30 days', '31-60 days', '61-90 days', 'Over 90 days'];

    private function bucket(int $days): int
    {
        return $days <= 30 ? 0 : ($days <= 60 ? 1 : ($days <= 90 ? 2 : 3));
    }

    public function ageing(string $asof): array
    {
        $this->day($asof);
        $pid = $this->pid();
        $rec = app(RecordService::class);
        $charges = [];
        $oldest = [];
        foreach (Record::query()->where('register', 'folio_charges')->where('property_id', $pid)->get(['data']) as $c) {
            if (!empty($c->data['voided'])) {
                continue;
            }
            $f = (string) $c->data['folio'];
            $charges[$f] = ($charges[$f] ?? 0) + (int) $c->data['amount'];
            $d = (string) ($c->data['date'] ?? '');
            if ($d !== '' && (!isset($oldest[$f]) || $d < $oldest[$f])) {
                $oldest[$f] = $d;
            }
        }
        $paid = [];
        foreach (Record::query()->where('register', 'payments')->where('property_id', $pid)->get(['data']) as $p) {
            $f = (string) $p->data['folio'];
            $paid[$f] = ($paid[$f] ?? 0) + (($p->data['kind'] ?? 'payment') === 'refund' ? -1 : 1) * (int) $p->data['amount'];
        }
        $rb = array_fill(0, 4, [0, 0]);
        $rrows = [];
        foreach (Record::query()->where('register', 'folios')->where('property_id', $pid)->get(['id', 'data']) as $f) {
            $id = (string) $f->id;
            $due = ($charges[$id] ?? 0) - ($paid[$id] ?? 0);
            if ($due <= 0) {
                continue;
            }
            $since = $oldest[$id] ?? $asof;
            $age = max(0, (int) round((strtotime($asof) - strtotime($since)) / 86400));
            $b = $this->bucket($age);
            $rb[$b][0]++;
            $rb[$b][1] += $due;
            $rrows[] = [(string) ($f->data['number'] ?? ''), (string) ($f->data['guest_name'] ?? ''), (string) ($f->data['status'] ?? ''), $since, $age, $due];
        }
        usort($rrows, fn ($x, $y) => $y[4] <=> $x[4]);
        $pb = array_fill(0, 4, [0, 0]);
        $prows = [];
        foreach (Record::query()->where('register', 'supplier_bills')->where('property_id', $pid)->get(['data']) as $b) {
            $due = (int) $b->data['amount'] - (int) ($b->data['paid'] ?? 0);
            if ($due <= 0) {
                continue;
            }
            $dueOn = (string) (($b->data['due_date'] ?? '') !== '' ? $b->data['due_date'] : $b->data['bill_date']);
            $late = max(0, (int) round((strtotime($asof) - strtotime($dueOn)) / 86400));
            $k = $this->bucket($late);
            $pb[$k][0]++;
            $pb[$k][1] += $due;
            $prows[] = [$rec->titleOf('suppliers', $b->data['supplier'] ?? '') ?: '(no supplier)', (string) $b->data['bill_number'], $dueOn, $late, $due];
        }
        usort($prows, fn ($x, $y) => $y[3] <=> $x[3]);
        $mk = fn (array $b) => array_map(fn ($i) => [self::BUCKETS[$i], $b[$i][0], $b[$i][1]], array_keys($b));
        return [
            'title' => 'Receivables and payables ageing as of ' . $asof, 'params' => ['asof'],
            'note' => 'Receivables = guest folios with money still owed now (charges not voided, less payments). Their age counts from the oldest charge. Payables = supplier bills not fully paid; their age counts days past the due date (bill date when there is no due date). Folio balances are as they are today, not as on the date chosen.',
            'summary' => [['Owed by guests', array_sum(array_column($rb, 1)), 'money'], ['Owed to suppliers', array_sum(array_column($pb, 1)), 'money'], ['Open folios', array_sum(array_column($rb, 0)), 'int'], ['Open supplier bills', array_sum(array_column($pb, 0)), 'int']],
            'tables' => [
                ['title' => 'Receivables by age', 'cols' => [['Age', 'text'], ['Folios', 'int'], ['Amount', 'money']], 'rows' => $mk($rb)],
                ['title' => 'Folios with a balance', 'cols' => [['Folio', 'text'], ['Guest', 'text'], ['Status', 'text'], ['Oldest charge', 'text'], ['Days', 'int'], ['Balance', 'money']], 'rows' => array_slice($rrows, 0, 200)],
                ['title' => 'Payables by age', 'cols' => [['Age', 'text'], ['Bills', 'int'], ['Amount', 'money']], 'rows' => $mk($pb)],
                ['title' => 'Supplier bills not fully paid', 'cols' => [['Supplier', 'text'], ['Bill', 'text'], ['Due on', 'text'], ['Days late', 'int'], ['Outstanding', 'money']], 'rows' => array_slice($prows, 0, 200)],
            ],
        ];
    }

    /* ============================== dispatcher, CSV, facts ============================== */

    public function run(string $report, array $p): array
    {
        $today = now()->utc()->format('Y-m-d');
        return match ($report) {
            'occupancy' => $this->occupancy($p['from'] ?? $this->add($today, -29), $p['to'] ?? $today),
            'departments' => $this->departments($p['from'] ?? $this->add($today, -29), $p['to'] ?? $today),
            'flash' => $this->flash($p['day'] ?? $today),
            'pace' => $this->pace($p['asof'] ?? $today),
            'costs' => $this->costs($p['from'] ?? $this->add($today, -29), $p['to'] ?? $today),
            'ageing' => $this->ageing($p['asof'] ?? $today),
            default => $this->fail('Choose one of the reports.'),
        };
    }

    /** One cell as text: money as a plain decimal, percent with the sign. */
    public static function plain($v, string $type, string $cur): string
    {
        if ($v === null) {
            return '';
        }
        return match ($type) {
            'money' => (string) Money::fromMinor((int) $v, $cur),
            'pct' => (string) (int) $v . '%',
            'int' => (string) (int) $v,
            default => (string) $v,
        };
    }

    /** The whole report as rows of cells for a CSV file. */
    public function csvRows(array $rep): array
    {
        $cur = app(RecordService::class)->currency();
        $out = [[$rep['title']], []];
        foreach ($rep['summary'] as [$l, $v, $t]) {
            $out[] = [$l, self::plain($v, $t, $cur)];
        }
        foreach ($rep['tables'] as $t) {
            $out[] = [];
            $out[] = [$t['title']];
            $out[] = array_column($t['cols'], 0);
            foreach ($t['rows'] as $row) {
                $line = [];
                foreach ($t['cols'] as $i => [$n, $type]) {
                    $type = !empty($t['typed']) && $i > 0 ? $row[3] : $type;
                    $line[] = self::plain($row[$i], $type, $cur);
                }
                $out[] = $line;
            }
        }
        return $out;
    }

    public function facts(): array
    {
        try {
            $today = now()->utc()->format('Y-m-d');
            $o = $this->occupancy($today, $today);
            return ['occupancy' => (int) $o['summary'][2][1], 'revenue' => (int) $o['summary'][5][1], 'cur' => app(RecordService::class)->currency()];
        } catch (\Throwable $e) {
            return ['occupancy' => null, 'revenue' => null, 'cur' => app(RecordService::class)->currency()];
        }
    }
}
