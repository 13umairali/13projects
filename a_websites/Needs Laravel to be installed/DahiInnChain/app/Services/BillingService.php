<?php
// Dahiinn P2.S5 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Billing and Folio. All money is whole minor units (cents).
 *
 *  - One FOLIO per reservation (made the first time it is opened or charged). Charges and payments sit in WINDOWS A to D
 *    (A = the guest, B to D = for example the company or a sharing guest). A window's balance = charges - payments.
 *  - The night audit posts the room charge of the closed night to the folio of every in-house guest (once per night).
 *  - A folio can only be CLOSED after the guest has checked out and every window has a balance of zero. Closing writes one invoice
 *    per window that has charges. A closed folio and an invoice are never changed: a mistake is corrected with a CREDIT NOTE.
 *  - A guest cannot be checked out while a window of the folio is not settled (balance not zero).
 *  - A DEPOSIT is money taken before or during the stay; applying it makes a payment (method "deposit") on window A.
 *  - Refunds (payments with kind "refund") and credit notes are a manager's decision (permission "approve").
 * Records of charges, payments, invoices and credit notes are written by the program only; the forms of those registers refuse input.
 */
class BillingService
{
    public const WINDOWS = ['A', 'B', 'C', 'D'];
    public const METHODS = ['cash', 'card', 'bank', 'cheque', 'deposit', 'other'];
    public const CATEGORIES = ['room', 'food', 'minibar', 'laundry', 'phone', 'transport', 'tax', 'adjustment', 'other'];

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    /** Writes one record straight into a register (the form rules do not apply to program-made records). */
    private function make(string $register, string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        $rec->property_id = $propertyId;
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

    private function number(string $register, string $prefix): string
    {
        $n = Record::withTrashed()->where('register', $register)->count() + 1;
        do {
            $number = $prefix . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
            $n++;
        } while (Record::withTrashed()->where('register', $register)->where('data->number', $number)->exists());
        return $number;
    }

    public function money(int $minor): string
    {
        return Money::format($minor, app(RecordService::class)->currency());
    }

    /** Hook of the registers that are written by the program only. */
    public function blockForm(array $clean, ?Record $ignore): void
    {
        throw ValidationException::withMessages(['property' => 'These records are made by the program (from the folio page), not typed in here.']);
    }

    /* ------------------------------ folios ------------------------------ */

    public function folioOf(Record $res): ?Record
    {
        return Record::query()->where('register', 'folios')->where('data->reservation', (string) $res->id)->first();
    }

    public function folioFor(Record $res): Record
    {
        $f = $this->folioOf($res);
        if ($f) {
            return $f;
        }
        $d = (array) $res->data;
        $number = $this->number('folios', 'F');
        return $this->make('folios', (string) $res->property_id, [
            'number' => $number, 'reservation' => (string) $res->id, 'guest_name' => (string) ($d['guest_name'] ?? ''), 'status' => 'open',
        ], $number . ' - ' . ($d['guest_name'] ?? ''));
    }

    /** @return array<int,Record> charges that count (not voided), oldest first */
    public function charges(Record $folio): array
    {
        return Record::query()->where('register', 'folio_charges')->where('data->folio', (string) $folio->id)
            ->orderBy('data->date')->orderBy('created_at')->get()->filter(fn ($c) => empty($c->data['voided']))->values()->all();
    }

    /** @return array<int,Record> all charges including voided ones */
    public function allCharges(Record $folio): array
    {
        return Record::query()->where('register', 'folio_charges')->where('data->folio', (string) $folio->id)
            ->orderBy('data->date')->orderBy('created_at')->get()->all();
    }

    public function payments(Record $folio): array
    {
        return Record::query()->where('register', 'payments')->where('data->folio', (string) $folio->id)
            ->orderBy('data->date')->orderBy('created_at')->get()->all();
    }

    /** Signed amount of a payment record: a refund is minus. */
    private function signed(Record $p): int
    {
        return (($p->data['kind'] ?? 'payment') === 'refund' ? -1 : 1) * (int) ($p->data['amount'] ?? 0);
    }

    /** @return array{charges:array,paid:array,balance:array,total:int,paid_total:int,due:int} per window A to D and in all */
    public function totals(Record $folio): array
    {
        $c = $p = array_fill_keys(self::WINDOWS, 0);
        foreach ($this->charges($folio) as $x) {
            $c[$x->data['window'] ?? 'A'] += (int) $x->data['amount'];
        }
        foreach ($this->payments($folio) as $x) {
            $p[$x->data['window'] ?? 'A'] += $this->signed($x);
        }
        $b = [];
        foreach (self::WINDOWS as $w) {
            $b[$w] = $c[$w] - $p[$w];
        }
        return ['charges' => $c, 'paid' => $p, 'balance' => $b, 'total' => array_sum($c), 'paid_total' => array_sum($p), 'due' => array_sum($b)];
    }

    /** Windows of the reservation's folio that are not settled: window => balance. Empty when there is no folio. */
    public function unsettled(Record $res): array
    {
        $f = $this->folioOf($res);
        return $f ? array_filter($this->totals($f)['balance'], fn ($v) => $v !== 0) : [];
    }

    private function mustBeOpen(Record $folio): void
    {
        if (($folio->data['status'] ?? 'open') !== 'open') {
            $this->fail('This folio is closed: it cannot be changed. Use a credit note on the invoice to correct it.');
        }
    }

    private function window(string $w): string
    {
        $w = strtoupper(trim($w));
        if (!in_array($w, self::WINDOWS, true)) {
            $this->fail('Choose window A, B, C or D.');
        }
        return $w;
    }

    private function dateOk(string $d): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || strtotime($d) === false) {
            $this->fail('Write the date as year-month-day.');
        }
        return $d;
    }

    public function postCharge(Record $folio, string $window, string $description, string $category, int $amount, ?string $date, ?User $by = null, ?string $night = null): Record
    {
        $this->mustBeOpen($folio);
        $window = $this->window($window);
        $description = trim($description);
        if ($description === '') {
            $this->fail('Write what the charge is for.');
        }
        if (!in_array($category, self::CATEGORIES, true)) {
            $this->fail('Choose a category.');
        }
        if ($amount === 0) {
            $this->fail('The amount cannot be zero.');
        }
        if ($amount < 0 && $category !== 'adjustment') {
            $this->fail('A minus amount is only allowed as an "adjustment" (a discount).');
        }
        $data = [
            'folio' => (string) $folio->id, 'window' => $window, 'date' => $this->dateOk($date ?: $this->today($by)), 'description' => mb_substr($description, 0, 190),
            'category' => $category, 'amount' => $amount, 'voided' => false,
        ];
        if ($night !== null) {
            $data['night'] = $night;
        }
        return $this->make('folio_charges', (string) $folio->property_id, $data, $description);
    }

    public function pay(Record $folio, string $window, string $kind, string $method, int $amount, string $reference = '', ?string $date = null, ?User $by = null): Record
    {
        $this->mustBeOpen($folio);
        $window = $this->window($window);
        if (!in_array($kind, ['payment', 'refund'], true)) {
            $this->fail('Choose payment or refund.');
        }
        if (!in_array($method, self::METHODS, true)) {
            $this->fail('Choose how it was paid.');
        }
        if ($amount <= 0) {
            $this->fail('The amount must be more than zero.');
        }
        if ($kind === 'refund') {
            $paid = $this->totals($folio)['paid'][$window];
            if ($amount > $paid) {
                $this->fail('Only ' . $this->money(max(0, $paid)) . ' was paid in window ' . $window . ': you cannot refund more.');
            }
        }
        return $this->make('payments', (string) $folio->property_id, [
            'folio' => (string) $folio->id, 'window' => $window, 'date' => $this->dateOk($date ?: $this->today($by)), 'kind' => $kind,
            'method' => $method, 'amount' => $amount, 'reference' => mb_substr(trim($reference), 0, 190),
        ], ucfirst($kind) . ' ' . $this->money($amount) . ' ' . $method);
    }

    public function moveCharge(Record $folio, Record $charge, string $window): void
    {
        $this->mustBeOpen($folio);
        $window = $this->window($window);
        if ((string) ($charge->data['folio'] ?? '') !== (string) $folio->id || !empty($charge->data['voided'])) {
            $this->fail('This charge is not on the folio.');
        }
        if (($charge->data['window'] ?? 'A') === $window) {
            $this->fail('The charge is already in window ' . $window . '.');
        }
        $this->touch($charge, ['window' => $window], 'folio_charges', 'move_window');
    }

    public function voidCharge(Record $folio, Record $charge, string $reason): void
    {
        $this->mustBeOpen($folio);
        $reason = trim($reason);
        if ($reason === '') {
            $this->fail('Write the reason for voiding the charge.');
        }
        if ((string) ($charge->data['folio'] ?? '') !== (string) $folio->id || !empty($charge->data['voided'])) {
            $this->fail('This charge is not on the folio or is already voided.');
        }
        $this->touch($charge, ['voided' => true, 'void_reason' => mb_substr($reason, 0, 190)], 'folio_charges', 'void');
    }

    /** Room charge of one closed night for every in-house guest of the property (once per night). @return int charges posted */
    public function postRoomCharges(string $propertyId, string $day, ?User $by = null): int
    {
        $posted = 0;
        $res = app(ReservationService::class);
        $rows = Record::query()->where('register', 'reservations')->where('property_id', $propertyId)->where('data->status', 'checked_in')
            ->where('data->check_in', '<=', $day)->where('data->check_out', '>', $day)->get();
        foreach ($rows as $r) {
            $folio = $this->folioFor($r);
            if (($folio->data['status'] ?? 'open') !== 'open') {
                continue;
            }
            $exists = Record::query()->where('register', 'folio_charges')->where('data->folio', (string) $folio->id)->where('data->night', $day)->exists();
            if ($exists) {
                continue;
            }
            $d = (array) $r->data;
            $q = $res->quote($d, $propertyId);
            $amount = null;
            foreach (($q['nights'] ?? []) as $n) {
                if (($n['date'] ?? '') === $day) {
                    $amount = (int) $n['amount'];
                }
            }
            if ($amount === null) {
                $nights = max(1, (int) ((strtotime((string) $d['check_out']) - strtotime((string) $d['check_in'])) / 86400));
                $amount = intdiv(2 * (int) ($d['total'] ?? 0) + $nights, 2 * $nights);
            }
            if ($amount === 0) {
                continue;
            }
            $this->postCharge($folio, 'A', 'Room ' . app(RecordService::class)->titleOf('rooms', $d['room'] ?? null) . ' - night of ' . $day, 'room', $amount, $day, $by, $day);
            $posted++;
        }
        return $posted;
    }

    /* ------------------------------ closing and invoices ------------------------------ */

    /** @return array<int,Record> the invoices written */
    public function closeFolio(Record $folio, ?User $by = null): array
    {
        $this->mustBeOpen($folio);
        $res = Record::query()->where('register', 'reservations')->find($folio->data['reservation'] ?? '');
        if (!$res || ($res->data['status'] ?? '') !== 'checked_out') {
            $this->fail('Check the guest out first: a folio is closed after the stay.');
        }
        $t = $this->totals($folio);
        $open = array_filter($t['balance'], fn ($v) => $v !== 0);
        if ($open) {
            $this->fail('Window ' . implode(', ', array_keys($open)) . ' is not settled (' . implode(', ', array_map(fn ($w, $v) => $w . ': ' . $this->money($v), array_keys($open), $open)) . '). Take the payment or move the charges first.');
        }
        $today = $this->today($by);
        return DB::transaction(function () use ($folio, $res, $t, $today) {
            $out = [];
            foreach (self::WINDOWS as $w) {
                $lines = [];
                foreach ($this->charges($folio) as $c) {
                    if (($c->data['window'] ?? 'A') === $w) {
                        $lines[] = ['date' => $c->data['date'], 'description' => $c->data['description'], 'category' => $c->data['category'], 'amount' => (int) $c->data['amount']];
                    }
                }
                if (!$lines || $t['charges'][$w] === 0) {
                    continue;
                }
                $number = $this->number('invoices', 'I');
                $bill = ($w !== 'A' && !empty($res->data['corporate'])) ? app(RecordService::class)->titleOf('corporate_accounts', $res->data['corporate']) : (string) ($res->data['guest_name'] ?? '');
                $out[] = $this->make('invoices', (string) $folio->property_id, [
                    'number' => $number, 'folio' => (string) $folio->id, 'window' => $w, 'date' => $today, 'total' => $t['charges'][$w], 'credited' => 0,
                    'guest_name' => $bill, 'reservation_number' => (string) ($res->data['number'] ?? ''), 'lines' => $lines,
                ], $number . ' - ' . $bill);
            }
            $this->touch($folio, ['status' => 'closed', 'closed_on' => $today], 'folios', 'close');
            return $out;
        });
    }

    public function creditNote(Record $invoice, int $amount, string $reason, ?User $by = null): Record
    {
        $reason = trim($reason);
        if ($reason === '') {
            $this->fail('Write the reason for the credit note.');
        }
        if ($amount <= 0) {
            $this->fail('The amount must be more than zero.');
        }
        $left = (int) $invoice->data['total'] - (int) ($invoice->data['credited'] ?? 0);
        if ($amount > $left) {
            $this->fail('At most ' . $this->money($left) . ' is left to credit on this invoice.');
        }
        return DB::transaction(function () use ($invoice, $amount, $reason, $by) {
            $number = $this->number('credit_notes', 'C');
            $note = $this->make('credit_notes', (string) $invoice->property_id, [
                'number' => $number, 'invoice' => (string) $invoice->id, 'date' => $this->today($by), 'amount' => $amount, 'reason' => mb_substr($reason, 0, 190),
            ], $number . ' - ' . ($invoice->data['number'] ?? ''));
            $this->touch($invoice, ['credited' => (int) ($invoice->data['credited'] ?? 0) + $amount], 'invoices', 'credit');
            return $note;
        });
    }

    /* ------------------------------ deposits ------------------------------ */

    public function checkDeposit(array $clean, ?Record $ignore): void
    {
        if ($ignore && ($ignore->data['status'] ?? 'held') !== 'held') {
            throw ValidationException::withMessages(['amount' => 'This deposit is ' . ($ignore->data['status'] ?? '') . ': it cannot be changed.']);
        }
        if ($ignore === null || (string) ($clean['reservation'] ?? '') !== (string) ($ignore->data['reservation'] ?? '')) {
            $r = Record::query()->where('register', 'reservations')->find($clean['reservation'] ?? '');
            if (!$r || !in_array($r->data['status'] ?? '', ReservationService::HOLDING, true)) {
                throw ValidationException::withMessages(['reservation' => 'A deposit needs a reservation that is tentative, confirmed or in-house.']);
            }
        }
        if (Money::toMinor((string) ($clean['amount'] ?? '0'), app(RecordService::class)->currency()) <= 0) {
            throw ValidationException::withMessages(['amount' => 'The amount must be more than zero.']);
        }
    }

    public function prepareDeposit(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['status'] = 'held';
        }
        return $data;
    }

    public function applyDeposit(Record $dep, ?User $by = null): Record
    {
        if (($dep->data['status'] ?? '') !== 'held') {
            $this->fail('This deposit is ' . ($dep->data['status'] ?? '') . ': only a held deposit can be applied.');
        }
        $res = Record::query()->where('register', 'reservations')->find($dep->data['reservation'] ?? '');
        if (!$res || !in_array($res->data['status'] ?? '', ['confirmed', 'checked_in'], true)) {
            $this->fail('A deposit is applied while the reservation is confirmed or the guest is in-house.');
        }
        return DB::transaction(function () use ($dep, $res, $by) {
            $folio = $this->folioFor($res);
            $pay = $this->pay($folio, 'A', 'payment', 'deposit', (int) $dep->data['amount'], (string) ($dep->data['reference'] ?? ''), null, $by);
            $this->touch($dep, ['status' => 'applied', 'folio' => (string) $folio->id, 'applied_on' => $this->today($by)], 'deposits', 'apply');
            return $pay;
        });
    }

    public function refundDeposit(Record $dep, ?User $by = null): void
    {
        if (($dep->data['status'] ?? '') !== 'held') {
            $this->fail('This deposit is ' . ($dep->data['status'] ?? '') . ': only a held deposit can be refunded.');
        }
        $this->touch($dep, ['status' => 'refunded', 'refunded_on' => $this->today($by)], 'deposits', 'refund');
    }

    /* ------------------------------ statements ------------------------------ */

    /** Folios of the reservations linked to a corporate account or an agent: rows and the total still to collect. */
    public function statement(string $type, string $id): array
    {
        $field = $type === 'agent' ? 'agent' : 'corporate';
        $rows = [];
        $due = 0;
        foreach (Record::query()->where('register', 'reservations')->where('data->' . $field, $id)->orderByDesc('data->check_in')->limit(300)->get() as $r) {
            $f = $this->folioOf($r);
            $t = $f ? $this->totals($f) : null;
            $d = (array) $r->data;
            $rows[] = [
                'id' => (string) $r->id, 'number' => (string) ($d['number'] ?? ''), 'guest' => (string) ($d['guest_name'] ?? ''), 'in' => (string) ($d['check_in'] ?? ''),
                'out' => (string) ($d['check_out'] ?? ''), 'status' => (string) ($d['status'] ?? ''), 'folio' => $f ? (string) $f->id : null,
                'folio_status' => $f ? (string) ($f->data['status'] ?? '') : '-', 'charges' => $t['total'] ?? 0, 'paid' => $t['paid_total'] ?? 0, 'due' => $t['due'] ?? 0,
                'commission' => $field === 'agent' ? (int) ($d['commission'] ?? 0) : 0,
            ];
            $due += $t['due'] ?? 0;
        }
        return ['rows' => $rows, 'due' => $due, 'commission' => array_sum(array_column($rows, 'commission'))];
    }
}
