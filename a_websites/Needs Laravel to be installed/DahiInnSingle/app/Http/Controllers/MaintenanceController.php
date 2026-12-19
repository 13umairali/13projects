<?php
// Dahiinn P5.S4 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\MaintenanceService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Buttons and pages of Maintenance & Assets (sub-phase 5.4). The registers are the normal register pages. */
class MaintenanceController extends Controller
{
    public function __construct(private MaintenanceService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'maintenance', 'maintenance.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_maintenance', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    public function due()
    {
        $this->gate('preventive_schedule', 'view');
        $today = app(FrontDeskService::class)->today(Auth::user());
        return view('maintenance.due', ['today' => $today, 'rows' => $this->svc->dueList($today, 7)]);
    }

    public function dueMake()
    {
        $this->gate('preventive_schedule', 'edit');
        try {
            $n = $this->svc->makeAllDue(Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('maintenance.due')->with('warn', $e->getMessage());
        }
        return redirect()->route('maintenance.due')->with('ok', $n === 0 ? 'Nothing to make: every due job already has a work order.' : $n . ' work order(s) made.');
    }

    public function warranty()
    {
        $this->gate('warranty', 'view');
        $today = app(FrontDeskService::class)->today(Auth::user());
        $orders = Record::query()->where('register', 'work_orders')->where('data->warranty', 'yes')->whereIn('data->status', MaintenanceService::OPEN)->get();
        return view('maintenance.warranty', ['today' => $today, 'rows' => $this->svc->warrantyList($today), 'orders' => $orders]);
    }

    public function orderDo(Request $r, string $id, string $do)
    {
        $this->gate('work_orders', 'edit');
        $in = $r->validate(['note' => 'nullable|string|max:500', 'cost' => 'nullable|string|max:20']);
        $w = $this->rec('work_orders', $id);
        $u = Auth::user();
        $go = redirect()->route('records.show', ['register' => 'work_orders', 'id' => $id]);
        try {
            match ($do) {
                'start' => $this->svc->woStart($w, $u),
                'hold' => $this->svc->woHold($w, $in['note'] ?? null, $u),
                'complete' => $this->svc->woComplete($w, $in['note'] ?? null, $in['cost'] ?? null, $u),
                default => $this->svc->woCancel($w, $in['note'] ?? null, $u),
            };
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', ['start' => 'The work has started.', 'hold' => 'The work order is on hold.', 'complete' => 'The work order is completed.', 'cancel' => 'The work order is cancelled.'][$do]);
    }

    public function scheduleMake(string $id)
    {
        $this->gate('preventive_schedule', 'edit');
        $s = $this->rec('pm_schedules', $id);
        try {
            $w = $this->svc->scheduleMake($s, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'pm_schedules', 'id' => $id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'work_orders', 'id' => $w->id])->with('ok', 'The work order is made.');
    }
}
