<?php
// Dahiinn P1.S1 ID-0078 LOCKED R1

namespace App\Services;

use App\Models\Department;
use App\Models\HotelAccount;
use App\Models\PartnerNetwork;
use App\Models\Plan;
use App\Models\Outlet;
use App\Models\Property;
use App\Models\Region;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Roles;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demo skeleton for sub-phase 1.1. Creates the platform owners and a demo structure that exercises every
 * level of the hierarchy. It NEVER changes an existing user or password; it only adds what is missing.
 *
 *  Demo Partner Network (NET-DEMO), Network Admin
 *    Demo Horizon Resorts  (chain, 2 properties: London, Istanbul)         plan Business
 *    Demo Palm Inn         (independent mid-level hotel, Cairo)             plan Starter
 *    Demo Royal Palace     (independent luxury hotel, Riyadh)               plan Pro
 *  Demo Grand Hotels (chain, NOT in the network): Islamabad, Lahore (North), Karachi (South), Dubai (Gulf), plan Enterprise
 */
class DemoSeeder
{
    /** The twelve key logins: user code => [fixed password, what it is for]. */
    public const KEY_LOGINS = [
        'platform.owner' => ['Dahiinn@Owner#2026', 'Platform Owner (Original)'],
        'platform.staff' => ['Dahiinn@Staff#2026', 'Platform Owner (Staff)'],
        'network.admin' => ['Dahiinn@Network#2026', 'Network Admin (3 hotels)'],
        'chainA.owner' => ['Dahiinn@ChainA#2026', 'Chain Owner, Demo Grand Hotels (4 properties)'],
        'chainA.regional' => ['Dahiinn@Region#2026', 'Regional Manager (Islamabad + Lahore only)'],
        'chainA.accountant' => ['Dahiinn@Accounts#2026', 'Group Accountant (whole chain)'],
        'isb.gm' => ['Dahiinn@GM#2026', 'General Manager, Islamabad'],
        'isb.frontdesk' => ['Dahiinn@Desk#2026', 'Front Desk Agent, Islamabad'],
        'isb.housekeeper' => ['Dahiinn@House#2026', 'Housekeeper, Islamabad'],
        'palminn.owner' => ['Dahiinn@Palm#2026', 'Owner of one independent mid-level hotel'],
        'guest.demo' => ['Dahiinn@Guest#2026', 'Guest (Islamabad)'],
        'supplier.demo' => ['Dahiinn@Supply#2026', 'Supplier (Demo Grand Hotels)'],
    ];

    /** Logins created in the current run: user code => [user_code, password, role, name]. */
    public array $created = [];

    private bool $random = false;

    public function __construct(private AuditService $audit, private EventService $events, private SettingsResolver $settings)
    {
    }

    /** Creates the two platform users when missing. Always runs, with or without demo data. */
    public function platformUsers(bool $random): array
    {
        $this->random = $random;
        $this->created = [];
        app(TenantContext::class)->runUnrestricted(function () {
            $this->user('platform.owner', 'Platform Owner', 'platform_owner', [], self::KEY_LOGINS['platform.owner'][0]);
            $this->user('platform.staff', 'Platform Staff', 'platform_staff', [], self::KEY_LOGINS['platform.staff'][0]);
        });
        return $this->created;
    }

    /** Builds the demo structure and users. Returns ['created' => logins made now, 'accounts' => n, 'properties' => n]. */
    public function run(bool $random): array
    {
        $this->random = $random;
        $this->created = [];
        $before = ['a' => HotelAccount::withTrashed()->count(), 'p' => Property::withTrashed()->count()];

        app(TenantContext::class)->runUnrestricted(function () {
            DB::transaction(function () {
                $this->build();
            });
        });

        return [
            'created' => $this->created,
            'accounts' => HotelAccount::withTrashed()->count() - $before['a'],
            'properties' => Property::withTrashed()->count() - $before['p'],
        ];
    }

    /* ------------------------------------------------------------------ */

    private function build(): void
    {
        $enterprise = $this->plan('enterprise');
        $business = $this->plan('business');
        $pro = $this->plan('pro');
        $starter = $this->plan('starter');

        $network = $this->network();

        /* ---- Chain A: Demo Grand Hotels (not in the network) ---- */
        $a = $this->account('Demo Grand Hotels', 'chain', $enterprise, null, 'info@demo-grand-hotels.test', '+92 51 1110001', 'Chain A Owner', 'PK', 'Asia/Karachi', 'en', 'chain');
        $north = $this->region($a, 'NORTH', 'North region');
        $south = $this->region($a, 'SOUTH', 'South region');
        $gulf = $this->region($a, 'GULF', 'Gulf region');
        $isb = $this->property($a, $north, 'P01', 'Demo Grand Islamabad', 'Islamabad', 'PK', 'PKR', 'Asia/Karachi', 'en', 120, 5, '1 Constitution Avenue', '+92 51 1110002', false);
        $lhr = $this->property($a, $north, 'P02', 'Demo Grand Lahore', 'Lahore', 'PK', 'PKR', 'Asia/Karachi', 'en', 90, 5, '10 Mall Road', '+92 42 1110003', false);
        $khi = $this->property($a, $south, 'P03', 'Demo Grand Karachi', 'Karachi', 'PK', 'PKR', 'Asia/Karachi', 'en', 150, 5, '5 Clifton Road', '+92 21 1110004', false);
        $dxb = $this->property($a, $gulf, 'P04', 'Demo Grand Dubai', 'Dubai', 'AE', 'AED', 'Asia/Dubai', 'en', 200, 5, '20 Marina Walk', '+971 4 1110005', true);

        /* ---- Chain B: Demo Horizon Resorts (in the network) ---- */
        $b = $this->account('Demo Horizon Resorts', 'chain', $business, $network, 'info@demo-horizon-resorts.test', '+44 20 1110006', 'Horizon Owner', 'GB', 'Europe/London', 'en', 'resort');
        $europe = $this->region($b, 'EUROPE', 'Europe');
        $this->property($b, $europe, 'P01', 'Demo Horizon London', 'London', 'GB', 'GBP', 'Europe/London', 'en', 80, 4, '1 River Street', '+44 20 1110007', false);
        $this->property($b, $europe, 'P02', 'Demo Horizon Istanbul', 'Istanbul', 'TR', 'TRY', 'Europe/Istanbul', 'tr', 110, 4, '3 Bosphorus Road', '+90 212 1110008', false);

        /* ---- Independent mid-level hotel (in the network) ---- */
        $c = $this->account('Demo Palm Inn', 'independent', $starter, $network, 'info@demo-palm-inn.test', '+20 2 1110009', 'Palm Inn Owner', 'EG', 'Africa/Cairo', 'ar', 'mid_level');
        $this->property($c, null, 'P01', 'Demo Palm Inn', 'Cairo', 'EG', 'EGP', 'Africa/Cairo', 'ar', 30, 3, '7 Nile Corniche', '+20 2 1110010', false);

        /* ---- Independent luxury hotel (in the network) ---- */
        $d = $this->account('Demo Royal Palace', 'independent', $pro, $network, 'info@demo-royal-palace.test', '+966 11 1110011', 'Royal Palace Owner', 'SA', 'Asia/Riyadh', 'ar', 'luxury');
        $this->property($d, null, 'P01', 'Demo Royal Palace', 'Riyadh', 'SA', 'SAR', 'Asia/Riyadh', 'ar', 70, 5, '1 King Road', '+966 11 1110012', true);

        /* ---- Users ---- */
        $F = self::KEY_LOGINS;

        $nadmin = $this->user('network.admin', 'Network Admin', 'network_admin', ['partner_network_id' => $network->id], $F['network.admin'][0]);
        if ($nadmin && empty($network->admin_user_id)) {
            $network->admin_user_id = $nadmin->id;
            $network->save();
        }

        $this->user('chainA.owner', 'Chain A Owner', 'chain_owner', ['hotel_account_id' => $a->id], $F['chainA.owner'][0]);
        $regional = $this->user('chainA.regional', 'Chain A Regional Manager', 'regional_manager', ['hotel_account_id' => $a->id], $F['chainA.regional'][0]);
        $this->user('chainA.accountant', 'Chain A Group Accountant', 'group_accountant', ['hotel_account_id' => $a->id], $F['chainA.accountant'][0]);
        if ($regional) {
            foreach ([$isb, $lhr] as $p) {
                DB::table('user_property_access')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'user_id' => $regional->id,
                    'property_id' => $p->id,
                    'granted_by' => null,
                    'created_at' => now()->utc()->format('Y-m-d H:i:s'),
                    'updated_at' => now()->utc()->format('Y-m-d H:i:s'),
                ]);
            }
        }

        $home = ['hotel_account_id' => $a->id, 'home_property_id' => $isb->id];
        $this->user('isb.gm', 'Islamabad General Manager', 'property_gm', $home, $F['isb.gm'][0]);
        $this->user('isb.frontdesk', 'Islamabad Front Desk Agent', 'front_desk_agent', $home, $F['isb.frontdesk'][0]);
        $this->user('isb.housekeeper', 'Islamabad Housekeeper', 'housekeeper', $home, $F['isb.housekeeper'][0]);
        // Demo guest and supplier are limited to ONE property on purpose, so they can never see the whole chain.
        $this->user('guest.demo', 'Demo Guest', 'guest', $home + ['scope' => 'property'], $F['guest.demo'][0]);
        $this->user('supplier.demo', 'Demo Supplier', 'supplier', $home + ['scope' => 'property'], $F['supplier.demo'][0]);

        $this->user('palminn.owner', 'Palm Inn Owner', 'chain_owner', ['hotel_account_id' => $c->id], $F['palminn.owner'][0]);
        // Owners of the other two demo hotels always get random passwords (not in the key list).
        $this->user('horizon.owner', 'Horizon Owner', 'chain_owner', ['hotel_account_id' => $b->id], '', true);
        $this->user('royal.owner', 'Royal Palace Owner', 'chain_owner', ['hotel_account_id' => $d->id], '', true);

        $this->audit->log('demo.seeded', null, ['accounts' => 4, 'note' => 'demo skeleton for sub-phase 1.1']);
    }

    private function plan(string $code): Plan
    {
        $p = Plan::query()->where('code', $code)->first();
        if (!$p) {
            throw new \RuntimeException('Plan "' . $code . '" is missing. The reference data must be loaded before the demo data.');
        }
        return $p;
    }

    private function network(): PartnerNetwork
    {
        $n = PartnerNetwork::withTrashed()->where('code', 'NET-DEMO')->first();
        if ($n) {
            return $n;
        }
        return PartnerNetwork::create(['code' => 'NET-DEMO', 'name' => 'Demo Partner Network', 'status' => 'active']);
    }

    private function account(string $name, string $type, Plan $plan, ?PartnerNetwork $network, string $email, string $phone, string $owner, string $country, string $tz, string $lang, string $preset): HotelAccount
    {
        $slug = Str::slug($name);
        $a = HotelAccount::withTrashed()->where('slug', $slug)->first();
        if ($a) {
            return $a;
        }

        $days = (int) $this->settings->get('trial.days', 180);
        $start = now()->utc();
        $end = now()->utc()->addDays($days);

        $a = HotelAccount::create([
            'partner_network_id' => $network?->id,
            'plan_id' => $plan->id,
            'name' => $name,
            'slug' => $slug,
            'account_type' => $type,
            'status' => 'active',
            'email' => $email,
            'phone' => $phone,
            'owner_name' => $owner,
            'verification_status' => 'verified',
            'verified_at' => $start,
            'country_code' => $country,
            'reporting_currency' => 'USD',
            'default_timezone' => $tz,
            'default_language' => $lang,
            'hotel_type_preset' => $preset,
            'trial_starts_at' => $start,
            'trial_ends_at' => $end,
            'registered_via' => 'demo_seed',
        ]);

        if (!Subscription::withTrashed()->where('hotel_account_id', $a->id)->exists()) {
            Subscription::create([
                'hotel_account_id' => $a->id,
                'plan_id' => $plan->id,
                'status' => 'trial',
                'trial_starts_at' => $start,
                'trial_ends_at' => $end,
                'billing_period' => $plan->billing_period,
                'price_minor' => (int) $plan->price_minor,
                'currency_code' => $plan->currency_code,
            ]);
        }

        $this->audit->log('hotel.registered', $a, ['via' => 'demo seed'], (string) $a->id, null);
        $this->events->record('hotel.registered', ['id' => (string) $a->id, 'name' => $a->name], (string) $a->id, null);
        return $a;
    }

    private function region(HotelAccount $a, string $code, string $name): Region
    {
        $r = Region::withTrashed()->where('hotel_account_id', $a->id)->where('code', $code)->first();
        return $r ?: Region::create(['hotel_account_id' => $a->id, 'code' => $code, 'name' => $name]);
    }

    private function property(HotelAccount $a, ?Region $region, string $code, string $name, string $city, string $country, string $cur, string $tz, string $lang, int $rooms, int $stars, string $address, string $phone, bool $spa): Property
    {
        $p = Property::withTrashed()->where('hotel_account_id', $a->id)->where('code', $code)->first();
        if ($p) {
            return $p;
        }

        $mono = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]/', '', Str::after($name, 'Demo ')), 0, 2)) ?: 'H';
        $p = Property::create([
            'hotel_account_id' => $a->id,
            'region_id' => $region?->id,
            'code' => $code,
            'name' => $name,
            'status' => 'active',
            'country_code' => $country,
            'city' => $city,
            'address_line1' => $address,
            'phone' => $phone,
            'email' => Str::slug($name) . '@demo.dahiinn.test',
            'currency_code' => $cur,
            'timezone' => $tz,
            'language' => $lang,
            'tax_country' => $country,
            'star_rating' => $stars,
            'monogram' => $mono,
            'declared_rooms' => $rooms,
            'activated_at' => now()->utc(),
        ]);

        $this->structure($p, $spa);
        $this->audit->log('property.added', $p, ['name' => $name, 'demo' => true], (string) $a->id, (string) $p->id);
        $this->events->record('property.added', ['id' => (string) $p->id, 'name' => $name], (string) $a->id, (string) $p->id);
        return $p;
    }

    /** 5 departments, a restaurant (and a spa where asked), main and kitchen stores. */
    private function structure(Property $p, bool $spa): void
    {
        $base = ['hotel_account_id' => $p->hotel_account_id, 'property_id' => $p->id, 'status' => 'active'];

        $departments = [
            ['FO', 'Front Office', 'front_office'],
            ['HK', 'Housekeeping', 'housekeeping'],
            ['FB', 'Food and Beverage', 'food_beverage'],
            ['ACC', 'Accounts', 'accounts'],
            ['MNT', 'Maintenance', 'maintenance'],
        ];
        foreach ($departments as [$code, $name, $type]) {
            if (!Department::withTrashed()->where('property_id', $p->id)->where('code', $code)->exists()) {
                Department::create($base + ['code' => $code, 'name' => $name, 'department_type' => $type]);
            }
        }

        $outlets = [['REST', 'Main Restaurant', 'restaurant']];
        if ($spa) {
            $outlets[] = ['SPA', 'Spa', 'spa'];
        }
        foreach ($outlets as [$code, $name, $type]) {
            if (!Outlet::withTrashed()->where('property_id', $p->id)->where('code', $code)->exists()) {
                Outlet::create($base + ['code' => $code, 'name' => $name, 'outlet_type' => $type]);
            }
        }

        foreach ([['MAIN', 'Main Store', 'main'], ['KIT', 'Kitchen Store', 'kitchen']] as [$code, $name, $type]) {
            if (!Store::withTrashed()->where('property_id', $p->id)->where('code', $code)->exists()) {
                Store::create($base + ['code' => $code, 'name' => $name, 'store_type' => $type]);
            }
        }
    }

    /** Creates a user when the code is free. Existing users (and their passwords) are never touched. */
    private function user(string $code, string $name, string $role, array $attrs, string $fixedPassword, bool $forceRandom = false): ?User
    {
        $existing = User::withTrashed()->where('user_code', $code)->first();
        if ($existing) {
            return $existing;
        }

        $def = Roles::all()[$role];
        $password = ($this->random || $forceRandom || $fixedPassword === '') ? Str::password(14, symbols: false) : $fixedPassword;

        $u = User::create(array_merge([
            'user_code' => $code,
            'name' => $name,
            'email' => strtolower($code) . '@demo.dahiinn.test',
            'password' => $password,
            'role_key' => $role,
            'rank' => $def['rank'],
            'scope' => $def['scope'],
            'status' => 'active',
            // Stored now, enforced from sub-phase 1.2 on.
            'must_change_password' => $def['scope'] !== 'platform' && $def['rank'] < 70,
            'locale' => 'en',
            'timezone' => 'UTC',
        ], $attrs));

        $this->created[$code] = ['user_code' => $code, 'password' => $password, 'role' => Roles::label($role), 'name' => $name];
        return $u;
    }
}
