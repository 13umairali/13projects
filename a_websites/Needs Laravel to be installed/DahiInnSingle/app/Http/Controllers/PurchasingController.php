<?php
// Dahiinn P3.S5 ID-0008 LOCKED R2

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\PurchasingService;
use App\Services\RecordService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pages and buttons of Purchasing & Suppliers.
 * Deciding requests, approving orders and paying bills need "approve" (a purchasing manager). Everything else needs "add" or "edit".
 */
class PurchasingController extends Controller
{
    public function __construct(private PurchasingService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'purchasing', 'purchasing.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_purchasing', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function can(string $action): bool
    {
        return app(PermissionService::class)->can(Auth::user(), 'mod_purchasing', $action);
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    /** Runs $fn; on a refusal goes to $back with the message. */
    private function act(string $backRegister, string $id, string $ok, \Closure $fn)
    {
        $go = redirect()->route('records.show', ['register' => $backRegister, 'id' => $id]);
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', $ok);
    }

    /* ------------------------------ approvals ------------------------------ */

    public function approvals()
    {
        $this->gate('approvals', 'view');
        return view('purchasing.approvals', [
            'requests' => Record::query()->where('register', 'purchase_requests')->where('data->status', 'open')->orderBy('created_at')->get(),
            'orders' => Record::query()->where('register', 'purchase_orders')->where('data->status', 'submitted')->orderBy('created_at')->get(),
            'canApprove' => $this->can('approve'), 'currency' => $this->records->currency(),
            'names' => [
                'items' => Record::query()->where('register', 'inv_items')->pluck('title', 'id')->all(),
                'suppliers' => Record::query()->where('register', 'suppliers')->pluck('title', 'id')->all(),
            ],
        ]);
    }

    public function requestApprove(string $id)
    {
        $this->gate('purchase_requests', 'approve');
        $pr = $this->rec('purchase_requests', $id);
        return $this->act('purchase_requests', $id, 'The request is approved.', fn () => $this->svc->decideRequest($pr, true, null, Auth::user()));
    }

    public function requestReject(Request $r, string $id)
    {
        $this->gate('purchase_requests', 'approve');
        $pr = $this->rec('purchase_requests', $id);
        $reason = (string) $r->input('reason', '');
        return $this->act('purchase_requests', $id, 'The request is rejected.', fn () => $this->svc->decideRequest($pr, false, $reason, Auth::user()));
    }

    public function requestOrder(Request $r, string $id)
    {
        $this->gate('purchase_orders', 'add');
        $pr = $this->rec('purchase_requests', $id);
        $sup = Record::query()->where('register', 'suppliers')->find((string) $r->input('supplier', ''));
        if (!$sup || ($sup->data['active'] ?? true) === false) {
            return redirect()->route('records.show', ['register' => 'purchase_requests', 'id' => $id])->with('warn', 'Choose an active supplier.');
        }
        try {
            $po = $this->svc->requestToOrder($pr, $sup, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'purchase_requests', 'id' => $id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'purchase_orders', 'id' => $po->id])->with('ok', 'Draft order ' . $po->data['number'] . ' made from the request. Check the price, then send it for approval.');
    }

    /* ------------------------------ orders ------------------------------ */

    public function lineAdd(Request $r, string $id)
    {
        $this->gate('purchase_orders', 'edit');
        $in = $r->validate(['item' => 'required|string', 'quantity' => 'required|integer|min:1', 'price' => 'required|string|max:20']);
        $po = $this->rec('purchase_orders', $id);
        $item = Record::query()->where('register', 'inv_items')->find($in['item']);
        if (!$item) {
            return redirect()->route('records.show', ['register' => 'purchase_orders', 'id' => $id])->with('warn', 'Choose an item.');
        }
        if (!preg_match('/^\d{1,10}(\.\d{1,3})?$/', trim($in['price']))) {
            return redirect()->route('records.show', ['register' => 'purchase_orders', 'id' => $id])->with('warn', 'The price must be a number such as 12.50.');
        }
        $price = Money::toMinor(trim($in['price']), $this->records->currency());
        return $this->act('purchase_orders', $id, 'Line added.', fn () => $this->svc->addLine($po, $item, (int) $in['quantity'], $price, Auth::user()));
    }

    public function lineRemove(string $id)
    {
        $this->gate('purchase_orders', 'edit');
        $line = $this->rec('po_lines', $id);
        $po = (string) $line->data['po'];
        return $this->act('purchase_orders', $po, 'Line removed.', fn () => $this->svc->removeLine($line));
    }

    public function orderSubmit(string $id)
    {
        $this->gate('purchase_orders', 'edit');
        $po = $this->rec('purchase_orders', $id);
        return $this->act('purchase_orders', $id, 'Sent for approval.', fn () => $this->svc->submit($po));
    }

    public function orderApprove(string $id)
    {
        $this->gate('approvals', 'approve');
        $po = $this->rec('purchase_orders', $id);
        return $this->act('purchase_orders', $id, 'The order is approved. Goods can now be received on it.', fn () => $this->svc->approve($po, Auth::user()));
    }

    public function orderBack(string $id)
    {
        $this->gate('purchase_orders', 'edit');
        $po = $this->rec('purchase_orders', $id);
        return $this->act('purchase_orders', $id, 'The order is back to draft.', fn () => $this->svc->sendBack($po));
    }

    public function orderCancel(string $id)
    {
        $this->gate('purchase_orders', 'edit');
        $po = $this->rec('purchase_orders', $id);
        return $this->act('purchase_orders', $id, 'The order is cancelled.', fn () => $this->svc->cancel($po));
    }

    /* ------------------------------ returns to the supplier ------------------------------ */

    public function returns()
    {
        $this->gate('goods_receipt', 'view');
        return redirect(\App\Support\Registers::url('supplier_returns'));
    }

    public function returnPost(Request $r, string $id)
    {
        $this->gate('goods_receipt', 'approve');
        $in = $r->validate(['quantity' => 'required|integer|min:1|max:1000000', 'reason' => 'required|string', 'note' => 'nullable|string|max:190']);
        $line = $this->rec('po_lines', $id);
        $po = $this->rec('purchase_orders', (string) $line->data['po']);
        return $this->act('purchase_orders', (string) $po->id, 'The goods are returned to the supplier and the stock is reduced.', fn () => $this->svc->returnGoods($line, (int) $in['quantity'], (string) $in['reason'], $in['note'] ?? null, Auth::user()));
    }

    /* ------------------------------ goods receipt ------------------------------ */

    public function receipt(Request $r)
    {
        $this->gate('goods_receipt', 'view');
        $orders = Record::query()->where('register', 'purchase_orders')->whereIn('data->status', ['approved', 'partial'])->orderBy('created_at')->get();
        $po = $r->query('po') ? $orders->firstWhere('id', $r->query('po')) : null;
        $lines = [];
        if ($po) {
            foreach ($this->svc->lines($po) as $l) {
                $item = Record::query()->where('register', 'inv_items')->find($l->data['item']);
                $lines[] = ['line' => $l, 'item' => $item, 'left' => (int) $l->data['quantity'] - (int) ($l->data['received'] ?? 0)];
            }
        }
        return view('purchasing.receipt', [
            'orders' => $orders, 'po' => $po, 'lines' => $lines, 'canAdd' => $this->can('add'),
            'suppliers' => Record::query()->where('register', 'suppliers')->pluck('title', 'id')->all(),
        ]);
    }

    public function receiptPost(Request $r, string $id)
    {
        $this->gate('goods_receipt', 'add');
        $po = $this->rec('purchase_orders', $id);
        $r->validate(['qty' => 'nullable|array', 'batch' => 'nullable|array', 'expiry' => 'nullable|array', 'note' => 'nullable|string|max:120']);
        $batches = [];
        foreach ((array) $r->input('batch', []) as $k => $v) {
            $batches[(string) $k]['batch'] = (string) $v;
        }
        foreach ((array) $r->input('expiry', []) as $k => $v) {
            $batches[(string) $k]['expiry'] = $v !== '' ? (string) $v : null;
        }
        try {
            $rec = $this->svc->receive($po, (array) $r->input('qty', []), $batches, $r->input('note'), Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('purchasing.receipt', ['po' => $id])->withInput()->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'purchase_orders', 'id' => $id])->with('ok', 'Goods received (' . $rec->data['number'] . '). The stock is updated.');
    }

    /* ------------------------------ bills and payments ------------------------------ */

    public function billPay(Request $r, string $id)
    {
        $this->gate('supplier_payments', 'approve');
        $in = $r->validate(['amount' => 'required|string|max:20', 'method' => 'required|string', 'reference' => 'nullable|string|max:120']);
        $bill = $this->rec('supplier_bills', $id);
        if (!preg_match('/^\d{1,10}(\.\d{1,3})?$/', trim($in['amount']))) {
            return redirect()->route('records.show', ['register' => 'supplier_bills', 'id' => $id])->with('warn', 'The amount must be a number such as 125.50.');
        }
        $amount = Money::toMinor(trim($in['amount']), $this->records->currency());
        return $this->act('supplier_bills', $id, 'Payment recorded.', fn () => $this->svc->pay($bill, $amount, $in['method'], $in['reference'] ?? null, Auth::user()));
    }

    /* ------------------------------ supplier portal (management) ------------------------------ */

    public function portal()
    {
        $this->gate('supplier_portal', 'view');
        return view('purchasing.portal', ['suppliers' => Record::query()->where('register', 'suppliers')->orderBy('title')->get(), 'canEdit' => $this->can('edit')]);
    }

    public function portalOn(string $id)
    {
        $this->gate('supplier_portal', 'edit');
        $sup = $this->rec('suppliers', $id);
        $this->svc->portalOn($sup);
        return redirect()->route('purchasing.portal')->with('ok', 'The portal link of ' . $sup->title . ' is on. Send the link to the supplier. A new link stops the old one.');
    }

    public function portalOff(string $id)
    {
        $this->gate('supplier_portal', 'edit');
        $sup = $this->rec('suppliers', $id);
        $this->svc->portalOff($sup);
        return redirect()->route('purchasing.portal')->with('ok', 'The portal link of ' . $sup->title . ' is off.');
    }
}
