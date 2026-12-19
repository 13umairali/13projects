<?php
// Dahiinn P2.S3 ID-0009 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\GuestService;
use App\Services\PermissionService;
use App\Services\RecordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The two pages of Guests & CRM that are not plain lists: Blacklist / VIP and the loyalty balances. */
class GuestsController extends Controller
{
    public function __construct(private GuestService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'guests', 'guests.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_guests', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    public function flags()
    {
        $this->gate('blacklist_vip', 'view');
        $rows = [];
        foreach (Record::query()->where('register', 'guests')->whereIn('data->guest_status', ['vip', 'blacklisted'])->orderBy('title')->get() as $g) {
            $d = (array) $g->data;
            $rows[] = ['id' => (string) $g->id, 'name' => (string) $g->title, 'status' => (string) $d['guest_status'], 'reason' => (string) ($d['flag_reason'] ?? ''), 'on' => (string) ($d['flagged_on'] ?? '')];
        }
        $perm = app(PermissionService::class);
        return view('guests.flags', [
            'rows' => $rows,
            'guests' => $this->records->choices('guests'),
            'canEdit' => $perm->can(Auth::user(), 'mod_guests', 'edit'),
            'canBlacklist' => $perm->can(Auth::user(), 'mod_guests', 'approve'),
        ]);
    }

    public function flagSave(Request $r)
    {
        $this->gate('blacklist_vip', 'edit');
        $in = $r->validate(['guest' => 'required|string', 'status' => 'required|in:normal,vip,blacklisted', 'reason' => 'nullable|string|max:190']);
        $guest = Record::query()->where('register', 'guests')->find($in['guest']);
        if (!$guest) {
            return back()->withInput()->with('warn', 'Choose a guest.');
        }
        $current = (string) ($guest->data['guest_status'] ?? 'normal');
        // blacklisting a guest, or lifting a blacklist, is a manager's decision
        if (($in['status'] === 'blacklisted' || $current === 'blacklisted') && !app(PermissionService::class)->can(Auth::user(), 'mod_guests', 'approve')) {
            abort(403, 'Only a manager may blacklist a guest or lift a blacklist.');
        }
        try {
            $this->svc->setStatus($guest, $in['status'], $in['reason'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('warn', $e->getMessage());
        }
        return redirect()->route('guests.flags')->with('ok', '"' . $guest->title . '" is now ' . $in['status'] . '.');
    }

    public function loyalty()
    {
        $this->gate('loyalty', 'view');
        $rows = [];
        foreach (array_slice($this->svc->balances(), 0, 200, true) as $gid => $points) {
            $rows[] = ['id' => $gid, 'name' => $this->records->titleOf('guests', $gid), 'points' => $points, 'tier' => GuestService::tier($points)];
        }
        return view('guests.loyalty', ['rows' => $rows, 'tiers' => GuestService::TIERS]);
    }
}
