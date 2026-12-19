<?php
// Dahiinn P11.S3 ID-0037 LOCKED R1

namespace App\Console\Commands;

use App\Support\Edition;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Checks that this copy is safe to run on an online server (sub-phase 11.3): the DahiInnChain server that every hotel laptop and the owner connect to.
 * With --fix it sets the safe .env values it is able to set (APP_ENV, APP_DEBUG, SESSION_SECURE_COOKIE).
 */
class DahiinnServerCheck extends Command
{
    protected $signature = 'Dahiinn:server-check {--fix : set the safe values in .env}';

    protected $description = 'Dahiinn 11.3: checks that this folder is ready to run as the online server of a chain (HTTPS, debug off, folders, database, licence).';

    /**
     * Pure: facts in, findings out. Each finding is [level, text] with level ok, warn or fail.
     *
     * @param  array<string,mixed>  $f
     * @return array<int,array{0:string,1:string}>
     */
    public static function grade(array $f): array
    {
        $out = [];
        $add = function (bool $good, string $okText, string $badText, string $level = 'fail') use (&$out) {
            $out[] = $good ? ['ok', $okText] : [$level, $badText];
        };
        $add(version_compare((string) ($f['php'] ?? '0'), '8.2.0', '>='), 'PHP ' . ($f['php'] ?? '?') . ' is new enough.', 'PHP is older than 8.2. Ask the host for PHP 8.2 or newer.');
        foreach (['sodium', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo'] as $e) {
            $add(!empty($f['ext'][$e]), 'PHP extension ' . $e . ' is on.', 'PHP extension ' . $e . ' is missing. Switch it on in the host control panel.');
        }
        $https = strncasecmp((string) ($f['app_url'] ?? ''), 'https://', 8) === 0;
        $add($https, 'APP_URL uses HTTPS.', 'APP_URL does not start with https://. Passwords would travel in the open. Get an SSL certificate (most hosts give one free) and set APP_URL=https://your-address in .env.');
        $add(empty($f['app_debug']), 'Debug is off.', 'APP_DEBUG is on. Error pages would show secrets. Run: php artisan Dahiinn:server-check --fix');
        $add(($f['app_env'] ?? '') === 'production', 'APP_ENV is production.', 'APP_ENV is not production. Run: php artisan Dahiinn:server-check --fix', 'warn');
        $add(!$https || !empty($f['session_secure']), 'Sign-in cookies are marked secure.', 'SESSION_SECURE_COOKIE is not true. Run: php artisan Dahiinn:server-check --fix', 'warn');
        $add(!empty($f['storage_writable']) && !empty($f['cache_writable']), 'The storage and cache folders can be written.', 'storage or bootstrap/cache cannot be written. Give the web user write access to both folders.');
        $add(empty($f['env_in_public']), 'No .env file is reachable from the web.', 'The web address is the project folder, so .env could be downloaded. Point the site to the public folder.');
        $add(!empty($f['db_ok']), 'The database answers.', 'The database cannot be reached. Check the DB_ lines of .env.');
        $add(($f['edition'] ?? '') === 'chain', 'This copy is a DahiInnChain.', 'This copy is not a DahiInnChain (DAHIINN_EDITION is ' . ($f['edition'] ?? 'empty') . '). Only a Chain copy should be the hotel-chain server.', 'warn');
        $add(($f['license'] ?? '') === 'ok', 'The licence is valid.', 'The licence is not valid (' . ($f['license'] ?? '?') . '). Open /license on the site.', 'warn');
        return $out;
    }

    public function handle(): int
    {
        if ($this->option('fix')) {
            foreach (['APP_ENV' => 'production', 'APP_DEBUG' => 'false'] as $k => $v) {
                $this->setEnv($k, $v);
            }
            if (strncasecmp((string) config('app.url'), 'https://', 8) === 0) {
                $this->setEnv('SESSION_SECURE_COOKIE', 'true');
            }
            $this->call('config:clear');
            $this->info('Safe values were written to .env.');
        }
        $db = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $db = false;
        }
        $lic = '?';
        try {
            $lic = (string) app(\App\Services\LicenseService::class)->status(false)['state'];
        } catch (\Throwable $e) {
            $lic = 'unknown';
        }
        $facts = [
            'php' => PHP_VERSION,
            'ext' => array_combine(['sodium', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo'], array_map('extension_loaded', ['sodium', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo'])),
            'app_url' => (string) config('app.url'),
            'app_debug' => (bool) config('app.debug'),
            'app_env' => (string) config('app.env'),
            'session_secure' => (bool) config('session.secure'),
            'storage_writable' => is_writable(storage_path()),
            'cache_writable' => is_writable(base_path('bootstrap/cache')),
            'env_in_public' => is_file(public_path('.env')),
            'db_ok' => $db,
            'edition' => Edition::mode(),
            'license' => $lic,
        ];
        $bad = 0;
        foreach (self::grade($facts) as [$level, $text]) {
            $mark = ['ok' => '[ OK ]', 'warn' => '[WARN]', 'fail' => '[FAIL]'][$level];
            $this->line($mark . ' ' . $text);
            $bad += $level === 'fail' ? 1 : 0;
        }
        $this->newLine();
        $this->line($bad === 0 ? 'No blocking problem found.' : $bad . ' blocking problem(s). Fix them before the hotels connect.');
        return $bad === 0 ? self::SUCCESS : self::FAILURE;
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
