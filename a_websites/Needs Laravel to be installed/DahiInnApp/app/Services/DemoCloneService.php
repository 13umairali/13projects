<?php
// Dahiinn P8.S10 ID-0005 LOCKED R2

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * The Demo hotel for visitors.
 *
 * Every visitor who presses the Demo tab gets a PRIVATE COPY of the demo hotel ("Meridian Grand Hotel"): the same rooms, guests,
 * staff, bills and so on, but every row has its own id, so nothing is shared with the original or with any other visitor.
 * The copy is found again through a secret in the visitor's cookie. The 24 hour clock starts at the visitor's FIRST EDIT; when
 * it ends the copy is deleted and the next visit gets a fresh one ("restored to default").
 *
 * Ids: a hotel row id is a UUID. The copy's id is the same UUID with its last 12 hex digits XOR-ed with a per-copy salt. That
 * is reversible (the same salt turns it back), unique per copy, keeps the time part (so lists keep their order) and can be
 * applied inside JSON text with one pattern, so references between records stay correct.
 *
 * The audit log is a hash chain over ALL rows, so rows of the audit log are never copied and never deleted here.
 */
class DemoCloneService
{
    public const COOKIE = 'dahiinn_demo';
    public const UUID_RE = '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/';
    private const UUID_ONE = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';
    private const NEVER_EDITED_DAYS = 3;
    private const CHUNK = 300;
    private const INSERT = 150;

    /** Tables copied, in this order: [table, how its rows are found]. */
    private const PLAN = [
        ['hotel_accounts', 'id'],
        ['regions', 'account'],
        ['properties', 'account'],
        ['users', 'account'],
        ['user_property_access', 'user'],
        ['permission_grants', 'account'],
        ['settings', 'account'],
        ['subscriptions', 'account'],
        ['doc_templates', 'account'],
        ['records', 'account'],
        ['approval_requests', 'account'],
    ];

    /** Columns of copied rows that hold text with dates in it. */
    private const DATE_COLUMNS = ['data', 'title', 'search_text', 'payload'];

    /* ------------------------------------------------------------------ switches (platform level) */

    public function setting(string $key, $default)
    {
        try {
            $v = DB::table('settings')->where('scope_ref', 'platform')->where('setting_key', $key)->value('setting_value');
            if ($v === null) {
                return $default;
            }
            $d = json_decode((string) $v, true);
            return $d === null ? $default : $d;
        } catch (Throwable $e) {
            return $default;
        }
    }

    public function enabled(): bool
    {
        return $this->setting('demo.enabled', 'on') !== 'off';
    }

    public function maxCopies(): int
    {
        return max(1, min(200, (int) $this->setting('demo.max_copies', 30)));
    }

    public function resetHours(): int
    {
        return max(1, min(168, (int) $this->setting('demo.reset_hours', 24)));
    }

    /* ------------------------------------------------------------------ ids */

    public function mapId(string $id, string $salt): string
    {
        if (!preg_match(self::UUID_ONE, $id) || !preg_match('/^[0-9a-f]{12}$/', $salt)) {
            return $id;
        }
        $tail = hexdec(substr($id, 24)) ^ hexdec($salt);
        return substr($id, 0, 24) . sprintf('%012x', $tail);
    }

    private function newSalt(): string
    {
        return sprintf('%012x', random_int(1, 0xFFFFFFFFFFFF));
    }

    /* ------------------------------------------------------------------ the template */

    public function templateAccountId(): ?string
    {
        $id = DB::table('hotel_accounts')->where('slug', DemoHotelData::SLUG)->whereNull('deleted_at')->value('id');
        return $id ? (string) $id : null;
    }

    /** People of the demo hotel a visitor may enter as. */
    public function templateUsers(): array
    {
        $t = $this->templateAccountId();
        if (!$t) {
            return [];
        }
        return DB::table('users')
            ->where('hotel_account_id', $t)->whereNull('deleted_at')->where('status', 'active')
            ->orderByDesc('rank')->orderBy('name')
            ->get(['id', 'name', 'role_key', 'rank'])->map(fn ($r) => (array) $r)->all();
    }

    /* ------------------------------------------------------------------ sessions */

    public function forToken(?string $token): ?object
    {
        if (!$token || strlen($token) < 20) {
            return null;
        }
        return DB::table('demo_sessions')->where('token_hash', hash('sha256', $token))->first() ?: null;
    }

    public function forAccount(?string $accountId): ?object
    {
        if (!$accountId) {
            return null;
        }
        return DB::table('demo_sessions')->where('hotel_account_id', $accountId)->first() ?: null;
    }

    public function isExpired(object $row): bool
    {
        return !empty($row->expires_at) && strtotime((string) $row->expires_at) <= time();
    }

    /** The first edit starts the clock; later edits do not move it. */
    public function markEdit(object $row): void
    {
        if (!empty($row->first_edit_at)) {
            return;
        }
        DB::table('demo_sessions')->where('id', $row->id)->whereNull('first_edit_at')->update([
            'first_edit_at' => now(),
            'expires_at' => now()->addHours($this->resetHours()),
        ]);
    }

    public function touch(string $sessionId): void
    {
        DB::table('demo_sessions')->where('id', $sessionId)->update(['last_seen_at' => now()]);
    }

    /* ------------------------------------------------------------------ making a copy */

    /** @return array{0: object, 1: string} the session row and the secret for the cookie */
    public function create(string $ip, int $restored = 0): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $T = $this->templateAccountId();
        if (!$T) {
            throw new RuntimeException('The demo hotel has not been built yet. The site owner must run: php artisan Dahiinn:demo-hotel');
        }
        $this->purgeExpired(5);
        if (DB::table('demo_sessions')->count() >= $this->maxCopies()) {
            throw new RuntimeException('The demo is busy at the moment. Please try again in a few minutes.');
        }

        $salt = $this->newSalt();
        for ($i = 0; $i < 5 && DB::table('hotel_accounts')->where('id', $this->mapId($T, $salt))->exists(); $i++) {
            $salt = $this->newSalt();
        }
        $A = $this->mapId($T, $salt);
        $tag = '';
        for ($i = 0; $i < 8; $i++) {
            $tag = strtolower(Str::random(5));
            $tag = preg_replace('/[^a-z0-9]/', 'x', $tag);
            if (!DB::table('hotel_accounts')->where('slug', 'demo-' . $tag)->exists()) {
                break;
            }
        }
        $token = Str::random(48);
        $sid = (string) Str::uuid();
        DB::table('demo_sessions')->insert([
            'id' => $sid, 'token_hash' => hash('sha256', $token), 'hotel_account_id' => $A, 'template_account_id' => $T,
            'salt' => $salt, 'tag' => $tag, 'ip' => substr($ip, 0, 45), 'created_at' => now(), 'last_seen_at' => now(),
            'first_edit_at' => null, 'expires_at' => null, 'restored_count' => $restored,
        ]);

        try {
            $this->copy($T, $A, $salt, $tag);
        } catch (Throwable $e) {
            try {
                $this->purgeAccount($A);
            } catch (Throwable $e2) {
                // the original error is the one that matters
            }
            throw $e;
        }
        return [DB::table('demo_sessions')->where('id', $sid)->first(), $token];
    }

    private function rowsOf(string $table, string $how, string $T)
    {
        $q = DB::table($table);
        if ($how === 'id') {
            return $q->where('id', $T);
        }
        if ($how === 'user') {
            return $q->whereIn('user_id', DB::table('users')->where('hotel_account_id', $T)->select('id'));
        }
        return $q->where('hotel_account_id', $T);
    }

    private function copy(string $T, string $A, string $salt, string $tag): void
    {
        // every id of the rows that will be copied, old => new
        $map = [];
        foreach (self::PLAN as [$table, $how]) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $this->rowsOf($table, $how, $T)->select('id')->orderBy('id')->chunk(2000, function ($rows) use (&$map, $salt) {
                foreach ($rows as $r) {
                    $map[(string) $r->id] = $this->mapId((string) $r->id, $salt);
                }
            });
        }
        $shift = $this->dateShiftDays($T);
        $password = Hash::make(Str::random(40));   // nobody signs in to a copy with a password: the Demo tab does it
        $now = now()->format('Y-m-d H:i:s');

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach (self::PLAN as [$table, $how]) {
                if (!Schema::hasTable($table)) {
                    continue;
                }
                $buffer = [];
                $this->rowsOf($table, $how, $T)->orderBy('id')->chunk(self::CHUNK, function ($rows) use ($table, &$buffer, $map, $shift, $A, $tag, $password, $now) {
                    foreach ($rows as $r) {
                        $buffer[] = $this->transform($table, (array) $r, $map, $shift, $A, $tag, $password, $now);
                        if (count($buffer) >= self::INSERT) {
                            DB::table($table)->insert($buffer);
                            $buffer = [];
                        }
                    }
                });
                if ($buffer) {
                    DB::table($table)->insert($buffer);
                }
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function transform(string $table, array $row, array $map, int $shift, string $A, string $tag, string $password, string $now): array
    {
        $replace = fn (array $m) => $map[$m[0]] ?? $m[0];
        foreach ($row as $k => $v) {
            if (!is_string($v) || strlen($v) < 36) {
                continue;
            }
            if (isset($map[$v])) {
                $row[$k] = $map[$v];
            } elseif (strpos($v, '-') !== false && preg_match(self::UUID_RE, $v)) {
                $row[$k] = preg_replace_callback(self::UUID_RE, $replace, $v);
            }
        }
        if ($shift !== 0) {
            foreach (self::DATE_COLUMNS as $c) {
                if (isset($row[$c]) && is_string($row[$c]) && $row[$c] !== '') {
                    $row[$c] = $this->shiftDates($row[$c], $shift);
                }
            }
        }

        if ($table === 'hotel_accounts') {
            $row['name'] = 'Meridian Grand Hotel (demo ' . $tag . ')';
            $row['slug'] = 'demo-' . $tag;
            $row['email'] = 'demo-' . $tag . '@demo.invalid';
            foreach (['partner_network_id' => null, 'referral_code' => null, 'registered_via' => null, 'referred_by_account_id' => null, 'discount_percent' => 0,
                'status' => 'active', 'status_reason' => null, 'verification_status' => 'verified', 'trial_starts_at' => $now,
                'trial_ends_at' => now()->addDays(30)->format('Y-m-d H:i:s'), 'created_at' => $now, 'updated_at' => $now] as $col => $val) {
                if (array_key_exists($col, $row)) {
                    $row[$col] = $val;
                }
            }
        } elseif ($table === 'users') {
            $old = (string) ($row['user_code'] ?? 'user');
            $dot = strpos($old, '.');
            $row['user_code'] = 'd' . $tag . '.' . ($dot === false ? $old : substr($old, $dot + 1));
            $row['email'] = $row['user_code'] . '@demo.invalid';
            $row['phone'] = null;
            $row['password'] = $password;
            $row['remember_token'] = null;
            $row['partner_network_id'] = null;
            $row['must_change_password'] = 0;
            $row['status'] = 'active';
            $row['last_login_at'] = null;
            if (array_key_exists('password_changed_at', $row)) {
                $row['password_changed_at'] = null;
            }
            if (array_key_exists('failed_login_count', $row)) {
                $row['failed_login_count'] = 0;
            }
            if (array_key_exists('locked_until', $row)) {
                $row['locked_until'] = null;
            }
        } elseif ($table === 'subscriptions') {
            if (in_array((string) ($row['status'] ?? ''), ['expired', 'grace', 'suspended', 'cancelled'], true)) {
                $row['status'] = 'trial';
            }
            $row['trial_starts_at'] = $now;
            $row['trial_ends_at'] = now()->addDays(30)->format('Y-m-d H:i:s');
            if (!empty($row['current_period_start'])) {
                $row['current_period_start'] = $now;
            }
            if (!empty($row['current_period_end'])) {
                $row['current_period_end'] = now()->addDays(30)->format('Y-m-d H:i:s');
            }
            $row['grace_ends_at'] = null;
            $row['cancelled_at'] = null;
        }
        if (array_key_exists('hotel_account_id', $row) && $table !== 'hotel_accounts') {
            $row['hotel_account_id'] = $A;
        }
        return $row;
    }

    /** Days between the day the demo hotel was built and today, so that "today's arrivals" are today's in the copy. */
    private function dateShiftDays(string $T): int
    {
        $min = DB::table('records')->where('hotel_account_id', $T)->min('created_at');
        if (!$min) {
            return 0;
        }
        $a = new DateTimeImmutable(substr((string) $min, 0, 10));
        $b = new DateTimeImmutable('today');
        return (int) $a->diff($b)->format('%r%a');
    }

    private function shiftDates(string $s, int $days): string
    {
        if (strpos($s, '20') === false) {
            return $s;
        }
        return preg_replace_callback('/\b(20\d{2})-(\d{2})-(\d{2})\b/', function ($m) use ($days) {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $m[0]);
            if (!$d || $d->format('Y-m-d') !== $m[0]) {
                return $m[0];
            }
            return $d->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
        }, $s) ?? $s;
    }

    /* ------------------------------------------------------------------ removing a copy */

    /** Tables that hold rows of one hotel account (found in the database, so later tables are covered too). */
    private function accountTables(): array
    {
        static $tables = null;
        if ($tables === null) {
            $tables = [];
            foreach (DB::select("select distinct table_name as t from information_schema.columns where table_schema = database() and column_name = 'hotel_account_id'") as $r) {
                $name = (string) $r->t;
                if (!in_array($name, ['demo_sessions', 'audit_logs'], true)) {
                    $tables[] = $name;
                }
            }
        }
        return $tables;
    }

    /** Deletes a private copy. Refuses the demo hotel itself and any account that is not a registered copy. */
    public function purgeAccount(string $accountId): bool
    {
        $row = DB::table('demo_sessions')->where('hotel_account_id', $accountId)->first();
        if (!$row || $accountId === $this->templateAccountId() || $accountId === (string) $row->template_account_id) {
            return false;
        }
        $slug = (string) DB::table('hotel_accounts')->where('id', $accountId)->value('slug');
        if ($slug !== '' && strpos($slug, 'demo-') !== 0) {
            return false;
        }

        @set_time_limit(0);
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            $users = DB::table('users')->where('hotel_account_id', $accountId)->pluck('id')->all();
            foreach (array_chunk($users, 400) as $part) {
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->whereIn('user_id', $part)->delete();
                }
                if (Schema::hasTable('user_property_access')) {
                    DB::table('user_property_access')->whereIn('user_id', $part)->delete();
                }
            }
            foreach ($this->accountTables() as $table) {
                if (!Schema::hasTable($table)) {
                    continue;
                }
                do {
                    $n = DB::table($table)->where('hotel_account_id', $accountId)->limit(2000)->delete();
                } while ($n > 0);
            }
            DB::table('hotel_accounts')->where('id', $accountId)->delete();
            DB::table('demo_sessions')->where('id', $row->id)->delete();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
        return true;
    }

    /** Removes copies whose 24 hours are over, and copies nobody has edited or opened for days. Returns how many. */
    public function purgeExpired(int $max = 5): int
    {
        $rows = DB::table('demo_sessions')
            ->where(function ($q) {
                $q->where('expires_at', '<=', now())
                    ->orWhere(function ($q2) {
                        $q2->whereNull('first_edit_at')->where('last_seen_at', '<', now()->subDays(self::NEVER_EDITED_DAYS));
                    });
            })
            ->limit($max)->get();
        $n = 0;
        foreach ($rows as $r) {
            if ($this->purgeAccount((string) $r->hotel_account_id)) {
                $n++;
            }
        }
        return $n;
    }

    public function purgeAll(): int
    {
        $n = 0;
        foreach (DB::table('demo_sessions')->pluck('hotel_account_id')->all() as $acc) {
            if ($this->purgeAccount((string) $acc)) {
                $n++;
            }
        }
        return $n;
    }

    /* ------------------------------------------------------------------ what a visitor may do inside a copy */

    /** A request that changes something and so starts the clock. Preferences, sign-out and the help chat do not. */
    public static function isEdit(string $method, string $path): bool
    {
        if (in_array(strtoupper($method), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return false;
        }
        return !preg_match('#^(logout|switch-property|account/theme|account/layout|assistant|notifications|demo)#', ltrim($path, '/'));
    }

    /** Writes that are switched off in a copy: own password and profile, plan and payments, network payouts, user password resets. */
    public static function isBlocked(string $method, string $path): bool
    {
        if (in_array(strtoupper($method), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return false;
        }
        return (bool) preg_match('#^(account(/password)?$|subscription|network|platform|access/users/[^/]+/reset-password)#', ltrim($path, '/'));
    }
}
