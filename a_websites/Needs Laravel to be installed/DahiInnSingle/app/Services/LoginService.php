<?php
// Dahiinn P1.S2 ID-0012 LOCKED R1

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The sign-in decision. The controller only starts the session when this returns ok.
 *  - at most 5 attempts per minute for the same User ID from the same address (throttle);
 *  - 10 wrong passwords in a row lock that login for 15 minutes (both numbers can be changed in config/dahiinn.php);
 *  - the reason a login is refused (suspended, blocked, locked ...) is shown only AFTER the correct password,
 *    so nobody can find out which User IDs exist or what state they are in;
 *  - every outcome is written to the sign-in history.
 */
class LoginService
{
    public function __construct(
        private StatusService $status,
        private AuditService $audit,
        private LoginHistoryService $history
    ) {
    }

    public function throttleKey(string $login, ?string $ip): string
    {
        return 'dahiinn-login:' . mb_strtolower(trim($login)) . '|' . $ip;
    }

    private function fail(string $message): array
    {
        return ['ok' => false, 'user' => null, 'message' => $message];
    }

    /** @return array{ok: bool, user: ?User, message: ?string} */
    public function attempt(Request $request, string $login, string $password): array
    {
        $login = trim($login);
        $key = $this->throttleKey($login, $request->ip());
        $maxFails = max(3, (int) config('dahiinn.security.max_failed_logins', 10));
        $lockMinutes = max(1, (int) config('dahiinn.security.lock_minutes', 15));

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->fail('Too many sign-in attempts. Please try again in ' . RateLimiter::availableIn($key) . ' seconds.');
        }

        $user = User::query()
            ->where('user_code', $login)
            ->orWhere('email', $login)
            ->orWhere('phone', $login)
            ->first();

        if (!$user || !Hash::check($password, (string) $user->password)) {
            RateLimiter::hit($key, 60);

            if ($user) {
                $count = (int) $user->failed_login_count + 1;
                $update = ['failed_login_count' => $count];
                $locked = $count >= $maxFails;
                if ($locked) {
                    $update = ['failed_login_count' => 0, 'locked_until' => gmdate('Y-m-d H:i:s', time() + 60 * $lockMinutes)];
                }
                DB::table('users')->where('id', $user->id)->update($update);

                $this->history->record('failed', $user, $login, $request, 'wrong password');
                if ($locked) {
                    $this->history->record('locked', $user, $login, $request, 'locked for ' . $lockMinutes . ' minutes');
                    $this->audit->log('user.locked', $user, ['minutes' => $lockMinutes], $user->hotel_account_id, $user->home_property_id);
                }
            } else {
                $this->history->record('failed', null, $login, $request, 'unknown user');
            }
            return $this->fail('The User ID or the password is not correct.');
        }

        // From here on the password was correct, so the reason for a refusal may be shown.
        if ($user->locked_until !== null && $user->locked_until->isFuture()) {
            $this->history->record('blocked', $user, $login, $request, 'temporarily locked');
            return $this->fail('This login is locked for a short time after too many wrong passwords. Try again after '
                . $user->locked_until->format('H:i') . ' UTC, or ask your manager to reset your password.');
        }

        $reason = $this->status->loginBlockReason($user);
        if ($reason !== null) {
            $this->history->record('blocked', $user, $login, $request, $reason);
            return $this->fail($reason);
        }

        RateLimiter::clear($key);
        DB::table('users')->where('id', $user->id)->update([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => gmdate('Y-m-d H:i:s'),
            'last_login_ip' => $request->ip(),
        ]);
        $this->history->record('success', $user, $login, $request);
        $this->audit->log('user.login', $user, ['via' => 'password'], $user->hotel_account_id, $user->home_property_id);

        return ['ok' => true, 'user' => $user, 'message' => null];
    }
}
