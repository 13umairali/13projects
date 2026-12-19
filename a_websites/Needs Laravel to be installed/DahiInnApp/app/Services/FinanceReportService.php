<?php
// Dahiinn P4.S3 ID-0008 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Financial reports of Accounting & Finance (sub-phase 4.2). Everything is READ from the vouchers of 4.1; nothing is posted here.
 *
 *  - Profit & Loss: income (credit - debit) and expense (debit - credit) accounts for a period, with the period before it for comparison.
 *  - Income & Expenditure: the cash-basis view: what Receipts brought in and what Payments and Expenses paid out, by account.
 *  - Balance Sheet: assets, liabilities, equity and the profit to date (books are not closed into Retained Earnings by a year-end entry yet).
 *  - Tax: the movement of the tax accounts named in Tax Rates: output tax collected, input tax paid, net payable.
 *  - Budgets: one budget per account and year with 12 monthly amounts; budget against actual for the year or one month.
 *  - Consolidation (4.3): the profit and loss and the balance sheet of every property the user may see, side by side with the group total.
 *  - Cash Flow: per month (1-year) or per quarter (3-year). Periods up to today use what really moved in the cash and bank accounts; later periods
 *    use the budgets (income budget = cash in, expense budget = cash out). A period whose budgets are all zero or missing is shown as "no budget" with no flows.
 */
class FinanceReportService
{
    private function acc(): AccountingService
    {
        return app(AccountingService::class);
    }

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    /** @return array<string,Record> */
    private function accounts(): array
    {
        return Record::query()->where('register', 'accounts')->get()->keyBy(fn ($a) => (string) $a->id)->all();
    }

    /* ============================== tax rates and budgets (form checks) ============================== */

    public function checkTax(array $clean, ?Record $existing): void
    {
        $rate = trim((string) ($clean['rate'] ?? ''));
        if (!is_numeric($rate) || (float) $rate < 0 || (float) $rate > 100 || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $rate)) {
            $this->bad('rate', 'The rate is a percentage from 0 to 100 with at most two decimals, for example 16 or 17.5.');
        }
        if (!in_array($clean['kind'] ?? '', ['output', 'input'], true)) {
            $this->bad('kind', 'Choose whether this tax is collected (output) or paid (input).');
        }
        $a = Record::query()->where('register', 'accounts')->find($clean['account'] ?? '');
        if (!$a || ($a->data['active'] ?? true) === false) {
            $this->bad('account', 'Choose an active account for this tax.');
        }
        $want = ($clean['kind'] ?? '') === 'output' ? 'liability' : 'asset';
        if (($a->data['type'] ?? '') !== $want) {
            $this->bad('account', ($clean['kind'] ?? '') === 'output' ? 'Tax collected goes to a liability account (for example Tax Payable).' : 'Tax paid goes to an asset account.');
        }
    }

    public function prepareBudget(array $data, ?Record $rec, User $by): array
    {
        $a = Record::query()->where('register', 'accounts')->find($data['account'] ?? '');
        $data['label'] = trim((string) ($data['year'] ?? '')) . ' - ' . ($a ? $a->title : 'account');
        return $data;
    }

    public function checkBudget(array $clean, ?Record $existing): void
    {
        $year = (string) ($clean['year'] ?? '');
        if (!preg_match('/^\d{4}$/', $year) || (int) $year < 2000 || (int) $year > 2100) {
            $this->bad('year', 'The year is four digits, from 2000 to 2100.');
        }
        $a = Record::query()->where('register', 'accounts')->find($clean['account'] ?? '');
        if (!$a || ($a->data['active'] ?? true) === false || !in_array($a->data['type'] ?? '', ['income', 'expense'], true)) {
            $this->bad('account', 'A budget is for an active income or expense account.');
        }
        foreach (Record::query()->where('register', 'budgets')->where('data->account', (string) $a->id)->get() as $b) {
            if ((string) ($b->data['year'] ?? '') === $year && (!$existing || $b->id !== $existing->id)) {
                $this->bad('year', 'There is already a budget for ' . $a->title . ' in ' . $year . '. Open it and change it.');
            }
        }
    }

    /* ============================== profit and loss ============================== */

    private function previous(string $from, string $to): array
    {
        $days = (int) ((new \DateTimeImmutable($to))->diff(new \DateTimeImmutable($from))->days) + 1;
        $prevTo = (new \DateTimeImmutable($from))->modify('-1 day');
        return [$prevTo->modify('-' . ($days - 1) . ' day')->format('Y-m-d'), $prevTo->format('Y-m-d')];
    }

    /** @return array<string,array<string,int>> account id => ['amount' => ...] for income and expense accounts in a period */
    private function plAmounts(string $from, string $to): array
    {
        $out = [];
        foreach ($this->acc()->totals($from, $to) as $id => [$dr, $cr]) {
            $out[$id] = [$dr, $cr];
        }
        return $out;
    }

    public function profitLoss(string $from, string $to): array
    {
        [$pf, $pt] = $this->previous($from, $to);
        $cur = $this->plAmounts($from, $to);
        $prev = $this->plAmounts($pf, $pt);
        $rows = ['income' => [], 'expense' => []];
        foreach ($this->accounts() as $id => $a) {
            $type = (string) ($a->data['type'] ?? '');
            if (!isset($rows[$type])) {
                continue;
            }
            $f = fn (array $t) => $type === 'income' ? $t[1] - $t[0] : $t[0] - $t[1];
            $c = $f($cur[$id] ?? [0, 0]);
            $p = $f($prev[$id] ?? [0, 0]);
            if ($c !== 0 || $p !== 0) {
                $rows[$type][] = ['account' => $a, 'amount' => $c, 'previous' => $p];
            }
        }
        foreach ($rows as &$list) {
            usort($list, fn ($x, $y) => strcmp((string) $x['account']->data['code'], (string) $y['account']->data['code']));
        }
        unset($list);
        $sum = fn (array $l, string $k) => array_sum(array_column($l, $k));
        return [
            'from' => $from, 'to' => $to, 'prev_from' => $pf, 'prev_to' => $pt, 'income' => $rows['income'], 'expense' => $rows['expense'],
            'income_total' => $sum($rows['income'], 'amount'), 'expense_total' => $sum($rows['expense'], 'amount'),
            'net' => $sum($rows['income'], 'amount') - $sum($rows['expense'], 'amount'),
            'prev_income_total' => $sum($rows['income'], 'previous'), 'prev_expense_total' => $sum($rows['expense'], 'previous'),
            'prev_net' => $sum($rows['income'], 'previous') - $sum($rows['expense'], 'previous'),
        ];
    }

    /* ============================== income and expenditure (cash basis) ============================== */

    public function incomeExpenditure(string $from, string $to): array
    {
        $kinds = [];
        foreach (Record::query()->where('register', 'vouchers')->whereIn('data->kind', ['receipt', 'payment', 'expense'])->get(['id', 'data']) as $v) {
            $kinds[(string) $v->id] = (string) $v->data['kind'];
        }
        $accs = $this->accounts();
        $income = [];
        $spent = [];
        foreach (Record::query()->where('register', 'voucher_lines')->where('data->date', '>=', $from)->where('data->date', '<=', $to)->get(['data']) as $l) {
            $kind = $kinds[(string) $l->data['voucher']] ?? null;
            $a = $accs[(string) $l->data['account']] ?? null;
            if ($kind === null || !$a || !empty($a->data['bank'])) {
                continue;
            }
            $id = (string) $a->id;
            if ($kind === 'receipt') {
                $income[$id] = ($income[$id] ?? 0) + (int) $l->data['credit'] - (int) $l->data['debit'];
            } else {
                $spent[$id] = ($spent[$id] ?? 0) + (int) $l->data['debit'] - (int) $l->data['credit'];
            }
        }
        $rows = fn (array $m) => array_values(array_filter(array_map(fn ($id, $v) => $v !== 0 ? ['account' => $accs[$id], 'amount' => $v] : null, array_keys($m), $m)));
        $i = $rows($income);
        $e = $rows($spent);
        return ['from' => $from, 'to' => $to, 'income' => $i, 'expenditure' => $e, 'income_total' => array_sum(array_column($i, 'amount')), 'expenditure_total' => array_sum(array_column($e, 'amount')),
            'surplus' => array_sum(array_column($i, 'amount')) - array_sum(array_column($e, 'amount'))];
    }

    /* ============================== balance sheet ============================== */

    public function balanceSheet(string $asOf): array
    {
        $tot = $this->acc()->totals(null, $asOf);
        $groups = ['asset' => [], 'liability' => [], 'equity' => []];
        $profit = 0;
        foreach ($this->accounts() as $id => $a) {
            [$dr, $cr] = $tot[$id] ?? [0, 0];
            $type = (string) ($a->data['type'] ?? '');
            if ($type === 'income') {
                $profit += $cr - $dr;
            } elseif ($type === 'expense') {
                $profit -= $dr - $cr;
            } elseif (isset($groups[$type]) && ($dr !== 0 || $cr !== 0)) {
                $groups[$type][] = ['account' => $a, 'amount' => $type === 'asset' ? $dr - $cr : $cr - $dr];
            }
        }
        foreach ($groups as &$list) {
            usort($list, fn ($x, $y) => strcmp((string) $x['account']->data['code'], (string) $y['account']->data['code']));
        }
        unset($list);
        $assets = array_sum(array_column($groups['asset'], 'amount'));
        $liab = array_sum(array_column($groups['liability'], 'amount'));
        $eq = array_sum(array_column($groups['equity'], 'amount'));
        return ['as_of' => $asOf, 'assets' => $groups['asset'], 'liabilities' => $groups['liability'], 'equity' => $groups['equity'], 'profit' => $profit,
            'assets_total' => $assets, 'liabilities_total' => $liab, 'equity_total' => $eq + $profit, 'balanced' => $assets === $liab + $eq + $profit];
    }

    /* ============================== tax ============================== */

    public function taxReport(string $from, string $to): array
    {
        $tot = $this->acc()->totals($from, $to);
        $by = [];
        foreach (Record::query()->where('register', 'tax_rates')->get() as $r) {
            if (($r->data['active'] ?? true) === false) {
                continue;
            }
            $id = (string) ($r->data['account'] ?? '');
            $by[$id]['kind'] = (string) $r->data['kind'];
            $by[$id]['rates'][] = $r->title . ' ' . $r->data['rate'] . '%';
        }
        $accs = $this->accounts();
        $rows = [];
        $out = 0;
        $in = 0;
        foreach ($by as $id => $info) {
            if (!isset($accs[$id])) {
                continue;
            }
            [$dr, $cr] = $tot[$id] ?? [0, 0];
            $amount = $info['kind'] === 'output' ? $cr - $dr : $dr - $cr;
            $info['kind'] === 'output' ? $out += $amount : $in += $amount;
            $rows[] = ['account' => $accs[$id], 'kind' => $info['kind'], 'rates' => implode(', ', $info['rates']), 'amount' => $amount];
        }
        usort($rows, fn ($x, $y) => strcmp((string) $x['account']->data['code'], (string) $y['account']->data['code']));
        return ['from' => $from, 'to' => $to, 'rows' => $rows, 'output' => $out, 'input' => $in, 'payable' => $out - $in];
    }

    /* ============================== budgets ============================== */

    public function budgetMonths(Record $b): array
    {
        $m = [];
        for ($i = 1; $i <= 12; $i++) {
            $m[$i] = (int) ($b->data['m' . str_pad((string) $i, 2, '0', STR_PAD_LEFT)] ?? 0);
        }
        return $m;
    }

    public function budgetVsActual(int $year, ?int $month = null): array
    {
        if ($month !== null && ($month < 1 || $month > 12)) {
            $month = null;
        }
        $from = $month ? sprintf('%04d-%02d-01', $year, $month) : sprintf('%04d-01-01', $year);
        $to = $month ? (new \DateTimeImmutable($from))->modify('last day of this month')->format('Y-m-d') : sprintf('%04d-12-31', $year);
        $tot = $this->acc()->totals($from, $to);
        $rows = [];
        $bi = 0;
        $be = 0;
        $ai = 0;
        $ae = 0;
        foreach (Record::query()->where('register', 'budgets')->where('data->year', (string) $year)->get() as $b) {
            $a = Record::query()->where('register', 'accounts')->find($b->data['account'] ?? '');
            if (!$a) {
                continue;
            }
            $months = $this->budgetMonths($b);
            $budget = $month ? $months[$month] : array_sum($months);
            [$dr, $cr] = $tot[(string) $a->id] ?? [0, 0];
            $income = ($a->data['type'] ?? '') === 'income';
            $actual = $income ? $cr - $dr : $dr - $cr;
            $income ? ($bi += $budget) + ($ai += $actual) : ($be += $budget) + ($ae += $actual);
            $rows[] = ['account' => $a, 'income' => $income, 'budget' => $budget, 'actual' => $actual, 'variance' => $actual - $budget, 'used' => $budget > 0 ? round($actual * 100 / $budget, 1) : null];
        }
        usort($rows, fn ($x, $y) => strcmp((string) $x['account']->data['code'], (string) $y['account']->data['code']));
        return ['year' => $year, 'month' => $month, 'from' => $from, 'to' => $to, 'rows' => $rows,
            'budget_income' => $bi, 'actual_income' => $ai, 'budget_expense' => $be, 'actual_expense' => $ae,
            'budget_net' => $bi - $be, 'actual_net' => $ai - $ae];
    }

    /* ============================== consolidation (4.3) ============================== */

    /**
     * Every property the user may see, side by side. Always the combined view, whatever the property switcher shows.
     * Properties are summed as they are: there are no inter-property eliminations (the books have no inter-company accounts).
     *
     * @return array<string,mixed>
     */
    public function consolidation(string $from, string $to): array
    {
        return app(TenantContext::class)->runCombined(function () use ($from, $to) {
            $accs = $this->accounts();
            $ids = array_values(array_map('strval', app(TenantContext::class)->scopedPropertyIds()));
            $names = $ids ? DB::table('properties')->whereIn('id', $ids)->orderBy('name')->pluck('name', 'id')->all() : [];
            $names = array_combine(array_map('strval', array_keys($names)), array_values($names)) ?: [];
            $period = [];
            $upto = [];
            foreach (Record::query()->where('register', 'voucher_lines')->where('data->date', '<=', $to)->get(['data', 'property_id']) as $l) {
                $p = (string) $l->property_id;
                $a = (string) $l->data['account'];
                $upto[$p][$a][0] = ($upto[$p][$a][0] ?? 0) + (int) $l->data['debit'];
                $upto[$p][$a][1] = ($upto[$p][$a][1] ?? 0) + (int) $l->data['credit'];
                if ((string) $l->data['date'] >= $from) {
                    $period[$p][$a][0] = ($period[$p][$a][0] ?? 0) + (int) $l->data['debit'];
                    $period[$p][$a][1] = ($period[$p][$a][1] ?? 0) + (int) $l->data['credit'];
                }
            }
            $rows = ['income' => [], 'expense' => []];
            $totals = [];
            foreach ($names as $p => $name) {
                $totals[$p] = ['income' => 0, 'expense' => 0, 'net' => 0, 'assets' => 0, 'liabilities' => 0, 'equity' => 0, 'profit' => 0];
            }
            foreach ($accs as $id => $a) {
                $type = (string) ($a->data['type'] ?? '');
                foreach ($names as $p => $name) {
                    [$dr, $cr] = $period[$p][$id] ?? [0, 0];
                    if ($type === 'income' || $type === 'expense') {
                        $v = $type === 'income' ? $cr - $dr : $dr - $cr;
                        if ($v !== 0) {
                            $rows[$type][$id]['account'] = $a;
                            $rows[$type][$id]['by'][$p] = $v;
                            $rows[$type][$id]['total'] = ($rows[$type][$id]['total'] ?? 0) + $v;
                            $totals[$p][$type] += $v;
                        }
                    }
                    [$udr, $ucr] = $upto[$p][$id] ?? [0, 0];
                    match ($type) {
                        'asset' => $totals[$p]['assets'] += $udr - $ucr,
                        'liability' => $totals[$p]['liabilities'] += $ucr - $udr,
                        'equity' => $totals[$p]['equity'] += $ucr - $udr,
                        'income' => $totals[$p]['profit'] += $ucr - $udr,
                        'expense' => $totals[$p]['profit'] -= $udr - $ucr,
                        default => null,
                    };
                }
            }
            foreach ($rows as &$list) {
                uasort($list, fn ($x, $y) => strcmp((string) $x['account']->data['code'], (string) $y['account']->data['code']));
            }
            unset($list);
            $sum = ['income' => 0, 'expense' => 0, 'net' => 0, 'assets' => 0, 'liabilities' => 0, 'equity' => 0, 'profit' => 0];
            foreach ($totals as $p => &$t) {
                $t['net'] = $t['income'] - $t['expense'];
                $t['equity_total'] = $t['equity'] + $t['profit'];
                $t['balanced'] = $t['assets'] === $t['liabilities'] + $t['equity_total'];
                foreach ($sum as $k => $_) {
                    $sum[$k] += $t[$k];
                }
            }
            unset($t);
            $sum['equity_total'] = $sum['equity'] + $sum['profit'];
            $sum['balanced'] = $sum['assets'] === $sum['liabilities'] + $sum['equity_total'];
            return ['from' => $from, 'to' => $to, 'properties' => $names, 'income' => $rows['income'], 'expense' => $rows['expense'], 'totals' => $totals, 'group' => $sum];
        });
    }

    /* ============================== cash flow ============================== */

    /** Net cash effect of every voucher of a period: the debit minus credit of its cash and bank lines. @return array{0:int,1:int} [in, out] */
    private function cashMoved(string $from, string $to, array $bankIds): array
    {
        $net = [];
        foreach (Record::query()->where('register', 'voucher_lines')->where('data->date', '>=', $from)->where('data->date', '<=', $to)->get(['data']) as $l) {
            if (in_array((string) $l->data['account'], $bankIds, true)) {
                $v = (string) $l->data['voucher'];
                $net[$v] = ($net[$v] ?? 0) + (int) $l->data['debit'] - (int) $l->data['credit'];
            }
        }
        $in = 0;
        $out = 0;
        foreach ($net as $n) {
            $n > 0 ? $in += $n : $out -= $n;
        }
        return [$in, $out];
    }

    /** @return array<int,array{0:int,1:int}> year-month index (year*12+month-1) => [income budget, expense budget] */
    private function budgetFlows(): array
    {
        $out = [];
        foreach (Record::query()->where('register', 'budgets')->get() as $b) {
            $a = Record::query()->where('register', 'accounts')->find($b->data['account'] ?? '');
            if (!$a || !in_array($a->data['type'] ?? '', ['income', 'expense'], true)) {
                continue;
            }
            foreach ($this->budgetMonths($b) as $m => $amount) {
                $k = (int) $b->data['year'] * 12 + $m - 1;
                $out[$k] ??= [0, 0];
                $out[$k][($a->data['type'] ?? '') === 'income' ? 0 : 1] += $amount;
            }
        }
        return $out;
    }

    /** @param 'month'|'quarter' $step */
    public function cashFlow(int $startYear, int $years, string $step, ?User $by = null): array
    {
        $today = $this->today($by);
        $bankIds = array_map(fn ($b) => (string) $b['account']->id, $this->acc()->bankBook());
        $budgets = $this->budgetFlows();
        $first = sprintf('%04d-01-01', $startYear);
        $opening = 0;
        foreach ($this->acc()->bankBook(date('Y-m-d', strtotime($first . ' -1 day'))) as $b) {
            $opening += $b['balance'];
        }
        $span = $step === 'month' ? 1 : 3;
        $periods = [];
        for ($i = 0; $i < $years * 12 / $span; $i++) {
            $from = (new \DateTimeImmutable($first))->modify('+' . ($i * $span) . ' month');
            $to = $from->modify('+' . $span . ' month')->modify('-1 day');
            $label = $step === 'month' ? $from->format('M Y') : 'Q' . (intdiv((int) $from->format('n') - 1, 3) + 1) . ' ' . $from->format('Y');
            if ($from->format('Y-m-d') <= $today) {
                [$in, $out] = $this->cashMoved($from->format('Y-m-d'), min($to->format('Y-m-d'), $today), $bankIds);
                $source = $to->format('Y-m-d') > $today ? 'actual to date' : 'actual';
            } else {
                $in = 0;
                $out = 0;
                $has = false;
                for ($m = 0; $m < $span; $m++) {
                    $k = (int) $from->modify('+' . $m . ' month')->format('Y') * 12 + (int) $from->modify('+' . $m . ' month')->format('n') - 1;
                    if (isset($budgets[$k]) && ($budgets[$k][0] !== 0 || $budgets[$k][1] !== 0)) {
                        $has = true;
                        $in += $budgets[$k][0];
                        $out += $budgets[$k][1];
                    }
                }
                $source = $has ? 'budget' : 'no budget';
            }
            $closing = $opening + $in - $out;
            $periods[] = ['label' => $label, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'opening' => $opening, 'in' => $in, 'out' => $out, 'closing' => $closing, 'source' => $source];
            $opening = $closing;
        }
        return ['start' => $startYear, 'years' => $years, 'step' => $step, 'periods' => $periods, 'in' => array_sum(array_column($periods, 'in')), 'out' => array_sum(array_column($periods, 'out')),
            'closing' => $periods ? end($periods)['closing'] : 0];
    }
}
