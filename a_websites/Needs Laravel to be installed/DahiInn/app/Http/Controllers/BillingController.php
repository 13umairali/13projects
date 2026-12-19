<?php
// Dahiinn P2.S5 ID-0007 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\BillingService;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The actions of Billing and Folio: open a folio, post a charge, take a payment or refund, move or void a charge, close the folio,
 * apply or refund a deposit, write a credit note, the windows overview and the corporate / agent statements.
 * Charges, payments, moves and closing need "edit" (the front desk agent has it); refunds and credit notes need "approve" (a manager).
 */
class BillingController extends Controller
{
    public function __construct(private BillingService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'billing', 'billing.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_billing', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function folio(string $id): Record
    {
        return Record::query()->where('register', 'folios')->findOrFail($id);
    }

    private function show(Record $folio)
    {
        return redirect()->route('records.show', ['register' => 'folios', 'id' => $folio->id]);
    }

    /** "12.50" to minor units, or null when it is not a valid amount. */
    private function minor(string $text): ?int
    {
        if (!preg_match('/^-?\d{1,10}(\.\d{1,3})?$/', trim($text))) {
            return null;
        }
        return Money::toMinor(trim($text), $this->records->currency());
    }

    public function open(string $id)
    {
        $this->gate('guest_folios', 'edit');
        $res = Record::query()->where('register', 'reservations')->findOrFail($id);
        return $this->show($this->svc->folioFor($res));
    }

    private function run(Record $folio, callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            return $this->show($folio)->with('warn', $e->getMessage());
        }
        return $this->show($folio)->with('ok', $ok);
    }

    public function charge(Request $r, string $id)
    {
        $this->gate('guest_folios', 'add');
        $folio = $this->folio($id);
        $in = $r->validate(['window' => 'required|in:A,B,C,D', 'description' => 'required|string|max:190', 'category' => 'required|string', 'amount' => 'required|string', 'date' => 'nullable|date_format:Y-m-d']);
        $amount = $this->minor($in['amount']);
        if ($amount === null) {
            return $this->show($folio)->with('warn', 'Write the amount like 25.00.');
        }
        return $this->run($folio, fn () => $this->svc->postCharge($folio, $in['window'], $in['description'], $in['category'], $amount, $in['date'] ?? null, Auth::user()), 'The charge is posted.');
    }

    public function payment(Request $r, string $id)
    {
        $in = $r->validate(['window' => 'required|in:A,B,C,D', 'kind' => 'required|in:payment,refund', 'method' => 'required|string', 'amount' => 'required|string', 'reference' => 'nullable|string|max:190', 'date' => 'nullable|date_format:Y-m-d']);
        $this->gate('payments', $in['kind'] === 'refund' ? 'approve' : 'add');
        $folio = $this->folio($id);
        $amount = $this->minor($in['amount']);
        if ($amount === null) {
            return $this->show($folio)->with('warn', 'Write the amount like 25.00.');
        }
        return $this->run($folio, fn () => $this->svc->pay($folio, $in['window'], $in['kind'], $in['method'], $amount, (string) ($in['reference'] ?? ''), $in['date'] ?? null, Auth::user()),
            $in['kind'] === 'refund' ? 'The refund is recorded.' : 'The payment is recorded.');
    }

    public function move(Request $r, string $id, string $cid)
    {
        $this->gate('split_windows', 'edit');
        $folio = $this->folio($id);
        $in = $r->validate(['window' => 'required|in:A,B,C,D']);
        $charge = Record::query()->where('register', 'folio_charges')->findOrFail($cid);
        return $this->run($folio, fn () => $this->svc->moveCharge($folio, $charge, $in['window']), 'The charge is moved to window ' . $in['window'] . '.');
    }

    public function void(Request $r, string $id, string $cid)
    {
        $this->gate('guest_folios', 'edit');
        $folio = $this->folio($id);
        $in = $r->validate(['reason' => 'required|string|max:190']);
        $charge = Record::query()->where('register', 'folio_charges')->findOrFail($cid);
        return $this->run($folio, fn () => $this->svc->voidCharge($folio, $charge, $in['reason']), 'The charge is voided.');
    }

    public function close(string $id)
    {
        $this->gate('invoices', 'edit');
        $folio = $this->folio($id);
        try {
            $inv = $this->svc->closeFolio($folio, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $this->show($folio)->with('warn', $e->getMessage());
        }
        return $this->show($folio->refresh())->with('ok', 'The folio is closed. Invoices written: ' . count($inv) . '.');
    }

    public function depositApply(string $id)
    {
        $this->gate('deposits', 'edit');
        $dep = Record::query()->where('register', 'deposits')->findOrFail($id);
        try {
            $this->svc->applyDeposit($dep, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'deposits', 'id' => $dep->id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'deposits', 'id' => $dep->id])->with('ok', 'The deposit is now a payment on the guest folio.');
    }

    public function depositRefund(string $id)
    {
        $this->gate('deposits', 'approve');
        $dep = Record::query()->where('register', 'deposits')->findOrFail($id);
        try {
            $this->svc->refundDeposit($dep, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'deposits', 'id' => $dep->id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'deposits', 'id' => $dep->id])->with('ok', 'The deposit is marked as refunded.');
    }

    public function creditNote(Request $r, string $id)
    {
        $this->gate('credit_notes', 'approve');
        $inv = Record::query()->where('register', 'invoices')->findOrFail($id);
        $in = $r->validate(['amount' => 'required|string', 'reason' => 'required|string|max:190']);
        $amount = $this->minor($in['amount']);
        $back = redirect()->route('records.show', ['register' => 'invoices', 'id' => $inv->id]);
        if ($amount === null) {
            return $back->with('warn', 'Write the amount like 25.00.');
        }
        try {
            $this->svc->creditNote($inv, $amount, $in['reason'], Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $back->with('warn', $e->getMessage());
        }
        return $back->with('ok', 'The credit note is written.');
    }

    public function windows()
    {
        $this->gate('split_windows', 'view');
        $rows = [];
        foreach (Record::query()->where('register', 'folios')->where('data->status', 'open')->orderBy('title')->limit(300)->get() as $f) {
            $t = $this->svc->totals($f);
            $rows[] = ['id' => (string) $f->id, 'title' => (string) $f->title, 'balance' => $t['balance'], 'due' => $t['due']];
        }
        return view('billing.windows', ['rows' => $rows, 'currency' => $this->records->currency()]);
    }

    public function statements(Request $r)
    {
        $this->gate('corporate_agent_statements', 'view');
        $type = $r->query('type') === 'agent' ? 'agent' : 'corporate';
        $account = (string) $r->query('account', '');
        $data = $account !== '' ? $this->svc->statement($type, $account) : null;
        return view('billing.statements', [
            'type' => $type, 'account' => $account, 'data' => $data, 'currency' => $this->records->currency(),
            'choices' => $this->records->choices($type === 'agent' ? 'agents' : 'corporate_accounts'),
            'name' => $account !== '' ? $this->records->titleOf($type === 'agent' ? 'agents' : 'corporate_accounts', $account) : '',
        ]);
    }
}
