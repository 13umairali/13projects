<?php
// Dahiinn P8.S3 ID-0008 LOCKED R2

namespace App\Services;

use App\Models\Department;
use App\Models\HotelAccount;
use App\Models\Outlet;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Record;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Money;
use App\Support\Registers;
use App\Support\Roles;
use App\Support\TenantContext;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demo hotel (sub-phase 8.2): "Meridian Grand Hotel", all money in USD, English.
 * Five room qualities with their own rents, guests from many countries who stay, eat breakfast, lunch and dinner,
 * drink at the bar and pay every bill, banquet functions with payments, staff and logins.
 * Every step is protected: a problem in one step is listed at the end and the other steps still run.
 * Rooms, reservations and the guest bills are written with the same rules and shapes as the real screens; past days are written directly,
 * because the screens do not let a person book or check in the past.
 */
class DemoHotelService
{
    public const BACK_DAYS = 18;
    public const FWD_DAYS = 14;

    /** @var array<int,string> */
    public array $problems = [];
    /** @var array<string,int> */
    public array $counts = [];
    /** @var array<int,array{0:string,1:string,2:string}> */
    public array $logins = [];

    private $say;
    private User $owner;
    private string $pid = '';
    private string $aid = '';
    private string $today = '';
    private array $types = [];       // code => Record
    private array $rooms = [];       // number => Record
    private array $plans = [];       // code => Record
    private array $guestRecs = [];   // index => Record
    private array $companies = [];   // code => Record
    private array $menu = [];        // name => [id, minor price]
    private array $tables = [];      // name => Record
    private int $orderNo = 0;

    public function __construct(private TenantContext $ctx, private RecordService $records)
    {
    }

    /* ------------------------------------------------------------------ */

    public function run(bool $rebuild, callable $say): bool
    {
        $this->say = $say;
        mt_srand(20261115);
        $this->problems = [];
        $this->counts = [];

        $exists = $this->ctx->runUnrestricted(fn () => HotelAccount::withTrashed()->where('slug', DemoHotelData::SLUG)->exists());
        if ($exists && !$rebuild) {
            ($this->say)('The demo hotel already exists. To rebuild it from scratch run:  php artisan Dahiinn:demo-hotel --rebuild');
            return false;
        }

        $this->step('Hotel, property and logins', fn () => $this->structure($rebuild));
        if ($this->pid === '') {
            return false;
        }
        $this->ctx->initForUser($this->owner, null, $this->pid);
        $this->records->flushCache();
        $this->today = app(FrontDeskService::class)->today($this->owner);

        $this->step('Room types, rooms, rates and rate plans', fn () => $this->rooms());
        $this->step('Guests and corporate accounts', fn () => $this->guests());
        $this->step('Menu and tables', fn () => $this->menuAndTables());
        $this->step('Stays, guest bills, meals, bar and payments', fn () => $this->stays());
        $this->step('Restaurant and bar sales to walk-in customers', fn () => $this->walkIns());
        $this->step('Banquet functions and their payments', fn () => $this->events());
        $this->step('Staff register', fn () => $this->staff());
        $this->step('Guest reviews', fn () => $this->reviews());
        $this->runExtras();
        $this->records->flushCache();
        return true;
    }

    /** Stock and purchasing, maintenance, housekeeping tasks, payroll and registration cards (DemoHotelExtras). */
    private function runExtras(): void
    {
        $x = app(DemoHotelExtras::class);
        ($this->say)('  Extras: stock, purchasing, maintenance, housekeeping tasks, payroll, registration cards ...');
        try {
            $x->run($this->owner, $this->pid, $this->today, $this->say);
        } catch (\Throwable $e) {
            $this->problems[] = 'Extras: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
        }
        $this->problems = array_merge($this->problems, $x->problems);
        foreach ($x->counts as $k => $n) {
            $this->counts[$k] = ($this->counts[$k] ?? 0) + $n;
        }
    }

    /**
     * Adds the extras to a demo hotel that was built before (without a rebuild).
     * Nothing is added twice: when the stock items already exist, it says so and stops.
     */
    public function extrasOnly(callable $say): bool
    {
        $this->say = $say;
        $this->problems = [];
        $this->counts = [];
        $found = $this->ctx->runUnrestricted(function () {
            $acc = HotelAccount::withTrashed()->where('slug', DemoHotelData::SLUG)->first();
            $prop = $acc ? Property::withTrashed()->where('hotel_account_id', $acc->id)->where('code', 'P01')->first() : null;
            $owner = User::withTrashed()->where('user_code', DemoHotelData::PREFIX . 'owner')->first();
            if (!$acc || !$prop || !$owner) {
                return null;
            }
            return [(string) $acc->id, (string) $prop->id, $owner->id];
        });
        if ($found === null) {
            ($this->say)('The demo hotel does not exist yet. Run:  php artisan Dahiinn:demo-hotel');
            return false;
        }
        [$this->aid, $this->pid, $ownerId] = $found;
        $this->owner = $this->ctx->runUnrestricted(fn () => User::withTrashed()->findOrFail($ownerId));
        $this->ctx->initForUser($this->owner, null, $this->pid);
        $this->records->flushCache();
        $this->today = app(FrontDeskService::class)->today($this->owner);
        if (Record::query()->where('register', 'inv_items')->exists()) {
            ($this->say)('The stock, purchasing, maintenance, housekeeping, payroll and registration card data is already in the demo hotel.');
            ($this->say)('To build everything again from scratch run:  php artisan Dahiinn:demo-hotel --rebuild');
            return false;
        }
        $this->runExtras();
        $this->records->flushCache();
        return true;
    }

    private function step(string $name, callable $fn): void
    {
        ($this->say)('  ' . $name . ' ...');
        try {
            $fn();
        } catch (\Throwable $e) {
            $this->problems[] = $name . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            ($this->say)('    PROBLEM: ' . $e->getMessage());
        }
    }

    private function count(string $k, int $n = 1): void
    {
        $this->counts[$k] = ($this->counts[$k] ?? 0) + $n;
    }

    /** One record through the same validation and save code as the forms. */
    private function mk(string $register, array $input): Record
    {
        $reg = Registers::get($register);
        $rec = $this->records->save($reg, null, $this->records->validate($reg, $input, true), $this->owner);
        $this->count($register);
        return $rec;
    }

    /** One record written straight into a register (the same shape the program-made records have). */
    private function put(string $register, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        $rec->property_id = $this->pid;
        $rec->save();
        $this->count($register);
        return $rec;
    }

    private function minor(string $usd): int
    {
        return Money::toMinor($usd, 'USD');
    }

    private function usd(int $minor): string
    {
        return Money::format($minor, 'USD');
    }

    private function day(int $offset): string
    {
        return (new DateTimeImmutable($this->today, new DateTimeZone('UTC')))->modify(($offset >= 0 ? '+' : '') . $offset . ' day')->format('Y-m-d');
    }

    private function dayFrom(string $d, int $offset): string
    {
        return (new DateTimeImmutable($d, new DateTimeZone('UTC')))->modify(($offset >= 0 ? '+' : '') . $offset . ' day')->format('Y-m-d');
    }

    private function nightsBetween(string $a, string $b): int
    {
        return (int) round((strtotime($b) - strtotime($a)) / 86400);
    }

    private function pick(array $list)
    {
        return $list[mt_rand(0, count($list) - 1)];
    }

    /* ============================== hotel and users ============================== */

    private function structure(bool $rebuild): void
    {
        $this->ctx->runUnrestricted(function () use ($rebuild) {
            $acc = HotelAccount::withTrashed()->where('slug', DemoHotelData::SLUG)->first();
            if (!$acc) {
                $acc = $this->makeAccount();
            }
            $this->aid = (string) $acc->id;
            $prop = Property::withTrashed()->where('hotel_account_id', $acc->id)->where('code', 'P01')->first();
            if (!$prop) {
                $prop = $this->makeProperty($acc);
            }
            $this->pid = (string) $prop->id;

            if ($rebuild) {
                DB::table('records')->where('hotel_account_id', $this->aid)->delete();
                ($this->say)('    Old demo records removed.');
            }
            $this->makeUsers($acc, $prop);
            $this->english();
        });
    }

    /** The platform language is English: every demo hotel, property and demo login is set to English. */
    private function english(): void
    {
        $ids = DB::table('hotel_accounts')->where('registered_via', 'demo_seed')->pluck('id')->all();
        if ($ids) {
            DB::table('hotel_accounts')->whereIn('id', $ids)->update(['default_language' => 'en']);
            DB::table('properties')->whereIn('hotel_account_id', $ids)->update(['language' => 'en']);
        }
        DB::table('users')->where('email', 'like', '%@demo.dahiinn.test')->update(['locale' => 'en']);
        ($this->say)('    Demo hotels and demo logins are set to English.');
    }

    private function makeAccount(): HotelAccount
    {
        $plan = Plan::query()->where('code', 'enterprise')->first();
        if (!$plan) {
            throw new \RuntimeException('Plan "enterprise" is missing. Run php artisan Dahiinn:install first.');
        }
        $start = now()->utc();
        $end = now()->utc()->addDays(365);
        $a = HotelAccount::create([
            'plan_id' => $plan->id, 'name' => 'Meridian Grand Hotel', 'slug' => DemoHotelData::SLUG, 'account_type' => 'independent', 'status' => 'active',
            'email' => 'info@meridian-grand.example', 'phone' => '+1 305 555 0100', 'owner_name' => 'Margaret Ellison', 'verification_status' => 'verified', 'verified_at' => $start,
            'country_code' => 'US', 'reporting_currency' => 'USD', 'default_timezone' => 'America/New_York', 'default_language' => 'en', 'hotel_type_preset' => 'luxury',
            'trial_starts_at' => $start, 'trial_ends_at' => $end, 'registered_via' => 'demo_seed',
        ]);
        if (!Subscription::withTrashed()->where('hotel_account_id', $a->id)->exists()) {
            Subscription::create([
                'hotel_account_id' => $a->id, 'plan_id' => $plan->id, 'status' => 'trial', 'trial_starts_at' => $start, 'trial_ends_at' => $end,
                'billing_period' => $plan->billing_period, 'price_minor' => (int) $plan->price_minor, 'currency_code' => $plan->currency_code,
            ]);
        }
        return $a;
    }

    private function makeProperty(HotelAccount $a): Property
    {
        $p = Property::create([
            'hotel_account_id' => $a->id, 'region_id' => null, 'code' => 'P01', 'name' => 'Meridian Grand Hotel', 'status' => 'active', 'country_code' => 'US', 'city' => 'Miami',
            'address_line1' => '500 Harbor Boulevard', 'phone' => '+1 305 555 0100', 'email' => 'reservations@meridian-grand.example', 'currency_code' => 'USD', 'timezone' => 'America/New_York',
            'language' => 'en', 'tax_country' => 'US', 'star_rating' => 5, 'monogram' => 'MG', 'declared_rooms' => 42, 'activated_at' => now()->utc(),
        ]);
        $base = ['hotel_account_id' => $a->id, 'property_id' => $p->id, 'status' => 'active'];
        foreach ([['FO', 'Front Office', 'front_office'], ['HK', 'Housekeeping', 'housekeeping'], ['FB', 'Food and Beverage', 'food_beverage'], ['ACC', 'Accounts', 'accounts'], ['MNT', 'Maintenance', 'maintenance']] as [$c, $n, $t]) {
            Department::create($base + ['code' => $c, 'name' => $n, 'department_type' => $t]);
        }
        foreach ([['REST', 'Main Restaurant', 'restaurant']] as [$c, $n, $t]) {
            Outlet::create($base + ['code' => $c, 'name' => $n, 'outlet_type' => $t]);
        }
        foreach ([['MAIN', 'Main Store', 'main'], ['KIT', 'Kitchen Store', 'kitchen']] as [$c, $n, $t]) {
            Store::create($base + ['code' => $c, 'name' => $n, 'store_type' => $t]);
        }
        return $p;
    }

    private function makeUsers(HotelAccount $a, Property $p): void
    {
        $this->logins = [];
        foreach (DemoHotelData::USERS as [$suffix, $name, $role, $cc]) {
            $code = DemoHotelData::PREFIX . $suffix;
            $u = User::withTrashed()->where('user_code', $code)->first();
            if (!$u) {
                $def = Roles::all()[$role];
                $attrs = ['hotel_account_id' => $a->id];
                if ($def['scope'] !== 'account') {
                    $attrs['home_property_id'] = $p->id;
                }
                $u = User::create(array_merge([
                    'user_code' => $code, 'name' => $name, 'email' => strtolower($code) . '@meridian-grand.example', 'password' => DemoHotelData::PASSWORD, 'role_key' => $role,
                    'rank' => $def['rank'], 'scope' => $def['scope'], 'status' => 'active', 'must_change_password' => false, 'locale' => 'en', 'timezone' => 'America/New_York',
                ], $attrs));
            }
            if ($suffix === 'owner') {
                $this->owner = $u;
            }
            $this->logins[] = [$code, $name, Roles::label($role) . ' (' . $cc . ')'];
        }
        $this->count('users', count(DemoHotelData::USERS));
    }

    /* ============================== rooms and rates ============================== */

    private function rooms(): void
    {
        $from = $this->day(-(self::BACK_DAYS + 30));
        $to = $this->day(self::FWD_DAYS + 380);
        foreach (DemoHotelData::ROOM_TYPES as [$code, $name, $bed, $occ, $adults, $kids, $size, $view, $rent, $rooms, $amen]) {
            $base = (float) $rent;
            $t = $this->mk('room_types', [
                'code' => $code, 'name' => $name, 'bed_type' => $bed, 'base_occupancy' => (string) $occ, 'max_adults' => (string) $adults, 'max_children' => (string) $kids,
                'size_m2' => (string) $size, 'view' => $view, 'base_rate' => $rent, 'extra_adult' => sprintf('%.2f', $base * 0.15), 'extra_child' => sprintf('%.2f', $base * 0.08),
                'amenities' => $amen, 'active' => '1',
            ]);
            $this->types[$code] = $t;
            $this->mk('rates', [
                'room_type' => (string) $t->id, 'start' => $from, 'end' => $to, 'rate' => $rent, 'weekend_rate' => sprintf('%.2f', $base * 1.2),
            ]);
            foreach ($rooms as $number => $floor) {
                $this->rooms[(string) $number] = $this->mk('rooms', [
                    'number' => (string) $number, 'room_type' => (string) $t->id, 'floor' => (string) $floor, 'status' => 'clean', 'smoking' => '',
                ]);
            }
        }
        foreach (DemoHotelData::RATE_PLANS as [$code, $name, $meal, $pct]) {
            $this->plans[$code] = $this->mk('rate_plans', [
                'code' => $code, 'name' => $name, 'meal_plan' => $meal, 'adjust_percent' => (string) $pct, 'refundable' => '1', 'cancel_days' => '2', 'min_stay' => '1', 'active' => '1',
            ]);
        }
        try {
            $y = (int) substr($this->today, 0, 4);
            $m = (int) substr($this->today, 5, 2);
            $dec = $m >= 11 ? $y : $y;
            $this->mk('seasons', ['name' => 'Year-end holidays', 'start' => $dec . '-12-20', 'end' => ($dec + 1) . '-01-03', 'adjust_percent' => '30', 'priority' => '1']);
        } catch (\Throwable $e) {
            $this->problems[] = 'Season: ' . $e->getMessage();
        }
        $this->mark('out_of_order', '208', 'Air-conditioning repair');
    }

    private function mark(string $status, string $number, string $note): void
    {
        $r = $this->rooms[$number] ?? null;
        if ($r) {
            $r->fill(['data' => array_merge((array) $r->data, ['status' => $status, 'notes' => $note])])->save();
        }
    }

    /* ============================== guests ============================== */

    private function guests(): void
    {
        foreach (DemoHotelData::COMPANIES as [$code, $name, $contact, $phone, $disc]) {
            $this->companies[$code] = $this->mk('corporate_accounts', [
                'code' => $code, 'name' => $name, 'contact' => $contact, 'phone' => $phone, 'email' => strtolower($code) . '@corporate.example', 'credit_limit' => '15000.00',
                'payment_terms' => '30', 'discount_percent' => $disc, 'active' => '1',
            ]);
        }
        foreach (DemoHotelData::GUESTS as $i => [$name, $cc, $gender, $city]) {
            try {
                $email = strtolower(preg_replace('/[^a-z.]/i', '', str_replace([' ', '-'], ['.', '.'], iconv('UTF-8', 'ASCII//TRANSLIT', $name)))) . '@guest.example';
                $this->guestRecs[$i] = $this->mk('guests', [
                    'full_name' => $name, 'phone' => (DemoHotelData::PHONE[$cc] ?? '+1 212 555 01') . sprintf('%02d', $i + 10), 'email' => $email, 'nationality' => $cc, 'gender' => $gender,
                    'id_type' => 'passport', 'id_number' => strtoupper($cc[0]) . sprintf('%07d', 4100000 + $i * 7919), 'city' => $city,
                    'notes' => $i % 11 === 0 ? 'Repeat guest, prefers a high floor.' : '',
                ]);
            } catch (\Throwable $e) {
                $this->problems[] = 'Guest ' . $name . ': ' . $e->getMessage();
            }
        }
    }

    /* ============================== menu and tables ============================== */

    private function menuAndTables(): void
    {
        foreach (DemoHotelData::MENU as [$name, $cat, $price, $station, $meal]) {
            $r = $this->mk('menu_items', ['name' => $name, 'category' => $cat, 'price' => $price, 'station' => $station, 'available' => '1', 'description' => ucfirst($meal) . ' menu']);
            $this->menu[$name] = [(string) $r->id, $this->minor($price), $meal];
        }
        foreach (DemoHotelData::TABLES as [$name, $section, $seats]) {
            $this->tables[$name] = $this->mk('rest_tables', ['name' => $name, 'section' => $section, 'seats' => (string) $seats, 'active' => '1']);
        }
    }

    private function dishes(string $meal): array
    {
        return array_values(array_filter(array_keys($this->menu), fn ($n) => $this->menu[$n][2] === $meal));
    }

    /** One bill of a meal: [description, minor amount]. */
    private function mealBill(string $meal, int $people): array
    {
        $names = $this->dishes($meal);
        $drinks = array_values(array_filter($names, fn ($n) => in_array($n, ['Coffee or Tea', 'Fresh Orange Juice', 'Soft Drink', 'Mineral Water'], true)));
        $mains = array_values(array_diff($names, $drinks));
        $parts = [];
        $total = 0;
        $people = max(1, $people);
        $main = $this->pick($mains);
        $parts[] = $main . ' x' . $people;
        $total += $this->menu[$main][1] * $people;
        if ($meal === 'dinner' && mt_rand(0, 100) < 55) {
            $dessert = $this->pick(['Tiramisu', 'Chocolate Fondant']);
            $parts[] = $dessert . ' x' . $people;
            $total += $this->menu[$dessert][1] * $people;
        }
        if ($meal === 'bar') {
            $n = mt_rand(1, 3) * ($people > 1 ? 2 : 1);
            $drink = $this->pick($mains);
            $parts = [$drink . ' x' . $n];
            $total = $this->menu[$drink][1] * $n;
            if (mt_rand(0, 100) < 50) {
                $d2 = $this->pick($mains);
                $parts[] = $d2 . ' x1';
                $total += $this->menu[$d2][1];
            }
        } elseif ($drinks) {
            $d = $this->pick($drinks);
            $parts[] = $d . ' x' . $people;
            $total += $this->menu[$d][1] * $people;
        }
        return [ucfirst($meal === 'bar' ? 'Bar' : $meal) . ': ' . implode(', ', $parts), $total];
    }

    /* ============================== stays ============================== */

    private function stays(): void
    {
        $reg = Registers::get('reservations');
        $res = app(ReservationService::class);
        $planCodes = ['RO', 'RO', 'RO', 'RO', 'BB', 'BB', 'BB', 'HB', 'CORP'];
        $lengthByType = ['STD' => [1, 4], 'SUP' => [1, 5], 'DLX' => [2, 6], 'EXE' => [2, 7], 'PRS' => [3, 8]];
        $plan = [];

        foreach (DemoHotelData::ROOM_TYPES as [$code, , , , , , , , , $rooms]) {
            foreach (array_keys($rooms) as $number) {
                if ((string) $number === '208') {
                    continue;      // out of order
                }
                $cursor = -self::BACK_DAYS + mt_rand(0, 3);
                while ($cursor < self::FWD_DAYS) {
                    [$lo, $hi] = $lengthByType[$code];
                    $len = mt_rand($lo, $hi);
                    $in = $cursor;
                    $out = $cursor + $len;
                    $cursor = $out + mt_rand(0, 2);
                    if ($in > 0 && mt_rand(0, 100) < 55) {
                        continue;     // thinner in the future
                    }
                    $plan[] = ['type' => $code, 'room' => (string) $number, 'in' => $in, 'out' => $out];
                }
            }
        }
        usort($plan, fn ($a, $b) => [$a['in'], $a['room']] <=> [$b['in'], $b['room']]);
        ($this->say)('    ' . count($plan) . ' stays planned.');

        $guestCount = count($this->guestRecs);
        $arrivalsLeft = 2;
        $made = 0;
        foreach ($plan as $k => $s) {
            try {
                $gi = array_keys($this->guestRecs)[($k * 7 + mt_rand(0, 5)) % $guestCount];
                $g = $this->guestRecs[$gi];
                $gd = (array) $g->data;
                $planCode = $this->pick($planCodes);
                $corp = '';
                if ($planCode === 'CORP') {
                    $corp = (string) $this->companies[$this->pick(array_keys($this->companies))]->id;
                }
                $type = $this->types[$s['type']];
                $adults = $s['type'] === 'STD' ? mt_rand(1, 2) : mt_rand(1, 2);
                $kids = ($s['type'] === 'DLX' || $s['type'] === 'EXE') && mt_rand(0, 100) < 20 ? 1 : 0;
                $in = $this->day($s['in']);
                $out = $this->day($s['out']);
                $input = [
                    'guest_name' => (string) $gd['full_name'], 'guest' => (string) $g->id, 'phone' => (string) ($gd['phone'] ?? ''), 'email' => (string) ($gd['email'] ?? ''),
                    'room_type' => (string) $type->id, 'rate_plan' => (string) $this->plans[$planCode]->id, 'check_in' => $in, 'check_out' => $out, 'adults' => (string) $adults,
                    'children' => (string) $kids, 'source' => $this->pick(['direct', 'online', 'online', 'phone', 'agent', 'walk_in']),
                ];
                if ($corp !== '') {
                    $input['corporate'] = $corp;
                }
                $rec = $this->records->save($reg, null, $input, $this->owner);      // same save code as the form (prices it); the past-date rule belongs to the form only
                $this->count('reservations');

                $room = $this->rooms[$s['room']];
                $status = 'confirmed';
                if ($s['out'] < 0 || ($s['out'] === 0 && mt_rand(0, 100) < 45)) {
                    $status = 'checked_out';
                } elseif ($s['in'] <= 0) {
                    $status = ($s['in'] === 0 && $arrivalsLeft > 0 && ($arrivalsLeft-- > 0)) ? 'confirmed' : 'checked_in';
                } elseif (mt_rand(0, 100) < 12) {
                    $rec->fill(['data' => array_merge((array) $rec->data, ['tentative' => true, 'status' => 'tentative'])])->save();
                    continue;
                }
                if ($status === 'confirmed') {
                    continue;
                }
                $hist = [['room' => (string) $room->title, 'from' => $in, 'reason' => 'Check-in']];
                $changes = ['status' => $status, 'room' => (string) $room->id, 'arrived_at' => $in . 'T' . sprintf('%02d:%02d', mt_rand(13, 18), mt_rand(0, 59)), 'room_history' => $hist];
                if ($status === 'checked_out') {
                    $changes['departed_at'] = $out . 'T' . sprintf('%02d:%02d', mt_rand(8, 11), mt_rand(0, 59));
                }
                $res->update($rec, $changes, 'demo');
                $rec->refresh();
                $this->bills($rec, $planCode, $adults + $kids, $status, $in, $out);
                $made++;
            } catch (\Throwable $e) {
                $this->problems[] = 'Stay ' . ($s['room'] ?? '?') . ' ' . $this->day($s['in']) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            }
        }
        ($this->say)('    ' . $made . ' guests were checked in (in-house or already checked out).');
        $this->extraReservations();
        $this->roomStatuses();
    }

    /** The bill of one stay: room rent for every night, three meals and the bar every day, each paid when it is eaten. */
    private function bills(Record $rec, string $planCode, int $people, string $status, string $in, string $out): void
    {
        $bill = app(BillingService::class);
        $res = app(ReservationService::class);
        $folio = $bill->folioFor($rec);
        $fid = (string) $folio->id;
        $d = (array) $rec->data;
        $quote = $res->quote($d, $this->pid);
        $nightly = [];
        foreach (($quote['nights'] ?? []) as $n) {
            $nightly[$n['date']] = (int) $n['amount'];
        }
        $nights = max(1, $this->nightsBetween($in, $out));
        $even = intdiv((int) ($d['total'] ?? 0), $nights);
        $roomNo = (string) app(RecordService::class)->titleOf('rooms', $d['room'] ?? null);
        $inc = ['bb' => ['breakfast'], 'hb' => ['breakfast', 'dinner']];
        $included = $planCode === 'BB' ? $inc['bb'] : ($planCode === 'HB' ? $inc['hb'] : []);
        $methods = ['card', 'card', 'card', 'cash'];
        $roomPaid = 0;

        for ($n = 0; $n <= $nights; $n++) {
            $date = $this->dayFrom($in, $n);
            if ($date > $this->today) {
                break;
            }
            $arrive = $n === 0;
            $leave = $date === $out;
            if (!$leave) {
                $amount = $nightly[$date] ?? $even;
                if ($amount > 0) {
                    $this->charge($fid, $date, 'Room ' . $roomNo . ' - night of ' . $date, 'room', $amount, $date);
                }
            }
            $meals = [];
            if (!$arrive) {
                $meals[] = 'breakfast';
            }
            if (!$arrive && !$leave && mt_rand(0, 100) < 85) {
                $meals[] = 'lunch';
            }
            if (!$leave && $date < $this->today) {
                $meals[] = 'dinner';
                if (mt_rand(0, 100) < 65) {
                    $meals[] = 'bar';
                }
            } elseif (!$leave && $date === $this->today && $arrive) {
                // arrived today: no dinner yet
            }
            if ($arrive && $date < $this->today) {
                // first evening: dinner and often the bar are already in $meals
            }
            foreach ($meals as $meal) {
                if (in_array($meal, $included, true)) {
                    continue;      // included in the rate plan
                }
                [$text, $amount] = $this->mealBill($meal, $meal === 'bar' ? min(2, $people) : $people);
                $this->charge($fid, $date, $text . ' (room ' . $roomNo . ')', $meal === 'bar' ? 'other' : 'food', $amount, $date);
                $this->payment($fid, $date, $this->pick($methods), $amount, 'POS-' . mt_rand(10000, 99999));
            }
            if ($arrive && mt_rand(0, 100) < 18) {
                $this->charge($fid, $date, 'Airport transfer', 'transport', 4500, $date);
            }
            if (!$arrive && !$leave && mt_rand(0, 100) < 9) {
                $this->charge($fid, $date, 'Laundry service', 'laundry', 2800, $date);
            }
        }

        $t = $bill->totals($folio);
        if ($status === 'checked_out') {
            if ($t['due'] > 0) {
                $this->payment($fid, $out, $this->pick(['card', 'card', 'bank', 'cash']), (int) $t['due'], 'CHK-' . mt_rand(10000, 99999));
            }
            $bill->closeFolio($folio->refresh(), $this->owner);
            $this->count('folios closed');
        } else {
            $first = $nightly[$in] ?? $even;
            $room = $t['charges']['A'];
            $advance = min($first * min(2, $nights), max(0, $t['due']));
            if ($advance > 0) {
                $this->payment($fid, $in, 'card', $advance, 'ADV-' . mt_rand(10000, 99999));
            }
        }
    }

    private function charge(string $folio, string $date, string $text, string $category, int $amount, string $night): void
    {
        $data = ['folio' => $folio, 'window' => 'A', 'date' => $date, 'description' => mb_substr($text, 0, 190), 'category' => $category, 'amount' => $amount, 'voided' => false];
        if ($category === 'room') {
            $data['night'] = $night;
        }
        $this->put('folio_charges', $data, $text);
    }

    private function payment(string $folio, string $date, string $method, int $amount, string $ref): void
    {
        $this->put('payments', ['folio' => $folio, 'window' => 'A', 'date' => $date, 'kind' => 'payment', 'method' => $method, 'amount' => $amount, 'reference' => $ref], 'Payment ' . $this->usd($amount) . ' ' . $method);
    }

    /** A few cancelled and no-show reservations, so the lists are not all happy. */
    private function extraReservations(): void
    {
        $reg = Registers::get('reservations');
        $res = app(ReservationService::class);
        $codes = array_keys($this->types);
        $items = [['cancelled', 4, 7, 'Change of plans', '0'], ['cancelled', 9, 12, 'Flight cancelled', '0'], ['cancelled', 2, 4, 'Found a cheaper rate', '0'], ['no_show', -6, -4, '', '95.00'], ['no_show', -3, -1, '', '95.00']];
        foreach ($items as $i => [$st, $a, $b, $why, $fee]) {
            try {
                $g = $this->guestRecs[array_keys($this->guestRecs)[($i * 5 + 3) % count($this->guestRecs)]];
                $gd = (array) $g->data;
                $rec = $this->records->save($reg, null, [
                    'guest_name' => (string) $gd['full_name'], 'guest' => (string) $g->id, 'phone' => (string) ($gd['phone'] ?? ''), 'room_type' => (string) $this->types[$codes[$i % 3]]->id,
                    'check_in' => $this->day($a), 'check_out' => $this->day($b), 'adults' => '2', 'children' => '0', 'source' => 'online',
                ], $this->owner);
                $this->count('reservations');
                $changes = ['status' => $st];
                if ($st === 'cancelled') {
                    $changes += ['cancel_reason' => $why, 'cancelled_on' => $this->day(-1), 'cancel_fee' => 0];
                } else {
                    $changes += ['cancel_reason' => 'Did not arrive', 'cancelled_on' => $this->day($a), 'cancel_fee' => $this->minor($fee)];
                }
                $res->update($rec, $changes, 'demo');
            } catch (\Throwable $e) {
                $this->problems[] = 'Cancelled or no-show reservation: ' . $e->getMessage();
            }
        }
    }

    private function roomStatuses(): void
    {
        $occupied = [];
        foreach (Record::query()->where('register', 'reservations')->where('property_id', $this->pid)->where('data->status', 'checked_in')->get(['data']) as $r) {
            $occupied[(string) ($r->data['room'] ?? '')] = true;
        }
        $left = [];
        foreach (Record::query()->where('register', 'reservations')->where('property_id', $this->pid)->where('data->status', 'checked_out')->where('data->check_out', $this->today)->get(['data']) as $r) {
            $left[(string) ($r->data['room'] ?? '')] = true;
        }
        foreach ($this->rooms as $number => $room) {
            if ($number === '208') {
                continue;
            }
            $st = isset($left[(string) $room->id]) ? 'dirty' : (isset($occupied[(string) $room->id]) ? 'clean' : 'inspected');
            $room->refresh()->fill(['data' => array_merge((array) $room->data, ['status' => $st])])->save();
        }
    }

    /* ============================== restaurant and bar for walk-in customers ============================== */

    private function walkIns(): void
    {
        $tables = array_values($this->tables);
        $perDay = ['restaurant' => [3, 5], 'bar' => [2, 4]];
        for ($d = -14; $d <= 0; $d++) {
            $date = $this->day($d);
            foreach ($tables as $t) {
                $section = (string) ($t->data['section'] ?? 'restaurant');
                $chance = $section === 'bar' ? 22 : 18;
                if (mt_rand(0, 100) >= $chance) {
                    continue;
                }
                $bar = $section === 'bar';
                $meal = $bar ? 'bar' : $this->pick(['lunch', 'dinner', 'dinner']);
                $covers = $bar ? mt_rand(1, 3) : mt_rand(1, min(4, (int) ($t->data['seats'] ?? 2)));
                $this->posOrder($t, $date, $meal, $covers);
            }
        }
    }

    private function posOrder(Record $table, string $date, string $meal, int $covers): void
    {
        $this->orderNo++;
        $number = 'RO' . str_pad((string) $this->orderNo, 6, '0', STR_PAD_LEFT);
        [$text, $total] = $this->mealBill($meal, $covers);
        $names = $this->dishes($meal);
        $lines = [];
        foreach (explode(', ', substr($text, strpos($text, ': ') + 2)) as $part) {
            if (preg_match('/^(.*) x(\d+)$/', $part, $m) && isset($this->menu[$m[1]])) {
                $lines[] = [$m[1], (int) $m[2]];
            }
        }
        $total = 0;
        foreach ($lines as [$n, $q]) {
            $total += $this->menu[$n][1] * $q;
        }
        if ($total <= 0) {
            return;
        }
        $tip = mt_rand(0, 100) < 60 ? (int) round($total * 0.1) : 0;
        $method = $this->pick(['card', 'card', 'cash']);
        $by = (string) ($this->owner->name ?? 'Cashier');
        $order = $this->put('rest_orders', [
            'type' => 'dine_in', 'status' => 'paid', 'total' => $total, 'opened_by' => $by, 'opened_on' => $date, 'covers' => $covers, 'note' => '', 'table' => (string) $table->id,
            'number' => $number, 'tip' => $tip, 'method' => $method, 'paid_on' => $date, 'paid_by' => $by,
        ], $number . ' - Table ' . $table->title);
        foreach ($lines as [$n, $q]) {
            $this->put('rest_order_lines', [
                'order' => (string) $order->id, 'menu_item' => $this->menu[$n][0], 'name' => $n, 'quantity' => $q, 'unit_price' => $this->menu[$n][1],
                'station' => 'kitchen', 'status' => 'served', 'note' => '', 'short' => [], 'ready_at' => '12:00',
            ], $number . ' - ' . $n);
        }
    }

    /* ============================== banquet functions ============================== */

    private function events(): void
    {
        $halls = [];
        foreach (DemoHotelData::HALLS as [$name, $cap, $rent]) {
            $halls[] = $this->mk('halls', ['name' => $name, 'capacity' => (string) $cap, 'rent' => $rent, 'active' => '1', 'notes' => '']);
        }
        $packs = [];
        foreach (DemoHotelData::EVENT_PACKAGES as [$name, $price, $min, $inc]) {
            $packs[] = $this->mk('event_packages', ['name' => $name, 'price_per_head' => $price, 'min_guests' => (string) $min, 'includes' => $inc, 'active' => '1']);
        }
        $reg = Registers::get('event_bookings');
        $svc = app(BanquetService::class);
        foreach (DemoHotelData::EVENTS as [$name, $client, $phone, $hi, $pi, $guests, $offset, $status, $start, $end, $extras]) {
            try {
                $date = $this->day($offset);
                $b = $this->records->save($reg, null, [
                    'name' => $name, 'client' => $client, 'phone' => $phone, 'hall' => (string) $halls[$hi]->id, 'date' => $date, 'start' => $start, 'end' => $end,
                    'guests' => (string) $guests, 'package' => (string) $packs[$pi]->id, 'notes' => '',
                ], $this->owner);
                $this->count('event_bookings');
                $b->fill(['data' => array_merge((array) $b->data, ['status' => $status === 'completed' ? 'confirmed' : $status])])->save();
                $b->refresh();
                foreach ($extras as [$desc, $qty, $price]) {
                    $svc->addLine($b, $desc, (int) $qty, $this->minor($price), null, $this->owner);
                    $this->count('event_lines');
                }
                $b->refresh();
                $total = $svc->total($b);
                $this->eventPayments($b, $total, $status, $date);
                if ($status === 'completed') {
                    $b->fill(['data' => array_merge((array) $b->data, ['status' => 'completed'])])->save();
                }
            } catch (\Throwable $e) {
                $this->problems[] = 'Event ' . $name . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            }
        }
    }

    private function eventPayments(Record $b, int $total, string $status, string $date): void
    {
        $by = (string) ($this->owner->name ?? '');
        $pay = function (int $amount, string $when, string $method, string $ref) use ($b, $by) {
            if ($amount > 0) {
                $this->put('event_payments', ['booking' => (string) $b->id, 'date' => $when, 'amount' => $amount, 'method' => $method, 'reference' => $ref, 'by' => $by], ($b->data['number'] ?? '') . ' - ' . $this->usd($amount));
            }
        };
        if ($status === 'completed') {
            $deposit = (int) round($total * 0.3);
            $pay($deposit, $this->dayFrom($date, -30), 'bank', 'DEP-' . mt_rand(1000, 9999));
            $pay($total - $deposit, $date, $this->pick(['bank', 'card', 'cheque']), 'BAL-' . mt_rand(1000, 9999));
        } elseif ($status === 'confirmed') {
            $pay((int) round($total * 0.3), $this->day(-mt_rand(3, 9)), 'bank', 'DEP-' . mt_rand(1000, 9999));
        } elseif ($status === 'tentative') {
            $pay((int) round($total * 0.1), $this->day(-2), 'card', 'HOLD-' . mt_rand(1000, 9999));
        }
    }

    /* ============================== staff and reviews ============================== */

    private function staff(): void
    {
        foreach (DemoHotelData::STAFF as $i => [$name, $dept, $title, $cc, $salary]) {
            try {
                $this->mk('staff_members', [
                    'code' => 'MG' . sprintf('%03d', $i + 1), 'name' => $name, 'department' => $dept, 'designation' => $title, 'join_date' => $this->day(-mt_rand(120, 1200)),
                    'phone' => (DemoHotelData::PHONE[$cc] ?? '+1 212 555 01') . sprintf('%02d', 40 + $i), 'email' => strtolower(preg_replace('/[^a-z.]/i', '', str_replace(' ', '.', iconv('UTF-8', 'ASCII//TRANSLIT', $name)))) . '@meridian-grand.example',
                    'salary' => $salary, 'status' => 'active',
                ]);
            } catch (\Throwable $e) {
                $this->problems[] = 'Staff ' . $name . ': ' . $e->getMessage();
            }
        }
    }

    private function reviews(): void
    {
        $comments = [
            'Spotless room and a very friendly front desk. Breakfast was excellent.', 'Great location and the bar staff made wonderful cocktails.', 'The suite was beautiful and quiet. Dinner on the terrace was memorable.',
            'Check-in was quick. The room could have been a little warmer at night.', 'Excellent value for a five-star hotel. Will return.', 'Lovely pool view and attentive service at every meal.',
            'Good food, good people. The Wi-Fi was fast in the room.', 'Our wedding guests were looked after perfectly by the banquet team.',
        ];
        $sources = ['google', 'tripadvisor', 'booking_site', 'card', 'email', 'in_person'];
        $keys = array_keys($this->guestRecs);
        for ($i = 0; $i < 14; $i++) {
            try {
                $r = mt_rand(4, 5);
                $this->mk('feedback', [
                    'date' => $this->day(-mt_rand(1, 15)), 'guest' => (string) $this->guestRecs[$keys[($i * 3) % count($keys)]]->id, 'source' => $this->pick($sources), 'rating' => (string) ($i === 3 ? 3 : $r),
                    'cleanliness' => (string) mt_rand(4, 5), 'service' => (string) mt_rand(4, 5), 'location' => (string) mt_rand(4, 5), 'value' => (string) mt_rand(3, 5),
                    'comments' => $comments[$i % count($comments)], 'status' => $i % 3 === 0 ? 'new' : 'responded', 'response' => $i % 3 === 0 ? '' : 'Thank you for staying with us. We hope to welcome you again soon.',
                ]);
            } catch (\Throwable $e) {
                $this->problems[] = 'Review: ' . $e->getMessage();
            }
        }
    }

    /* ============================== summary ============================== */

    /** What is in the hotel now, counted from the records. */
    public function verify(): array
    {
        $this->ctx->initForUser($this->owner, null, $this->pid);
        $c = fn (string $r) => Record::query()->where('register', $r)->count();
        $sum = 0;
        foreach (Record::query()->where('register', 'payments')->get(['data']) as $p) {
            $sum += (int) ($p->data['amount'] ?? 0);
        }
        $charges = 0;
        $food = 0;
        $bar = 0;
        foreach (Record::query()->where('register', 'folio_charges')->get(['data']) as $x) {
            $charges += (int) ($x->data['amount'] ?? 0);
            if (($x->data['category'] ?? '') === 'food') {
                $food += (int) $x->data['amount'];
            }
            if (($x->data['category'] ?? '') === 'other' && str_starts_with((string) ($x->data['description'] ?? ''), 'Bar')) {
                $bar += (int) $x->data['amount'];
            }
        }
        $events = 0;
        $eventPaid = 0;
        $b = app(BanquetService::class);
        foreach (Record::query()->where('register', 'event_bookings')->get() as $e) {
            if (($e->data['status'] ?? '') === 'cancelled') {
                continue;
            }
            $events += $b->total($e);
            $eventPaid += $b->paid($e);
        }
        $x = app(DemoHotelExtras::class);
        return array_merge([
            ['Room types', $c('room_types')], ['Rooms', $c('rooms')], ['Guests', $c('guests')], ['Reservations', $c('reservations')],
            ['  in house now', Record::query()->where('register', 'reservations')->where('data->status', 'checked_in')->count()],
            ['  checked out', Record::query()->where('register', 'reservations')->where('data->status', 'checked_out')->count()],
            ['Guest folios', $c('folios')], ['Charges posted', $c('folio_charges')], ['Payments taken', $c('payments')],
            ['Total charges (USD)', $this->usd($charges)], ['  of it food', $this->usd($food)], ['  of it bar', $this->usd($bar)], ['Total paid on guest folios (USD)', $this->usd($sum)],
            ['Invoices', $c('invoices')], ['Restaurant and bar orders (walk-in)', $c('rest_orders')], ['Banquet events', $c('event_bookings')],
            ['  event value (USD)', $this->usd($events)], ['  event paid (USD)', $this->usd($eventPaid)], ['Staff on the register', $c('staff_members')], ['Reviews', $c('feedback')],
        ], $x->verify());
    }

    public function owner(): User
    {
        return $this->owner;
    }

    public function propertyId(): string
    {
        return $this->pid;
    }
}
