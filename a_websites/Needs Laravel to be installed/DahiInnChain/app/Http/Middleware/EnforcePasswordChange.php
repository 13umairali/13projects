<?php
// Dahiinn P1.S2 ID-0015 LOCKED R1

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A person whose password was set by somebody else (new staff, reset) can use nothing but the
 * "Change password" page and Logout until he has chosen his own password.
 */
class EnforcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user && $user->must_change_password && !$request->routeIs('account.password', 'account.password.update', 'logout')) {
            return redirect()->route('account.password')->with('warn', 'Please choose your own password before you continue.');
        }
        return $next($request);
    }
}
