<?php
// Dahiinn P7.S2 ID-0005 LOCKED R3

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use App\Services\RevenueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Pages of Revenue Management (sub-phase 7.2): rate suggestions, forecast, competitor comparison. The rules are normal registers. */
class RevenueController extends Controller
{
    public function __construct(private RevenueService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'revenue', 'revenue.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_revenue', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function days(Request $r, int $default): int
    {
        $d = trim((string) $r->input('days', (string) $default));
        return ctype_digit($d) ? (int) $d : 0;
    }

    private function from(Request $r): string
    {
        $f = trim((string) $r->input('from', ''));
        return $f !== '' ? $f : app(FrontDeskService::class)->today(Auth::user());
    }

    private function types()
    {
        return Record::query()->where('register', 'room_types')->orderBy('title')->get();
    }

    public function strategy(Request $r)
    {
        $this->gate('rate_strategy', 'view');
        $from = $this->from($r);
        $days = $this->days($r, 14);
        $type = (string) $r->query('room_type', '');
        $plan = null;
        $error = null;
        try {
            $plan = $this->svc->strategy($type, $from, $days);
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
        return view('revenue.strategy', ['types' => $this->types(), 'type' => $type, 'from' => $from, 'days' => $days, 'plan' => $plan, 'error' => $error]);
    }

    public function apply(Request $r)
    {
        $this->gate('rate_strategy', 'edit');
        $in = $r->validate(['room_type' => 'required|string|max:40', 'from' => 'required|string|max:10', 'days' => 'required|string|max:4']);
        $back = redirect()->route('revenue.strategy', ['room_type' => $in['room_type'], 'from' => $in['from'], 'days' => $in['days']]);
        try {
            $n = $this->svc->applyStrategy($in['room_type'], $in['from'], ctype_digit($in['days']) ? (int) $in['days'] : 0, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $back->with('warn', $e->getMessage());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $back->with('warn', (string) collect($e->errors())->flatten()->first());
        }
        return $back->with('ok', $n === 0 ? 'Nothing to change: today\'s rates already match the rules.' : $n . ' one-day rate(s) written. See them at Rooms & Rates > Rates.');
    }

    public function forecast(Request $r)
    {
        $this->gate('forecast', 'view');
        $from = $this->from($r);
        $days = $this->days($r, 30);
        $data = null;
        $error = null;
        try {
            $data = $this->svc->forecast($from, $days);
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
        return view('revenue.forecast', ['from' => $from, 'days' => $days, 'data' => $data, 'error' => $error]);
    }

    public function compare(Request $r)
    {
        $this->gate('competitor_rates', 'view');
        $types = $this->types();
        $type = (string) $r->query('room_type', $types->first()->id ?? '');
        $from = $this->from($r);
        $days = $this->days($r, 14);
        $rows = null;
        $error = null;
        try {
            $rows = $type !== '' ? $this->svc->compare($type, $from, $days) : null;
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
        return view('revenue.compare', ['types' => $types, 'type' => $type, 'from' => $from, 'days' => $days, 'rows' => $rows, 'error' => $error]);
    }
}
