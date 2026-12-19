<?php
// Dahiinn P1.S2 ID-0014 LOCKED R1

namespace App\Http\Middleware;

use App\Services\LoginHistoryService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs a person out after a period without any click (default 30 minutes; 8 hours when "Keep me signed in" was ticked).
 * The numbers live in config/dahiinn.php (security); the Settings screen for them arrives in sub-phase 1.3.
 */
class IdleTimeout
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user && $request->hasSession()) {
            $session = $request->session();
            $minutes = $session->get('dahiinn.remembered')
                ? (int) config('dahiinn.security.idle_minutes_remembered', 480)
                : (int) config('dahiinn.security.idle_minutes', 30);
            $last = (int) $session->get('dahiinn.last_activity', time());

            if ($minutes > 0 && (time() - $last) > $minutes * 60) {
                app(LoginHistoryService::class)->record('timeout', $user, (string) $user->user_code, $request, 'idle for more than ' . $minutes . ' minutes');
                Auth::logout();
                $session->invalidate();
                $session->regenerateToken();
                return redirect()->route('login')->with('login_error', 'You were signed out because there was no activity for ' . $minutes . ' minutes. Please sign in again.');
            }
            $session->put('dahiinn.last_activity', time());
        }
        return $next($request);
    }
}
