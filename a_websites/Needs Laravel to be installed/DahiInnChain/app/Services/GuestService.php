<?php
// Dahiinn P2.S4 ID-0008 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;

/**
 * Guests & CRM rules: guest status (normal, VIP, blacklisted), a guest's history, current consents and the loyalty balance.
 *
 *  - A blacklisted guest cannot get a new reservation (the profile, or the same e-mail address, is checked). Only a manager (approve) may
 *    blacklist a guest or lift a blacklist; any editor may mark or unmark a VIP.
 *  - Consent: every change is a new record, the newest one (by date, then by entry) is the guest's current decision.
 *  - Loyalty points are entries (earned = plus, used = minus); the balance can never go below zero. Tiers (assumption, confirm please):
 *    Silver from 1,000 points, Gold from 5,000, Platinum from 10,000.
 */
class GuestService
{
    public const TIERS = ['platinum' => 10000, 'gold' => 5000, 'silver' => 1000];
    public const STATUSES = ['normal', 'vip', 'blacklisted'];

    private function today(): string
    {
        return now()->utc()->format('Y-m-d');
    }

    /** Save hook of the Guest Register: a new guest is "normal"; the status is changed only by status(). */
    public function prepareGuest(array $data, ?Record $rec, User $by): array
    {
        $old = $rec ? (array) $rec->data : [];
        $data['guest_status'] = $old['guest_status'] ?? 'normal';
        foreach (['flag_reason', 'flagged_on'] as $k) {
            if (array_key_exists($k, $old)) {
                $data[$k] = $old[$k];
            }
        }
        return $data;
    }

    /** Sets VIP, blacklisted or normal. Returns the new status. Blacklisting (and lifting it) needs the reason or the right. */
    public function setStatus(Record $guest, string $status, ?string $reason, User $by): string
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Unknown status.');
        }
        $reason = trim((string) $reason);
        if ($status === 'blacklisted' && $reason === '') {
            throw new \InvalidArgumentException('Write the reason for the blacklist.');
        }
        $changes = ['guest_status' => $status, 'flag_reason' => $status === 'normal' ? null : mb_substr($reason, 0, 190), 'flagged_on' => $status === 'normal' ? null : $this->today()];
        $guest->fill(['data' => array_merge((array) $guest->data, $changes)])->save();
        $ctx = app(TenantContext::class);
        app(AuditService::class)->log('record.updated', $guest, ['register' => 'guests', 'fields' => ['guest_status'], 'action' => 'status:' . $status], $ctx->accountId(), $guest->property_id);
        app(RecordService::class)->flushCache();
        return $status;
    }

    /** The blacklisted guest that a reservation would be for (by profile or by e-mail address), or null. */
    public function blacklistedFor(?string $guestId, ?string $email): ?Record
    {
        $email = mb_strtolower(trim((string) $email));
        foreach (Record::query()->where('register', 'guests')->where('data->guest_status', 'blacklisted')->get() as $g) {
            if (($guestId !== null && $guestId !== '' && (string) $g->id === $guestId) || ($email !== '' && mb_strtolower(trim((string) ($g->data['email'] ?? ''))) === $email)) {
                return $g;
            }
        }
        return null;
    }

    /** Validation hook of Loyalty: points are not zero and the balance does not go below zero. */
    public function checkLoyalty(array $clean, ?Record $ignore): void
    {
        $points = (int) ($clean['points'] ?? 0);
        if ($points === 0) {
            throw ValidationException::withMessages(['points' => 'Points cannot be 0.']);
        }
        $balance = $this->balance((string) $clean['guest'], $ignore ? (string) $ignore->id : null);
        if ($balance + $points < 0) {
            throw ValidationException::withMessages(['points' => 'The guest has only ' . $balance . ' points.']);
        }
    }

    public function balance(string $guestId, ?string $ignoreId = null): int
    {
        $q = Record::query()->where('register', 'loyalty')->where('data->guest', $guestId);
        if ($ignoreId !== null) {
            $q->where('id', '!=', $ignoreId);
        }
        return (int) $q->get(['data'])->sum(fn ($r) => (int) ($r->data['points'] ?? 0));
    }

    public static function tier(int $points): string
    {
        foreach (self::TIERS as $name => $min) {
            if ($points >= $min) {
                return $name;
            }
        }
        return 'none';
    }

    /** Balance and tier of every guest that has loyalty entries: [guest id => points]. */
    public function balances(): array
    {
        $out = [];
        foreach (Record::query()->where('register', 'loyalty')->get(['data']) as $r) {
            $g = (string) ($r->data['guest'] ?? '');
            if ($g !== '') {
                $out[$g] = ($out[$g] ?? 0) + (int) ($r->data['points'] ?? 0);
            }
        }
        arsort($out);
        return $out;
    }

    /** The newest consent decision per kind: kind => [status, date]. */
    public function consents(string $guestId): array
    {
        $rows = Record::query()->where('register', 'consents')->where('data->guest', $guestId)->orderBy('created_at')->get(['data']);
        $out = [];
        foreach ($rows as $r) {
            $d = (array) $r->data;
            $k = (string) ($d['consent_type'] ?? '');
            if ($k === '') {
                continue;
            }
            if (!isset($out[$k]) || (string) ($d['date'] ?? '') >= $out[$k]['date']) {
                $out[$k] = ['status' => (string) ($d['status'] ?? ''), 'date' => (string) ($d['date'] ?? '')];
            }
        }
        return $out;
    }

    /** Everything the guest page shows besides the form fields. */
    public function profile(string $guestId): array
    {
        $bookings = [];
        $nights = 0;
        $spend = 0;
        $active = 0;
        $cancelled = 0;
        foreach (Record::query()->where('register', 'reservations')->where('data->guest', $guestId)->orderByDesc('data->check_in')->get() as $r) {
            $d = (array) $r->data;
            $status = (string) ($d['status'] ?? '');
            if (!in_array($status, ['cancelled', 'no_show'], true)) {
                $active++;
                $spend += (int) ($d['total'] ?? 0);
                $nights += max(0, (int) ((strtotime((string) $d['check_out']) - strtotime((string) $d['check_in'])) / 86400));
            } else {
                $cancelled++;
            }
            if (count($bookings) < 20) {
                $bookings[] = ['id' => (string) $r->id, 'title' => (string) $r->title, 'in' => (string) ($d['check_in'] ?? ''), 'out' => (string) ($d['check_out'] ?? ''), 'status' => $status, 'total' => (int) ($d['total'] ?? 0)];
            }
        }
        $prefs = [];
        foreach (Record::query()->where('register', 'guest_preferences')->where('data->guest', $guestId)->get(['data']) as $p) {
            $prefs[] = ['category' => (string) ($p->data['category'] ?? ''), 'text' => (string) ($p->data['preference'] ?? '')];
        }
        $points = $this->balance($guestId);
        return [
            'bookings' => $bookings, 'active' => $active, 'cancelled' => $cancelled, 'nights' => $nights, 'spend' => $spend,
            'prefs' => $prefs, 'consents' => $this->consents($guestId), 'points' => $points, 'tier' => self::tier($points),
        ];
    }
}
