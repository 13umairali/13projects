<?php
// Dahiinn P6.S3 ID-0007 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Platform Owner screens of Subscription & Billing: invoices (confirm payment, cancel) and subscriptions (extend a trial). */
class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $svc)
    {
    }

    private function run(callable $fn, string $route, string $ok)
    {
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            return redirect()->route($route)->with('warn', $e->getMessage())->withInput();
        }
        return redirect()->route($route)->with('ok', $ok);
    }

    public function invoices()
    {
        return view('platform.subscription.invoices', ['rows' => $this->svc->invoicesAll(100), 'names' => DB::table('hotel_accounts')->pluck('name', 'id')->all()]);
    }

    public function invoicePay(Request $r, string $id)
    {
        $in = $r->validate(['paid_on' => 'required|string|max:10', 'reference' => 'nullable|string|max:60']);
        return $this->run(fn () => $this->svc->markPaid($id, $in['paid_on'], $in['reference'] ?? null, (string) Auth::id()), 'platform.subscription.invoices', 'Payment confirmed: the plan is active and the referral shares are credited.');
    }

    public function invoiceVoid(string $id)
    {
        return $this->run(fn () => $this->svc->voidInvoice($id, null, (string) Auth::id()), 'platform.subscription.invoices', 'The invoice is cancelled.');
    }

    public function subscriptions()
    {
        $rows = [];
        foreach (DB::table('hotel_accounts as a')->leftJoin('plans as p', 'p.id', '=', 'a.plan_id')->whereNull('a.deleted_at')->orderBy('a.name')->get(['a.id', 'a.name', 'p.name as plan']) as $a) {
            $rows[] = ['id' => (string) $a->id, 'name' => (string) $a->name, 'plan' => (string) ($a->plan ?? ''), 'state' => $this->svc->state((string) $a->id)];
        }
        return view('platform.subscription.subscriptions', ['rows' => $rows]);
    }

    public function trialExtend(Request $r, string $id)
    {
        $in = $r->validate(['days' => 'required|string|max:4']);
        return $this->run(fn () => $this->svc->extendTrial($id, $in['days'], (string) Auth::id()), 'platform.subscription.subscriptions', 'The trial is extended.');
    }
}
