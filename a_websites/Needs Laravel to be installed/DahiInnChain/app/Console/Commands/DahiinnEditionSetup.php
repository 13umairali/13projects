<?php
// Dahiinn P11.S3 ID-0033 LOCKED R1

namespace App\Console\Commands;

use App\Http\Controllers\Platform\AccountController;
use App\Models\Plan;
use App\Models\User;
use App\Services\LicenseService;
use App\Services\StatusService;
use App\Support\Modules;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a COPY of the Dahiinn folder into an own-use edition (sub-phase 11.1): DahiInnSingle (one hotel) or DahiInnChain (a chain).
 * Run it once, in the new folder, with its own empty database. It has no link to the Dahiinn platform.
 */
class DahiinnEditionSetup extends Command
{
    protected $signature = 'Dahiinn:edition-setup
        {--edition= : single or chain}
        {--name= : hotel or chain name}
        {--email= : owner e-mail}
        {--phone= : phone}
        {--owner= : owner name}
        {--city= : city of the first hotel}
        {--address= : address of the first hotel}
        {--country=PK : two-letter country code}
        {--rooms=0 : number of rooms of the first hotel}
        {--second-name= : (chain) name of the second hotel}
        {--second-city= : (chain) city of the second hotel}
        {--second-address= : (chain) address of the second hotel}
        {--pubkey-file= : file with the vendor licence public key (default C:\DahiInnVendor\public.key)}
        {--skip-key : continue without a licence key (a year still runs; renewal will not be possible)}
        {--reset-owner : only make a new password for the owner of an existing setup}';

    protected $description = 'Dahiinn 11.1: makes this folder an own-use edition (single hotel or chain), with its own owner login and a 365-day licence.';

    public function handle(): int
    {
        if ($this->option('reset-owner')) {
            return $this->resetOwner();
        }
        $edition = strtolower((string) $this->option('edition'));
        if (!in_array($edition, ['single', 'chain'], true)) {
            $this->error('Use --edition=single or --edition=chain.');
            return self::FAILURE;
        }
        $pub = $this->publicKey();
        if ($pub === null && !$this->option('skip-key')) {
            $this->error('No licence public key found. Run the vendor tool first (php DahiInnVendorTool.php init) so that C:\DahiInnVendor\public.key exists, or add --skip-key.');
            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask($edition === 'single' ? 'Hotel name' : 'Chain name')));
        $email = trim((string) ($this->option('email') ?: $this->ask('Owner e-mail')));
        $phone = trim((string) ($this->option('phone') ?: $this->ask('Phone')));
        $city = trim((string) ($this->option('city') ?: $this->ask('City of the first hotel')));
        $address = trim((string) ($this->option('address') ?: $this->ask('Address of the first hotel')));
        $ownerName = trim((string) ($this->option('owner') ?: $this->ask('Owner name', $name . ' owner')));
        $country = strtoupper((string) $this->option('country'));

        if (!$this->ensureDatabase()) {
            $this->error('The database could not be reached or created. Check that MySQL is running (Laragon: Start All) and the DB_ lines of .env.');
            return self::FAILURE;
        }
        $this->info('1. Database tables ...');
        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            $this->error('The migrations stopped. ' . Artisan::output());
            return self::FAILURE;
        }
        $this->info('2. Reference data and system logins (no demo hotels) ...');
        if (Artisan::call('Dahiinn:install', ['--no-demo' => true, '--random-passwords' => true]) !== 0) {
            $this->error('Dahiinn:install stopped. ' . Artisan::output());
            return self::FAILURE;
        }

        $ctx = app(TenantContext::class);
        $existing = $ctx->runUnrestricted(fn () => DB::table('hotel_accounts')->count());
        if ($existing > 0) {
            $this->warn('A hotel is already set up in this database. Nothing was created. To get a new owner password use --reset-owner.');
            return self::SUCCESS;
        }

        $c = $ctx->runUnrestricted(fn () => DB::table('countries')->where('code', $country)->first());
        if (!$c) {
            $this->error('Country code "' . $country . '" is not in the list.');
            return self::FAILURE;
        }

        $this->info('3. Own-use plan ...');
        $mods = array_values(array_diff(array_keys(Modules::tree()), ['network', 'subscription']));
        $plan = $ctx->runUnrestricted(function () use ($edition, $c, $mods) {
            return Plan::query()->updateOrCreate(['code' => 'own_' . $edition], [
                'name' => $edition === 'single' ? 'Own use - single hotel' : 'Own use - hotel chain',
                'description' => 'Licensed for own use. Not sold, no trial.',
                'price_minor' => 0,
                'currency_code' => strtoupper((string) $c->currency_code),
                'billing_period' => 'yearly',
                'trial_days' => 0,
                'max_properties' => $edition === 'single' ? 1 : null,
                'max_rooms' => null,
                'max_users' => null,
                'max_channels' => null,
                'sort_order' => 1,
                'features' => ['highlights' => [], 'modules' => $mods],
                'is_active' => true,
                'is_public' => false,
                'is_default_value' => false,
            ]);
        });

        $this->info('4. Hotel, first property and owner login ...');
        $admin = $ctx->runUnrestricted(fn () => User::withoutGlobalScopes()->where('scope', 'platform')->orderByDesc('rank')->first());
        if (!$admin) {
            $this->error('The system login was not found.');
            return self::FAILURE;
        }
        Auth::setUser($admin);
        $req = Request::create('/', 'POST', [
            'name' => $name, 'email' => $email, 'phone' => $phone, 'owner_name' => $ownerName,
            'account_type' => $edition === 'single' ? 'independent' : 'chain',
            'plan_id' => (string) $plan->id, 'country_code' => $country,
            'reporting_currency' => strtoupper((string) $c->currency_code),
            'default_timezone' => (string) $c->default_timezone, 'default_language' => 'en',
            'hotel_type_preset' => $edition === 'single' ? 'mid_level' : 'chain',
            'first_property_name' => $edition === 'single' ? $name : $name . ' - first hotel',
            'first_property_city' => $city, 'first_property_address' => $address,
            'declared_rooms' => (int) $this->option('rooms'),
        ]);
        try {
            $view = $ctx->runUnrestricted(fn () => app()->call([app(AccountController::class), 'store'], ['request' => $req]));
        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->errors() as $k => $m) {
                $this->error($k . ': ' . implode(' ', $m));
            }
            return self::FAILURE;
        }
        $data = method_exists($view, 'getData') ? $view->getData() : [];
        $owner = $data['owner'] ?? null;
        $password = (string) ($data['password'] ?? '');
        $account = $data['account'] ?? null;
        if (!$owner || !$account || $password === '') {
            $this->error('The hotel could not be created (no owner returned).');
            return self::FAILURE;
        }

        if ($edition === 'chain') {
            $this->info('4b. The second hotel of the chain ...');
            $n2 = trim((string) ($this->option('second-name') ?: $this->ask('Name of the SECOND hotel', $name . ' - second hotel')));
            $c2 = trim((string) ($this->option('second-city') ?: $this->ask('City of the second hotel', $city)));
            $a2 = trim((string) ($this->option('second-address') ?: $this->ask('Address of the second hotel')));
            try {
                $ctx->runUnrestricted(fn () => app(\App\Services\ChainHotelService::class)->add((string) $account->id, ['name' => $n2, 'city' => $c2, 'address' => $a2 !== '' ? $a2 : $address, 'rooms' => 0]));
            } catch (\Throwable $e) {
                $this->warn('The second hotel could not be added now (' . $e->getMessage() . '). Add it later with: php artisan Dahiinn:chain-add-hotel');
            }
        }

        $this->info('5. No trial, no plan pages: the licence rules instead ...');
        $far = '2037-12-01 00:00:00'; // the database date columns stop at the year 2038; the licence, not the trial date, limits a copy
        $ctx->runUnrestricted(function () use ($account, $far) {
            DB::table('hotel_accounts')->where('id', $account->id)->update(['trial_ends_at' => $far]);
            DB::table('subscriptions')->where('hotel_account_id', $account->id)->update(['status' => 'active', 'trial_ends_at' => $far, 'current_period_end' => $far]);
            DB::table('users')->where('scope', 'platform')->update(['status' => in_array('suspended', StatusService::STATUSES, true) ? 'suspended' : 'inactive']);
        });
        foreach (['CREDENTIALS_P1_S1.txt'] as $f) {
            if (is_file(base_path($f))) {
                @unlink(base_path($f));
            }
        }

        $this->info('6. Edition and licence key in .env ...');
        $this->setEnv('DAHIINN_EDITION', $edition);
        $this->setEnv('DAHIINN_LICENSE_PUBKEY', $pub ?? '');
        $this->setEnv('APP_NAME', '"' . str_replace('"', '', $name) . '"');
        Artisan::call('config:clear');
        $st = app(LicenseService::class)->status();

        $line = "Sign in at the site address with:\n  login code : " . $owner->user_code . "\n  password   : " . $password . "\n(You are asked to choose your own password at the first sign-in. Delete this file after that.)\n";
        @file_put_contents(storage_path('app/OWNER_LOGIN.txt'), $line);
        $this->newLine();
        $this->line($line);
        $this->info('Edition: ' . $edition . '. The licence runs ' . $st['days_left'] . ' days (until ' . substr($st['valid_until'], 0, 10) . ').');
        $this->line('Install code (needed for a renewal): ' . $st['install_id']);
        $this->line('The same text is in storage\\app\\OWNER_LOGIN.txt');
        return self::SUCCESS;
    }

    /** Creates the empty database of this folder when it is not there yet. */
    private function ensureDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Throwable $e) {
            // fall through: try to create it
        }
        try {
            $c = (array) config('database.connections.' . config('database.default'));
            $pdo = new \PDO('mysql:host=' . ($c['host'] ?? '127.0.0.1') . ';port=' . ($c['port'] ?? '3306'), (string) ($c['username'] ?? 'root'), (string) ($c['password'] ?? ''));
            $db = str_replace('`', '', (string) ($c['database'] ?? ''));
            if ($db === '') {
                return false;
            }
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $db . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            DB::purge();
            DB::connection()->getPdo();
            $this->line('Database ' . $db . ' was created.');
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function resetOwner(): int
    {
        $ctx = app(TenantContext::class);
        $owner = $ctx->runUnrestricted(fn () => User::withoutGlobalScopes()->where('role_key', 'chain_owner')->orderBy('created_at')->first());
        if (!$owner) {
            $this->error('There is no owner login yet.');
            return self::FAILURE;
        }
        $password = Str::password(12, symbols: false);
        $ctx->runUnrestricted(function () use ($owner, $password) {
            $owner->forceFill(['password' => $password, 'must_change_password' => true, 'status' => 'active'])->save();
        });
        $this->line("New password for " . $owner->user_code . " : " . $password . "\n(You are asked to choose your own password at the next sign-in.)");
        return self::SUCCESS;
    }

    private function publicKey(): ?string
    {
        $f = (string) $this->option('pubkey-file');
        if ($f === '') {
            $dir = getenv('DAHIINN_VENDOR_DIR') ?: 'C:\\DahiInnVendor';
            $f = rtrim($dir, '\\/') . DIRECTORY_SEPARATOR . 'public.key';
        }
        if (!is_file($f)) {
            return null;
        }
        $k = trim((string) file_get_contents($f));
        $raw = base64_decode($k, true);
        return ($raw !== false && strlen($raw) === 32) ? $k : null;
    }

    private function setEnv(string $key, string $value): void
    {
        $path = base_path('.env');
        $text = is_file($path) ? (string) file_get_contents($path) : '';
        $line = $key . '=' . $value;
        if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $text)) {
            $text = preg_replace('/^' . preg_quote($key, '/') . '=.*$/m', str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $text);
        } else {
            $text = rtrim($text) . "\n" . $line . "\n";
        }
        file_put_contents($path, $text);
    }
}
