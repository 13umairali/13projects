<?php
// Dahiinn P1.S2 ID-0011 LOCKED R1

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sign-in history: every sign-in, failed attempt, lock, block, sign-out, idle timeout and password change,
 * with the time (UTC), the network address and the device. Rows are only ever added, never changed.
 */
class LoginHistoryService
{
    public const EVENTS = [
        'success' => 'Signed in',
        'failed' => 'Wrong password or User ID',
        'locked' => 'Locked after too many wrong passwords',
        'blocked' => 'Refused (account not active or locked)',
        'logout' => 'Signed out',
        'timeout' => 'Signed out after being idle',
        'password_changed' => 'Password changed',
        'password_reset' => 'Password reset by a manager',
    ];

    public function __construct(private AccessPolicy $policy, private PermissionService $perm)
    {
    }

    /** Browser, operating system and device type from a User-Agent text. Simple and good enough for a history list. */
    public static function parseAgent(?string $ua): array
    {
        $ua = (string) $ua;
        if ($ua === '') {
            return [null, null, null];
        }

        $browser = 'Other';
        foreach ([
            'Edge' => '/\bEdg(?:e|A|iOS)?\//',
            'Opera' => '/\b(?:OPR|Opera)\//',
            'Firefox' => '/\b(?:Firefox|FxiOS)\//',
            'Chrome' => '/\b(?:Chrome|CriOS)\//',
            'Safari' => '/\bSafari\//',
            'Internet Explorer' => '/\b(?:MSIE |Trident\/)/',
        ] as $name => $re) {
            if (preg_match($re, $ua)) {
                $browser = $name;
                break;
            }
        }

        $os = 'Other';
        foreach ([
            'Windows' => '/Windows NT/',
            'Android' => '/Android/',
            'iOS' => '/\b(?:iPhone|iPad|iPod)\b/',
            'macOS' => '/Mac OS X|Macintosh/',
            'Linux' => '/Linux|X11/',
        ] as $name => $re) {
            if (preg_match($re, $ua)) {
                $os = $name;
                break;
            }
        }

        $device = 'desktop';
        if (preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua)) {
            $device = 'tablet';
        } elseif (preg_match('/Mobi|iPhone|iPod|Android/i', $ua)) {
            $device = 'mobile';
        }

        return [$browser, $os, $device];
    }

    /** Adds one row. A problem here must never stop a sign-in, so errors are reported and swallowed. */
    public function record(string $event, ?User $user, ?string $typedCode, ?Request $request = null, ?string $reason = null): void
    {
        try {
            $ua = $request ? mb_substr((string) $request->userAgent(), 0, 255) : null;
            [$browser, $os, $device] = self::parseAgent($ua);

            DB::table('login_history')->insert([
                'id' => (string) Str::uuid(),
                'hotel_account_id' => $user && !empty($user->hotel_account_id) ? (string) $user->hotel_account_id : null,
                'user_id' => $user ? (string) $user->id : null,
                'user_code' => $user ? (string) $user->user_code : ($typedCode !== null ? mb_substr($typedCode, 0, 190) : null),
                'event' => $event,
                'reason' => $reason !== null ? mb_substr($reason, 0, 255) : null,
                'ip' => $request ? $request->ip() : null,
                'user_agent' => $ua,
                'browser' => $browser,
                'os' => $os,
                'device' => $device,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** The last events of one person (for his own Account page). */
    public function recentFor(User $user, int $limit = 15): array
    {
        return DB::table('login_history')->where('user_id', $user->id)->orderByDesc('created_at')->limit($limit)->get()->all();
    }

    /**
     * Sign-in history a manager may see: his own events and those of the people he may view
     * (rank below him, inside his reach). Returns a query ready for filters and paging.
     */
    public function listFor(User $actor, array $f = [])
    {
        $accountId = $this->perm->accountOf($actor);
        $q = DB::table('login_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.user_id')
            ->select('h.*', 'u.name as user_name', 'u.role_key as user_role');

        if ($accountId === null || $this->perm->level($actor, 'login_history', 'view') === 'none') {
            return $q->whereRaw('1 = 0');
        }

        $visible = $this->policy->visibleUsers($actor, 'login_history', 'view', true)->select('users.id');
        $q->where('h.hotel_account_id', $accountId)
            ->where(function ($w) use ($visible, $actor) {
                $w->whereIn('h.user_id', $visible)->orWhere('h.user_id', (string) $actor->id);
            });

        return $this->applyFilters($q, $f);
    }

    /** Everything on the platform (platform console only). */
    public function listAll(array $f = [])
    {
        $q = DB::table('login_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.user_id')
            ->leftJoin('hotel_accounts as a', 'a.id', '=', 'h.hotel_account_id')
            ->select('h.*', 'u.name as user_name', 'u.role_key as user_role', 'a.name as account_name');
        return $this->applyFilters($q, $f);
    }

    private function applyFilters($q, array $f)
    {
        $text = trim((string) ($f['q'] ?? ''));
        if ($text !== '') {
            $q->where(function ($w) use ($text) {
                $w->where('h.user_code', 'like', '%' . $text . '%')->orWhere('u.name', 'like', '%' . $text . '%');
            });
        }
        $event = (string) ($f['event'] ?? '');
        if ($event !== '' && isset(self::EVENTS[$event])) {
            $q->where('h.event', $event);
        }
        $from = (string) ($f['from'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $q->where('h.created_at', '>=', $from . ' 00:00:00');
        }
        $to = (string) ($f['to'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $q->where('h.created_at', '<=', $to . ' 23:59:59');
        }
        return $q->orderByDesc('h.created_at');
    }
}
