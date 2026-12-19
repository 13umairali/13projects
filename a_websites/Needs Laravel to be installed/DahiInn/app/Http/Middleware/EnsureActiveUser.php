<?php
// Dahiinn P1.S1 ID-0035 LOCKED R1

namespace App\Http\Middleware;

use App\Services\StatusService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs the user out at once if the user, the property, the hotel account or the network is no longer active. */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user) {
            $reason = app(StatusService::class)->loginBlockReason($user);
            if ($reason !== null) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('login_error', $reason);
            }
        }
        return $next($request);
    }
}
