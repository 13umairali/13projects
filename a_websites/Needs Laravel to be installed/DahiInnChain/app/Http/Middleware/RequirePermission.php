<?php
// Dahiinn P1.S2 ID-0016 LOCKED R1

namespace App\Http\Middleware;

use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Section guard, used as  dahiinn.can:users,view  - the server refuses the page whatever the menu shows. */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string $screen, string $action = 'view')
    {
        abort_unless(app(PermissionService::class)->can(Auth::user(), $screen, $action), 403, 'You do not have permission for this screen.');
        return $next($request);
    }
}
