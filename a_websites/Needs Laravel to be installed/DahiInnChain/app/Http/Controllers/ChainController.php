<?php
// Dahiinn P7.S5 ID-0005 LOCKED R2

namespace App\Http\Controllers;

use App\Services\ChainService;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Chain Dashboard and Property Comparison (sub-phase 7.5). Regions and Transfers are normal register pages. */
class ChainController extends Controller
{
    public function __construct(private ChainService $svc)
    {
    }

    private function gate(string $feature): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'chain', 'chain.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'properties', 'view')) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    public function dashboard(Request $r)
    {
        $this->gate('chain_dashboard');
        $day = trim((string) $r->query('day', ''));
        if ($day === '') {
            $day = app(FrontDeskService::class)->today(Auth::user());
        }
        $data = null;
        $error = null;
        try {
            $data = $this->svc->snapshot($day, $day);
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
        return view('chain.dashboard', ['day' => $day, 'data' => $data, 'error' => $error, 'cur' => app(\App\Services\RecordService::class)->currency()]);
    }

    public function compare(Request $r)
    {
        $this->gate('property_comparison');
        $to = trim((string) $r->query('to', ''));
        $from = trim((string) $r->query('from', ''));
        $to = $to !== '' ? $to : now()->utc()->format('Y-m-d');
        $from = $from !== '' ? $from : now()->utc()->modify('-29 days')->format('Y-m-d');
        $data = null;
        $error = null;
        try {
            $data = $this->svc->snapshot($from, $to);
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
        return view('chain.compare', ['from' => $from, 'to' => $to, 'data' => $data, 'error' => $error, 'cur' => app(\App\Services\RecordService::class)->currency()]);
    }
}
