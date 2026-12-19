<?php
// Dahiinn P8.S10 ID-0006 LOCKED R2

namespace App\Http\Middleware;

use App\Services\DemoCloneService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

/**
 * Runs for every signed-in request. For a person inside a private copy of the demo hotel it
 *  - sends the person to a fresh copy when the 24 hours after the first edit are over,
 *  - switches off the few writes that make no sense in a demo (own password, plan and payments, network payouts),
 *  - starts the 24 hour clock at the first edit,
 *  - gives the pages the notice "DEMO HOTEL - reset to default after 24 hours".
 * For everybody else it does nothing at all (one small query).
 */
class DemoGuard
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (!$user || empty($user->hotel_account_id)) {
            return $next($request);
        }
        $svc = app(DemoCloneService::class);
        $row = $svc->forAccount((string) $user->hotel_account_id);
        if (!$row) {
            return $next($request);
        }

        $path = ltrim($request->path(), '/');
        $method = $request->method();

        if ($svc->isExpired($row) && !preg_match('#^(demo|logout)#', $path)) {
            return redirect()->route('demo.expired');
        }

        if (DemoCloneService::isBlocked($method, $path)) {
            return redirect()->back()->with('warn', 'This action is switched off in the demo hotel.');
        }

        if (DemoCloneService::isEdit($method, $path)) {
            $svc->markEdit($row);
            $row = $svc->forAccount((string) $user->hotel_account_id) ?: $row;
        } elseif ($request->session()->get('dahiinn.demo_seen', 0) < time() - 300) {
            $svc->touch((string) $row->id);
            $request->session()->put('dahiinn.demo_seen', time());
        }

        View::share('dahiinnDemo', [
            'hours' => $svc->resetHours(),
            'edited' => !empty($row->first_edit_at),
            'expires' => !empty($row->expires_at) ? date('d M Y H:i', strtotime((string) $row->expires_at)) : null,
        ]);

        return $next($request);
    }
}
