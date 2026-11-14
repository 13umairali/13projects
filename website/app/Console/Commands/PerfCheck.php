<?php

namespace App\Console\Commands;

use App\Models\SystemSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * php artisan dahimail:perf-check
 * Looks at THIS server and prints what makes the site slow (settings that cost every request) with the fix for each.
 */
class PerfCheck extends Command
{
    protected $signature = 'dahimail:perf-check';
    protected $description = 'Checks this server for the usual causes of a slow site and prints what to change.';

    private array $rows = [];

    private function add(string $status, string $what, string $detail, string $fix = ''): void
    {
        $this->rows[] = [$status, $what, $detail, $fix];
    }

    public function handle(): int
    {
        $this->info('Dahimail performance check');
        $this->line('PHP ' . PHP_VERSION . ' | Laravel ' . app()->version() . ' | env=' . config('app.env'));
        $this->newLine();

        // ---- application settings
        config('app.debug')
            ? $this->add('SLOW', 'APP_DEBUG', 'on', 'Set APP_DEBUG=false and APP_ENV=production in .env (debug mode builds huge error pages and logs every query).')
            : $this->add('ok', 'APP_DEBUG', 'off');
        config('app.env') === 'production'
            ? $this->add('ok', 'APP_ENV', 'production')
            : $this->add('WARN', 'APP_ENV', (string) config('app.env'), 'Set APP_ENV=production.');

        foreach ([
            'config'  => [app()->getCachedConfigPath(), 'php artisan config:cache'],
            'routes'  => [app()->getCachedRoutesPath(), 'php artisan route:cache'],
            'events'  => [app()->getCachedEventsPath(), 'php artisan event:cache'],
        ] as $name => [$file, $cmd]) {
            file_exists($file)
                ? $this->add('ok', "{$name} cache", 'built')
                : $this->add('SLOW', "{$name} cache", 'missing', "Run: {$cmd}   (or simply: php artisan optimize). Re-run after every update.");
        }
        $views = glob(storage_path('framework/views/*.php')) ?: [];
        count($views) > 20
            ? $this->add('ok', 'compiled views', count($views) . ' files')
            : $this->add('WARN', 'compiled views', count($views) . ' files', 'Run: php artisan view:cache');

        $classmap = base_path('vendor/composer/autoload_classmap.php');
        (file_exists($classmap) && count(file($classmap)) > 3000)
            ? $this->add('ok', 'composer autoloader', 'optimized')
            : $this->add('WARN', 'composer autoloader', 'not optimized', 'Run: composer install --no-dev --optimize-autoloader');

        // ---- drivers
        $cache = (string) config('cache.default');
        $session = (string) config('session.driver');
        $queue = (string) config('queue.default');
        $broadcast = (string) config('broadcasting.default');
        $this->add($cache === 'database' ? 'SLOW' : 'ok', 'CACHE_STORE', $cache, $cache === 'database' ? 'Every cache read is a MySQL query. Use CACHE_STORE=file (or redis if installed).' : '');
        $this->add($session === 'database' ? 'SLOW' : 'ok', 'SESSION_DRIVER', $session, $session === 'database' ? 'Each page / poll reads AND writes a MySQL row. Use SESSION_DRIVER=file (or redis).' : '');
        $this->add($queue === 'sync' ? 'WARN' : 'ok', 'QUEUE_CONNECTION', $queue, $queue === 'sync' ? 'Jobs run inside the web request. Use database/redis plus a queue worker.' : '');
        $this->add($broadcast === 'null' ? 'WARN' : 'ok', 'BROADCAST_CONNECTION', $broadcast, $broadcast === 'null'
            ? 'Realtime is OFF, so calls / chat / mail rely on polling. A websocket server (Soketi / Reverb / Pusher) removes most polling.' : '');

        // ---- PHP
        if (function_exists('opcache_get_status') && ($st = @opcache_get_status(false))) {
            $mem = $st['memory_usage'] ?? [];
            $used = round((($mem['used_memory'] ?? 0)) / 1048576);
            $hit = round($st['opcache_statistics']['opcache_hit_rate'] ?? 0, 1);
            $this->add('ok', 'OPcache', "on, {$used} MB used, hit rate {$hit}%");
            if (ini_get('opcache.validate_timestamps') === '1' && (int) ini_get('opcache.revalidate_freq') < 10) {
                $this->add('WARN', 'opcache.revalidate_freq', (string) ini_get('opcache.revalidate_freq'), 'Set opcache.revalidate_freq=60 (or validate_timestamps=0 and restart PHP after each update).');
            }
        } else {
            $this->add('SLOW', 'OPcache', 'off (in this PHP)', 'Enable OPcache for the PHP version the website uses (CyberPanel: Websites > PHP Config). Without it every request compiles the whole framework.');
        }
        $this->add('ok', 'memory_limit', (string) ini_get('memory_limit'));

        // ---- timings
        $t = microtime(true);
        try { DB::select('select 1'); $dbMs = (microtime(true) - $t) * 1000; } catch (\Throwable $e) { $dbMs = -1; }
        $dbMs < 0
            ? $this->add('SLOW', 'database', 'cannot connect', 'Check DB_* in .env and that MySQL is running.')
            : $this->add($dbMs > 15 ? 'WARN' : 'ok', 'database round trip', round($dbMs, 1) . ' ms', $dbMs > 15 ? 'Slow for a local database. Is MySQL on this machine (127.0.0.1)? Check innodb_buffer_pool_size.' : '');

        $t = microtime(true);
        for ($i = 0; $i < 20; $i++) { Cache::get('perf-check-probe'); }
        $cacheMs = (microtime(true) - $t) * 1000 / 20;
        $this->add($cacheMs > 3 ? 'WARN' : 'ok', 'cache read', round($cacheMs, 2) . ' ms each', $cacheMs > 3 ? 'Each page makes many cache reads; switch CACHE_STORE to file/redis.' : '');

        $t = microtime(true);
        for ($i = 0; $i < 100; $i++) { SystemSetting::get('site_name', ''); }
        $setMs = (microtime(true) - $t) * 1000;
        $this->add($setMs > 50 ? 'WARN' : 'ok', '100 x SystemSetting::get', round($setMs, 1) . ' ms', $setMs > 50 ? 'Settings are read dozens of times per request.' : '');

        // ---- housekeeping
        try {
            if ($session === 'database') {
                $n = DB::table(config('session.table', 'sessions'))->count();
                $this->add($n > 20000 ? 'WARN' : 'ok', 'sessions table', "{$n} rows", $n > 20000 ? 'Prune old sessions (php artisan schedule:run must run every minute).' : '');
            }
            $jobs = DB::table('jobs')->count();
            $oldest = DB::table('jobs')->min('created_at');
            $age = $oldest ? now()->timestamp - (int) $oldest : 0;
            $this->add(($jobs > 200 || $age > 300) ? 'SLOW' : 'ok', 'queue backlog', "{$jobs} waiting" . ($age ? ", oldest {$age}s" : ''), ($jobs > 200 || $age > 300) ? 'The queue worker is not running or too slow: mail delivery, notifications and workflows wait in line. Run: php artisan queue:work (as a service / supervisor).' : '');
            $failed = DB::table('failed_jobs')->count();
            $this->add($failed > 50 ? 'WARN' : 'ok', 'failed jobs', (string) $failed, $failed > 50 ? 'Look at: php artisan queue:failed' : '');
        } catch (\Throwable $e) {
            $this->add('WARN', 'queue / session tables', 'not readable: ' . $e->getMessage());
        }
        $log = storage_path('logs/laravel.log');
        if (file_exists($log)) {
            $mb = round(filesize($log) / 1048576, 1);
            $this->add($mb > 100 ? 'WARN' : 'ok', 'laravel.log', "{$mb} MB", $mb > 100 ? 'Very large log. Truncate it and set LOG_LEVEL=warning (and LOG_CHANNEL=daily).' : '');
        }
        $this->add(in_array(config('logging.default'), ['single', 'stack'], true) && (config('logging.channels.single.level') ?? 'debug') === 'debug' ? 'WARN' : 'ok',
            'log level', (string) (config('logging.channels.single.level') ?? config('logging.channels.stack.level') ?? 'debug'), 'Set LOG_LEVEL=warning.');

        // ---- output
        $this->table(['', 'Check', 'Result', 'What to do'], $this->rows);
        $bad = collect($this->rows)->where(0, 'SLOW')->count();
        $warn = collect($this->rows)->where(0, 'WARN')->count();
        $this->newLine();
        $bad || $warn
            ? $this->warn("{$bad} item(s) marked SLOW and {$warn} WARN. Fix the SLOW ones first (see PERFORMANCE_GUIDE.txt).")
            : $this->info('Nothing obvious. If it is still slow: check the PHP worker limit and the server CPU/RAM (PERFORMANCE_GUIDE.txt).');

        return self::SUCCESS;
    }
}
