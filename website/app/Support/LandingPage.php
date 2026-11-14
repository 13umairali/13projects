<?php

namespace App\Support;

use App\Models\User;
use App\Services\Friends\FriendChatService;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Where a signed-in person lands after login: the inbox area.
 * Inbox by default; Friends when that was the section they used last
 * (remembered by App\Http\Middleware\RememberInboxArea).
 */
class LandingPage
{
    private static function key(int $userId): string
    {
        return 'landing_area:'.$userId;
    }

    /** '/inbox' or '/friends' */
    public static function area(User $user): string
    {
        try {
            return Cache::get(self::key($user->id)) === 'friends' ? '/friends' : '/inbox';
        } catch (Throwable) {
            return '/inbox';
        }
    }

    /** Full landing path for any signed-in user (admin / onboarding rules + inbox area). */
    public static function home(User $user): string
    {
        if ($user->is_admin) {
            return '/admin/dashboard';
        }

        if (! $user->hasWorkspace()) {
            return '/onboarding/step-1';
        }

        return self::area($user);
    }

    public static function remember(int $userId, string $area): void
    {
        try {
            Cache::put(self::key($userId), $area === 'friends' ? 'friends' : 'inbox', now()->addDays(180));
        } catch (Throwable) {
            // cache unavailable: just fall back to the inbox next time
        }
    }

    /** Unread friend-chat messages (for the sidebar badge). Never throws. */
    public static function friendsUnread(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        try {
            return (int) array_sum(app(FriendChatService::class)->unreadCounts($user));
        } catch (Throwable) {
            return 0;
        }
    }
}
