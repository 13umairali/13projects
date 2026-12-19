<?php
// Dahiinn P4.S3 ID-0005 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Accounting & Finance (sub-phase 4.1: the double-entry core).
 *
 *  - Chart of accounts: five types (asset, liability, equity, income, expense). The code is unique. An account with entries cannot change type.
 *    "Cash or bank" accounts are the ones used by Receipts, Payments, Expenses and the Bank & Cash Book.
 *  - A voucher is a dated set of lines; total debit = total credit, at least two lines, each line debit OR credit (more than zero), accounts active.
 *    A posted voucher is never edited or deleted: it is REVERSED by a new voucher with debit and credit swapped.
 *  - Receipt: debit the cash/bank account, credit the other account. Payment and Expense: debit the other account, credit the cash/bank account
 *    (an expense must go to an expense account). Opening balances are entered as a journal voucher.
 *  - A voucher cannot be dated in the future, nor on or before the closing date of Period Closing.
 *  - Money is kept in minor units. Vouchers belong to one property; the chart of accounts is shared by the hotel account.
 */
class AccountingService
{
    public const TYPES = ['asset', 'liability', 'equity', 'income', 'expense'];
    public const KINDS = ['journal' => 'JV', 'receipt' => 'RC', 'payment' => 'PY', 'expense' => 'EX'];

    /** code, name, type, cash-or-bank */
    public const STANDARD_CHART = [
        ['1000', 'Cash in Hand', 'asset', true], ['1010', 'Bank Account', 'asset', true], ['1100', 'Accounts Receivable', 'asset', false],
        ['1110', 'City Ledger', 'asset', false], ['1200', 'Inventory (Stores)', 'asset', false], ['1300', 'Prepaid Expenses', 'asset', false],
        ['1500', 'Fixed Assets', 'asset', false], ['2000', 'Accounts Payable', 'liability', false], ['2100', 'Tax Payable', 'liability', false],
        ['2200', 'Guest Deposits', 'liability', false], ['2300', 'Accrued Expenses', 'liability', false], ['3000', "Owner's Capital", 'equity', false],
        ['3100', 'Retained Earnings', 'equity', false], ['3900', 'Opening Balance Equity', 'equity', false], ['4000', 'Room Revenue', 'income', false],
        ['4100', 'Food & Beverage Revenue', 'income', false], ['4200', 'Banquet & Events Revenue', 'income', false], ['4300', 'Other Revenue', 'income', false],
        ['5000', 'Cost of Food & Beverage', 'expense', false], ['5100', 'Salaries & Wages', 'expense', false], ['5200', 'Utilities', 'expense', false],
        ['5300', 'Repairs & Maintenance', 'expense', false], ['5400', 'Supplies & Housekeeping', 'expense', false], ['5500', 'Marketing', 'expense', false],
        ['5600', 'Rent', 'expense', false], ['5700', 'Bank Charges', 'expense', false], ['5900', 'Miscellaneous Expense', 'expense', false],
    ];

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

    private function name(?User $by): string
    {
        return (string) ($by->name ?? $by->user_code ?? '');
    }

    private function money(): string
    {
        return app(RecordService::class)->currency();
    }

    public function blockForm(array $clean, ?Record $ignore): void
    {
        throw ValidationException::withMessages(['property' => 'Vouchers are made by the program (Journal Vouchers, Receipts, Payments, Expenses), not typed in here.']);
    }

    private function make(string $register, ?string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        if ($propertyId !== null) {
            $rec->property_id = $propertyId;
        }
        $rec->save();
        app(AuditService::class)->log('record.created', $rec, ['register' => $register, 'fields' => array_keys($data)], app(TenantContext::class)->accountId(), $propertyId);
        app(RecordService::class)->flushCache();
        return $rec;
    }

    private function touch(Record $rec, array $changes, string $register, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => $register, 'fields' => array_keys($changes), 'action' => $action], app(TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    private function nextNumber(string $prefix): string
    {
        $max = 0;
        foreach (Record::query()->withTrashed()->where('register', 'vouchers')->where('data->number', 'like', $prefix . '%')->get(['data']) as $r) {
            if (preg_match('/(\d+)$/', (string) ($r->data['number'] ?? ''), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return $prefix . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    /* ============================== chart of accounts ============================== */

    public function checkAccount(array $clean, ?Record $existing): void
    {
        if (!preg_match('/^[A-Za-z0-9.\-]{1,12}$/', (string) ($clean['code'] ?? ''))) {
            $this->bad('code', 'The code uses letters, numbers, dot or dash, up to 12 characters.');
        }
        if (!in_array($clean['type'] ?? '', self::TYPES, true)) {
            $this->bad('type', 'Choose the type of the account.');
        }
        if ($existing && ($existing->data['type'] ?? '') !== ($clean['type'] ?? '') && $this->hasEntries($existing)) {
            $this->bad('type', 'This account already has entries: its type cannot change.');
        }
    }

    public function hasEntries(Record $account): bool
    {
        return Record::query()->withoutGlobalScopes()->where('register', 'voucher_lines')->where('data->account', (string) $account->id)->exists();
    }

    /** Adds the standard hotel chart; accounts whose code already exists are left alone. */
    public function seedChart(): int
    {
        $have = Record::query()->where('register', 'accounts')->get(['data'])->map(fn ($r) => (string) ($r->data['code'] ?? ''))->all();
        $n = 0;
        foreach (self::STANDARD_CHART as [$code, $name, $type, $bank]) {
            if (in_array($code, $have, true)) {
                continue;
            }
            $this->make('accounts', null, ['code' => $code, 'name' => $name, 'type' => $type, 'bank' => $bank, 'active' => true], $code . ' - ' . $name);
            $n++;
        }
        return $n;
    }

    public function accountByCode(string $code): ?Record
    {
        return Record::query()->where('register', 'accounts')->where('data->code', $code)->first();
    }

    /* ============================== period closing ============================== */

    public function closedThrough(): ?string
    {
        $last = null;
        foreach (Record::query()->where('register', 'period_locks')->get(['data']) as $l) {
            $d = (string) ($l->data['through'] ?? '');
            if ($d !== '' && ($last === null || $d > $last)) {
                $last = $d;
            }
        }
        return $last;
    }

    public function closePeriod(string $through, ?string $note, User $by): Record
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $through)) {
            $this->fail('Write the closing date.');
        }
        if ($through > $this->today($by)) {
            $this->fail('A period cannot be closed beyond today.');
        }
        $cur = $this->closedThrough();
        if ($cur !== null && $through <= $cur) {
            $this->fail('The books are already closed through ' . $cur . '.');
        }
        return $this->make('period_locks', null, ['through' => $through, 'note' => mb_substr(trim((string) $note), 0, 190), 'by' => $this->name($by), 'on' => $this->today($by)], 'Closed through ' . $through);
    }

    /** Opens the last closing again (the one before it, if any, stays). */
    public function reopen(User $by): string
    {
        $last = null;
        foreach (Record::query()->where('register', 'period_locks')->get() as $l) {
            if ($last === null || (string) $l->data['through'] > (string) $last->data['through']) {
                $last = $l;
            }
        }
        if (!$last) {
            $this->fail('Nothing is closed.');
        }
        $through = (string) $last->data['through'];
        $last->delete();
        app(AuditService::class)->log('record.deleted', $last, ['register' => 'period_locks', 'action' => 'reopened', 'through' => $through, 'by' => $this->name($by)], app(TenantContext::class)->accountId(), null);
        app(RecordService::class)->flushCache();
        return $through;
    }

    /* ============================== posting ============================== */

    /**
     * @param array<int,array{account:string,debit?:int,credit?:int,memo?:string}> $lines
     */
    public function post(string $kind, string $date, string $narration, array $lines, ?string $reference, User $by, array $extra = [], ?string $forProperty = null): Record
    {
        if (!isset(self::KINDS[$kind])) {
            $this->fail('Unknown voucher kind.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->fail('Write the date of the voucher.');
        }
        if ($date > $this->today($by)) {
            $this->fail('A voucher cannot be dated in the future.');
        }
        $closed = $this->closedThrough();
        if ($closed !== null && $date <= $closed) {
            $this->fail('The books are closed through ' . $closed . ': use a later date, or ask a manager to reopen the period.');
        }
        $narration = trim($narration);
        if ($narration === '' || mb_strlen($narration) > 190) {
            $this->fail('Write the narration (what this is for), up to 190 characters.');
        }
        if (count($lines) < 2) {
            $this->fail('A voucher needs at least two lines.');
        }
        $debit = 0;
        $credit = 0;
        $clean = [];
        foreach ($lines as $i => $l) {
            $n = $i + 1;
            $acc = Record::query()->where('register', 'accounts')->find($l['account'] ?? '');
            if (!$acc || ($acc->data['active'] ?? true) === false) {
                $this->fail('Line ' . $n . ': choose an active account.');
            }
            $d = (int) ($l['debit'] ?? 0);
            $c = (int) ($l['credit'] ?? 0);
            if ($d < 0 || $c < 0 || ($d > 0) === ($c > 0)) {
                $this->fail('Line ' . $n . ': write an amount in debit or in credit, not both and not neither.');
            }
            $debit += $d;
            $credit += $c;
            $clean[] = ['account' => (string) $acc->id, 'title' => $acc->title, 'debit' => $d, 'credit' => $c, 'memo' => mb_substr(trim((string) ($l['memo'] ?? '')), 0, 120)];
        }
        if ($debit !== $credit) {
            $this->fail('Debit ' . Money::format($debit, $this->money()) . ' and credit ' . Money::format($credit, $this->money()) . ' are not equal: the voucher is out by ' . Money::format(abs($debit - $credit), $this->money()) . '.');
        }
        $ctx = app(TenantContext::class);
        $property = $forProperty !== null && $forProperty !== '' ? $forProperty : (string) ($ctx->propertyId() ?? '');
        if ($property === '') {
            $ids = $ctx->scopedPropertyIds();
            if (count($ids) !== 1) {
                $this->fail('Choose one property in the top bar first: a voucher belongs to a single property.');
            }
            $property = (string) $ids[0];
        }
        return DB::transaction(function () use ($kind, $date, $narration, $clean, $reference, $by, $extra, $debit, $property) {
            $number = $this->nextNumber(self::KINDS[$kind]);
            $v = $this->make('vouchers', $property, $extra + [
                'number' => $number, 'date' => $date, 'kind' => $kind, 'narration' => $narration, 'reference' => mb_substr(trim((string) $reference), 0, 120),
                'total' => $debit, 'status' => 'posted', 'by' => $this->name($by),
            ], $number . ' - ' . $narration);
            foreach ($clean as $l) {
                $this->make('voucher_lines', $property, [
                    'voucher' => (string) $v->id, 'date' => $date, 'account' => $l['account'], 'debit' => $l['debit'], 'credit' => $l['credit'], 'memo' => $l['memo'],
                ], $number . ' ' . $l['title']);
            }
            return $v;
        });
    }

    public function cashVoucher(string $kind, string $date, Record $cash, Record $other, int $amount, string $narration, ?string $reference, User $by): Record
    {
        if (!in_array($kind, ['receipt', 'payment', 'expense'], true)) {
            $this->fail('Unknown kind.');
        }
        if (empty($cash->data['bank']) || ($cash->data['active'] ?? true) === false) {
            $this->fail('Choose an active cash or bank account.');
        }
        if ($other->id === $cash->id) {
            $this->fail('The two accounts must be different.');
        }
        if ($kind === 'expense' && ($other->data['type'] ?? '') !== 'expense') {
            $this->fail('An expense goes to an expense account.');
        }
        if ($amount <= 0) {
            $this->fail('The amount must be more than zero.');
        }
        $lines = $kind === 'receipt'
            ? [['account' => (string) $cash->id, 'debit' => $amount], ['account' => (string) $other->id, 'credit' => $amount]]
            : [['account' => (string) $other->id, 'debit' => $amount], ['account' => (string) $cash->id, 'credit' => $amount]];
        return $this->post($kind, $date, $narration, $lines, $reference, $by);
    }

    public function reverse(Record $voucher, User $by): Record
    {
        if (($voucher->data['status'] ?? '') !== 'posted') {
            $this->fail('Only a posted voucher can be reversed (a reversed voucher and a reversal cannot).');
        }
        $lines = [];
        foreach ($this->lines($voucher) as $l) {
            $lines[] = ['account' => (string) $l->data['account'], 'debit' => (int) $l->data['credit'], 'credit' => (int) $l->data['debit'], 'memo' => 'Reversal of ' . $voucher->data['number']];
        }
        $rev = DB::transaction(function () use ($voucher, $lines, $by) {
            $r = $this->post((string) $voucher->data['kind'], $this->today($by), 'Reversal of ' . $voucher->data['number'] . ' - ' . $voucher->data['narration'], $lines, (string) ($voucher->data['reference'] ?? ''), $by, ['reversal_of' => (string) $voucher->id]);
            $this->touch($r, ['status' => 'reversal'], 'vouchers', 'reversal');
            $this->touch($voucher, ['status' => 'reversed', 'reversed_by' => (string) $r->id], 'vouchers', 'reversed');
            return $r;
        });
        return $rev->refresh();
    }

    /* ============================== reading ============================== */

    /** @return array<int,Record> */
    public function lines(Record $voucher): array
    {
        return Record::query()->where('register', 'voucher_lines')->where('data->voucher', (string) $voucher->id)->orderBy('created_at')->get()->all();
    }

    /** @return array<string,array{0:int,1:int}> account id => [debit, credit] for dates in from..to (null = no limit) */
    public function totals(?string $from, ?string $to): array
    {
        $q = Record::query()->where('register', 'voucher_lines');
        if ($from !== null) {
            $q->where('data->date', '>=', $from);
        }
        if ($to !== null) {
            $q->where('data->date', '<=', $to);
        }
        $out = [];
        foreach ($q->get(['data']) as $l) {
            $a = (string) $l->data['account'];
            $out[$a] ??= [0, 0];
            $out[$a][0] += (int) $l->data['debit'];
            $out[$a][1] += (int) $l->data['credit'];
        }
        return $out;
    }

    /** Debit minus credit of an account up to a date (inclusive). */
    public function net(Record $account, ?string $asOf = null): int
    {
        $t = $this->totals(null, $asOf)[(string) $account->id] ?? [0, 0];
        return $t[0] - $t[1];
    }

    /** Balance in the natural direction of the account type (assets and expenses: debit; others: credit). */
    public function balance(Record $account, ?string $asOf = null): int
    {
        $net = $this->net($account, $asOf);
        return in_array($account->data['type'] ?? '', ['asset', 'expense'], true) ? $net : -$net;
    }

    /** @return array{opening:int,rows:array<int,array<string,mixed>>,closing:int} the movements are in debit-minus-credit terms */
    public function ledger(Record $account, string $from, string $to): array
    {
        $before = (new \DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
        $opening = $this->net($account, $before);
        $rows = [];
        $run = $opening;
        $lines = Record::query()->where('register', 'voucher_lines')->where('data->account', (string) $account->id)->where('data->date', '>=', $from)->where('data->date', '<=', $to)->orderBy('data->date')->orderBy('created_at')->get();
        $vouchers = Record::query()->where('register', 'vouchers')->whereIn('id', $lines->pluck('data.voucher')->unique()->all())->get()->keyBy('id');
        foreach ($lines as $l) {
            $run += (int) $l->data['debit'] - (int) $l->data['credit'];
            $v = $vouchers[$l->data['voucher']] ?? null;
            $rows[] = ['date' => $l->data['date'], 'voucher' => $v, 'number' => $v->data['number'] ?? '', 'narration' => $v->data['narration'] ?? '', 'memo' => $l->data['memo'] ?? '', 'debit' => (int) $l->data['debit'], 'credit' => (int) $l->data['credit'], 'running' => $run];
        }
        return ['opening' => $opening, 'rows' => $rows, 'closing' => $run];
    }

    /** @return array{rows:array<int,array<string,mixed>>,debit:int,credit:int} */
    public function trialBalance(string $asOf): array
    {
        $tot = $this->totals(null, $asOf);
        $rows = [];
        $dr = 0;
        $cr = 0;
        foreach (Record::query()->where('register', 'accounts')->get()->sortBy(fn ($a) => (string) ($a->data['code'] ?? ''))->values() as $a) {
            $t = $tot[(string) $a->id] ?? [0, 0];
            $net = $t[0] - $t[1];
            if ($net === 0 && $t[0] === 0) {
                continue;
            }
            $d = max($net, 0);
            $c = max(-$net, 0);
            $dr += $d;
            $cr += $c;
            $rows[] = ['account' => $a, 'debit' => $d, 'credit' => $c];
        }
        return ['rows' => $rows, 'debit' => $dr, 'credit' => $cr];
    }

    /** @return array<int,array{account:Record,balance:int}> */
    public function bankBook(?string $asOf = null): array
    {
        $out = [];
        foreach (Record::query()->where('register', 'accounts')->get()->sortBy(fn ($a) => (string) ($a->data['code'] ?? '')) as $a) {
            if (!empty($a->data['bank'])) {
                $out[] = ['account' => $a, 'balance' => $this->balance($a, $asOf)];
            }
        }
        return $out;
    }

    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        $cash = 0;
        foreach ($this->bankBook() as $b) {
            $cash += $b['balance'];
        }
        return [
            'accounts' => Record::query()->where('register', 'accounts')->count(),
            'vouchers' => Record::query()->where('register', 'vouchers')->where('data->date', '>=', substr($today, 0, 8) . '01')->count(),
            'cash' => $cash,
            'closed' => $this->closedThrough(),
        ];
    }
}
