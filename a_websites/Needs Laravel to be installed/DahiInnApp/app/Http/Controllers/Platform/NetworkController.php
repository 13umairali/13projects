<?php
// Dahiinn P6.S2 ID-0007 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\NetworkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Platform Owner screens of Network & Referrals: payments, referrers, payouts, tasks. */
class NetworkController extends Controller
{
    public function __construct(private NetworkService $svc)
    {
    }

    private function accounts()
    {
        return DB::table('hotel_accounts')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'status', 'referral_code', 'referred_by_account_id', 'partner_network_id']);
    }

    private function names(string $table): array
    {
        return DB::table($table)->pluck('name', 'id')->all();
    }

    private function run(callable $fn, string $route, string $ok, array $params = [])
    {
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            return redirect()->route($route, $params)->with('warn', $e->getMessage())->withInput();
        }
        return redirect()->route($route, $params)->with('ok', $ok);
    }

    public function payments()
    {
        $rows = DB::table('subscription_payments')->orderByDesc('paid_on')->orderByDesc('created_at')->limit(100)->get();
        return view('platform.network.payments', ['rows' => $rows, 'accounts' => $this->accounts(), 'names' => $this->names('hotel_accounts'), 'referral' => $this->svc->referralPercent(), 'network' => $this->svc->networkPercent()]);
    }

    public function paymentStore(Request $r)
    {
        $in = $r->validate(['account' => 'required|string|max:40', 'amount' => 'required|string|max:20', 'currency' => 'required|string|max:3', 'paid_on' => 'required|string|max:10', 'reference' => 'nullable|string|max:60', 'note' => 'nullable|string|max:190']);
        return $this->run(function () use ($in) {
            $this->svc->recordPayment($in['account'], $in['amount'], $in['currency'], $in['paid_on'], $in['reference'] ?? null, $in['note'] ?? null, (string) Auth::id());
        }, 'platform.network.payments', 'The payment is recorded and the earnings are credited.');
    }

    public function referrals()
    {
        $rows = $this->accounts();
        foreach ($rows as $a) {
            $a->code = $this->svc->referralCode((string) $a->id);
        }
        return view('platform.network.referrals', ['rows' => $rows, 'names' => $this->names('hotel_accounts'), 'networks' => $this->names('partner_networks')]);
    }

    public function referralSet(Request $r, string $id)
    {
        $in = $r->validate(['referrer_code' => 'nullable|string|max:20', 'network_code' => 'nullable|string|max:20']);
        return $this->run(function () use ($id, $in) {
            $this->svc->setReferrer($id, $in['referrer_code'] ?? '');
            $this->svc->setNetwork($id, $in['network_code'] ?? '');
        }, 'platform.network.referrals', 'Saved.');
    }

    public function payouts()
    {
        $rows = DB::table('payout_requests')->orderByRaw("status = 'requested' desc")->orderByDesc('requested_at')->limit(100)->get();
        return view('platform.network.payouts', ['rows' => $rows, 'accounts' => $this->names('hotel_accounts'), 'networks' => $this->names('partner_networks'), 'svc' => $this->svc]);
    }

    public function payoutDo(Request $r, string $id, string $do)
    {
        $in = $r->validate(['note' => 'nullable|string|max:190']);
        return $this->run(function () use ($id, $do, $in) {
            $do === 'pay' ? $this->svc->payoutPay($id, $in['note'] ?? null, (string) Auth::id()) : $this->svc->payoutReject($id, $in['note'] ?? null, (string) Auth::id());
        }, 'platform.network.payouts', $do === 'pay' ? 'Marked as paid: the wallet is debited.' : 'The request is rejected.');
    }

    public function tasks()
    {
        return view('platform.network.tasks', [
            'tasks' => DB::table('network_tasks')->orderByDesc('is_active')->orderBy('title')->get(),
            'awards' => DB::table('task_awards as a')->join('network_tasks as t', 't.id', '=', 'a.task_id')->join('hotel_accounts as h', 'h.id', '=', 'a.hotel_account_id')->orderByDesc('a.created_at')->limit(50)->get(['t.title as task', 'h.name as hotel', 'a.points', 'a.awarded_on']),
            'accounts' => $this->accounts(),
        ]);
    }

    public function taskStore(Request $r)
    {
        $in = $r->validate(['code' => 'required|string|max:40', 'title' => 'required|string|max:150', 'points' => 'required|string|max:6', 'description' => 'nullable|string|max:300']);
        return $this->run(fn () => $this->svc->taskSave($in['code'], $in['title'], $in['points'], $in['description'] ?? null), 'platform.network.tasks', 'The task is saved.');
    }

    public function taskToggle(string $id)
    {
        return $this->run(fn () => $this->svc->taskToggle($id), 'platform.network.tasks', 'Done.');
    }

    public function taskAward(Request $r)
    {
        $in = $r->validate(['task' => 'required|string|max:40', 'account' => 'required|string|max:40', 'note' => 'nullable|string|max:190']);
        return $this->run(fn () => $this->svc->taskAward($in['task'], $in['account'], $in['note'] ?? null, (string) Auth::id()), 'platform.network.tasks', 'The points are awarded.');
    }
}
