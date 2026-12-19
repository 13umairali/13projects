<?php
// Dahiinn P1.S4 ID-0011 LOCKED R2

namespace App\Services;

use App\Models\DahiinnNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Notifications: short messages for one person, shown under the bell in the top bar.
 * Every read and write names the person (user_id) explicitly, so nobody can ever see another person's messages.
 */
class NotificationService
{
    /** Sends one message to each person in the list. Returns how many were written. */
    public function send(array $userIds, string $title, ?string $body = null, ?string $url = null, string $level = 'info', ?string $accountId = null): int
    {
        $n = 0;
        foreach (array_values(array_unique(array_filter($userIds))) as $uid) {
            DahiinnNotification::query()->create([
                'hotel_account_id' => $accountId,
                'user_id' => (string) $uid,
                'title' => mb_substr($title, 0, 190),
                'body' => $body !== null ? mb_substr($body, 0, 500) : null,
                'url' => $url,
                'level' => in_array($level, ['info', 'warn', 'action'], true) ? $level : 'info',
                'created_at' => now()->utc()->format('Y-m-d H:i:s'),
            ]);
            $n++;
        }
        return $n;
    }

    /** People of a hotel account who may decide approvals (permission: approvals.approve). */
    public function approvers(string $accountId, ?string $exceptUserId = null): array
    {
        $perm = app(PermissionService::class);
        $out = [];
        foreach (User::query()->where('hotel_account_id', $accountId)->where('status', 'active')->where('rank', '>=', 50)->get() as $u) {
            if ($exceptUserId !== null && (string) $u->id === $exceptUserId) {
                continue;
            }
            if ($perm->can($u, 'approvals', 'approve')) {
                $out[] = (string) $u->id;
            }
        }
        return $out;
    }

    /** Unread count for the bell. Never throws: the top bar must open even before the tables exist. */
    public function unread(?User $user): int
    {
        if (!$user) {
            return 0;
        }
        try {
            return (int) DahiinnNotification::query()->where('user_id', (string) $user->id)->whereNull('read_at')->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function listFor(User $user, int $perPage = 30)
    {
        return DahiinnNotification::query()->where('user_id', (string) $user->id)->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);
    }

    public function markRead(User $user, string $id): void
    {
        DahiinnNotification::query()->where('user_id', (string) $user->id)->where('id', $id)->whereNull('read_at')
            ->update(['read_at' => now()->utc()->format('Y-m-d H:i:s')]);
    }

    public function markAllRead(User $user): int
    {
        return DahiinnNotification::query()->where('user_id', (string) $user->id)->whereNull('read_at')
            ->update(['read_at' => now()->utc()->format('Y-m-d H:i:s')]);
    }
}
