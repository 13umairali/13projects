<?php
// Dahiinn P1.S3 ID-0030 LOCKED R8

namespace App\Console\Commands;

use App\Services\DemoSeeder;
use App\Services\ReferenceSeeder;
use App\Support\SeedTranslations;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class DahiinnInstall extends Command
{
    protected $signature = 'Dahiinn:install
        {--demo : Create the demo data (this is the default)}
        {--no-demo : Create the platform owners only, no demo data}
        {--random-passwords : Random passwords for every new demo account, including the twelve key ones}
        {--check : Do not install: verify tables, seed counts, version markers, routes and views}';

    protected $description = 'Dahiinn: loads reference data, creates the platform owners and the demo skeleton (never overwrites users); sub-phase 1.2 adds the identity upgrade step, sub-phase 1.3 adds the languages and screen texts.';

    public function handle(ReferenceSeeder $reference, DemoSeeder $demo): int
    {
        if ($this->option('demo') && $this->option('no-demo')) {
            $this->error('Use either --demo or --no-demo, not both.');
            return self::FAILURE;
        }
        if ($this->option('check')) {
            return $this->runCheck();
        }

        $random = (bool) $this->option('random-passwords');

        return app(TenantContext::class)->runUnrestricted(function () use ($reference, $demo, $random) {
            $this->info('Loading reference data (languages, countries, time zones, plans) ...');
            $added = $reference->run();
            foreach ($added as $table => $n) {
                $this->line('  ' . str_pad($table, 11) . ' +' . $n . ' new');
            }

            $this->info('Checking the platform owners ...');
            $created = $demo->platformUsers($random);

            if (!$this->option('no-demo')) {
                $this->info('Building the demo skeleton ...');
                $res = $demo->run($random);
                $created = array_merge($created, $res['created']);
                $this->line('  new hotel accounts: ' . $res['accounts'] . ', new properties: ' . $res['properties']);
            } else {
                $this->line('Demo data skipped (--no-demo).');
            }

            $this->identityUpgrade();
            $this->shellUpgrade();

            $this->writeCredentials($created);
            $this->printLogins($created, !$this->option('no-demo'));
            return self::SUCCESS;
        });
    }

    /**
     * Sub-phase 1.2, once: the twelve documented demo logins keep their listed passwords, so they are exempt from the
     * "must change the password at first sign-in" rule (only while nobody has changed their password yet).
     * Every person created from now on, and every reset, is forced to choose his own password.
     */
    private function identityUpgrade(): void
    {
        if (!Schema::hasTable('dahiinn_meta') || !Schema::hasColumn('users', 'password_changed_at')) {
            return;
        }
        if (DB::table('dahiinn_meta')->where('meta_key', 'p1s2_demo_exempt')->exists()) {
            return;
        }
        $n = DB::table('users')
            ->whereIn('user_code', array_keys(DemoSeeder::KEY_LOGINS))
            ->whereNull('password_changed_at')
            ->where('must_change_password', true)
            ->update(['must_change_password' => false]);
        DB::table('dahiinn_meta')->insert(['meta_key' => 'p1s2_demo_exempt', 'meta_value' => (string) $n, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        $this->line('  The documented demo logins are exempt from the forced password change (' . $n . ' updated). New people are not.');
    }


    /**
     * Sub-phase 1.3: the four languages of the master prompt that the 1.1 list did not have, and the starting screen texts
     * for all 30 languages. Existing rows are never changed (owner edits to a text survive a re-run).
     * Every text except English is machine-made and stored with the flag "needs human review".
     */
    private function shellUpgrade(): void
    {
        if (!Schema::hasTable('translations')) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $newLang = 0;
        $top = (int) DB::table('languages')->max('sort_order');
        foreach (SeedTranslations::extraLanguages() as [$code, $name, $native, $dir]) {
            $newLang += DB::table('languages')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'native_name' => $native, 'direction' => $dir,
                'is_enabled' => true, 'needs_review' => true, 'sort_order' => ++$top,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $added = 0;
        $rows = [];
        foreach (SeedTranslations::all() as $code => $texts) {
            foreach ($texts as $key => $text) {
                $rows[] = ['locale' => $code, 'text_key' => $key, 'text_value' => $text, 'needs_review' => $code !== 'en', 'created_at' => $now, 'updated_at' => $now];
            }
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            $added += DB::table('translations')->insertOrIgnore($chunk);
        }
        $this->line('  languages +' . $newLang . ' new, screen texts +' . $added . ' new (machine-made texts are flagged "needs review").');
    }

    private function writeCredentials(array $created): void
    {
        if (!$created) {
            return;
        }
        $lines = ['', '=== Dahiinn P1.S1 credentials, written ' . gmdate('Y-m-d H:i:s') . ' UTC ==='];
        foreach ($created as $c) {
            $lines[] = str_pad($c['user_code'], 20) . ' ' . str_pad($c['password'], 24) . ' ' . $c['role'];
        }
        file_put_contents(base_path('CREDENTIALS_P1_S1.txt'), implode(PHP_EOL, $lines) . PHP_EOL, FILE_APPEND);
        $this->line('New logins were also saved in CREDENTIALS_P1_S1.txt (this file is ignored by git; keep it private).');
    }

    private function printLogins(array $created, bool $withDemo): void
    {
        $rows = [];
        foreach (DemoSeeder::KEY_LOGINS as $code => [$fixed, $what]) {
            if (!$withDemo && !str_starts_with($code, 'platform.')) {
                continue;
            }
            $rows[] = [$code, isset($created[$code]) ? $created[$code]['password'] : '(already existed, unchanged)', $what];
        }
        foreach (['horizon.owner', 'royal.owner'] as $code) {
            if (isset($created[$code])) {
                $rows[] = [$code, $created[$code]['password'], 'Owner of a demo hotel (random password)'];
            }
        }
        $this->newLine();
        $this->info('Key logins');
        $this->table(['User ID', 'Password', 'Who'], $rows);
        $this->line('Sign in at /login with the User ID and the password.');
    }

    /** Verifies the installation. Exit code 0 when everything passes. */
    private function runCheck(): int
    {
        $fail = 0;
        $say = function (bool $ok, string $text) use (&$fail) {
            if (!$ok) {
                $fail++;
            }
            $this->line(($ok ? '  [PASS] ' : '  [FAIL] ') . $text);
        };

        $this->info('Dahiinn check');

        foreach (['users', 'languages', 'countries', 'timezones', 'plans', 'partner_networks', 'hotel_accounts', 'regions', 'properties', 'outlets', 'departments', 'stores', 'user_property_access', 'subscriptions', 'settings', 'audit_logs', 'domain_events', 'dahiinn_meta', 'login_history', 'permission_grants', 'translations'] as $t) {
            $say(Schema::hasTable($t), 'table ' . $t);
        }

        $counts = ['languages' => 31, 'countries' => 40, 'plans' => 4, 'timezones' => 300];
        foreach ($counts as $t => $min) {
            $n = Schema::hasTable($t) ? DB::table($t)->count() : 0;
            $say($n >= $min, $t . ' rows: ' . $n . ' (at least ' . $min . ')');
        }

        $file = storage_path('app/Dahiinn_version.json');
        $fileV = is_file($file) ? (json_decode((string) file_get_contents($file), true)['version'] ?? null) : null;
        $say($fileV !== null, 'version marker file: ' . ($fileV ?? 'missing'));
        $dbV = Schema::hasTable('dahiinn_meta') ? DB::table('dahiinn_meta')->where('meta_key', 'version')->value('meta_value') : null;
        $say($dbV !== null, 'version marker in database: ' . ($dbV ?? 'missing'));
        if ($fileV !== null && $dbV !== null) {
            $say($fileV === $dbV, 'both version markers agree');
        }

        foreach (['password_changed_at', 'failed_login_count', 'locked_until', 'last_login_ip', 'theme', 'layout'] as $col) {
            $say(Schema::hasColumn('users', $col), 'column users.' . $col);
        }

        $wantTexts = count(SeedTranslations::all()) * count(SeedTranslations::KEYS);
        $haveTexts = Schema::hasTable('translations') ? DB::table('translations')->count() : 0;
        $say($haveTexts >= $wantTexts, 'screen texts: ' . $haveTexts . ' (at least ' . $wantTexts . ' = ' . count(SeedTranslations::all()) . ' languages x ' . count(SeedTranslations::KEYS) . ' texts)');
        $say(count(SeedTranslations::malformed()) === 0, 'the built-in translation list is well formed' . (SeedTranslations::malformed() ? ': ' . implode(', ', SeedTranslations::malformed()) : ''));

        $routes = ['account.show', 'account.update', 'account.password', 'account.password.update', 'access.users.index', 'access.users.create', 'access.users.store', 'access.users.edit', 'access.users.update',
            'access.users.status', 'access.users.reset', 'access.users.permissions', 'access.users.permissions.update', 'access.users.permissions.reset', 'access.users.destroy', 'access.users.restore',
            'access.roles.index', 'access.roles.show', 'access.roles.update', 'access.roles.reset', 'access.history.index', 'access.history.export', 'platform.signins', 'platform.users.reset',
            'settings.index', 'settings.update', 'module.show', 'module.feature', 'assistant.ask', 'account.theme', 'account.layout',
            'public.home', 'public.register', 'login', 'logout', 'home', 'property.switch', 'properties.index', 'properties.store', 'platform.dashboard', 'platform.accounts.index', 'platform.plans.index', 'platform.users.index', 'platform.activity', 'platform.settings'];
        foreach ($routes as $r) {
            $say(Route::has($r), 'route ' . $r);
        }

        $views = ['account.show', 'account.password', 'access.users.index', 'access.users.form', 'access.users.created', 'access.roles.index', 'access.roles.matrix', 'access.history.index', 'platform.signins.index', 'settings.index', 'modules.show', 'modules.feature', 'partials.assistant', 'partials.sidebar',
            'layouts.public', 'layouts.app', 'public.home', 'public.register', 'auth.login', 'app.home', 'properties.index', 'properties.form', 'platform.dashboard', 'platform.accounts.index', 'platform.plans.index', 'platform.users.index', 'platform.activity.index', 'platform.settings.index'];
        foreach ($views as $v) {
            $say(View::exists($v), 'view ' . $v);
        }

        foreach (['storage/app', 'storage/logs', 'storage/framework/sessions', 'bootstrap/cache'] as $d) {
            $say(is_dir(base_path($d)) && is_writable(base_path($d)), 'writable folder ' . $d);
        }

        $this->newLine();
        $this->line($fail === 0 ? 'Check result: ALL PASSED' : 'Check result: ' . $fail . ' problem(s) found');
        return $fail === 0 ? self::SUCCESS : self::FAILURE;
    }
}
