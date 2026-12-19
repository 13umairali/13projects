<?php
// Dahiinn P8.S13 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\User;
use App\Support\Money;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * The Power BI / Excel connector: a hotel owner or manager makes a key; a program that holds the key may READ some tables of that hotel
 * as CSV or JSON. It never writes, never shows personal data and stops at the key's expiry or when the key is revoked.
 *
 * What a key can read is the smaller of: the tables ticked when it was made, what the module plan of the hotel allows,
 * and what the person who made it may view (properties included). Personal data is left out by design:
 * no phone, e-mail, ID number, bank number, signature, file, address, free text, encrypted field, and no person registers
 * (guests, staff, applications, drivers, visitors, agents). A link to such a person is given as an id only.
 */
class PowerBiService
{
    /** key => register. Registers that do not exist in this build are skipped. */
    public const TABLES = [
        'reservations', 'rooms', 'room_types', 'rate_plans', 'rates', 'seasons', 'packages', 'folio_charges', 'payments', 'deposits',
        'feedback', 'hk_tasks', 'work_orders', 'inv_items', 'purchase_orders', 'supplier_bills', 'supplier_payments', 'budgets',
        'vouchers', 'campaigns', 'event_bookings',
    ];

    public const PERSON_REGISTERS = ['guests', 'staff_members', 'applications', 'drivers', 'visitors', 'agents', 'users', 'interviews', 'contracts', 'payroll_runs'];

    /** Text fields that may be given out (everything else of type text is left out, because it may hold a name). */
    public const SAFE_TEXT = ['number', 'code', 'name', 'title', 'category', 'unit', 'floor', 'sku', 'channel', 'segment', 'type', 'kind'];

    /** Fields left out of one table even though their name is on the safe list (an event name may be a family name). */
    public const TABLE_BLOCK = ['event_bookings' => ['name']];

    public const BLOCKED_TYPES = ['phone', 'email', 'id_number', 'iban', 'file', 'signature_name', 'location', 'textarea'];

    public const BAD_WORDS = '/guest|phone|mobile|email|contact|address|national|passport|cnic|holder|payee|driver|owner|signature|password|token|bank|iban|card|reviewer|author|comment|note/i';

    /** Only the titles of these registers are given next to a link; the title of any other record may hold a person's name. */
    public const LABEL_TARGETS = ['room_types', 'rooms', 'rate_plans', 'packages', 'seasons', 'corporate_accounts', 'inv_items', 'inv_stores', 'suppliers', 'halls', 'accounts'];

    public const MAX_ROWS = 200000;

    public function __construct(private AuditService $audit)
    {
    }

    /* ------------------------------------------------------------------ who may make keys */

    public function allowed(?User $u): bool
    {
        return $u !== null && app(DemoImportService::class)->allowed($u);
    }

    /** The tables that exist in this build: key => label. */
    public function catalogue(): array
    {
        $out = [];
        foreach (self::TABLES as $reg) {
            if (Registers::has($reg) && !in_array($reg, self::PERSON_REGISTERS, true)) {
                $out[$reg] = (string) Registers::get($reg)['label'];
            }
        }
        return $out;
    }

    /** Columns of one table: [[name, label, kind, lookup|null, options]]. Personal data is not in it. */
    public function columns(string $reg): array
    {
        $def = Registers::get($reg);
        $cols = [];
        foreach ($def['parsed'] as $f) {
            $name = (string) $f['name'];
            $type = (string) $f['type'];
            if (in_array($name, self::TABLE_BLOCK[$reg] ?? [], true)) {
                continue;
            }
            if (!empty($f['sensitive']) || in_array($type, self::BLOCKED_TYPES, true)) {
                continue;
            }
            if ($type === 'text' && !in_array($name, self::SAFE_TEXT, true)) {
                continue;
            }
            if (preg_match(self::BAD_WORDS, $name) === 1 && $type !== 'lookup') {
                continue;
            }
            if ($type === 'lookup' && preg_match('/guest|driver|staff|applicant|visitor|agent/i', $name) === 1) {
                $cols[] = ['name' => $name, 'label' => (string) $f['label'], 'kind' => 'id', 'lookup' => null, 'options' => []];
                continue;
            }
            if ($type === 'lookup') {
                $target = (string) $f['lookup'];
                $label = in_array($target, self::LABEL_TARGETS, true);
                $cols[] = ['name' => $name, 'label' => (string) $f['label'], 'kind' => $label ? 'lookup' : 'id', 'lookup' => $label ? $target : null, 'options' => []];
                continue;
            }
            $kind = match ($type) {
                'money' => 'money', 'number', 'percent' => 'number', 'checkbox' => 'bool', 'select' => 'select', default => 'text',
            };
            $cols[] = ['name' => $name, 'label' => (string) $f['label'], 'kind' => $kind, 'lookup' => null, 'options' => (array) ($f['options'] ?? [])];
        }
        return $cols;
    }

    /** The CSV / JSON column names of a table, in order. */
    public function header(string $reg): array
    {
        $h = ['record_id', 'property_id', 'created_at', 'updated_at'];
        $money = false;
        foreach ($this->columns($reg) as $c) {
            $h[] = $c['name'];
            if ($c['kind'] === 'lookup') {
                $h[] = $c['name'] . '_label';
            }
            $money = $money || $c['kind'] === 'money';
        }
        if ($money) {
            $h[] = 'currency';
        }
        return $h;
    }

    /* ------------------------------------------------------------------ keys */

    public function create(User $u, string $label, int $days, array $tables, ?string $propertyId): array
    {
        if (!$this->allowed($u)) {
            throw new RuntimeException('You may not make a Power BI key.');
        }
        $cat = $this->catalogue();
        $tables = array_values(array_intersect(array_keys($cat), $tables));
        if (!$tables) {
            throw new RuntimeException('Tick at least one table.');
        }
        $label = trim($label) === '' ? 'Power BI key' : mb_substr(trim($label), 0, 80);
        $days = in_array($days, [30, 90, 180, 365], true) ? $days : 90;
        if ($propertyId !== null && $propertyId !== '') {
            $ids = app(PermissionService::class)->propertyIds($u, 'mod_reports', 'view');
            if (!in_array($propertyId, $ids, true)) {
                throw new RuntimeException('Choose one of your own properties.');
            }
        } else {
            $propertyId = null;
        }
        if (DB::table('powerbi_tokens')->where('hotel_account_id', $u->hotel_account_id)->whereNull('revoked_at')->where('expires_at', '>', now())->count() >= 20) {
            throw new RuntimeException('There are already 20 working keys. Revoke one first.');
        }
        $plain = 'pbi_' . Str::random(40);
        $id = (string) Str::orderedUuid();
        DB::table('powerbi_tokens')->insert([
            'id' => $id, 'hotel_account_id' => (string) $u->hotel_account_id, 'property_id' => $propertyId, 'user_id' => (string) $u->id,
            'label' => $label, 'token_hash' => hash('sha256', $plain), 'token_tail' => substr($plain, -4), 'tables' => implode(',', $tables),
            'expires_at' => now()->addDays($days)->format('Y-m-d H:i:s'), 'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
        try {
            $this->audit->log('powerbi.key.created', null, ['label' => $label, 'tables' => $tables, 'days' => $days], (string) $u->hotel_account_id, $propertyId);
        } catch (Throwable $e) {
            // the key is made; the audit line is best effort
        }
        return ['id' => $id, 'key' => $plain, 'tables' => $tables, 'days' => $days];
    }

    public function listFor(User $u): array
    {
        return DB::table('powerbi_tokens')->where('hotel_account_id', $u->hotel_account_id)->where('user_id', $u->id)->orderByDesc('created_at')->limit(50)->get()->all();
    }

    public function revoke(User $u, string $id): bool
    {
        $n = DB::table('powerbi_tokens')->where('id', $id)->where('hotel_account_id', $u->hotel_account_id)->where('user_id', $u->id)->whereNull('revoked_at')->update(['revoked_at' => now()->format('Y-m-d H:i:s')]);
        if ($n) {
            try {
                $this->audit->log('powerbi.key.revoked', null, ['id' => $id], (string) $u->hotel_account_id, null);
            } catch (Throwable $e) {
            }
        }
        return $n > 0;
    }

    /** The working key for a secret, or null (unknown, revoked, expired, owner gone or no longer allowed). Returns [row, user]. */
    public function resolve(string $plain): ?array
    {
        if (!preg_match('/^pbi_[A-Za-z0-9]{40}$/', $plain)) {
            return null;
        }
        $row = DB::table('powerbi_tokens')->where('token_hash', hash('sha256', $plain))->first();
        if (!$row || $row->revoked_at !== null || ($row->expires_at !== null && strtotime((string) $row->expires_at) < time())) {
            return null;
        }
        $user = User::withoutGlobalScopes()->where('id', $row->user_id)->where('status', 'active')->whereNull('deleted_at')->first();
        if (!$user || (string) $user->hotel_account_id !== (string) $row->hotel_account_id || !$this->allowed($user)) {
            return null;
        }
        return [$row, $user];
    }

    public function touch(object $row): void
    {
        if ($row->last_used_at === null || strtotime((string) $row->last_used_at) < time() - 60) {
            DB::table('powerbi_tokens')->where('id', $row->id)->update(['last_used_at' => now()->format('Y-m-d H:i:s'), 'use_count' => DB::raw('use_count + 1')]);
        }
    }

    /** The tables this key may read right now: key => label. */
    public function tablesFor(object $row, User $user): array
    {
        app(TenantContext::class)->initForUser($user);
        $out = [];
        $cat = $this->catalogue();
        foreach (array_filter(explode(',', (string) $row->tables)) as $reg) {
            if (!isset($cat[$reg])) {
                continue;
            }
            $def = Registers::get($reg);
            try {
                if (app(FeatureService::class)->denial($user, (string) $def['module']) !== null) {
                    continue;
                }
                if (!$this->propertiesFor($row, $user, $reg)) {
                    continue;
                }
            } catch (Throwable $e) {
                continue;
            }
            $out[$reg] = $cat[$reg];
        }
        return $out;
    }

    /** Property ids the key reaches for a table. */
    public function propertiesFor(object $row, User $user, string $reg): array
    {
        $def = Registers::get($reg);
        $ids = app(PermissionService::class)->propertyIds($user, (string) $def['screen'], 'view');
        if ($row->property_id !== null) {
            $ids = array_values(array_intersect($ids, [(string) $row->property_id]));
        }
        return $ids;
    }

    /* ------------------------------------------------------------------ rows */

    /**
     * Sends every row of a table to $each as a list of values in the order of header().
     * @param callable(array):void $each
     */
    public function rows(object $row, User $user, string $reg, ?string $since, int $limit, callable $each): int
    {
        $def = Registers::get($reg);
        $cols = $this->columns($reg);
        $props = $this->propertiesFor($row, $user, $reg);
        if (!$props) {
            return 0;
        }
        $currency = DB::table('properties')->whereIn('id', $props)->pluck('currency_code', 'id')->map(fn ($c) => (string) $c)->all();
        $hasMoney = (bool) array_filter($cols, fn ($c) => $c['kind'] === 'money');
        $limit = max(1, min(self::MAX_ROWS, $limit));

        $q = DB::table('records')->where('hotel_account_id', (string) $row->hotel_account_id)->where('register', $reg)->whereNull('deleted_at');
        if (!empty($def['needs_property'])) {
            $q->whereIn('property_id', $props);
        } else {
            $q->where(function ($w) use ($props) {
                $w->whereIn('property_id', $props)->orWhereNull('property_id');
            });
        }
        if ($since !== null) {
            $q->where('updated_at', '>=', $since . ' 00:00:00');
        }
        $q->orderBy('created_at')->orderBy('id');

        $n = 0;
        $q->chunk(500, function ($chunk) use (&$n, $limit, $cols, $currency, $hasMoney, $each) {
            $titles = [];
            $want = [];
            $decoded = [];
            foreach ($chunk as $r) {
                $d = (array) json_decode((string) $r->data, true);
                $decoded[(string) $r->id] = $d;
                foreach ($cols as $c) {
                    if ($c['kind'] === 'lookup' && !empty($d[$c['name']]) && is_string($d[$c['name']])) {
                        $want[$d[$c['name']]] = true;
                    }
                }
            }
            if ($want) {
                $titles = DB::table('records')->whereIn('id', array_keys($want))->pluck('title', 'id')->map(fn ($t) => (string) $t)->all();
            }
            foreach ($chunk as $r) {
                if ($n >= $limit) {
                    return false;
                }
                $d = $decoded[(string) $r->id];
                $cur = $currency[(string) $r->property_id] ?? (string) (reset($currency) ?: 'USD');
                $line = [(string) $r->id, (string) $r->property_id, (string) $r->created_at, (string) $r->updated_at];
                foreach ($cols as $c) {
                    $v = $d[$c['name']] ?? '';
                    switch ($c['kind']) {
                        case 'money':
                            $line[] = ($v === '' || !is_numeric($v)) ? '' : Money::fromMinor((int) $v, $cur, false);
                            break;
                        case 'bool':
                            $line[] = !empty($v) ? '1' : '0';
                            break;
                        case 'lookup':
                            $id = is_string($v) ? $v : '';
                            $line[] = $id;
                            $line[] = $id !== '' ? ($titles[$id] ?? '') : '';
                            break;
                        default:
                            $line[] = is_scalar($v) ? (string) $v : '';
                    }
                }
                if ($hasMoney) {
                    $line[] = $cur;
                }
                $each($line);
                $n++;
            }
            return true;
        });
        return $n;
    }
}
