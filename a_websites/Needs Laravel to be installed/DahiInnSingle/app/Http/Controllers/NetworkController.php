<?php
// Dahiinn P6.S2 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Services\FeatureService;
use App\Services\NetworkService;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pages of Network & Referrals for a hotel owner (his own link, hotels, earnings, wallet, payouts, points)
 * and for a Network Admin (his network's hotels, earnings, wallet, payouts). Every query names the owner.
 */
class NetworkController extends Controller
{
    public function __construct(private NetworkService $svc)
    {
    }

    /** @return array{0:string,1:string} [type, owner id] */
    private function viewer(): array
    {
        $u = Auth::user();
        $acc = app(TenantContext::class)->accountId();
        if ($acc !== null) {
            return ['account', (string) $acc];
        }
        if (($u->scope ?? '') === 'network' && !empty($u->partner_network_id)) {
            return ['network', (string) $u->partner_network_id];
        }
        abort(403, 'Open a hotel workspace first.');
    }

    private function gate(string $feature, string $action): array
    {
        $u = Auth::user();
        [$type, $id] = $this->viewer();
        if ($type === 'account') {
            if (app(FeatureService::class)->denial($u, 'network', 'network.' . $feature) !== null) {
                abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
            }
            if (!app(PermissionService::class)->can($u, 'mod_network', $action)) {
                abort(403, 'You do not have permission for this action.');
            }
        }
        return [$type, $id];
    }

    private function name(string $type, string $id): string
    {
        $o = $type === 'account' ? $this->svc->account($id) : $this->svc->network($id);
        return (string) ($o->name ?? '');
    }

    public function links()
    {
        [$type, $id] = $this->gate('invitation_links', 'view');
        $code = $type === 'account' ? $this->svc->referralCode($id) : $this->svc->inviteCode($id);
        return view('network.links', [
            'type' => $type, 'owner' => $this->name($type, $id), 'code' => $code,
            'link' => $this->svc->link($code, $type === 'account' ? 'ref' : 'net'),
            'percent' => $type === 'account' ? $this->svc->referralPercent() : $this->svc->networkPercent(),
            'count' => count($this->svc->hotelsOf($type, $id)),
        ]);
    }

    public function tasks()
    {
        [$type, $id] = $this->gate('tasks_points', 'view');
        if ($type !== 'account') {
            return redirect()->route('network.links')->with('warn', 'Tasks and points are for hotels, not for a Network Admin.');
        }
        return view('network.tasks', ['tasks' => $this->svc->tasksFor($id), 'points' => $this->svc->points($id), 'owner' => $this->name($type, $id)]);
    }

    public function hotels()
    {
        [$type, $id] = $this->gate('my_hotels', 'view');
        return view('network.hotels', ['type' => $type, 'rows' => $this->svc->hotelsOf($type, $id), 'owner' => $this->name($type, $id)]);
    }

    public function earnings()
    {
        [$type, $id] = $this->gate('network_earnings', 'view');
        $kind = $type === 'account' ? 'referral' : 'network';
        $entries = array_values(array_filter($this->svc->ledger($type, $id, 200), fn ($e) => $e->kind === $kind));
        return view('network.earnings', ['type' => $type, 'rows' => $this->svc->hotelsOf($type, $id), 'entries' => $entries, 'percent' => $type === 'account' ? $this->svc->referralPercent() : $this->svc->networkPercent()]);
    }

    public function wallet()
    {
        [$type, $id] = $this->gate('wallet', 'view');
        $bal = [];
        foreach ($this->svc->balances($type, $id) as $cur => $minor) {
            $bal[$cur] = ['balance' => $minor, 'reserved' => $this->svc->reserved($type, $id, $cur), 'available' => $this->svc->available($type, $id, $cur)];
        }
        return view('network.wallet', ['type' => $type, 'bal' => $bal, 'entries' => $this->svc->ledger($type, $id, 100)]);
    }

    public function payouts()
    {
        [$type, $id] = $this->gate('payouts', 'view');
        return view('network.payouts', ['balances' => $this->svc->balances($type, $id), 'rows' => $this->svc->payoutsOf($type, $id), 'svc' => $this->svc, 'type' => $type, 'id' => $id]);
    }

    public function payoutRequest(Request $r)
    {
        [$type, $id] = $this->gate('payouts', 'add');
        $in = $r->validate(['amount' => 'required|string|max:20', 'currency' => 'required|string|max:3', 'method' => 'required|string|max:190']);
        try {
            $this->svc->requestPayout($type, $id, $in['amount'], $in['currency'], $in['method'], (string) Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('network.payouts')->with('warn', $e->getMessage())->withInput();
        }
        return redirect()->route('network.payouts')->with('ok', 'The payout request is sent. The platform owner will pay it or answer.');
    }

    public function payoutCancel(string $id)
    {
        [$type, $owner] = $this->gate('payouts', 'edit');
        try {
            $this->svc->payoutCancel($id, $type, $owner, (string) Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('network.payouts')->with('warn', $e->getMessage());
        }
        return redirect()->route('network.payouts')->with('ok', 'The request is cancelled.');
    }
}
