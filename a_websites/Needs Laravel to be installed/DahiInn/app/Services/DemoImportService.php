<?php
// Dahiinn P8.S11 ID-0005 LOCKED R2

namespace App\Services;

use App\Models\User;
use App\Support\Registers;
use App\Support\Roles;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Copies parts of the demo hotel ("Meridian Grand Hotel") into the hotel of the signed-in owner or manager:
 *   setup      rooms, room types, rates, rate plans, seasons, packages, restaurant tables, menu, halls, event packages
 *   customers  corporate accounts, agents, guests and guest preferences
 *   staff      the staff register
 *   logins     demo people with their roles as real logins (temporary passwords, shown once)
 *
 * Nothing that already exists is changed or deleted. A record whose "unique" value (for example a room number or a guest e-mail)
 * is already in the hotel is not copied again, and records that point to it are linked to the existing one. Every copied record
 * gets a new id. Dates are moved so that the demo's "today" is today. Amounts are copied as they are (the demo works in US dollars).
 * The audit log gets one line for each copy.
 */
class DemoImportService
{
    private const UUID_RE = '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/';

    /** In the order they are copied: a register is copied after the registers its lookups point to. */
    public const PACKAGES = [
        'setup' => [
            'label' => 'Hotel setup',
            'help' => 'Room types, rooms, rate plans, seasons, rates, packages, restaurant tables, menu items, halls and event packages.',
            'registers' => ['room_types', 'rate_plans', 'seasons', 'rates', 'rooms', 'packages', 'rest_tables', 'menu_items', 'halls', 'event_packages'],
        ],
        'customers' => [
            'label' => 'Customers',
            'help' => 'Corporate accounts, agents, guests and guest preferences.',
            'registers' => ['corporate_accounts', 'agents', 'guests', 'guest_preferences'],
        ],
        'staff' => [
            'label' => 'Staff register',
            'help' => 'The staff members of the demo hotel (names, departments, designations). They cannot sign in; use the next box for that.',
            'registers' => ['staff_members'],
        ],
    ];

    public function __construct(private DemoCloneService $clone, private AuditService $audit)
    {
    }

    /* ------------------------------------------------------------------ who may use it */

    public function allowed(?User $u): bool
    {
        try {
            if (!$u || !$u->hotel_account_id || (int) $u->rank < 50 || in_array((string) $u->scope, ['platform', 'network'], true)) {
                return false;
            }
            // not the demo hotel itself and not a visitor's private copy of it (the practice hotels of the test data are fine)
            $acc = (string) $u->hotel_account_id;
            if ($acc === (string) $this->clone->templateAccountId()) {
                return false;
            }
            return !DB::table('demo_sessions')->where('hotel_account_id', $acc)->exists();
        } catch (Throwable $e) {
            return false;
        }
    }

    public function built(): bool
    {
        return $this->clone->templateAccountId() !== null;
    }

    /** What the demo hotel holds, per package: [key => [register => count]]. */
    public function preview(): array
    {
        $T = $this->clone->templateAccountId();
        $out = [];
        foreach (self::PACKAGES as $key => $p) {
            $out[$key] = [];
            foreach ($p['registers'] as $reg) {
                $out[$key][$reg] = $T ? (int) DB::table('records')->where('hotel_account_id', $T)->where('register', $reg)->whereNull('deleted_at')->count() : 0;
            }
        }
        return $out;
    }

    /** People of the demo hotel that could become logins, ranked below the actor: [[code, name, role]]. */
    public function loginCandidates(User $actor): array
    {
        $T = $this->clone->templateAccountId();
        if (!$T) {
            return [];
        }
        $roles = app(AccessPolicy::class)->assignableRoles($actor, 'add');
        $out = [];
        foreach (DB::table('users')->where('hotel_account_id', $T)->whereNull('deleted_at')->where('status', 'active')->orderByDesc('rank')->orderBy('name')->get(['user_code', 'name', 'role_key']) as $r) {
            if (isset($roles[$r->role_key])) {
                $out[] = ['code' => (string) $r->user_code, 'name' => (string) $r->name, 'role' => (string) $r->role_key];
            }
        }
        return $out;
    }

    public function history(string $accountId): array
    {
        return DB::table('demo_imports')->where('hotel_account_id', $accountId)->orderByDesc('created_at')->limit(20)->get()->all();
    }

    /** Properties the person may put the data into: [id => name]. */
    public function propertyChoices(User $actor): array
    {
        $ids = app(PermissionService::class)->propertyIds($actor, 'users', 'add');
        if (!$ids) {
            return [];
        }
        return DB::table('properties')->whereIn('id', $ids)->whereNull('deleted_at')->orderBy('name')->pluck('name', 'id')->map(fn ($n) => (string) $n)->all();
    }

    /* ------------------------------------------------------------------ the copy */

    /**
     * @param string[] $packages keys of self::PACKAGES
     * @return array{rows: array, logins: array, notes: array}
     */
    public function import(User $actor, array $packages, bool $logins, string $propertyId, bool $again): array
    {
        if (!$this->allowed($actor)) {
            throw new RuntimeException('You may not copy demo data into this hotel.');
        }
        $T = $this->clone->templateAccountId();
        if (!$T) {
            throw new RuntimeException('The demo hotel has not been built yet.');
        }
        $A = (string) $actor->hotel_account_id;
        $packages = array_values(array_intersect(array_keys(self::PACKAGES), $packages));
        if (!$packages && !$logins) {
            throw new RuntimeException('Tick at least one thing to copy.');
        }
        if (!isset($this->propertyChoices($actor)[$propertyId])) {
            throw new RuntimeException('Choose one of your own properties.');
        }

        $wanted = $packages;
        if ($logins) {
            $wanted[] = 'logins';
        }
        if (!$again) {
            foreach ($this->history($A) as $h) {
                $done = explode(',', (string) $h->packages);
                $dup = array_values(array_intersect($wanted, $done));
                if ($dup) {
                    throw new RuntimeException('This was copied before (' . implode(', ', $dup) . '). Tick "Copy again" if you really want it a second time; items that already exist are never doubled, but items without a unique value (seasons, rates, preferences) would be.');
                }
            }
        }

        @set_time_limit(0);
        $result = ['rows' => [], 'logins' => [], 'notes' => []];
        $shift = $this->dateShiftDays($T);
        $now = now()->format('Y-m-d H:i:s');
        $map = [];

        DB::transaction(function () use ($packages, $T, $A, $propertyId, $actor, $shift, $now, &$map, &$result) {
            foreach ($packages as $pkey) {
                foreach (self::PACKAGES[$pkey]['registers'] as $reg) {
                    if (!Registers::has($reg)) {
                        continue;
                    }
                    $result['rows'][] = $this->copyRegister($reg, $T, $A, $propertyId, (string) $actor->id, $shift, $now, $map, $pkey);
                }
            }
        });

        if ($logins) {
            $result['logins'] = $this->makeLogins($actor, $propertyId, $result['notes']);
        }

        $parts = [];
        foreach ($result['rows'] as $r) {
            if ($r['added'] > 0) {
                $parts[] = $r['label'] . ' ' . $r['added'];
            }
        }
        if ($result['logins']) {
            $parts[] = 'logins ' . count($result['logins']);
        }
        DB::table('demo_imports')->insert([
            'id' => (string) Str::orderedUuid(), 'hotel_account_id' => $A, 'property_id' => $propertyId, 'user_id' => (string) $actor->id,
            'packages' => implode(',', $wanted), 'summary' => $parts ? implode(', ', $parts) : 'nothing new', 'created_at' => $now,
        ]);
        try {
            $this->audit->log('demo.imported', null, ['packages' => $wanted, 'summary' => $parts], $A, $propertyId);
        } catch (Throwable $e) {
            $result['notes'][] = 'The copy is done, but the audit line could not be written.';
        }
        return $result;
    }

    private function copyRegister(string $reg, string $T, string $A, string $P, string $by, int $shift, string $now, array &$map, string $pkey): array
    {
        $def = Registers::get($reg);
        $row = ['register' => $reg, 'label' => (string) $def['label'], 'added' => 0, 'existing' => 0, 'skipped' => 0];
        $needsProperty = !empty($def['needs_property']);

        $lookups = [];
        foreach ($def['parsed'] as $f) {
            if (($f['type'] ?? '') === 'lookup' && !empty($f['lookup'])) {
                $lookups[$f['name']] = (bool) $f['required'];
            }
        }
        $uniques = (array) ($def['unique'] ?? []);

        // what the hotel already has (by its unique values)
        $have = [];
        if ($uniques) {
            $q = DB::table('records')->where('hotel_account_id', $A)->where('register', $reg)->whereNull('deleted_at');
            if ($needsProperty) {
                $q->where('property_id', $P);
            }
            foreach ($q->get(['id', 'data']) as $e) {
                $k = $this->uniqueKey((array) json_decode((string) $e->data, true), $uniques);
                if ($k !== '') {
                    $have[$k] = (string) $e->id;
                }
            }
        }

        $buffer = [];
        $source = DB::table('records')->where('hotel_account_id', $T)->where('register', $reg)->whereNull('deleted_at')->orderBy('created_at')->orderBy('id');
        $source->chunk(300, function ($rows) use (&$buffer, &$map, &$have, &$row, $lookups, $uniques, $needsProperty, $A, $P, $by, $shift, $now, $reg) {
            foreach ($rows as $r) {
                $data = (array) json_decode((string) $r->data, true);
                $skip = false;
                foreach ($lookups as $name => $required) {
                    $v = (string) ($data[$name] ?? '');
                    if ($v === '') {
                        continue;
                    }
                    if (isset($map[$v])) {
                        $data[$name] = $map[$v];
                    } else {
                        unset($data[$name]);
                        if ($required) {
                            $skip = true;
                        }
                    }
                }
                if ($skip) {
                    $row['skipped']++;
                    continue;
                }
                if ($uniques) {
                    $k = $this->uniqueKey($data, $uniques);
                    if ($k !== '' && isset($have[$k])) {
                        $map[(string) $r->id] = $have[$k];
                        $row['existing']++;
                        continue;
                    }
                }
                $new = (string) Str::orderedUuid();
                $map[(string) $r->id] = $new;
                if ($uniques && isset($k) && $k !== '') {
                    $have[$k] = $new;
                }
                $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $title = (string) $r->title;
                $search = (string) $r->search_text;
                if ($shift !== 0) {
                    $json = $this->shiftDates($json, $shift);
                    $title = $this->shiftDates($title, $shift);
                    $search = $this->shiftDates($search, $shift);
                }
                $buffer[] = [
                    'id' => $new, 'hotel_account_id' => $A,
                    'property_id' => ($needsProperty || !empty($r->property_id)) ? $P : null,
                    'register' => $reg, 'title' => $title, 'data' => $json, 'secure' => $r->secure, 'search_text' => $search,
                    'created_by' => $by, 'updated_by' => $by, 'created_at' => $now, 'updated_at' => $now,
                ];
                $row['added']++;
                if (count($buffer) >= 150) {
                    DB::table('records')->insert($buffer);
                    $buffer = [];
                }
            }
        });
        if ($buffer) {
            DB::table('records')->insert($buffer);
        }
        return $row;
    }

    private function uniqueKey(array $data, array $fields): string
    {
        $parts = [];
        foreach ($fields as $f) {
            $v = $data[$f] ?? '';
            $parts[] = mb_strtolower(trim(is_scalar($v) ? (string) $v : ''));
        }
        $k = implode('|', $parts);
        return trim(str_replace('|', '', $k)) === '' ? '' : $k;
    }

    /* ------------------------------------------------------------------ logins */

    private function makeLogins(User $actor, string $P, array &$notes): array
    {
        $identity = app(IdentityService::class);
        $roles = app(AccessPolicy::class)->assignableRoles($actor, 'add');
        $slug = (string) DB::table('hotel_accounts')->where('id', $actor->hotel_account_id)->value('slug');
        $prefix = substr(preg_replace('/[^a-z0-9]+/', '', strtolower($slug)) ?: 'hotel', 0, 12);
        $out = [];
        foreach ($this->loginCandidates($actor) as $c) {
            $rest = strpos($c['code'], '.') === false ? $c['code'] : substr($c['code'], strpos($c['code'], '.') + 1);
            $rest = preg_replace('/[^A-Za-z0-9._-]+/', '', $rest) ?: 'user';
            $code = substr($prefix . '.' . $rest, 0, 38);
            $n = 1;
            $try = $code;
            while (DB::table('users')->where('user_code', $try)->exists()) {
                $n++;
                $try = $code . $n;
            }
            $def = $roles[$c['role']] ?? null;
            if (!$def) {
                continue;
            }
            $d = ['user_code' => $try, 'name' => $c['name'], 'role_key' => $c['role']];
            if (($def['scope'] ?? '') === 'property') {
                $d['home_property_id'] = $P;
            } elseif (($def['scope'] ?? '') === 'properties') {
                $d['property_ids'] = [$P];
            }
            try {
                [$user, $password] = $identity->createUser($actor, $d);
                $out[] = ['code' => (string) $user->user_code, 'name' => (string) $user->name, 'role' => Roles::label((string) $user->role_key), 'password' => $password];
            } catch (RuntimeException $e) {
                $notes[] = 'Logins stopped at ' . $c['name'] . ': ' . $e->getMessage();
                break;
            } catch (Throwable $e) {
                $notes[] = $c['name'] . ' was left out: ' . $e->getMessage();
            }
        }
        return $out;
    }

    /* ------------------------------------------------------------------ dates */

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
}
