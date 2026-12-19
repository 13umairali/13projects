<?php
// Dahiinn P1.S2 ID-0049 LOCKED R2

namespace App\Console\Commands;

use App\Http\Middleware\IdleTimeout;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\HotelAccount;
use App\Models\Outlet;
use App\Models\PartnerNetwork;
use App\Models\Property;
use App\Models\Region;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AccessPolicy;
use App\Services\AuditService;
use App\Services\IdentityService;
use App\Services\LoginHistoryService;
use App\Services\LoginService;
use App\Services\PermissionService;
use App\Services\PlanLimitService;
use App\Services\SettingsResolver;
use App\Services\StatusService;
use App\Support\Money;
use App\Support\PasswordPolicy;
use App\Support\PermissionDefaults;
use App\Support\Roles;
use App\Support\Screens;
use App\Support\Shell;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;
use ReflectionProperty;
use RuntimeException;

/**
 * Dahiinn self-test. Run:  php artisan Dahiinn:selftest      (add --no-http to skip the page tests)
 * Prints PASS, FAIL or SKIP for every check, then a summary. Exit code 0 only when nothing failed.
 */
class DahiinnSelftest extends Command
{
    protected $signature = 'Dahiinn:selftest {--no-http : Skip the page (HTTP) tests}';

    protected $description = 'Dahiinn: proves tenant isolation, the property switcher, rank rules, permissions, sign-in rules, passwords, plan limits, settings locks and the audit chain.';

    private int $pass = 0;
    private int $fail = 0;
    private int $skip = 0;
    private array $failures = [];
    private ?array $ids = null;

    /* ------------------------------------------------------------------ */
    /* Small tools                                                         */
    /* ------------------------------------------------------------------ */

    private function ctx(): TenantContext
    {
        return app(TenantContext::class);
    }

    /** One check. The closure returns true, or a text that says what went wrong. Exceptions count as FAIL. */
    private function t(string $name, callable $fn): void
    {
        try {
            $r = $fn();
            if ($r === true) {
                $this->pass++;
                $this->line('  [PASS] ' . $name);
            } else {
                $this->bad($name, is_string($r) ? $r : 'the check returned false');
            }
        } catch (\Throwable $e) {
            $this->bad($name, get_class($e) . ': ' . $e->getMessage());
        }
    }

    private function bad(string $name, string $why): void
    {
        $this->fail++;
        $this->failures[] = $name . '  =>  ' . $why;
        $this->line('  [FAIL] ' . $name);
        $this->line('         ' . $why);
    }

    private function skip(string $name, string $why): void
    {
        $this->skip++;
        $this->line('  [SKIP] ' . $name . '  (' . $why . ')');
    }

    private function group(string $title): void
    {
        $this->newLine();
        $this->info($title);
    }

    /** True when the closure throws the given class, otherwise a text that says what happened instead. */
    private function throws(callable $fn, string $class)
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            return $e instanceof $class ? true : 'threw ' . get_class($e) . ' (' . $e->getMessage() . ') instead of ' . $class;
        }
        return 'nothing was thrown';
    }

    /** Runs the closure inside a transaction and always rolls it back. */
    private function rolled(callable $fn)
    {
        DB::beginTransaction();
        try {
            return $fn();
        } finally {
            DB::rollBack();
            PermissionService::flush();
        }
    }

    private function eq($actual, $expected, string $what)
    {
        return $actual === $expected ? true : $what . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true);
    }

    /** Signs the context in as a demo user (the same call the web middleware makes). */
    private function actAs(string $code, ?string $workspace = null): User
    {
        $u = User::query()->where('user_code', $code)->first();
        if (!$u) {
            throw new RuntimeException('Demo user "' . $code . '" does not exist. Run: php artisan Dahiinn:install');
        }
        $this->ctx()->initForUser($u, $workspace);
        return $u;
    }

    private function user(string $code): User
    {
        $u = User::query()->where('user_code', $code)->first();
        if (!$u) {
            throw new RuntimeException('Demo user "' . $code . '" does not exist.');
        }
        return $u;
    }

    /** Ids looked up without any scope (the context is inactive in the console, so everything is visible). */
    private function id(string $key): string
    {
        if ($this->ids === null) {
            $this->ctx()->reset();
            $acc = fn (string $slug) => (string) DB::table('hotel_accounts')->where('slug', $slug)->value('id');
            $prop = fn (string $name) => (string) DB::table('properties')->where('name', $name)->value('id');
            $this->ids = [
                'A' => $acc('demo-grand-hotels'),
                'B' => $acc('demo-horizon-resorts'),
                'C' => $acc('demo-palm-inn'),
                'D' => $acc('demo-royal-palace'),
                'isb' => $prop('Demo Grand Islamabad'),
                'lhr' => $prop('Demo Grand Lahore'),
                'khi' => $prop('Demo Grand Karachi'),
                'dxb' => $prop('Demo Grand Dubai'),
                'lon' => $prop('Demo Horizon London'),
                'net' => (string) DB::table('partner_networks')->where('code', 'NET-DEMO')->value('id'),
            ];
        }
        return $this->ids[$key];
    }

    /* ------------------------------------------------------------------ */

    public function handle(): int
    {
        $this->ctx()->reset();
        $this->info('Dahiinn self-test');
        $this->line('Every check that writes is rolled back. Your data stays as it is.');

        try {
            $this->groupSchema();
            $demo = User::query()->where('user_code', 'isb.frontdesk')->exists()
                && DB::table('hotel_accounts')->where('slug', 'demo-grand-hotels')->exists();

            if ($demo) {
                $this->groupPropertyUser();
                $this->groupChain();
                $this->groupFailClosed();
                $this->groupStatus();
                $this->groupPlanLimits();
                $this->groupPermissions();
                $this->groupIdentity();
            } else {
                $this->group('Isolation, chain, status and plan-limit checks');
                $this->skip('all demo-data checks', 'no demo data found; run: php artisan Dahiinn:install');
            }

            $this->groupSettings();
            $this->groupMoney();
            $this->groupAudit();
            $this->groupUnique();
            $this->groupVersion();

            if ($this->option('no-http')) {
                $this->group('Page tests');
                $this->skip('page tests', '--no-http was used');
            } elseif (!$demo) {
                $this->group('Page tests');
                $this->skip('page tests', 'no demo data');
            } else {
                $this->groupHttp();
            }
        } finally {
            $this->ctx()->reset();
        }

        $this->newLine();
        $this->line(str_repeat('-', 60));
        $this->line('PASS: ' . $this->pass . '   FAIL: ' . $this->fail . '   SKIP: ' . $this->skip);
        if ($this->fail > 0) {
            $this->newLine();
            $this->error('Failed checks:');
            foreach ($this->failures as $f) {
                $this->line(' - ' . $f);
            }
            $this->line('Copy this list and send it with the word "selftest" so the exact fix can be prepared.');
            return self::FAILURE;
        }
        $this->info('ALL CHECKS PASSED');
        return self::SUCCESS;
    }

    /* ------------------------------------------------------------------ */
    /* 1. Tables and seed data                                             */
    /* ------------------------------------------------------------------ */

    private function groupSchema(): void
    {
        $this->group('1. Tables and reference data');

        foreach (['users', 'languages', 'countries', 'timezones', 'plans', 'partner_networks', 'hotel_accounts', 'regions', 'properties', 'outlets', 'departments', 'stores', 'user_property_access', 'subscriptions', 'settings', 'audit_logs', 'domain_events', 'dahiinn_meta'] as $table) {
            $this->t('table ' . $table . ' exists', fn () => Schema::hasTable($table) ?: 'missing');
        }

        $this->t('31 language rows (30 languages, Punjabi has two scripts)', fn () => $this->eq(DB::table('languages')->count() >= 31, true, 'language rows'));
        $this->t('right-to-left languages are marked rtl', function () {
            $rtl = DB::table('languages')->where('direction', 'rtl')->pluck('code')->all();
            foreach (['ar', 'ur', 'fa', 'he', 'ps', 'pa-Arab'] as $c) {
                if (!in_array($c, $rtl, true)) {
                    return $c . ' is not rtl';
                }
            }
            return true;
        });
        $this->t('at least 40 countries, all marked "verify"', function () {
            $n = DB::table('countries')->count();
            $bad = DB::table('countries')->where('verify_required', false)->count();
            return $n >= 40 && $bad === 0 ? true : 'countries ' . $n . ', not marked verify ' . $bad;
        });
        $this->t('every country default time zone exists in the time zone table', function () {
            $missing = DB::table('countries')->whereNotIn('default_timezone', DB::table('timezones')->pluck('name'))->pluck('code')->all();
            return $missing === [] ? true : 'unknown time zone for: ' . implode(', ', $missing);
        });
        $this->t('at least 300 time zones', fn () => DB::table('timezones')->count() >= 300 ?: 'only ' . DB::table('timezones')->count());
        $this->t('4 public plans exist (starter, pro, business, enterprise)', function () {
            $codes = DB::table('plans')->whereNull('deleted_at')->where('is_public', true)->pluck('code')->all();
            foreach (['starter', 'pro', 'business', 'enterprise'] as $c) {
                if (!in_array($c, $codes, true)) {
                    return 'plan missing: ' . $c;
                }
            }
            return true;
        });
        $this->t('Starter allows 1 property, Enterprise is unlimited', function () {
            $s = DB::table('plans')->where('code', 'starter')->value('max_properties');
            $e = DB::table('plans')->where('code', 'enterprise')->value('max_properties');
            return ((int) $s === 1 && $e === null) ? true : 'starter=' . var_export($s, true) . ' enterprise=' . var_export($e, true);
        });
        $this->t('platform owners exist', function () {
            $n = DB::table('users')->whereIn('user_code', ['platform.owner', 'platform.staff'])->where('scope', 'platform')->count();
            return $this->eq($n, 2, 'platform users');
        });
    }

    /* ------------------------------------------------------------------ */
    /* 2. A property user sees one property only                           */
    /* ------------------------------------------------------------------ */

    private function groupPropertyUser(): void
    {
        $this->group('2. Property user (isb.frontdesk) is locked to one property');

        $isb = $this->id('isb');
        $dxb = $this->id('dxb');
        $horizon = $this->id('B');
        $chainA = $this->id('A');

        $this->t('sees exactly 1 property', function () {
            $this->actAs('isb.frontdesk');
            return $this->eq(Property::query()->count(), 1, 'properties');
        });
        $this->t('sees the 5 departments, 1 outlet and 2 stores of his property only', function () {
            $this->actAs('isb.frontdesk');
            return $this->eq([Department::query()->count(), Outlet::query()->count(), Store::query()->count()], [5, 1, 2], 'departments, outlets, stores');
        });
        $this->t('sees only his own hotel account and subscription', function () {
            $this->actAs('isb.frontdesk');
            return $this->eq([HotelAccount::query()->count(), Subscription::query()->count()], [1, 1], 'accounts, subscriptions');
        });
        $this->t('cannot read another property of the same chain', function () use ($dxb) {
            $this->actAs('isb.frontdesk');
            return Property::query()->find($dxb) === null ?: 'the Dubai property was readable';
        });
        $this->t('cannot read any other hotel account', function () use ($horizon) {
            $this->actAs('isb.frontdesk');
            return HotelAccount::query()->find($horizon) === null ?: 'another hotel account was readable';
        });
        $this->t('cannot see other properties through departments either', function () use ($isb) {
            $this->actAs('isb.frontdesk');
            $other = Department::query()->where('property_id', '!=', $isb)->count();
            return $this->eq($other, 0, 'departments of other properties');
        });
        $this->t('cannot create a record in another property of the chain', function () use ($dxb, $chainA) {
            $this->actAs('isb.frontdesk');
            return $this->throws(fn () => Department::create(['hotel_account_id' => $chainA, 'property_id' => $dxb, 'code' => 'X1', 'name' => 'Blocked', 'department_type' => 'other']), AuthorizationException::class);
        });
        $this->t('cannot create a record in another hotel account', function () use ($horizon) {
            $this->actAs('isb.frontdesk');
            $horizonProp = (string) DB::table('properties')->where('hotel_account_id', $horizon)->value('id');
            return $this->throws(fn () => Department::create(['hotel_account_id' => $horizon, 'property_id' => $horizonProp, 'code' => 'X2', 'name' => 'Blocked', 'department_type' => 'other']), AuthorizationException::class);
        });
        $this->t('cannot move his own record to another property', function () use ($dxb) {
            $this->actAs('isb.frontdesk');
            $d = Department::query()->first();
            $d->property_id = $dxb;
            return $this->throws(fn () => $d->save(), AuthorizationException::class);
        });
        $this->t('cannot move his own record to another hotel account', function () use ($horizon) {
            $this->actAs('isb.frontdesk');
            $d = Department::query()->first();
            $d->hotel_account_id = $horizon;
            return $this->throws(fn () => $d->save(), AuthorizationException::class);
        });
        $this->t('cannot add a property to another hotel account', function () use ($horizon) {
            $this->actAs('isb.frontdesk');
            return $this->throws(fn () => Property::create(['hotel_account_id' => $horizon, 'code' => 'ZZ', 'name' => 'Blocked']), AuthorizationException::class);
        });
        $this->t('the property switcher refuses a property he does not have', function () use ($isb, $dxb) {
            $ctx = $this->ctx();
            $this->actAs('isb.frontdesk');
            $ok = $ctx->switchProperty($dxb);
            return ($ok === false && $ctx->propertyId() === $isb) ? true : 'switch result ' . var_export($ok, true) . ', property ' . var_export($ctx->propertyId(), true);
        });

        $this->t('guest.demo is limited to one property too', function () {
            $this->actAs('guest.demo');
            return $this->eq(Property::query()->count(), 1, 'properties');
        });
        $this->t('supplier.demo is limited to one property too', function () {
            $this->actAs('supplier.demo');
            return $this->eq(Property::query()->count(), 1, 'properties');
        });
        $this->ctx()->reset();
    }

    /* ------------------------------------------------------------------ */
    /* 3. Chains, networks, platform                                       */
    /* ------------------------------------------------------------------ */

    private function groupChain(): void
    {
        $this->group('3. Chain, regional manager, network admin, platform owner');

        $ctx = $this->ctx();
        $isb = $this->id('isb');
        $khi = $this->id('khi');
        $chainA = $this->id('A');

        $this->t('regional manager is allowed 2 properties and sees 2', function () use ($ctx) {
            $this->actAs('chainA.regional');
            return $this->eq([count($ctx->allowedPropertyIds()), Property::query()->count()], [2, 2], 'allowed, visible');
        });
        $this->t('regional manager cannot switch to Karachi (not his region)', function () use ($ctx, $khi) {
            $this->actAs('chainA.regional');
            return $ctx->switchProperty($khi) === false ?: 'the switch to Karachi was accepted';
        });
        $this->t('switcher: one property, back to combined, and combined view on request', function () use ($ctx, $isb) {
            $this->actAs('chainA.regional');
            if (!$ctx->switchProperty($isb) || Property::query()->count() !== 1) {
                return 'selecting Islamabad did not narrow the view to 1';
            }
            if ($ctx->runCombined(fn () => Property::query()->count()) !== 2) {
                return 'runCombined did not show both properties';
            }
            if (Property::query()->count() !== 1) {
                return 'runCombined did not restore the selected property';
            }
            if (!$ctx->switchProperty('all') || Property::query()->count() !== 2) {
                return 'All properties (combined) did not show 2';
            }
            return true;
        });
        $this->t('regional manager sees departments of his 2 properties only (10)', function () {
            $this->actAs('chainA.regional');
            return $this->eq(Department::query()->count(), 10, 'departments');
        });

        $this->t('chain owner sees all 4 properties, 3 regions, 1 account', function () {
            $this->actAs('chainA.owner');
            return $this->eq([Property::query()->count(), Region::query()->count(), HotelAccount::query()->count()], [4, 3, 1], 'properties, regions, accounts');
        });
        $this->t('chain owner cannot see another chain', function () {
            $this->actAs('chainA.owner');
            $other = HotelAccount::query()->where('id', '!=', $this->id('A'))->count();
            $props = Property::query()->where('hotel_account_id', '!=', $this->id('A'))->count();
            return $this->eq([$other, $props], [0, 0], 'other accounts, other properties');
        });
        $this->t('group accountant (account scope) sees all 4 properties', function () {
            $this->actAs('chainA.accountant');
            return $this->eq(Property::query()->count(), 4, 'properties');
        });
        $this->t('independent hotel owner sees 1 property and 1 account', function () {
            $this->actAs('palminn.owner');
            return $this->eq([Property::query()->count(), HotelAccount::query()->count()], [1, 1], 'properties, accounts');
        });

        $this->t('network admin sees his 3 hotel accounts, 1 network, and no hotel data', function () {
            $this->actAs('network.admin');
            $r = [
                HotelAccount::query()->count(),
                PartnerNetwork::query()->count(),
                Property::query()->count(),
                Department::query()->count(),
                Region::query()->count(),
            ];
            return $this->eq($r, [3, 1, 0, 0, 0], 'accounts, networks, properties, departments, regions');
        });
        $this->t('network admin does not see Chain A', function () use ($chainA) {
            $this->actAs('network.admin');
            return HotelAccount::query()->find($chainA) === null ?: 'Chain A was visible to the network admin';
        });

        $this->t('platform owner is unrestricted and sees every account', function () use ($ctx) {
            $this->actAs('platform.owner');
            return ($ctx->isUnrestricted() && HotelAccount::query()->count() >= 4) ? true : 'unrestricted=' . var_export($ctx->isUnrestricted(), true);
        });
        $this->t('platform owner with a workspace open sees only that hotel', function () use ($ctx, $chainA) {
            $this->actAs('platform.owner', $chainA);
            $r = [$ctx->isWorkspace(), $ctx->isUnrestricted(), HotelAccount::query()->count(), Property::query()->count()];
            return $this->eq($r, [true, false, 1, 4], 'workspace, unrestricted, accounts, properties');
        });
        $this->t('platform staff may open a workspace as well', function () use ($ctx, $chainA) {
            $this->actAs('platform.staff', $chainA);
            return $this->eq([$ctx->isWorkspace(), Property::query()->count()], [true, 4], 'workspace, properties');
        });
        $this->ctx()->reset();
    }

    /* ------------------------------------------------------------------ */
    /* 4. Fail closed on the web                                           */
    /* ------------------------------------------------------------------ */

    private function groupFailClosed(): void
    {
        $this->group('4. Fail closed: a web request without a tenant sees nothing');

        if (!property_exists(Application::class, 'isRunningInConsole')) {
            $this->skip('fail-closed checks', 'this Laravel version keeps the console flag under another name');
            return;
        }

        $this->t('outside the console, with no signed-in user, every tenant table reads empty', function () {
            $app = app();
            $rp = new ReflectionProperty(Application::class, 'isRunningInConsole');
            $old = $rp->getValue($app);
            $this->ctx()->reset();
            $rp->setValue($app, false);
            try {
                $r = [
                    app()->runningInConsole(),
                    Property::query()->count(),
                    HotelAccount::query()->count(),
                    Department::query()->count(),
                    Subscription::query()->count(),
                    PartnerNetwork::query()->count(),
                ];
            } finally {
                $rp->setValue($app, $old);
            }
            return $this->eq($r, [false, 0, 0, 0, 0, 0], 'console flag, properties, accounts, departments, subscriptions, networks');
        });
        $this->t('outside the console, writing without a tenant is refused', function () {
            $app = app();
            $rp = new ReflectionProperty(Application::class, 'isRunningInConsole');
            $old = $rp->getValue($app);
            $this->ctx()->reset();
            $rp->setValue($app, false);
            try {
                return $this->throws(fn () => Region::create(['hotel_account_id' => $this->id('A'), 'code' => 'ZZ', 'name' => 'Blocked']), AuthorizationException::class);
            } finally {
                $rp->setValue($app, $old);
            }
        });
        $this->t('the console is unrestricted again afterwards', fn () => Property::query()->count() >= 8 ?: 'only ' . Property::query()->count() . ' properties visible');
    }

    /* ------------------------------------------------------------------ */
    /* 5. Rank rule, status actions, login blocks                          */
    /* ------------------------------------------------------------------ */

    private function groupStatus(): void
    {
        $this->group('5. Rank rule, status actions and sign-in blocks');

        $st = app(StatusService::class);
        $this->ctx()->reset();

        $this->t('owner (70) may suspend a regional manager (60)', fn () => $this->rolled(function () use ($st) {
            $st->change($this->user('chainA.regional'), 'suspended', 'selftest', $this->user('chainA.owner'));
            return $this->eq($this->user('chainA.regional')->status, 'suspended', 'status');
        }));
        $this->t('a regional manager (60) may not act on the owner (70)', fn () => $this->throws(
            fn () => $st->change($this->user('chainA.owner'), 'suspended', 'x', $this->user('chainA.regional')), AuthorizationException::class));
        $this->t('same rank is blocked (regional manager vs group accountant)', fn () => $this->throws(
            fn () => $st->change($this->user('chainA.accountant'), 'suspended', 'x', $this->user('chainA.regional')), AuthorizationException::class));
        $this->t('nobody changes his own status', fn () => $this->throws(
            fn () => $st->change($this->user('chainA.owner'), 'blocked', 'x', $this->user('chainA.owner')), AuthorizationException::class));
        $this->t('an unknown status is refused', fn () => $this->throws(
            fn () => $st->change($this->user('chainA.regional'), 'banana', null, $this->user('chainA.owner')), InvalidArgumentException::class));

        $this->t('a suspended user cannot sign in, with the reason; reactivating clears it', fn () => $this->rolled(function () use ($st) {
            $owner = $this->user('chainA.owner');
            $st->change($this->user('chainA.regional'), 'suspended', 'audit pending', $owner);
            $r = $st->loginBlockReason($this->user('chainA.regional'));
            if ($r === null || stripos($r, 'suspended') === false || stripos($r, 'audit pending') === false) {
                return 'reason was: ' . var_export($r, true);
            }
            $st->change($this->user('chainA.regional'), 'active', null, $owner);
            return $this->eq($st->loginBlockReason($this->user('chainA.regional')), null, 'reason after reactivating');
        }));
        $this->t('a suspended property blocks the users of that property only', fn () => $this->rolled(function () use ($st) {
            $st->change(Property::query()->find($this->id('isb')), 'suspended', 'maintenance', null);
            $r = $st->loginBlockReason($this->user('isb.frontdesk'));
            if ($r === null || stripos($r, 'property is suspended') === false) {
                return 'front desk reason was: ' . var_export($r, true);
            }
            return $this->eq($st->loginBlockReason($this->user('chainA.owner')), null, 'chain owner reason');
        }));
        $this->t('a suspended hotel account blocks all its users, not the platform owner', fn () => $this->rolled(function () use ($st) {
            $st->change(HotelAccount::query()->find($this->id('A')), 'suspended', 'unpaid', null);
            foreach (['isb.frontdesk', 'chainA.owner', 'chainA.regional'] as $code) {
                $r = $st->loginBlockReason($this->user($code));
                if ($r === null || stripos($r, 'hotel account is suspended') === false) {
                    return $code . ' reason was: ' . var_export($r, true);
                }
            }
            return $this->eq($st->loginBlockReason($this->user('platform.owner')), null, 'platform owner reason');
        }));
        $this->t('a suspended partner network blocks its network admin', fn () => $this->rolled(function () use ($st) {
            $st->change(PartnerNetwork::query()->find($this->id('net')), 'suspended', 'review', null);
            $r = $st->loginBlockReason($this->user('network.admin'));
            return ($r !== null && stripos($r, 'network is suspended') !== false) ? true : 'reason was: ' . var_export($r, true);
        }));
        $this->t('a removed property is reported as removed', fn () => $this->rolled(function () use ($st) {
            $st->remove(Property::query()->find($this->id('isb')), null);
            $r = $st->loginBlockReason($this->user('isb.frontdesk'));
            return ($r !== null && stripos($r, 'removed') !== false) ? true : 'reason was: ' . var_export($r, true);
        }));
        $this->t('remove hides a user, restore brings him back', fn () => $this->rolled(function () use ($st) {
            $st->remove($this->user('isb.housekeeper'), $this->user('chainA.owner'));
            if (User::query()->where('user_code', 'isb.housekeeper')->exists()) {
                return 'removed user is still listed';
            }
            $st->restore(User::withTrashed()->where('user_code', 'isb.housekeeper')->first(), $this->user('chainA.owner'));
            return User::query()->where('user_code', 'isb.housekeeper')->exists() ?: 'restored user is not listed';
        }));
        $this->t('every status action wrote an audit row and an event (inside the rolled-back test)', fn () => $this->rolled(function () use ($st) {
            $a = AuditLog::query()->count();
            $e = DB::table('domain_events')->count();
            $st->change($this->user('chainA.regional'), 'inactive', 'x', $this->user('chainA.owner'));
            return ($this->eq(AuditLog::query()->count(), $a + 1, 'audit rows') === true && DB::table('domain_events')->count() === $e + 1) ? true : 'audit or event row missing';
        }));
        $this->t('all test changes were rolled back', function () {
            $bad = DB::table('users')->whereIn('user_code', ['chainA.regional', 'isb.frontdesk', 'isb.housekeeper'])->where(fn ($q) => $q->where('status', '!=', 'active')->orWhereNotNull('deleted_at'))->count();
            $props = DB::table('properties')->where('id', $this->id('isb'))->where(fn ($q) => $q->where('status', '!=', 'active')->orWhereNotNull('deleted_at'))->count();
            return $this->eq([$bad, $props], [0, 0], 'users changed, property changed');
        });
    }

    /* ------------------------------------------------------------------ */
    /* 6. Plan limits                                                      */
    /* ------------------------------------------------------------------ */

    private function groupPlanLimits(): void
    {
        $this->group('6. Plan limits');

        $svc = app(PlanLimitService::class);
        $this->ctx()->reset();

        $this->t('Starter hotel (1 property) cannot add a second property', fn () => $this->throws(fn () => $svc->assertCanAddProperty($this->id('C')), RuntimeException::class));
        $this->t('the message tells what to do', function () use ($svc) {
            try {
                $svc->assertCanAddProperty($this->id('C'));
            } catch (RuntimeException $e) {
                return stripos($e->getMessage(), 'upgrade') !== false ?: 'message was: ' . $e->getMessage();
            }
            return 'nothing was thrown';
        });
        $this->t('Enterprise chain (unlimited) may add a property', function () use ($svc) {
            $svc->assertCanAddProperty($this->id('A'));
            return true;
        });
        $this->t('usage counts are right for Chain A (4 properties, 560 rooms)', function () use ($svc) {
            $u = $svc->usage($this->id('A'));
            return $this->eq([$u['properties'], $u['rooms']], [4, 560], 'properties, rooms');
        });
        $this->t('user limit is enforced', fn () => $this->rolled(function () use ($svc) {
            DB::table('plans')->where('code', 'starter')->update(['max_users' => 1]);
            return $this->throws(fn () => $svc->assertCanAddUser($this->id('C')), RuntimeException::class);
        }));
    }

    /* ------------------------------------------------------------------ */
    /* 7. Settings inheritance and locks                                   */
    /* ------------------------------------------------------------------ */

    private function groupSettings(): void
    {
        $this->group('7. Settings: inheritance and head-office locks');

        $s = app(SettingsResolver::class);
        $this->ctx()->reset();
        $acc = (string) Str::uuid();
        $reg = (string) Str::uuid();
        $prop = (string) Str::uuid();

        $this->t('a value with no row falls back to the built-in default (trial 180 days)', function () use ($s) {
            $r = $s->resolve('trial.days');
            return ($r['source'] === 'default' || $r['source'] === 'platform') && (int) $r['value'] >= 0 ? true : json_encode($r);
        });
        $this->t('platform -> account -> region -> property: the lowest level wins and says where it came from', fn () => $this->rolled(function () use ($s, $acc, $reg, $prop) {
            $ids = ['account' => $acc, 'region' => $reg, 'property' => $prop];
            $s->set('platform', [], 'selftest.key', 'P');
            $r1 = $s->resolve('selftest.key', $acc, $reg, $prop);
            $s->set('account', $ids, 'selftest.key', 'A');
            $r2 = $s->resolve('selftest.key', $acc, $reg, $prop);
            $s->set('region', $ids, 'selftest.key', 'R');
            $r3 = $s->resolve('selftest.key', $acc, $reg, $prop);
            $s->set('property', $ids, 'selftest.key', 'X');
            $r4 = $s->resolve('selftest.key', $acc, $reg, $prop);
            $other = $s->resolve('selftest.key', $acc, null, (string) Str::uuid());
            $got = [$r1['value'] . ':' . $r1['source'], $r2['value'] . ':' . $r2['source'], $r3['value'] . ':' . $r3['source'], $r4['value'] . ':' . $r4['source'], $other['value'] . ':' . $other['source']];
            return $this->eq($got, ['P:platform', 'A:account', 'R:region', 'X:property', 'A:account'], 'values and sources');
        }));
        $this->t('a locked platform value cannot be overridden below', fn () => $this->rolled(function () use ($s, $acc) {
            $s->set('platform', [], 'selftest.lock', 'L', true);
            $t = $this->throws(fn () => $s->set('account', ['account' => $acc], 'selftest.lock', 'changed'), RuntimeException::class);
            if ($t !== true) {
                return $t;
            }
            $r = $s->resolve('selftest.lock', $acc);
            return $this->eq([$r['value'], $r['locked'], $r['source']], ['L', true, 'platform'], 'value, locked, source');
        }));
        $this->t('an account lock stops its properties but not other accounts', fn () => $this->rolled(function () use ($s, $acc) {
            $p = (string) Str::uuid();
            $s->set('account', ['account' => $acc], 'selftest.chainlock', 'chain', true);
            $t = $this->throws(fn () => $s->set('property', ['account' => $acc, 'property' => $p], 'selftest.chainlock', 'mine'), RuntimeException::class);
            if ($t !== true) {
                return $t;
            }
            $otherAcc = (string) Str::uuid();
            $s->set('account', ['account' => $otherAcc], 'selftest.chainlock', 'other');
            return $this->eq($s->resolve('selftest.chainlock', $otherAcc)['value'], 'other', 'other account value');
        }));
        $this->t('the test settings were rolled back', fn () => $this->eq(DB::table('settings')->where('setting_key', 'like', 'selftest.%')->count(), 0, 'leftover rows'));
    }

    /* ------------------------------------------------------------------ */
    /* 8. Money                                                            */
    /* ------------------------------------------------------------------ */

    private function groupMoney(): void
    {
        $this->group('8. Money (integer minor units)');

        $this->t('format 2500 USD -> "USD 25.00"', fn () => $this->eq(Money::format(2500, 'USD'), 'USD 25.00', 'format'));
        $this->t('no decimals for JPY, three for KWD', fn () => $this->eq([Money::format(500, 'JPY'), Money::format(1234, 'KWD')], ['JPY 500', 'KWD 1.234'], 'formats'));
        $this->t('thousands separators and negatives', fn () => $this->eq([Money::format(123456789, 'USD'), Money::format(-5, 'USD')], ['USD 1,234,567.89', 'USD -0.05'], 'formats'));
        $this->t('text to minor units without floats', fn () => $this->eq([Money::toMinor('25.50', 'USD'), Money::toMinor('0.005', 'USD'), Money::toMinor('-1.005', 'USD'), Money::toMinor('7', 'JPY'), Money::toMinor('1.2345', 'KWD')], [2550, 1, -101, 7, 1235], 'conversions'));
        $this->t('nonsense input is refused', fn () => $this->throws(fn () => Money::toMinor('12,50', 'USD'), InvalidArgumentException::class));
    }

    /* ------------------------------------------------------------------ */
    /* 9. Audit chain                                                      */
    /* ------------------------------------------------------------------ */

    private function groupAudit(): void
    {
        $this->group('9. Audit log: hash chain and append-only');

        $audit = app(AuditService::class);
        $this->ctx()->reset();

        $this->t('the whole existing chain verifies', function () use ($audit) {
            [$ok, $n, $broken] = $audit->verifyChain();
            return $ok ?: 'broken at row ' . $broken . ' (after ' . $n . ' rows)';
        });
        $this->t('new rows extend the chain; changing one is detected', fn () => $this->rolled(function () use ($audit) {
            $a = $audit->log('selftest.one', null, ['n' => 1, 'b' => ['y' => 2, 'x' => 1]]);
            $b = $audit->log('selftest.two', null, ['n' => 2]);
            if ($b->prev_hash !== $a->hash) {
                return 'the second row does not point at the first';
            }
            [$ok] = $audit->verifyChain();
            if (!$ok) {
                return 'chain broke after honest writes';
            }
            DB::table('audit_logs')->where('id', $a->id)->update(['action' => 'selftest.tampered']);
            [$ok2, , $broken] = $audit->verifyChain();
            return (!$ok2 && $broken === $a->id) ? true : 'tampering was not detected';
        }));
        $this->t('audit rows cannot be updated', fn () => $this->rolled(function () use ($audit) {
            $a = $audit->log('selftest.append', null);
            return $this->throws(fn () => $a->update(['action' => 'changed']), LogicException::class);
        }));
        $this->t('audit rows cannot be deleted', fn () => $this->rolled(function () use ($audit) {
            $a = $audit->log('selftest.append2', null);
            return $this->throws(fn () => $a->delete(), LogicException::class);
        }));
        $this->t('the chain still verifies after the rolled-back tests', function () use ($audit) {
            [$ok, $n, $broken] = $audit->verifyChain();
            return $ok ?: 'broken at row ' . $broken;
        });
    }

    /* ------------------------------------------------------------------ */
    /* 10. Unique hotel name and e-mail                                    */
    /* ------------------------------------------------------------------ */

    private function groupUnique(): void
    {
        $this->group('10. A hotel name and a hotel e-mail can be registered only once');
        $this->ctx()->reset();

        $name = (string) DB::table('hotel_accounts')->whereNull('deleted_at')->value('name');
        $email = (string) DB::table('hotel_accounts')->whereNull('deleted_at')->value('email');

        if ($name === '') {
            $this->skip('unique name and e-mail', 'no hotel account exists yet');
            return;
        }

        $row = function (array $over) {
            $now = now()->utc()->format('Y-m-d H:i:s');
            return array_merge(['id' => (string) Str::uuid(), 'name' => 'Selftest Hotel ' . Str::random(6), 'slug' => 'selftest-' . Str::lower(Str::random(8)), 'email' => 'st-' . Str::lower(Str::random(8)) . '@selftest.test', 'created_at' => $now, 'updated_at' => $now], $over);
        };

        $this->t('the same hotel name is refused by the database', fn () => $this->rolled(fn () => $this->throws(fn () => DB::transaction(fn () => DB::table('hotel_accounts')->insert($row(['name' => $name]))), QueryException::class)));
        $this->t('the same e-mail is refused by the database', fn () => $this->rolled(fn () => $this->throws(fn () => DB::transaction(fn () => DB::table('hotel_accounts')->insert($row(['email' => $email]))), QueryException::class)));
        $this->t('a new name and e-mail are accepted (and rolled back)', fn () => $this->rolled(function () use ($row) {
            DB::table('hotel_accounts')->insert($row([]));
            return true;
        }));
    }

    /* ------------------------------------------------------------------ */
    /* 11. Version markers                                                 */
    /* ------------------------------------------------------------------ */

    private function groupVersion(): void
    {
        $this->group('11. Version markers');

        $this->t('marker file and database marker agree', function () {
            $file = storage_path('app/Dahiinn_version.json');
            if (!is_file($file)) {
                return 'storage/app/Dahiinn_version.json is missing';
            }
            $fileV = json_decode((string) file_get_contents($file), true)['version'] ?? null;
            $dbV = DB::table('dahiinn_meta')->where('meta_key', 'version')->value('meta_value');
            return ($fileV !== null && $fileV === $dbV) ? true : 'file=' . var_export($fileV, true) . ' database=' . var_export($dbV, true);
        });
    }

    /* ------------------------------------------------------------------ */
    /* 12. Pages through the real HTTP kernel                              */
    /* ------------------------------------------------------------------ */

    /* ------------------------------------------------------------------ */
    /* 13. Permissions, rank rule, reach (sub-phase 1.2)                    */
    /* ------------------------------------------------------------------ */

    private function groupPermissions(): void
    {
        $this->group('13. Permissions, rank rule and property reach (sub-phase 1.2)');
        PermissionService::flush();
        $perm = app(PermissionService::class);
        $policy = app(AccessPolicy::class);
        $identity = app(IdentityService::class);

        $this->t('every screen has a view action and every default names a real screen and action', function () {
            foreach (Screens::all() as $k => $s) {
                if (!in_array('view', $s['actions'], true)) {
                    return $k . ' has no view action';
                }
            }
            foreach (array_keys(Roles::all()) as $role) {
                foreach (PermissionDefaults::forRole($role) as $screen => $actions) {
                    foreach ($actions as $a) {
                        if (!Screens::has($screen, $a)) {
                            return 'default of ' . $role . ' names an unknown ' . $screen . '.' . $a;
                        }
                    }
                }
            }
            return true;
        });

        $this->t('chain owner holds every permission with reach "all"', function () use ($perm) {
            $u = $this->user('chainA.owner');
            foreach (Screens::all() as $k => $s) {
                foreach ($s['actions'] as $a) {
                    $l = $perm->level($u, $k, $a);
                    if ($l !== 'all') {
                        return $k . '.' . $a . ' has reach "' . $l . '"';
                    }
                }
            }
            return true;
        });

        $this->t('front desk agent holds no administration permission', function () use ($perm) {
            $u = $this->user('isb.frontdesk');
            foreach (Screens::all() as $k => $s) {
                foreach ($s['actions'] as $a) {
                    if ($perm->level($u, $k, $a) !== 'none') {
                        return $k . '.' . $a . ' is not "none"';
                    }
                }
            }
            return true;
        });

        $this->t('general manager: users add with reach "this", properties view but not add or approve, roles view but not edit', function () use ($perm) {
            $u = $this->user('isb.gm');
            $want = ['users.add' => 'this', 'users.delete' => 'this', 'properties.view' => 'this', 'properties.edit' => 'this',
                'properties.add' => 'none', 'properties.approve' => 'none', 'properties.delete' => 'none', 'roles.view' => 'this', 'roles.edit' => 'none'];
            foreach ($want as $k => $level) {
                [$s, $a] = explode('.', $k);
                $got = $perm->level($u, $s, $a);
                if ($got !== $level) {
                    return $k . ': expected "' . $level . '", got "' . $got . '"';
                }
            }
            return true;
        });

        $this->t('regional manager reaches exactly Islamabad and Lahore; group accountant reaches all 4 properties', function () use ($perm) {
            $r = $this->user('chainA.regional');
            $ids = $perm->propertyIds($r, 'properties', 'view');
            sort($ids);
            $want = [$this->id('isb'), $this->id('lhr')];
            sort($want);
            if ($ids !== $want) {
                return 'regional manager reaches ' . count($ids) . ' properties, the wrong ones';
            }
            if ($perm->level($r, 'users', 'add') !== 'none') {
                return 'regional manager may add users by default';
            }
            $a = $this->user('chainA.accountant');
            return $this->eq(count($perm->propertyIds($a, 'properties', 'view')), 4, 'accountant reach');
        });

        $this->t('platform owner and staff hold everything; the network admin holds nothing', function () use ($perm) {
            foreach (['platform.owner', 'platform.staff'] as $code) {
                if ($perm->level($this->user($code), 'properties', 'add') !== 'all') {
                    return $code . ' lacks properties.add';
                }
            }
            return $perm->level($this->user('network.admin'), 'users', 'view') === 'none' ? true : 'network admin has a hotel permission';
        });

        $this->t('a role grant widens or removes a permission, and is removed again cleanly', fn () => $this->rolled(function () use ($perm) {
            $owner = $this->user('chainA.owner');
            $acc = $this->id('A');
            $fd = $this->user('isb.frontdesk');
            $perm->saveMatrix($owner, $acc, 'role', 'front_desk_agent', ['users' => ['scope' => 'all', 'actions' => ['view']]]);
            $l = $perm->level($fd, 'users', 'view');
            if ($l !== 'this') {
                return 'after the grant the front desk agent has reach "' . $l . '" (a one-property person can only have "this")';
            }
            $perm->saveMatrix($owner, $acc, 'role', 'front_desk_agent', []);
            $l = $perm->level($fd, 'users', 'view');
            $left = DB::table('permission_grants')->where('hotel_account_id', $acc)->where('subject', 'front_desk_agent')->count();
            return ($l === 'none' && $left === 0) ? true : 'after the revoke: reach "' . $l . '", ' . $left . ' grant rows left';
        }));

        $this->t('a personal grant overrides the role for that person only', fn () => $this->rolled(function () use ($perm) {
            $owner = $this->user('chainA.owner');
            $acc = $this->id('A');
            $hk = $this->user('isb.housekeeper');
            $fd = $this->user('isb.frontdesk');
            $perm->saveMatrix($owner, $acc, 'user', (string) $hk->id, ['login_history' => ['scope' => 'this', 'actions' => ['view']]]);
            if ($perm->level($hk, 'login_history', 'view') !== 'this') {
                return 'the housekeeper did not get the personal grant';
            }
            return $perm->level($fd, 'login_history', 'view') === 'none' ? true : 'the grant leaked to another person with the same kind of role';
        }));

        $this->t('a manager cannot give what he does not hold, and his reach is clamped to his own', fn () => $this->rolled(function () use ($perm) {
            $gm = $this->user('isb.gm');
            $fd = $this->user('isb.frontdesk');
            $perm->saveMatrix($gm, $this->id('A'), 'user', (string) $fd->id, [
                'properties' => ['scope' => 'all', 'actions' => ['view', 'add', 'approve']],
                'users' => ['scope' => 'all', 'actions' => ['view']],
            ]);
            foreach (['properties.add', 'properties.approve'] as $k) {
                [$s, $a] = explode('.', $k);
                if ($perm->level($fd, $s, $a) !== 'none') {
                    return 'the manager gave ' . $k . ' that he does not hold himself';
                }
            }
            if ($perm->level($fd, 'properties', 'view') !== 'this' || $perm->level($fd, 'users', 'view') !== 'this') {
                return 'a permission he does hold was not granted, or its reach is wrong';
            }
            return true;
        }));

        $this->t('role changes need rank above the role and "all properties" reach', function () use ($perm) {
            $owner = $this->user('chainA.owner');
            $gm = $this->user('isb.gm');
            $acc = $this->id('A');
            foreach ([
                'general manager changing a role' => fn () => $perm->saveMatrix($gm, $acc, 'role', 'housekeeper', []),
                'owner changing the chain owner role' => fn () => $perm->saveMatrix($owner, $acc, 'role', 'chain_owner', []),
                'owner changing a platform role' => fn () => $perm->saveMatrix($owner, $acc, 'role', 'platform_staff', []),
                'owner changing his own record' => fn () => $perm->saveMatrix($owner, $acc, 'user', (string) $owner->id, []),
                'owner changing another hotel account' => fn () => $perm->saveMatrix($owner, $this->id('B'), 'role', 'housekeeper', []),
            ] as $label => $fn) {
                $r = $this->throws($fn, AuthorizationException::class);
                if ($r !== true) {
                    return $label . ': ' . $r;
                }
            }
            return true;
        });

        $this->t('chain owner may change the property GM role', fn () => $this->rolled(function () use ($perm) {
            $perm->saveMatrix($this->user('chainA.owner'), $this->id('A'), 'role', 'property_gm', ['users' => ['scope' => 'this', 'actions' => ['view']]]);
            $gm = $this->user('isb.gm');
            return ($perm->level($gm, 'users', 'add') === 'none' && $perm->level($gm, 'users', 'view') === 'this') ? true : 'the role change did not take effect';
        }));

        $this->t('chain owner sees every person of his hotel below rank 70 and nobody else', function () use ($policy) {
            $owner = $this->user('chainA.owner');
            $rows = $policy->visibleUsers($owner, 'users', 'view')->get();
            $codes = $rows->pluck('user_code')->all();
            foreach ($rows as $r) {
                if ((string) $r->hotel_account_id !== $this->id('A')) {
                    return $r->user_code . ' belongs to another hotel';
                }
                if ((int) $r->rank >= 70) {
                    return $r->user_code . ' is not ranked below the owner';
                }
            }
            foreach (['isb.frontdesk', 'isb.housekeeper', 'isb.gm', 'chainA.regional', 'chainA.accountant'] as $c) {
                if (!in_array($c, $codes, true)) {
                    return $c . ' is missing from the list';
                }
            }
            return in_array('chainA.owner', $codes, true) ? 'the owner sees himself' : true;
        });

        $this->t('general manager sees only people of his own property below his rank', function () use ($policy) {
            $gm = $this->user('isb.gm');
            $rows = $policy->visibleUsers($gm, 'users', 'view')->get();
            $codes = $rows->pluck('user_code')->all();
            foreach ($rows as $r) {
                if ((string) $r->home_property_id !== $this->id('isb') || (int) $r->rank >= 50) {
                    return $r->user_code . ' should not be visible';
                }
            }
            foreach (['isb.frontdesk', 'isb.housekeeper'] as $c) {
                if (!in_array($c, $codes, true)) {
                    return $c . ' is missing';
                }
            }
            return true;
        });

        $this->t('property reach: GM cannot manage a Lahore person; regional manager can (Lahore) but not Karachi; nobody manages himself or another hotel', fn () => $this->rolled(function () use ($policy, $identity) {
            $owner = $this->user('chainA.owner');
            $gm = $this->user('isb.gm');
            $reg = $this->user('chainA.regional');
            [$lhr] = $identity->createUser($owner, ['user_code' => 'selftest.lhr1', 'name' => 'Selftest Lahore', 'role_key' => 'front_desk_agent', 'home_property_id' => $this->id('lhr')]);
            [$khi] = $identity->createUser($owner, ['user_code' => 'selftest.khi1', 'name' => 'Selftest Karachi', 'role_key' => 'front_desk_agent', 'home_property_id' => $this->id('khi')]);
            $hOwner = $this->user('horizon.owner');
            [$lon] = $identity->createUser($hOwner, ['user_code' => 'selftest.lon1', 'name' => 'Selftest London', 'role_key' => 'front_desk_agent', 'home_property_id' => $this->id('lon')]);

            $checks = [
                'GM on a Lahore person' => [$policy->canManageUser($gm, $lhr, 'edit'), false],
                'owner on a Lahore person' => [$policy->canManageUser($owner, $lhr, 'edit'), true],
                'owner on a Karachi person' => [$policy->canManageUser($owner, $khi, 'edit'), true],
                'owner on a person of another hotel' => [$policy->canManageUser($owner, $lon, 'edit'), false],
                'owner on himself' => [$policy->canManageUser($owner, $owner, 'edit'), false],
                'owner on a peer-ranked owner of another hotel' => [$policy->canManageUser($owner, $hOwner, 'edit'), false],
            ];
            foreach ($checks as $label => [$got, $want]) {
                if ($got !== $want) {
                    return $label . ': expected ' . var_export($want, true);
                }
            }
            // A regional manager has no users.edit by default; give it by a role grant and test the reach.
            app(PermissionService::class)->saveMatrix($owner, $this->id('A'), 'role', 'regional_manager', ['users' => ['scope' => 'selected', 'actions' => ['view', 'edit']]]);
            if ($policy->canManageUser($reg, $lhr, 'edit') !== true) {
                return 'regional manager should reach the Lahore person once he has users.edit';
            }
            if ($policy->canManageUser($reg, $khi, 'edit') !== false) {
                return 'regional manager reaches a Karachi person, which is outside his properties';
            }
            return true;
        }));

        $this->t('assignable roles follow rank and reach', function () use ($policy) {
            $ownerRoles = array_keys($policy->assignableRoles($this->user('chainA.owner')));
            foreach (['regional_manager', 'property_gm', 'front_desk_agent', 'supplier'] as $r) {
                if (!in_array($r, $ownerRoles, true)) {
                    return 'the owner cannot give ' . $r;
                }
            }
            foreach (['chain_owner', 'platform_owner', 'platform_staff', 'network_admin', 'guest'] as $r) {
                if (in_array($r, $ownerRoles, true)) {
                    return 'the owner may give ' . $r;
                }
            }
            $gmRoles = array_keys($policy->assignableRoles($this->user('isb.gm')));
            foreach (['front_desk_agent', 'housekeeper', 'hr_manager'] as $r) {
                if (!in_array($r, $gmRoles, true)) {
                    return 'the GM cannot give ' . $r;
                }
            }
            foreach (['regional_manager', 'property_gm', 'supplier', 'chain_owner'] as $r) {
                if (in_array($r, $gmRoles, true)) {
                    return 'the GM may give ' . $r;
                }
            }
            return true;
        });
    }

    /* ------------------------------------------------------------------ */
    /* 14. Sign-in, history, passwords (sub-phase 1.2)                      */
    /* ------------------------------------------------------------------ */

    private function fakeRequest(string $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36'): Request
    {
        return Request::create('/login', 'POST', [], [], [], ['REMOTE_ADDR' => '203.0.113.9', 'HTTP_USER_AGENT' => $ua]);
    }

    private function groupIdentity(): void
    {
        $this->group('14. Passwords, users, sign-in and history (sub-phase 1.2)');
        PermissionService::flush();

        $this->t('identity tables and columns exist (login_history, permission_grants, password age, lock, last address)', function () {
            foreach (['login_history', 'permission_grants'] as $t) {
                if (!Schema::hasTable($t)) {
                    return 'table ' . $t . ' is missing';
                }
            }
            foreach (['password_changed_at', 'failed_login_count', 'locked_until', 'last_login_ip', 'must_change_password'] as $c) {
                if (!Schema::hasColumn('users', $c)) {
                    return 'users.' . $c . ' is missing';
                }
            }
            return true;
        });
        $identity = app(IdentityService::class);
        $history = app(LoginHistoryService::class);
        $login = app(LoginService::class);

        $this->t('password rules: short, no capital, no digit, User ID inside and common passwords are refused; a good one passes', function () {
            $bad = ['Ab1', 'alllowercase123', 'ALLUPPERCASE123', 'NoDigitsHereAtAll', 'Xisb.gmXX12345', 'Password123'];
            foreach ($bad as $p) {
                if (!PasswordPolicy::errors($p, 'isb.gm')) {
                    return '"' . $p . '" was accepted';
                }
            }
            return PasswordPolicy::errors('Brand-New-Pass-77', 'isb.gm') ? 'a good password was refused' : true;
        });

        $this->t('generated temporary passwords always pass the rules (300 tries) and are different', function () {
            $seen = [];
            for ($i = 0; $i < 300; $i++) {
                $p = PasswordPolicy::generate();
                if (PasswordPolicy::errors($p, 'selftest')) {
                    return '"' . $p . '" breaks the rules';
                }
                $seen[$p] = true;
            }
            return count($seen) === 300 ? true : 'duplicates were generated';
        });

        $this->t('device reading: Chrome on Windows, Safari on iPhone, Firefox on Android tablet, empty', function () {
            $cases = [
                ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36', ['Chrome', 'Windows', 'desktop']],
                ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1', ['Safari', 'iOS', 'mobile']],
                ['Mozilla/5.0 (Android 14; Tablet; rv:127.0) Gecko/127.0 Firefox/127.0', ['Firefox', 'Android', 'tablet']],
                ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0', ['Edge', 'Windows', 'desktop']],
                ['', [null, null, null]],
            ];
            foreach ($cases as [$ua, $want]) {
                $got = LoginHistoryService::parseAgent($ua);
                if ($got !== $want) {
                    return 'for "' . substr($ua, 0, 40) . '": ' . json_encode($got);
                }
            }
            return true;
        });

        $this->t('chain owner creates a person: temporary password, must change it, rank and scope from the role, audit row', fn () => $this->rolled(function () use ($identity) {
            $owner = $this->user('chainA.owner');
            [$u, $pw] = $identity->createUser($owner, ['user_code' => 'selftest.fd1', 'name' => 'Selftest Desk', 'email' => 'selftest.fd1@demo.dahiinn.test', 'role_key' => 'front_desk_agent', 'home_property_id' => $this->id('lhr')]);
            if (!$u->must_change_password) {
                return 'must_change_password is not set';
            }
            if (PasswordPolicy::errors($pw, 'selftest.fd1')) {
                return 'the temporary password breaks the password rules';
            }
            if (!Hash::check($pw, (string) User::query()->find($u->id)->password)) {
                return 'the temporary password does not match the stored hash';
            }
            if ((int) $u->rank !== 30 || $u->scope !== 'property' || (string) $u->home_property_id !== $this->id('lhr') || (string) $u->hotel_account_id !== $this->id('A')) {
                return 'rank, scope, property or hotel account is wrong';
            }
            if (!DB::table('audit_logs')->where('action', 'user.created')->where('subject_id', (string) $u->id)->exists()) {
                return 'no audit row was written';
            }
            return true;
        }));

        $this->t('a person with several properties gets exactly those properties in his context', fn () => $this->rolled(function () use ($identity) {
            $owner = $this->user('chainA.owner');
            [$u] = $identity->createUser($owner, ['user_code' => 'selftest.reg1', 'name' => 'Selftest Regional', 'role_key' => 'regional_manager', 'property_ids' => [$this->id('khi'), $this->id('dxb')]]);
            $this->ctx()->initForUser($u);
            $allowed = $this->ctx()->allowedPropertyIds();
            sort($allowed);
            $want = [$this->id('khi'), $this->id('dxb')];
            sort($want);
            $this->ctx()->reset();
            return $allowed === $want ? true : 'the context allows ' . count($allowed) . ' properties, not the two chosen';
        }));

        $this->t('creating is refused: higher role, wrong property, role beyond reach, duplicate User ID, full plan', fn () => $this->rolled(function () use ($identity) {
            $owner = $this->user('chainA.owner');
            $gm = $this->user('isb.gm');
            $base = ['name' => 'Selftest', 'role_key' => 'front_desk_agent', 'home_property_id' => $this->id('isb')];
            $tests = [
                'owner giving the chain owner role' => [fn () => $identity->createUser($owner, ['user_code' => 'selftest.x1', 'role_key' => 'chain_owner'] + $base), AuthorizationException::class],
                'GM creating in Lahore' => [fn () => $identity->createUser($gm, ['user_code' => 'selftest.x2', 'home_property_id' => $this->id('lhr')] + $base), AuthorizationException::class],
                'GM giving the regional manager role' => [fn () => $identity->createUser($gm, ['user_code' => 'selftest.x3', 'role_key' => 'regional_manager', 'property_ids' => [$this->id('isb')]] + $base), AuthorizationException::class],
                'front desk agent creating anybody' => [fn () => $identity->createUser($this->user('isb.frontdesk'), ['user_code' => 'selftest.x4'] + $base), AuthorizationException::class],
                'duplicate User ID' => [fn () => $identity->createUser($owner, ['user_code' => 'isb.gm'] + $base), InvalidArgumentException::class],
                'bad User ID' => [fn () => $identity->createUser($owner, ['user_code' => 'a b'] + $base), InvalidArgumentException::class],
            ];
            foreach ($tests as $label => [$fn, $class]) {
                $r = $this->throws($fn, $class);
                if ($r !== true) {
                    return $label . ': ' . $r;
                }
            }
            $planId = DB::table('hotel_accounts')->where('id', $this->id('A'))->value('plan_id');
            $used = DB::table('users')->where('hotel_account_id', $this->id('A'))->whereNull('deleted_at')->count();
            DB::table('plans')->where('id', $planId)->update(['max_users' => $used]);
            $r = $this->throws(fn () => $identity->createUser($owner, ['user_code' => 'selftest.x5'] + $base), RuntimeException::class);
            return $r === true ? true : 'full plan: ' . $r;
        }));

        $this->t('editing a person: role and property change together; the rank rule blocks a higher or equal target', fn () => $this->rolled(function () use ($identity) {
            $owner = $this->user('chainA.owner');
            $fd = $this->user('isb.frontdesk');
            $changed = $identity->updateUser($owner, $fd, ['name' => 'Desk Renamed', 'role_key' => 'cashier', 'home_property_id' => $this->id('lhr')]);
            $fd = User::query()->find($fd->id);
            if ($fd->role_key !== 'cashier' || (string) $fd->home_property_id !== $this->id('lhr') || $fd->name !== 'Desk Renamed' || !$changed) {
                return 'the changes were not saved';
            }
            $r = $this->throws(fn () => $identity->updateUser($this->user('isb.gm'), $fd, ['name' => 'x', 'role_key' => 'cashier', 'home_property_id' => $this->id('isb')]), AuthorizationException::class);
            if ($r !== true) {
                return 'GM editing a Lahore person: ' . $r;
            }
            return $this->throws(fn () => $identity->updateUser($owner, $this->user('chainA.regional'), ['name' => 'x', 'role_key' => 'chain_owner']), AuthorizationException::class);
        }));

        $this->t('password reset by a manager: new temporary password, must change, old one dead, history row; refused for higher rank and for himself', fn () => $this->rolled(function () use ($identity) {
            $owner = $this->user('chainA.owner');
            $fd = $this->user('isb.frontdesk');
            $fd->forceFill(['password' => 'Old-Password-123x'])->save();
            $pw = $identity->resetPassword($owner, $fd, $this->fakeRequest());
            $fd = User::query()->find($fd->id);
            if (!$fd->must_change_password || !Hash::check($pw, (string) $fd->password) || Hash::check('Old-Password-123x', (string) $fd->password)) {
                return 'the reset did not set a new temporary password';
            }
            if (!DB::table('login_history')->where('user_id', (string) $fd->id)->where('event', 'password_reset')->exists()) {
                return 'no history row for the reset';
            }
            foreach ([
                'GM resetting the regional manager' => fn () => $identity->resetPassword($this->user('isb.gm'), $this->user('chainA.regional')),
                'owner resetting himself' => fn () => $identity->resetPassword($owner, $owner),
                'platform staff resetting the original owner' => fn () => $identity->forceReset($this->user('platform.staff'), $this->user('platform.owner')),
            ] as $label => $fn) {
                $r = $this->throws($fn, AuthorizationException::class);
                if ($r !== true) {
                    return $label . ': ' . $r;
                }
            }
            return true;
        }));

        $this->t('changing your own password: wrong current, weak new, same as current are refused; success clears the forced change and writes history', fn () => $this->rolled(function () use ($identity) {
            $u = $this->user('isb.frontdesk');
            $u->forceFill(['password' => 'Start-Pass-2026x', 'must_change_password' => true])->save();
            $u = User::query()->find($u->id);
            foreach ([
                'wrong current password' => fn () => $identity->changeOwnPassword($u, 'nope', 'Brand-New-Pass-77'),
                'weak new password' => fn () => $identity->changeOwnPassword($u, 'Start-Pass-2026x', 'short1A'),
                'same as current' => fn () => $identity->changeOwnPassword($u, 'Start-Pass-2026x', 'Start-Pass-2026x'),
                'User ID inside the password' => fn () => $identity->changeOwnPassword($u, 'Start-Pass-2026x', 'Xisb.frontdesk123'),
            ] as $label => $fn) {
                $r = $this->throws($fn, ValidationException::class);
                if ($r !== true) {
                    return $label . ': ' . $r;
                }
            }
            $identity->changeOwnPassword($u, 'Start-Pass-2026x', 'Brand-New-Pass-77', $this->fakeRequest());
            $u = User::query()->find($u->id);
            if ($u->must_change_password || $u->password_changed_at === null || !Hash::check('Brand-New-Pass-77', (string) $u->password)) {
                return 'the password change was not saved correctly';
            }
            return DB::table('login_history')->where('user_id', (string) $u->id)->where('event', 'password_changed')->exists() ? true : 'no history row';
        }));

        $this->t('sign-in: wrong password and unknown User ID give the same message; success is recorded with address and device', fn () => $this->rolled(function () use ($login) {
            $u = $this->user('isb.frontdesk');
            $u->forceFill(['password' => 'Start-Pass-2026x', 'failed_login_count' => 0, 'locked_until' => null])->save();
            $req = $this->fakeRequest();
            RateLimiter::clear($login->throttleKey('isb.frontdesk', $req->ip()));
            RateLimiter::clear($login->throttleKey('nobody.here', $req->ip()));

            $a = $login->attempt($req, 'isb.frontdesk', 'wrong-password');
            $b = $login->attempt($req, 'nobody.here', 'wrong-password');
            if ($a['ok'] || $b['ok'] || $a['message'] !== $b['message']) {
                return 'the two failures are different: ' . var_export($a['message'], true) . ' / ' . var_export($b['message'], true);
            }
            $ok = $login->attempt($req, 'isb.frontdesk', 'Start-Pass-2026x');
            if (!$ok['ok']) {
                return 'a correct sign-in failed: ' . $ok['message'];
            }
            $row = DB::table('login_history')->where('user_id', (string) $u->id)->where('event', 'success')->orderByDesc('created_at')->first();
            if (!$row || $row->ip !== '203.0.113.9' || $row->browser !== 'Chrome' || $row->os !== 'Windows' || $row->device !== 'desktop') {
                return 'the success row is missing or has no address and device';
            }
            return DB::table('login_history')->where('event', 'failed')->where('user_code', 'nobody.here')->exists() ? true : 'the unknown-user failure was not recorded';
        }));

        $this->t('ten wrong passwords lock the login; the lock shows only after the correct password; unlocking works', fn () => $this->rolled(function () use ($login) {
            $u = $this->user('isb.frontdesk');
            $u->forceFill(['password' => 'Start-Pass-2026x', 'failed_login_count' => 0, 'locked_until' => null, 'status' => 'active'])->save();
            $req = $this->fakeRequest();
            $key = $login->throttleKey('isb.frontdesk', $req->ip());
            for ($i = 0; $i < 10; $i++) {
                RateLimiter::clear($key);
                $r = $login->attempt($req, 'isb.frontdesk', 'wrong-' . $i);
                if (stripos((string) $r['message'], 'locked') !== false) {
                    return 'a wrong password already told that the login is locked';
                }
            }
            RateLimiter::clear($key);
            $r = $login->attempt($req, 'isb.frontdesk', 'Start-Pass-2026x');
            if ($r['ok'] || stripos((string) $r['message'], 'locked') === false) {
                return 'after ten failures the correct password did not report the lock: ' . var_export($r['message'], true);
            }
            if (!DB::table('login_history')->where('user_id', (string) $u->id)->where('event', 'locked')->exists()) {
                return 'no "locked" history row';
            }
            DB::table('users')->where('id', $u->id)->update(['locked_until' => null]);
            RateLimiter::clear($key);
            $r = $login->attempt($req, 'isb.frontdesk', 'Start-Pass-2026x');
            if (!$r['ok'] || (int) User::query()->find($u->id)->failed_login_count !== 0) {
                return 'after unlocking the sign-in or the counter is wrong';
            }
            return true;
        }));

        $this->t('a suspended login: reason shown only after the correct password', fn () => $this->rolled(function () use ($login) {
            $u = $this->user('isb.frontdesk');
            $u->forceFill(['password' => 'Start-Pass-2026x', 'failed_login_count' => 0, 'locked_until' => null])->save();
            DB::table('users')->where('id', $u->id)->update(['status' => 'suspended', 'status_reason' => 'selftest reason']);
            $req = $this->fakeRequest();
            $key = $login->throttleKey('isb.frontdesk', $req->ip());
            RateLimiter::clear($key);
            $w = $login->attempt($req, 'isb.frontdesk', 'wrong-password');
            if (stripos((string) $w['message'], 'suspended') !== false) {
                return 'the status leaked before the correct password';
            }
            RateLimiter::clear($key);
            $c = $login->attempt($req, 'isb.frontdesk', 'Start-Pass-2026x');
            if ($c['ok'] || stripos((string) $c['message'], 'suspended') === false) {
                return 'the reason was not shown after the correct password: ' . var_export($c['message'], true);
            }
            return DB::table('login_history')->where('user_id', (string) $u->id)->where('event', 'blocked')->exists() ? true : 'no "blocked" history row';
        }));

        $this->t('sign-in history shows a manager only the people he may see (own hotel, below his rank, inside his reach)', fn () => $this->rolled(function () use ($history) {
            $fd = $this->user('isb.frontdesk');
            $reg = $this->user('chainA.regional');
            $hOwner = $this->user('horizon.owner');
            $req = $this->fakeRequest();
            foreach ([$fd, $reg, $hOwner] as $u) {
                $history->record('success', $u, (string) $u->user_code, $req);
            }
            $owner = $this->user('chainA.owner');
            $gm = $this->user('isb.gm');

            $ownerCodes = $history->listFor($owner)->pluck('h.user_code')->all();
            if (!in_array('isb.frontdesk', $ownerCodes, true) || !in_array('chainA.regional', $ownerCodes, true)) {
                return 'the owner does not see events of his own people';
            }
            if (in_array('horizon.owner', $ownerCodes, true)) {
                return 'the owner sees an event of another hotel';
            }
            $gmCodes = $history->listFor($gm)->pluck('h.user_code')->all();
            if (!in_array('isb.frontdesk', $gmCodes, true)) {
                return 'the GM does not see his own front desk agent';
            }
            if (in_array('chainA.regional', $gmCodes, true) || in_array('horizon.owner', $gmCodes, true)) {
                return 'the GM sees events of a higher-ranked or foreign person';
            }
            if (count($history->listFor($this->user('isb.frontdesk'))->get()) !== 0) {
                return 'a front desk agent sees the history screen';
            }
            $all = $history->listAll()->pluck('h.user_code')->all();
            return in_array('horizon.owner', $all, true) ? true : 'the platform list misses an event';
        }));

        $this->t('idle timeout: signs out after the limit, keeps a recent session, allows longer for "keep me signed in"', fn () => $this->rolled(function () {
            $user = $this->user('isb.frontdesk');
            $guard = Auth::guard('web');
            $mw = app(IdleTimeout::class);
            $next = fn ($r) => response('next');

            $run = function (int $idleSeconds, bool $remembered) use ($guard, $user, $mw, $next) {
                $guard->setUser($user);
                $store = new \Illuminate\Session\Store('selftest', new \Illuminate\Session\ArraySessionHandler(120));
                $store->start();
                $store->put('dahiinn.last_activity', time() - $idleSeconds);
                $store->put('dahiinn.remembered', $remembered);
                $req = Request::create('/home');
                $req->setLaravelSession($store);
                return $mw->handle($req, $next);
            };

            $r = $run(3600, false);
            if (!($r instanceof \Illuminate\Http\RedirectResponse) || strpos((string) $r->headers->get('Location'), '/login') === false) {
                return 'an hour of silence did not send the person to the login page';
            }
            if (!DB::table('login_history')->where('user_id', (string) $user->id)->where('event', 'timeout')->exists()) {
                return 'no "timeout" history row';
            }
            $r = $run(60, false);
            if ($r->getContent() !== 'next') {
                return 'a recent session was stopped';
            }
            $r = $run(3600, true);
            if ($r->getContent() !== 'next') {
                return 'a "keep me signed in" session was stopped after one hour';
            }
            $guard->forgetUser();
            return true;
        }));
    }

    /* ------------------------------------------------------------------ */
    /* 15. Pages of sub-phase 1.2                                           */
    /* ------------------------------------------------------------------ */

    private function groupHttpIdentity(): void
    {
        $this->group('15. Pages of sub-phase 1.2 (real requests, nothing is written)');
        PermissionService::flush();

        $fdId = (string) DB::table('users')->where('user_code', 'isb.frontdesk')->value('id');
        $hOwnerId = (string) DB::table('users')->where('user_code', 'horizon.owner')->value('id');

        $this->page('my account: front desk agent', '/account', 'isb.frontdesk', [200], ['My Account', 'isb.frontdesk']);
        $this->page('change password page opens', '/account/password', 'isb.frontdesk', [200], ['Change Password']);
        $this->page('account needs a sign-in', '/account', null, [302], [], [], '/login');
        $this->page('front desk agent: home shows My Account only', '/home', 'isb.frontdesk', [200], ['My Account'], ['Users &amp; Access', 'Roles &amp; Permissions']);
        $this->page('front desk agent: users screen refused', '/access/users', 'isb.frontdesk', [403]);
        $this->page('front desk agent: roles screen refused', '/access/roles', 'isb.frontdesk', [403]);
        $this->page('front desk agent: sign-in history refused', '/access/history', 'isb.frontdesk', [403]);
        $this->page('front desk agent: add person refused', '/access/users/create', 'isb.frontdesk', [403]);

        $this->page('general manager: users of his property only', '/access/users', 'isb.gm', [200], ['isb.frontdesk', 'isb.housekeeper'], ['chainA.regional', 'chainA.accountant', 'horizon.owner']);
        $this->page('general manager: add person form', '/access/users/create', 'isb.gm', [200], ['Front Desk Agent'], ['Regional Manager']);
        $this->page('general manager: roles can be looked at', '/access/roles', 'isb.gm', [200], ['Front Desk Agent']);
        $this->page('general manager: sign-in history', '/access/history', 'isb.gm', [200]);
        $this->page('general manager: his property in Chain & Properties, no add button', '/properties', 'isb.gm', [200], ['Demo Grand Islamabad'], ['Demo Grand Lahore', '+ Add property']);
        $this->page('general manager: cannot add a property', '/properties/create', 'isb.gm', [403]);
        $this->page('general manager: cannot edit a person of another property', '/access/users/' . $hOwnerId . '/edit', 'isb.gm', [404]);

        $this->page('regional manager: properties of his region only', '/properties', 'chainA.regional', [200], ['Demo Grand Islamabad', 'Demo Grand Lahore'], ['Demo Grand Karachi', '+ Add property']);
        $this->page('regional manager: add person refused', '/access/users/create', 'chainA.regional', [403]);

        $this->page('chain owner: users of the chain, not of other hotels', '/access/users', 'chainA.owner', [200], ['isb.frontdesk', 'chainA.regional'], ['horizon.owner', 'palminn.owner']);
        $this->page('chain owner: add person form', '/access/users/create', 'chainA.owner', [200], ['Regional Manager', 'Property General Manager']);
        $this->page('chain owner: edit a front desk agent', '/access/users/' . $fdId . '/edit', 'chainA.owner', [200], ['isb.frontdesk']);
        $this->page('chain owner: personal permissions of a front desk agent', '/access/users/' . $fdId . '/permissions', 'chainA.owner', [200], ['Chain &amp; Properties', 'Reach']);
        $this->page('chain owner: cannot reach a person of another hotel', '/access/users/' . $hOwnerId . '/edit', 'chainA.owner', [404]);
        $this->page('chain owner: roles list', '/access/roles', 'chainA.owner', [200], ['Property General Manager']);
        $this->page('chain owner: permission matrix of a role', '/access/roles/property_gm', 'chainA.owner', [200], ['Save permissions']);
        $this->page('chain owner: the chain owner role is not editable', '/access/roles/chain_owner', 'chainA.owner', [404]);
        $this->page('chain owner: sign-in history', '/access/history', 'chainA.owner', [200]);
        $this->page('chain owner: home lists the administration links', '/home', 'chainA.owner', [200], ['Users &amp; Access', 'Roles &amp; Permissions', 'Sign-in history', 'My Account']);
        $this->page('chain owner: Chain & Properties with add button', '/properties', 'chainA.owner', [200], ['+ Add property']);
        $this->page('chain owner: platform sign-ins closed', '/platform/sign-ins', 'chainA.owner', [403]);

        $this->page('network admin: users screen refused', '/access/users', 'network.admin', [403]);
        $this->page('platform owner: sign-ins', '/platform/sign-ins', 'platform.owner', [200], ['Sign-ins']);
        $this->page('platform owner: logins show Reset password', '/platform/users', 'platform.owner', [200], ['Reset password']);
        $this->page('platform owner: roles need a hotel workspace first', '/access/roles', 'platform.owner', [403]);

        $this->t('a person with a temporary password is held on the Change Password page until he chooses his own', fn () => $this->rolled(function () {
            [$u] = app(IdentityService::class)->createUser($this->user('chainA.owner'), ['user_code' => 'selftest.pw1', 'name' => 'Selftest Forced', 'role_key' => 'front_desk_agent', 'home_property_id' => $this->id('lhr')]);
            foreach (['/home', '/properties', '/access/users', '/account'] as $uri) {
                [$status, , $loc] = $this->http($uri, 'selftest.pw1');
                if ($status !== 302 || strpos((string) $loc, '/account/password') === false) {
                    return $uri . ' was not redirected to the Change Password page (status ' . $status . ')';
                }
            }
            [$status, $body] = $this->http('/account/password', 'selftest.pw1');
            if ($status !== 200 || strpos($body, 'Choose your own password') === false) {
                return 'the Change Password page did not open for him (status ' . $status . ')';
            }
            return true;
        }));
    }

    /** @return array{0:int,1:string,2:?string,3:?string} status, body, redirect location, exception message */
    private function http(string $uri, ?string $userCode): array
    {
        config(['session.driver' => 'array']);

        $memo = new ReflectionProperty(Shell::class, 'memo');
        $memo->setValue(null, null);
        $this->ctx()->reset();

        $guard = Auth::guard('web');
        if ($userCode !== null) {
            $guard->setUser($this->user($userCode));
        } else {
            $guard->forgetUser();
        }

        $request = Request::create($uri, 'GET');
        $request->headers->set('Accept', 'text/html');

        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        $response = $kernel->handle($request);
        $out = [
            $response->getStatusCode(),
            (string) $response->getContent(),
            $response->headers->get('Location'),
            isset($response->exception) ? $response->exception->getMessage() : null,
        ];
        $kernel->terminate($request, $response);

        $guard->forgetUser();
        $memo->setValue(null, null);
        $this->ctx()->reset();
        return $out;
    }

    private function page(string $label, string $uri, ?string $user, array $statuses, array $contains = [], array $absent = [], ?string $redirectTo = null): void
    {
        $this->t($label, function () use ($uri, $user, $statuses, $contains, $absent, $redirectTo) {
            [$status, $body, $loc, $err] = $this->http($uri, $user);
            if (!in_array($status, $statuses, true)) {
                return 'status ' . $status . ' (wanted ' . implode(' or ', $statuses) . ')' . ($err ? ': ' . $err : '');
            }
            if ($redirectTo !== null && ($loc === null || strpos($loc, $redirectTo) === false)) {
                return 'redirected to ' . var_export($loc, true) . ' (wanted ' . $redirectTo . ')';
            }
            foreach ($contains as $c) {
                if (strpos($body, $c) === false) {
                    return 'the page does not contain "' . $c . '"';
                }
            }
            foreach ($absent as $c) {
                if (strpos($body, $c) !== false) {
                    return 'the page shows "' . $c . '" and must not';
                }
            }
            return true;
        });
    }

    private function groupHttp(): void
    {
        $this->group('12. Pages (real requests through the web kernel, nothing is written)');

        $a = $this->id('A');

        $this->page('front page opens for everybody and lists the plans', '/', null, [200], ['Starter', 'Enterprise']);
        $this->page('registration page opens', '/register', null, [200]);
        $this->page('login page opens', '/login', null, [200]);
        $this->page('home needs a sign-in', '/home', null, [302], [], [], '/login');
        $this->page('properties need a sign-in', '/properties', null, [302], [], [], '/login');
        $this->page('platform console needs a sign-in', '/platform', null, [302], [], [], '/login');

        $this->page('front desk agent: home opens, shows only Islamabad', '/home', 'isb.frontdesk', [200], ['Demo Grand Islamabad'], ['Demo Grand Dubai', 'Demo Grand Karachi', 'Demo Horizon']);
        $this->page('front desk agent: cannot manage properties', '/properties', 'isb.frontdesk', [403]);
        $this->page('front desk agent: platform console is closed', '/platform', 'isb.frontdesk', [403]);

        $this->page('regional manager: switcher lists his 2 properties only', '/home', 'chainA.regional', [200], ['Demo Grand Islamabad', 'Demo Grand Lahore'], ['Demo Grand Karachi', 'Demo Grand Dubai']);
        $this->page('chain owner: properties page lists all 4, no other chain', '/properties', 'chainA.owner', [200], ['Demo Grand Islamabad', 'Demo Grand Lahore', 'Demo Grand Karachi', 'Demo Grand Dubai'], ['Demo Horizon', 'Demo Palm Inn']);
        $this->page('chain owner: add-property form opens', '/properties/create', 'chainA.owner', [200]);
        $this->page('chain owner: platform console is closed', '/platform', 'chainA.owner', [403]);
        $this->page('chain owner: platform plans are closed', '/platform/plans', 'chainA.owner', [403]);

        $this->page('network admin: home opens', '/home', 'network.admin', [200]);
        $this->page('network admin: platform console is closed', '/platform/accounts', 'network.admin', [403]);
        $this->page('independent owner: home opens', '/home', 'palminn.owner', [200], ['Demo Palm Inn'], ['Demo Grand']);

        $this->page('platform owner: signed-in home goes to the console', '/home', 'platform.owner', [302], [], [], '/platform');
        $this->page('platform owner: dashboard', '/platform', 'platform.owner', [200]);
        $this->page('platform owner: hotel accounts', '/platform/accounts', 'platform.owner', [200], ['Demo Grand Hotels', 'Demo Palm Inn']);
        $this->page('platform owner: register a hotel form', '/platform/accounts/create', 'platform.owner', [200]);
        $this->page('platform owner: one hotel account', '/platform/accounts/' . $a, 'platform.owner', [200], ['Demo Grand Hotels']);
        $this->page('platform owner: edit a hotel account', '/platform/accounts/' . $a . '/edit', 'platform.owner', [200]);
        $this->page('platform owner: plans', '/platform/plans', 'platform.owner', [200], ['Starter', 'Enterprise']);
        $this->page('platform owner: add a plan form', '/platform/plans/create', 'platform.owner', [200]);
        $this->page('platform owner: users', '/platform/users', 'platform.owner', [200]);
        $this->page('platform owner: activity log', '/platform/activity', 'platform.owner', [200]);
        $this->page('platform owner: settings', '/platform/settings', 'platform.owner', [200]);
        $this->page('platform staff: dashboard', '/platform', 'platform.staff', [200]);
        $this->page('platform owner: properties page needs a hotel workspace first', '/properties', 'platform.owner', [403]);

        $this->groupHttpIdentity();
    }
}
