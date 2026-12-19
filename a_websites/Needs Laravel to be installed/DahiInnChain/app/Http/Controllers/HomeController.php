<?php
// Dahiinn P1.S3 ID-0024 LOCKED R8

namespace App\Http\Controllers;

use App\Models\HotelAccount;
use App\Models\Property;
use App\Services\FeatureService;
use App\Services\PlanLimitService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The signed-in start page: the grid of module tiles (6 columns, alphabetical in the person's language) and the property switcher. */
class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $ctx = app(TenantContext::class);

        if ($user->isPlatformOwner() && !$ctx->isWorkspace()) {
            return redirect()->route('platform.dashboard');
        }

        $account = $ctx->accountId() ? HotelAccount::query()->with('plan')->find($ctx->accountId()) : null;
        $properties = Property::query()->orderBy('name')->get();

        $usage = null;
        $limits = null;
        if ($account) {
            $svc = app(PlanLimitService::class);
            $usage = $svc->usage((string) $account->id);
            $limits = $svc->limits((string) $account->id);
        }

        // Only sections that are ticked in Settings, allowed by the plan and allowed for this role are built at all,
        // so the grid has no holes: the other tiles simply move up. The same list feeds the side menu of the web view.
        $tiles = \App\Support\Nav::tree($user);

        return view('app.home', compact('account', 'properties', 'usage', 'limits', 'tiles'));
    }

    /** Property switcher. The choice is checked against the allowed properties and kept in the session. */
    public function switchProperty(Request $request)
    {
        $value = (string) $request->input('property', 'all');
        if ($value === '') {
            $value = 'all';
        }

        $ctx = app(TenantContext::class);
        if (!$ctx->switchProperty($value)) {
            abort(403, 'You cannot use that property.');
        }

        $request->session()->put('dahiinn.property', $value);
        return back();
    }
}
