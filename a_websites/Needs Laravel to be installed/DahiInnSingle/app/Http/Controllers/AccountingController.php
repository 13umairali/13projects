<?php
// Dahiinn P4.S3 ID-0009 LOCKED R2

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\AccountingService;
use App\Services\BookPostingService;
use App\Services\FeatureService;
use App\Services\FixedAssetService;
use App\Services\FinanceReportService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pages and buttons of Accounting & Finance (4.1), the reports of 4.2 and, in 4.3, posting of invoices, credit notes and supplier bills, the city ledger, fixed assets and consolidation (profit and loss, income and expenditure, balance sheet, tax, budget against actual, cash flow): chart loading, ledger, bank and cash book, trial balance, journal vouchers,
 * receipts, payments, expenses, reversal and period closing. Accountants (staff) post; managers reverse and close periods.
 */
class AccountingController extends Controller
{
    public function __construct(private AccountingService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'accounting', 'accounting.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_accounting', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function today(): string
    {
        return app(FrontDeskService::class)->today(Auth::user());
    }

    private function accounts(): array
    {
        return Record::query()->where('register', 'accounts')->get()->filter(fn ($a) => ($a->data['active'] ?? true) !== false)
            ->sortBy(fn ($a) => (string) ($a->data['code'] ?? ''))->values()->all();
    }

    private function minor(string $text): ?int
    {
        try {
            return Money::toMinor(trim($text), $this->records->currency());
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function date(?string $v, string $default): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : $default;
    }

    /* ------------------------------ chart ------------------------------ */

    public function chart()
    {
        $this->gate('chart_of_accounts', 'view');
        return view('accounting.chart', ['count' => Record::query()->where('register', 'accounts')->count(), 'standard' => count(AccountingService::STANDARD_CHART), 'canAdd' => app(PermissionService::class)->can(Auth::user(), 'mod_accounting', 'add')]);
    }

    public function seed()
    {
        $this->gate('chart_of_accounts', 'add');
        $n = $this->svc->seedChart();
        return redirect(\App\Support\Registers::url('accounts'))->with('ok', $n > 0 ? $n . ' accounts added to the chart.' : 'The standard chart is already there: nothing was added.');
    }

    /* ------------------------------ reports ------------------------------ */

    public function ledger(Request $r)
    {
        $this->gate('ledger', 'view');
        return $this->ledgerView($r, 'accounting.ledger', 'Ledger', 'accounting.ledger');
    }

    private function ledgerView(Request $r, string $view, string $title, string $route, array $extra = [])
    {
        $today = $this->today();
        $from = $this->date($r->query('from'), substr($today, 0, 8) . '01');
        $to = $this->date($r->query('to'), $today);
        $account = $r->query('account') ? Record::query()->where('register', 'accounts')->find($r->query('account')) : null;
        $data = $account ? $this->svc->ledger($account, $from, $to) : null;
        return view($view, $extra + ['title' => $title, 'route' => $route, 'accounts' => $this->accounts(), 'account' => $account, 'from' => $from, 'to' => $to, 'led' => $data, 'currency' => $this->records->currency()]);
    }

    public function bankBook(Request $r)
    {
        $this->gate('bank_cash_book', 'view');
        return $this->ledgerView($r, 'accounting.bank_book', 'Bank & Cash Book', 'accounting.bank_book', ['book' => $this->svc->bankBook()]);
    }

    public function trialBalance(Request $r)
    {
        $this->gate('trial_balance', 'view');
        $asOf = $this->date($r->query('as_of'), $this->today());
        return view('accounting.trial_balance', ['asOf' => $asOf, 'tb' => $this->svc->trialBalance($asOf), 'currency' => $this->records->currency()]);
    }

    /* ------------------------------ vouchers ------------------------------ */

    public function journal()
    {
        $this->gate('journal_vouchers', 'add');
        return view('accounting.journal', ['accounts' => $this->accounts(), 'today' => $this->today(), 'currency' => $this->records->currency()]);
    }

    public function journalPost(Request $r)
    {
        $this->gate('journal_vouchers', 'add');
        $in = $r->validate(['date' => 'required|date', 'narration' => 'required|string|max:190', 'reference' => 'nullable|string|max:120',
            'account' => 'array', 'account.*' => 'nullable|string', 'debit' => 'array', 'debit.*' => 'nullable|string|max:20', 'credit' => 'array', 'credit.*' => 'nullable|string|max:20', 'memo' => 'array', 'memo.*' => 'nullable|string|max:120']);
        $lines = [];
        foreach (($in['account'] ?? []) as $i => $acc) {
            $d = trim((string) ($in['debit'][$i] ?? ''));
            $c = trim((string) ($in['credit'][$i] ?? ''));
            if ((string) $acc === '' && $d === '' && $c === '') {
                continue;
            }
            $dm = $d === '' ? 0 : $this->minor($d);
            $cm = $c === '' ? 0 : $this->minor($c);
            if ($dm === null || $cm === null) {
                return back()->withInput()->with('warn', 'Line ' . ($i + 1) . ': the amount must be a number such as 1250.00.');
            }
            $lines[] = ['account' => (string) $acc, 'debit' => $dm, 'credit' => $cm, 'memo' => (string) ($in['memo'][$i] ?? '')];
        }
        try {
            $v = $this->svc->post('journal', (string) $in['date'], (string) $in['narration'], $lines, $in['reference'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'vouchers', 'id' => $v->id])->with('ok', 'Voucher ' . $v->data['number'] . ' is posted.');
    }

    private function cashPage(string $kind, string $feature, string $title)
    {
        $this->gate($feature, 'view');
        $all = $this->accounts();
        $recent = Record::query()->where('register', 'vouchers')->where('data->kind', $kind)->get()->sortByDesc(fn ($v) => ($v->data['date'] ?? '') . $v->created_at)->take(30)->values()->all();
        return view('accounting.cash', [
            'kind' => $kind, 'title' => $title, 'today' => $this->today(), 'currency' => $this->records->currency(), 'recent' => $recent,
            'cash' => array_values(array_filter($all, fn ($a) => !empty($a->data['bank']))),
            'others' => $kind === 'expense' ? array_values(array_filter($all, fn ($a) => ($a->data['type'] ?? '') === 'expense')) : array_values(array_filter($all, fn ($a) => empty($a->data['bank']))),
            'canAdd' => app(PermissionService::class)->can(Auth::user(), 'mod_accounting', 'add'),
        ]);
    }

    public function receipts()
    {
        return $this->cashPage('receipt', 'receipts', 'Receipts');
    }

    public function payments()
    {
        return $this->cashPage('payment', 'payments', 'Payments');
    }

    public function expenses()
    {
        return $this->cashPage('expense', 'expenses', 'Expenses');
    }

    public function cashPost(Request $r, string $kind)
    {
        $feature = ['receipt' => 'receipts', 'payment' => 'payments', 'expense' => 'expenses'][$kind] ?? null;
        abort_if($feature === null, 404);
        $this->gate($feature, 'add');
        $in = $r->validate(['date' => 'required|date', 'cash' => 'required|string', 'other' => 'required|string', 'amount' => 'required|string|max:20', 'narration' => 'required|string|max:190', 'reference' => 'nullable|string|max:120']);
        $cash = Record::query()->where('register', 'accounts')->find($in['cash']);
        $other = Record::query()->where('register', 'accounts')->find($in['other']);
        $amount = $this->minor((string) $in['amount']);
        $back = redirect()->route('accounting.' . $feature);
        if (!$cash || !$other) {
            return $back->withInput()->with('warn', 'Choose both accounts.');
        }
        if ($amount === null) {
            return $back->withInput()->with('warn', 'The amount must be a number such as 1250.00.');
        }
        try {
            $v = $this->svc->cashVoucher($kind, (string) $in['date'], $cash, $other, $amount, (string) $in['narration'], $in['reference'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $back->withInput()->with('warn', $e->getMessage());
        }
        return $back->with('ok', 'Voucher ' . $v->data['number'] . ' is posted.');
    }

    public function reverse(string $id)
    {
        $this->gate('journal_vouchers', 'approve');
        $v = Record::query()->where('register', 'vouchers')->findOrFail($id);
        try {
            $rev = $this->svc->reverse($v, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'vouchers', 'id' => $id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'vouchers', 'id' => $rev->id])->with('ok', 'The reversal ' . $rev->data['number'] . ' is posted.');
    }

    /* ------------------------------ period closing ------------------------------ */

    public function period()
    {
        $this->gate('period_closing', 'view');
        $locks = Record::query()->where('register', 'period_locks')->get()->sortByDesc(fn ($l) => $l->data['through'] ?? '')->values()->all();
        return view('accounting.period', ['closed' => $this->svc->closedThrough(), 'locks' => $locks, 'today' => $this->today(), 'canApprove' => app(PermissionService::class)->can(Auth::user(), 'mod_accounting', 'approve')]);
    }

    public function periodClose(Request $r)
    {
        $this->gate('period_closing', 'approve');
        $in = $r->validate(['through' => 'required|date', 'note' => 'nullable|string|max:190']);
        try {
            $this->svc->closePeriod((string) $in['through'], $in['note'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('accounting.period')->with('warn', $e->getMessage());
        }
        return redirect()->route('accounting.period')->with('ok', 'The books are closed through ' . $in['through'] . '.');
    }

    public function periodReopen()
    {
        $this->gate('period_closing', 'approve');
        try {
            $d = $this->svc->reopen(Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('accounting.period')->with('warn', $e->getMessage());
        }
        return redirect()->route('accounting.period')->with('ok', 'The closing through ' . $d . ' is removed.');
    }

    /* ------------------------------ financial reports (4.2) ------------------------------ */

    private function reports(): FinanceReportService
    {
        return app(FinanceReportService::class);
    }

    private function range(Request $r): array
    {
        $today = $this->today();
        $from = $this->date($r->query('from'), substr($today, 0, 8) . '01');
        $to = $this->date($r->query('to'), $today);
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        return [$from, $to];
    }

    public function profitLoss(Request $r)
    {
        $this->gate('profit_loss', 'view');
        [$from, $to] = $this->range($r);
        return view('accounting.profit_loss', ['pl' => $this->reports()->profitLoss($from, $to), 'currency' => $this->records->currency()]);
    }

    public function incomeExpenditure(Request $r)
    {
        $this->gate('income_expenditure', 'view');
        [$from, $to] = $this->range($r);
        return view('accounting.income_expenditure', ['ie' => $this->reports()->incomeExpenditure($from, $to), 'currency' => $this->records->currency()]);
    }

    public function balanceSheet(Request $r)
    {
        $this->gate('balance_sheet', 'view');
        $asOf = $this->date($r->query('as_of'), $this->today());
        return view('accounting.balance_sheet', ['bs' => $this->reports()->balanceSheet($asOf), 'currency' => $this->records->currency()]);
    }

    public function tax(Request $r)
    {
        $this->gate('tax', 'view');
        [$from, $to] = $this->range($r);
        return view('accounting.tax', ['tx' => $this->reports()->taxReport($from, $to), 'currency' => $this->records->currency(), 'canAdd' => app(PermissionService::class)->can(Auth::user(), 'mod_accounting', 'add')]);
    }

    public function budgetReport(Request $r)
    {
        $this->gate('budgets', 'view');
        $year = (int) $r->query('year', substr($this->today(), 0, 4));
        $year = $year >= 2000 && $year <= 2100 ? $year : (int) substr($this->today(), 0, 4);
        $month = $r->query('month') !== null && $r->query('month') !== '' ? (int) $r->query('month') : null;
        return view('accounting.budget_report', ['bv' => $this->reports()->budgetVsActual($year, $month), 'currency' => $this->records->currency()]);
    }

    public function cashFlow1(Request $r)
    {
        $this->gate('cash_flow_1_year', 'view');
        $year = (int) $r->query('year', substr($this->today(), 0, 4));
        $year = $year >= 2000 && $year <= 2100 ? $year : (int) substr($this->today(), 0, 4);
        return view('accounting.cash_flow', ['cf' => $this->reports()->cashFlow($year, 1, 'month', Auth::user()), 'currency' => $this->records->currency(), 'title' => 'Cash flow, 1 year', 'route' => 'accounting.cash_flow_1']);
    }

    public function cashFlow3(Request $r)
    {
        $this->gate('cash_flow_3_year', 'view');
        $year = (int) $r->query('year', substr($this->today(), 0, 4));
        $year = $year >= 2000 && $year <= 2100 ? $year : (int) substr($this->today(), 0, 4);
        return view('accounting.cash_flow', ['cf' => $this->reports()->cashFlow($year, 3, 'quarter', Auth::user()), 'currency' => $this->records->currency(), 'title' => 'Cash flow, 3 years', 'route' => 'accounting.cash_flow_3']);
    }

    /* ------------------------------ documents, city ledger, fixed assets, consolidation (4.3) ------------------------------ */

    private function bridge(): BookPostingService
    {
        return app(BookPostingService::class);
    }

    private function fixed(): FixedAssetService
    {
        return app(FixedAssetService::class);
    }

    private function canAdd(): bool
    {
        return app(PermissionService::class)->can(Auth::user(), 'mod_accounting', 'add');
    }

    /** One row of a documents page. */
    private function describe(string $register, Record $d, ?Record $posted): array
    {
        $titles = app(RecordService::class);
        [$number, $date, $party, $amount] = match ($register) {
            'invoices' => [$d->data['number'] ?? '', $d->data['date'] ?? '', $d->data['guest_name'] ?? '', (int) ($d->data['total'] ?? 0)],
            'credit_notes' => [$d->data['number'] ?? '', $d->data['date'] ?? '', 'Invoice ' . $titles->titleOf('invoices', $d->data['invoice'] ?? ''), (int) ($d->data['amount'] ?? 0)],
            'supplier_bills' => [$d->data['bill_number'] ?? '', $d->data['bill_date'] ?? '', $titles->titleOf('suppliers', $d->data['supplier'] ?? ''), (int) ($d->data['amount'] ?? 0)],
            default => ['Payment', $d->data['date'] ?? '', 'Bill ' . $titles->titleOf('supplier_bills', $d->data['bill'] ?? ''), (int) ($d->data['amount'] ?? 0)],
        };
        return ['doc' => $d, 'register' => $register, 'number' => $number, 'date' => $date, 'party' => $party, 'amount' => $amount, 'posted' => $posted];
    }

    private function documentsPage(string $feature, string $title, array $registers, string $route)
    {
        $this->gate($feature, 'view');
        $sections = [];
        foreach ($registers as $register => $label) {
            $rows = array_map(fn ($x) => $this->describe($register, $x['doc'], $x['posted']), $this->bridge()->documents($register));
            $sections[] = ['register' => $register, 'label' => $label, 'rows' => $rows, 'unposted' => count(array_filter($rows, fn ($r) => $r['posted'] === null))];
        }
        return view('accounting.documents', ['title' => $title, 'sections' => $sections, 'currency' => $this->records->currency(), 'canAdd' => $this->canAdd(), 'route' => $route]);
    }

    public function invoices()
    {
        return $this->documentsPage('invoices', 'Invoices', ['invoices' => 'Guest and company invoices'], 'accounting.invoices');
    }

    public function creditNotes()
    {
        return $this->documentsPage('credit_notes', 'Credit Notes', ['credit_notes' => 'Credit notes'], 'accounting.credit_notes');
    }

    public function supplierBills()
    {
        return $this->documentsPage('supplier_bills', 'Supplier Bills', ['supplier_bills' => 'Supplier bills', 'supplier_payments' => 'Supplier payments'], 'accounting.supplier_bills');
    }

    public function postDocuments(Request $r)
    {
        $in = $r->validate(['register' => 'required|in:invoices,credit_notes,supplier_bills,supplier_payments', 'id' => 'required|string|max:64']);
        $feature = ['invoices' => 'invoices', 'credit_notes' => 'credit_notes', 'supplier_bills' => 'supplier_bills', 'supplier_payments' => 'supplier_bills'][$in['register']];
        $this->gate($feature, 'add');
        $back = redirect()->route('accounting.' . $feature);
        if ($in['id'] === 'all') {
            $res = $this->bridge()->postAll($in['register'] === 'supplier_bills' ? ['supplier_bills', 'supplier_payments'] : [$in['register']], Auth::user());
            $msg = $res['posted'] . ' posted to the books.';
            if ($res['failed']) {
                return $back->with('ok', $msg)->with('warn', count($res['failed']) . ' could not be posted: ' . implode(' | ', array_slice($res['failed'], 0, 5)));
            }
            return $back->with('ok', $msg);
        }
        $doc = Record::query()->where('register', $in['register'])->findOrFail($in['id']);
        try {
            $p = $this->bridge()->postOne($in['register'], $doc, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $back->with('warn', $e->getMessage());
        }
        return $back->with('ok', 'Posted to the books (voucher ' . (Record::query()->where('register', 'vouchers')->find($p->data['voucher'])->data['number'] ?? '') . ').');
    }

    public function cityLedger()
    {
        $this->gate('city_ledger', 'view');
        return view('accounting.city_ledger', ['cl' => $this->bridge()->cityLedger(), 'today' => $this->today(), 'currency' => $this->records->currency(), 'canAdd' => $this->canAdd()]);
    }

    public function cityReceipt(Request $r)
    {
        $this->gate('city_ledger', 'add');
        $in = $r->validate(['company' => 'required|string', 'date' => 'required|date', 'amount' => 'required|string|max:20', 'method' => 'required|in:cash,bank', 'reference' => 'nullable|string|max:120']);
        $back = redirect()->route('accounting.city_ledger');
        $company = Record::query()->where('register', 'corporate_accounts')->find($in['company']);
        $amount = $this->minor((string) $in['amount']);
        if (!$company) {
            return $back->withInput()->with('warn', 'Choose the company.');
        }
        if ($amount === null) {
            return $back->withInput()->with('warn', 'The amount must be a number such as 1250.00.');
        }
        try {
            $this->bridge()->cityReceipt($company, (string) $in['date'], $amount, (string) $in['method'], $in['reference'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $back->withInput()->with('warn', $e->getMessage());
        }
        return $back->with('ok', 'Receipt posted: ' . ($company->data['name'] ?? '') . ' now owes less on the city ledger.');
    }

    public function assets()
    {
        $this->gate('fixed_assets', 'view');
        return view('accounting.assets', ['sum' => $this->fixed()->summary(Auth::user()), 'currency' => $this->records->currency(), 'canAdd' => $this->canAdd()]);
    }

    private function assetResult(callable $fn, string $ok)
    {
        $back = redirect()->route('accounting.assets');
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            return $back->with('warn', $e->getMessage());
        }
        return $back->with('ok', $ok);
    }

    public function assetPurchase(Request $r, string $id)
    {
        $this->gate('fixed_assets', 'add');
        $in = $r->validate(['from' => 'required|string', 'date' => 'nullable|date']);
        $a = Record::query()->where('register', 'fixed_assets')->findOrFail($id);
        return $this->assetResult(fn () => $this->fixed()->purchase($a, (string) $in['from'], $in['date'] ?? null, Auth::user()), 'The purchase of ' . $a->title . ' is posted to the books.');
    }

    public function assetDepreciate(Request $r, string $id)
    {
        $this->gate('fixed_assets', 'add');
        $a = Record::query()->where('register', 'fixed_assets')->findOrFail($id);
        try {
            $v = $this->fixed()->depreciate($a, null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('accounting.assets')->with('warn', $e->getMessage());
        }
        return redirect()->route('accounting.assets')->with('ok', $v ? 'Depreciation of ' . $a->title . ' is posted.' : 'Nothing is due: this asset is depreciated up to the last month-end.');
    }

    public function depreciateAll()
    {
        $this->gate('fixed_assets', 'add');
        $res = $this->fixed()->depreciateAll(null, Auth::user());
        $back = redirect()->route('accounting.assets')->with('ok', $res['posted'] . ' asset(s) depreciated, ' . $res['skipped'] . ' had nothing due.');
        return $res['failed'] ? $back->with('warn', implode(' | ', array_slice($res['failed'], 0, 5))) : $back;
    }

    public function assetDispose(Request $r, string $id)
    {
        $this->gate('fixed_assets', 'approve');
        $in = $r->validate(['date' => 'required|date', 'proceeds' => 'nullable|string|max:20', 'method' => 'nullable|in:cash,bank']);
        $a = Record::query()->where('register', 'fixed_assets')->findOrFail($id);
        $p = trim((string) ($in['proceeds'] ?? '')) === '' ? 0 : $this->minor((string) $in['proceeds']);
        if ($p === null) {
            return redirect()->route('accounting.assets')->with('warn', 'The proceeds must be a number such as 1250.00, or empty.');
        }
        return $this->assetResult(fn () => $this->fixed()->dispose($a, (string) $in['date'], $p, (string) ($in['method'] ?? ''), Auth::user()), $a->title . ' is disposed of and posted to the books.');
    }

    public function consolidation(Request $r)
    {
        $this->gate('consolidation', 'view');
        [$from, $to] = $this->range($r);
        return view('accounting.consolidation', ['co' => $this->reports()->consolidation($from, $to), 'currency' => $this->records->currency()]);
    }
}
