<?php
// Dahiinn P5.S3 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use App\Services\TransportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Buttons and the day board of Transport (sub-phase 5.3). The registers are the normal register pages. */
class TransportController extends Controller
{
    public function __construct(private TransportService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'transport', 'transport.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_transport', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    private function back(string $register, string $id, string $ok, \Closure $fn)
    {
        $go = redirect()->route('records.show', ['register' => $register, 'id' => $id]);
        try {
            $msg = $fn();
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', is_string($msg) && $msg !== '' ? $msg : $ok);
    }

    public function board(Request $r)
    {
        $this->gate('trips', 'view');
        $today = app(FrontDeskService::class)->today(Auth::user());
        $date = (string) $r->query('date', $today);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
            $date = $today;
        }
        return view('transport.board', ['date' => $date, 'trips' => $this->svc->board($date), 'warnings' => $this->svc->expiring()]);
    }

    public function tripDo(Request $r, string $id, string $do)
    {
        $this->gate('trips', $do === 'charge' ? 'approve' : 'edit');
        $in = $r->validate(['km' => 'nullable|string|max:8', 'price' => 'nullable|string|max:20', 'reason' => 'nullable|string|max:190']);
        $t = $this->rec('trips', $id);
        $u = Auth::user();
        $ok = ['start' => 'The trip has started.', 'complete' => 'The trip is completed.', 'cancel' => 'The trip is cancelled.', 'charge' => 'The trip is charged to the guest folio.'][$do];
        return $this->back('trips', $id, $ok, function () use ($do, $t, $in, $u) {
            return match ($do) {
                'start' => $this->svc->tripStart($t, $u),
                'complete' => $this->svc->tripComplete($t, $in['km'] ?? null, $in['price'] ?? null, $u),
                'cancel' => $this->svc->tripCancel($t, $in['reason'] ?? null, $u),
                default => $this->svc->tripCharge($t, $u) ? null : null,
            };
        });
    }

    public function pickupDo(Request $r, string $id, string $do)
    {
        $this->gate('airport_pickups', 'edit');
        $in = $r->validate(['rate' => 'nullable|string|max:40']);
        $p = $this->rec('airport_pickups', $id);
        $u = Auth::user();
        $ok = ['landed' => 'The flight has landed.', 'no_show' => 'Marked as no-show.', 'cancel' => 'The pickup is cancelled.', 'trip' => 'The trip is made. Choose a vehicle and a driver on it.'][$do];
        if ($do === 'trip') {
            $this->gate('trips', 'add');
            $go = redirect()->route('records.show', ['register' => 'airport_pickups', 'id' => $id]);
            try {
                $t = $this->svc->pickupMakeTrip($p, $in['rate'] ?? null, $u);
            } catch (\InvalidArgumentException $e) {
                return $go->with('warn', $e->getMessage());
            }
            return redirect()->route('records.show', ['register' => 'trips', 'id' => $t->id])->with('ok', $ok);
        }
        return $this->back('airport_pickups', $id, $ok, function () use ($do, $p, $u) {
            return match ($do) {
                'landed' => $this->svc->pickupLanded($p, $u),
                'no_show' => $this->svc->pickupClose($p, 'no_show', $u),
                default => $this->svc->pickupClose($p, 'cancelled', $u),
            };
        });
    }
}
