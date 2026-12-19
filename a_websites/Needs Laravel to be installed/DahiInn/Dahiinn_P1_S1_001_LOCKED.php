<?php
/**
 * Dahiinn P1.S1 ID-0001 LOCKED R1
 *
 * DAHIINN - Hotel Management SaaS
 * Installer for Phase 1, Sub-phase 1.1 (Foundation: project skeleton, database, tenancy hierarchy)
 * Locked file name : Dahiinn_P1_S1_001_LOCKED.php   (this file is assembled from 6 numbered parts)
 * Revision         : R1
 *
 * Run it from the Laragon Terminal, inside C:\Laragon\www\DahiInn :
 *     php Dahiinn_P1_S1_001_LOCKED.php
 *
 * PART MAP (the six parts are joined in order into ONE php file):
 *   part 1 : header, options, environment checks, MySQL, Composer, Laravel creation, helpers,
 *            version markers, file writer, --check            (THIS PART)
 *   part 2 : database migrations (tenancy hierarchy, plans, languages, countries, settings ...)
 *   part 3 : models, tenant scopes, TenantContext, middleware, services
 *   part 4 : controllers, routes, views, CSS (platform console, property switcher, front page)
 *   part 5 : artisan commands (Dahiinn:install, Dahiinn:selftest), seeders, demo skeleton
 *   part 6 : main program flow, manifest, final report
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    echo "Please run this file from a terminal:  php Dahiinn_P1_S1_001_LOCKED.php\n";
    exit(1);
}

date_default_timezone_set('UTC');

const DS = DIRECTORY_SEPARATOR;
const DAH_PRODUCT = 'Dahiinn';
const DAH_PHASE = 1;
const DAH_SUB = 1;
const DAH_VERSION = '1.1';
const DAH_REVISION = 'R1';
const DAH_INSTALLER_FILE = 'Dahiinn_P1_S1_001_LOCKED.php';
const DAH_TAG = 'Dahiinn P1.S1';

/* Shared state: options, counter for locked file IDs, list of generated files (for the manifest). */
$GLOBALS['DAH'] = [
    'opt' => [],
    'counter' => 1,      // ID-0001 is this installer; generated files start at ID-0002
    'manifest' => [],
];

/* ------------------------------------------------------------------ */
/* Small output helpers                                                */
/* ------------------------------------------------------------------ */

function dah_say(string $m = ''): void
{
    echo $m . PHP_EOL;
}

function dah_ok(string $m): void
{
    dah_say('  [ OK ] ' . $m);
}

function dah_warn(string $m): void
{
    dah_say('  [WARN] ' . $m);
}

function dah_info(string $m): void
{
    dah_say('         ' . $m);
}

function dah_head(string $m): void
{
    dah_say();
    dah_say('== ' . $m . ' ==');
}

function dah_fail(string $m, int $code = 1): never
{
    dah_say('  [FAIL] ' . $m);
    dah_say();
    dah_say('Nothing was damaged. Fix the point above, then run the same command again');
    dah_say('(this installer is safe to re-run). If you are stuck, paste this screen to me.');
    exit($code);
}

function dah_is_windows(): bool
{
    return DIRECTORY_SEPARATOR === '\\';
}

function dah_opt(string $key)
{
    return $GLOBALS['DAH']['opt'][$key] ?? null;
}

function dah_dir(): string
{
    return (string) $GLOBALS['DAH']['opt']['dir'];
}

/* Quote one argument for the Windows command line (cmd.exe). */
function dah_q(string $s): string
{
    return '"' . str_replace('"', '\\"', $s) . '"';
}

function dah_rel(string $base, string $path): string
{
    $base = rtrim($base, '\\/') . DS;
    return (strpos($path, $base) === 0) ? substr($path, strlen($base)) : $path;
}

/* ------------------------------------------------------------------ */
/* Command line options                                                */
/* ------------------------------------------------------------------ */

function dah_usage(): void
{
    dah_say('Dahiinn installer - Phase ' . DAH_PHASE . ', Sub-phase ' . DAH_SUB . ' (version ' . DAH_VERSION . ', ' . DAH_REVISION . ')');
    dah_say();
    dah_say('Usage:  php ' . DAH_INSTALLER_FILE . ' [options]');
    dah_say();
    dah_say('  --dir=PATH            project folder (default C:\\Laragon\\www\\DahiInn)');
    dah_say('  --db-name=NAME        database name (default Dahiinn_v1)');
    dah_say('  --db-host=HOST        MySQL host (default 127.0.0.1)');
    dah_say('  --db-port=PORT        MySQL port (default 3306)');
    dah_say('  --db-user=USER        MySQL user (default root)');
    dah_say('  --db-pass=PASSWORD    MySQL password (default empty, as in Laragon)');
    dah_say('  --anthropic-key=KEY   Claude API key for the AI help assistant (written to .env)');
    dah_say('  --random-passwords    random passwords for ALL demo accounts, including the twelve key ones');
    dah_say('  --no-demo             do not create demo data');
    dah_say('  --files-only          write the application files only (no Composer, no database, no migrations)');
    dah_say('  --laravel             only build or verify the Laravel skeleton and packages, then stop');
    dah_say('  --check               do not install: run php -l on every generated PHP file, list route names,');
    dah_say('                        view references and duplicate paths');
    dah_say('  --help                show this text');
}

function dah_parse_args(array $argv): array
{
    $defaultDir = dah_is_windows() ? 'C:\\Laragon\\www\\DahiInn' : (getcwd() . DS . 'DahiInn');
    $o = [
        'dir' => $defaultDir,
        'db-name' => 'Dahiinn_v1',
        'db-host' => '127.0.0.1',
        'db-port' => '3306',
        'db-user' => 'root',
        'db-pass' => '',
        'anthropic-key' => '',
        'random-passwords' => false,
        'no-demo' => false,
        'files-only' => false,
        'laravel' => false,
        'check' => false,
        'help' => false,
    ];

    $count = count($argv);
    for ($i = 1; $i < $count; $i++) {
        $a = (string) $argv[$i];
        if (strpos($a, '--') !== 0) {
            dah_fail('Unknown argument "' . $a . '". Options start with two dashes. Run with --help to see them.');
        }
        $a = substr($a, 2);
        $v = null;
        if (strpos($a, '=') !== false) {
            [$k, $v] = explode('=', $a, 2);
        } else {
            $k = $a;
        }
        if (!array_key_exists($k, $o)) {
            dah_fail('Unknown option --' . $k . '. Run with --help to see the list.');
        }
        if (is_bool($o[$k])) {
            $o[$k] = true;
        } else {
            if ($v === null) {
                $i++;
                $v = isset($argv[$i]) ? (string) $argv[$i] : '';
            }
            $o[$k] = $v;
        }
    }

    $dir = (string) $o['dir'];
    if (dah_is_windows()) {
        $dir = str_replace('/', '\\', $dir);
    }
    $o['dir'] = rtrim($dir, '\\/');
    if ($o['dir'] === '') {
        dah_fail('The project folder (--dir) must not be empty.');
    }
    return $o;
}

/* ------------------------------------------------------------------ */
/* Running other programs                                              */
/* ------------------------------------------------------------------ */

/* Run a command and show its output live. Returns the exit code. */
function dah_exec(string $cmd, ?string $cwd = null): int
{
    $p = @proc_open($cmd, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $cwd);
    if (!is_resource($p)) {
        return 127;
    }
    return proc_close($p);
}

/* Run a command quietly and return [exit code, combined output]. */
function dah_capture(string $cmd, ?string $cwd = null): array
{
    $p = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $cwd);
    if (!is_resource($p)) {
        return [127, 'could not start: ' . $cmd];
    }
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $code = proc_close($p);
    return [$code, trim((string) $out)];
}

/* ------------------------------------------------------------------ */
/* Step: PC checks                                                     */
/* ------------------------------------------------------------------ */

function dah_required_extensions(): array
{
    return [
        'mbstring', 'openssl', 'pdo_mysql', 'fileinfo', 'curl', 'zip', 'gd', 'intl', 'bcmath',
        'xmlreader', 'xmlwriter', 'simplexml', 'zlib', 'iconv',
        'ctype', 'tokenizer', 'json', 'dom', 'libxml',
    ];
}

function dah_check_environment(): void
{
    dah_head('Checking your PC');

    if (!function_exists('proc_open')) {
        dah_fail('The PHP function proc_open is disabled in php.ini (disable_functions). The installer needs it to run Composer.');
    }

    if (version_compare(PHP_VERSION, '8.2.0', '<')) {
        dah_fail('PHP ' . PHP_VERSION . ' is too old. Dahiinn needs PHP 8.2 or newer. In Laragon: right-click the Laragon window > PHP > choose a newer version, then open a NEW Laragon Terminal.');
    }
    dah_ok('PHP ' . PHP_VERSION . ' (' . PHP_BINARY . ')');

    $missing = [];
    foreach (dah_required_extensions() as $ext) {
        if (!extension_loaded($ext)) {
            $missing[] = $ext;
        }
    }
    if ($missing) {
        dah_say('  [FAIL] These PHP extensions are not enabled: ' . implode(', ', $missing));
        dah_say();
        dah_say('  How to enable them in Laragon (no file editing needed):');
        dah_say('    1. Right-click the Laragon window (or click the menu button).');
        dah_say('    2. Choose  PHP  >  Extensions.');
        dah_say('    3. Click each missing name above so that it gets a tick.');
        dah_say('    4. Laragon restarts its services by itself. Close this terminal,');
        dah_say('       open a NEW Laragon Terminal, go to the folder again and re-run the installer.');
        $ini = php_ini_loaded_file();
        if ($ini) {
            dah_say('  (Your active php.ini is: ' . $ini . ')');
        }
        exit(1);
    }
    dah_ok('All ' . count(dah_required_extensions()) . ' required PHP extensions are enabled.');

    putenv('COMPOSER_MEMORY_LIMIT=-1');
    putenv('COMPOSER_NO_INTERACTION=1');
    putenv('COMPOSER_ALLOW_SUPERUSER=1');
}

function dah_prepare_dir(string $dir): void
{
    if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
        dah_fail('Could not create the project folder ' . $dir . '. Create it in Windows Explorer and run again.');
    }
    if (!is_writable($dir)) {
        dah_fail('The folder ' . $dir . ' is not writable. Check that it is not read-only.');
    }
    dah_ok('Project folder: ' . $dir);
}

/* ------------------------------------------------------------------ */
/* Step: MySQL                                                         */
/* ------------------------------------------------------------------ */

function dah_db_connect(array $o, ?string $db = null): PDO
{
    $dsn = 'mysql:host=' . $o['db-host'] . ';port=' . $o['db-port'] . ($db !== null ? ';dbname=' . $db : '') . ';charset=utf8mb4';
    return new PDO($dsn, (string) $o['db-user'], (string) $o['db-pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
}

/* Creates the database if it does not exist and returns a connection to it. */
function dah_db_create(array $o): PDO
{
    $name = (string) $o['db-name'];
    if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
        dah_fail('The database name "' . $name . '" may only contain letters, digits and underscore.');
    }

    try {
        $pdo = dah_db_connect($o, null);
    } catch (PDOException $e) {
        dah_say('  [FAIL] Could not connect to MySQL at ' . $o['db-host'] . ':' . $o['db-port'] . ' as user "' . $o['db-user'] . '".');
        dah_say('         MySQL said: ' . $e->getMessage());
        dah_say();
        dah_say('  What to do:');
        dah_say('    1. In Laragon press "Start All" and wait until MySQL shows as running.');
        dah_say('    2. If your MySQL user or password is different, add --db-user=... --db-pass=... to the command.');
        exit(1);
    }

    $exists = $pdo->query("SHOW DATABASES LIKE '" . $name . "'")->fetchColumn() !== false;
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    dah_ok($exists ? 'Database ' . $name . ' already exists (kept as it is).' : 'Database ' . $name . ' created.');

    return dah_db_connect($o, $name);
}

/* ------------------------------------------------------------------ */
/* Step: Composer                                                      */
/* ------------------------------------------------------------------ */

function dah_composer_works(string $cmd): bool
{
    [$code, $out] = dah_capture($cmd . ' --version');
    return $code === 0 && stripos($out, 'Composer') !== false;
}

function dah_download_composer(string $dir): string
{
    $tools = $dir . DS . '_dahiinn_tools';
    if (!is_dir($tools) && !@mkdir($tools, 0777, true) && !is_dir($tools)) {
        dah_fail('Could not create ' . $tools);
    }
    $dest = $tools . DS . 'composer.phar';
    $url = 'https://getcomposer.org/download/latest-stable/composer.phar';
    dah_info('Downloading composer.phar from getcomposer.org ...');

    $ok = false;
    $err = '';
    $fh = @fopen($dest, 'wb');
    if ($fh) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fh,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 240,
        ]);
        $ok = curl_exec($ch) !== false;
        $err = curl_error($ch);
        curl_close($ch);
        fclose($fh);
    }
    if (!$ok || !is_file($dest) || filesize($dest) < 1000000) {
        @unlink($dest);
        dah_fail('Could not download Composer (' . ($err !== '' ? $err : 'no details') . '). Check your internet connection and run again.');
    }
    $cmd = dah_q(PHP_BINARY) . ' ' . dah_q($dest);
    if (!dah_composer_works($cmd)) {
        dah_fail('The downloaded composer.phar does not start. Delete the folder ' . $tools . ' and run again.');
    }
    dah_warn('composer.phar was downloaded over HTTPS but its signature was not verified by this installer.');
    return $cmd;
}

/* Returns the command string that starts Composer. Order: global, Laragon's, downloaded. */
function dah_find_composer(string $dir): string
{
    dah_head('Finding Composer');

    if (dah_composer_works('composer')) {
        dah_ok('Using the global Composer command.');
        return 'composer';
    }

    $binDir = dirname(dirname(dirname(PHP_BINARY)));
    $cands = [];
    foreach ([$binDir, 'C:\\Laragon\\bin', 'C:\\laragon\\bin'] as $b) {
        $cands[] = $b . DS . 'composer' . DS . 'composer.phar';
        $cands[] = $b . DS . 'composer' . DS . 'composer.bat';
    }
    $cands[] = $dir . DS . '_dahiinn_tools' . DS . 'composer.phar';

    foreach (array_unique($cands) as $c) {
        if (!is_file($c)) {
            continue;
        }
        $cmd = (substr($c, -5) === '.phar') ? dah_q(PHP_BINARY) . ' ' . dah_q($c) : dah_q($c);
        if (dah_composer_works($cmd)) {
            dah_ok('Using Composer found at ' . $c);
            return $cmd;
        }
    }

    dah_warn('Composer was not found on this PC. Downloading it into the project folder.');
    $cmd = dah_download_composer($dir);
    dah_ok('Composer downloaded and working.');
    return $cmd;
}

/* ------------------------------------------------------------------ */
/* Step: Laravel project                                               */
/* ------------------------------------------------------------------ */

function dah_rrmdir(string $path): void
{
    if (!is_dir($path)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $f) {
        if ($f->isDir() && !$f->isLink()) {
            @rmdir($f->getPathname());
        } else {
            @chmod($f->getPathname(), 0666);
            @unlink($f->getPathname());
        }
    }
    @rmdir($path);
}

/* Copy src into dst. Existing files are kept unless $overwrite. $skipTop lists top-level names to skip. */
function dah_copy_tree(string $src, string $dst, array $skipTop = [], bool $overwrite = false): int
{
    $n = 0;
    if (!is_dir($dst) && !@mkdir($dst, 0777, true) && !is_dir($dst)) {
        dah_fail('Could not create folder ' . $dst);
    }
    foreach (new DirectoryIterator($src) as $f) {
        if ($f->isDot()) {
            continue;
        }
        $name = $f->getFilename();
        if (in_array($name, $skipTop, true)) {
            continue;
        }
        $to = $dst . DS . $name;
        if ($f->isDir()) {
            $n += dah_copy_tree($f->getPathname(), $to, [], $overwrite);
        } elseif (!file_exists($to) || $overwrite) {
            if (@copy($f->getPathname(), $to)) {
                $n++;
            }
        }
    }
    return $n;
}

function dah_laravel_version(string $dir): string
{
    [$c, $out] = dah_capture(dah_q(PHP_BINARY) . ' artisan --version', $dir);
    if ($c === 0 && preg_match('/Laravel Framework\s+([0-9][0-9A-Za-z.\-]*)/', $out, $m) === 1) {
        return $m[1];
    }
    return 'unknown';
}

/* Creates the Laravel project (or upgrades an existing one). Returns the Laravel version text. */
function dah_create_project(string $composer, string $dir): string
{
    dah_head('Laravel project');

    $hasArtisan = is_file($dir . DS . 'artisan');
    $hasVendor = is_file($dir . DS . 'vendor' . DS . 'autoload.php');

    if ($hasArtisan && $hasVendor) {
        $v = dah_laravel_version($dir);
        dah_ok('Laravel project already present (Laravel ' . $v . '). It will be upgraded, not recreated.');
        return $v;
    }

    if (!$hasArtisan) {
        /* Composer refuses to create a project inside a folder that already holds files, and this folder
           holds your installer files. So the skeleton is built in a temporary neighbour folder first. */
        $tmp = $dir . '_tmp';
        if (is_dir($tmp)) {
            dah_rrmdir($tmp);
        }
        $chosen = null;
        foreach (['^13.0', '^12.0'] as $constraint) {
            dah_say('  Trying Laravel ' . $constraint . ' (first run downloads packages, this can take a few minutes) ...');
            $cmd = $composer . ' create-project ' . dah_q('laravel/laravel:' . $constraint) . ' ' . dah_q($tmp)
                . ' --prefer-dist --no-interaction --no-scripts';
            $code = dah_exec($cmd);
            if ($code === 0 && is_file($tmp . DS . 'artisan')) {
                $chosen = $constraint;
                break;
            }
            dah_warn('Laravel ' . $constraint . ' could not be installed here (exit code ' . $code . ').');
            dah_rrmdir($tmp);
        }
        if ($chosen === null) {
            dah_fail('Laravel could not be installed. Check: (1) you are online, (2) PHP is 8.2 or newer, (3) the messages printed above. Paste them to me if unsure.');
        }
        dah_ok('Laravel ' . $chosen . ' skeleton downloaded.');

        $copied = dah_copy_tree($tmp, $dir, ['vendor'], false);
        dah_rrmdir($tmp);
        dah_ok('Skeleton placed into ' . $dir . ' (' . $copied . ' files; your existing files were not touched).');
    }

    if (!is_file($dir . DS . '.env') && is_file($dir . DS . '.env.example')) {
        copy($dir . DS . '.env.example', $dir . DS . '.env');
        dah_ok('.env created from .env.example');
    }

    dah_say('  Installing PHP packages with Composer ...');
    $code = dah_exec($composer . ' install --no-interaction --prefer-dist', $dir);
    if ($code !== 0 || !is_file($dir . DS . 'vendor' . DS . 'autoload.php')) {
        dah_fail('Composer could not install the Laravel packages (exit code ' . $code . '). Read the messages above.');
    }

    $code = dah_exec(dah_q(PHP_BINARY) . ' artisan key:generate --force', $dir);
    if ($code !== 0) {
        dah_fail('php artisan key:generate failed. Read the messages above.');
    }

    $v = dah_laravel_version($dir);
    dah_ok('Laravel ' . $v . ' is ready.');
    return $v;
}

/* Extra packages. Required ones stop the install on failure; optional ones only warn and the app degrades. */
function dah_install_packages(string $composer, string $dir): array
{
    dah_head('Extra packages (PDF, Excel, QR code, images)');

    $optional = [
        'barryvdh/laravel-dompdf' => 'PDF output (fallback: plain print page)',
        'phpoffice/phpspreadsheet' => 'Excel files (fallback: CSV)',
        'endroid/qr-code' => 'QR codes (fallback: link text only)',
        'intervention/image' => 'image resizing (fallback: original image)',
    ];

    $status = [];
    foreach ($optional as $pkg => $why) {
        $lock = $dir . DS . 'composer.lock';
        $already = is_file($lock) && strpos((string) file_get_contents($lock), '"name": "' . $pkg . '"') !== false;
        if ($already) {
            dah_ok($pkg . ' already installed.');
            $status[$pkg] = true;
            continue;
        }
        dah_say('  Installing ' . $pkg . ' ...');
        $code = dah_exec($composer . ' require ' . dah_q($pkg) . ' --no-interaction --prefer-dist', $dir);
        if ($code === 0) {
            dah_ok($pkg . ' installed.');
            $status[$pkg] = true;
        } else {
            dah_warn($pkg . ' could not be installed. Dahiinn will continue with: ' . $why . '.');
            $status[$pkg] = false;
        }
    }
    return $status;
}

/* ------------------------------------------------------------------ */
/* .env helper                                                         */
/* ------------------------------------------------------------------ */

function dah_env_set(string $envFile, string $key, string $value): void
{
    $c = is_file($envFile) ? (string) file_get_contents($envFile) : '';

    if ($value === '') {
        $line = $key . '=';
    } elseif (preg_match('/[\s#"\'=$\\\\]/', $value) === 1) {
        $line = $key . '="' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    } else {
        $line = $key . '=' . $value;
    }

    $keyRx = preg_quote($key, '/');
    $replacer = static function () use ($line) {
        return $line;
    };

    if (preg_match('/^' . $keyRx . '=.*$/m', $c) === 1) {
        $c = (string) preg_replace_callback('/^' . $keyRx . '=.*$/m', $replacer, $c, 1);
    } elseif (preg_match('/^#\s*' . $keyRx . '=.*$/m', $c) === 1) {
        $c = (string) preg_replace_callback('/^#\s*' . $keyRx . '=.*$/m', $replacer, $c, 1);
    } else {
        $c = rtrim($c, "\r\n") . "\n" . $line . "\n";
    }
    file_put_contents($envFile, $c);
}

/* ------------------------------------------------------------------ */
/* Version markers (file + database): never run an older sub-phase     */
/* over a newer one                                                    */
/* ------------------------------------------------------------------ */

function dah_marker_path(string $dir): string
{
    return $dir . DS . 'storage' . DS . 'app' . DS . 'Dahiinn_version.json';
}

function dah_marker_read(string $dir): ?array
{
    $p = dah_marker_path($dir);
    if (!is_file($p)) {
        return null;
    }
    $j = json_decode((string) file_get_contents($p), true);
    return is_array($j) ? $j : null;
}

function dah_marker_write(string $dir): void
{
    $p = dah_marker_path($dir);
    if (!is_dir(dirname($p))) {
        @mkdir(dirname($p), 0777, true);
    }
    $old = dah_marker_read($dir);
    $data = [
        'product' => DAH_PRODUCT,
        'version' => DAH_VERSION,
        'phase' => DAH_PHASE,
        'subphase' => DAH_SUB,
        'revision' => DAH_REVISION,
        'installer' => DAH_INSTALLER_FILE,
        'first_installed_utc' => $old['first_installed_utc'] ?? gmdate('c'),
        'installed_at_utc' => gmdate('c'),
    ];
    file_put_contents($p, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
}

function dah_db_marker_table(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS dahiinn_meta ('
        . 'meta_key VARCHAR(100) NOT NULL PRIMARY KEY, '
        . 'meta_value TEXT NULL, '
        . 'updated_at DATETIME NULL'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

function dah_db_marker_read(PDO $pdo): ?string
{
    try {
        $st = $pdo->prepare('SELECT meta_value FROM dahiinn_meta WHERE meta_key = ?');
        $st->execute(['version']);
        $v = $st->fetchColumn();
        return $v === false ? null : (string) $v;
    } catch (PDOException $e) {
        return null;
    }
}

function dah_db_marker_write(PDO $pdo): void
{
    dah_db_marker_table($pdo);
    $st = $pdo->prepare(
        'INSERT INTO dahiinn_meta (meta_key, meta_value, updated_at) VALUES (?, ?, UTC_TIMESTAMP()) '
        . 'ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value), updated_at = UTC_TIMESTAMP()'
    );
    $st->execute(['version', DAH_VERSION]);
}

/* Stops the run if the project already holds a NEWER sub-phase than this installer. */
function dah_guard_version(string $dir, ?PDO $pdo): void
{
    $fileV = dah_marker_read($dir)['version'] ?? null;
    $dbV = $pdo ? dah_db_marker_read($pdo) : null;

    foreach (['storage/app/Dahiinn_version.json' => $fileV, 'database table dahiinn_meta' => $dbV] as $where => $v) {
        if ($v !== null && version_compare((string) $v, DAH_VERSION, '>')) {
            dah_fail('This project is already at Dahiinn version ' . $v . ' (recorded in ' . $where . '). '
                . 'This installer is version ' . DAH_VERSION . ' and must not run over a newer one. '
                . 'Use the installer of the newest sub-phase you have.');
        }
    }
    if ($fileV !== null || $dbV !== null) {
        dah_ok('Existing Dahiinn version ' . ($fileV ?? $dbV) . ' found; upgrading to ' . DAH_VERSION . '.');
    } else {
        dah_ok('No earlier Dahiinn version found: fresh install.');
    }
}

/* ------------------------------------------------------------------ */
/* Writing application files (with locked IDs and manifest)            */
/* ------------------------------------------------------------------ */

/* Writes one application file. Adds the locked ID header comment and records the file for the manifest. */
function dah_put(string $rel, string $content, string $purpose = ''): string
{
    $id = sprintf('ID-%04d', ++$GLOBALS['DAH']['counter']);
    $tag = DAH_TAG . ' ' . $id . ' LOCKED ' . DAH_REVISION;
    $name = basename($rel);
    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));

    if (substr($name, -10) === '.blade.php') {
        $content = '{{-- ' . $tag . ' --}}' . "\n" . $content;
    } elseif ($ext === 'php') {
        if (strpos($content, '<?php') === 0) {
            $nl = strpos($content, "\n");
            $content = ($nl === false)
                ? $content . "\n// " . $tag . "\n"
                : substr($content, 0, $nl + 1) . '// ' . $tag . "\n" . substr($content, $nl + 1);
        }
    } elseif ($ext === 'css' || $ext === 'js') {
        $content = '/* ' . $tag . ' */' . "\n" . $content;
    }

    if ($content === '' || substr($content, -1) !== "\n") {
        $content .= "\n";
    }

    $path = dah_dir() . DS . str_replace('/', DS, $rel);
    $folder = dirname($path);
    if (!is_dir($folder) && !@mkdir($folder, 0777, true) && !is_dir($folder)) {
        dah_fail('Could not create folder ' . $folder);
    }
    if (file_put_contents($path, $content) === false) {
        dah_fail('Could not write ' . $path);
    }

    $GLOBALS['DAH']['manifest'][] = ['id' => $id, 'path' => $rel, 'purpose' => $purpose];
    return $id;
}

/* ------------------------------------------------------------------ */
/* --check : php -l on every generated PHP file, routes, views         */
/* ------------------------------------------------------------------ */

function dah_collect_generated(string $dir): array
{
    $found = [];
    foreach (['app', 'routes', 'database', 'resources', 'config', 'bootstrap', 'public'] as $top) {
        $base = $dir . DS . $top;
        if (!is_dir($base)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!$f->isFile()) {
                continue;
            }
            if (!in_array(strtolower($f->getExtension()), ['php', 'js', 'css'], true)) {
                continue;
            }
            $fh = @fopen($f->getPathname(), 'rb');
            if (!$fh) {
                continue;
            }
            $head = (string) fread($fh, 400);
            fclose($fh);
            if (preg_match('/Dahiinn P\d+\.S\d+ ID-\d{4} LOCKED/', $head) === 1) {
                $found[] = $f->getPathname();
            }
        }
    }
    sort($found);
    return $found;
}

/* Returns 0 when everything is fine, 1 when problems were found. */
function dah_run_check(string $dir): int
{
    dah_head('Check: PHP syntax, route names, view references, duplicate paths');

    if (!is_file($dir . DS . 'artisan')) {
        dah_warn('No Laravel project found in ' . $dir . ' yet. Run the installer once (without --check) first.');
        return 1;
    }

    $errors = 0;
    $files = dah_collect_generated($dir);
    dah_say('  Generated files found: ' . count($files));

    $php = dah_q(PHP_BINARY);
    $linted = 0;
    $routeRefs = [];
    $viewRefs = [];
    $bladePairs = ['if' => 'endif', 'foreach' => 'endforeach', 'forelse' => 'endforelse', 'isset' => 'endisset'];

    foreach ($files as $f) {
        $rel = dah_rel($dir, $f);
        $isBlade = substr($f, -10) === '.blade.php';
        $isPhp = substr($f, -4) === '.php';
        $src = (string) file_get_contents($f);

        if ($isPhp && !$isBlade) {
            [$c, $out] = dah_capture($php . ' -l ' . dah_q($f));
            $linted++;
            if ($c !== 0) {
                $errors++;
                dah_say('  [FAIL] syntax: ' . $rel);
                dah_say('         ' . str_replace("\n", "\n         ", $out));
            }
        }

        if ($isBlade) {
            foreach ($bladePairs as $open => $close) {
                $o = preg_match_all('/@' . $open . '\s*\(/', $src);
                $cl = preg_match_all('/@' . $close . '\b/', $src);
                if ($o !== $cl) {
                    $errors++;
                    dah_say('  [FAIL] blade: ' . $rel . ' has ' . $o . ' @' . $open . ' but ' . $cl . ' @' . $close);
                }
            }
        }

        if ($isPhp) {
            if (preg_match_all('/\broute\(\s*[\'"]([A-Za-z0-9_.\-]+)[\'"]/', $src, $m)) {
                foreach ($m[1] as $n) {
                    $routeRefs[$n] = $routeRefs[$n] ?? $rel;
                }
            }
            if (preg_match_all('/\bview\(\s*[\'"]([A-Za-z0-9_.\-]+)[\'"]/', $src, $m)) {
                foreach ($m[1] as $n) {
                    $viewRefs[$n] = $viewRefs[$n] ?? $rel;
                }
            }
            if (preg_match_all('/@(?:extends|include|includeIf)\(\s*[\'"]([A-Za-z0-9_.\-]+)[\'"]/', $src, $m)) {
                foreach ($m[1] as $n) {
                    $viewRefs[$n] = $viewRefs[$n] ?? $rel;
                }
            }
        }
    }
    dah_ok('php -l run on ' . $linted . ' generated PHP files.');

    /* Views referenced must exist */
    $missingViews = 0;
    foreach ($viewRefs as $name => $where) {
        $file = $dir . DS . 'resources' . DS . 'views' . DS . str_replace('.', DS, $name) . '.blade.php';
        if (!is_file($file)) {
            $missingViews++;
            $errors++;
            dah_say('  [FAIL] view "' . $name . '" (used in ' . $where . ') does not exist.');
        }
    }
    dah_ok(count($viewRefs) . ' view references checked, ' . $missingViews . ' missing.');

    /* Routes */
    [$c, $out] = dah_capture($php . ' artisan route:list --json', $dir);
    $rows = null;
    if ($c === 0) {
        $start = strpos($out, '[');
        $rows = json_decode($start === false ? $out : substr($out, $start), true);
    }
    if (!is_array($rows)) {
        $errors++;
        dah_say('  [FAIL] php artisan route:list did not work. Output:');
        dah_say('         ' . str_replace("\n", "\n         ", substr($out, 0, 1500)));
    } else {
        $names = [];
        $seen = [];
        $dups = 0;
        foreach ($rows as $r) {
            if (!empty($r['name'])) {
                $names[(string) $r['name']] = true;
            }
            foreach (explode('|', (string) ($r['method'] ?? '')) as $method) {
                if ($method === 'HEAD' || $method === '') {
                    continue;
                }
                $key = $method . ' /' . ltrim((string) ($r['uri'] ?? ''), '/');
                if (isset($seen[$key])) {
                    $dups++;
                    $errors++;
                    dah_say('  [FAIL] duplicate path: ' . $key);
                }
                $seen[$key] = true;
            }
        }
        ksort($names);
        dah_ok(count($rows) . ' routes registered, ' . count($names) . ' named, ' . $dups . ' duplicate paths.');
        dah_say('  Route names:');
        foreach (array_keys($names) as $n) {
            dah_say('    ' . $n);
        }
        $missingRoutes = 0;
        foreach ($routeRefs as $n => $where) {
            if (!isset($names[$n])) {
                $missingRoutes++;
                $errors++;
                dah_say('  [FAIL] route name "' . $n . '" (used in ' . $where . ') is not defined.');
            }
        }
        dah_ok(count($routeRefs) . ' route-name references checked, ' . $missingRoutes . ' undefined.');
    }

    dah_say();
    if ($errors === 0) {
        dah_say('  CHECK RESULT: PASS (no problems found)');
        return 0;
    }
    dah_say('  CHECK RESULT: FAIL (' . $errors . ' problem(s) above). Paste this screen to me.');
    return 1;
}

/* ===================== END OF PART 1 of 6 - continue with part 2 ===================== */

/* ====================================================================== */
/* PART 2 of 6 - database migrations (Dahiinn P1.S1)                       */
/* Tables: users, reference data, tenancy hierarchy, platform tables.      */
/* Rules applied: UUID ids, money as integer minor units + currency code,  */
/* audit columns, soft delete, fixed status lists, tenant_id = the         */
/* hotel_account_id column, property_id where relevant.                    */
/* ====================================================================== */

/* Removes any other "create users table" migration that the Laravel skeleton may ship with, so only ours remains. */
function dah_clean_default_user_migrations(): void
{
    $folder = dah_dir() . DS . 'database' . DS . 'migrations';
    if (!is_dir($folder)) {
        return;
    }
    foreach (glob($folder . DS . '*create_users_table.php') ?: [] as $f) {
        if (basename($f) !== '0001_01_01_000000_create_users_table.php') {
            @unlink($f);
            dah_info('Removed duplicate default migration: ' . basename($f));
        }
    }
}

function dah_files_migrations(): void
{
    dah_head('Writing database migrations');
    dah_clean_default_user_migrations();

    /* ---------------------------------------------------------------- */
    /* 1. users (replaces the Laravel default file of the same name)     */
    /* ---------------------------------------------------------------- */
    dah_put('database/migrations/0001_01_01_000000_create_users_table.php', <<<'ST_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->nullable()->index();   // tenant (null for platform and network users)
                $t->uuid('partner_network_id')->nullable()->index(); // set for Network Admins
                $t->uuid('home_property_id')->nullable()->index();
                $t->string('user_code', 40)->unique();               // the login "User ID"
                $t->string('name');
                $t->string('email')->nullable()->unique();
                $t->string('phone', 40)->nullable()->unique();
                $t->string('password');
                $t->string('role_key', 60)->index();                 // e.g. platform_owner, property_gm
                $t->unsignedSmallInteger('rank')->default(30);       // 100 owner ... 10 guest
                $t->string('scope', 20)->default('property');        // platform|network|account|properties|property
                $t->string('status', 20)->default('active');         // active|inactive|suspended|blocked
                $t->string('status_reason')->nullable();
                $t->boolean('must_change_password')->default(false);
                $t->string('locale', 10)->nullable();
                $t->string('timezone', 64)->nullable();
                $t->timestamp('email_verified_at')->nullable();
                $t->timestamp('last_login_at')->nullable();
                $t->rememberToken();
                $this->audit($t);
            });
        }

        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $t) {
                $t->string('email')->primary();
                $t->string('token');
                $t->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $t) {
                $t->string('id')->primary();
                $t->char('user_id', 36)->nullable()->index();
                $t->string('ip_address', 45)->nullable();
                $t->text('user_agent')->nullable();
                $t->longText('payload');
                $t->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }

    private function audit(Blueprint $t): void
    {
        $t->uuid('created_by')->nullable();
        $t->uuid('updated_by')->nullable();
        $t->timestamps();
        $t->softDeletes();
    }
};
ST_EOF, 'Migration: users (UUID), password reset tokens, sessions');

    /* ---------------------------------------------------------------- */
    /* 2. reference tables: languages, countries, timezones, plans       */
    /* ---------------------------------------------------------------- */
    dah_put('database/migrations/2026_10_09_100010_create_dahiinn_reference_tables.php', <<<'ST_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('languages')) {
            Schema::create('languages', function (Blueprint $t) {
                $t->string('code', 10)->primary();               // e.g. en, ar, ur, pa-Arab
                $t->string('name');
                $t->string('native_name');
                $t->string('direction', 3)->default('ltr');      // ltr|rtl
                $t->boolean('is_enabled')->default(true);
                $t->boolean('needs_review')->default(true);      // machine-made seed text, needs human review
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $t) {
                $t->char('code', 2)->primary();                  // ISO 3166-1 alpha-2
                $t->string('name');
                $t->char('currency_code', 3);
                $t->string('default_timezone', 64);
                $t->json('timezones')->nullable();
                $t->json('languages')->nullable();
                $t->string('phone_prefix', 8)->nullable();
                $t->string('date_format', 20)->default('d/m/Y');
                $t->unsignedTinyInteger('week_start')->default(1);   // 0 Sunday ... 6 Saturday
                $t->json('tax_defaults')->nullable();                // starting points, confirm with a local accountant
                $t->json('emergency_numbers')->nullable();
                $t->json('payment_defaults')->nullable();
                $t->string('einvoice_status', 20)->default('none');  // none|placeholder|clearance|realtime
                $t->text('einvoice_note')->nullable();
                $t->boolean('verify_required')->default(true);       // every country pack is "(verify)"
                $t->date('last_reviewed_on')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('timezones')) {
            Schema::create('timezones', function (Blueprint $t) {
                $t->string('name', 64)->primary();               // IANA name, e.g. Asia/Karachi
                $t->string('region', 40)->index();
                $t->string('label');
            });
        }

        if (!Schema::hasTable('plans')) {
            Schema::create('plans', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('code', 40)->unique();
                $t->string('name');
                $t->text('description')->nullable();
                $t->unsignedBigInteger('price_minor')->default(0);   // smallest currency unit
                $t->char('currency_code', 3)->default('USD');
                $t->string('billing_period', 10)->default('monthly'); // monthly|yearly
                $t->unsignedSmallInteger('trial_days')->nullable();   // null = use the platform default (180)
                $t->unsignedInteger('max_properties')->nullable();    // null = unlimited
                $t->unsignedInteger('max_rooms')->nullable();
                $t->unsignedInteger('max_users')->nullable();
                $t->unsignedInteger('max_channels')->nullable();
                $t->json('features')->nullable();                     // feature flags per plan
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->boolean('is_active')->default(true);
                $t->boolean('is_public')->default(true);              // shown on the front page
                $t->boolean('is_default_value')->default(true);       // "default, owner to confirm"
                $t->uuid('created_by')->nullable();
                $t->uuid('updated_by')->nullable();
                $t->timestamps();
                $t->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
        Schema::dropIfExists('timezones');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('languages');
    }
};
ST_EOF, 'Migration: languages, countries, timezones, plans');

    /* ---------------------------------------------------------------- */
    /* 3. tenancy hierarchy                                              */
    /* Platform -> Partner Network -> Hotel Account -> Property ->       */
    /* Outlet / Department / Store                                       */
    /* ---------------------------------------------------------------- */
    dah_put('database/migrations/2026_10_09_100020_create_dahiinn_tenancy_tables.php', <<<'ST_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('partner_networks')) {
            Schema::create('partner_networks', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('code', 40)->unique();
                $t->string('name');
                $t->uuid('admin_user_id')->nullable()->index();      // the Network Admin
                $t->string('status', 20)->default('active');         // active|inactive|suspended|blocked
                $t->string('status_reason')->nullable();
                $this->audit($t);
            });
        }

        if (!Schema::hasTable('hotel_accounts')) {
            Schema::create('hotel_accounts', function (Blueprint $t) {
                $t->uuid('id')->primary();                           // this id is the tenant id everywhere
                $t->uuid('partner_network_id')->nullable()->index();
                $t->uuid('plan_id')->nullable()->index();
                $t->string('name')->unique();                        // a hotel name can be registered only once
                $t->string('slug', 80)->unique();                    // used in the hotel web address
                $t->string('account_type', 20)->default('independent'); // independent|chain
                $t->string('status', 20)->default('active');         // active|inactive|suspended|blocked
                $t->string('status_reason')->nullable();
                $t->string('email')->unique();                       // an email can be registered only once
                $t->string('phone', 40)->nullable();
                $t->string('owner_name')->nullable();
                $t->string('tax_number', 60)->nullable();
                $t->string('licence_number', 60)->nullable();
                $t->string('verification_status', 20)->default('pending'); // pending|verified|rejected
                $t->timestamp('verified_at')->nullable();
                $t->char('country_code', 2)->nullable();
                $t->char('reporting_currency', 3)->default('USD');
                $t->string('default_timezone', 64)->default('UTC');
                $t->string('default_language', 10)->default('en');
                $t->string('hotel_type_preset', 30)->default('mid_level'); // small|mid_level|resort|luxury|chain
                $t->timestamp('trial_starts_at')->nullable();
                $t->timestamp('trial_ends_at')->nullable();
                $t->string('registered_via', 40)->nullable();        // e.g. dahimail (10% discount rule is a setting)
                $t->unsignedSmallInteger('discount_percent')->default(0);
                $t->uuid('referred_by_account_id')->nullable()->index(); // referral link owner (percentage is a setting)
                $this->audit($t);
                $t->foreign('partner_network_id')->references('id')->on('partner_networks');
                $t->foreign('plan_id')->references('id')->on('plans');
            });
        }

        if (!Schema::hasTable('regions')) {
            Schema::create('regions', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id');
                $t->string('code', 30);
                $t->string('name');
                $this->audit($t);
                $t->unique(['hotel_account_id', 'code']);
                $t->foreign('hotel_account_id')->references('id')->on('hotel_accounts');
            });
        }

        if (!Schema::hasTable('properties')) {
            Schema::create('properties', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id');
                $t->uuid('region_id')->nullable()->index();
                $t->string('code', 30);
                $t->string('name');
                $t->string('status', 20)->default('active');         // active|inactive|suspended|blocked
                $t->string('status_reason')->nullable();
                $t->char('country_code', 2)->nullable();
                $t->string('city')->nullable();
                $t->string('state')->nullable();
                $t->string('postal_code', 20)->nullable();
                $t->string('address_line1')->nullable();
                $t->string('address_line2')->nullable();
                $t->string('phone', 40)->nullable();
                $t->string('email')->nullable();
                $t->char('currency_code', 3)->default('USD');
                $t->string('timezone', 64)->default('UTC');         // IANA name, per property
                $t->string('language', 10)->default('en');
                $t->char('tax_country', 2)->nullable();
                $t->unsignedTinyInteger('star_rating')->nullable();
                $t->string('logo_path')->nullable();
                $t->string('monogram', 4)->nullable();              // shown when there is no logo
                $t->decimal('latitude', 10, 7)->nullable();
                $t->decimal('longitude', 10, 7)->nullable();
                $t->unsignedSmallInteger('declared_rooms')->default(0);
                $t->timestamp('activated_at')->nullable();
                $t->timestamp('deactivated_at')->nullable();
                $this->audit($t);
                $t->unique(['hotel_account_id', 'code']);
                $t->index(['hotel_account_id', 'status']);
                $t->foreign('hotel_account_id')->references('id')->on('hotel_accounts');
                $t->foreign('region_id')->references('id')->on('regions');
            });
        }

        foreach (['outlets' => 'outlet_type', 'departments' => 'department_type', 'stores' => 'store_type'] as $table => $typeColumn) {
            if (Schema::hasTable($table)) {
                continue;
            }
            Schema::create($table, function (Blueprint $t) use ($typeColumn) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id');
                $t->string('code', 30);
                $t->string('name');
                $t->string($typeColumn, 30)->default('other');
                $t->string('status', 20)->default('active');
                $this->audit($t);
                $t->unique(['property_id', 'code']);
                $t->foreign('property_id')->references('id')->on('properties');
            });
        }

        if (!Schema::hasTable('user_property_access')) {
            Schema::create('user_property_access', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('user_id');
                $t->uuid('property_id');
                $t->uuid('granted_by')->nullable();
                $t->timestamps();
                $t->unique(['user_id', 'property_id']);
                $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $t->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_property_access');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('outlets');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('hotel_accounts');
        Schema::dropIfExists('partner_networks');
    }

    private function audit(Blueprint $t): void
    {
        $t->uuid('created_by')->nullable();
        $t->uuid('updated_by')->nullable();
        $t->timestamps();
        $t->softDeletes();
    }
};
ST_EOF, 'Migration: partner networks, hotel accounts, regions, properties, outlets, departments, stores, user property access');

    /* ---------------------------------------------------------------- */
    /* 4. platform tables: subscriptions, settings, audit log, events    */
    /* ---------------------------------------------------------------- */
    dah_put('database/migrations/2026_10_09_100030_create_dahiinn_platform_tables.php', <<<'ST_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('plan_id')->nullable()->index();
                $t->string('status', 20)->default('trial');           // trial|active|grace|expired|suspended|cancelled
                $t->timestamp('trial_starts_at')->nullable();
                $t->timestamp('trial_ends_at')->nullable();
                $t->timestamp('current_period_start')->nullable();
                $t->timestamp('current_period_end')->nullable();
                $t->timestamp('grace_ends_at')->nullable();
                $t->timestamp('cancelled_at')->nullable();
                $t->string('billing_period', 10)->default('monthly');
                $t->unsignedBigInteger('price_minor')->default(0);    // smallest currency unit
                $t->char('currency_code', 3)->default('USD');
                $t->uuid('created_by')->nullable();
                $t->uuid('updated_by')->nullable();
                $t->timestamps();
                $t->softDeletes();
                $t->foreign('hotel_account_id')->references('id')->on('hotel_accounts');
                $t->foreign('plan_id')->references('id')->on('plans');
            });
        }

        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('scope', 20);                              // platform|account|region|property
                $t->string('scope_ref', 60);                          // platform | account:<uuid> | region:<uuid> | property:<uuid>
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('region_id')->nullable();
                $t->uuid('property_id')->nullable()->index();
                $t->string('setting_key', 120);
                $t->longText('setting_value')->nullable();            // JSON text
                $t->boolean('is_locked')->default(false);             // locked by head office
                $t->date('effective_from')->nullable();
                $t->date('last_reviewed_on')->nullable();
                $t->string('note')->nullable();                       // e.g. "default, owner to confirm"
                $t->uuid('created_by')->nullable();
                $t->uuid('updated_by')->nullable();
                $t->timestamps();
                $t->unique(['scope_ref', 'setting_key']);
                $t->index('scope');
            });
        }

        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('property_id')->nullable()->index();
                $t->uuid('user_id')->nullable()->index();
                $t->string('action', 80)->index();
                $t->string('subject_type', 80)->nullable();
                $t->string('subject_id', 40)->nullable();
                $t->json('details')->nullable();
                $t->string('ip_address', 45)->nullable();
                $t->string('user_agent')->nullable();
                $t->char('prev_hash', 64)->nullable();                // tamper-evident chain of hashes
                $t->char('hash', 64);
                $t->timestamp('created_at')->useCurrent();            // append-only: no updated_at, no soft delete
            });
        }

        if (!Schema::hasTable('domain_events')) {
            Schema::create('domain_events', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('event_name', 80)->index();                // e.g. property.added
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('property_id')->nullable()->index();
                $t->json('payload')->nullable();
                $t->timestamp('occurred_at')->useCurrent();
                $t->timestamp('processed_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_events');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('subscriptions');
    }
};
ST_EOF, 'Migration: subscriptions, settings (with locks), audit log (hash chain), domain events');

    dah_ok('4 migration files written.');
}

/* ===================== END OF PART 2 of 6 - continue with part 3 ===================== */

/* ====================================================================== */
/* PART 3 of 6 - core code (Dahiinn P1.S1)                                 */
/* config, TenantContext, tenant scopes, models, services, middleware,     */
/* bootstrap/app.php, AppServiceProvider.                                  */
/* ====================================================================== */

function dah_files_core(): void
{
    dah_head('Writing core code (tenancy, models, services, middleware)');

    /* ---------------------------------------------------------------- */
    /* Config: every number is a DEFAULT, owner to confirm. The platform */
    /* console stores the real values in the settings table.             */
    /* ---------------------------------------------------------------- */
    dah_put('config/dahiinn.php', <<<'ST_EOF'
<?php

/*
 | Dahiinn defaults. Every value here is "default, owner to confirm".
 | The real values live in the `settings` table (platform scope) and can be edited by the Platform Owner.
 | This file is only the fallback when no setting row exists.
 */
return [
    'product' => 'Dahiinn',
    'version' => '1.1',

    'defaults' => [
        'trial.days' => 180,                       // trial length from the registration date
        'referral.percent' => 20,                  // % of the referred hotel's paid subscription, to the referrer
        'network.earning_percent' => 1,            // % earned by a Network Admin on his network's hotels
        'registration.discount_domain' => 'dahimail.com', // e-mail domain that gets the discount ("DahiMail")
        'registration.discount_percent' => 10,
        'subscription.grace_days' => 7,
        'plans.public_count' => 4,
        'hotel.url_pattern' => '{slug}.dahiinn.com',
        'hotel.local_url_pattern' => '/h/{slug}',  // used on a laptop until a real domain exists
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
    ],
];
ST_EOF, 'Config: default numbers (trial days, referral %, discount, grace days)');

    /* ---------------------------------------------------------------- */
    /* Providers and bootstrap                                           */
    /* ---------------------------------------------------------------- */
    dah_put('app/Providers/AppServiceProvider.php', <<<'ST_EOF'
<?php

namespace App\Providers;

use App\Support\TenantContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One request-scoped tenant context, shared by scopes, middleware, services and views.
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
    }

    public function boot(): void
    {
        //
    }
}
ST_EOF, 'Provider: registers the TenantContext singleton');

    dah_put('bootstrap/app.php', <<<'ST_EOF'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'dahiinn.active' => \App\Http\Middleware\EnsureActiveUser::class,
            'dahiinn.context' => \App\Http\Middleware\ResolveTenantContext::class,
            'dahiinn.platform' => \App\Http\Middleware\PlatformOwnerOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
ST_EOF, 'Bootstrap: registers the Dahiinn middleware aliases');

    /* ---------------------------------------------------------------- */
    /* TenantContext                                                     */
    /* ---------------------------------------------------------------- */
    dah_put('app/Support/TenantContext.php', <<<'ST_EOF'
<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Request-scoped answer to: "which hotel account and which properties may this request see?"
 *
 *  - not active + console  : unrestricted (installer, seeders, artisan)
 *  - not active + web      : fail closed (scopes return nothing)
 *  - platform owner        : unrestricted, unless "open workspace" is used (then limited to that account)
 *  - network admin         : no tenant data at all (only hotel_accounts of his network, by the model scope)
 *  - chain scope           : every property of the account
 *  - properties scope      : assigned properties only
 *  - property scope        : the home property only
 */
class TenantContext
{
    private bool $active = false;
    private bool $platform = false;
    private bool $workspace = false;
    private int $bypass = 0;
    private ?string $userId = null;
    private ?string $accountId = null;
    private ?string $networkId = null;
    private ?string $propertyId = null;   // null = combined view (all allowed properties)
    private array $allowed = [];

    public function reset(): void
    {
        $this->active = false;
        $this->platform = false;
        $this->workspace = false;
        $this->userId = null;
        $this->accountId = null;
        $this->networkId = null;
        $this->propertyId = null;
        $this->allowed = [];
    }

    public function initForUser(User $user, ?string $workspaceAccountId = null, ?string $selectedPropertyId = null): void
    {
        $this->reset();
        $this->active = true;
        $this->userId = (string) $user->id;

        if ($user->scope === 'platform') {
            if ($workspaceAccountId !== null && $user->rank >= 90) {
                $this->workspace = true;
                $this->accountId = $workspaceAccountId;
                $this->allowed = $this->allPropertyIds($workspaceAccountId);
            } else {
                $this->platform = true;
            }
        } elseif ($user->scope === 'network') {
            $this->networkId = $user->partner_network_id;
        } elseif (!empty($user->hotel_account_id)) {
            $this->accountId = (string) $user->hotel_account_id;
            if ($user->scope === 'account') {
                $this->allowed = $this->allPropertyIds($this->accountId);
            } else {
                $ids = [];
                if ($user->scope === 'properties') {
                    $ids = DB::table('user_property_access')->where('user_id', $user->id)->pluck('property_id')->all();
                }
                if (!empty($user->home_property_id)) {
                    $ids[] = $user->home_property_id;
                }
                $this->allowed = $this->validPropertyIds($this->accountId, array_values(array_unique($ids)));
            }
        }

        $this->propertyId = null;
        if ($selectedPropertyId !== null && in_array($selectedPropertyId, $this->allowed, true)) {
            $this->propertyId = $selectedPropertyId;
        } elseif (count($this->allowed) === 1) {
            $this->propertyId = $this->allowed[0];
        }
    }

    private function allPropertyIds(string $accountId): array
    {
        return DB::table('properties')
            ->where('hotel_account_id', $accountId)
            ->whereNull('deleted_at')
            ->pluck('id')->all();
    }

    private function validPropertyIds(string $accountId, array $ids): array
    {
        if (!$ids) {
            return [];
        }
        return DB::table('properties')
            ->where('hotel_account_id', $accountId)
            ->whereNull('deleted_at')
            ->whereIn('id', $ids)
            ->pluck('id')->all();
    }

    /** Property switcher. Returns false when the property is not allowed (nothing changes). */
    public function switchProperty(?string $propertyId): bool
    {
        if ($propertyId === null || $propertyId === '' || $propertyId === 'all') {
            if (count($this->allowed) === 1) {
                $this->propertyId = $this->allowed[0];
                return true;
            }
            $this->propertyId = null;
            return true;
        }
        if (!in_array($propertyId, $this->allowed, true)) {
            return false;
        }
        $this->propertyId = $propertyId;
        return true;
    }

    /** Run code with the scopes switched off (system jobs only). Always restores the state. */
    public function runUnrestricted(callable $fn)
    {
        $this->bypass++;
        try {
            return $fn();
        } finally {
            $this->bypass--;
        }
    }

    /**
     * Run code with the combined view (every property this user may see), whatever the property switcher shows.
     * Used by management screens (Chain & Properties) and by the switcher list itself. Never widens access:
     * the allowed list is unchanged. Always restores the chosen property.
     */
    public function runCombined(callable $fn)
    {
        $saved = $this->propertyId;
        $this->propertyId = null;
        try {
            return $fn();
        } finally {
            $this->propertyId = $saved;
        }
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function isPlatform(): bool
    {
        return $this->platform;
    }

    public function isWorkspace(): bool
    {
        return $this->workspace;
    }

    public function userId(): ?string
    {
        return $this->userId;
    }

    public function accountId(): ?string
    {
        return $this->accountId;
    }

    public function networkId(): ?string
    {
        return $this->networkId;
    }

    /** The selected property, or null in the combined ("All properties") view. */
    public function propertyId(): ?string
    {
        return $this->propertyId;
    }

    public function isCombined(): bool
    {
        return $this->propertyId === null;
    }

    public function allowedPropertyIds(): array
    {
        return $this->allowed;
    }

    /** Property ids a query may touch right now (selected one, or all allowed in the combined view). */
    public function scopedPropertyIds(): array
    {
        return $this->propertyId !== null ? [$this->propertyId] : $this->allowed;
    }

    public function isUnrestricted(): bool
    {
        if ($this->bypass > 0) {
            return true;
        }
        if (!$this->active) {
            return app()->runningInConsole();
        }
        return $this->platform;
    }

    public function canAccessProperty(?string $propertyId): bool
    {
        if ($this->isUnrestricted()) {
            return true;
        }
        return $propertyId !== null && in_array($propertyId, $this->allowed, true);
    }

    public function describe(): array
    {
        return [
            'active' => $this->active,
            'platform' => $this->platform,
            'workspace' => $this->workspace,
            'account' => $this->accountId,
            'network' => $this->networkId,
            'property' => $this->propertyId,
            'allowed' => $this->allowed,
        ];
    }
}
ST_EOF, 'TenantContext: current account, property or "all", allowed property ids');

    /* ---------------------------------------------------------------- */
    /* Scope traits                                                      */
    /* ---------------------------------------------------------------- */
    dah_put('app/Models/Concerns/BelongsToTenant.php', <<<'ST_EOF'
<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** Rows that carry hotel_account_id (the tenant id). Fail-closed outside a tenant. */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('dahiinn_tenant', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            if ($ctx->accountId() === null) {
                $q->whereRaw('1 = 0');
                return;
            }
            $q->where($q->getModel()->qualifyColumn('hotel_account_id'), $ctx->accountId());
        });

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            if (empty($model->hotel_account_id) && $ctx->accountId() !== null) {
                $model->hotel_account_id = $ctx->accountId();
            }
            if (!$ctx->isUnrestricted() && (string) $model->hotel_account_id !== (string) $ctx->accountId()) {
                throw new AuthorizationException('Writing into another hotel account is blocked.');
            }
        });

        // An existing record can never be moved to another hotel account (only system code may do that).
        static::updating(function ($model) {
            $ctx = app(TenantContext::class);
            if (!$ctx->isUnrestricted() && $model->isDirty('hotel_account_id')) {
                throw new AuthorizationException('Moving a record to another hotel account is blocked.');
            }
        });
    }
}
ST_EOF, 'Trait: tenant (hotel account) global scope');

    dah_put('app/Models/Concerns/BelongsToProperty.php', <<<'ST_EOF'
<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** Rows that carry property_id. A property_id of NULL means a chain-wide row (visible inside the tenant). */
trait BelongsToProperty
{
    public static function bootBelongsToProperty(): void
    {
        static::addGlobalScope('dahiinn_property', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            if ($ctx->accountId() === null) {
                $q->whereRaw('1 = 0');
                return;
            }
            $col = $q->getModel()->qualifyColumn('property_id');
            $ids = $ctx->scopedPropertyIds();
            $q->where(function (Builder $w) use ($col, $ids) {
                $w->whereIn($col, $ids)->orWhereNull($col);
            });
        });

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            if (empty($model->property_id) && $ctx->propertyId() !== null) {
                $model->property_id = $ctx->propertyId();
            }
            if (!empty($model->property_id) && !$ctx->canAccessProperty((string) $model->property_id)) {
                throw new AuthorizationException('Writing into a property you cannot access is blocked.');
            }
        });

        // Moving an existing record to a property the user cannot access is blocked as well.
        static::updating(function ($model) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted() || !$model->isDirty('property_id')) {
                return;
            }
            $new = $model->property_id;
            if (!empty($new) && !$ctx->canAccessProperty((string) $new)) {
                throw new AuthorizationException('Moving a record into a property you cannot access is blocked.');
            }
        });
    }
}
ST_EOF, 'Trait: property global scope');

    dah_put('app/Models/Concerns/IsTenantRoot.php', <<<'ST_EOF'
<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

/** For hotel_accounts: the tenant IS the row. A network admin sees only the accounts of his network. */
trait IsTenantRoot
{
    public static function bootIsTenantRoot(): void
    {
        static::addGlobalScope('dahiinn_tenant_root', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            $m = $q->getModel();
            if ($ctx->accountId() !== null) {
                $q->where($m->qualifyColumn('id'), $ctx->accountId());
            } elseif ($ctx->networkId() !== null) {
                $q->where($m->qualifyColumn('partner_network_id'), $ctx->networkId());
            } else {
                $q->whereRaw('1 = 0');
            }
        });
    }
}
ST_EOF, 'Trait: scope for hotel_accounts');

    dah_put('app/Models/Concerns/IsPropertyRoot.php', <<<'ST_EOF'
<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** For properties: the property IS the row. Limited to the allowed (or selected) property ids. */
trait IsPropertyRoot
{
    public static function bootIsPropertyRoot(): void
    {
        static::addGlobalScope('dahiinn_property_root', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            if ($ctx->accountId() === null) {
                $q->whereRaw('1 = 0');
                return;
            }
            $m = $q->getModel();
            $q->where($m->qualifyColumn('hotel_account_id'), $ctx->accountId())
                ->whereIn($m->qualifyColumn('id'), $ctx->scopedPropertyIds());
        });

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            if (empty($model->hotel_account_id) && $ctx->accountId() !== null) {
                $model->hotel_account_id = $ctx->accountId();
            }
            if (!$ctx->isUnrestricted() && (string) $model->hotel_account_id !== (string) $ctx->accountId()) {
                throw new AuthorizationException('Adding a property to another hotel account is blocked.');
            }
        });
    }
}
ST_EOF, 'Trait: scope for properties');

    /* ---------------------------------------------------------------- */
    /* Models                                                            */
    /* ---------------------------------------------------------------- */
    dah_put('app/Models/DahiinnModel.php', <<<'ST_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/** Base class: UUID id, soft delete, created_by / updated_by filled automatically. */
abstract class DahiinnModel extends Model
{
    use HasUuids, SoftDeletes;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (Auth::check()) {
                if (empty($m->created_by)) {
                    $m->created_by = Auth::id();
                }
                $m->updated_by = Auth::id();
            }
        });
        static::updating(function ($m) {
            if (Auth::check()) {
                $m->updated_by = Auth::id();
            }
        });
    }
}
ST_EOF, 'Base model for all Dahiinn tables');

    dah_put('app/Models/User.php', <<<'ST_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    use HasUuids, SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'rank' => 'integer',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'email_verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (Auth::check() && empty($m->created_by)) {
                $m->created_by = Auth::id();
            }
        });
        static::updating(function ($m) {
            if (Auth::check()) {
                $m->updated_by = Auth::id();
            }
        });
    }

    public function isPlatformOwner(): bool
    {
        return $this->scope === 'platform' && $this->rank >= 90;
    }

    public function isOriginalOwner(): bool
    {
        return $this->scope === 'platform' && $this->rank >= 100;
    }

    public function outranks(User $other): bool
    {
        return $this->rank > $other->rank;
    }

    public function account()
    {
        return $this->belongsTo(HotelAccount::class, 'hotel_account_id')->withoutGlobalScopes();
    }
}
ST_EOF, 'Model: User (login by User ID, rank, scope, status)');

    dah_put('app/Models/Language.php', <<<'ST_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'needs_review' => 'boolean'];
    }
}
ST_EOF, 'Model: Language (30 seeded)');

    dah_put('app/Models/Country.php', <<<'ST_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'timezones' => 'array',
            'languages' => 'array',
            'tax_defaults' => 'array',
            'emergency_numbers' => 'array',
            'payment_defaults' => 'array',
            'verify_required' => 'boolean',
            'last_reviewed_on' => 'date',
        ];
    }
}
ST_EOF, 'Model: Country (currency, time zones, tax starting points)');

    dah_put('app/Models/Plan.php', <<<'ST_EOF'
<?php

namespace App\Models;

class Plan extends DahiinnModel
{
    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'is_default_value' => 'boolean',
            'price_minor' => 'integer',
        ];
    }
}
ST_EOF, 'Model: Plan (editable by the Platform Owner)');

    dah_put('app/Models/PartnerNetwork.php', <<<'ST_EOF'
<?php

namespace App\Models;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

class PartnerNetwork extends DahiinnModel
{
    protected static function booted(): void
    {
        parent::booted();

        // A network admin sees only his own network. Other tenant users see no networks at all.
        static::addGlobalScope('dahiinn_network', function (Builder $q) {
            $ctx = app(TenantContext::class);
            if ($ctx->isUnrestricted()) {
                return;
            }
            if ($ctx->networkId() !== null) {
                $q->where($q->getModel()->qualifyColumn('id'), $ctx->networkId());
            } else {
                $q->whereRaw('1 = 0');
            }
        });
    }

    public function hotels()
    {
        return $this->hasMany(HotelAccount::class, 'partner_network_id');
    }
}
ST_EOF, 'Model: PartnerNetwork');

    dah_put('app/Models/HotelAccount.php', <<<'ST_EOF'
<?php

namespace App\Models;

use App\Models\Concerns\IsTenantRoot;

class HotelAccount extends DahiinnModel
{
    use IsTenantRoot;

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'trial_starts_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'discount_percent' => 'integer',
        ];
    }

    public function network()
    {
        return $this->belongsTo(PartnerNetwork::class, 'partner_network_id')->withoutGlobalScopes();
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function properties()
    {
        return $this->hasMany(Property::class, 'hotel_account_id');
    }

    public function regions()
    {
        return $this->hasMany(Region::class, 'hotel_account_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'hotel_account_id');
    }
}
ST_EOF, 'Model: HotelAccount (the tenant; independent hotel or chain)');

    dah_put('app/Models/Region.php', <<<'ST_EOF'
<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

class Region extends DahiinnModel
{
    use BelongsToTenant;

    public function properties()
    {
        return $this->hasMany(Property::class, 'region_id');
    }
}
ST_EOF, 'Model: Region / cluster');

    dah_put('app/Models/Property.php', <<<'ST_EOF'
<?php

namespace App\Models;

use App\Models\Concerns\IsPropertyRoot;

class Property extends DahiinnModel
{
    use IsPropertyRoot;

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'declared_rooms' => 'integer',
        ];
    }

    public function account()
    {
        return $this->belongsTo(HotelAccount::class, 'hotel_account_id')->withoutGlobalScopes();
    }

    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id')->withoutGlobalScopes();
    }

    public function outlets()
    {
        return $this->hasMany(Outlet::class, 'property_id');
    }

    public function departments()
    {
        return $this->hasMany(Department::class, 'property_id');
    }

    public function stores()
    {
        return $this->hasMany(Store::class, 'property_id');
    }

    /** One line address for printed documents (standing rule: documents show the property address). */
    public function fullAddress(): string
    {
        return implode(', ', array_filter([
            $this->address_line1, $this->address_line2, $this->city, $this->state, $this->postal_code, $this->country_code,
        ]));
    }
}
ST_EOF, 'Model: Property (one hotel in one city)');

    foreach (['Outlet' => 'restaurant, spa, banquet and similar outlets', 'Department' => 'departments', 'Store' => 'stores (main, kitchen, housekeeping, minibar)'] as $cls => $what) {
        dah_put('app/Models/' . $cls . '.php', <<<ST_EOF
<?php

namespace App\\Models;

use App\\Models\\Concerns\\BelongsToProperty;
use App\\Models\\Concerns\\BelongsToTenant;

class $cls extends DahiinnModel
{
    use BelongsToTenant, BelongsToProperty;

    public function property()
    {
        return \$this->belongsTo(Property::class, 'property_id')->withoutGlobalScopes();
    }
}
ST_EOF, 'Model: ' . $cls . ' (' . $what . ')');
    }

    dah_put('app/Models/Subscription.php', <<<'ST_EOF'
<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

class Subscription extends DahiinnModel
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'trial_starts_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'price_minor' => 'integer',
        ];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}
ST_EOF, 'Model: Subscription');

    dah_put('app/Models/Setting.php', <<<'ST_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'effective_from' => 'date',
            'last_reviewed_on' => 'date',
        ];
    }
}
ST_EOF, 'Model: Setting (platform, account, region, property scopes; locks)');

    dah_put('app/Models/AuditLog.php', <<<'ST_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Append-only. Updates and deletes are refused. */
class AuditLog extends Model
{
    use HasUuids;

    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new \LogicException('The audit log is append-only: rows cannot be changed.');
        });
        static::deleting(function () {
            throw new \LogicException('The audit log is append-only: rows cannot be deleted.');
        });
    }
}
ST_EOF, 'Model: AuditLog (append-only, hash chain)');

    dah_put('app/Models/DomainEvent.php', <<<'ST_EOF'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DomainEvent extends Model
{
    use HasUuids;

    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
ST_EOF, 'Model: DomainEvent (stored, replayable)');

    /* ---------------------------------------------------------------- */
    /* Services                                                          */
    /* ---------------------------------------------------------------- */
    dah_put('app/Services/AuditService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Writes the append-only audit log. Every row stores the hash of the row before it (tamper-evident chain). */
class AuditService
{
    public function log(string $action, ?Model $subject = null, array $details = [], ?string $accountId = null, ?string $propertyId = null): AuditLog
    {
        return DB::transaction(function () use ($action, $subject, $details, $accountId, $propertyId) {
            $prev = AuditLog::query()->orderByDesc('id')->lockForUpdate()->first();
            // The chain is read back in id order, so every new id must sort after the previous one,
            // even when two rows are written inside the same millisecond.
            $id = (string) Str::uuid7();
            $guard = 0;
            while ($prev && strcmp($id, (string) $prev->id) <= 0 && $guard++ < 500) {
                usleep(200);
                $id = (string) Str::uuid7();
            }
            $createdAt = now()->utc()->format('Y-m-d H:i:s');

            $row = [
                'id' => $id,
                'hotel_account_id' => $accountId,
                'property_id' => $propertyId,
                'user_id' => Auth::id(),
                'action' => $action,
                'subject_type' => $subject ? $subject->getTable() : null,
                'subject_id' => $subject ? (string) $subject->getKey() : null,
                'details' => $details,
                'ip_address' => request()?->ip(),
                'user_agent' => $this->clip((string) request()?->userAgent(), 250),
                'prev_hash' => $prev?->hash,
                'created_at' => $createdAt,
            ];
            $row['hash'] = $this->hashRow($row);

            return AuditLog::create($row);
        });
    }

    public function hashRow(array $r): string
    {
        $parts = [
            $r['prev_hash'] ?? '',
            $r['id'],
            $r['hotel_account_id'] ?? '',
            $r['property_id'] ?? '',
            $r['user_id'] ?? '',
            $r['action'],
            $r['subject_type'] ?? '',
            $r['subject_id'] ?? '',
            $this->canonical($r['details'] ?? []),
            $r['created_at'],
        ];
        return hash('sha256', implode('|', $parts));
    }

    /** Same JSON text no matter how MySQL re-orders keys. */
    private function canonical($v): string
    {
        return json_encode($this->sortKeys($v ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function sortKeys($v)
    {
        if (!is_array($v)) {
            return $v;
        }
        foreach ($v as $k => $x) {
            $v[$k] = $this->sortKeys($x);
        }
        if (array_keys($v) !== range(0, count($v) - 1)) {
            ksort($v);
        }
        return $v;
    }

    private function clip(string $s, int $n): string
    {
        return mb_substr($s, 0, $n);
    }

    /** Re-computes the whole chain. Returns [ok, rows checked, id of the first broken row or null]. */
    public function verifyChain(): array
    {
        $prevHash = null;
        $n = 0;
        foreach (AuditLog::query()->orderBy('id')->cursor() as $r) {
            $n++;
            $data = [
                'prev_hash' => $r->prev_hash,
                'id' => $r->id,
                'hotel_account_id' => $r->hotel_account_id,
                'property_id' => $r->property_id,
                'user_id' => $r->user_id,
                'action' => $r->action,
                'subject_type' => $r->subject_type,
                'subject_id' => $r->subject_id,
                'details' => $r->details,
                'created_at' => $r->getRawOriginal('created_at'),
            ];
            if ($r->prev_hash !== $prevHash || $this->hashRow($data) !== $r->hash) {
                return [false, $n, $r->id];
            }
            $prevHash = $r->hash;
        }
        return [true, $n, null];
    }
}
ST_EOF, 'Service: audit log writer and hash-chain verifier');

    dah_put('app/Services/EventService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\DomainEvent;

/** Stores domain events (property.added, hotel.suspended ...). Later phases attach ledger, notification and webhook handlers. */
class EventService
{
    public function record(string $name, array $payload = [], ?string $accountId = null, ?string $propertyId = null): DomainEvent
    {
        return DomainEvent::create([
            'event_name' => $name,
            'hotel_account_id' => $accountId,
            'property_id' => $propertyId,
            'payload' => $payload,
            'occurred_at' => now()->utc()->format('Y-m-d H:i:s'),
        ]);
    }
}
ST_EOF, 'Service: domain event store');

    dah_put('app/Services/SettingsResolver.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\Setting;
use RuntimeException;

/**
 * Settings inheritance: platform -> account (chain) -> region -> property.
 * A lower level may override a higher one unless the higher level is "locked by head office".
 * resolve() always says where the value came from.
 */
class SettingsResolver
{
    private function levels(?string $accountId, ?string $regionId, ?string $propertyId): array
    {
        $l = [['platform', 'platform']];
        if ($accountId) {
            $l[] = ['account', 'account:' . $accountId];
        }
        if ($regionId) {
            $l[] = ['region', 'region:' . $regionId];
        }
        if ($propertyId) {
            $l[] = ['property', 'property:' . $propertyId];
        }
        return $l;
    }

    /** @return array{value:mixed, source:string, locked:bool} */
    public function resolve(string $key, ?string $accountId = null, ?string $regionId = null, ?string $propertyId = null): array
    {
        $levels = $this->levels($accountId, $regionId, $propertyId);
        $rows = Setting::query()
            ->where('setting_key', $key)
            ->whereIn('scope_ref', array_column($levels, 1))
            ->get()->keyBy('scope_ref');

        $defaults = config('dahiinn.defaults', []);
        $value = $defaults[$key] ?? null;
        $source = 'default';
        $locked = false;

        foreach ($levels as [$scope, $ref]) {
            $row = $rows->get($ref);
            if (!$row) {
                continue;
            }
            if ($locked) {
                continue; // a higher level is locked: lower overrides are ignored
            }
            $value = json_decode((string) $row->setting_value, true);
            $source = $scope;
            $locked = (bool) $row->is_locked;
        }
        return ['value' => $value, 'source' => $source, 'locked' => $locked];
    }

    public function get(string $key, $default = null, ?string $accountId = null, ?string $regionId = null, ?string $propertyId = null)
    {
        $r = $this->resolve($key, $accountId, $regionId, $propertyId);
        return $r['source'] === 'default' && $r['value'] === null ? $default : $r['value'];
    }

    /**
     * Writes a value at one scope. $ids = ['account' => uuid, 'region' => uuid, 'property' => uuid] as needed.
     * Refuses to override a value that a higher level has locked.
     */
    public function set(string $scope, array $ids, string $key, $value, bool $locked = false, ?string $note = null): Setting
    {
        $ref = $scope === 'platform' ? 'platform' : $scope . ':' . ($ids[$scope] ?? '');
        if ($scope !== 'platform' && empty($ids[$scope])) {
            throw new RuntimeException('Setting scope "' . $scope . '" needs its id.');
        }

        $upper = $this->levels($ids['account'] ?? null, $ids['region'] ?? null, $ids['property'] ?? null);
        foreach ($upper as [$s, $r]) {
            if ($r === $ref) {
                break;
            }
            $row = Setting::query()->where('scope_ref', $r)->where('setting_key', $key)->first();
            if ($row && $row->is_locked) {
                throw new RuntimeException('"' . $key . '" is locked by head office (' . $s . ' level) and cannot be changed here.');
            }
        }

        return Setting::updateOrCreate(
            ['scope_ref' => $ref, 'setting_key' => $key],
            [
                'scope' => $scope,
                'hotel_account_id' => $ids['account'] ?? null,
                'region_id' => $ids['region'] ?? null,
                'property_id' => $ids['property'] ?? null,
                'setting_value' => json_encode($value, JSON_UNESCAPED_UNICODE),
                'is_locked' => $locked,
                'last_reviewed_on' => now()->utc()->toDateString(),
                'note' => $note,
            ]
        );
    }
}
ST_EOF, 'Service: settings inheritance with locks and source tracking');

    dah_put('app/Services/StatusService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * One place for status actions on users, networks, hotel accounts and properties:
 * activate, deactivate, suspend, block, remove (soft delete) and restore.
 * Users: you may only act on people ranked below you, never on yourself.
 */
class StatusService
{
    public const STATUSES = ['active', 'inactive', 'suspended', 'blocked'];
    public const ACTIONS = ['activate' => 'active', 'deactivate' => 'inactive', 'suspend' => 'suspended', 'block' => 'blocked'];

    private const PREFIX = ['hotel_accounts' => 'hotel', 'properties' => 'property', 'users' => 'user', 'partner_networks' => 'network'];
    private const VERB = ['active' => 'activated', 'inactive' => 'deactivated', 'suspended' => 'suspended', 'blocked' => 'blocked'];

    public function __construct(private AuditService $audit, private EventService $events)
    {
    }

    private function guardUser(Model $m, ?User $actor): void
    {
        if ($m instanceof User && $actor) {
            if ((string) $actor->id === (string) $m->id) {
                throw new AuthorizationException('Nobody changes their own status.');
            }
            if ($actor->rank <= $m->rank) {
                throw new AuthorizationException('You can only manage people ranked below you.');
            }
        }
    }

    private function accountIdOf(Model $m): ?string
    {
        return $m->getTable() === 'hotel_accounts' ? (string) $m->getKey() : ($m->hotel_account_id ?? null);
    }

    private function propertyIdOf(Model $m): ?string
    {
        return $m instanceof Property ? (string) $m->getKey() : ($m->property_id ?? null);
    }

    public function change(Model $m, string $status, ?string $reason = null, ?User $actor = null): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Unknown status "' . $status . '".');
        }
        $this->guardUser($m, $actor);

        $old = $m->status;
        $m->status = $status;
        $m->status_reason = $status === 'active' ? null : $reason;
        if ($m instanceof Property) {
            if ($status === 'active') {
                $m->activated_at = now()->utc();
                $m->deactivated_at = null;
            } else {
                $m->deactivated_at = now()->utc();
            }
        }
        $m->save();

        $name = (self::PREFIX[$m->getTable()] ?? $m->getTable()) . '.' . self::VERB[$status];
        $this->audit->log($name, $m, ['from' => $old, 'to' => $status, 'reason' => $reason], $this->accountIdOf($m), $this->propertyIdOf($m));
        $this->events->record($name, ['id' => (string) $m->getKey(), 'from' => $old, 'to' => $status], $this->accountIdOf($m), $this->propertyIdOf($m));
    }

    public function remove(Model $m, ?User $actor = null): void
    {
        $this->guardUser($m, $actor);
        $m->delete();
        $this->audit->log((self::PREFIX[$m->getTable()] ?? $m->getTable()) . '.removed', $m, [], $this->accountIdOf($m), $this->propertyIdOf($m));
    }

    public function restore(Model $m, ?User $actor = null): void
    {
        $this->guardUser($m, $actor);
        $m->restore();
        $this->audit->log((self::PREFIX[$m->getTable()] ?? $m->getTable()) . '.restored', $m, [], $this->accountIdOf($m), $this->propertyIdOf($m));
    }

    /** Returns a clear reason text when this user may not sign in, or null when everything is fine. Platform users: own status only. */
    public function loginBlockReason(User $u): ?string
    {
        if ($u->status !== 'active') {
            return 'Your account is ' . $u->status . ($u->status_reason ? ': ' . $u->status_reason : '.');
        }
        if ($u->scope === 'platform') {
            return null;
        }

        if ($u->scope === 'network' && $u->partner_network_id) {
            $n = DB::table('partner_networks')->where('id', $u->partner_network_id)->first();
            if (!$n || $n->deleted_at !== null) {
                return 'Your partner network was removed.';
            }
            if ($n->status !== 'active') {
                return 'Your partner network is ' . $n->status . ($n->status_reason ? ': ' . $n->status_reason : '.');
            }
        }

        if ($u->hotel_account_id) {
            $a = DB::table('hotel_accounts')->where('id', $u->hotel_account_id)->first();
            if (!$a || $a->deleted_at !== null) {
                return 'Your hotel account was removed.';
            }
            if ($a->status !== 'active') {
                return 'Your hotel account is ' . $a->status . ($a->status_reason ? ': ' . $a->status_reason : '.');
            }
        }

        if ($u->scope === 'property' && $u->home_property_id) {
            $p = DB::table('properties')->where('id', $u->home_property_id)->first();
            if (!$p || $p->deleted_at !== null) {
                return 'Your property was removed.';
            }
            if ($p->status !== 'active') {
                return 'Your property is ' . $p->status . ($p->status_reason ? ': ' . $p->status_reason : '.');
            }
        }
        return null;
    }
}
ST_EOF, 'Service: status actions (activate, deactivate, suspend, block, remove, restore) with rank rule');

    dah_put('app/Services/PlanLimitService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Plan limits for properties, rooms and users. A NULL limit means unlimited. */
class PlanLimitService
{
    public function limits(string $accountId): array
    {
        $plan = DB::table('hotel_accounts as a')
            ->leftJoin('plans as p', 'p.id', '=', 'a.plan_id')
            ->where('a.id', $accountId)
            ->first(['p.name', 'p.max_properties', 'p.max_rooms', 'p.max_users']);

        return [
            'plan' => $plan->name ?? null,
            'properties' => $plan->max_properties ?? null,
            'rooms' => $plan->max_rooms ?? null,
            'users' => $plan->max_users ?? null,
        ];
    }

    public function usage(string $accountId): array
    {
        return [
            'properties' => DB::table('properties')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->count(),
            'rooms' => (int) DB::table('properties')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->sum('declared_rooms'),
            'users' => DB::table('users')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->count(),
        ];
    }

    public function assertCanAddProperty(string $accountId): void
    {
        $limit = $this->limits($accountId)['properties'];
        $used = $this->usage($accountId)['properties'];
        if ($limit !== null && $used >= (int) $limit) {
            throw new RuntimeException('Your plan allows ' . $limit . ' propert' . ($limit == 1 ? 'y' : 'ies') . ' and you already have ' . $used . '. Upgrade the plan to add more.');
        }
    }

    public function assertCanAddUser(string $accountId): void
    {
        $limit = $this->limits($accountId)['users'];
        $used = $this->usage($accountId)['users'];
        if ($limit !== null && $used >= (int) $limit) {
            throw new RuntimeException('Your plan allows ' . $limit . ' users and you already have ' . $used . '. Upgrade the plan to add more.');
        }
    }
}
ST_EOF, 'Service: plan limits (properties, rooms, users)');

    /* ---------------------------------------------------------------- */
    /* Middleware                                                        */
    /* ---------------------------------------------------------------- */
    dah_put('app/Http/Middleware/EnsureActiveUser.php', <<<'ST_EOF'
<?php

namespace App\Http\Middleware;

use App\Services\StatusService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs the user out at once if the user, the property, the hotel account or the network is no longer active. */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user) {
            $reason = app(StatusService::class)->loginBlockReason($user);
            if ($reason !== null) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('login_error', $reason);
            }
        }
        return $next($request);
    }
}
ST_EOF, 'Middleware: sign out users whose account, property or hotel is not active');

    dah_put('app/Http/Middleware/ResolveTenantContext.php', <<<'ST_EOF'
<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

/**
 * Builds the TenantContext for every signed-in request from the user, the "open workspace" choice of a platform
 * owner and the property switcher (all stored in the session, re-validated on every request).
 */
class ResolveTenantContext
{
    public function handle(Request $request, Closure $next)
    {
        $ctx = app(TenantContext::class);
        $user = Auth::user();

        if ($user) {
            $workspace = $user->isPlatformOwner() ? $request->session()->get('dahiinn.workspace') : null;
            $ctx->initForUser($user, $workspace, $request->session()->get('dahiinn.property'));
            View::share('dahiinn_ctx', $ctx);
        } else {
            $ctx->reset();
        }

        return $next($request);
    }
}
ST_EOF, 'Middleware: builds the tenant context (account, property switcher) per request');

    dah_put('app/Http/Middleware/PlatformOwnerOnly.php', <<<'ST_EOF'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Only the Platform Owner (Original) and Platform Owner (Staff) may open the platform console. */
class PlatformOwnerOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (!$user || !$user->isPlatformOwner()) {
            abort(403, 'This area is for the platform owners only.');
        }
        return $next($request);
    }
}
ST_EOF, 'Middleware: platform owner guard');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far (core code written).');
}

/* ===================== END OF PART 3 of 6 - continue with part 4 ===================== */

/* ====================================================================== */
/* PART 4 of 6 - web layer, PHP side (Dahiinn P1.S1)                       */
/* Support helpers (Money, Roles, Shell), controllers, routes.             */
/* The pages (Blade views), CSS and JS are in part 4b (same part number).  */
/*                                                                          */
/* What is real logic in this part:                                         */
/*   - login by User ID / e-mail / phone, throttled, status reason shown    */
/*     only after the correct password                                      */
/*   - property switcher (server-validated)                                 */
/*   - chain: add / edit / activate / deactivate / suspend / block /        */
/*     remove / restore properties, plan limit on adding, structure lists   */
/*   - platform console: hotel accounts (create with first property,        */
/*     owner login, trial dates; edit; status actions; remove / restore;    */
/*     open workspace), plans, all logins, activity + hash-chain check,     */
/*     platform settings (trial days, referral %, discount ...)             */
/*   - public front page (plans from the database) and the registration     */
/*     availability check (unique hotel name and e-mail)                    */
/* What is NOT finished here: creating an account from the public           */
/*   registration page (sub-phase 6.1), change password (1.2), settings     */
/*   tree and Home tile grid (1.3).                                         */
/* ====================================================================== */

function dah_files_web_php(): void
{
    dah_head('Writing web layer (helpers, controllers, routes)');

    /* ---------------------------------------------------------------- */
    /* Support helpers                                                   */
    /* ---------------------------------------------------------------- */
    dah_put('app/Support/Money.php', <<<'ST_EOF'
<?php

namespace App\Support;

/** Money is always an integer in the smallest currency unit plus a currency code. Never a float. */
class Money
{
    private const ZERO = ['BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'UYI', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];
    private const THREE = ['BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND'];

    public static function exponent(string $currency): int
    {
        $c = strtoupper($currency);
        if (in_array($c, self::ZERO, true)) {
            return 0;
        }
        if (in_array($c, self::THREE, true)) {
            return 3;
        }
        return 2;
    }

    /** 2500 USD cents -> "USD 25.00" */
    public static function format(int $minor, string $currency): string
    {
        $cur = strtoupper($currency);
        return $cur . ' ' . self::fromMinor($minor, $cur, true);
    }

    /** 2500 -> "25.00" (no currency code). With $thousands the whole part gets separators. */
    public static function fromMinor(int $minor, string $currency, bool $thousands = false): string
    {
        $exp = self::exponent($currency);
        $neg = $minor < 0;
        $abs = abs($minor);
        $base = 10 ** $exp;
        $whole = intdiv($abs, $base);
        $frac = $abs % $base;
        $text = $thousands ? number_format($whole) : (string) $whole;
        if ($exp > 0) {
            $text .= '.' . str_pad((string) $frac, $exp, '0', STR_PAD_LEFT);
        }
        return ($neg ? '-' : '') . $text;
    }

    /** "25.50" -> 2550 (rounded half up) without floats. */
    public static function toMinor(string $amount, string $currency): int
    {
        $amount = trim($amount);
        if (preg_match('/^-?\d+(\.\d+)?$/', $amount) !== 1) {
            throw new \InvalidArgumentException('Not a valid amount: ' . $amount);
        }
        $neg = $amount[0] === '-';
        $amount = ltrim($amount, '-');
        $base = (string) (10 ** self::exponent($currency));
        $value = (int) bcadd(bcmul($amount, $base, 8), '0.5', 0);
        return $neg ? -$value : $value;
    }
}
ST_EOF, 'Helper: money as integer minor units');

    dah_put('app/Support/Roles.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * Role catalogue (section 6 of the master prompt).
 * Rank rule: a person may manage only people ranked below them, inside their own scope.
 * Scopes: platform | network | account | properties | property
 */
class Roles
{
    public static function all(): array
    {
        return [
            'platform_owner'           => ['label' => 'Platform Owner (Original)', 'rank' => 100, 'scope' => 'platform'],
            'platform_staff'           => ['label' => 'Platform Owner (Staff)', 'rank' => 90, 'scope' => 'platform'],
            'network_admin'            => ['label' => 'Network Admin', 'rank' => 80, 'scope' => 'network'],
            'chain_owner'              => ['label' => 'Chain Owner / Group Owner / Hotel Owner', 'rank' => 70, 'scope' => 'account'],

            'regional_manager'         => ['label' => 'Regional Manager', 'rank' => 60, 'scope' => 'properties'],
            'group_accountant'         => ['label' => 'Group Accountant', 'rank' => 60, 'scope' => 'account'],
            'group_purchasing_manager' => ['label' => 'Group Purchasing Manager', 'rank' => 60, 'scope' => 'account'],
            'group_hr_manager'         => ['label' => 'Group HR Manager', 'rank' => 60, 'scope' => 'account'],
            'group_revenue_manager'    => ['label' => 'Group Revenue Manager', 'rank' => 60, 'scope' => 'account'],

            'property_gm'              => ['label' => 'Property General Manager', 'rank' => 50, 'scope' => 'property'],

            'front_office_manager'     => ['label' => 'Front Office Manager', 'rank' => 40, 'scope' => 'property'],
            'housekeeping_supervisor'  => ['label' => 'Housekeeping Supervisor', 'rank' => 40, 'scope' => 'property'],
            'chef_fb_manager'          => ['label' => 'Chef / F&B Manager', 'rank' => 40, 'scope' => 'property'],
            'chief_accountant'         => ['label' => 'Chief Accountant', 'rank' => 40, 'scope' => 'property'],
            'purchasing_officer'       => ['label' => 'Purchasing Officer', 'rank' => 40, 'scope' => 'property'],
            'hr_manager'               => ['label' => 'HR Manager', 'rank' => 40, 'scope' => 'property'],
            'security_manager'         => ['label' => 'Security Manager', 'rank' => 40, 'scope' => 'property'],
            'maintenance_manager'      => ['label' => 'Maintenance Manager', 'rank' => 40, 'scope' => 'property'],
            'transport_manager'        => ['label' => 'Transport Manager', 'rank' => 40, 'scope' => 'property'],
            'marketing_manager'        => ['label' => 'Marketing Manager', 'rank' => 40, 'scope' => 'property'],

            'front_desk_agent'         => ['label' => 'Front Desk Agent', 'rank' => 30, 'scope' => 'property'],
            'cashier'                  => ['label' => 'Cashier', 'rank' => 30, 'scope' => 'property'],
            'housekeeper'              => ['label' => 'Housekeeper', 'rank' => 30, 'scope' => 'property'],
            'storekeeper'              => ['label' => 'Storekeeper', 'rank' => 30, 'scope' => 'property'],
            'waiter'                   => ['label' => 'Waiter', 'rank' => 30, 'scope' => 'property'],
            'cook'                     => ['label' => 'Cook', 'rank' => 30, 'scope' => 'property'],
            'accountant'               => ['label' => 'Accountant', 'rank' => 30, 'scope' => 'property'],
            'hr_officer'               => ['label' => 'HR Officer', 'rank' => 30, 'scope' => 'property'],
            'security_officer'         => ['label' => 'Security Officer', 'rank' => 30, 'scope' => 'property'],
            'driver'                   => ['label' => 'Driver', 'rank' => 30, 'scope' => 'property'],
            'technician'               => ['label' => 'Technician', 'rank' => 30, 'scope' => 'property'],

            'supplier'                 => ['label' => 'Supplier', 'rank' => 20, 'scope' => 'account'],
            'guest'                    => ['label' => 'Guest', 'rank' => 10, 'scope' => 'account'],
        ];
    }

    public static function label(string $key): string
    {
        return self::all()[$key]['label'] ?? $key;
    }

    public static function rankOf(string $key): int
    {
        return (int) (self::all()[$key]['rank'] ?? 0);
    }

    public static function scopeOf(string $key): string
    {
        return self::all()[$key]['scope'] ?? 'property';
    }
}
ST_EOF, 'Helper: role catalogue with rank and scope');

    dah_put('app/Support/Shell.php', <<<'ST_EOF'
<?php

namespace App\Support;

use App\Models\HotelAccount;
use App\Models\PartnerNetwork;
use App\Models\Property;
use Illuminate\Support\Facades\Auth;

/**
 * Everything the page header needs, computed once per request:
 * the hotel / chain name, the property switcher list and what the current view covers.
 * The queries go through the normal models, so the global scopes apply here too.
 */
class Shell
{
    private static ?array $memo = null;

    public static function data(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        $user = Auth::user();
        $ctx = app(TenantContext::class);

        $title = 'Dahiinn';
        $properties = [];

        if ($user) {
            if ($ctx->isPlatform()) {
                $title = 'Dahiinn Platform Console';
            } elseif ($ctx->accountId() !== null) {
                $account = HotelAccount::query()->find($ctx->accountId());
                $title = $account ? $account->name : 'Dahiinn';
                // The switcher must always list every allowed property, even while one of them is selected.
                $properties = $ctx->runCombined(fn () => Property::query()->orderBy('name')->get(['id', 'name', 'city', 'status'])->all());
            } elseif ($ctx->networkId() !== null) {
                $net = PartnerNetwork::query()->find($ctx->networkId());
                $title = $net ? 'Network: ' . $net->name : 'Dahiinn Network';
            }
        }

        $currentId = $ctx->propertyId() ?? 'all';
        $currentLabel = 'All properties (combined)';
        foreach ($properties as $p) {
            if ((string) $p->id === (string) $ctx->propertyId()) {
                $currentLabel = $p->name . ($p->city ? ' - ' . $p->city : '');
            }
        }
        if (count($properties) === 1) {
            $currentLabel = $properties[0]->name . ($properties[0]->city ? ' - ' . $properties[0]->city : '');
        }

        self::$memo = [
            'user' => $user,
            'title' => $title,
            'properties' => $properties,
            'showSwitcher' => count($properties) > 1,
            'currentId' => $currentId,
            'currentLabel' => $currentLabel,
            'workspace' => $ctx->isWorkspace(),
            'platform' => $ctx->isPlatform(),
        ];
        return self::$memo;
    }
}
ST_EOF, 'Helper: page header data (hotel name, switcher list, current view)');

    /* ---------------------------------------------------------------- */
    /* Public pages and login                                            */
    /* ---------------------------------------------------------------- */
    dah_put('app/Http/Controllers/PublicController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\SettingsResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Public front page (plans come from the database and are editable by the Platform Owner) and the
 * registration availability check. Creating the account from this page arrives in sub-phase 6.1.
 */
class PublicController extends Controller
{
    /** Shown until the owner edits "Key features" in the platform settings. They describe the planned product. */
    public static function defaultFeatures(): array
    {
        return [
            ['title' => 'Reservations and booking engine', 'text' => 'Take bookings from your own website and your front desk, with real availability and clear prices.'],
            ['title' => 'Front desk and night audit', 'text' => 'Arrivals, departures, room moves, folios and a day-end routine that cannot be run twice.'],
            ['title' => 'Housekeeping and laundry', 'text' => 'A live room status board, tasks, inspections and linen stock.'],
            ['title' => 'Restaurant, kitchen and room service', 'text' => 'POS, kitchen display, recipes and costing, with room charges posted to the guest folio.'],
            ['title' => 'Accounting and tax', 'text' => 'Double-entry books, automatic postings, trial balance, profit and loss, balance sheet and cash flow.'],
            ['title' => 'Purchasing, stores and suppliers', 'text' => 'Requests, approvals, orders, goods receipt and stock across stores and properties.'],
            ['title' => 'People and payroll', 'text' => 'Recruitment, contracts, rosters, attendance, leave and payroll.'],
            ['title' => 'Chains, groups and many cities', 'text' => 'One account for many properties: switch between them or see them all combined.'],
            ['title' => '30 languages, every time zone', 'text' => 'Staff and guests use their own language, including right-to-left scripts.'],
            ['title' => 'Keeps working offline', 'text' => 'Check-in, POS and billing continue when the internet drops, then sync.'],
        ];
    }

    public function home(SettingsResolver $settings)
    {
        $plans = Plan::query()->where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get();

        $features = $settings->get('site.key_features', null);
        if (!is_array($features) || $features === []) {
            $features = self::defaultFeatures();
        }

        return view('public.home', [
            'plans' => $plans,
            'features' => $features,
            'trialDays' => (int) $settings->get('trial.days', 180),
        ]);
    }

    public function registerForm(Request $request, SettingsResolver $settings)
    {
        return view('public.register', $this->registerContext($settings) + ['result' => null, 'plan' => (string) $request->query('plan', '')]);
    }

    public function registerCheck(Request $request, SettingsResolver $settings)
    {
        $data = $request->validate([
            'hotel_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'min:6', 'max:40'],
        ]);

        $name = trim((string) preg_replace('/\s+/', ' ', $data['hotel_name']));
        $slug = Str::slug($name);
        $email = mb_strtolower(trim($data['email']));
        $problems = [];

        if ($slug === '') {
            $problems['hotel_name'] = 'Please use letters or numbers in the hotel name.';
        } else {
            // Plain DB queries: nobody is signed in here, so the tenant scopes would hide every row.
            if (DB::table('hotel_accounts')->where('name', $name)->exists()) {
                $problems['hotel_name'] = 'This hotel name is already registered. Please choose another name.';
            } elseif (DB::table('hotel_accounts')->where('slug', $slug)->exists()) {
                $problems['hotel_name'] = 'A hotel with a very similar name already uses this web address. Please change the name slightly.';
            }
        }
        if (DB::table('hotel_accounts')->where('email', $email)->exists() || DB::table('users')->where('email', $email)->exists()) {
            $problems['email'] = 'This e-mail is already registered. Please use another e-mail.';
        }

        if ($problems !== []) {
            return back()->withInput()->withErrors($problems);
        }

        $ctx = $this->registerContext($settings);
        $domain = strtolower((string) $ctx['discountDomain']);
        $mailDomain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));
        $discount = ($domain !== '' && $mailDomain === $domain) ? (int) $ctx['discountPercent'] : 0;

        $pattern = (string) $settings->get('hotel.url_pattern', '{slug}.dahiinn.com');
        $local = (string) $settings->get('hotel.local_url_pattern', '/h/{slug}');

        return view('public.register', $ctx + [
            'plan' => (string) $request->input('plan', ''),
            'result' => [
                'name' => $name,
                'slug' => $slug,
                'url' => str_replace('{slug}', $slug, $pattern),
                'local_url' => str_replace('{slug}', $slug, $local),
                'email' => $email,
                'phone' => trim($data['phone']),
                'discount' => $discount,
            ],
        ]);
    }

    private function registerContext(SettingsResolver $settings): array
    {
        return [
            'trialDays' => (int) $settings->get('trial.days', 180),
            'discountDomain' => (string) $settings->get('registration.discount_domain', 'dahimail.com'),
            'discountPercent' => (int) $settings->get('registration.discount_percent', 10),
            'urlPattern' => (string) $settings->get('hotel.url_pattern', '{slug}.dahiinn.com'),
        ];
    }
}
ST_EOF, 'Controller: public front page and registration availability check');

    dah_put('app/Http/Controllers/AuthController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\StatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Basic sign-in for sub-phase 1.1: User ID, e-mail or phone, throttled.
 * The reason for a non-active account is shown only AFTER the correct password.
 * Login history, forced password change and two-factor arrive in 1.2 and 7.5.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return view('auth.login');
    }

    public function login(Request $request, StatusService $status, AuditService $audit)
    {
        $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $login = trim((string) $request->input('login'));
        $key = 'dahiinn-login:' . mb_strtolower($login) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'Too many sign-in attempts. Please try again in ' . $seconds . ' seconds.']);
        }

        $user = User::query()
            ->where('user_code', $login)
            ->orWhere('email', $login)
            ->orWhere('phone', $login)
            ->first();

        if (!$user || !Hash::check((string) $request->input('password'), (string) $user->password)) {
            RateLimiter::hit($key, 60);
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'The User ID or the password is not correct.']);
        }

        $reason = $status->loginBlockReason($user);
        if ($reason !== null) {
            return back()->withInput($request->only('login'))->withErrors(['login' => $reason]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        DB::table('users')->where('id', $user->id)->update(['last_login_at' => gmdate('Y-m-d H:i:s')]);
        $audit->log('user.login', $user, ['via' => 'password'], $user->hotel_account_id, $user->home_property_id);

        return redirect()->intended($user->isPlatformOwner() ? route('platform.dashboard') : route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('public.home');
    }
}
ST_EOF, 'Controller: sign in and sign out');

    dah_put('app/Http/Controllers/HomeController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\HotelAccount;
use App\Models\Property;
use App\Services\PlanLimitService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The signed-in start page of sub-phase 1.1 and the property switcher. The Home tile grid arrives in 1.3. */
class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $ctx = app(TenantContext::class);

        if ($user->isPlatformOwner() && !$ctx->isWorkspace()) {
            return redirect()->route('platform.dashboard');
        }

        $account = $ctx->accountId() ? HotelAccount::query()->with('plan')->find($ctx->accountId()) : null;
        $properties = Property::query()->orderBy('name')->get();

        $usage = null;
        $limits = null;
        if ($account) {
            $svc = app(PlanLimitService::class);
            $usage = $svc->usage((string) $account->id);
            $limits = $svc->limits((string) $account->id);
        }

        $canManage = (int) $user->rank >= 70 && ($user->scope === 'account' || $ctx->isWorkspace());

        return view('app.home', compact('account', 'properties', 'usage', 'limits', 'canManage'));
    }

    /** Property switcher. The choice is checked against the allowed properties and kept in the session. */
    public function switchProperty(Request $request)
    {
        $value = (string) $request->input('property', 'all');
        if ($value === '') {
            $value = 'all';
        }

        $ctx = app(TenantContext::class);
        if (!$ctx->switchProperty($value)) {
            abort(403, 'You cannot use that property.');
        }

        $request->session()->put('dahiinn.property', $value);
        return back();
    }
}
ST_EOF, 'Controller: signed-in home and property switcher');

    /* ---------------------------------------------------------------- */
    /* Chain: properties and their structure                             */
    /* ---------------------------------------------------------------- */
    dah_put('app/Http/Controllers/PropertyController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Language;
use App\Models\Property;
use App\Models\Region;
use App\Services\AuditService;
use App\Services\EventService;
use App\Services\PlanLimitService;
use App\Services\StatusService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Chain and Properties: add, edit, activate, deactivate, suspend, block, remove and restore a property. */
class PropertyController extends Controller
{
    /** Chain / hotel owners (and a platform owner with a workspace open) may manage properties. */
    private function authorizeManage(): TenantContext
    {
        $user = Auth::user();
        $ctx = app(TenantContext::class);

        abort_unless($user && (int) $user->rank >= 70 && ($user->scope === 'account' || $ctx->isWorkspace()), 403, 'Only chain or hotel owners can manage properties.');
        abort_if($ctx->accountId() === null, 403, 'Open a hotel workspace first.');

        return $ctx;
    }

    private function rules(string $accountId, ?string $ignoreId): array
    {
        return [
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('properties', 'code')->where('hotel_account_id', $accountId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:80'],
            'country_code' => ['required', 'exists:countries,code'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address_line1' => ['required', 'string', 'max:160'],
            'address_line2' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'currency_code' => ['required', 'alpha', 'size:3'],
            'timezone' => ['required', 'timezone'],
            'language' => ['required', 'exists:languages,code'],
            'tax_country' => ['nullable', 'exists:countries,code'],
            'star_rating' => ['nullable', 'integer', 'between:1,5'],
            'declared_rooms' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'monogram' => ['nullable', 'string', 'max:4'],
        ];
    }

    private function formData(): array
    {
        return [
            'countries' => Country::query()->orderBy('name')->get(['code', 'name', 'currency_code', 'default_timezone']),
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name']),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ];
    }

    private function regionId(string $accountId, ?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $code = Str::limit(Str::slug($name), 30, '');
        $region = Region::query()->firstOrCreate(
            ['hotel_account_id' => $accountId, 'code' => $code],
            ['name' => $name]
        );
        return (string) $region->id;
    }

    /**
     * Finds one property of this account for a management screen. Done here, not by route-model binding:
     * binding runs before the tenant context exists (it would find nothing), and the property switcher must
     * not hide the other properties of the chain from the Chain & Properties screen.
     */
    private function managed(string $id): Property
    {
        $ctx = app(TenantContext::class);
        return $ctx->runCombined(fn () => Property::query()->findOrFail($id));
    }

    public function index()
    {
        $ctx = $this->authorizeManage();

        $properties = $ctx->runCombined(fn () => Property::query()->with('region')->orderBy('name')->get());
        $removed = Property::withoutGlobalScopes()->onlyTrashed()
            ->where('hotel_account_id', $ctx->accountId())->orderBy('name')->get();

        $svc = app(PlanLimitService::class);
        $usage = $svc->usage((string) $ctx->accountId());
        $limits = $svc->limits((string) $ctx->accountId());

        return view('properties.index', [
            'properties' => $properties,
            'removed' => $removed,
            'usage' => $usage,
            'limits' => $limits,
            'statuses' => StatusService::STATUSES,
        ]);
    }

    public function create()
    {
        $this->authorizeManage();
        return view('properties.form', $this->formData() + ['property' => null, 'regionName' => '']);
    }

    public function store(Request $request, PlanLimitService $limits, AuditService $audit, EventService $events)
    {
        $ctx = $this->authorizeManage();
        $accountId = (string) $ctx->accountId();
        $d = $request->validate($this->rules($accountId, null));

        try {
            $limits->assertCanAddProperty($accountId);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['plan' => $e->getMessage()]);
        }

        $property = Property::create([
            'hotel_account_id' => $accountId,
            'region_id' => $this->regionId($accountId, $d['region'] ?? null),
            'code' => strtoupper($d['code']),
            'name' => $d['name'],
            'status' => 'active',
            'country_code' => $d['country_code'],
            'city' => $d['city'],
            'state' => $d['state'] ?? null,
            'postal_code' => $d['postal_code'] ?? null,
            'address_line1' => $d['address_line1'],
            'address_line2' => $d['address_line2'] ?? null,
            'phone' => $d['phone'] ?? null,
            'email' => $d['email'] ?? null,
            'currency_code' => strtoupper($d['currency_code']),
            'timezone' => $d['timezone'],
            'language' => $d['language'],
            'tax_country' => $d['tax_country'] ?? $d['country_code'],
            'star_rating' => $d['star_rating'] ?? null,
            'declared_rooms' => (int) ($d['declared_rooms'] ?? 0),
            'monogram' => ($d['monogram'] ?? null) ?: null,
            'activated_at' => now()->utc(),
        ]);

        $audit->log('property.added', $property, ['name' => $property->name], $accountId, (string) $property->id);
        $events->record('property.added', ['id' => (string) $property->id, 'name' => $property->name], $accountId, (string) $property->id);

        return redirect()->route('properties.index')->with('ok', 'Property "' . $property->name . '" was added. It appears in the property switcher from your next click.');
    }

    public function edit(string $property)
    {
        $ctx = $this->authorizeManage();
        $property = $this->managed($property);

        // Outlets, departments and stores are property-scoped too: read them in the combined view.
        $extra = $ctx->runCombined(fn () => [
            'regionName' => $property->region ? $property->region->name : '',
            'outlets' => $property->outlets()->orderBy('name')->get(),
            'departments' => $property->departments()->orderBy('name')->get(),
            'stores' => $property->stores()->orderBy('name')->get(),
        ]);

        return view('properties.form', $this->formData() + ['property' => $property] + $extra);
    }

    public function update(Request $request, string $property, AuditService $audit)
    {
        $ctx = $this->authorizeManage();
        $accountId = (string) $ctx->accountId();
        $d = $request->validate($this->rules($accountId, $property));   // $property is the id here
        $property = $this->managed($property);

        $property->update([
            'region_id' => $this->regionId($accountId, $d['region'] ?? null),
            'code' => strtoupper($d['code']),
            'name' => $d['name'],
            'country_code' => $d['country_code'],
            'city' => $d['city'],
            'state' => $d['state'] ?? null,
            'postal_code' => $d['postal_code'] ?? null,
            'address_line1' => $d['address_line1'],
            'address_line2' => $d['address_line2'] ?? null,
            'phone' => $d['phone'] ?? null,
            'email' => $d['email'] ?? null,
            'currency_code' => strtoupper($d['currency_code']),
            'timezone' => $d['timezone'],
            'language' => $d['language'],
            'tax_country' => $d['tax_country'] ?? $d['country_code'],
            'star_rating' => $d['star_rating'] ?? null,
            'declared_rooms' => (int) ($d['declared_rooms'] ?? 0),
            'monogram' => ($d['monogram'] ?? null) ?: null,
        ]);

        $audit->log('property.updated', $property, ['changed' => array_keys($property->getChanges())], $accountId, (string) $property->id);

        return redirect()->route('properties.index')->with('ok', 'Property "' . $property->name . '" was saved.');
    }

    public function status(Request $request, string $property, StatusService $status)
    {
        $this->authorizeManage();
        $d = $request->validate([
            'status' => ['required', Rule::in(StatusService::STATUSES)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);
        $property = $this->managed($property);

        $status->change($property, $d['status'], $d['reason'] ?? null, Auth::user());

        return back()->with('ok', '"' . $property->name . '" is now ' . $d['status'] . '.');
    }

    public function destroy(string $property, StatusService $status)
    {
        $this->authorizeManage();
        $property = $this->managed($property);
        $status->remove($property, Auth::user());
        return back()->with('ok', '"' . $property->name . '" was removed. You can restore it from the list of removed properties.');
    }

    public function restore(string $id, StatusService $status)
    {
        $ctx = $this->authorizeManage();
        $property = Property::withoutGlobalScopes()->onlyTrashed()
            ->where('hotel_account_id', $ctx->accountId())->findOrFail($id);
        $status->restore($property, Auth::user());
        return back()->with('ok', '"' . $property->name . '" was restored.');
    }
}
ST_EOF, 'Controller: Chain and Properties (add, edit, status actions, remove, restore)');

    dah_put('app/Http/Controllers/StructureController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Outlet;
use App\Models\Property;
use App\Models\Store;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Outlets (restaurant, spa ...), departments and stores of one property. Simple lists with add and remove. */
class StructureController extends Controller
{
    private const TYPES = [
        'outlets' => [Outlet::class, 'outlet_type', 'Outlet'],
        'departments' => [Department::class, 'department_type', 'Department'],
        'stores' => [Store::class, 'store_type', 'Store'],
    ];

    private function config(string $type): array
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        abort_unless((int) Auth::user()->rank >= 50, 403, 'Only managers can change the structure of a property.');
        return self::TYPES[$type];
    }

    public function store(Request $request, string $property, string $type, AuditService $audit)
    {
        [$class, $typeColumn, $label] = $this->config($type);

        // Looked up here, not by route-model binding (binding runs before the tenant context exists), and in the
        // combined view so that the property switcher does not hide the property being edited.
        $property = app(TenantContext::class)->runCombined(fn () => Property::query()->findOrFail($property));

        $d = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:30'],
            'name' => ['required', 'string', 'max:100'],
            'kind' => ['nullable', 'string', 'max:30'],
        ]);
        $code = strtoupper($d['code']);

        $exists = $class::query()->withoutGlobalScopes()->where('property_id', $property->id)->where('code', $code)->exists();
        if ($exists) {
            return back()->withInput()->withErrors(['code' => 'This code is already used in this property.']);
        }

        $row = $class::create([
            'hotel_account_id' => $property->hotel_account_id,
            'property_id' => $property->id,
            'code' => $code,
            'name' => $d['name'],
            $typeColumn => ($d['kind'] ?? null) ?: 'other',
            'status' => 'active',
        ]);

        $audit->log(strtolower($label) . '.added', $row, ['name' => $row->name], (string) $property->hotel_account_id, (string) $property->id);

        return back()->with('ok', $label . ' "' . $row->name . '" was added.');
    }

    public function destroy(string $type, string $id, AuditService $audit)
    {
        [$class, , $label] = $this->config($type);

        // The global scopes still decide what this user may reach; the combined view only lifts the switcher's narrowing.
        $row = app(TenantContext::class)->runCombined(fn () => $class::query()->findOrFail($id));
        $name = $row->name;
        $accountId = (string) $row->hotel_account_id;
        $propertyId = (string) $row->property_id;
        $row->delete();

        $audit->log(strtolower($label) . '.removed', $row, ['name' => $name], $accountId, $propertyId);

        return back()->with('ok', $label . ' "' . $name . '" was removed.');
    }
}
ST_EOF, 'Controller: outlets, departments, stores of a property');

    /* ---------------------------------------------------------------- */
    /* Platform console                                                  */
    /* ---------------------------------------------------------------- */
    dah_put('app/Http/Controllers/Platform/PlatformController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Support\TenantContext;

abstract class PlatformController extends Controller
{
    /** The console always sees every account, even while the owner has a hotel workspace open. */
    protected function unrestricted(callable $fn)
    {
        return app(TenantContext::class)->runUnrestricted($fn);
    }
}
ST_EOF, 'Base controller for the platform console');

    dah_put('app/Http/Controllers/Platform/DashboardController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Models\AuditLog;
use App\Models\HotelAccount;
use App\Models\Plan;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends PlatformController
{
    public function index()
    {
        $data = $this->unrestricted(function () {
            $byStatus = HotelAccount::query()
                ->select('status', DB::raw('count(*) as n'))
                ->groupBy('status')->pluck('n', 'status')->all();

            return [
                'accountsByStatus' => $byStatus,
                'accountsTotal' => array_sum($byStatus),
                'propertiesTotal' => Property::query()->count(),
                'usersTotal' => User::query()->count(),
                'plansTotal' => Plan::query()->count(),
                'auditRows' => AuditLog::query()->count(),
                'trialsEnding' => HotelAccount::query()
                    ->where('status', 'active')
                    ->whereNotNull('trial_ends_at')
                    ->where('trial_ends_at', '>=', now())
                    ->where('trial_ends_at', '<=', now()->addDays(14))
                    ->orderBy('trial_ends_at')->limit(8)->get(['id', 'name', 'trial_ends_at']),
                'recentAccounts' => HotelAccount::query()->latest()->limit(6)->get(['id', 'name', 'status', 'account_type', 'created_at']),
                'recentActivity' => AuditLog::query()->latest('created_at')->limit(8)->get(),
            ];
        });

        return view('platform.dashboard', $data);
    }
}
ST_EOF, 'Controller: platform dashboard');

    dah_put('app/Http/Controllers/Platform/AccountController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\HotelAccount;
use App\Models\Language;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EventService;
use App\Services\PlanLimitService;
use App\Services\SettingsResolver;
use App\Services\StatusService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Hotel accounts (independent hotels and chains): list, create, edit, status actions, remove, restore, open workspace. */
class AccountController extends PlatformController
{
    public const PRESETS = [
        'small' => 'Small hotel',
        'mid_level' => 'Mid-level full-service hotel',
        'resort' => 'Resort',
        'luxury' => 'Luxury / five-star',
        'chain' => 'Hotel chain / group',
    ];

    private function rules(?string $ignoreId): array
    {
        $name = Rule::unique('hotel_accounts', 'name');
        $email = Rule::unique('hotel_accounts', 'email');
        if ($ignoreId) {
            $name = $name->ignore($ignoreId);
            $email = $email->ignore($ignoreId);
        }

        return [
            'name' => ['required', 'string', 'min:2', 'max:120', $name],
            'email' => ['required', 'email', 'max:190', $email],
            'phone' => ['required', 'string', 'max:40'],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'account_type' => ['required', Rule::in(['independent', 'chain'])],
            'plan_id' => ['required', 'exists:plans,id'],
            'country_code' => ['required', 'exists:countries,code'],
            'reporting_currency' => ['required', 'alpha', 'size:3'],
            'default_timezone' => ['required', 'timezone'],
            'default_language' => ['required', 'exists:languages,code'],
            'hotel_type_preset' => ['required', Rule::in(array_keys(self::PRESETS))],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'licence_number' => ['nullable', 'string', 'max:60'],
        ];
    }

    private function formData(): array
    {
        return [
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'countries' => Country::query()->orderBy('name')->get(['code', 'name', 'currency_code', 'default_timezone']),
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name']),
            'timezones' => \DateTimeZone::listIdentifiers(),
            'presets' => self::PRESETS,
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'hotel';
        $slug = $base;
        $i = 2;
        while (DB::table('hotel_accounts')->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function uniqueUserCode(string $wanted): string
    {
        $code = $wanted;
        $i = 2;
        while (DB::table('users')->where('user_code', $code)->exists()) {
            $code = $wanted . $i++;
        }
        return $code;
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $type = (string) $request->query('type', '');
        $trashed = $request->boolean('trashed');

        $accounts = $this->unrestricted(function () use ($q, $status, $type, $trashed) {
            $query = HotelAccount::query()->with('plan:id,name')->withCount('properties');
            if ($trashed) {
                $query->onlyTrashed();
            }
            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', '%' . $q . '%')
                        ->orWhere('email', 'like', '%' . $q . '%')
                        ->orWhere('phone', 'like', '%' . $q . '%');
                });
            }
            if (in_array($status, StatusService::STATUSES, true)) {
                $query->where('status', $status);
            }
            if (in_array($type, ['independent', 'chain'], true)) {
                $query->where('account_type', $type);
            }
            return $query->orderBy('name')->paginate(20)->withQueryString();
        });

        return view('platform.accounts.index', [
            'accounts' => $accounts,
            'q' => $q,
            'status' => $status,
            'type' => $type,
            'trashed' => $trashed,
            'statuses' => StatusService::STATUSES,
        ]);
    }

    public function create()
    {
        return view('platform.accounts.form', $this->formData() + ['account' => null]);
    }

    public function store(Request $request, SettingsResolver $settings, AuditService $audit, EventService $events)
    {
        $d = $request->validate($this->rules(null) + [
            'first_property_name' => ['nullable', 'string', 'max:120'],
            'first_property_city' => ['required', 'string', 'max:80'],
            'first_property_address' => ['required', 'string', 'max:160'],
            'declared_rooms' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        [$account, $property, $owner, $password] = $this->unrestricted(function () use ($d, $settings, $audit, $events) {
            return DB::transaction(function () use ($d, $settings, $audit, $events) {
                $email = mb_strtolower(trim($d['email']));
                $slug = $this->uniqueSlug($d['name']);
                $days = (int) $settings->get('trial.days', 180);
                $trialStart = now()->utc();
                $trialEnd = now()->utc()->addDays($days);
                $plan = Plan::query()->find($d['plan_id']);

                $account = HotelAccount::create([
                    'plan_id' => $d['plan_id'],
                    'name' => trim($d['name']),
                    'slug' => $slug,
                    'account_type' => $d['account_type'],
                    'status' => 'active',
                    'email' => $email,
                    'phone' => $d['phone'],
                    'owner_name' => $d['owner_name'] ?? null,
                    'tax_number' => $d['tax_number'] ?? null,
                    'licence_number' => $d['licence_number'] ?? null,
                    'verification_status' => 'verified',
                    'verified_at' => $trialStart,
                    'country_code' => $d['country_code'],
                    'reporting_currency' => strtoupper($d['reporting_currency']),
                    'default_timezone' => $d['default_timezone'],
                    'default_language' => $d['default_language'],
                    'hotel_type_preset' => $d['hotel_type_preset'],
                    'trial_starts_at' => $trialStart,
                    'trial_ends_at' => $trialEnd,
                    'registered_via' => 'platform_console',
                ]);

                $propName = trim((string) ($d['first_property_name'] ?? '')) ?: $account->name;
                $mono = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]/', '', $propName), 0, 2)) ?: 'H';

                $property = Property::create([
                    'hotel_account_id' => $account->id,
                    'code' => 'P01',
                    'name' => $propName,
                    'status' => 'active',
                    'country_code' => $d['country_code'],
                    'city' => $d['first_property_city'],
                    'address_line1' => $d['first_property_address'],
                    'phone' => $d['phone'],
                    'email' => $email,
                    'currency_code' => strtoupper($d['reporting_currency']),
                    'timezone' => $d['default_timezone'],
                    'language' => $d['default_language'],
                    'tax_country' => $d['country_code'],
                    'declared_rooms' => (int) ($d['declared_rooms'] ?? 0),
                    'monogram' => $mono,
                    'activated_at' => $trialStart,
                ]);

                Subscription::create([
                    'hotel_account_id' => $account->id,
                    'plan_id' => $d['plan_id'],
                    'status' => 'trial',
                    'trial_starts_at' => $trialStart,
                    'trial_ends_at' => $trialEnd,
                    'billing_period' => $plan ? $plan->billing_period : 'monthly',
                    'price_minor' => $plan ? (int) $plan->price_minor : 0,
                    'currency_code' => $plan ? $plan->currency_code : 'USD',
                ]);

                $password = Str::password(12, symbols: false);
                $emailTaken = DB::table('users')->where('email', $email)->exists();
                $owner = User::create([
                    'hotel_account_id' => $account->id,
                    'home_property_id' => $property->id,
                    'user_code' => $this->uniqueUserCode('owner.' . $slug),
                    'name' => ($d['owner_name'] ?? null) ?: ($account->name . ' owner'),
                    'email' => $emailTaken ? null : $email,
                    'phone' => null,
                    'password' => $password,
                    'role_key' => 'chain_owner',
                    'rank' => 70,
                    'scope' => 'account',
                    'status' => 'active',
                    'must_change_password' => true,
                    'locale' => $d['default_language'],
                    'timezone' => $d['default_timezone'],
                ]);

                $audit->log('hotel.registered', $account, ['via' => 'platform console', 'trial_days' => (string) $days], (string) $account->id, null);
                $audit->log('property.added', $property, ['name' => $property->name], (string) $account->id, (string) $property->id);
                $events->record('hotel.registered', ['id' => (string) $account->id, 'name' => $account->name], (string) $account->id, null);
                $events->record('property.added', ['id' => (string) $property->id, 'name' => $property->name], (string) $account->id, (string) $property->id);

                return [$account, $property, $owner, $password];
            });
        });

        // Shown once, straight from this request (not stored in the session).
        return view('platform.accounts.created', compact('account', 'property', 'owner', 'password'));
    }

    public function show(string $id)
    {
        $data = $this->unrestricted(function () use ($id) {
            $account = HotelAccount::withTrashed()->with('plan')->findOrFail($id);
            $svc = app(PlanLimitService::class);

            return [
                'account' => $account,
                'properties' => Property::withTrashed()->where('hotel_account_id', $id)->orderBy('name')->get(),
                'subscription' => Subscription::query()->where('hotel_account_id', $id)->latest()->first(),
                'usage' => $svc->usage($id),
                'limits' => $svc->limits($id),
                'users' => DB::table('users')->where('hotel_account_id', $id)->whereNull('deleted_at')->orderByDesc('rank')->orderBy('name')->limit(15)->get(['user_code', 'name', 'role_key', 'status']),
                'activity' => AuditLog::query()->where('hotel_account_id', $id)->latest('created_at')->limit(10)->get(),
                'statuses' => StatusService::STATUSES,
            ];
        });

        return view('platform.accounts.show', $data);
    }

    public function edit(string $id)
    {
        $account = $this->unrestricted(fn () => HotelAccount::withTrashed()->findOrFail($id));
        return view('platform.accounts.form', $this->formData() + ['account' => $account]);
    }

    public function update(Request $request, string $id, AuditService $audit)
    {
        $d = $request->validate($this->rules($id));

        $account = $this->unrestricted(function () use ($id, $d, $audit) {
            $account = HotelAccount::withTrashed()->findOrFail($id);
            $account->update([
                'plan_id' => $d['plan_id'],
                'name' => trim($d['name']),
                'account_type' => $d['account_type'],
                'email' => mb_strtolower(trim($d['email'])),
                'phone' => $d['phone'],
                'owner_name' => $d['owner_name'] ?? null,
                'tax_number' => $d['tax_number'] ?? null,
                'licence_number' => $d['licence_number'] ?? null,
                'country_code' => $d['country_code'],
                'reporting_currency' => strtoupper($d['reporting_currency']),
                'default_timezone' => $d['default_timezone'],
                'default_language' => $d['default_language'],
                'hotel_type_preset' => $d['hotel_type_preset'],
            ]);

            $plan = Plan::query()->find($d['plan_id']);
            $sub = Subscription::query()->where('hotel_account_id', $id)->latest()->first();
            if ($sub && $plan && (string) $sub->plan_id !== (string) $plan->id) {
                $sub->update([
                    'plan_id' => $plan->id,
                    'billing_period' => $plan->billing_period,
                    'price_minor' => (int) $plan->price_minor,
                    'currency_code' => $plan->currency_code,
                ]);
            }

            $audit->log('hotel.updated', $account, ['changed' => array_keys($account->getChanges())], (string) $account->id, null);
            return $account;
        });

        return redirect()->route('platform.accounts.show', $account->id)->with('ok', 'The hotel account was saved.');
    }

    public function status(Request $request, string $id, StatusService $status)
    {
        $d = $request->validate([
            'status' => ['required', Rule::in(StatusService::STATUSES)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $account = $this->unrestricted(function () use ($id, $d, $status) {
                $account = HotelAccount::withTrashed()->findOrFail($id);
                $status->change($account, $d['status'], $d['reason'] ?? null, Auth::user());
                return $account;
            });
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }

        return back()->with('ok', '"' . $account->name . '" is now ' . $d['status'] . '.');
    }

    /** Remove and restore of a hotel account: Platform Owner (Original) only. */
    public function destroy(string $id, StatusService $status)
    {
        abort_unless(Auth::user()->isOriginalOwner(), 403, 'Only the Platform Owner (Original) can remove a hotel account.');

        $account = $this->unrestricted(function () use ($id, $status) {
            $account = HotelAccount::findOrFail($id);
            $status->remove($account, Auth::user());
            return $account;
        });

        return redirect()->route('platform.accounts.index')->with('ok', '"' . $account->name . '" was removed. It can be restored from the removed list.');
    }

    public function restore(string $id, StatusService $status)
    {
        abort_unless(Auth::user()->isOriginalOwner(), 403, 'Only the Platform Owner (Original) can restore a hotel account.');

        $account = $this->unrestricted(function () use ($id, $status) {
            $account = HotelAccount::onlyTrashed()->findOrFail($id);
            $status->restore($account, Auth::user());
            return $account;
        });

        return back()->with('ok', '"' . $account->name . '" was restored.');
    }

    /** Opens one hotel account as a workspace: from now on the owner sees only that account, like its own users. */
    public function workspace(Request $request, string $id, AuditService $audit)
    {
        $account = $this->unrestricted(fn () => HotelAccount::findOrFail($id));

        $request->session()->put('dahiinn.workspace', (string) $account->id);
        $request->session()->put('dahiinn.property', 'all');
        $audit->log('workspace.opened', $account, [], (string) $account->id, null);

        return redirect()->route('home')->with('ok', 'Workspace of "' . $account->name . '" is open. Use "Close workspace" to return to the console.');
    }

    public function closeWorkspace(Request $request)
    {
        $request->session()->forget(['dahiinn.workspace', 'dahiinn.property']);
        return redirect()->route('platform.dashboard')->with('ok', 'Workspace closed.');
    }
}
ST_EOF, 'Controller: hotel accounts in the platform console');

    dah_put('app/Http/Controllers/Platform/PlanController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Models\HotelAccount;
use App\Models\Plan;
use App\Services\AuditService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Subscription plans: completely editable by the Platform Owner (name, price, limits, trial, highlights). */
class PlanController extends PlatformController
{
    private function rules(?string $ignoreId): array
    {
        $code = Rule::unique('plans', 'code');
        if ($ignoreId) {
            $code = $code->ignore($ignoreId);
        }

        return [
            'code' => ['required', 'alpha_dash', 'max:40', $code],
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
            'currency_code' => ['required', 'alpha', 'size:3'],
            'billing_period' => ['required', Rule::in(['monthly', 'yearly'])],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'max_properties' => ['nullable', 'integer', 'min:0'],
            'max_rooms' => ['nullable', 'integer', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:0'],
            'max_channels' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'highlights' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function fields(Request $request, array $d): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($d['highlights'] ?? '')))));
        $currency = strtoupper($d['currency_code']);

        return [
            'code' => strtolower($d['code']),
            'name' => $d['name'],
            'description' => $d['description'] ?? null,
            'price_minor' => Money::toMinor($d['price'], $currency),
            'currency_code' => $currency,
            'billing_period' => $d['billing_period'],
            'trial_days' => $d['trial_days'] ?? null,
            'max_properties' => $d['max_properties'] ?? null,
            'max_rooms' => $d['max_rooms'] ?? null,
            'max_users' => $d['max_users'] ?? null,
            'max_channels' => $d['max_channels'] ?? null,
            'sort_order' => (int) ($d['sort_order'] ?? 0),
            'features' => ['highlights' => $lines],
            'is_active' => $request->boolean('is_active'),
            'is_public' => $request->boolean('is_public'),
            'is_default_value' => false,   // once the owner saves a plan it is no longer a placeholder
        ];
    }

    public function index()
    {
        return view('platform.plans.index', ['plans' => Plan::query()->orderBy('sort_order')->get()]);
    }

    public function create()
    {
        return view('platform.plans.form', ['plan' => null]);
    }

    public function store(Request $request, AuditService $audit)
    {
        $d = $request->validate($this->rules(null));
        $plan = Plan::create($this->fields($request, $d));
        $audit->log('plan.added', $plan, ['code' => $plan->code]);
        return redirect()->route('platform.plans.index')->with('ok', 'Plan "' . $plan->name . '" was added.');
    }

    public function edit(string $id)
    {
        return view('platform.plans.form', ['plan' => Plan::query()->findOrFail($id)]);
    }

    public function update(Request $request, string $id, AuditService $audit)
    {
        $d = $request->validate($this->rules($id));
        $plan = Plan::query()->findOrFail($id);
        $plan->update($this->fields($request, $d));
        $audit->log('plan.updated', $plan, ['changed' => array_keys($plan->getChanges())]);
        return redirect()->route('platform.plans.index')->with('ok', 'Plan "' . $plan->name . '" was saved. The front page shows the new values at once.');
    }

    public function destroy(string $id, AuditService $audit)
    {
        $plan = Plan::query()->findOrFail($id);

        $inUse = $this->unrestricted(fn () => HotelAccount::query()->where('plan_id', $id)->exists());
        if ($inUse) {
            return back()->withErrors(['action' => 'Hotels still use this plan. Move them to another plan first, or untick "Active" to hide it.']);
        }

        $plan->delete();
        $audit->log('plan.removed', $plan, ['code' => $plan->code]);
        return back()->with('ok', 'Plan "' . $plan->name . '" was removed.');
    }
}
ST_EOF, 'Controller: plans (editable by the Platform Owner)');

    dah_put('app/Http/Controllers/Platform/UserController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Models\User;
use App\Services\StatusService;
use App\Support\Roles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** All logins on the platform: search, filter, status actions, remove, restore. Rank rule is enforced by StatusService. */
class UserController extends PlatformController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $role = (string) $request->query('role', '');
        $trashed = $request->boolean('trashed');

        // A plain query for display: it joins hotel and property names without any tenant scope.
        $query = DB::table('users as u')
            ->leftJoin('hotel_accounts as a', 'a.id', '=', 'u.hotel_account_id')
            ->leftJoin('properties as p', 'p.id', '=', 'u.home_property_id')
            ->select('u.id', 'u.user_code', 'u.name', 'u.email', 'u.phone', 'u.role_key', 'u.rank', 'u.status', 'u.status_reason',
                'u.last_login_at', 'u.deleted_at', 'a.name as account_name', 'p.name as property_name');

        $trashed ? $query->whereNotNull('u.deleted_at') : $query->whereNull('u.deleted_at');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('u.user_code', 'like', '%' . $q . '%')
                    ->orWhere('u.name', 'like', '%' . $q . '%')
                    ->orWhere('u.email', 'like', '%' . $q . '%')
                    ->orWhere('u.phone', 'like', '%' . $q . '%')
                    ->orWhere('a.name', 'like', '%' . $q . '%');
            });
        }
        if (in_array($status, StatusService::STATUSES, true)) {
            $query->where('u.status', $status);
        }
        if ($role !== '' && isset(Roles::all()[$role])) {
            $query->where('u.role_key', $role);
        }

        $users = $query->orderByDesc('u.rank')->orderBy('u.name')->paginate(25)->withQueryString();

        return view('platform.users.index', [
            'users' => $users,
            'q' => $q,
            'status' => $status,
            'role' => $role,
            'trashed' => $trashed,
            'roles' => Roles::all(),
            'statuses' => StatusService::STATUSES,
        ]);
    }

    private function act(string $id, callable $do, string $message)
    {
        try {
            $user = User::withTrashed()->findOrFail($id);
            $do($user);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }
        return back()->with('ok', $message);
    }

    public function status(Request $request, string $id, StatusService $status)
    {
        $d = $request->validate([
            'status' => ['required', Rule::in(StatusService::STATUSES)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        return $this->act($id, fn (User $u) => $status->change($u, $d['status'], $d['reason'] ?? null, Auth::user()), 'The login is now ' . $d['status'] . '.');
    }

    public function destroy(string $id, StatusService $status)
    {
        return $this->act($id, fn (User $u) => $status->remove($u, Auth::user()), 'The login was removed. It can be restored from the removed list.');
    }

    public function restore(string $id, StatusService $status)
    {
        return $this->act($id, fn (User $u) => $status->restore($u, Auth::user()), 'The login was restored.');
    }
}
ST_EOF, 'Controller: all logins (search, filter, status actions)');

    dah_put('app/Http/Controllers/Platform/ActivityController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Platform-wide activity (audit log) and the hash-chain check. */
class ActivityController extends PlatformController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $query = DB::table('audit_logs as l')
            ->leftJoin('hotel_accounts as a', 'a.id', '=', 'l.hotel_account_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->select('l.created_at', 'l.action', 'l.subject_type', 'l.subject_id', 'l.details', 'l.ip_address',
                'a.name as account_name', 'u.user_code');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('l.action', 'like', '%' . $q . '%')
                    ->orWhere('a.name', 'like', '%' . $q . '%')
                    ->orWhere('u.user_code', 'like', '%' . $q . '%');
            });
        }

        return view('platform.activity.index', [
            'rows' => $query->orderByDesc('l.created_at')->orderByDesc('l.id')->paginate(40)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function verify(AuditService $audit)
    {
        [$ok, $rows, $broken] = $audit->verifyChain();

        if ($ok) {
            return back()->with('ok', 'Audit chain is intact: ' . $rows . ' entries checked, none changed or removed.');
        }
        return back()->withErrors(['action' => 'The audit chain is BROKEN at entry ' . $broken . ' (' . $rows . ' entries checked). Someone changed or removed a record.']);
    }
}
ST_EOF, 'Controller: activity log and audit chain check');

    dah_put('app/Http/Controllers/Platform/SettingsController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Services\AuditService;
use App\Services\SettingsResolver;
use Illuminate\Http\Request;

/**
 * Platform settings: the numbers and texts that rules read. Nothing here is hard-coded in the rules themselves.
 * Every value starts as "default, owner to confirm" until the owner saves it.
 */
class SettingsController extends PlatformController
{
    private const FIELDS = [
        'trial_days' => ['key' => 'trial.days', 'label' => 'Free trial length (days, counted from the registration date)', 'type' => 'int', 'rule' => ['required', 'integer', 'min:0', 'max:3650']],
        'referral_percent' => ['key' => 'referral.percent', 'label' => 'Referral reward (% of the referred hotel\'s paid subscription payments, paid to the referrer)', 'type' => 'num', 'rule' => ['required', 'numeric', 'min:0', 'max:100']],
        'network_earning_percent' => ['key' => 'network.earning_percent', 'label' => 'Network Admin earning (% on his network\'s hotels)', 'type' => 'num', 'rule' => ['required', 'numeric', 'min:0', 'max:100']],
        'discount_domain' => ['key' => 'registration.discount_domain', 'label' => 'E-mail domain that gets the registration discount (DahiMail)', 'type' => 'text', 'rule' => ['nullable', 'string', 'max:100']],
        'discount_percent' => ['key' => 'registration.discount_percent', 'label' => 'Registration discount for that domain (%)', 'type' => 'int', 'rule' => ['required', 'integer', 'min:0', 'max:100']],
        'grace_days' => ['key' => 'subscription.grace_days', 'label' => 'Grace period after a subscription expires (days)', 'type' => 'int', 'rule' => ['required', 'integer', 'min:0', 'max:365']],
        'url_pattern' => ['key' => 'hotel.url_pattern', 'label' => 'Hotel web address pattern ({slug} = the hotel name)', 'type' => 'text', 'rule' => ['required', 'string', 'max:120']],
        'local_url_pattern' => ['key' => 'hotel.local_url_pattern', 'label' => 'Hotel address on a laptop, before a real domain exists', 'type' => 'text', 'rule' => ['required', 'string', 'max:120']],
    ];

    public function edit(SettingsResolver $settings)
    {
        $rows = [];
        foreach (self::FIELDS as $name => $f) {
            $r = $settings->resolve($f['key']);
            $rows[] = ['name' => $name, 'label' => $f['label'], 'value' => $r['value'], 'source' => $r['source']];
        }

        $features = $settings->get('site.key_features', null);
        $lines = [];
        if (is_array($features)) {
            foreach ($features as $f) {
                $lines[] = trim(($f['title'] ?? '') . ' | ' . ($f['text'] ?? ''));
            }
        }

        return view('platform.settings.index', ['rows' => $rows, 'featureText' => implode("\n", $lines)]);
    }

    public function update(Request $request, SettingsResolver $settings, AuditService $audit)
    {
        $rules = ['key_features' => ['nullable', 'string', 'max:4000']];
        foreach (self::FIELDS as $name => $f) {
            $rules[$name] = $f['rule'];
        }
        $d = $request->validate($rules);

        $changed = [];
        foreach (self::FIELDS as $name => $f) {
            $value = $d[$name] ?? null;
            if ($f['type'] === 'int') {
                $value = (int) $value;
            } elseif ($f['type'] === 'num') {
                $value = (float) $value;
            } else {
                $value = trim((string) $value);
            }
            $settings->set('platform', [], $f['key'], $value, false, 'set by the platform owner');
            $changed[] = $f['key'];
        }

        $features = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($d['key_features'] ?? '')) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $features[] = ['title' => $parts[0], 'text' => $parts[1] ?? ''];
        }
        $settings->set('platform', [], 'site.key_features', $features, false, 'set by the platform owner');
        $changed[] = 'site.key_features';

        $audit->log('settings.updated', null, ['keys' => $changed]);

        return back()->with('ok', 'Platform settings were saved.');
    }
}
ST_EOF, 'Controller: platform settings (trial days, referral %, discount, front page features)');

    /* ---------------------------------------------------------------- */
    /* Routes                                                            */
    /* ---------------------------------------------------------------- */
    dah_put('routes/web.php', <<<'ST_EOF'
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Platform\AccountController;
use App\Http\Controllers\Platform\ActivityController;
use App\Http\Controllers\Platform\DashboardController;
use App\Http\Controllers\Platform\PlanController;
use App\Http\Controllers\Platform\SettingsController;
use App\Http\Controllers\Platform\UserController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\StructureController;
use Illuminate\Support\Facades\Route;

// Ids in the address are UUIDs.
Route::pattern('id', '[0-9a-fA-F\-]{36}');

// ---- Public: front page, registration availability check, sign in -------------------------------------------
Route::get('/', [PublicController::class, 'home'])->name('public.home');
Route::get('/register', [PublicController::class, 'registerForm'])->name('public.register');
Route::post('/register/check', [PublicController::class, 'registerCheck'])->middleware('throttle:20,1')->name('public.register.check');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---- Signed in: every request gets a tenant context -----------------------------------------------------------
Route::middleware(['auth', 'dahiinn.active', 'dahiinn.context'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/switch-property', [HomeController::class, 'switchProperty'])->name('property.switch');

    Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
    Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
    Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
    Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->name('properties.edit');
    Route::put('/properties/{property}', [PropertyController::class, 'update'])->name('properties.update');
    Route::post('/properties/{property}/status', [PropertyController::class, 'status'])->name('properties.status');
    Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');
    Route::post('/properties/{id}/restore', [PropertyController::class, 'restore'])->name('properties.restore');

    Route::post('/properties/{property}/structure/{type}', [StructureController::class, 'store'])
        ->where('type', 'outlets|departments|stores')->name('structure.store');
    Route::delete('/structure/{type}/{id}', [StructureController::class, 'destroy'])
        ->where('type', 'outlets|departments|stores')->name('structure.destroy');
});

// ---- Platform console: Platform Owner (Original) and (Staff) only ---------------------------------------------
Route::middleware(['auth', 'dahiinn.active', 'dahiinn.context', 'dahiinn.platform'])
    ->prefix('platform')->name('platform.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::get('/accounts/{id}', [AccountController::class, 'show'])->name('accounts.show');
        Route::get('/accounts/{id}/edit', [AccountController::class, 'edit'])->name('accounts.edit');
        Route::put('/accounts/{id}', [AccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{id}/status', [AccountController::class, 'status'])->name('accounts.status');
        Route::delete('/accounts/{id}', [AccountController::class, 'destroy'])->name('accounts.destroy');
        Route::post('/accounts/{id}/restore', [AccountController::class, 'restore'])->name('accounts.restore');
        Route::post('/accounts/{id}/workspace', [AccountController::class, 'workspace'])->name('accounts.workspace');
        Route::post('/workspace/close', [AccountController::class, 'closeWorkspace'])->name('workspace.close');

        Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
        Route::get('/plans/{id}/edit', [PlanController::class, 'edit'])->name('plans.edit');
        Route::put('/plans/{id}', [PlanController::class, 'update'])->name('plans.update');
        Route::delete('/plans/{id}', [PlanController::class, 'destroy'])->name('plans.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{id}/status', [UserController::class, 'status'])->name('users.status');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');

        Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
        Route::post('/activity/verify', [ActivityController::class, 'verify'])->name('activity.verify');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });
ST_EOF, 'Routes: public, signed-in, platform console');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far (web PHP written). The pages come next (part 4b).');
}

/* ===================== END OF PART 4 of 6 - continue with part 4b ===================== */

/* ====================================================================== */
/* PART 4b of 6 - web layer, pages (Dahiinn P1.S1)                         */
/* Blade views, one CSS file and one JS file (plain, no Node, no Vite).    */
/* Same part number as part 4: the join order is 4 then 4b.                */
/*                                                                          */
/* Not the final interface: the locked UI shell (5-column alphabetical     */
/* Home grid, Settings tree, theme toggle, 30 languages) arrives in 1.3.   */
/* Here the header already keeps the locked order: Change Password,        */
/* Settings, Logout on the right, Back and Home on every page except Home. */
/* ====================================================================== */

function dah_files_web_views(): void
{
    dah_head('Writing pages, CSS and JavaScript');

    /* ---------------------------------------------------------------- */
    /* CSS and JS                                                        */
    /* ---------------------------------------------------------------- */
    dah_put('public/css/dahiinn.css', <<<'ST_EOF'
:root {
    --bg: #f4f6fa;
    --card: #ffffff;
    --text: #1b2433;
    --muted: #667085;
    --line: #dde3ee;
    --brand: #0f6fd6;
    --brand-2: #0a4fa0;
    --brand-text: #ffffff;
    --ok: #12805c;
    --ok-bg: #e3f6ee;
    --warn: #a15c07;
    --warn-bg: #fff3dc;
    --danger: #c0262d;
    --danger-bg: #fdeaea;
    --shadow: 0 1px 2px rgba(16, 24, 40, .06), 0 4px 12px rgba(16, 24, 40, .05);
    --radius: 12px;
    --font: system-ui, -apple-system, "Segoe UI", Roboto, Tahoma, "Noto Sans", "Noto Sans Arabic", "Noto Sans Devanagari", Arial, sans-serif;
}

@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) {
        --bg: #0d1420;
        --card: #151e2e;
        --text: #e8edf6;
        --muted: #93a0b5;
        --line: #26324a;
        --brand: #4a9bff;
        --brand-2: #2f7fe0;
        --brand-text: #08111f;
        --ok: #4cd6a3;
        --ok-bg: #123428;
        --warn: #f3b562;
        --warn-bg: #3a2c12;
        --danger: #ff7b81;
        --danger-bg: #3d1a1d;
        --shadow: 0 1px 2px rgba(0, 0, 0, .4), 0 4px 12px rgba(0, 0, 0, .3);
    }
}

:root[data-theme="dark"] {
    --bg: #0d1420;
    --card: #151e2e;
    --text: #e8edf6;
    --muted: #93a0b5;
    --line: #26324a;
    --brand: #4a9bff;
    --brand-2: #2f7fe0;
    --brand-text: #08111f;
    --ok: #4cd6a3;
    --ok-bg: #123428;
    --warn: #f3b562;
    --warn-bg: #3a2c12;
    --danger: #ff7b81;
    --danger-bg: #3d1a1d;
    --shadow: 0 1px 2px rgba(0, 0, 0, .4), 0 4px 12px rgba(0, 0, 0, .3);
}

* { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body { margin: 0; background: var(--bg); color: var(--text); font-family: var(--font); font-size: 15px; line-height: 1.5; }
a { color: var(--brand); text-decoration: none; }
a:hover { text-decoration: underline; }
h1 { font-size: 1.6rem; margin: 0 0 .6rem; }
h2 { font-size: 1.25rem; margin: 1.4rem 0 .6rem; }
h3 { font-size: 1.05rem; margin: 0 0 .4rem; }
p { margin: 0 0 .8rem; }
code { background: var(--bg); border: 1px solid var(--line); border-radius: 6px; padding: 1px 6px; font-size: .92em; }
.muted { color: var(--muted); }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.right { text-align: right; }
.nowrap { white-space: nowrap; }

/* ---- header (signed-in shell) ---- */
.topbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 10px 20px; background: var(--card); border-bottom: 1px solid var(--line); }
.topbar-left { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
.brand { font-weight: 800; font-size: 1.2rem; color: var(--brand); letter-spacing: .2px; }
.welcome { font-size: .95rem; }
.topright { display: flex; align-items: center; gap: 6px; }
.topright form { margin: 0; }
.toplink { font: inherit; background: none; border: 1px solid var(--line); border-radius: 8px; padding: 6px 12px; color: var(--text); cursor: pointer; }
.toplink:hover { border-color: var(--brand); text-decoration: none; }
.toplink.disabled { color: var(--muted); cursor: not-allowed; opacity: .6; }
.switcher { margin: 0; }
.switcher select { min-width: 220px; }
.pagebar { display: flex; gap: 8px; padding: 10px 20px 0; max-width: 1280px; margin: 0 auto; }
.banner { background: var(--warn-bg); color: var(--warn); padding: 8px 20px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
.banner form { margin: 0; }

/* ---- layout ---- */
.container { max-width: 1280px; margin: 0 auto; padding: 18px 20px 40px; }
.card { background: var(--card); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); padding: 16px 18px; }
.grid { display: grid; gap: 14px; }
.grid.cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.grid.cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.grid.cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.stat { text-align: left; }
.stat .num { font-size: 2rem; font-weight: 800; line-height: 1.1; }
.stat .label { color: var(--muted); font-size: .9rem; }
.toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: end; margin: 0 0 14px; }
.toolbar .grow { flex: 1; }
.head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 8px; }
.tabs { display: flex; gap: 4px; flex-wrap: wrap; border-bottom: 1px solid var(--line); margin-bottom: 16px; }
.tabs a { padding: 8px 14px; border-radius: 8px 8px 0 0; color: var(--muted); }
.tabs a.active { background: var(--card); color: var(--text); border: 1px solid var(--line); border-bottom-color: var(--card); margin-bottom: -1px; font-weight: 600; }

/* ---- forms ---- */
label { display: block; font-weight: 600; margin: 0 0 4px; font-size: .9rem; }
input[type=text], input[type=email], input[type=password], input[type=number], input[type=search], select, textarea {
    width: 100%; padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; background: var(--card); color: var(--text); font: inherit;
}
textarea { min-height: 110px; resize: vertical; }
input:focus, select:focus, textarea:focus { outline: 2px solid var(--brand); outline-offset: 0; }
.field { margin-bottom: 12px; }
.field .hint { color: var(--muted); font-size: .85rem; margin-top: 3px; }
.form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px 16px; }
.form-grid .span-2 { grid-column: span 2; }
.form-grid .span-3 { grid-column: 1 / -1; }
.check { display: flex; gap: 8px; align-items: center; font-weight: 500; }
.check input { width: auto; }
.inline { display: inline-flex; gap: 6px; align-items: center; margin: 0; flex-wrap: wrap; }
.inline select, .inline input[type=text] { width: auto; padding: 5px 8px; }

/* ---- buttons ---- */
.btn { display: inline-block; font: inherit; font-weight: 600; padding: 8px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--card); color: var(--text); cursor: pointer; text-decoration: none; }
.btn:hover { border-color: var(--brand); text-decoration: none; }
.btn-primary { background: var(--brand); border-color: var(--brand); color: var(--brand-text); }
.btn-primary:hover { background: var(--brand-2); border-color: var(--brand-2); }
.btn-danger { background: var(--danger-bg); border-color: var(--danger); color: var(--danger); }
.btn-ghost { background: transparent; }
.btn-sm { padding: 4px 10px; font-size: .85rem; }
.btn-lg { padding: 12px 22px; font-size: 1.05rem; }

/* ---- tables ---- */
.table-wrap { overflow-x: auto; }
table.list { width: 100%; border-collapse: collapse; background: var(--card); border: 1px solid var(--line); border-radius: var(--radius); overflow: hidden; }
table.list th, table.list td { padding: 9px 12px; text-align: left; border-bottom: 1px solid var(--line); vertical-align: top; }
table.list th { background: var(--bg); font-size: .82rem; text-transform: uppercase; letter-spacing: .4px; color: var(--muted); }
table.list tr:last-child td { border-bottom: 0; }
dl.facts { display: grid; grid-template-columns: max-content 1fr; gap: 6px 16px; margin: 0; }
dl.facts dt { color: var(--muted); }
dl.facts dd { margin: 0; }

/* ---- badges and messages ---- */
.badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: .78rem; font-weight: 700; background: var(--bg); border: 1px solid var(--line); color: var(--muted); }
.badge-active, .badge-verified, .badge-trial { background: var(--ok-bg); color: var(--ok); border-color: transparent; }
.badge-inactive, .badge-pending, .badge-grace { background: var(--warn-bg); color: var(--warn); border-color: transparent; }
.badge-suspended, .badge-blocked, .badge-removed, .badge-expired { background: var(--danger-bg); color: var(--danger); border-color: transparent; }
.alert { padding: 10px 14px; border-radius: 10px; margin: 0 0 14px; }
.alert ul { margin: 0; padding-left: 18px; }
.alert-ok { background: var(--ok-bg); color: var(--ok); }
.alert-error { background: var(--danger-bg); color: var(--danger); }
.alert-warn { background: var(--warn-bg); color: var(--warn); }
.pagination { display: flex; gap: 4px; list-style: none; padding: 0; margin: 14px 0 0; flex-wrap: wrap; }
.pagination .page-link, .pagination span.page-link { display: block; padding: 5px 11px; border: 1px solid var(--line); border-radius: 8px; background: var(--card); color: var(--text); }
.pagination .active .page-link { background: var(--brand); color: var(--brand-text); border-color: var(--brand); }
.pagination .disabled .page-link { color: var(--muted); }

/* ---- public pages ---- */
.pub-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 24px; background: var(--card); border-bottom: 1px solid var(--line); }
.pub-nav { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
.pub-footer { text-align: center; color: var(--muted); padding: 24px; font-size: .9rem; }
.hero { text-align: center; padding: 56px 20px 30px; max-width: 880px; margin: 0 auto; }
.hero h1 { font-size: 2.2rem; }
.hero .lead { font-size: 1.15rem; color: var(--muted); }
.section { max-width: 1180px; margin: 0 auto; padding: 10px 20px 30px; }
.features { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; }
.plans { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
.plan .price { font-size: 1.5rem; font-weight: 800; margin: 4px 0 8px; }
.plan ul.ticks { padding-left: 18px; margin: 0 0 14px; }
.narrow { max-width: 460px; margin: 40px auto; padding: 0 20px; }
.narrow-wide { max-width: 640px; margin: 30px auto; padding: 0 20px; }

/* ---- small screens ---- */
@media (max-width: 1000px) {
    .plans, .grid.cols-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .grid.cols-3, .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 640px) {
    .plans, .grid.cols-2, .grid.cols-3, .grid.cols-4, .form-grid { grid-template-columns: 1fr; }
    .form-grid .span-2 { grid-column: auto; }
    .container, .topbar, .pagebar { padding-left: 14px; padding-right: 14px; }
    .switcher select { min-width: 0; width: 100%; }
    .hero h1 { font-size: 1.7rem; }
}
ST_EOF, 'Stylesheet: theme tokens (dark and light), shell, forms, tables, public pages');

    dah_put('public/js/dahiinn.js', <<<'ST_EOF'
(function () {
    'use strict';

    // Back button: one step back in the browser history, or Home when there is no history.
    document.querySelectorAll('[data-back]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            if (window.history.length > 1) {
                e.preventDefault();
                window.history.back();
            }
        });
    });

    // Selects that submit their form when changed (the property switcher).
    document.querySelectorAll('[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () {
            if (s.form) { s.form.submit(); }
        });
    });

    // Hotel web address preview on the registration page.
    function slugify(text) {
        return String(text || '')
            .toLowerCase()
            .normalize('NFKD')
            .replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
    var source = document.querySelector('[data-slug-source]');
    var preview = document.getElementById('url-preview');
    if (source && preview) {
        var pattern = preview.getAttribute('data-pattern') || '{slug}';
        var update = function () {
            var slug = slugify(source.value);
            preview.textContent = pattern.replace('{slug}', slug !== '' ? slug : 'your-hotel-name');
        };
        source.addEventListener('input', update);
        update();
    }

    // Country choice fills currency and time zone (only while the user has not typed their own value).
    document.querySelectorAll('select[data-autofill="country"]').forEach(function (sel) {
        var cur = document.querySelector('[data-fill-currency]');
        var tz = document.querySelector('[data-fill-timezone]');
        [cur, tz].forEach(function (el) {
            if (el) { el.addEventListener('change', function () { el.setAttribute('data-touched', '1'); }); }
            if (el && el.tagName === 'INPUT') { el.addEventListener('input', function () { el.setAttribute('data-touched', '1'); }); }
        });
        sel.addEventListener('change', function () {
            var opt = sel.options[sel.selectedIndex];
            if (!opt) { return; }
            if (cur && !cur.getAttribute('data-touched') && opt.getAttribute('data-currency')) { cur.value = opt.getAttribute('data-currency'); }
            if (tz && !tz.getAttribute('data-touched') && opt.getAttribute('data-tz')) { tz.value = opt.getAttribute('data-tz'); }
        });
    });
})();
ST_EOF, 'Script: back button, switcher auto-submit, address preview, country autofill');

    /* ---------------------------------------------------------------- */
    /* Layouts and partials                                              */
    /* ---------------------------------------------------------------- */
    dah_put('resources/views/layouts/public.blade.php', <<<'ST_EOF'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Hotel management in the cloud') - Dahiinn</title>
    <link rel="stylesheet" href="{{ asset('css/dahiinn.css') }}">
</head>
<body>
<header class="pub-header">
    <a class="brand" href="{{ route('public.home') }}">Dahiinn</a>
    <nav class="pub-nav">
        <a href="{{ route('public.home') }}#features">Key features</a>
        <a href="{{ route('public.home') }}#plans">Plans</a>
        @if (auth()->check())
            <a href="{{ route('home') }}">Open my workspace</a>
        @else
            <a href="{{ route('login') }}">Sign in</a>
        @endif
        <a class="btn btn-primary" href="{{ route('public.register') }}">Start Trial</a>
    </nav>
</header>

<main>
    @include('partials.flash')
    @yield('content')
</main>

<footer class="pub-footer">Dahiinn - hotel management for single hotels, chains and groups.</footer>
<script src="{{ asset('js/dahiinn.js') }}"></script>
</body>
</html>
ST_EOF, 'Layout: public pages');

    dah_put('resources/views/layouts/app.blade.php', <<<'ST_EOF'
@php
    $shell = \App\Support\Shell::data();
    $u = $shell['user'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dahiinn') - Dahiinn</title>
    <link rel="stylesheet" href="{{ asset('css/dahiinn.css') }}">
</head>
<body>
<header class="topbar">
    <div class="topbar-left">
        <a class="brand" href="{{ route('home') }}">Dahiinn</a>
        <div class="welcome">Welcome, <strong>{{ $u->name }}</strong> <span class="muted">- {{ $shell['title'] }}</span></div>
        @if ($shell['showSwitcher'])
            <form method="POST" action="{{ route('property.switch') }}" class="switcher">
                @csrf
                <label for="property-switch" class="sr-only">Property</label>
                <select id="property-switch" name="property" data-autosubmit>
                    <option value="all" @selected($shell['currentId'] === 'all')>All properties (combined)</option>
                    @foreach ($shell['properties'] as $p)
                        <option value="{{ $p->id }}" @selected($shell['currentId'] === (string) $p->id)>{{ $p->name }}{{ $p->city ? ' - ' . $p->city : '' }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-sm" type="submit">Go</button></noscript>
            </form>
        @endif
    </div>
    <nav class="topright">
        <span class="toplink disabled" title="Arrives in sub-phase 1.2">Change Password</span>
        @if ((int) $u->rank >= 50)
            <span class="toplink disabled" title="Arrives in sub-phase 1.3">Settings</span>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="toplink" type="submit">Logout</button>
        </form>
    </nav>
</header>

@if ($shell['workspace'])
    <div class="banner">
        <span>You are working inside this hotel as a platform owner.</span>
        <form method="POST" action="{{ route('platform.workspace.close') }}">
            @csrf
            <button class="btn btn-sm" type="submit">Close workspace</button>
        </form>
    </div>
@endif

@if (trim($__env->yieldContent('is_home')) === '')
    <div class="pagebar">
        <a class="btn btn-ghost" href="{{ route('home') }}" data-back>Back</a>
        <a class="btn btn-ghost" href="{{ route('home') }}">Home</a>
    </div>
@endif

<main class="container">
    @include('partials.flash')
    @yield('content')
</main>

<script src="{{ asset('js/dahiinn.js') }}"></script>
</body>
</html>
ST_EOF, 'Layout: signed-in shell (welcome line, property switcher, Change Password / Settings / Logout, Back and Home)');

    dah_put('resources/views/partials/flash.blade.php', <<<'ST_EOF'
@if (session('ok'))
    <div class="alert alert-ok">{{ session('ok') }}</div>
@endif
@if (session('login_error'))
    <div class="alert alert-error">{{ session('login_error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-error">
        <ul>
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
ST_EOF, 'Partial: success and error messages');

    /* ---------------------------------------------------------------- */
    /* Public pages and sign in                                          */
    /* ---------------------------------------------------------------- */
    dah_put('resources/views/public/home.blade.php', <<<'ST_EOF'
@extends('layouts.public')

@section('title', 'Hotel management in the cloud')

@section('content')
<section class="hero">
    <h1>Run your hotel, your chain or your group from one place</h1>
    <p class="lead">Dahiinn is a hotel management platform in the cloud: rooms, front desk, kitchen, stores, accounts and people, in your language and your time zone.</p>
    <a class="btn btn-primary btn-lg" href="{{ route('public.register') }}">Start Trial</a>
    <p class="muted" style="margin-top:10px">{{ $trialDays }} days free, counted from the day you register.</p>
</section>

<section id="features" class="section">
    <h2>Key features</h2>
    <div class="features">
        @foreach ($features as $feature)
            <div class="card">
                <h3>{{ $feature['title'] ?? '' }}</h3>
                <p class="muted">{{ $feature['text'] ?? '' }}</p>
            </div>
        @endforeach
    </div>
</section>

<section id="plans" class="section">
    <h2>Plans</h2>
    <div class="plans">
        @forelse ($plans as $plan)
            <div class="card plan">
                <h3>{{ $plan->name }}</h3>
                <div class="price">{{ \App\Support\Money::format((int) $plan->price_minor, (string) $plan->currency_code) }} <span class="muted" style="font-size:.9rem;font-weight:500">/ {{ $plan->billing_period }}</span></div>
                @if ($plan->description)
                    <p class="muted">{{ $plan->description }}</p>
                @endif
                <ul class="ticks">
                    @foreach (($plan->features['highlights'] ?? []) as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                    <li>Properties: {{ $plan->max_properties ?? 'unlimited' }}</li>
                    <li>Rooms: {{ $plan->max_rooms ?? 'unlimited' }}</li>
                    <li>Users: {{ $plan->max_users ?? 'unlimited' }}</li>
                </ul>
                <a class="btn btn-primary" href="{{ route('public.register', ['plan' => $plan->code]) }}">Start Trial</a>
            </div>
        @empty
            <p class="muted">The plans will appear here as soon as the platform owner publishes them.</p>
        @endforelse
    </div>
</section>
@endsection
ST_EOF, 'Page: public front page (key features, plans, Start Trial)');

    dah_put('resources/views/public/register.blade.php', <<<'ST_EOF'
@extends('layouts.public')

@section('title', 'Start your trial')

@section('content')
<div class="narrow-wide">
    <h1>Start your {{ $trialDays }}-day trial</h1>
    <p class="muted">Tell us about your hotel. The hotel name and the e-mail can be registered only once.</p>

    @if ($result)
        <div class="card" style="margin-bottom:16px">
            <h3>Good news: these details are available</h3>
            <dl class="facts">
                <dt>Hotel name</dt><dd>{{ $result['name'] }}</dd>
                <dt>Web address</dt><dd><code>{{ $result['url'] }}</code></dd>
                <dt>On a laptop</dt><dd><code>{{ $result['local_url'] }}</code></dd>
                <dt>E-mail</dt><dd>{{ $result['email'] }}</dd>
                <dt>Contact number</dt><dd>{{ $result['phone'] }}</dd>
                @if ($result['discount'] > 0)
                    <dt>Discount</dt><dd><span class="badge badge-active">{{ $result['discount'] }}% registration discount applies</span></dd>
                @endif
            </dl>
            <p class="alert alert-warn" style="margin-top:12px">Creating the account from this page (verification documents and plan choice) opens in sub-phase 6.1. Nothing has been saved yet, and the name and e-mail are not reserved. Until then the platform owner creates new hotel accounts.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('public.register.check') }}" class="card">
        @csrf
        <input type="hidden" name="plan" value="{{ $plan }}">

        <div class="field">
            <label for="hotel_name">Name of hotel</label>
            <input type="text" id="hotel_name" name="hotel_name" value="{{ old('hotel_name') }}" maxlength="120" required data-slug-source>
            <div class="hint">Your hotel web address: <code id="url-preview" data-pattern="{{ $urlPattern }}">{{ $urlPattern }}</code></div>
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="190" required>
            @if ($discountDomain !== '')
                <div class="hint">{{ $discountPercent }}% discount when you register with a {{ $discountDomain }} address (DahiMail).</div>
            @endif
        </div>

        <div class="field">
            <label for="phone">Contact number</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" maxlength="40" required>
        </div>

        <button class="btn btn-primary" type="submit">Check availability</button>
    </form>
</div>
@endsection
ST_EOF, 'Page: registration form with availability check and address preview');

    dah_put('resources/views/auth/login.blade.php', <<<'ST_EOF'
@extends('layouts.public')

@section('title', 'Sign in')

@section('content')
<div class="narrow">
    <h1>Sign in</h1>
    <form method="POST" action="{{ route('login.attempt') }}" class="card">
        @csrf
        <div class="field">
            <label for="login">User ID, e-mail or phone</label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" autocomplete="username" autofocus required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this computer</label>
        </div>
        <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
    <p class="muted" style="margin-top:12px">No account yet? <a href="{{ route('public.register') }}">Start your free trial</a>.</p>
</div>
@endsection
ST_EOF, 'Page: sign in');

    /* ---------------------------------------------------------------- */
    /* Signed-in pages                                                   */
    /* ---------------------------------------------------------------- */
    dah_put('resources/views/app/home.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Home')
@section('is_home', '1')

@section('content')
<div class="head">
    <h1>Home</h1>
    @if ($canManage)
        <a class="btn btn-primary" href="{{ route('properties.index') }}">Chain &amp; Properties</a>
    @endif
</div>

@if (! $account)
    <div class="card">
        <p>Your account is not linked to a hotel. The Network console (your hotels and earnings) opens in sub-phase 6.2.</p>
    </div>
@else
    <div class="grid cols-3">
        <div class="card stat">
            <div class="num">{{ $properties->count() }}</div>
            <div class="label">Properties you can see</div>
        </div>
        <div class="card stat">
            <div class="num">{{ $account->plan ? $account->plan->name : '-' }}</div>
            <div class="label">Plan</div>
        </div>
        <div class="card stat">
            <div class="num">{{ $account->trial_ends_at ? $account->trial_ends_at->format('Y-m-d') : '-' }}</div>
            <div class="label">Trial ends (UTC)</div>
        </div>
    </div>

    @if ($usage && $limits)
        <h2>Plan usage</h2>
        <div class="card">
            <dl class="facts">
                <dt>Properties</dt><dd>{{ $usage['properties'] }} of {{ $limits['properties'] ?? 'unlimited' }}</dd>
                <dt>Rooms (declared)</dt><dd>{{ $usage['rooms'] }} of {{ $limits['rooms'] ?? 'unlimited' }}</dd>
                <dt>Users</dt><dd>{{ $usage['users'] }} of {{ $limits['users'] ?? 'unlimited' }}</dd>
            </dl>
        </div>
    @endif

    <h2>Your properties</h2>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Code</th><th>Name</th><th>City</th><th>Currency</th><th>Time zone</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($properties as $property)
                <tr>
                    <td>{{ $property->code }}</td>
                    <td>{{ $property->name }}</td>
                    <td>{{ $property->city }}{{ $property->country_code ? ', ' . $property->country_code : '' }}</td>
                    <td>{{ $property->currency_code }}</td>
                    <td>{{ $property->timezone }}</td>
                    <td><span class="badge badge-{{ $property->status }}">{{ $property->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No property is assigned to you yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif

<p class="muted" style="margin-top:18px">The module tiles (reservations, front desk, housekeeping and the rest) are added to this page from sub-phase 1.3 onward.</p>
@endsection
ST_EOF, 'Page: signed-in home');

    dah_put('resources/views/properties/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Chain & Properties')

@section('content')
<div class="head">
    <h1>Chain &amp; Properties</h1>
    <a class="btn btn-primary" href="{{ route('properties.create') }}">+ Add property</a>
</div>

<p class="muted">
    Plan limit: {{ $usage['properties'] }} of {{ $limits['properties'] ?? 'unlimited' }} properties used.
    Inactive properties stay readable (history is kept). Suspended and blocked properties cannot be used by their staff.
</p>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>Code</th><th>Name</th><th>City</th><th>Region</th><th>Rooms</th><th>Status</th><th>Change status</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($properties as $property)
            <tr>
                <td>{{ $property->code }}</td>
                <td><a href="{{ route('properties.edit', $property->id) }}">{{ $property->name }}</a></td>
                <td>{{ $property->city }}{{ $property->country_code ? ', ' . $property->country_code : '' }}</td>
                <td>{{ $property->region ? $property->region->name : '-' }}</td>
                <td>{{ $property->declared_rooms }}</td>
                <td>
                    <span class="badge badge-{{ $property->status }}">{{ $property->status }}</span>
                    @if ($property->status_reason)<div class="muted">{{ $property->status_reason }}</div>@endif
                </td>
                <td>
                    <form class="inline" method="POST" action="{{ route('properties.status', $property->id) }}">
                        @csrf
                        <select name="status" aria-label="New status">
                            @foreach ($statuses as $s)
                                <option value="{{ $s }}" @selected($s === $property->status)>{{ $s }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="reason" placeholder="Reason (optional)" maxlength="200">
                        <button class="btn btn-sm" type="submit">Apply</button>
                    </form>
                </td>
                <td class="right nowrap">
                    <a class="btn btn-sm" href="{{ route('properties.edit', $property->id) }}">Edit</a>
                    <form class="inline" method="POST" action="{{ route('properties.destroy', $property->id) }}" onsubmit="return confirm('Remove this property? It can be restored later.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No properties yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($removed->count() > 0)
    <h2>Removed properties</h2>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Code</th><th>Name</th><th>City</th><th></th></tr></thead>
            <tbody>
            @foreach ($removed as $property)
                <tr>
                    <td>{{ $property->code }}</td>
                    <td>{{ $property->name }}</td>
                    <td>{{ $property->city }}</td>
                    <td class="right">
                        <form class="inline" method="POST" action="{{ route('properties.restore', $property->id) }}">
                            @csrf
                            <button class="btn btn-sm" type="submit">Restore</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
ST_EOF, 'Page: properties list with status actions, remove and restore');

    dah_put('resources/views/properties/form.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $property ? 'Edit property' : 'Add property')

@section('content')
<h1>{{ $property ? 'Edit property: ' . $property->name : 'Add property' }}</h1>

<form method="POST" action="{{ $property ? route('properties.update', $property->id) : route('properties.store') }}" class="card">
    @csrf
    @if ($property)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="field">
            <label for="code">Code</label>
            <input type="text" id="code" name="code" value="{{ old('code', $property?->code) }}" maxlength="30" required>
            <div class="hint">Short and unique in your account, for example LHR1.</div>
        </div>
        <div class="field span-2">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $property?->name) }}" maxlength="120" required>
        </div>

        <div class="field">
            <label for="country_code">Country</label>
            <select id="country_code" name="country_code" data-autofill="country" required>
                <option value="">Choose...</option>
                @foreach ($countries as $c)
                    <option value="{{ $c->code }}" data-currency="{{ $c->currency_code }}" data-tz="{{ $c->default_timezone }}" @selected(old('country_code', $property?->country_code) === $c->code)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="city">City</label>
            <input type="text" id="city" name="city" value="{{ old('city', $property?->city) }}" maxlength="80" required>
        </div>
        <div class="field">
            <label for="region">Region / cluster</label>
            <input type="text" id="region" name="region" value="{{ old('region', $regionName) }}" maxlength="80">
            <div class="hint">Optional, for example "North region".</div>
        </div>

        <div class="field span-2">
            <label for="address_line1">Address</label>
            <input type="text" id="address_line1" name="address_line1" value="{{ old('address_line1', $property?->address_line1) }}" maxlength="160" required>
        </div>
        <div class="field">
            <label for="address_line2">Address line 2</label>
            <input type="text" id="address_line2" name="address_line2" value="{{ old('address_line2', $property?->address_line2) }}" maxlength="160">
        </div>

        <div class="field">
            <label for="state">State / province</label>
            <input type="text" id="state" name="state" value="{{ old('state', $property?->state) }}" maxlength="80">
        </div>
        <div class="field">
            <label for="postal_code">Postal code</label>
            <input type="text" id="postal_code" name="postal_code" value="{{ old('postal_code', $property?->postal_code) }}" maxlength="20">
        </div>
        <div class="field">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $property?->phone) }}" maxlength="40">
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $property?->email) }}" maxlength="190">
        </div>
        <div class="field">
            <label for="currency_code">Currency (3 letters)</label>
            <input type="text" id="currency_code" name="currency_code" value="{{ old('currency_code', $property?->currency_code) }}" maxlength="3" required data-fill-currency>
        </div>
        <div class="field">
            <label for="timezone">Time zone</label>
            <select id="timezone" name="timezone" required data-fill-timezone>
                <option value="">Choose...</option>
                @foreach ($timezones as $tz)
                    <option value="{{ $tz }}" @selected(old('timezone', $property?->timezone) === $tz)>{{ $tz }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="language">Language</label>
            <select id="language" name="language" required>
                @foreach ($languages as $l)
                    <option value="{{ $l->code }}" @selected(old('language', $property?->language ?? 'en') === $l->code)>{{ $l->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="tax_country">Tax country</label>
            <select id="tax_country" name="tax_country">
                <option value="">Same as country</option>
                @foreach ($countries as $c)
                    <option value="{{ $c->code }}" @selected(old('tax_country', $property?->tax_country) === $c->code)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="star_rating">Star rating</label>
            <input type="number" id="star_rating" name="star_rating" value="{{ old('star_rating', $property?->star_rating) }}" min="1" max="5">
        </div>

        <div class="field">
            <label for="declared_rooms">Number of rooms</label>
            <input type="number" id="declared_rooms" name="declared_rooms" value="{{ old('declared_rooms', $property?->declared_rooms ?? 0) }}" min="0" max="10000">
            <div class="hint">Counts against the plan limit until real room records exist (sub-phase 2.1).</div>
        </div>
        <div class="field">
            <label for="monogram">Monogram (1 to 4 letters)</label>
            <input type="text" id="monogram" name="monogram" value="{{ old('monogram', $property?->monogram) }}" maxlength="4">
            <div class="hint">Printed on documents when there is no logo.</div>
        </div>
    </div>

    <div style="margin-top:8px">
        <button class="btn btn-primary" type="submit">{{ $property ? 'Save changes' : 'Add property' }}</button>
        <a class="btn btn-ghost" href="{{ route('properties.index') }}">Cancel</a>
    </div>
</form>

@if ($property)
    @php
        $groups = [
            'outlets' => ['title' => 'Outlets', 'hint' => 'Restaurant, spa, banquet hall ...', 'rows' => $outlets],
            'departments' => ['title' => 'Departments', 'hint' => 'Front office, housekeeping ...', 'rows' => $departments],
            'stores' => ['title' => 'Stores', 'hint' => 'Main store, kitchen store, minibar store ...', 'rows' => $stores],
        ];
    @endphp

    <h2>Structure of this property</h2>
    <div class="grid cols-3">
        @foreach ($groups as $type => $group)
            <div class="card">
                <h3>{{ $group['title'] }}</h3>
                <p class="muted">{{ $group['hint'] }}</p>

                @forelse ($group['rows'] as $row)
                    <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:6px">
                        <span>{{ $row->code }} - {{ $row->name }}</span>
                        <form class="inline" method="POST" action="{{ route('structure.destroy', [$type, $row->id]) }}" onsubmit="return confirm('Remove this entry?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                        </form>
                    </div>
                @empty
                    <p class="muted">Nothing added yet.</p>
                @endforelse

                <form method="POST" action="{{ route('structure.store', [$property->id, $type]) }}" style="margin-top:10px">
                    @csrf
                    <div class="field"><input type="text" name="code" placeholder="Code" maxlength="30" required></div>
                    <div class="field"><input type="text" name="name" placeholder="Name" maxlength="100" required></div>
                    <div class="field"><input type="text" name="kind" placeholder="Kind (optional)" maxlength="30"></div>
                    <button class="btn btn-sm" type="submit">Add</button>
                </form>
            </div>
        @endforeach
    </div>
@else
    <p class="muted" style="margin-top:14px">Save the property first. Then you can add its outlets, departments and stores here.</p>
@endif
@endsection
ST_EOF, 'Page: add and edit a property, with outlets, departments and stores');

    /* ---------------------------------------------------------------- */
    /* Platform console pages                                            */
    /* ---------------------------------------------------------------- */
    dah_put('resources/views/platform/_nav.blade.php', <<<'ST_EOF'
@php $active = $active ?? ''; @endphp
<nav class="tabs">
    <a href="{{ route('platform.dashboard') }}" class="{{ $active === 'dashboard' ? 'active' : '' }}">Dashboard</a>
    <a href="{{ route('platform.accounts.index') }}" class="{{ $active === 'accounts' ? 'active' : '' }}">Hotels</a>
    <a href="{{ route('platform.plans.index') }}" class="{{ $active === 'plans' ? 'active' : '' }}">Plans</a>
    <a href="{{ route('platform.users.index') }}" class="{{ $active === 'users' ? 'active' : '' }}">Logins</a>
    <a href="{{ route('platform.activity') }}" class="{{ $active === 'activity' ? 'active' : '' }}">Activity</a>
    <a href="{{ route('platform.settings') }}" class="{{ $active === 'settings' ? 'active' : '' }}">Settings</a>
</nav>
ST_EOF, 'Partial: platform console tabs');

    dah_put('resources/views/platform/dashboard.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Platform console')
@section('is_home', '1')

@section('content')
<div class="head">
    <h1>Platform console</h1>
    <a class="btn btn-primary" href="{{ route('platform.accounts.create') }}">+ Add hotel account</a>
</div>
@include('platform._nav', ['active' => 'dashboard'])

<div class="grid cols-4">
    <div class="card stat"><div class="num">{{ $accountsTotal }}</div><div class="label">Hotel accounts</div></div>
    <div class="card stat"><div class="num">{{ $propertiesTotal }}</div><div class="label">Properties</div></div>
    <div class="card stat"><div class="num">{{ $usersTotal }}</div><div class="label">Logins</div></div>
    <div class="card stat"><div class="num">{{ $plansTotal }}</div><div class="label">Plans</div></div>
</div>

<div class="grid cols-2" style="margin-top:14px">
    <div class="card">
        <h3>Hotel accounts by status</h3>
        @forelse ($accountsByStatus as $status => $count)
            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                <span><span class="badge badge-{{ $status }}">{{ $status }}</span></span><strong>{{ $count }}</strong>
            </div>
        @empty
            <p class="muted">No hotel accounts yet.</p>
        @endforelse
    </div>

    <div class="card">
        <h3>Trials ending in the next 14 days</h3>
        @forelse ($trialsEnding as $a)
            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                <a href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a>
                <span class="muted">{{ $a->trial_ends_at->format('Y-m-d') }}</span>
            </div>
        @empty
            <p class="muted">None.</p>
        @endforelse
    </div>

    <div class="card">
        <h3>Newest hotel accounts</h3>
        @forelse ($recentAccounts as $a)
            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                <a href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a>
                <span class="muted">{{ $a->account_type }}</span>
            </div>
        @empty
            <p class="muted">None yet.</p>
        @endforelse
    </div>

    <div class="card">
        <h3>Recent activity</h3>
        @forelse ($recentActivity as $row)
            <div style="margin-bottom:4px"><span class="muted">{{ $row->created_at }}</span> {{ $row->action }}</div>
        @empty
            <p class="muted">No activity recorded yet.</p>
        @endforelse
        <p style="margin-top:8px"><a href="{{ route('platform.activity') }}">All activity</a> ({{ $auditRows }} entries)</p>
    </div>
</div>
@endsection
ST_EOF, 'Page: platform dashboard');

    dah_put('resources/views/platform/accounts/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Hotel accounts')

@section('content')
<div class="head">
    <h1>Hotel accounts</h1>
    <a class="btn btn-primary" href="{{ route('platform.accounts.create') }}">+ Add hotel account</a>
</div>
@include('platform._nav', ['active' => 'accounts'])

<form method="GET" action="{{ route('platform.accounts.index') }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Name, e-mail or phone">
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            @foreach ($statuses as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All</option>
            <option value="independent" @selected($type === 'independent')>Independent hotel</option>
            <option value="chain" @selected($type === 'chain')>Chain / group</option>
        </select>
    </div>
    <div>
        <label class="check"><input type="checkbox" name="trashed" value="1" @checked($trashed)> Removed only</label>
    </div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>Hotel</th><th>Type</th><th>Plan</th><th>Properties</th><th>Status</th><th>Trial ends</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($accounts as $a)
            <tr>
                <td><a href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a><div class="muted">{{ $a->email }}</div></td>
                <td>{{ $a->account_type === 'chain' ? 'Chain / group' : 'Independent' }}</td>
                <td>{{ $a->plan ? $a->plan->name : '-' }}</td>
                <td>{{ $a->properties_count }}</td>
                <td><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
                <td>{{ $a->trial_ends_at ? $a->trial_ends_at->format('Y-m-d') : '-' }}</td>
                <td class="right nowrap">
                    @if ($trashed)
                        @if (auth()->user()->isOriginalOwner())
                            <form class="inline" method="POST" action="{{ route('platform.accounts.restore', $a->id) }}">
                                @csrf
                                <button class="btn btn-sm" type="submit">Restore</button>
                            </form>
                        @endif
                    @else
                        <a class="btn btn-sm" href="{{ route('platform.accounts.show', $a->id) }}">View</a>
                        <a class="btn btn-sm" href="{{ route('platform.accounts.edit', $a->id) }}">Edit</a>
                        <form class="inline" method="POST" action="{{ route('platform.accounts.workspace', $a->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary" type="submit">Open workspace</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No hotel accounts match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $accounts->links('pagination::bootstrap-4') }}
@endsection
ST_EOF, 'Page: hotel accounts list');

    dah_put('resources/views/platform/accounts/form.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $account ? 'Edit hotel account' : 'Add hotel account')

@section('content')
<h1>{{ $account ? 'Edit hotel account: ' . $account->name : 'Add hotel account' }}</h1>
@include('platform._nav', ['active' => 'accounts'])

<form method="POST" action="{{ $account ? route('platform.accounts.update', $account->id) : route('platform.accounts.store') }}" class="card">
    @csrf
    @if ($account)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="field span-2">
            <label for="name">Hotel or chain name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $account?->name) }}" maxlength="120" required>
            <div class="hint">Can be registered only once on the platform.</div>
        </div>
        <div class="field">
            <label for="account_type">Type</label>
            <select id="account_type" name="account_type" required>
                <option value="independent" @selected(old('account_type', $account?->account_type ?? 'independent') === 'independent')>Independent hotel</option>
                <option value="chain" @selected(old('account_type', $account?->account_type) === 'chain')>Chain / group</option>
            </select>
        </div>

        <div class="field span-2">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $account?->email) }}" maxlength="190" required>
            <div class="hint">Can be registered only once on the platform.</div>
        </div>
        <div class="field">
            <label for="phone">Contact number</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $account?->phone) }}" maxlength="40" required>
        </div>

        <div class="field">
            <label for="owner_name">Owner name</label>
            <input type="text" id="owner_name" name="owner_name" value="{{ old('owner_name', $account?->owner_name) }}" maxlength="120">
        </div>
        <div class="field">
            <label for="tax_number">Tax number</label>
            <input type="text" id="tax_number" name="tax_number" value="{{ old('tax_number', $account?->tax_number) }}" maxlength="60">
        </div>
        <div class="field">
            <label for="licence_number">Licence number</label>
            <input type="text" id="licence_number" name="licence_number" value="{{ old('licence_number', $account?->licence_number) }}" maxlength="60">
        </div>

        <div class="field">
            <label for="plan_id">Plan</label>
            <select id="plan_id" name="plan_id" required>
                @foreach ($plans as $p)
                    <option value="{{ $p->id }}" @selected(old('plan_id', $account?->plan_id) === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="hotel_type_preset">Hotel type (default feature set)</label>
            <select id="hotel_type_preset" name="hotel_type_preset" required>
                @foreach ($presets as $key => $label)
                    <option value="{{ $key }}" @selected(old('hotel_type_preset', $account?->hotel_type_preset ?? 'mid_level') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="hint">The feature tree that goes with it arrives in sub-phase 1.3.</div>
        </div>
        <div class="field">
            <label for="country_code">Country</label>
            <select id="country_code" name="country_code" data-autofill="country" required>
                <option value="">Choose...</option>
                @foreach ($countries as $c)
                    <option value="{{ $c->code }}" data-currency="{{ $c->currency_code }}" data-tz="{{ $c->default_timezone }}" @selected(old('country_code', $account?->country_code) === $c->code)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="reporting_currency">Reporting currency (3 letters)</label>
            <input type="text" id="reporting_currency" name="reporting_currency" value="{{ old('reporting_currency', $account?->reporting_currency ?? 'USD') }}" maxlength="3" required data-fill-currency>
        </div>
        <div class="field">
            <label for="default_timezone">Default time zone</label>
            <select id="default_timezone" name="default_timezone" required data-fill-timezone>
                <option value="">Choose...</option>
                @foreach ($timezones as $tz)
                    <option value="{{ $tz }}" @selected(old('default_timezone', $account?->default_timezone) === $tz)>{{ $tz }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="default_language">Default language</label>
            <select id="default_language" name="default_language" required>
                @foreach ($languages as $l)
                    <option value="{{ $l->code }}" @selected(old('default_language', $account?->default_language ?? 'en') === $l->code)>{{ $l->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if (! $account)
        <h2>First property</h2>
        <div class="form-grid">
            <div class="field span-2">
                <label for="first_property_name">Property name</label>
                <input type="text" id="first_property_name" name="first_property_name" value="{{ old('first_property_name') }}" maxlength="120">
                <div class="hint">Leave empty to use the hotel name.</div>
            </div>
            <div class="field">
                <label for="declared_rooms">Number of rooms</label>
                <input type="number" id="declared_rooms" name="declared_rooms" value="{{ old('declared_rooms', 0) }}" min="0" max="10000">
            </div>
            <div class="field">
                <label for="first_property_city">City</label>
                <input type="text" id="first_property_city" name="first_property_city" value="{{ old('first_property_city') }}" maxlength="80" required>
            </div>
            <div class="field span-2">
                <label for="first_property_address">Address</label>
                <input type="text" id="first_property_address" name="first_property_address" value="{{ old('first_property_address') }}" maxlength="160" required>
            </div>
        </div>
        <p class="muted">A hotel owner login is created with a temporary password that is shown once, right after saving. The trial starts today and uses the trial length from Settings.</p>
    @endif

    <div style="margin-top:8px">
        <button class="btn btn-primary" type="submit">{{ $account ? 'Save changes' : 'Create hotel account' }}</button>
        <a class="btn btn-ghost" href="{{ $account ? route('platform.accounts.show', $account->id) : route('platform.accounts.index') }}">Cancel</a>
    </div>
</form>
@endsection
ST_EOF, 'Page: add and edit a hotel account');

    dah_put('resources/views/platform/accounts/created.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Hotel account created')

@section('content')
<h1>Hotel account created</h1>
@include('platform._nav', ['active' => 'accounts'])

<div class="alert alert-warn">Write these login details down now. The password is shown only on this page and cannot be shown again. The owner must change it at the first sign-in.</div>

<div class="card">
    <dl class="facts">
        <dt>Hotel</dt><dd>{{ $account->name }}</dd>
        <dt>First property</dt><dd>{{ $property->name }} ({{ $property->code }})</dd>
        <dt>Trial</dt><dd>{{ $account->trial_starts_at->format('Y-m-d') }} to {{ $account->trial_ends_at->format('Y-m-d') }} (UTC)</dd>
        <dt>Owner User ID</dt><dd><code>{{ $owner->user_code }}</code></dd>
        <dt>Temporary password</dt><dd><code>{{ $password }}</code></dd>
    </dl>
</div>

<p style="margin-top:14px">
    <a class="btn btn-primary" href="{{ route('platform.accounts.show', $account->id) }}">Open the hotel account</a>
    <a class="btn btn-ghost" href="{{ route('platform.accounts.index') }}">Back to the list</a>
</p>
@endsection
ST_EOF, 'Page: hotel account created (owner login shown once)');

    dah_put('resources/views/platform/accounts/show.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $account->name)

@section('content')
<div class="head">
    <h1>{{ $account->name }} <span class="badge badge-{{ $account->trashed() ? 'removed' : $account->status }}">{{ $account->trashed() ? 'removed' : $account->status }}</span></h1>
    <div>
        @if (! $account->trashed())
            <a class="btn" href="{{ route('platform.accounts.edit', $account->id) }}">Edit</a>
            <form class="inline" method="POST" action="{{ route('platform.accounts.workspace', $account->id) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Open workspace</button>
            </form>
        @endif
    </div>
</div>
@include('platform._nav', ['active' => 'accounts'])

<div class="grid cols-2">
    <div class="card">
        <h3>Details</h3>
        <dl class="facts">
            <dt>Type</dt><dd>{{ $account->account_type === 'chain' ? 'Chain / group' : 'Independent hotel' }}</dd>
            <dt>Web address</dt><dd><code>{{ $account->slug }}</code></dd>
            <dt>E-mail</dt><dd>{{ $account->email }}</dd>
            <dt>Contact</dt><dd>{{ $account->phone }}</dd>
            <dt>Owner</dt><dd>{{ $account->owner_name ?: '-' }}</dd>
            <dt>Country</dt><dd>{{ $account->country_code ?: '-' }}</dd>
            <dt>Reporting currency</dt><dd>{{ $account->reporting_currency }}</dd>
            <dt>Time zone</dt><dd>{{ $account->default_timezone }}</dd>
            <dt>Verification</dt><dd>{{ $account->verification_status }}</dd>
            <dt>Registered via</dt><dd>{{ $account->registered_via ?: '-' }}</dd>
            @if ($account->status_reason)
                <dt>Status reason</dt><dd>{{ $account->status_reason }}</dd>
            @endif
        </dl>
    </div>

    <div class="card">
        <h3>Plan and subscription</h3>
        <dl class="facts">
            <dt>Plan</dt><dd>{{ $account->plan ? $account->plan->name : '-' }}</dd>
            <dt>Subscription</dt><dd>@if ($subscription)<span class="badge badge-{{ $subscription->status }}">{{ $subscription->status }}</span>@else - @endif</dd>
            <dt>Trial</dt><dd>{{ $account->trial_starts_at ? $account->trial_starts_at->format('Y-m-d') : '-' }} to {{ $account->trial_ends_at ? $account->trial_ends_at->format('Y-m-d') : '-' }} (UTC)</dd>
            <dt>Properties</dt><dd>{{ $usage['properties'] }} of {{ $limits['properties'] ?? 'unlimited' }}</dd>
            <dt>Rooms (declared)</dt><dd>{{ $usage['rooms'] }} of {{ $limits['rooms'] ?? 'unlimited' }}</dd>
            <dt>Users</dt><dd>{{ $usage['users'] }} of {{ $limits['users'] ?? 'unlimited' }}</dd>
        </dl>
    </div>
</div>

@if (! $account->trashed())
    <h2>Status</h2>
    <div class="card">
        <form class="inline" method="POST" action="{{ route('platform.accounts.status', $account->id) }}">
            @csrf
            <select name="status" aria-label="New status">
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected($s === $account->status)>{{ $s }}</option>
                @endforeach
            </select>
            <input type="text" name="reason" placeholder="Reason (shown to the hotel's users)" maxlength="200" style="min-width:260px">
            <button class="btn" type="submit">Apply</button>
        </form>
        <p class="muted" style="margin:8px 0 0">Users of a hotel that is not active see the reason after they type the correct password.</p>
    </div>
@endif

<h2>Properties</h2>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Code</th><th>Name</th><th>City</th><th>Rooms</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($properties as $property)
            <tr>
                <td>{{ $property->code }}</td>
                <td>{{ $property->name }}</td>
                <td>{{ $property->city }}{{ $property->country_code ? ', ' . $property->country_code : '' }}</td>
                <td>{{ $property->declared_rooms }}</td>
                <td><span class="badge badge-{{ $property->trashed() ? 'removed' : $property->status }}">{{ $property->trashed() ? 'removed' : $property->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No properties.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid cols-2" style="margin-top:14px">
    <div class="card">
        <h3>Logins (first 15)</h3>
        @forelse ($users as $user)
            <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:4px">
                <span><code>{{ $user->user_code }}</code> {{ $user->name }}</span>
                <span class="muted">{{ \App\Support\Roles::label((string) $user->role_key) }} - {{ $user->status }}</span>
            </div>
        @empty
            <p class="muted">No logins.</p>
        @endforelse
    </div>
    <div class="card">
        <h3>Recent activity</h3>
        @forelse ($activity as $row)
            <div style="margin-bottom:4px"><span class="muted">{{ $row->created_at }}</span> {{ $row->action }}</div>
        @empty
            <p class="muted">Nothing recorded yet.</p>
        @endforelse
    </div>
</div>

@if (auth()->user()->isOriginalOwner())
    <h2>Danger zone</h2>
    <div class="card">
        @if ($account->trashed())
            <form class="inline" method="POST" action="{{ route('platform.accounts.restore', $account->id) }}">
                @csrf
                <button class="btn" type="submit">Restore this hotel account</button>
            </form>
        @else
            <form class="inline" method="POST" action="{{ route('platform.accounts.destroy', $account->id) }}" onsubmit="return confirm('Remove this hotel account? Its users can no longer sign in. It can be restored later.')">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit">Remove this hotel account</button>
            </form>
            <p class="muted" style="margin:8px 0 0">Only the Platform Owner (Original) can remove or restore a hotel account. Removing keeps all data and can be undone.</p>
        @endif
    </div>
@endif
@endsection
ST_EOF, 'Page: hotel account details, status actions, remove and restore');

    dah_put('resources/views/platform/plans/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Plans')

@section('content')
<div class="head">
    <h1>Plans</h1>
    <a class="btn btn-primary" href="{{ route('platform.plans.create') }}">+ Add plan</a>
</div>
@include('platform._nav', ['active' => 'plans'])

<p class="muted">Active, public plans appear on the front page in this order. Prices and limits marked "placeholder" are defaults: please confirm or change them.</p>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>Order</th><th>Plan</th><th>Price</th><th>Properties</th><th>Rooms</th><th>Users</th><th>Trial</th><th>Shown</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($plans as $plan)
            <tr>
                <td>{{ $plan->sort_order }}</td>
                <td>
                    <a href="{{ route('platform.plans.edit', $plan->id) }}">{{ $plan->name }}</a>
                    <div class="muted">{{ $plan->code }}</div>
                    @if ($plan->is_default_value)<span class="badge badge-pending">placeholder</span>@endif
                </td>
                <td>{{ $plan->priceLabel ?? \App\Support\Money::format((int) $plan->price_minor, (string) $plan->currency_code) }} / {{ $plan->billing_period }}</td>
                <td>{{ $plan->max_properties ?? 'unlimited' }}</td>
                <td>{{ $plan->max_rooms ?? 'unlimited' }}</td>
                <td>{{ $plan->max_users ?? 'unlimited' }}</td>
                <td>{{ $plan->trial_days !== null ? $plan->trial_days . ' days' : 'platform default' }}</td>
                <td>
                    <span class="badge badge-{{ $plan->is_active ? 'active' : 'inactive' }}">{{ $plan->is_active ? 'active' : 'hidden' }}</span>
                    @if ($plan->is_public)<span class="badge">public</span>@endif
                </td>
                <td class="right nowrap">
                    <a class="btn btn-sm" href="{{ route('platform.plans.edit', $plan->id) }}">Edit</a>
                    <form class="inline" method="POST" action="{{ route('platform.plans.destroy', $plan->id) }}" onsubmit="return confirm('Remove this plan?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="muted">No plans yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
ST_EOF, 'Page: plans list');

    dah_put('resources/views/platform/plans/form.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $plan ? 'Edit plan' : 'Add plan')

@section('content')
<h1>{{ $plan ? 'Edit plan: ' . $plan->name : 'Add plan' }}</h1>
@include('platform._nav', ['active' => 'plans'])

<form method="POST" action="{{ $plan ? route('platform.plans.update', $plan->id) : route('platform.plans.store') }}" class="card">
    @csrf
    @if ($plan)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="field">
            <label for="code">Code</label>
            <input type="text" id="code" name="code" value="{{ old('code', $plan?->code) }}" maxlength="40" required>
            <div class="hint">Letters, digits, dash. Used in links, for example starter.</div>
        </div>
        <div class="field">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $plan?->name) }}" maxlength="80" required>
        </div>
        <div class="field">
            <label for="sort_order">Order on the front page</label>
            <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $plan?->sort_order ?? 0) }}" min="0" max="999">
        </div>

        <div class="field span-3">
            <label for="description">Short description</label>
            <input type="text" id="description" name="description" value="{{ old('description', $plan?->description) }}" maxlength="500">
        </div>

        <div class="field">
            <label for="price">Price</label>
            <input type="text" id="price" name="price" value="{{ old('price', $plan ? \App\Support\Money::fromMinor((int) $plan->price_minor, (string) $plan->currency_code) : '') }}" required>
            <div class="hint">For example 49.00. Stored as whole minor units, never as a fraction.</div>
        </div>
        <div class="field">
            <label for="currency_code">Currency (3 letters)</label>
            <input type="text" id="currency_code" name="currency_code" value="{{ old('currency_code', $plan?->currency_code ?? 'USD') }}" maxlength="3" required>
        </div>
        <div class="field">
            <label for="billing_period">Billing period</label>
            <select id="billing_period" name="billing_period" required>
                <option value="monthly" @selected(old('billing_period', $plan?->billing_period ?? 'monthly') === 'monthly')>Monthly</option>
                <option value="yearly" @selected(old('billing_period', $plan?->billing_period) === 'yearly')>Yearly</option>
            </select>
        </div>

        <div class="field">
            <label for="max_properties">Max properties</label>
            <input type="number" id="max_properties" name="max_properties" value="{{ old('max_properties', $plan?->max_properties) }}" min="0">
            <div class="hint">Empty means unlimited.</div>
        </div>
        <div class="field">
            <label for="max_rooms">Max rooms</label>
            <input type="number" id="max_rooms" name="max_rooms" value="{{ old('max_rooms', $plan?->max_rooms) }}" min="0">
        </div>
        <div class="field">
            <label for="max_users">Max users</label>
            <input type="number" id="max_users" name="max_users" value="{{ old('max_users', $plan?->max_users) }}" min="0">
        </div>

        <div class="field">
            <label for="max_channels">Max channels</label>
            <input type="number" id="max_channels" name="max_channels" value="{{ old('max_channels', $plan?->max_channels) }}" min="0">
        </div>
        <div class="field">
            <label for="trial_days">Trial days for this plan</label>
            <input type="number" id="trial_days" name="trial_days" value="{{ old('trial_days', $plan?->trial_days) }}" min="0" max="3650">
            <div class="hint">Empty means the platform default from Settings.</div>
        </div>
        <div class="field">
            <label>Visibility</label>
            <input type="hidden" name="is_active" value="0">
            <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan ? $plan->is_active : true))> Active (can be chosen)</label>
            <input type="hidden" name="is_public" value="0">
            <label class="check"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $plan ? $plan->is_public : true))> Show on the front page</label>
        </div>

        <div class="field span-3">
            <label for="highlights">Highlights (one per line, shown as a list on the front page)</label>
            <textarea id="highlights" name="highlights">{{ old('highlights', $plan ? implode("\n", $plan->features['highlights'] ?? []) : '') }}</textarea>
        </div>
    </div>

    <button class="btn btn-primary" type="submit">{{ $plan ? 'Save plan' : 'Add plan' }}</button>
    <a class="btn btn-ghost" href="{{ route('platform.plans.index') }}">Cancel</a>
</form>
@endsection
ST_EOF, 'Page: add and edit a plan');

    dah_put('resources/views/platform/users/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Logins')

@section('content')
<h1>Logins</h1>
@include('platform._nav', ['active' => 'users'])

<form method="GET" action="{{ route('platform.users.index') }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="User ID, name, e-mail, phone or hotel">
    </div>
    <div>
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="">All</option>
            @foreach ($roles as $key => $info)
                <option value="{{ $key }}" @selected($role === $key)>{{ $info['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            @foreach ($statuses as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div><label class="check"><input type="checkbox" name="trashed" value="1" @checked($trashed)> Removed only</label></div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>User ID</th><th>Name</th><th>Role</th><th>Hotel / property</th><th>Status</th><th>Last sign-in (UTC)</th><th>Change</th></tr>
        </thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td><code>{{ $u->user_code }}</code></td>
                <td>{{ $u->name }}<div class="muted">{{ $u->email ?: $u->phone }}</div></td>
                <td>{{ \App\Support\Roles::label((string) $u->role_key) }}</td>
                <td>{{ $u->account_name ?: '-' }}<div class="muted">{{ $u->property_name }}</div></td>
                <td>
                    <span class="badge badge-{{ $u->deleted_at ? 'removed' : $u->status }}">{{ $u->deleted_at ? 'removed' : $u->status }}</span>
                    @if ($u->status_reason)<div class="muted">{{ $u->status_reason }}</div>@endif
                </td>
                <td>{{ $u->last_login_at ?: '-' }}</td>
                <td>
                    @if ($u->deleted_at)
                        <form class="inline" method="POST" action="{{ route('platform.users.restore', $u->id) }}">
                            @csrf
                            <button class="btn btn-sm" type="submit">Restore</button>
                        </form>
                    @else
                        <form class="inline" method="POST" action="{{ route('platform.users.status', $u->id) }}">
                            @csrf
                            <select name="status" aria-label="New status">
                                @foreach ($statuses as $s)
                                    <option value="{{ $s }}" @selected($s === $u->status)>{{ $s }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="reason" placeholder="Reason" maxlength="200">
                            <button class="btn btn-sm" type="submit">Apply</button>
                        </form>
                        <form class="inline" method="POST" action="{{ route('platform.users.destroy', $u->id) }}" onsubmit="return confirm('Remove this login? It can be restored later.')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No logins match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $users->links('pagination::bootstrap-4') }}
<p class="muted" style="margin-top:10px">You can change only logins ranked below you, and never your own. Changing passwords and logins arrives in sub-phase 1.2.</p>
@endsection
ST_EOF, 'Page: all logins with filters and status actions');

    dah_put('resources/views/platform/activity/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Activity')

@section('content')
<div class="head">
    <h1>Activity</h1>
    <form class="inline" method="POST" action="{{ route('platform.activity.verify') }}">
        @csrf
        <button class="btn" type="submit">Check that the log was not tampered with</button>
    </form>
</div>
@include('platform._nav', ['active' => 'activity'])

<form method="GET" action="{{ route('platform.activity') }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Action, hotel or User ID">
    </div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time (UTC)</th><th>Action</th><th>Hotel</th><th>User</th><th>Subject</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                <td class="nowrap">{{ $row->created_at }}</td>
                <td>{{ $row->action }}</td>
                <td>{{ $row->account_name ?: '-' }}</td>
                <td>{{ $row->user_code ?: '-' }}</td>
                <td>{{ $row->subject_type }}</td>
                <td class="muted">{{ \Illuminate\Support\Str::limit((string) $row->details, 110) }}</td>
                <td>{{ $row->ip_address ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No activity recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $rows->links('pagination::bootstrap-4') }}
@endsection
ST_EOF, 'Page: platform-wide activity and audit chain check');

    dah_put('resources/views/platform/settings/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Platform settings')

@section('content')
<h1>Platform settings</h1>
@include('platform._nav', ['active' => 'settings'])

<form method="POST" action="{{ route('platform.settings.update') }}" class="card">
    @csrf
    @method('PUT')

    <p class="muted">These are the numbers the rules read. A value marked "default" has not been confirmed by you yet: save the page to confirm or change all of them.</p>

    <div class="form-grid">
        @foreach ($rows as $row)
            <div class="field span-2">
                <label for="{{ $row['name'] }}">{{ $row['label'] }}</label>
                <input type="text" id="{{ $row['name'] }}" name="{{ $row['name'] }}" value="{{ old($row['name'], $row['value']) }}" required>
                <div class="hint">
                    @if ($row['source'] === 'default')
                        <span class="badge badge-pending">default, owner to confirm</span>
                    @else
                        <span class="badge badge-active">set by you</span>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="field span-3">
            <label for="key_features">Key features on the front page (one per line: Title | short text)</label>
            <textarea id="key_features" name="key_features" style="min-height:220px">{{ old('key_features', $featureText) }}</textarea>
            <div class="hint">Leave empty to use the built-in list. Edit this text so that it describes what is live in your product today.</div>
        </div>
    </div>

    <button class="btn btn-primary" type="submit">Save settings</button>
</form>
@endsection
ST_EOF, 'Page: platform settings (trial days, referral %, discount, address pattern, key features)');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far (pages, CSS and JS written).');
}

/* ===================== END OF PART 4b of 6 - continue with part 5 ===================== */

/* ====================================================================== */
/* PART 5 of 6 - seed data, seeders and the Dahiinn:install command        */
/* (Dahiinn P1.S1)                                                         */
/* Reference data: 31 language rows (30 languages), countries, time zones, */
/* 4 plans. Demo skeleton: 1 partner network, 4 hotel accounts (2 chains,  */
/* 2 independent), 8 properties, 14 demo logins (12 key + 2 owners).       */
/* Every number here is a DEFAULT, owner to confirm.                       */
/* ====================================================================== */

/* Adds the Dahiinn lines to .gitignore once (credentials file and tools folder must never be committed). */
function dah_update_gitignore(): void
{
    $file = dah_dir() . DS . '.gitignore';
    $c = is_file($file) ? (string) file_get_contents($file) : '';
    $add = [];
    foreach (['CREDENTIALS_P*_S*.txt', '_dahiinn_tools/'] as $line) {
        if (strpos($c, $line) === false) {
            $add[] = $line;
        }
    }
    if ($add) {
        $c = rtrim($c, "\r\n") . "\n\n# Dahiinn\n" . implode("\n", $add) . "\n";
        file_put_contents($file, $c);
        dah_ok('.gitignore updated (credentials file is never committed).');
    }
}

function dah_files_seed(): void
{
    dah_head('Writing seed data, seeders and the Dahiinn:install command');

    /* ---------------------------------------------------------------- */
    /* SeedData: plain arrays only                                       */
    /* ---------------------------------------------------------------- */
    dah_put('app/Support/SeedData.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * Seed values as plain arrays. EVERY country value is a starting point, marked "(verify)" in the product:
 * tax rates, e-invoicing status, emergency numbers and week start must be confirmed with a local expert.
 */
class SeedData
{
    /** code, English name, native name, direction */
    public static function languages(): array
    {
        return [
            ['en', 'English', 'English', 'ltr'],
            ['ar', 'Arabic', 'العربية', 'rtl'],
            ['ur', 'Urdu', 'اردو', 'rtl'],
            ['hi', 'Hindi', 'हिन्दी', 'ltr'],
            ['bn', 'Bengali', 'বাংলা', 'ltr'],
            ['pa', 'Punjabi (Gurmukhi)', 'ਪੰਜਾਬੀ', 'ltr'],
            ['pa-Arab', 'Punjabi (Shahmukhi)', 'پنجابی', 'rtl'],
            ['fa', 'Persian', 'فارسی', 'rtl'],
            ['ps', 'Pashto', 'پښتو', 'rtl'],
            ['tr', 'Turkish', 'Türkçe', 'ltr'],
            ['fr', 'French', 'Français', 'ltr'],
            ['de', 'German', 'Deutsch', 'ltr'],
            ['es', 'Spanish', 'Español', 'ltr'],
            ['pt', 'Portuguese', 'Português', 'ltr'],
            ['it', 'Italian', 'Italiano', 'ltr'],
            ['ru', 'Russian', 'Русский', 'ltr'],
            ['zh', 'Chinese (Simplified)', '简体中文', 'ltr'],
            ['ja', 'Japanese', '日本語', 'ltr'],
            ['ko', 'Korean', '한국어', 'ltr'],
            ['id', 'Indonesian', 'Bahasa Indonesia', 'ltr'],
            ['ms', 'Malay', 'Bahasa Melayu', 'ltr'],
            ['th', 'Thai', 'ไทย', 'ltr'],
            ['vi', 'Vietnamese', 'Tiếng Việt', 'ltr'],
            ['nl', 'Dutch', 'Nederlands', 'ltr'],
            ['pl', 'Polish', 'Polski', 'ltr'],
            ['sv', 'Swedish', 'Svenska', 'ltr'],
            ['el', 'Greek', 'Ελληνικά', 'ltr'],
            ['he', 'Hebrew', 'עברית', 'rtl'],
            ['sw', 'Swahili', 'Kiswahili', 'ltr'],
            ['ta', 'Tamil', 'தமிழ்', 'ltr'],
            ['fil', 'Filipino', 'Filipino', 'ltr'],
        ];
    }

    /**
     * code, name, currency, default time zone, phone prefix, date format, week start (0 Sun ... 6 Sat),
     * languages, tax label, standard tax rate %, e-invoice status, police, ambulance, fire
     */
    private static function countryRows(): array
    {
        return [
            ['PK', 'Pakistan', 'PKR', 'Asia/Karachi', '+92', 'd/m/Y', 1, 'ur,en,pa', 'Sales tax', 18, 'placeholder', '15', '1122', '16'],
            ['IN', 'India', 'INR', 'Asia/Kolkata', '+91', 'd/m/Y', 0, 'hi,en,bn,ta', 'GST', 18, 'placeholder', '100', '102', '101'],
            ['BD', 'Bangladesh', 'BDT', 'Asia/Dhaka', '+880', 'd/m/Y', 0, 'bn,en', 'VAT', 15, 'none', '999', '999', '999'],
            ['LK', 'Sri Lanka', 'LKR', 'Asia/Colombo', '+94', 'd/m/Y', 1, 'en,ta', 'VAT', 18, 'none', '119', '1990', '110'],
            ['NP', 'Nepal', 'NPR', 'Asia/Kathmandu', '+977', 'd/m/Y', 0, 'en,hi', 'VAT', 13, 'none', '100', '102', '101'],
            ['AE', 'United Arab Emirates', 'AED', 'Asia/Dubai', '+971', 'd/m/Y', 1, 'ar,en', 'VAT', 5, 'placeholder', '999', '998', '997'],
            ['SA', 'Saudi Arabia', 'SAR', 'Asia/Riyadh', '+966', 'd/m/Y', 0, 'ar,en', 'VAT', 15, 'clearance', '999', '997', '998'],
            ['QA', 'Qatar', 'QAR', 'Asia/Qatar', '+974', 'd/m/Y', 0, 'ar,en', 'No VAT yet', 0, 'none', '999', '999', '999'],
            ['KW', 'Kuwait', 'KWD', 'Asia/Kuwait', '+965', 'd/m/Y', 0, 'ar,en', 'No VAT yet', 0, 'none', '112', '112', '112'],
            ['OM', 'Oman', 'OMR', 'Asia/Muscat', '+968', 'd/m/Y', 0, 'ar,en', 'VAT', 5, 'none', '9999', '9999', '9999'],
            ['BH', 'Bahrain', 'BHD', 'Asia/Bahrain', '+973', 'd/m/Y', 0, 'ar,en', 'VAT', 10, 'none', '999', '999', '999'],
            ['JO', 'Jordan', 'JOD', 'Asia/Amman', '+962', 'd/m/Y', 0, 'ar,en', 'General sales tax', 16, 'placeholder', '911', '911', '911'],
            ['LB', 'Lebanon', 'LBP', 'Asia/Beirut', '+961', 'd/m/Y', 1, 'ar,fr,en', 'VAT', 11, 'none', '112', '140', '175'],
            ['IQ', 'Iraq', 'IQD', 'Asia/Baghdad', '+964', 'd/m/Y', 0, 'ar', 'No VAT', 0, 'none', '104', '122', '115'],
            ['IR', 'Iran', 'IRR', 'Asia/Tehran', '+98', 'Y/m/d', 6, 'fa', 'VAT', 10, 'placeholder', '110', '115', '125'],
            ['EG', 'Egypt', 'EGP', 'Africa/Cairo', '+20', 'd/m/Y', 6, 'ar,en', 'VAT', 14, 'clearance', '122', '123', '180'],
            ['MA', 'Morocco', 'MAD', 'Africa/Casablanca', '+212', 'd/m/Y', 1, 'ar,fr', 'VAT', 20, 'none', '19', '15', '15'],
            ['TN', 'Tunisia', 'TND', 'Africa/Tunis', '+216', 'd/m/Y', 1, 'ar,fr', 'VAT', 19, 'none', '197', '190', '198'],
            ['DZ', 'Algeria', 'DZD', 'Africa/Algiers', '+213', 'd/m/Y', 0, 'ar,fr', 'VAT', 19, 'none', '17', '14', '14'],
            ['TR', 'Turkey', 'TRY', 'Europe/Istanbul', '+90', 'd.m.Y', 1, 'tr,en', 'VAT', 20, 'clearance', '155', '112', '110'],
            ['GB', 'United Kingdom', 'GBP', 'Europe/London', '+44', 'd/m/Y', 1, 'en', 'VAT', 20, 'none', '999', '999', '999'],
            ['IE', 'Ireland', 'EUR', 'Europe/Dublin', '+353', 'd/m/Y', 1, 'en', 'VAT (hospitality rate differs)', 23, 'none', '112', '112', '112'],
            ['FR', 'France', 'EUR', 'Europe/Paris', '+33', 'd/m/Y', 1, 'fr', 'TVA', 20, 'placeholder', '17', '15', '18'],
            ['DE', 'Germany', 'EUR', 'Europe/Berlin', '+49', 'd.m.Y', 1, 'de', 'MwSt', 19, 'placeholder', '110', '112', '112'],
            ['ES', 'Spain', 'EUR', 'Europe/Madrid', '+34', 'd/m/Y', 1, 'es', 'IVA', 21, 'placeholder', '112', '112', '112'],
            ['IT', 'Italy', 'EUR', 'Europe/Rome', '+39', 'd/m/Y', 1, 'it', 'IVA', 22, 'clearance', '112', '118', '115'],
            ['NL', 'Netherlands', 'EUR', 'Europe/Amsterdam', '+31', 'd-m-Y', 1, 'nl', 'BTW', 21, 'none', '112', '112', '112'],
            ['PT', 'Portugal', 'EUR', 'Europe/Lisbon', '+351', 'd/m/Y', 1, 'pt', 'IVA', 23, 'placeholder', '112', '112', '112'],
            ['CH', 'Switzerland', 'CHF', 'Europe/Zurich', '+41', 'd.m.Y', 1, 'de,fr,it', 'VAT', 8.1, 'none', '117', '144', '118'],
            ['SE', 'Sweden', 'SEK', 'Europe/Stockholm', '+46', 'Y-m-d', 1, 'sv,en', 'Moms', 25, 'none', '112', '112', '112'],
            ['PL', 'Poland', 'PLN', 'Europe/Warsaw', '+48', 'd.m.Y', 1, 'pl', 'VAT', 23, 'placeholder', '997', '999', '998'],
            ['GR', 'Greece', 'EUR', 'Europe/Athens', '+30', 'd/m/Y', 1, 'el,en', 'VAT', 24, 'placeholder', '100', '166', '199'],
            ['RU', 'Russia', 'RUB', 'Europe/Moscow', '+7', 'd.m.Y', 1, 'ru', 'VAT', 20, 'none', '102', '103', '101'],
            ['US', 'United States', 'USD', 'America/New_York', '+1', 'm/d/Y', 0, 'en,es', 'Sales tax (varies by state)', 0, 'none', '911', '911', '911'],
            ['CA', 'Canada', 'CAD', 'America/Toronto', '+1', 'Y-m-d', 0, 'en,fr', 'GST/HST', 5, 'none', '911', '911', '911'],
            ['MX', 'Mexico', 'MXN', 'America/Mexico_City', '+52', 'd/m/Y', 0, 'es', 'IVA', 16, 'clearance', '911', '911', '911'],
            ['BR', 'Brazil', 'BRL', 'America/Sao_Paulo', '+55', 'd/m/Y', 0, 'pt', 'Municipal service tax (varies)', 0, 'clearance', '190', '192', '193'],
            ['CN', 'China', 'CNY', 'Asia/Shanghai', '+86', 'Y/m/d', 1, 'zh', 'VAT', 6, 'placeholder', '110', '120', '119'],
            ['JP', 'Japan', 'JPY', 'Asia/Tokyo', '+81', 'Y/m/d', 0, 'ja,en', 'Consumption tax', 10, 'none', '110', '119', '119'],
            ['KR', 'South Korea', 'KRW', 'Asia/Seoul', '+82', 'Y/m/d', 0, 'ko', 'VAT', 10, 'placeholder', '112', '119', '119'],
            ['SG', 'Singapore', 'SGD', 'Asia/Singapore', '+65', 'd/m/Y', 1, 'en,zh,ms,ta', 'GST', 9, 'placeholder', '999', '995', '995'],
            ['MY', 'Malaysia', 'MYR', 'Asia/Kuala_Lumpur', '+60', 'd/m/Y', 1, 'ms,en', 'Sales and service tax', 8, 'placeholder', '999', '999', '994'],
            ['ID', 'Indonesia', 'IDR', 'Asia/Jakarta', '+62', 'd/m/Y', 1, 'id,en', 'VAT', 11, 'placeholder', '110', '118', '113'],
            ['TH', 'Thailand', 'THB', 'Asia/Bangkok', '+66', 'd/m/Y', 0, 'th,en', 'VAT', 7, 'placeholder', '191', '1669', '199'],
            ['VN', 'Vietnam', 'VND', 'Asia/Ho_Chi_Minh', '+84', 'd/m/Y', 1, 'vi,en', 'VAT', 10, 'placeholder', '113', '115', '114'],
            ['PH', 'Philippines', 'PHP', 'Asia/Manila', '+63', 'm/d/Y', 0, 'fil,en', 'VAT', 12, 'none', '911', '911', '911'],
            ['AU', 'Australia', 'AUD', 'Australia/Sydney', '+61', 'd/m/Y', 1, 'en', 'GST', 10, 'none', '000', '000', '000'],
            ['KE', 'Kenya', 'KES', 'Africa/Nairobi', '+254', 'd/m/Y', 1, 'sw,en', 'VAT', 16, 'placeholder', '999', '999', '999'],
        ];
    }

    private static function extraZones(string $code, string $default): array
    {
        return match ($code) {
            'US' => ['America/New_York', 'America/Chicago', 'America/Denver', 'America/Los_Angeles'],
            'CA' => ['America/Toronto', 'America/Winnipeg', 'America/Edmonton', 'America/Vancouver'],
            'BR' => ['America/Sao_Paulo', 'America/Manaus'],
            'AU' => ['Australia/Sydney', 'Australia/Perth', 'Australia/Adelaide'],
            'RU' => ['Europe/Moscow', 'Asia/Yekaterinburg', 'Asia/Vladivostok'],
            'MX' => ['America/Mexico_City', 'America/Tijuana'],
            'ID' => ['Asia/Jakarta', 'Asia/Makassar'],
            default => [$default],
        };
    }

    /** @return array<int,array<string,mixed>> */
    public static function countries(): array
    {
        $out = [];
        foreach (self::countryRows() as $r) {
            [$code, $name, $cur, $tz, $phone, $date, $week, $langs, $taxLabel, $rate, $einv, $pol, $amb, $fire] = $r;
            $note = null;
            if ($einv === 'clearance') {
                $note = 'Invoices may have to be cleared or reported to the tax authority (verify the current rules). Dahiinn keeps a placeholder until confirmed.';
            } elseif ($einv === 'placeholder') {
                $note = 'A national e-invoicing scheme exists or is planned (verify). Dahiinn keeps a placeholder until the exact rules are confirmed.';
            }
            $methods = ['cash', 'card', 'bank_transfer'];
            if (in_array($code, ['PK', 'IN', 'BD', 'LK', 'NP', 'ID', 'PH', 'KE', 'TH', 'VN', 'MY', 'SG', 'CN'], true)) {
                $methods[] = 'mobile_wallet';
            }
            $out[] = [
                'code' => $code,
                'name' => $name,
                'currency_code' => $cur,
                'default_timezone' => $tz,
                'timezones' => self::extraZones($code, $tz),
                'languages' => explode(',', $langs),
                'phone_prefix' => $phone,
                'date_format' => $date,
                'week_start' => $week,
                'tax_defaults' => ['label' => $taxLabel, 'standard_rate' => $rate, 'note' => 'Starting point only (verify with a local accountant).'],
                'emergency_numbers' => ['police' => $pol, 'ambulance' => $amb, 'fire' => $fire],
                'payment_defaults' => ['methods' => $methods],
                'einvoice_status' => $einv,
                'einvoice_note' => $note,
            ];
        }
        return $out;
    }

    /** Four public plans. Prices are placeholders: "default, owner to confirm". Amounts are in USD cents. */
    public static function plans(): array
    {
        return [
            [
                'code' => 'starter', 'name' => 'Starter', 'sort_order' => 1,
                'description' => 'For one small hotel getting started.',
                'price_minor' => 4900, 'max_properties' => 1, 'max_rooms' => 40, 'max_users' => 10, 'max_channels' => 2,
                'highlights' => ['1 property, up to 40 rooms', 'Up to 10 staff users', 'Reservations, front desk and housekeeping', '2 channel connections'],
            ],
            [
                'code' => 'pro', 'name' => 'Pro', 'sort_order' => 2,
                'description' => 'For growing hotels and small groups.',
                'price_minor' => 12900, 'max_properties' => 3, 'max_rooms' => 150, 'max_users' => 40, 'max_channels' => 5,
                'highlights' => ['Up to 3 properties, 150 rooms', 'Up to 40 staff users', 'Restaurant, stores and purchasing', '5 channel connections'],
            ],
            [
                'code' => 'business', 'name' => 'Business', 'sort_order' => 3,
                'description' => 'For chains and busy resorts.',
                'price_minor' => 29900, 'max_properties' => 10, 'max_rooms' => 600, 'max_users' => 150, 'max_channels' => 10,
                'highlights' => ['Up to 10 properties, 600 rooms', 'Up to 150 staff users', 'Accounting, payroll and group reports', '10 channel connections'],
            ],
            [
                'code' => 'enterprise', 'name' => 'Enterprise', 'sort_order' => 4,
                'description' => 'For large chains. No limits on properties, rooms or users.',
                'price_minor' => 79900, 'max_properties' => null, 'max_rooms' => null, 'max_users' => null, 'max_channels' => null,
                'highlights' => ['Unlimited properties, rooms and users', 'Unlimited channel connections', 'Priority support', 'Custom onboarding'],
            ],
        ];
    }
}
ST_EOF, 'Seed data: 31 language rows, countries (all marked verify), 4 plans');

    /* ---------------------------------------------------------------- */
    /* ReferenceSeeder                                                   */
    /* ---------------------------------------------------------------- */
    dah_put('app/Services/ReferenceSeeder.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\Plan;
use App\Support\SeedData;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

/**
 * Loads languages, countries, time zones and the four plans. Safe to run again:
 * rows that exist are never changed (owner edits to plans survive a re-run).
 */
class ReferenceSeeder
{
    /** @return array<string,int> how many NEW rows were added per table */
    public function run(): array
    {
        $now = now()->utc()->format('Y-m-d H:i:s');
        $added = ['languages' => 0, 'countries' => 0, 'timezones' => 0, 'plans' => 0];

        foreach (SeedData::languages() as $i => [$code, $name, $native, $dir]) {
            $added['languages'] += DB::table('languages')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'native_name' => $native, 'direction' => $dir,
                'is_enabled' => true, 'needs_review' => true, 'sort_order' => $i + 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (SeedData::countries() as $c) {
            $added['countries'] += DB::table('countries')->insertOrIgnore([
                'code' => $c['code'],
                'name' => $c['name'],
                'currency_code' => $c['currency_code'],
                'default_timezone' => $c['default_timezone'],
                'timezones' => json_encode($c['timezones']),
                'languages' => json_encode($c['languages']),
                'phone_prefix' => $c['phone_prefix'],
                'date_format' => $c['date_format'],
                'week_start' => $c['week_start'],
                'tax_defaults' => json_encode($c['tax_defaults']),
                'emergency_numbers' => json_encode($c['emergency_numbers']),
                'payment_defaults' => json_encode($c['payment_defaults']),
                'einvoice_status' => $c['einvoice_status'],
                'einvoice_note' => $c['einvoice_note'],
                'verify_required' => true,
                'last_reviewed_on' => null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $rows = [];
        foreach (DateTimeZone::listIdentifiers() as $name) {
            $region = strpos($name, '/') !== false ? substr($name, 0, strpos($name, '/')) : 'Other';
            $rows[] = ['name' => $name, 'region' => $region, 'label' => str_replace('_', ' ', $name)];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            $added['timezones'] += DB::table('timezones')->insertOrIgnore($chunk);
        }

        foreach (SeedData::plans() as $p) {
            if (Plan::withTrashed()->where('code', $p['code'])->exists()) {
                continue;
            }
            Plan::create([
                'code' => $p['code'],
                'name' => $p['name'],
                'description' => $p['description'],
                'price_minor' => $p['price_minor'],
                'currency_code' => 'USD',
                'billing_period' => 'monthly',
                'trial_days' => null,
                'max_properties' => $p['max_properties'],
                'max_rooms' => $p['max_rooms'],
                'max_users' => $p['max_users'],
                'max_channels' => $p['max_channels'],
                'features' => ['highlights' => $p['highlights']],
                'sort_order' => $p['sort_order'],
                'is_active' => true,
                'is_public' => true,
                'is_default_value' => true,
            ]);
            $added['plans']++;
        }

        return $added;
    }
}
ST_EOF, 'Seeder: languages, countries, time zones, plans (never overwrites)');

    /* ---------------------------------------------------------------- */
    /* DemoSeeder                                                        */
    /* ---------------------------------------------------------------- */
    dah_put('app/Services/DemoSeeder.php', <<<'ST_EOF'
<?php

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
ST_EOF, 'Seeder: platform owners and the demo skeleton (networks, chains, hotels, users)');

    /* ---------------------------------------------------------------- */
    /* DatabaseSeeder                                                    */
    /* ---------------------------------------------------------------- */
    dah_put('database/seeders/DatabaseSeeder.php', <<<'ST_EOF'
<?php

namespace Database\Seeders;

use App\Services\ReferenceSeeder;
use Illuminate\Database\Seeder;

/** `php artisan db:seed` loads the reference data only. The demo data and the owners come from Dahiinn:install. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(ReferenceSeeder::class)->run();
    }
}
ST_EOF, 'Seeder: database seeder (reference data)');

    /* ---------------------------------------------------------------- */
    /* Dahiinn:install                                                   */
    /* ---------------------------------------------------------------- */
    dah_put('app/Console/Commands/DahiinnInstall.php', <<<'ST_EOF'
<?php

namespace App\Console\Commands;

use App\Services\DemoSeeder;
use App\Services\ReferenceSeeder;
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

    protected $description = 'Dahiinn: loads reference data, creates the platform owners and the demo skeleton (never overwrites users).';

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

            $this->writeCredentials($created);
            $this->printLogins($created, !$this->option('no-demo'));
            return self::SUCCESS;
        });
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

        foreach (['users', 'languages', 'countries', 'timezones', 'plans', 'partner_networks', 'hotel_accounts', 'regions', 'properties', 'outlets', 'departments', 'stores', 'user_property_access', 'subscriptions', 'settings', 'audit_logs', 'domain_events', 'dahiinn_meta'] as $t) {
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

        $routes = ['public.home', 'public.register', 'login', 'logout', 'home', 'property.switch', 'properties.index', 'properties.store', 'platform.dashboard', 'platform.accounts.index', 'platform.plans.index', 'platform.users.index', 'platform.activity', 'platform.settings'];
        foreach ($routes as $r) {
            $say(Route::has($r), 'route ' . $r);
        }

        $views = ['layouts.public', 'layouts.app', 'public.home', 'public.register', 'auth.login', 'app.home', 'properties.index', 'properties.form', 'platform.dashboard', 'platform.accounts.index', 'platform.plans.index', 'platform.users.index', 'platform.activity.index', 'platform.settings.index'];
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
ST_EOF, 'Command: Dahiinn:install (reference data, owners, demo skeleton, --check)');

    dah_update_gitignore();
    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far (seed data and install command written).');
}

/* ===================== END OF PART 5 of 6 - continue with part 5b ===================== */

/* ====================================================================== */
/* PART 5b of 6 - the self-test command Dahiinn:selftest (Dahiinn P1.S1)   */
/* Proves the isolation rules on the demo data. Every check that writes    */
/* runs inside a database transaction that is rolled back, so the demo      */
/* data is left exactly as it was.                                          */
/* ====================================================================== */

function dah_files_selftest(): void
{
    dah_head('Writing the self-test command');

    dah_put('app/Console/Commands/DahiinnSelftest.php', <<<'ST_EOF'
<?php

namespace App\Console\Commands;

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
use App\Services\AuditService;
use App\Services\PlanLimitService;
use App\Services\SettingsResolver;
use App\Services\StatusService;
use App\Support\Money;
use App\Support\Shell;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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

    protected $description = 'Dahiinn: proves tenant isolation, the property switcher, rank rules, plan limits, settings locks and the audit chain.';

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
    }
}
ST_EOF, 'Command: Dahiinn:selftest (isolation, switcher, rank rule, limits, settings locks, audit chain, pages)');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far (self-test written).');
}

/* ===================== END OF PART 5b of 6 - continue with part 6 ===================== */

/* ====================================================================== */
/* PART 6 of 6 - main program flow, manifest, final report (Dahiinn P1.S1) */
/*                                                                         */
/* Join the parts in this order into ONE file (Windows, in the folder that  */
/* holds the part files):                                                  */
/*   copy /b Dahiinn_P1_S1_001_LOCKED_part1of6.txt + ...part2of6.txt +      */
/*           ...part3of6.txt + ...part4of6.txt + ...part4bof6.txt +         */
/*           ...part5of6.txt + ...part5bof6.txt + ...part6of6.txt           */
/*           Dahiinn_P1_S1_001_LOCKED.php                                   */
/* The step-by-step command guide (file 002) shows the exact boxes.         */
/* ====================================================================== */

/* php -l on every generated PHP file BEFORE the database is touched. Returns the number of files with a syntax error. */
function dah_lint_generated(string $dir): int
{
    $bad = 0;
    $n = 0;
    $php = dah_q(PHP_BINARY);
    foreach (dah_collect_generated($dir) as $f) {
        if (substr($f, -4) !== '.php' || substr($f, -10) === '.blade.php') {
            continue;
        }
        $n++;
        [$c, $out] = dah_capture($php . ' -l ' . dah_q($f));
        if ($c !== 0) {
            $bad++;
            dah_say('  [FAIL] syntax: ' . dah_rel($dir, $f));
            dah_say('         ' . str_replace("\n", "\n         ", $out));
        }
    }
    if ($bad === 0) {
        dah_ok('Syntax check: ' . $n . ' PHP files are clean.');
    }
    return $bad;
}

/* Writes the manifest of everything this run generated (locked ID, path, purpose). Returns the file path. */
function dah_write_manifest(string $dir): string
{
    $path = $dir . DS . 'Dahiinn_P1_S1_003_LOCKED.txt';
    $lines = [
        'Dahiinn P1.S1 ID-0003 LOCKED ' . DAH_REVISION . ' - manifest of generated files',
        'Version ' . DAH_VERSION . ', written (UTC) ' . gmdate('Y-m-d H:i:s'),
        'ID-0001  ' . DAH_INSTALLER_FILE . '  -  the installer itself',
        '',
    ];
    foreach ($GLOBALS['DAH']['manifest'] as $m) {
        $lines[] = $m['id'] . '  ' . $m['path'] . '  -  ' . $m['purpose'];
    }
    $lines[] = '';
    $lines[] = count($GLOBALS['DAH']['manifest']) . ' generated files.';
    file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL);
    return $path;
}

/* Runs one artisan command in the project folder. Returns the exit code. */
function dah_artisan(string $args): int
{
    return dah_exec(dah_q(PHP_BINARY) . ' artisan ' . $args, dah_dir());
}

function dah_main(array $argv): int
{
    $o = dah_parse_args($argv);
    $GLOBALS['DAH']['opt'] = $o;

    if ($o['help']) {
        dah_usage();
        return 0;
    }

    $dir = dah_dir();

    dah_say();
    dah_say('==============================================================');
    dah_say(' DAHIINN installer  -  Phase ' . DAH_PHASE . ', Sub-phase ' . DAH_SUB . '  (version ' . DAH_VERSION . ', ' . DAH_REVISION . ')');
    dah_say('==============================================================');
    dah_say('  Project folder : ' . $dir);
    dah_say('  Database       : ' . $o['db-name'] . ' on ' . $o['db-host'] . ':' . $o['db-port']);

    /* ---------------- --check only ---------------- */
    if ($o['check']) {
        return dah_run_check($dir);
    }

    /* ---------------- 1. environment, folder, database ---------------- */
    dah_check_environment();
    dah_prepare_dir($dir);

    $pdo = null;
    if (!$o['files-only']) {
        dah_head('MySQL database');
        $pdo = dah_db_create($o);
    }
    dah_guard_version($dir, $pdo);

    /* ---------------- 2. Laravel and packages ---------------- */
    $composer = '';
    if (!$o['files-only']) {
        $composer = dah_find_composer($dir);
        dah_create_project($composer, $dir);
        dah_install_packages($composer, $dir);

        if ($o['laravel']) {
            dah_head('Done (--laravel)');
            dah_ok('The Laravel skeleton and the extra packages are ready. Run the installer again without --laravel to continue.');
            return 0;
        }
    }

    /* ---------------- 3. .env ---------------- */
    $envFile = $dir . DS . '.env';
    if (!$o['files-only'] && is_file($envFile)) {
        dah_head('Configuring .env');
        dah_env_set($envFile, 'APP_NAME', 'Dahiinn');
        dah_env_set($envFile, 'APP_URL', 'http://dahiinn.test');
        dah_env_set($envFile, 'DB_CONNECTION', 'mysql');
        dah_env_set($envFile, 'DB_HOST', (string) $o['db-host']);
        dah_env_set($envFile, 'DB_PORT', (string) $o['db-port']);
        dah_env_set($envFile, 'DB_DATABASE', (string) $o['db-name']);
        dah_env_set($envFile, 'DB_USERNAME', (string) $o['db-user']);
        dah_env_set($envFile, 'DB_PASSWORD', (string) $o['db-pass']);
        dah_env_set($envFile, 'SESSION_DRIVER', 'database');
        dah_env_set($envFile, 'CACHE_STORE', 'database');
        dah_env_set($envFile, 'QUEUE_CONNECTION', 'sync');
        if ((string) $o['anthropic-key'] !== '') {
            dah_env_set($envFile, 'ANTHROPIC_API_KEY', (string) $o['anthropic-key']);
        }
        if (strpos((string) file_get_contents($envFile), 'ANTHROPIC_MODEL=') === false) {
            dah_env_set($envFile, 'ANTHROPIC_MODEL', 'claude-sonnet-5-5');
        }
        dah_ok('.env now points to database ' . $o['db-name'] . '.');
    }

    /* ---------------- 4. application files ---------------- */
    dah_files_migrations();
    dah_files_core();
    dah_files_web_php();
    dah_files_web_views();
    dah_files_seed();
    dah_files_selftest();

    $manifest = dah_write_manifest($dir);
    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files written. Manifest: ' . dah_rel($dir, $manifest));

    if ($o['files-only']) {
        dah_head('Done (--files-only)');
        dah_ok('The application files were written. No Composer, database or migration step was run.');
        return 0;
    }

    /* ---------------- 5. syntax check before touching the database ---------------- */
    dah_head('Checking the written code');
    if (dah_lint_generated($dir) > 0) {
        dah_fail('Some generated files have a syntax error (listed above). Nothing was written to the database. Paste this screen to me and I will send the corrected file.');
    }
    foreach (['config:clear', 'route:clear', 'view:clear'] as $cmd) {
        dah_artisan($cmd . ' --ansi');
    }

    /* ---------------- 6. migrations ---------------- */
    dah_head('Database tables (migrations)');
    $code = dah_artisan('migrate --force');
    if ($code !== 0) {
        dah_fail('The migrations stopped with an error (exit code ' . $code . '). Read the message above. Your data is safe: every migration checks before it creates. Paste this screen to me.');
    }
    dah_ok('All tables are in place.');

    /* ---------------- 7. reference data, owners, demo ---------------- */
    dah_head('Reference data, platform owners and demo data');
    $args = 'Dahiinn:install';
    if ($o['no-demo']) {
        $args .= ' --no-demo';
    }
    if ($o['random-passwords']) {
        $args .= ' --random-passwords';
    }
    $code = dah_artisan($args);
    if ($code !== 0) {
        dah_fail('Dahiinn:install stopped with an error (exit code ' . $code . '). Read the message above and paste this screen to me.');
    }

    /* ---------------- 8. version markers ---------------- */
    dah_head('Version markers');
    dah_marker_write($dir);
    if ($pdo) {
        dah_db_marker_write($pdo);
    }
    dah_ok('Version ' . DAH_VERSION . ' recorded in storage/app/Dahiinn_version.json and in the database.');
    dah_update_gitignore();

    /* ---------------- 9. checks ---------------- */
    dah_head('Install check');
    $checkCode = dah_artisan('Dahiinn:install --check');

    dah_head('Full code check (syntax, routes, views)');
    $codeCheck = dah_run_check($dir);

    dah_head('Self-test (isolation, switcher, rank rule, plan limits, settings locks, audit chain, pages)');
    $selftestCode = dah_artisan('Dahiinn:selftest');

    /* ---------------- 10. final report ---------------- */
    dah_say();
    dah_say('==============================================================');
    dah_say(' DAHIINN P1.S1 - FINAL REPORT');
    dah_say('==============================================================');
    dah_say('  Install check : ' . ($checkCode === 0 ? 'PASS' : 'PROBLEMS (see above)'));
    dah_say('  Code check    : ' . ($codeCheck === 0 ? 'PASS' : 'PROBLEMS (see above)'));
    dah_say('  Self-test     : ' . ($selftestCode === 0 ? 'ALL PASSED' : 'FAILURES (see the list above)'));
    dah_say('  Files written : ' . count($GLOBALS['DAH']['manifest']) . '  (list: ' . dah_rel($dir, $manifest) . ')');
    dah_say();
    dah_say('  Open the site:');
    dah_say('    - Laragon with auto virtual hosts:  http://dahiinn.test');
    dah_say('    - or in this folder run  php artisan serve  and open  http://127.0.0.1:8000');
    dah_say('  Sign in at  /login . The platform owner goes to the console at /platform .');
    dah_say('  The key logins (User ID and password) were printed above and saved in CREDENTIALS_P1_S1.txt');
    dah_say('  (that file is private and ignored by git).');
    dah_say();
    dah_say('  Next sub-phase: 1.2 (sign-in history, forced password change, roles and permissions).');
    dah_say('==============================================================');

    return ($checkCode === 0 && $codeCheck === 0 && $selftestCode === 0) ? 0 : 1;
}

exit(dah_main($argv));

/* ===================== END OF PART 6 of 6 - the installer is complete ===================== */
