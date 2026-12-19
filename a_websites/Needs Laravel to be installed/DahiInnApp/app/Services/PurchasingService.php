<?php
// Dahiinn P3.S5 ID-0005 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Purchasing & Suppliers.
 *
 *  - Request (PR):  open -> approved or rejected (a supervisor decides) -> ordered (a draft order is made from it).
 *  - Order (PO):    draft -> submitted -> approved (a supervisor) -> partial -> received. A draft can be changed; once submitted it cannot.
 *                   An order can be sent back to draft or cancelled until goods have been received on it.
 *  - Goods receipt: only for an approved or partly received order. Cannot receive more than ordered. Every line received goes into the
 *                   stock of the order's store (Inventory & Stores, at the order price; batch items need batch and expiry).
 *  - Supplier bill: three-way match: a bill against an order cannot be more than the value of the goods received on it (minus other bills).
 *                   The same supplier bill number cannot be entered twice.
 *  - Payment:       cannot be more than what is still owed on the bill. A bill becomes partial, then paid.
 *  - Portal:        a private link per supplier (no login) that shows its approved orders and bills; the supplier may acknowledge an order.
 */
class PurchasingService
{
    public const SHOWN_TO_SUPPLIER = ['approved', 'partial', 'received'];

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

    private function make(string $register, ?string $propertyId, array $data, string $title): Record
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

    /** The program-made forms and lists cannot be typed into. */
    public function blockForm(array $clean, ?Record $ignore): void
    {
        throw ValidationException::withMessages(['property' => 'These records are made by the program (order lines, goods receipts, payments), not typed in here.']);
    }

    private function nextNumber(string $register, string $prefix): string
    {
        $max = 0;
        foreach (Record::query()->withTrashed()->where('register', $register)->get(['data']) as $r) {
            if (preg_match('/(\d+)$/', (string) ($r->data['number'] ?? ''), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return $prefix . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    /* ============================== purchase requests ============================== */

    public function checkRequest(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'open') !== 'open') {
            $this->bad('item', 'Only an open request can be changed.');
        }
        $item = Record::query()->where('register', 'inv_items')->find($clean['item'] ?? '');
        if (!$item || ($item->data['active'] ?? true) === false) {
            $this->bad('item', 'Choose an active item (Inventory & Stores > Items).');
        }
        if (!empty($clean['store'])) {
            $store = Record::query()->where('register', 'inv_stores')->find($clean['store']);
            if (!$store || (string) $store->property_id !== (string) $item->property_id) {
                $this->bad('store', 'The store must belong to the same hotel as the item.');
            }
        }
    }

    public function prepareRequest(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['number'] = $this->nextNumber('purchase_requests', 'PR');
            $data['status'] = 'open';
            $data['requested_by'] = (string) ($by->name ?? $by->user_code ?? '');
            if (empty($data['needed_by'])) {
                $data['needed_by'] = date('Y-m-d', strtotime($this->today($by) . ' +7 day'));
            }
        }
        return $data;
    }

    public function decideRequest(Record $pr, bool $approve, ?string $reason, User $by): void
    {
        if (($pr->data['status'] ?? '') !== 'open') {
            $this->fail('Only an open request can be decided.');
        }
        if (!$approve && trim((string) $reason) === '') {
            $this->fail('Write the reason for rejecting the request.');
        }
        $this->touch($pr, [
            'status' => $approve ? 'approved' : 'rejected', 'decided_by' => (string) ($by->name ?? $by->user_code ?? ''),
            'decided_on' => $this->today($by), 'decision_note' => mb_substr(trim((string) $reason), 0, 190),
        ], 'purchase_requests', $approve ? 'approved' : 'rejected');
    }

    /** Makes a draft order (one line) for an approved request. */
    public function requestToOrder(Record $pr, Record $supplier, User $by): Record
    {
        if (($pr->data['status'] ?? '') !== 'approved') {
            $this->fail('Only an approved request can become an order.');
        }
        $item = Record::query()->where('register', 'inv_items')->findOrFail($pr->data['item']);
        $store = Record::query()->where('register', 'inv_stores')->find($pr->data['store'] ?? '');
        if (!$store) {
            $this->fail('The request has no store to deliver to: edit the request first (it is approved, so ask for a new one) or make the order by hand.');
        }
        return DB::transaction(function () use ($pr, $supplier, $item, $store, $by) {
            $po = $this->createOrder($supplier, $store, $this->today($by), null, 'From request ' . ($pr->data['number'] ?? ''), $by);
            $this->addLine($po, $item, (int) $pr->data['quantity'], (int) ($item->data['cost'] ?? 0), $by);
            $this->touch($pr, ['status' => 'ordered', 'po' => (string) $po->id], 'purchase_requests', 'ordered');
            return $po->refresh();
        });
    }

    /* ============================== purchase orders ============================== */

    public function checkOrder(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'draft') !== 'draft') {
            $this->bad('supplier', 'Only a draft order can be changed. Send it back to draft first.');
        }
        $sup = Record::query()->where('register', 'suppliers')->find($clean['supplier'] ?? '');
        if (!$sup || ($sup->data['active'] ?? true) === false) {
            $this->bad('supplier', 'Choose an active supplier.');
        }
        $store = Record::query()->where('register', 'inv_stores')->find($clean['store'] ?? '');
        if (!$store || ($store->data['active'] ?? true) === false) {
            $this->bad('store', 'Choose an active store to deliver to.');
        }
        if (!empty($clean['expected_date']) && !empty($clean['order_date']) && $clean['expected_date'] < $clean['order_date']) {
            $this->bad('expected_date', 'The expected date cannot be before the order date.');
        }
    }

    public function prepareOrder(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['number'] = $this->nextNumber('purchase_orders', 'PO');
            $data['status'] = 'draft';
            $data['total'] = 0;
            if (empty($data['order_date'])) {
                $data['order_date'] = $this->today($by);
            }
        }
        return $data;
    }

    /** Used by "make order from request". */
    private function createOrder(Record $supplier, Record $store, string $date, ?string $expected, string $notes, User $by): Record
    {
        $number = $this->nextNumber('purchase_orders', 'PO');
        return $this->make('purchase_orders', (string) $store->property_id, [
            'number' => $number, 'supplier' => (string) $supplier->id, 'store' => (string) $store->id, 'order_date' => $date,
            'expected_date' => $expected, 'status' => 'draft', 'total' => 0, 'notes' => $notes,
        ], $number . ' - ' . $supplier->title);
    }

    /** @return array<int,Record> */
    public function lines(Record $po): array
    {
        return Record::query()->where('register', 'po_lines')->where('data->po', (string) $po->id)->orderBy('created_at')->get()->all();
    }

    public function total(Record $po): int
    {
        $sum = 0;
        foreach ($this->lines($po) as $l) {
            $sum += (int) $l->data['quantity'] * (int) $l->data['unit_price'];
        }
        return $sum;
    }

    /** Value of the goods received and kept (what was returned to the supplier is taken off). */
    public function receivedValue(Record $po): int
    {
        $sum = 0;
        foreach ($this->lines($po) as $l) {
            $sum += ((int) ($l->data['received'] ?? 0) - (int) ($l->data['returned'] ?? 0)) * (int) $l->data['unit_price'];
        }
        return $sum;
    }

    private function mustBeDraft(Record $po): void
    {
        if (($po->data['status'] ?? '') !== 'draft') {
            $this->fail('Only a draft order can be changed.');
        }
    }

    public function addLine(Record $po, Record $item, int $qty, int $unitPrice, ?User $by = null): Record
    {
        $this->mustBeDraft($po);
        if ($qty < 1 || $qty > StockService::MAX_QTY) {
            $this->fail('The quantity must be a whole number from 1 to ' . StockService::MAX_QTY . '.');
        }
        if ($unitPrice < 0) {
            $this->fail('The price cannot be negative.');
        }
        if (($item->data['active'] ?? true) === false) {
            $this->fail('The item ' . $item->title . ' is not active.');
        }
        if ((string) $item->property_id !== (string) $po->property_id) {
            $this->fail('The item belongs to another hotel than this order.');
        }
        foreach ($this->lines($po) as $l) {
            if ((string) $l->data['item'] === (string) $item->id) {
                $this->fail($item->title . ' is already on this order: remove the line first to change it.');
            }
        }
        $line = $this->make('po_lines', (string) $po->property_id, [
            'po' => (string) $po->id, 'item' => (string) $item->id, 'quantity' => $qty, 'unit_price' => $unitPrice, 'received' => 0,
        ], $po->data['number'] . ' - ' . $item->title);
        $this->touch($po, ['total' => $this->total($po)], 'purchase_orders', 'total');
        return $line;
    }

    public function removeLine(Record $line): void
    {
        $po = Record::query()->where('register', 'purchase_orders')->findOrFail($line->data['po']);
        $this->mustBeDraft($po);
        $line->delete();
        $this->touch($po, ['total' => $this->total($po)], 'purchase_orders', 'total');
    }

    public function submit(Record $po): void
    {
        $this->mustBeDraft($po);
        if (!$this->lines($po)) {
            $this->fail('Add at least one line before sending the order for approval.');
        }
        $this->touch($po, ['status' => 'submitted', 'total' => $this->total($po)], 'purchase_orders', 'submitted');
    }

    public function approve(Record $po, User $by): void
    {
        if (($po->data['status'] ?? '') !== 'submitted') {
            $this->fail('Only a submitted order can be approved.');
        }
        $this->touch($po, ['status' => 'approved', 'approved_by' => (string) ($by->name ?? $by->user_code ?? ''), 'approved_on' => $this->today($by)], 'purchase_orders', 'approved');
    }

    /** Back to draft so it can be corrected (before anything was received). */
    public function sendBack(Record $po): void
    {
        if (!in_array($po->data['status'] ?? '', ['submitted', 'approved'], true)) {
            $this->fail('Only a submitted or approved order can be sent back.');
        }
        if ($this->receivedValue($po) > 0) {
            $this->fail('Goods were already received on this order: it cannot be changed.');
        }
        $this->touch($po, ['status' => 'draft', 'approved_by' => null, 'approved_on' => null, 'ack_on' => null], 'purchase_orders', 'sent_back');
    }

    public function cancel(Record $po): void
    {
        if (!in_array($po->data['status'] ?? '', ['draft', 'submitted', 'approved'], true)) {
            $this->fail('This order cannot be cancelled (goods were received, or it is already closed).');
        }
        if ($this->receivedValue($po) > 0) {
            $this->fail('Goods were already received on this order: it cannot be cancelled.');
        }
        $this->touch($po, ['status' => 'cancelled'], 'purchase_orders', 'cancelled');
        $pr = Record::query()->where('register', 'purchase_requests')->where('data->po', (string) $po->id)->first();
        if ($pr && ($pr->data['status'] ?? '') === 'ordered') {
            $this->touch($pr, ['status' => 'approved', 'po' => null], 'purchase_requests', 'order_cancelled');
        }
    }

    /* ============================== goods receipt ============================== */

    /**
     * @param array<string,int|string> $qtys    line id => quantity received now
     * @param array<string,array>      $batches line id => ['batch' => ..., 'expiry' => ...]
     */
    public function receive(Record $po, array $qtys, array $batches, ?string $note, User $by): Record
    {
        if (!in_array($po->data['status'] ?? '', ['approved', 'partial'], true)) {
            $this->fail('Goods can be received only on an approved order.');
        }
        $store = Record::query()->where('register', 'inv_stores')->find($po->data['store'] ?? '');
        if (!$store) {
            $this->fail('The delivery store of this order does not exist.');
        }
        $stock = app(StockService::class);
        $units = 0;
        $count = 0;
        $rec = null;
        DB::transaction(function () use ($po, $qtys, $batches, $note, $by, $store, $stock, &$units, &$count, &$rec) {
            foreach ($this->lines($po) as $l) {
                $q = $qtys[(string) $l->id] ?? '';
                if ($q === '' || $q === null) {
                    continue;
                }
                if (!is_numeric($q) || (int) $q != $q || (int) $q < 0) {
                    $this->fail('The quantity received must be a whole number, 0 or more.');
                }
                $q = (int) $q;
                if ($q === 0) {
                    continue;
                }
                $left = (int) $l->data['quantity'] - (int) ($l->data['received'] ?? 0);
                $item = Record::query()->where('register', 'inv_items')->findOrFail($l->data['item']);
                if ($q > $left) {
                    $this->fail('Only ' . $left . ' of ' . $item->title . ' is still to come on this order (you wrote ' . $q . ').');
                }
                $b = $batches[(string) $l->id] ?? [];
                $stock->receive($item, $store, $q, (int) $l->data['unit_price'], $b['batch'] ?? null, $b['expiry'] ?? null, 'Order ' . $po->data['number'], $by);
                $this->touch($l, ['received' => (int) ($l->data['received'] ?? 0) + $q], 'po_lines', 'received');
                $units += $q;
                $count++;
            }
            if ($count === 0) {
                $this->fail('Write the quantity received for at least one line.');
            }
            $all = true;
            foreach ($this->lines($po->refresh()) as $l) {
                if ((int) ($l->data['received'] ?? 0) < (int) $l->data['quantity']) {
                    $all = false;
                }
            }
            $this->touch($po, ['status' => $all ? 'received' : 'partial'], 'purchase_orders', $all ? 'received' : 'partial');
            $number = $this->nextNumber('goods_receipts', 'GR');
            $rec = $this->make('goods_receipts', (string) $po->property_id, [
                'number' => $number, 'po' => (string) $po->id, 'date' => $this->today($by), 'units' => $units, 'lines' => $count,
                'received_by' => (string) ($by->name ?? $by->user_code ?? ''), 'delivery_note' => mb_substr(trim((string) $note), 0, 120),
            ], $number . ' - ' . $po->data['number']);
        });
        return $rec;
    }

    /* ============================== returns to the supplier ============================== */

    public const RETURN_REASONS = ['damaged', 'wrong_item', 'expired', 'other'];

    /**
     * Goods sent back to the supplier: they leave the stock of the delivery store and the value of the goods kept goes down.
     * Refused when the stock is no longer there, or when the bills already entered for the order would be more than the goods kept.
     */
    public function returnGoods(Record $line, int $qty, string $reason, ?string $note, User $by): Record
    {
        if (!in_array($reason, self::RETURN_REASONS, true)) {
            $this->fail('Choose the reason for the return.');
        }
        $po = Record::query()->where('register', 'purchase_orders')->find($line->data['po'] ?? '');
        if (!$po || !in_array($po->data['status'] ?? '', ['partial', 'received'], true)) {
            $this->fail('Goods can be returned only on an order that has received goods.');
        }
        $item = Record::query()->where('register', 'inv_items')->findOrFail($line->data['item']);
        $store = Record::query()->where('register', 'inv_stores')->find($po->data['store'] ?? '');
        if (!$store) {
            $this->fail('The delivery store of this order does not exist.');
        }
        $kept = (int) ($line->data['received'] ?? 0) - (int) ($line->data['returned'] ?? 0);
        if ($qty < 1 || $qty > $kept) {
            $this->fail('You can return from 1 to ' . $kept . ' of ' . $item->title . ' (what was received and not yet returned).');
        }
        $value = $qty * (int) $line->data['unit_price'];
        $billed = 0;
        foreach ($this->billsOf($po) as $b) {
            $billed += (int) ($b->data['amount'] ?? 0);
        }
        if ($this->receivedValue($po) - $value < $billed) {
            $this->fail('Bills of ' . Money::format($billed, $this->money()) . ' are already entered for ' . $po->data['number'] . ': this return would leave goods worth less than the bills. Lower the bill first.');
        }
        return DB::transaction(function () use ($line, $po, $item, $store, $qty, $reason, $note, $by, $value) {
            try {
                app(StockService::class)->issue($item, $store, $qty, 'Return to supplier ' . $po->data['number'], $by);
            } catch (\InvalidArgumentException $e) {
                $this->fail('The stock of ' . $item->title . ' in ' . $store->title . ' is not enough to return ' . $qty . '. ' . $e->getMessage());
            }
            $this->touch($line, ['returned' => (int) ($line->data['returned'] ?? 0) + $qty], 'po_lines', 'returned');
            $number = $this->nextNumber('supplier_returns', 'SR');
            return $this->make('supplier_returns', (string) $po->property_id, [
                'number' => $number, 'po' => (string) $po->id, 'supplier' => (string) $po->data['supplier'], 'item' => (string) $item->id, 'quantity' => $qty,
                'value' => $value, 'reason' => $reason, 'date' => $this->today($by), 'by' => (string) ($by->name ?? $by->user_code ?? ''),
                'note' => mb_substr(trim((string) $note), 0, 190),
            ], $number . ' - ' . $item->title . ' x ' . $qty);
        });
    }

    /** Value of the returns of the month (from the first day to today). */
    public function returnsValue(string $from, string $to): int
    {
        $sum = 0;
        foreach (Record::query()->where('register', 'supplier_returns')->where('data->date', '>=', $from)->where('data->date', '<=', $to)->get(['data']) as $r) {
            $sum += (int) ($r->data['value'] ?? 0);
        }
        return $sum;
    }

    /* ============================== supplier bills and payments ============================== */

    public function billsOf(Record $po): array
    {
        return Record::query()->where('register', 'supplier_bills')->where('data->po', (string) $po->id)->get()->all();
    }

    public function checkBill(array $clean, ?Record $existing): void
    {
        $cur = $this->money();
        $sup = Record::query()->where('register', 'suppliers')->find($clean['supplier'] ?? '');
        if (!$sup) {
            $this->bad('supplier', 'Choose the supplier.');
        }
        try {
            $amount = Money::toMinor((string) ($clean['amount'] ?? '0'), $cur);
        } catch (\InvalidArgumentException) {
            $this->bad('amount', 'Write a valid amount.');
        }
        if ($amount <= 0) {
            $this->bad('amount', 'The amount of a bill must be more than zero.');
        }
        if ($existing) {
            if ((int) ($existing->data['paid'] ?? 0) > $amount) {
                $this->bad('amount', 'The bill is already paid for more than this amount.');
            }
            if ((int) ($existing->data['paid'] ?? 0) > 0 && (string) ($existing->data['supplier'] ?? '') !== (string) $sup->id) {
                $this->bad('supplier', 'A bill with payments cannot change supplier.');
            }
        }
        $dup = false;
        $number = mb_strtolower(trim((string) ($clean['bill_number'] ?? '')));
        foreach (Record::query()->where('register', 'supplier_bills')->where('data->supplier', (string) $sup->id)->get(['id', 'data']) as $other) {
            if ((!$existing || $other->id !== $existing->id) && mb_strtolower(trim((string) ($other->data['bill_number'] ?? ''))) === $number) {
                $dup = true;
            }
        }
        if ($dup) {
            $this->bad('bill_number', 'This supplier bill number is already entered.');
        }
        if (!empty($clean['po'])) {
            $po = Record::query()->where('register', 'purchase_orders')->find($clean['po']);
            if (!$po || (string) ($po->data['supplier'] ?? '') !== (string) $sup->id) {
                $this->bad('po', 'The order does not belong to this supplier.');
            }
            $other = 0;
            foreach ($this->billsOf($po) as $b) {
                if (!$existing || $b->id !== $existing->id) {
                    $other += (int) ($b->data['amount'] ?? 0);
                }
            }
            $room = $this->receivedValue($po) - $other;
            if ($amount > $room) {
                $this->bad('amount', 'Three-way match: the goods received on ' . $po->data['number'] . ' allow a bill of at most ' . Money::format(max(0, $room), $cur) . '. Receive the goods first, or enter the bill without an order.');
            }
        }
    }

    public function prepareBill(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['paid'] = 0;
            $data['status'] = 'unpaid';
            if (empty($data['due_date'])) {
                $sup = Record::query()->where('register', 'suppliers')->find($data['supplier'] ?? '');
                $days = (int) ($sup->data['payment_terms_days'] ?? 30);
                $base = !empty($data['bill_date']) ? $data['bill_date'] : $this->today($by);
                $data['due_date'] = date('Y-m-d', strtotime($base . ' +' . $days . ' day'));
            }
        } else {
            $data['status'] = $this->billStatus((int) ($data['amount'] ?? $rec->data['amount'] ?? 0), (int) ($rec->data['paid'] ?? 0));
        }
        return $data;
    }

    private function billStatus(int $amount, int $paid): string
    {
        return $paid <= 0 ? 'unpaid' : ($paid >= $amount ? 'paid' : 'partial');
    }

    public function outstanding(Record $bill): int
    {
        return max(0, (int) ($bill->data['amount'] ?? 0) - (int) ($bill->data['paid'] ?? 0));
    }

    public function pay(Record $bill, int $amount, string $method, ?string $reference, User $by): Record
    {
        if (!in_array($method, ['cash', 'bank', 'card', 'cheque'], true)) {
            $this->fail('Choose how it was paid.');
        }
        if ($amount <= 0) {
            $this->fail('The payment must be more than zero.');
        }
        $left = $this->outstanding($bill);
        if ($amount > $left) {
            $this->fail('Only ' . Money::format($left, $this->money()) . ' is still owed on this bill.');
        }
        return DB::transaction(function () use ($bill, $amount, $method, $reference, $by) {
            $paid = (int) ($bill->data['paid'] ?? 0) + $amount;
            $rec = $this->make('supplier_payments', (string) $bill->property_id, [
                'bill' => (string) $bill->id, 'supplier' => (string) $bill->data['supplier'], 'date' => $this->today($by), 'amount' => $amount,
                'method' => $method, 'reference' => mb_substr(trim((string) $reference), 0, 120),
                'paid_by' => (string) ($by->name ?? $by->user_code ?? ''),
            ], ($bill->data['bill_number'] ?? '') . ' - ' . Money::format($amount, $this->money()));
            $this->touch($bill, ['paid' => $paid, 'status' => $this->billStatus((int) $bill->data['amount'], $paid)], 'supplier_bills', 'paid');
            return $rec;
        });
    }

    /** Unpaid money and the bills past their due date. */
    public function payables(?User $by = null): array
    {
        $today = $this->today($by);
        $owed = 0;
        $overdue = 0;
        foreach (Record::query()->where('register', 'supplier_bills')->get() as $b) {
            $left = $this->outstanding($b);
            if ($left > 0) {
                $owed += $left;
                if (!empty($b->data['due_date']) && $b->data['due_date'] < $today) {
                    $overdue++;
                }
            }
        }
        return ['owed' => $owed, 'overdue' => $overdue];
    }

    /* ============================== supplier portal ============================== */

    public function portalOn(Record $supplier): string
    {
        $token = Str::random(40);
        $this->touch($supplier, ['portal_token' => $token], 'suppliers', 'portal_on');
        return $token;
    }

    public function portalOff(Record $supplier): void
    {
        $this->touch($supplier, ['portal_token' => null], 'suppliers', 'portal_off');
    }

    /** What the public portal page needs. Runs without a signed-in user: the supplier is found by its private link only. */
    public function portalFor(string $token): ?array
    {
        if (strlen($token) < 30) {
            return null;
        }
        return app(TenantContext::class)->runUnrestricted(function () use ($token) {
            $sup = Record::query()->where('register', 'suppliers')->where('data->portal_token', $token)->first();
            if (!$sup || ($sup->data['active'] ?? true) === false) {
                return null;
            }
            $orders = Record::query()->where('register', 'purchase_orders')->where('hotel_account_id', $sup->hotel_account_id)
                ->where('data->supplier', (string) $sup->id)->whereIn('data->status', self::SHOWN_TO_SUPPLIER)->orderByDesc('created_at')->get();
            $items = Record::query()->where('register', 'inv_items')->where('hotel_account_id', $sup->hotel_account_id)->pluck('title', 'id')->all();
            $rows = [];
            foreach ($orders as $o) {
                $lines = Record::query()->where('register', 'po_lines')->where('data->po', (string) $o->id)->get();
                $rows[] = ['order' => $o, 'lines' => $lines];
            }
            $bills = Record::query()->where('register', 'supplier_bills')->where('hotel_account_id', $sup->hotel_account_id)
                ->where('data->supplier', (string) $sup->id)->orderByDesc('created_at')->get();
            return ['supplier' => $sup, 'orders' => $rows, 'items' => $items, 'bills' => $bills, 'currency' => $this->portalCurrency($sup)];
        });
    }

    private function portalCurrency(Record $sup): string
    {
        $row = DB::table('properties')->where('hotel_account_id', $sup->hotel_account_id)->whereNull('deleted_at')->orderBy('name')->first();
        return (string) ($row->currency_code ?? 'USD');
    }

    /** The supplier confirms it received the order. Only for an approved or partly received order of this supplier. */
    public function portalAcknowledge(string $token, string $orderId, ?string $note): bool
    {
        if (strlen($token) < 30) {
            return false;
        }
        return (bool) app(TenantContext::class)->runUnrestricted(function () use ($token, $orderId, $note) {
            $sup = Record::query()->where('register', 'suppliers')->where('data->portal_token', $token)->first();
            if (!$sup) {
                return false;
            }
            $po = Record::query()->where('register', 'purchase_orders')->where('hotel_account_id', $sup->hotel_account_id)->where('id', $orderId)
                ->where('data->supplier', (string) $sup->id)->whereIn('data->status', ['approved', 'partial'])->first();
            if (!$po) {
                return false;
            }
            $po->fill(['data' => array_merge((array) $po->data, ['ack_on' => date('Y-m-d H:i'), 'ack_note' => mb_substr(trim((string) $note), 0, 190)])])->save();
            return true;
        });
    }
}
