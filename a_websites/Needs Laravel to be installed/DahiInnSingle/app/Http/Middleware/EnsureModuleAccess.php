<?php
// Dahiinn P1.S3 ID-0023 LOCKED R8

namespace App\Http\Middleware;

use App\Services\FeatureService;
use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Server-side block for the module pages: the tile, the sub-feature, the plan and the person's permission are all checked
 * here, so hiding a tile is never the only protection. Later modules use the same alias on their own routes
 * (dahiinn.module with the route parameters {module} and {feature}).
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next)
    {
        $params = $request->route()->parameters();
        $module = (string) ($params['module'] ?? '');
        $feature = $params['feature'] ?? null;

        if (!Modules::has($module)) {
            abort(404);
        }
        $fkey = null;
        if ($feature !== null && $feature !== '') {
            $fkey = $module . '.' . $feature;
            if (!isset(Modules::features($module)[$fkey])) {
                abort(404);
            }
        }

        $why = app(FeatureService::class)->denial(Auth::user(), $module, $fkey);
        if ($why !== null) {
            abort(403, match ($why) {
                'off' => 'This section is switched off in Settings.',
                'plan' => 'Your plan does not include this section.',
                default => 'You do not have permission for this section.',
            });
        }
        return $next($request);
    }
}
