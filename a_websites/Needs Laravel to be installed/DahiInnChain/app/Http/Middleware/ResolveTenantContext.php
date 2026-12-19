<?php
// Dahiinn P1.S1 ID-0036 LOCKED R1

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

/**
 * Builds the TenantContext for every signed-in request from the user, the "open workspace" choice of a platform
 * owner and the property switcher (all stored in the session, re-validated on every request).
 */
class ResolveTenantContext
{
    public function handle(Request $request, Closure $next)
    {
        $ctx = app(TenantContext::class);
        $user = Auth::user();

        if ($user) {
            $workspace = $user->isPlatformOwner() ? $request->session()->get('dahiinn.workspace') : null;
            $ctx->initForUser($user, $workspace, $request->session()->get('dahiinn.property'));
            View::share('dahiinn_ctx', $ctx);
        } else {
            $ctx->reset();
        }

        return $next($request);
    }
}
