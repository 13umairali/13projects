<?php
// Dahiinn P4.S3 ID-0006 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

/**
 * Accounting side of Invoices, Credit Notes, Supplier Bills and the City Ledger (sub-phase 4.3).
 *
 * Billing (2.5) and Purchasing (3.3) keep their own documents. Here an accountant POSTS them to the books with a button; each posting makes
 * ONE voucher (dated like the document, belonging to the document's property) and a "posting" record that links the document to its voucher.
 * A document counts as posted only while its voucher is still "posted": if the voucher is reversed, the document can be posted again.
 *
 *  Invoice       Dr cash / bank / guest deposits for what the guest paid on that window, Dr accounts receivable (or City Ledger for a company
 *                window paid by method "Other") for the rest; Cr revenue by line category (room 4000, food 4100, tax 2100, all else 4300).
 *  Credit note   Dr 4300 Other Revenue, Cr the receivable account that the invoice used.
 *  Supplier bill Dr 1200 Inventory (when matched to a purchase order) or 5900 Miscellaneous Expense, Cr 2000 Accounts Payable.
 *  Supplier pay  Dr 2000 Accounts Payable, Cr 1000 Cash in Hand (cash) or 1010 Bank Account (bank, card, cheque).
 *  City receipt  Dr cash or bank, Cr 1110 City Ledger, for a company that owes money.
 */
class BookPostingService
{
    public const KINDS = ['invoices' => 'invoice', 'credit_notes' => 'credit_note', 'supplier_bills' => 'supplier_bill', 'supplier_payments' => 'supplier_payment'];

    private function acc(): AccountingService
    {
        return app(AccountingService::class);
    }

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function today(?User $by): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    private function money(): string
    {
        return app(RecordService::class)->currency();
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

    public function blockForm(array $clean, ?Record $ignore): void
    {
        throw ValidationException::withMessages(['property' => 'Postings are made by the program (the Post buttons), not typed in here.']);
    }

    private function account(string $code): Record
    {
        $a = $this->acc()->accountByCode($code);
        if (!$a || ($a->data['active'] ?? true) === false) {
            $this->fail('The account ' . $code . ' is missing or switched off. Open Chart of Accounts and press "Load the standard chart".');
        }
        return $a;
    }

    /** Where money paid by a method lands. */
    private function methodAccount(string $method): string
    {
        return match ($method) {
            'cash' => '1000',
            'deposit' => '2200',
            default => '1010',
        };
    }

    /* ============================== what is posted ============================== */

    /** @return array<string,Record> source id => its latest posting whose voucher is still posted */
    public function postedMap(string $kind): array
    {
        $out = [];
        $posts = Record::query()->where('register', 'postings')->where('data->kind', $kind)->orderBy('created_at')->get();
        if ($posts->isEmpty()) {
            return [];
        }
        $status = Record::query()->where('register', 'vouchers')->whereIn('id', $posts->pluck('data.voucher')->filter()->unique()->all())->get()->mapWithKeys(fn ($v) => [(string) $v->id => (string) ($v->data['status'] ?? '')])->all();
        foreach ($posts as $p) {
            if (($status[(string) ($p->data['voucher'] ?? '')] ?? '') === 'posted') {
                $out[(string) $p->data['source_id']] = $p;
            }
        }
        return $out;
    }

    private function record(string $kind, string $register, Record $doc, Record $voucher, array $more = []): Record
    {
        return $this->make('postings', (string) $doc->property_id, array_merge([
            'kind' => $kind, 'source' => $register, 'source_id' => (string) $doc->id, 'voucher' => (string) $voucher->id, 'date' => (string) $voucher->data['date'],
            'amount' => (int) $voucher->data['total'], 'party' => '', 'receivable' => '',
        ], $more), $kind . ' ' . ($voucher->data['number'] ?? ''));
    }

    private function postDate(string $date, ?User $by): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? min($date, $this->today($by)) : $this->today($by);
    }

    /* ============================== invoices ============================== */

    private function revenueCode(string $category): string
    {
        return match ($category) {
            'room' => '4000',
            'food' => '4100',
            'tax' => '2100',
            default => '4300',
        };
    }

    public function postInvoice(Record $inv, User $by): Record
    {
        if (isset($this->postedMap('invoice')[(string) $inv->id])) {
            $this->fail('Invoice ' . ($inv->data['number'] ?? '') . ' is already posted to the books.');
        }
        $folio = Record::query()->where('register', 'folios')->find($inv->data['folio'] ?? '');
        $res = $folio ? Record::query()->where('register', 'reservations')->find($folio->data['reservation'] ?? '') : null;
        $window = (string) ($inv->data['window'] ?? 'A');
        $corporate = ($window !== 'A' && $res && !empty($res->data['corporate'])) ? (string) $res->data['corporate'] : '';
        $total = (int) $inv->data['total'];
        // what the guest or company already paid on this window
        $paid = [];
        $paidTotal = 0;
        if ($folio) {
            foreach (Record::query()->where('register', 'payments')->where('data->folio', (string) $folio->id)->where('data->window', $window)->get() as $p) {
                $amount = ($p->data['kind'] ?? 'payment') === 'refund' ? -(int) $p->data['amount'] : (int) $p->data['amount'];
                $method = (string) ($p->data['method'] ?? 'other');
                $code = ($method === 'other' && $corporate !== '') ? 'city' : $this->methodAccount($method);
                $paid[$code] = ($paid[$code] ?? 0) + $amount;
                $paidTotal += $amount;
            }
        }
        $revenue = [];
        $sum = 0;
        foreach ((array) ($inv->data['lines'] ?? []) as $l) {
            $code = $this->revenueCode((string) ($l['category'] ?? 'other'));
            $revenue[$code] = ($revenue[$code] ?? 0) + (int) $l['amount'];
            $sum += (int) $l['amount'];
        }
        if ($sum !== $total) {
            $revenue['4300'] = ($revenue['4300'] ?? 0) + ($total - $sum);
        }
        $lines = [];
        foreach ($paid as $code => $amount) {
            $acct = $code === 'city' ? $this->account('1110') : $this->account($code);
            $this->addLine($lines, $acct, $amount, true, $code === 'city' ? 'On the company account' : 'Paid');
        }
        $arCode = $corporate !== '' ? '1110' : '1100';
        // a part charged "on account" is already a debit to the city ledger above; whatever is still unpaid goes to the receivable account
        $rest = $total - $paidTotal;
        $this->addLine($lines, $this->account($arCode), $rest, true, 'Not paid yet');
        foreach ($revenue as $code => $amount) {
            $this->addLine($lines, $this->account((string) $code), $amount, false, (string) ($inv->data['number'] ?? ''));
        }
        $date = $this->postDate((string) ($inv->data['date'] ?? ''), $by);
        $v = $this->acc()->post('journal', $date, 'Invoice ' . ($inv->data['number'] ?? '') . ' - ' . ($inv->data['guest_name'] ?? ''), $lines, (string) ($inv->data['number'] ?? ''), $by, [], (string) $inv->property_id);
        $cityAmount = ($paid['city'] ?? 0) + ($arCode === '1110' ? $rest : 0);
        return $this->record('invoice', 'invoices', $inv, $v, ['party' => $corporate, 'receivable' => $arCode, 'city' => $cityAmount, 'invoice_total' => $total]);
    }

    /** Adds a debit (or credit) line; a negative amount goes to the other side; zero adds nothing. */
    private function addLine(array &$lines, Record $account, int $amount, bool $debit, string $memo): void
    {
        if ($amount === 0) {
            return;
        }
        $d = $debit === ($amount > 0);
        $lines[] = ['account' => (string) $account->id, ($d ? 'debit' : 'credit') => abs($amount), 'memo' => $memo];
    }

    /* ============================== credit notes ============================== */

    public function postCreditNote(Record $note, User $by): Record
    {
        if (isset($this->postedMap('credit_note')[(string) $note->id])) {
            $this->fail('Credit note ' . ($note->data['number'] ?? '') . ' is already posted to the books.');
        }
        $invPost = $this->postedMap('invoice')[(string) ($note->data['invoice'] ?? '')] ?? null;
        if (!$invPost) {
            $this->fail('Post the invoice of this credit note first.');
        }
        $ar = $this->account((string) ($invPost->data['receivable'] ?: '1100'));
        $amount = (int) $note->data['amount'];
        $date = $this->postDate((string) ($note->data['date'] ?? ''), $by);
        $v = $this->acc()->post('journal', $date, 'Credit note ' . ($note->data['number'] ?? '') . ' - ' . ($note->data['reason'] ?? ''), [
            ['account' => (string) $this->account('4300')->id, 'debit' => $amount, 'memo' => 'Credit note'],
            ['account' => (string) $ar->id, 'credit' => $amount, 'memo' => (string) ($note->data['number'] ?? '')],
        ], (string) ($note->data['number'] ?? ''), $by, [], (string) $note->property_id);
        return $this->record('credit_note', 'credit_notes', $note, $v, ['party' => (string) ($invPost->data['party'] ?? ''), 'receivable' => (string) $invPost->data['receivable'], 'invoice' => (string) $note->data['invoice']]);
    }

    /* ============================== supplier bills and payments ============================== */

    public function postBill(Record $bill, User $by): Record
    {
        if (isset($this->postedMap('supplier_bill')[(string) $bill->id])) {
            $this->fail('Supplier bill ' . ($bill->data['bill_number'] ?? '') . ' is already posted to the books.');
        }
        $debit = $this->account(!empty($bill->data['po']) ? '1200' : '5900');
        $amount = (int) $bill->data['amount'];
        $date = $this->postDate((string) ($bill->data['bill_date'] ?? ''), $by);
        $v = $this->acc()->post('journal', $date, 'Supplier bill ' . ($bill->data['bill_number'] ?? '') . ' - ' . app(RecordService::class)->titleOf('suppliers', $bill->data['supplier'] ?? ''), [
            ['account' => (string) $debit->id, 'debit' => $amount, 'memo' => !empty($bill->data['po']) ? 'Goods for stores' : 'Expense'],
            ['account' => (string) $this->account('2000')->id, 'credit' => $amount, 'memo' => (string) ($bill->data['bill_number'] ?? '')],
        ], (string) ($bill->data['bill_number'] ?? ''), $by, [], (string) $bill->property_id);
        return $this->record('supplier_bill', 'supplier_bills', $bill, $v, ['party' => (string) ($bill->data['supplier'] ?? '')]);
    }

    public function postSupplierPayment(Record $pay, User $by): Record
    {
        if (isset($this->postedMap('supplier_payment')[(string) $pay->id])) {
            $this->fail('This supplier payment is already posted to the books.');
        }
        if (!isset($this->postedMap('supplier_bill')[(string) ($pay->data['bill'] ?? '')])) {
            $this->fail('Post the supplier bill of this payment first.');
        }
        $amount = (int) $pay->data['amount'];
        $date = $this->postDate((string) ($pay->data['date'] ?? ''), $by);
        $v = $this->acc()->post('payment', $date, 'Payment of supplier bill ' . app(RecordService::class)->titleOf('supplier_bills', $pay->data['bill'] ?? ''), [
            ['account' => (string) $this->account('2000')->id, 'debit' => $amount, 'memo' => 'Supplier payment'],
            ['account' => (string) $this->account($this->methodAccount((string) ($pay->data['method'] ?? 'bank')))->id, 'credit' => $amount, 'memo' => (string) ($pay->data['reference'] ?? '')],
        ], (string) ($pay->data['reference'] ?? ''), $by, [], (string) $pay->property_id);
        return $this->record('supplier_payment', 'supplier_payments', $pay, $v, ['party' => (string) ($pay->data['supplier'] ?? '')]);
    }

    /* ============================== lists and bulk posting ============================== */

    /** @return array<int,array{doc:Record,posted:?Record}> newest first */
    public function documents(string $register): array
    {
        $kind = self::KINDS[$register];
        $map = $this->postedMap($kind);
        $out = [];
        foreach (Record::query()->where('register', $register)->orderByDesc('created_at')->limit(300)->get() as $d) {
            $out[] = ['doc' => $d, 'posted' => $map[(string) $d->id] ?? null];
        }
        return $out;
    }

    public function postOne(string $register, Record $doc, User $by): Record
    {
        return match ($register) {
            'invoices' => $this->postInvoice($doc, $by),
            'credit_notes' => $this->postCreditNote($doc, $by),
            'supplier_bills' => $this->postBill($doc, $by),
            'supplier_payments' => $this->postSupplierPayment($doc, $by),
            default => $this->fail('Unknown document type.'),
        };
    }

    /** Posts every unposted document of the registers, oldest first. @return array{posted:int,failed:array<int,string>} */
    public function postAll(array $registers, User $by): array
    {
        $n = 0;
        $failed = [];
        foreach ($registers as $register) {
            $docs = array_filter($this->documents($register), fn ($d) => $d['posted'] === null);
            usort($docs, fn ($a, $b) => strcmp((string) $a['doc']->created_at, (string) $b['doc']->created_at));
            foreach ($docs as $d) {
                try {
                    $this->postOne($register, $d['doc'], $by);
                    $n++;
                } catch (\Throwable $e) {
                    $failed[] = $d['doc']->title . ': ' . ($e instanceof ValidationException ? implode(' ', collect($e->errors())->flatten()->all()) : $e->getMessage());
                }
            }
        }
        return ['posted' => $n, 'failed' => $failed];
    }

    /* ============================== city ledger ============================== */

    /** @return array{rows:array<int,array<string,mixed>>,billed:int,credited:int,received:int,balance:int,book:int} */
    public function cityLedger(): array
    {
        $by = [];
        foreach (['invoice', 'credit_note', 'city_receipt'] as $kind) {
            foreach ($this->postedMap($kind) as $p) {
                $party = (string) ($p->data['party'] ?? '');
                if ($party === '') {
                    continue;
                }
                $by[$party] ??= ['billed' => 0, 'credited' => 0, 'received' => 0];
                if ($kind === 'invoice') {
                    $by[$party]['billed'] += (int) ($p->data['city'] ?? 0);
                } elseif ($kind === 'credit_note') {
                    $by[$party]['credited'] += (int) $p->data['amount'];
                } else {
                    $by[$party]['received'] += (int) $p->data['amount'];
                }
            }
        }
        $rows = [];
        foreach (Record::query()->where('register', 'corporate_accounts')->get() as $c) {
            $r = $by[(string) $c->id] ?? ['billed' => 0, 'credited' => 0, 'received' => 0];
            $balance = $r['billed'] - $r['credited'] - $r['received'];
            if ($balance !== 0 || $r['billed'] !== 0) {
                $limit = (int) ($c->data['credit_limit'] ?? 0);
                $rows[] = $r + ['company' => $c, 'balance' => $balance, 'limit' => $limit, 'over' => $limit > 0 && $balance > $limit];
            }
        }
        usort($rows, fn ($a, $b) => $b['balance'] <=> $a['balance']);
        $city = $this->acc()->accountByCode('1110');
        return ['rows' => $rows, 'billed' => array_sum(array_column($rows, 'billed')), 'credited' => array_sum(array_column($rows, 'credited')), 'received' => array_sum(array_column($rows, 'received')),
            'balance' => array_sum(array_column($rows, 'balance')), 'book' => $city ? $this->acc()->balance($city) : 0];
    }

    public function cityReceipt(Record $company, string $date, int $amount, string $method, ?string $reference, User $by): Record
    {
        if (!in_array($method, ['cash', 'bank'], true)) {
            $this->fail('Choose cash or bank.');
        }
        if ($amount <= 0) {
            $this->fail('The amount must be more than zero.');
        }
        $owed = 0;
        foreach ($this->cityLedger()['rows'] as $r) {
            if ($r['company']->id === $company->id) {
                $owed = $r['balance'];
            }
        }
        if ($amount > $owed) {
            $this->fail($owed <= 0 ? 'This company owes nothing on the city ledger.' : 'At most ' . Money::format($owed, $this->money()) . ' is owed by this company.');
        }
        $v = $this->acc()->cashVoucher('receipt', $date, $this->account($method === 'cash' ? '1000' : '1010'), $this->account('1110'), $amount, 'City ledger receipt - ' . ($company->data['name'] ?? ''), $reference, $by);
        return $this->make('postings', (string) $v->property_id, [
            'kind' => 'city_receipt', 'source' => 'vouchers', 'source_id' => (string) $v->id, 'voucher' => (string) $v->id, 'date' => $date, 'amount' => $amount,
            'party' => (string) $company->id, 'receivable' => '1110',
        ], 'city_receipt ' . ($v->data['number'] ?? ''));
    }
}
