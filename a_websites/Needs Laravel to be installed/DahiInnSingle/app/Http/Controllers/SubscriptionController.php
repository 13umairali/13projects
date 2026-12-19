<?php
// Dahiinn P6.S3 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Services\SubscriptionService;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Subscription & Billing pages of a hotel account: plan, trial, invoices, payment methods, usage. */
class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $svc)
    {
    }

    private function gate(string $feature, string $action): string
    {
        $u = Auth::user();
        $acc = app(TenantContext::class)->accountId();
        if ($acc === null) {
            abort(403, 'Open a hotel workspace first.');
        }
        if (app(FeatureService::class)->denial($u, 'subscription', 'subscription.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($u, 'mod_subscription', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
        return (string) $acc;
    }

    private function back(string $route, callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            return redirect()->route($route)->with('warn', $e->getMessage())->withInput();
        }
        return redirect()->route($route)->with('ok', $ok);
    }

    public function plan()
    {
        $acc = $this->gate('plan', 'view');
        $a = $this->svc->account($acc);
        return view('subscription.plan', [
            'account' => $a, 'plan' => $this->svc->plan($a->plan_id ?? null), 'sub' => $this->svc->subscription($acc), 'state' => $this->svc->state($acc),
            'plans' => $this->svc->plans(), 'open' => $this->svc->openInvoice($acc),
        ]);
    }

    public function choose(Request $r)
    {
        $acc = $this->gate('plan', 'add');
        $in = $r->validate(['plan' => 'required|string|max:40']);
        return $this->back('subscription.plan', fn () => $this->svc->requestInvoice($acc, $in['plan'], (string) Auth::id()), 'The invoice is made. Pay it and the platform owner will confirm the payment.');
    }

    public function trial()
    {
        $acc = $this->gate('trial', 'view');
        $a = $this->svc->account($acc);
        return view('subscription.trial', ['state' => $this->svc->state($acc), 'sub' => $this->svc->subscription($acc), 'account' => $a]);
    }

    public function invoices()
    {
        $acc = $this->gate('invoices', 'view');
        return view('subscription.invoices', ['rows' => $this->svc->invoicesOf($acc), 'methods' => $this->svc->methodsOf($acc)]);
    }

    public function invoiceVoid(string $id)
    {
        $acc = $this->gate('invoices', 'edit');
        return $this->back('subscription.invoices', fn () => $this->svc->voidInvoice($id, $acc, (string) Auth::id()), 'The invoice is cancelled.');
    }

    public function methods()
    {
        $acc = $this->gate('payment_method', 'view');
        return view('subscription.methods', ['rows' => $this->svc->methodsOf($acc), 'kinds' => SubscriptionService::KINDS]);
    }

    public function methodStore(Request $r)
    {
        $acc = $this->gate('payment_method', 'add');
        $in = $r->validate(['kind' => 'required|string|max:20', 'label' => 'required|string|max:80', 'details' => 'nullable|string|max:190', 'is_default' => 'nullable']);
        return $this->back('subscription.methods', fn () => $this->svc->methodSave($acc, $in['kind'], $in['label'], $in['details'] ?? null, $r->boolean('is_default'), (string) Auth::id()), 'Saved.');
    }

    public function methodDelete(string $id)
    {
        $acc = $this->gate('payment_method', 'edit');
        return $this->back('subscription.methods', fn () => $this->svc->methodDelete($id, $acc), 'Removed.');
    }

    public function usage()
    {
        $acc = $this->gate('usage', 'view');
        return view('subscription.usage', ['rows' => $this->svc->usageRows($acc), 'plan' => $this->svc->plan($this->svc->account($acc)->plan_id ?? null)]);
    }
}
