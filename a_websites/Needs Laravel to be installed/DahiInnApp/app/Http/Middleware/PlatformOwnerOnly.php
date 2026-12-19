<?php
// Dahiinn P1.S1 ID-0037 LOCKED R1

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Only the Platform Owner (Original) and Platform Owner (Staff) may open the platform console. */
class PlatformOwnerOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (!$user || !$user->isPlatformOwner()) {
            abort(403, 'This area is for the platform owners only.');
        }
        return $next($request);
    }
}
