<?php
// Dahiinn P11.S5 ID-0031 LOCKED R1

namespace App\Http\Middleware;

use App\Services\LicenseService;
use App\Support\Edition;
use Closure;
use Illuminate\Http\Request;

/**
 * Own-use editions (single, chain): closes the pages that belong to the selling platform and enforces the licence.
 * In the default platform edition it does nothing at all (sub-phase 11.1).
 */
class EditionGuard
{
    /** First path segments that exist only on the selling platform. */
    public const CLOSED = ['register', 'demo', 'demo-data', 'platform', 'network', 'subscription'];

    /** First path segments that stay open when the licence has ended. */
    public const OPEN_WHEN_LOCKED = ['license', 'login', 'logout', 'up'];

    /**
     * Pure rule, easy to test. Returns null (let it through) or ['404'], ['home'], ['login'], ['license'], ['423'].
     */
    public static function decision(string $mode, string $path, bool $signedIn, string $licenseState, string $method = 'GET'): ?array
    {
        if (!in_array($mode, ['single', 'chain'], true)) {
            return null;
        }
        $path = trim($path, '/');
        $first = $path === '' ? '' : explode('/', $path)[0];

        if (in_array($first, self::CLOSED, true)) {
            return ['404'];
        }
        if ($licenseState !== 'ok' && !in_array($first, self::OPEN_WHEN_LOCKED, true)) {
            if ($first === 'api') {
                return ['423'];
            }
            return strtoupper($method) === 'GET' ? ['license'] : ['423'];
        }
        if ($first === '') {
            return [$signedIn ? 'home' : 'login'];
        }
        return null;
    }

    public function handle(Request $request, Closure $next)
    {
        $mode = Edition::mode();
        if ($mode === 'platform') {
            return $next($request);
        }
        $state = app(LicenseService::class)->status()['state'];
        $d = self::decision($mode, $request->path(), $request->user() !== null, $state, $request->method());
        if ($d === null) {
            return $next($request);
        }
        switch ($d[0]) {
            case 'home':
                return redirect()->route('home');
            case 'login':
                return redirect()->route('login');
            case 'license':
                return redirect()->route('license.show');
            case '423':
                return response()->json(['message' => 'The licence of this copy has ended or is not valid.'], 423);
            default:
                abort(404);
        }
    }
}
