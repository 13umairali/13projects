<?php
/**
 * Dahiinn P1.S3 ID-0001 LOCKED R8
 *
 * DAHIINN - Hotel Management SaaS
 * Installer for Phase 1, Sub-phase 1.3 (Locked screen shell: Home grid of module tiles, Settings tree with presets and
 * head-office locks, system options, dark/light theme, 30 languages with right-to-left, time zones and formats,
 * help assistant). An UPGRADE of sub-phase 1.2.
 * Locked file name : Dahiinn_P1_S3_001_LOCKED.php   (assembled from 3 numbered parts)
 * Revision         : R8
 *
 * Run it from the Laragon Terminal, inside C:\Laragon\www\DahiInn :
 *     php Dahiinn_P1_S3_001_LOCKED.php
 *
 * PART MAP (the three parts are joined in order into ONE php file):
 *   part 1 : header, options, helpers, version markers, file writer (with automatic backup), --check,
 *            then the foundation files: migration, catalogue, presets, options, texts, services, middleware (THIS PART)
 *   part 2 : controllers, routes, pages (Blade views), CSS, JavaScript
 *   part 3 : artisan commands (Dahiinn:install, Dahiinn:selftest), main program flow, final report
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    echo "Please run this file from a terminal:  php Dahiinn_P1_S3_001_LOCKED.php\n";
    exit(1);
}

date_default_timezone_set('UTC');

const DS = DIRECTORY_SEPARATOR;
const DAH_PRODUCT = 'Dahiinn';
const DAH_PHASE = 1;
const DAH_SUB = 3;
const DAH_VERSION = '1.3';
const DAH_REVISION = 'R8';
const DAH_INSTALLER_FILE = 'Dahiinn_P1_S3_001_LOCKED.php';
const DAH_TAG = 'Dahiinn P1.S3';
const DAH_MANIFEST_FILE = 'Dahiinn_P1_S3_003_LOCKED.txt';

/* Shared state: options, counter for locked file IDs, list of generated files (for the manifest). */
$GLOBALS['DAH'] = [
    'opt' => [],
    'counter' => 3,      // ID-0001 is this installer, ID-0003 the manifest; generated files start at ID-0004
    'manifest' => [],
    'backup' => [],      // files of an earlier sub-phase that were replaced (copied first)
    'backup_dir' => null,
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

function dah_q(string $s): string
{
    return '"' . str_replace('"', '\\"', $s) . '"';
}

function dah_rel(string $base, string $path): string
{
    $base = rtrim($base, '\\/') . DS;
    return (strpos($path, $base) === 0) ? substr($path, strlen($base)) : $path;
}


function dah_usage(): void
{
    dah_say('Dahiinn installer - Phase ' . DAH_PHASE . ', Sub-phase ' . DAH_SUB . ' (version ' . DAH_VERSION . ', ' . DAH_REVISION . ')');
    dah_say();
    dah_say('Usage:  php ' . DAH_INSTALLER_FILE . ' [options]');
    dah_say('This installer UPGRADES a project that already runs sub-phase 1.2.');
    dah_say();
    dah_say('  --dir=PATH            project folder (default C:\\Laragon\\www\\DahiInn)');
    dah_say('  --db-name=NAME        database name (default: read from the project .env, else Dahiinn_v1)');
    dah_say('  --db-host=HOST        MySQL host (default: from .env, else 127.0.0.1)');
    dah_say('  --db-port=PORT        MySQL port (default: from .env, else 3306)');
    dah_say('  --db-user=USER        MySQL user (default: from .env, else root)');
    dah_say('  --db-pass=PASSWORD    MySQL password (default: from .env, else empty)');
    dah_say('  --random-passwords    random passwords for demo accounts that are created now');
    dah_say('  --no-demo             do not create missing demo data');
    dah_say('  --files-only          write the application files only (no database, no migrations)');
    dah_say('  --check               do not install: run php -l on every generated PHP file, list route names,');
    dah_say('                        view references and duplicate paths');
    dah_say('  --help                show this text');
}

/* Reads KEY=VALUE pairs from the project .env (only what the installer needs). */
function dah_read_env(string $dir): array
{
    $file = $dir . DS . '.env';
    $out = [];
    if (!is_file($file)) {
        return $out;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $v = trim($v);
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
            $v = substr($v, 1, -1);
        }
        $out[trim($k)] = $v;
    }
    return $out;
}

function dah_parse_args(array $argv): array
{
    $defaultDir = dah_is_windows() ? 'C:\\Laragon\\www\\DahiInn' : (getcwd() . DS . 'DahiInn');
    $o = [
        'dir' => $defaultDir,
        'db-name' => '',
        'db-host' => '',
        'db-port' => '',
        'db-user' => '',
        'db-pass' => null,
        'random-passwords' => false,
        'no-demo' => false,
        'files-only' => false,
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

    // Database settings: what you typed wins, then the project .env, then the Laragon defaults.
    $env = dah_read_env($o['dir']);
    $o['db-name'] = $o['db-name'] !== '' ? $o['db-name'] : ($env['DB_DATABASE'] ?? 'Dahiinn_v1');
    $o['db-host'] = $o['db-host'] !== '' ? $o['db-host'] : ($env['DB_HOST'] ?? '127.0.0.1');
    $o['db-port'] = $o['db-port'] !== '' ? $o['db-port'] : ($env['DB_PORT'] ?? '3306');
    $o['db-user'] = $o['db-user'] !== '' ? $o['db-user'] : ($env['DB_USERNAME'] ?? 'root');
    $o['db-pass'] = $o['db-pass'] !== null ? $o['db-pass'] : ($env['DB_PASSWORD'] ?? '');
    return $o;
}

/* Stops unless this folder is a Dahiinn project at version 1.2 or newer. */
function dah_require_project(string $dir): void
{
    if (!is_file($dir . DS . 'artisan')) {
        dah_fail('There is no Laravel project in ' . $dir . '. This installer upgrades sub-phase 1.2: run Dahiinn_P1_S2_001_LOCKED.php first.');
    }
    $m = dah_marker_read($dir);
    $v = $m['version'] ?? null;
    if ($v === null) {
        dah_fail('The project in ' . $dir . ' has no Dahiinn version marker (storage/app/Dahiinn_version.json). Run Dahiinn_P1_S1_001_LOCKED.php first.');
    }
    if (version_compare((string) $v, '1.2', '<')) {
        dah_fail('The project is at version ' . $v . '. This installer needs sub-phase 1.2 (run Dahiinn_P1_S2_001_LOCKED.php first).');
    }
    dah_ok('Project found: Dahiinn version ' . $v . ' in ' . $dir);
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
    if ($fileV !== null && version_compare((string) $fileV, DAH_VERSION, '=')) {
        dah_ok('The project is already at version ' . DAH_VERSION . '; the files are refreshed (nothing is lost).');
    } else {
        dah_ok('Upgrading from version ' . ($fileV ?? $dbV ?? 'unknown') . ' to ' . DAH_VERSION . '.');
    }
}

/* Copies a file that is about to be replaced into storage/app/Dahiinn_backup_<date>/ (once per run and file). */
function dah_backup(string $path, string $rel): void
{
    if (!is_file($path)) {
        return;
    }
    if ($GLOBALS['DAH']['backup_dir'] === null) {
        $GLOBALS['DAH']['backup_dir'] = dah_dir() . DS . 'storage' . DS . 'app' . DS . 'Dahiinn_backup_P1_S3_' . gmdate('Ymd_His');
    }
    $to = $GLOBALS['DAH']['backup_dir'] . DS . str_replace('/', DS, $rel);
    if (!is_dir(dirname($to)) && !@mkdir(dirname($to), 0777, true) && !is_dir(dirname($to))) {
        dah_fail('Could not create the backup folder ' . dirname($to));
    }
    if (!@copy($path, $to)) {
        dah_fail('Could not back up ' . $rel . '. Nothing was changed.');
    }
    $GLOBALS['DAH']['backup'][] = $rel;
}

/* ------------------------------------------------------------------ */
/* Writing application files (with locked IDs, backup and manifest)     */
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
    if (is_file($path)) {
        $old = (string) file_get_contents($path);
        // Same text apart from the locked ID line: nothing to back up.
        $strip = fn (string $t) => preg_replace('/Dahiinn P\d+\.S\d+ ID-\d{4} LOCKED R\d+/', '', $t);
        if ($strip($old) !== $strip($content)) {
            dah_backup($path, $rel);
        }
    }
    if (file_put_contents($path, $content) === false) {
        dah_fail('Could not write ' . $path);
    }

    $GLOBALS['DAH']['manifest'][] = ['id' => $id, 'path' => $rel, 'purpose' => $purpose];
    return $id;
}

/* ------------------------------------------------------------------ */
/* Running other programs and PC checks                                 */
/* ------------------------------------------------------------------ */

function dah_exec(string $cmd, ?string $cwd = null): int
{
    $p = @proc_open($cmd, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $cwd);
    if (!is_resource($p)) {
        return 127;
    }
    return proc_close($p);
}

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

function dah_db_connect(array $o, ?string $db = null): PDO
{
    $dsn = 'mysql:host=' . $o['db-host'] . ';port=' . $o['db-port'] . ($db !== null ? ';dbname=' . $db : '') . ';charset=utf8mb4';
    return new PDO($dsn, (string) $o['db-user'], (string) $o['db-pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
}

/* ------------------------------------------------------------------ */
/* Version markers (file + database)                                    */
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

/* ------------------------------------------------------------------ */
/* --check : php -l on every generated PHP file, routes, views          */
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


/* ====================================================================== */
/* PART 1 of 3 - (Dahiinn P1.S3) catalogue, presets, texts, services, middleware */
/* ====================================================================== */

function dah_files_core(): void
{
    dah_head('Writing catalogue, presets, texts, services and middleware');

    dah_put('database/migrations/2026_11_02_100100_create_dahiinn_ui_tables.php', <<<'ST_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-phase 1.3: screen texts in the database (editable, with a "needs human review" flag) and the person's own theme.
 * Every step checks first, so running it again is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('translations')) {
            Schema::create('translations', function (Blueprint $t) {
                $t->id();
                $t->string('locale', 10);
                $t->string('text_key', 150);
                $t->text('text_value');
                $t->boolean('needs_review')->default(true);   // machine-made starting text, a person should check it
                $t->timestamps();
                $t->unique(['locale', 'text_key']);
                $t->index('text_key');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'theme')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('theme', 10)->nullable();            // auto | light | dark; empty = the default of the hotel
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'theme')) {
            Schema::table('users', function (Blueprint $t) {
                $t->dropColumn('theme');
            });
        }
        Schema::dropIfExists('translations');
    }
};
ST_EOF, 'Migration: translations table (screen texts) and the theme choice of a person');

    dah_put('database/migrations/2026_11_05_100100_add_layout_to_users.php', <<<'ST_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-phase 1.3 (revision R3): the person's own choice of look, "tiles" (tile view) or "sidebar" (web view with a left menu).
 * The step checks first, so running it again is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'layout')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('layout', 10)->nullable();   // tiles | sidebar; empty = tiles
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'layout')) {
            Schema::table('users', function (Blueprint $t) {
                $t->dropColumn('layout');
            });
        }
    }
};
ST_EOF, 'Migration: the look (tile view or web view) a person has chosen');

    dah_put('config/dahiinn.php', <<<'ST_EOF'
<?php

/*
 | Dahiinn defaults. Every value here is "default, owner to confirm".
 | The real values live in the `settings` table (platform scope) and can be edited by the Platform Owner.
 | This file is only the fallback when no setting row exists.
 */
return [
    'product' => 'Dahiinn',
    'version' => '1.3',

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

    // Sign-in and password rules (sub-phase 1.2). They are still set here; a Settings screen for them is planned with the security work.
    'security' => [
        'password_min_length' => 10,
        'idle_minutes' => 30,              // signed out after this many minutes without a click
        'idle_minutes_remembered' => 480,  // the same, when "Keep me signed in" was ticked
        'max_failed_logins' => 10,         // wrong passwords in a row before a temporary lock
        'lock_minutes' => 15,
    ],

    // Help assistant (sub-phase 1.3). Put ANTHROPIC_API_KEY in the project .env to switch the AI answers on.
    // Without a key (or when the call fails) the built-in keyword help answers.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
    ],
];
ST_EOF, 'Config: defaults, sign-in rules, help assistant key and model (version 1.3)');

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
            'dahiinn.idle' => \App\Http\Middleware\IdleTimeout::class,
            'dahiinn.password' => \App\Http\Middleware\EnforcePasswordChange::class,
            'dahiinn.can' => \App\Http\Middleware\RequirePermission::class,
            'dahiinn.locale' => \App\Http\Middleware\ApplyLocale::class,
            'dahiinn.module' => \App\Http\Middleware\EnsureModuleAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
ST_EOF, 'Bootstrap: middleware aliases (adds locale and module guard)');

    dah_put('app/Support/Modules.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * Catalogue of the Home tiles (modules) and their sub-features (section 8 of the master prompt).
 * The Settings tree ticks sub-features; a tile shows on Home only when at least one of its sub-features is ticked,
 * the plan allows the module and the person's role may view it.
 *
 * Feature key = module key + "." + the label turned into a safe word (see fkey()).
 * 'phase' says in which sub-phase the real screens arrive (until then the sub-feature opens an honest placeholder page).
 * 'admin' modules are not in the tree: they follow permissions only.
 */
class Modules
{
    /** Sub-features that already have a real screen: feature key => route name. */
    public const BUILT = [
        'chain.properties' => 'properties.index',
        'chain.chain_settings' => 'settings.index',
        'chain.locked_settings' => 'settings.index',
        'access.users' => 'access.users.index',
        'access.roles_permissions' => 'access.roles.index',
        'access.sign_in_history' => 'access.history.index',
    ];

    public static function fkey(string $label): string
    {
        $k = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $label));
        return trim($k, '_');
    }

    public static function all(): array
    {
        return [
            'accounting' => ['label' => 'Accounting & Finance', 'phase' => '4.1', 'features' => ['Chart of Accounts', 'Ledger', 'Journal Vouchers', 'Receipts', 'Payments', 'Invoices', 'Credit Notes', 'Expenses', 'Supplier Bills', 'Bank & Cash Book', 'City Ledger', 'Tax', 'Profit & Loss', 'Income & Expenditure', 'Trial Balance', 'Balance Sheet', 'Cash Flow (1-year)', 'Cash Flow (3-year)', 'Budgets', 'Fixed Assets', 'Period Closing', 'Consolidation']],
            'banquets' => ['label' => 'Banquets & Events', 'phase' => '3.6', 'features' => ['Enquiries', 'Event Bookings', 'Halls', 'Packages', 'Event Orders', 'Event Billing']],
            'billing' => ['label' => 'Billing & Folio', 'phase' => '2.5', 'features' => ['Guest Folios', 'Split Windows', 'Payments', 'Invoices', 'Credit Notes', 'Deposits', 'Corporate/Agent Statements']],
            'channel' => ['label' => 'Channel Manager', 'phase' => '7.1', 'features' => ['Channels', 'Mapping', 'Rate & Availability Push', 'Channel Bookings', 'Sync Log']],
            'chain' => ['label' => 'Chain & Properties', 'phase' => '1.1', 'features' => ['Properties', 'Regions/Clusters', 'Chain Settings', 'Locked Settings', 'Transfers (stock/staff)', 'Chain Dashboard', 'Property Comparison']],
            'front_desk' => ['label' => 'Front Desk', 'phase' => '2.4', 'features' => ['Arrivals', 'Departures', 'In-House', 'Check-in', 'Check-out', 'Room Move', 'Walk-in', 'Night Audit', 'Shift Handover', 'Registration Cards']],
            'guests' => ['label' => 'Guests & CRM', 'phase' => '2.3', 'features' => ['Guest Register', 'Corporate Accounts', 'Agents', 'Blacklist/VIP', 'Preferences', 'Consents', 'Feedback & Reviews', 'Loyalty']],
            'housekeeping' => ['label' => 'Housekeeping & Laundry', 'phase' => '3.1', 'features' => ['Room Status Board', 'Task Assignment', 'Inspections', 'Lost & Found', 'Minibar', 'Laundry', 'Linen Stock']],
            'hr' => ['label' => 'HR & Recruitment', 'phase' => '5.1', 'features' => ['Job Advertisements', 'Applications', 'Interviews (online/physical)', 'Offers', 'Appointment Letters', 'Contracts', 'Staff Register', 'Attendance & Rosters', 'Leave', 'Payroll', 'Training', 'Appraisal', 'Disciplinary', 'Exit']],
            'inventory' => ['label' => 'Inventory & Stores', 'phase' => '3.2', 'features' => ['Items', 'Stores', 'Stock Balance', 'Receive', 'Issue', 'Transfer', 'Stock Count', 'Adjustments', 'Batches/Expiry', 'Reorder Alerts']],
            'kitchen' => ['label' => 'Kitchen & Restaurant', 'phase' => '3.4', 'features' => ['POS', 'Tables', 'Menu', 'Recipes & Costing', 'Kitchen Display', 'Room Service', 'Take-away & Delivery', 'Waste', 'Food Cost Report']],
            'maintenance' => ['label' => 'Maintenance & Assets', 'phase' => '5.4', 'features' => ['Work Orders', 'Preventive Schedule', 'Assets', 'Vendors', 'Warranty']],
            'marketing' => ['label' => 'Marketing', 'phase' => '5.6', 'features' => ['Campaigns', 'Templates', 'Segments', 'Social Posts', 'Promotions', 'Website Widget']],
            'messages' => ['label' => 'Messages & Calls', 'phase' => '5.7', 'features' => ['Chat', 'Call Log', 'Notices & Broadcasts', 'Document Transfer', 'Reminders']],
            'network' => ['label' => 'Network & Referrals', 'phase' => '6.2', 'features' => ['Invitation Links', 'Tasks & Points', 'My Hotels', 'Network Earnings', 'Wallet', 'Payouts']],
            'purchasing' => ['label' => 'Purchasing & Suppliers', 'phase' => '3.3', 'features' => ['Suppliers', 'Purchase Requests', 'Purchase Orders', 'Approvals', 'Goods Receipt', 'Supplier Bills', 'Supplier Payments', 'Supplier Portal']],
            'reports' => ['label' => 'Reports & Analytics', 'phase' => '7.4', 'features' => ['Occupancy/ADR/RevPAR', 'Revenue by Department', 'Daily/Monthly Flash', 'Pickup & Pace', 'Cost Reports', 'Receivables/Payables Ageing', 'Export Centre']],
            'reservations' => ['label' => 'Reservations', 'phase' => '2.2', 'features' => ['Reservations', 'Group Blocks', 'Waitlist', 'Booking Engine Settings', 'Online Bookings', 'Cancellations & No-shows']],
            'revenue' => ['label' => 'Revenue Management', 'phase' => '7.3', 'features' => ['Rate Strategy', 'Restrictions', 'Forecast', 'Competitor Rates', 'Overbooking Rules']],
            'rooms' => ['label' => 'Rooms & Rates', 'phase' => '2.1', 'features' => ['Room Types', 'Rooms', 'Rate Plans', 'Rates', 'Seasons', 'Packages', 'Inventory Calendar']],
            'security' => ['label' => 'Security', 'phase' => '5.5', 'features' => ['Visitors', 'Incidents', 'Patrols', 'Key Events', 'Access Log']],
            'standards' => ['label' => 'Service Standards', 'phase' => '7.3', 'features' => ['Standards', 'Timers', 'Checklists', 'Scores']],
            'spa' => ['label' => 'Spa & Leisure', 'phase' => '7.3', 'features' => ['Services', 'Bookings', 'Therapists', 'Packages']],
            'subscription' => ['label' => 'Subscription & Billing', 'phase' => '6.3', 'features' => ['Plan', 'Trial', 'Invoices', 'Payment Method', 'Usage']],
            'transport' => ['label' => 'Transport', 'phase' => '5.3', 'features' => ['Vehicles', 'Drivers', 'Trips', 'Airport Pickups', 'Pricing']],

            // Admin-only tiles: always follow permissions, never in the tree.
            'access' => ['label' => 'Users & Access', 'phase' => '1.2', 'admin' => true, 'features' => ['Users', 'Roles & Permissions', 'Sign-in History']],
            'settings' => ['label' => 'Settings', 'phase' => '1.3', 'admin' => true, 'direct' => 'settings.index', 'features' => []],
            'profile' => ['label' => 'Hotel Profile', 'phase' => '1.4', 'admin' => true, 'features' => ['Hotel Details']],
            'activity' => ['label' => 'Activity', 'phase' => '1.4', 'admin' => true, 'features' => ['Activity Log']],
        ];
    }

    public static function has(string $key): bool
    {
        return isset(self::all()[$key]);
    }

    public static function label(string $key): string
    {
        return self::all()[$key]['label'] ?? $key;
    }

    /** Modules that appear in the Settings tree. */
    public static function tree(): array
    {
        return array_filter(self::all(), fn ($m) => empty($m['admin']));
    }

    /** Feature keys => labels of one module, in order. */
    public static function features(string $module): array
    {
        $out = [];
        foreach ((self::all()[$module]['features'] ?? []) as $label) {
            $out[$module . '.' . self::fkey($label)] = $label;
        }
        return $out;
    }

    public static function featureKeys(string $module): array
    {
        return array_keys(self::features($module));
    }

    /** [module key, label] for a feature key, or null. */
    public static function findFeature(string $fkey): ?array
    {
        $module = explode('.', $fkey, 2)[0];
        $f = self::features($module);
        return isset($f[$fkey]) ? [$module, $f[$fkey]] : null;
    }

    /** The screen (permission) that guards a module; null means "any of the access screens". */
    public static function screenFor(string $module): ?string
    {
        return match ($module) {
            'chain' => 'properties',
            'settings' => 'settings',
            'access' => null,
            default => 'mod_' . $module,
        };
    }

    /** Modules that have their own permission screen "mod_<key>" in the permission matrix. */
    public static function permissionModules(): array
    {
        return array_filter(self::all(), fn ($m, $k) => !in_array($k, ['chain', 'settings', 'access'], true), ARRAY_FILTER_USE_BOTH);
    }

    /** Line icons (24 x 24) of the Home tiles and the side menu. Fixed text, safe to print as it is. */
    private const ICONS = [
        'accounting' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 12h2M12 12h2M8 16h2M12 16h2"/>',
        'banquets' => '<path d="M8 3h8l-1 7a3 3 0 0 1-6 0z"/><path d="M12 13v8M8 21h8"/>',
        'billing' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'channel' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 11l7.6-4M8.2 13l7.6 4"/>',
        'chain' => '<path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6M9 10h2M13 10h2"/>',
        'front_desk' => '<path d="M4 17h16"/><path d="M6 17a6 6 0 0 1 12 0"/><path d="M12 7V5M10 5h4"/>',
        'guests' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14a5 5 0 0 1 6 5"/>',
        'housekeeping' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><path d="M6.5 6.5l2 2M15.5 15.5l2 2M17.5 6.5l-2 2M8.5 15.5l-2 2"/>',
        'hr' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16a3 3 0 0 1 6 0M14 10h4M14 14h4"/>',
        'inventory' => '<path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'kitchen' => '<path d="M4 11h16v6a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3z"/><path d="M8 7c0-1.5 1-1.5 1-3M12 7c0-1.5 1-1.5 1-3M16 7c0-1.5 1-1.5 1-3"/>',
        'maintenance' => '<path d="M14.5 6.5a4 4 0 0 0 5 5L11 20a2.1 2.1 0 0 1-3-3z"/><path d="M14.5 6.5l3 3"/>',
        'marketing' => '<path d="M4 10v4h3l8 4V6L7 10z"/><path d="M18 9a4 4 0 0 1 0 6"/>',
        'messages' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'network' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'purchasing' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h3l2.5 11h10l2-8H7"/>',
        'reports' => '<path d="M4 20V4M4 20h16"/><path d="M8 16v-5M12 16V8M16 16v-8"/>',
        'reservations' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
        'revenue' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'rooms' => '<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="1.5"/>',
        'security' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'standards' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'spa' => '<path d="M12 21c-5 0-8-3-8-8 5 0 8 3 8 8z"/><path d="M12 21c5 0 8-3 8-8-5 0-8 3-8 8z"/><path d="M12 14c-2-2-2-6 0-10 2 4 2 8 0 10z"/>',
        'subscription' => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h4"/>',
        'transport' => '<path d="M5 16V11l2-5h10l2 5v5M3 16h18"/><circle cx="8" cy="17" r="1.5"/><circle cx="16" cy="17" r="1.5"/>',
        'access' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'settings' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'activity' => '<path d="M3 12h4l3-7 4 14 3-7h4"/>',
    ];

    private const HUES = [210, 265, 330, 15, 150, 190, 45, 290, 120, 0];

    public static function hasIcon(string $module): bool
    {
        return isset(self::ICONS[$module]);
    }

    /** Colour (hue 0 to 359) of a module: the same module has the same colour on its tile and in the side menu. */
    public static function hue(string $module): int
    {
        $i = array_search($module, array_keys(self::all()), true);
        return self::HUES[((int) $i) % count(self::HUES)];
    }

    public static function svg(string $module): string
    {
        return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (self::ICONS[$module] ?? '<circle cx="12" cy="12" r="8"/>') . '</svg>';
    }
}
ST_EOF, 'Helper: catalogue of the Home tiles and their sub-features');

    dah_put('app/Support/Presets.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * The five hotel-type presets of the Settings page ("Default" button restores the preset of the hotel).
 * A preset says, per module, either '*' (every sub-feature) or a list of sub-feature labels.
 * Modules that are not listed are switched off. These are starting points: "default, owner to confirm".
 */
class Presets
{
    public const LABELS = [
        'small' => 'Small hotel',
        'mid_level' => 'Mid-level full-service hotel',
        'resort' => 'Resort',
        'luxury' => 'Luxury / five-star',
        'chain' => 'Hotel chain / group',
    ];

    public const DEFAULT = 'mid_level';

    public static function exists(string $preset): bool
    {
        return isset(self::LABELS[$preset]);
    }

    /** preset => [module => '*' | [labels]] */
    public static function spec(): array
    {
        $small = [
            'front_desk' => ['Arrivals', 'Departures', 'In-House', 'Check-in', 'Check-out', 'Room Move', 'Walk-in', 'Night Audit', 'Registration Cards'],
            'reservations' => ['Reservations', 'Online Bookings', 'Cancellations & No-shows'],
            'rooms' => ['Room Types', 'Rooms', 'Rate Plans', 'Rates', 'Seasons', 'Inventory Calendar'],
            'billing' => ['Guest Folios', 'Payments', 'Invoices', 'Credit Notes', 'Deposits'],
            'housekeeping' => ['Room Status Board', 'Task Assignment', 'Lost & Found', 'Minibar'],
            'guests' => ['Guest Register', 'Blacklist/VIP', 'Preferences', 'Consents'],
            'accounting' => ['Chart of Accounts', 'Ledger', 'Journal Vouchers', 'Receipts', 'Payments', 'Expenses', 'Bank & Cash Book', 'Tax', 'Profit & Loss', 'Trial Balance', 'Balance Sheet'],
            'inventory' => ['Items', 'Stores', 'Stock Balance', 'Receive', 'Issue', 'Stock Count'],
            'reports' => ['Occupancy/ADR/RevPAR', 'Revenue by Department', 'Daily/Monthly Flash', 'Export Centre'],
            'chain' => ['Properties', 'Chain Settings'],
            'subscription' => '*',
            'network' => '*',
        ];

        $mid = $small;
        $mid['front_desk'] = '*';
        $mid['reservations'] = ['Reservations', 'Group Blocks', 'Waitlist', 'Booking Engine Settings', 'Online Bookings', 'Cancellations & No-shows'];
        $mid['rooms'] = '*';
        $mid['billing'] = '*';
        $mid['housekeeping'] = '*';
        $mid['guests'] = ['Guest Register', 'Corporate Accounts', 'Agents', 'Blacklist/VIP', 'Preferences', 'Consents', 'Feedback & Reviews'];
        $mid['accounting'] = ['Chart of Accounts', 'Ledger', 'Journal Vouchers', 'Receipts', 'Payments', 'Invoices', 'Credit Notes', 'Expenses', 'Supplier Bills', 'Bank & Cash Book', 'City Ledger', 'Tax', 'Profit & Loss', 'Income & Expenditure', 'Trial Balance', 'Balance Sheet', 'Budgets', 'Fixed Assets', 'Period Closing'];
        $mid['inventory'] = '*';
        $mid['kitchen'] = ['POS', 'Tables', 'Menu', 'Recipes & Costing', 'Kitchen Display', 'Room Service', 'Waste', 'Food Cost Report'];
        $mid['purchasing'] = ['Suppliers', 'Purchase Requests', 'Purchase Orders', 'Approvals', 'Goods Receipt', 'Supplier Bills', 'Supplier Payments'];
        $mid['hr'] = ['Staff Register', 'Attendance & Rosters', 'Leave', 'Payroll', 'Contracts'];
        $mid['maintenance'] = '*';
        $mid['marketing'] = ['Campaigns', 'Templates', 'Promotions', 'Website Widget'];
        $mid['messages'] = '*';
        $mid['security'] = ['Visitors', 'Incidents', 'Key Events'];
        $mid['reports'] = ['Occupancy/ADR/RevPAR', 'Revenue by Department', 'Daily/Monthly Flash', 'Pickup & Pace', 'Cost Reports', 'Receivables/Payables Ageing', 'Export Centre'];
        $mid['chain'] = ['Properties', 'Chain Settings', 'Locked Settings'];

        $resort = $mid;
        $resort['banquets'] = '*';
        $resort['spa'] = '*';
        $resort['transport'] = '*';
        $resort['channel'] = '*';
        $resort['revenue'] = ['Rate Strategy', 'Restrictions', 'Forecast', 'Overbooking Rules'];
        $resort['kitchen'] = '*';
        $resort['hr'] = '*';
        $resort['guests'] = '*';
        $resort['security'] = '*';
        $resort['marketing'] = '*';
        $resort['reports'] = '*';
        $resort['accounting'] = '*';
        $resort['purchasing'] = '*';
        $resort['reservations'] = '*';

        $luxury = $resort;
        $luxury['revenue'] = '*';
        $luxury['standards'] = '*';
        $luxury['chain'] = ['Properties', 'Chain Settings', 'Locked Settings', 'Chain Dashboard'];

        $chain = $luxury;
        $chain['chain'] = '*';

        return ['small' => $small, 'mid_level' => $mid, 'resort' => $resort, 'luxury' => $luxury, 'chain' => $chain];
    }

    /** Sub-feature keys of one module that this preset switches on. */
    public static function features(string $preset, string $module): array
    {
        $spec = self::spec();
        $spec = $spec[$preset] ?? $spec[self::DEFAULT];
        if (!isset($spec[$module])) {
            return [];
        }
        if ($spec[$module] === '*') {
            return Modules::featureKeys($module);
        }
        $out = [];
        foreach ($spec[$module] as $label) {
            $out[] = $module . '.' . Modules::fkey($label);
        }
        return $out;
    }

    /** Every module => keys, for one preset. */
    public static function all(string $preset): array
    {
        $out = [];
        foreach (array_keys(Modules::tree()) as $m) {
            $out[$m] = self::features($preset, $m);
        }
        return $out;
    }
}
ST_EOF, 'Helper: the five hotel-type presets of the Settings tree');

    dah_put('app/Support/SettingOptions.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * System options of the Settings page. Each option is stored as a setting row (key "opt.<name>") at chain or property level,
 * inherits downwards and can be locked by head office. Values here are the built-in defaults ("default, owner to confirm").
 * type: choice | number | language | timezone
 */
class SettingOptions
{
    public static function all(): array
    {
        $yes = ['on' => 'On', 'off' => 'Off'];
        return [
            'language' => ['label' => 'Default language', 'type' => 'language', 'default' => 'en', 'hint' => 'English is the default. This changes the screens only for people who have not chosen their own language in My Account.', 'group' => 'Language and time'],
            'timezone' => ['label' => 'Default time zone', 'type' => 'timezone', 'default' => 'UTC', 'hint' => 'Starting zone for people without their own zone (a property has its own zone as well).', 'group' => 'Language and time'],
            'week_start' => ['label' => 'Week starts on', 'type' => 'choice', 'default' => '1', 'choices' => ['0' => 'Sunday', '1' => 'Monday', '6' => 'Saturday'], 'group' => 'Language and time'],
            'clock' => ['label' => 'Clock', 'type' => 'choice', 'default' => '24', 'choices' => ['24' => '24-hour', '12' => '12-hour (am/pm)'], 'group' => 'Language and time'],
            'date_format' => ['label' => 'Date format', 'type' => 'choice', 'default' => 'd/m/Y', 'choices' => ['d/m/Y' => 'day/month/year', 'm/d/Y' => 'month/day/year', 'Y-m-d' => 'year-month-day', 'd.m.Y' => 'day.month.year'], 'group' => 'Language and time'],
            'calendar' => ['label' => 'Second calendar beside Gregorian', 'type' => 'choice', 'default' => 'none', 'choices' => ['none' => 'None', 'hijri' => 'Hijri', 'persian' => 'Persian (Solar Hijri)', 'bikram' => 'Bikram Sambat'], 'hint' => 'The choice is stored now; the second date appears on screens from the sub-phases that show dates.', 'group' => 'Language and time'],
            'theme' => ['label' => 'Default theme', 'type' => 'choice', 'default' => 'auto', 'choices' => ['auto' => 'Follow the device', 'light' => 'Light', 'dark' => 'Dark'], 'hint' => 'Each person can choose his own on My Account or with the theme button.', 'group' => 'Look'],
            'ai_assistant' => ['label' => 'Help assistant (AI)', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'Also needs a plan that includes it and an API key on the server; without a key a built-in keyword help is used.', 'group' => 'Features'],
            'offline_mode' => ['label' => 'Offline mode', 'type' => 'choice', 'default' => 'off', 'choices' => $yes, 'hint' => 'Stored now; the offline queue arrives in sub-phase 1.4.', 'group' => 'Features'],
            'print' => ['label' => 'Print', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Features'],
            'pdf' => ['label' => 'PDF', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Features'],
            'export' => ['label' => 'Excel / CSV export', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Features'],
            'import' => ['label' => 'Excel / CSV import', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Features'],
            'sensitive_export' => ['label' => 'Who may export sensitive fields', 'type' => 'choice', 'default' => 'owner', 'choices' => ['nobody' => 'Nobody', 'owner' => 'Owner only', 'managers' => 'Owner and managers'], 'hint' => 'Sensitive fields: ID numbers, phone numbers, salaries, bank details. Every export is logged from sub-phase 1.4.', 'group' => 'Privacy'],
            'chat_retention_days' => ['label' => 'Keep chat messages (days)', 'type' => 'number', 'default' => '365', 'min' => 30, 'max' => 3650, 'group' => 'Privacy'],
            'call_retention_days' => ['label' => 'Keep call log (days)', 'type' => 'number', 'default' => '365', 'min' => 30, 'max' => 3650, 'group' => 'Privacy'],
            'tax_mode' => ['label' => 'Prices and tax', 'type' => 'choice', 'default' => 'exclusive', 'choices' => ['exclusive' => 'Tax added on top', 'inclusive' => 'Tax included in the price'], 'hint' => 'Default for new rates; each rate plan can differ from sub-phase 2.1.', 'group' => 'Money'],
        ];
    }

    public static function key(string $name): string
    {
        return 'opt.' . $name;
    }

    public static function defaultOf(string $name): string
    {
        return (string) (self::all()[$name]['default'] ?? '');
    }

    /** Returns the cleaned value, or null when it is not valid for this option. */
    public static function clean(string $name, $value): ?string
    {
        $o = self::all()[$name] ?? null;
        if ($o === null || !is_scalar($value)) {
            return null;
        }
        $v = trim((string) $value);
        switch ($o['type']) {
            case 'choice':
                return array_key_exists($v, $o['choices']) ? $v : null;
            case 'number':
                if (!ctype_digit($v)) {
                    return null;
                }
                return ((int) $v >= $o['min'] && (int) $v <= $o['max']) ? (string) (int) $v : null;
            case 'timezone':
                return in_array($v, \DateTimeZone::listIdentifiers(), true) ? $v : null;
            case 'language':
                return preg_match('/^[A-Za-z]{2,3}(-[A-Za-z]{2,4})?$/', $v) ? $v : null;
        }
        return null;
    }
}
ST_EOF, 'Helper: system options of the Settings page and their rules');

    dah_put('app/Support/SettingsMerge.php', <<<'ST_EOF'
<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The inheritance rule of the settings table in one place, for many keys at once (one query per page, not one per key).
 * Levels run from the top: platform -> account (chain) -> region -> property.
 * A lower level may override a higher one unless the higher level has locked the key ("locked by head office").
 */
class SettingsMerge
{
    /** [[scope, ref], ...] from the top down. */
    public static function levels(?string $accountId, ?string $regionId, ?string $propertyId): array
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

    /** Levels for an editing scope: the same list, cut after the scope that is being edited. */
    public static function levelsUpTo(string $scope, array $ids): array
    {
        $account = $ids['account'] ?? null;
        $region = $scope === 'property' ? ($ids['region'] ?? null) : null;
        $property = $scope === 'property' ? ($ids['property'] ?? null) : null;
        return self::levels($scope === 'platform' ? null : $account, $region, $property);
    }

    /** Loads every row of these levels whose key starts with one of the prefixes. @return array<string,array<string,array{value:mixed,locked:bool}>> ref => key => row */
    public static function load(array $levels, array $prefixes): array
    {
        $refs = array_column($levels, 1);
        $q = Setting::query()->whereIn('scope_ref', $refs)->where(function ($w) use ($prefixes) {
            foreach ($prefixes as $p) {
                $w->orWhere('setting_key', 'like', $p . '%');
            }
        });
        $out = [];
        foreach ($q->get() as $row) {
            $out[$row->scope_ref][$row->setting_key] = [
                'value' => json_decode((string) $row->setting_value, true),
                'locked' => (bool) $row->is_locked,
            ];
        }
        return $out;
    }

    /**
     * Pure rule. @return array{value:mixed, source:string, locked:bool, lockedBy:?string}
     * source: the level the value comes from ('default' when no level has a row); locked: the final value is locked;
     * lockedBy: the level that locked it (rows below a lock are ignored).
     */
    public static function merge(array $levels, array $rows, string $key, $default): array
    {
        $value = $default;
        $source = 'default';
        $locked = false;
        $lockedBy = null;
        foreach ($levels as [$scope, $ref]) {
            if ($locked) {
                break;
            }
            $row = $rows[$ref][$key] ?? null;
            if ($row === null) {
                continue;
            }
            $value = $row['value'];
            $source = $scope;
            if ($row['locked']) {
                $locked = true;
                $lockedBy = $scope;
            }
        }
        return ['value' => $value, 'source' => $source, 'locked' => $locked, 'lockedBy' => $lockedBy];
    }

    /** Account, region and property ids of what the person is looking at now (the switcher decides the property). */
    public static function contextIds(): array
    {
        $ctx = app(TenantContext::class);
        $account = $ctx->accountId();
        $property = $ctx->propertyId();
        $region = null;
        if ($property !== null) {
            $region = \Illuminate\Support\Facades\DB::table('properties')->where('id', $property)->value('region_id');
        }
        return ['account' => $account, 'region' => $region ? (string) $region : null, 'property' => $property];
    }
}
ST_EOF, 'Helper: inheritance rule platform > chain > region > property with head-office locks');

    dah_put('app/Support/Screens.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * Catalogue of screens and the actions each one has. Permissions are given per screen and per action.
 * Since sub-phase 1.3 every Home tile (module) has a screen "mod_<module>" of its own, so owners can say
 * which role may open which module and do what in it. Later sub-phases add real screens inside the modules.
 * Actions: view, add, edit, delete, approve, print, export, import.
 */
class Screens
{
    public const ACTION_LABELS = [
        'view' => 'View',
        'add' => 'Add',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'approve' => 'Approve',
        'print' => 'Print',
        'export' => 'Export',
        'import' => 'Import',
    ];

    public const MODULE_ACTIONS = ['view', 'add', 'edit', 'delete', 'approve', 'print', 'export', 'import'];

    public static function all(): array
    {
        $screens = [
            'properties' => [
                'label' => 'Chain & Properties',
                'group' => 'Chain',
                'actions' => ['view', 'add', 'edit', 'delete', 'approve'],
                'note' => 'Add needs permission for all properties of the chain. Approve = activate, deactivate, suspend or block a property. Delete = remove and restore.',
            ],
            'users' => [
                'label' => 'Users & Access',
                'group' => 'Access',
                'actions' => ['view', 'add', 'edit', 'delete'],
                'note' => 'Edit includes status changes, password reset and personal permissions. You can only act on people ranked below you.',
            ],
            'roles' => [
                'label' => 'Roles & Permissions',
                'group' => 'Access',
                'actions' => ['view', 'edit'],
                'note' => 'Editing a role changes every person who has that role. It needs permission for all properties.',
            ],
            'login_history' => [
                'label' => 'Sign-in history',
                'group' => 'Access',
                'actions' => ['view', 'export'],
                'note' => 'Shows sign-ins of the people you manage, with address and device.',
            ],
            'settings' => [
                'label' => 'Settings',
                'group' => 'Settings',
                'actions' => ['view', 'edit', 'approve'],
                'note' => 'Edit = tick features and change options for the chain (reach: all) or for a property. Approve = lock settings so properties cannot change them.',
            ],
        ];

        foreach (Modules::permissionModules() as $key => $m) {
            $screens['mod_' . $key] = [
                'label' => $m['label'],
                'group' => 'Modules',
                'actions' => self::MODULE_ACTIONS,
                'note' => 'Opens the "' . $m['label'] . '" tile on Home (when it is also ticked in Settings and in the plan). Its real screens arrive in sub-phase ' . $m['phase'] . '.',
            ];
        }
        return $screens;
    }

    public static function has(string $screen, string $action): bool
    {
        $all = self::all();
        return isset($all[$screen]) && in_array($action, $all[$screen]['actions'], true);
    }

    public static function label(string $screen): string
    {
        return self::all()[$screen]['label'] ?? $screen;
    }
}
ST_EOF, 'Helper: catalogue of screens and actions (adds Settings and the module tiles)');

    dah_put('app/Support/PermissionDefaults.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * What each role may do before anybody changes anything: [screen => [actions]].
 * The reach (property scope) of a default permission is the widest reach the role has.
 * An owner can change these per role and per person on the Roles & Permissions screen; those changes are
 * stored as grants (see PermissionService) and never edit this file.
 * Module tiles (sub-phase 1.3): each role gets the modules of its job, in one of four levels (full, manager, staff, read).
 */
class PermissionDefaults
{
    private const LEVELS = [
        'full' => ['view', 'add', 'edit', 'delete', 'approve', 'print', 'export', 'import'],
        'mgr' => ['view', 'add', 'edit', 'approve', 'print', 'export'],
        'staff' => ['view', 'add', 'edit', 'print'],
        'read' => ['view', 'print', 'export'],
    ];

    /** role => [module => level]. Chain owners hold everything and are not listed. */
    public static function moduleMap(): array
    {
        $operational = ['accounting', 'banquets', 'billing', 'channel', 'front_desk', 'guests', 'housekeeping', 'hr', 'inventory', 'kitchen', 'maintenance', 'marketing', 'messages', 'purchasing', 'reports', 'reservations', 'revenue', 'rooms', 'security', 'standards', 'spa', 'transport'];

        $gm = [];
        foreach ($operational as $m) {
            $gm[$m] = 'full';
        }
        $gm['profile'] = 'read';
        $gm['activity'] = 'read';

        $regional = [];
        foreach ($operational as $m) {
            $regional[$m] = 'read';
        }

        return [
            'property_gm' => $gm,
            'regional_manager' => $regional,
            'group_accountant' => ['accounting' => 'mgr', 'billing' => 'read', 'reports' => 'read', 'messages' => 'staff'],
            'group_purchasing_manager' => ['purchasing' => 'mgr', 'inventory' => 'read', 'reports' => 'read', 'messages' => 'staff'],
            'group_hr_manager' => ['hr' => 'mgr', 'messages' => 'staff'],
            'group_revenue_manager' => ['revenue' => 'mgr', 'rooms' => 'read', 'reservations' => 'read', 'channel' => 'read', 'reports' => 'read', 'messages' => 'staff'],

            'front_office_manager' => ['front_desk' => 'mgr', 'reservations' => 'mgr', 'guests' => 'mgr', 'billing' => 'mgr', 'rooms' => 'mgr', 'housekeeping' => 'read', 'reports' => 'read', 'messages' => 'staff'],
            'housekeeping_supervisor' => ['housekeeping' => 'mgr', 'messages' => 'staff'],
            'chef_fb_manager' => ['kitchen' => 'mgr', 'banquets' => 'mgr', 'inventory' => 'staff', 'purchasing' => 'staff', 'messages' => 'staff'],
            'chief_accountant' => ['accounting' => 'mgr', 'billing' => 'mgr', 'reports' => 'read', 'purchasing' => 'read', 'inventory' => 'read', 'messages' => 'staff'],
            'purchasing_officer' => ['purchasing' => 'mgr', 'inventory' => 'staff', 'messages' => 'staff'],
            'hr_manager' => ['hr' => 'mgr', 'messages' => 'staff'],
            'security_manager' => ['security' => 'mgr', 'messages' => 'staff'],
            'maintenance_manager' => ['maintenance' => 'mgr', 'messages' => 'staff'],
            'transport_manager' => ['transport' => 'mgr', 'messages' => 'staff'],
            'marketing_manager' => ['marketing' => 'mgr', 'guests' => 'read', 'messages' => 'staff'],

            'front_desk_agent' => ['front_desk' => 'staff', 'reservations' => 'staff', 'guests' => 'staff', 'billing' => 'staff', 'messages' => 'staff'],
            'cashier' => ['billing' => 'staff', 'messages' => 'staff'],
            'housekeeper' => ['housekeeping' => 'staff', 'messages' => 'staff'],
            'storekeeper' => ['inventory' => 'staff', 'messages' => 'staff'],
            'waiter' => ['kitchen' => 'staff', 'messages' => 'staff'],
            'cook' => ['kitchen' => 'staff', 'messages' => 'staff'],
            'accountant' => ['accounting' => 'staff', 'billing' => 'staff', 'messages' => 'staff'],
            'hr_officer' => ['hr' => 'staff', 'messages' => 'staff'],
            'security_officer' => ['security' => 'staff', 'messages' => 'staff'],
            'driver' => ['transport' => 'staff', 'messages' => 'staff'],
            'technician' => ['maintenance' => 'staff', 'messages' => 'staff'],
        ];
    }

    public static function forRole(string $role): array
    {
        $screens = Screens::all();
        $full = [];
        foreach ($screens as $key => $s) {
            $full[$key] = $s['actions'];
        }

        $base = match ($role) {
            'chain_owner' => $full,

            'regional_manager' => [
                'properties' => ['view'],
                'users' => ['view'],
                'settings' => ['view'],
            ],
            'group_accountant', 'group_purchasing_manager', 'group_revenue_manager' => [
                'properties' => ['view'],
                'users' => ['view'],
            ],
            'group_hr_manager' => [
                'properties' => ['view'],
                'users' => ['view', 'add', 'edit'],
            ],

            'property_gm' => [
                'properties' => ['view', 'edit'],
                'users' => ['view', 'add', 'edit', 'delete'],
                'roles' => ['view'],
                'login_history' => ['view'],
                'settings' => ['view', 'edit'],
            ],

            'hr_manager' => [
                'users' => ['view', 'add', 'edit'],
            ],

            default => [],
        };

        if ($role !== 'chain_owner') {
            foreach (self::moduleMap()[$role] ?? [] as $module => $level) {
                if (isset($screens['mod_' . $module])) {
                    $base['mod_' . $module] = self::LEVELS[$level];
                }
            }
        }
        return $base;
    }

    public static function allows(string $role, string $screen, string $action): bool
    {
        return in_array($action, self::forRole($role)[$screen] ?? [], true);
    }
}
ST_EOF, 'Helper: default permissions of every role (adds module tiles and Settings)');

    dah_put('app/Support/T.php', <<<'ST_EOF'
<?php

namespace App\Support;

use App\Models\Language;
use Illuminate\Support\Facades\DB;

/**
 * Screen text in the person's language. English is the default. Fallback chain: person -> language saved in Settings -> English.
 * Texts live in the translations table (editable, with a "needs human review" flag); English is built in as the last resort.
 * Use  T::get('home')  in pages. Unknown keys return the English text or the key itself.
 */
class T
{
    private static array $chain = ['en'];
    private static ?array $db = null;
    private static array $dir = [];

    /** Sets the language chain for this request (first entry = the person's language). */
    public static function setChain(array $codes): void
    {
        $clean = [];
        foreach ($codes as $c) {
            $c = is_string($c) ? trim($c) : '';
            if ($c !== '' && !in_array($c, $clean, true)) {
                $clean[] = $c;
            }
        }
        if (!in_array('en', $clean, true)) {
            $clean[] = 'en';
        }
        self::$chain = $clean;
        self::$db = null;
    }

    public static function chain(): array
    {
        return self::$chain;
    }

    public static function locale(): string
    {
        return self::$chain[0];
    }

    public static function flush(): void
    {
        self::$chain = ['en'];
        self::$db = null;
        self::$dir = [];
    }

    /** ltr or rtl for the person's language. */
    public static function direction(?string $code = null): string
    {
        $code = $code ?? self::locale();
        if (!isset(self::$dir[$code])) {
            try {
                self::$dir[$code] = (string) (Language::query()->where('code', $code)->value('direction') ?: 'ltr');
            } catch (\Throwable $e) {
                self::$dir[$code] = in_array($code, ['ar', 'ur', 'fa', 'ps', 'pa-Arab', 'he'], true) ? 'rtl' : 'ltr';
            }
        }
        return self::$dir[$code];
    }

    private static function load(): void
    {
        if (self::$db !== null) {
            return;
        }
        self::$db = [];
        try {
            foreach (DB::table('translations')->whereIn('locale', self::$chain)->get(['locale', 'text_key', 'text_value']) as $r) {
                self::$db[$r->locale][$r->text_key] = (string) $r->text_value;
            }
        } catch (\Throwable $e) {
            self::$db = [];
        }
    }

    public static function english(): array
    {
        static $en = null;
        if ($en === null) {
            $en = SeedTranslations::all()['en'] ?? [];
        }
        return $en;
    }

    public static function get(string $key, ?string $fallback = null): string
    {
        self::load();
        foreach (self::$chain as $code) {
            $v = self::$db[$code][$key] ?? null;
            if ($v !== null && $v !== '') {
                return $v;
            }
        }
        return self::english()[$key] ?? $fallback ?? $key;
    }

    /** Name of a Home tile. */
    public static function module(string $module): string
    {
        return self::get('mod.' . $module, Modules::label($module));
    }
}
ST_EOF, 'Helper: screen texts in the language of the person (fallback chain)');

    dah_put('app/Support/SeedTranslations.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * Starting translations of the screen shell (header, Home tiles) for the 30 languages of the master prompt.
 * ALL of them except English are machine-made starting text and are stored with the flag "needs human review".
 * The owner edits them later; the database copy is never overwritten by a re-run.
 * One line per language: code|value1|value2|... in the order of KEYS.
 */
class SeedTranslations
{
    public const KEYS = [
        'welcome', 'change_password', 'settings', 'logout', 'back', 'home', 'all_properties', 'dark', 'light', 'help', 'ask', 'my_account',
        'mod.accounting', 'mod.banquets', 'mod.billing', 'mod.channel', 'mod.chain', 'mod.front_desk', 'mod.guests', 'mod.housekeeping', 'mod.hr',
        'mod.inventory', 'mod.kitchen', 'mod.maintenance', 'mod.marketing', 'mod.messages', 'mod.network', 'mod.purchasing', 'mod.reports',
        'mod.reservations', 'mod.revenue', 'mod.rooms', 'mod.security', 'mod.standards', 'mod.spa', 'mod.subscription', 'mod.transport',
        'mod.access', 'mod.profile', 'mod.activity',
    ];

    /** Four languages of the master prompt that the 1.1 seed did not contain: code, English name, native name, direction. */
    public static function extraLanguages(): array
    {
        return [
            ['mr', 'Marathi', 'मराठी', 'ltr'],
            ['te', 'Telugu', 'తెలుగు', 'ltr'],
            ['ha', 'Hausa', 'Hausa', 'ltr'],
            ['uk', 'Ukrainian', 'Українська', 'ltr'],
        ];
    }

    /** @return array<string,array<string,string>> code => [key => text] */
    public static function all(): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', trim(self::DATA)) as $line) {
            $p = explode('|', $line);
            $code = array_shift($p);
            if (count($p) !== count(self::KEYS)) {
                continue; // a malformed line is skipped, never half-loaded (the self-test reports it)
            }
            $out[$code] = array_combine(self::KEYS, $p);
        }
        return $out;
    }

    public static function malformed(): array
    {
        $bad = [];
        foreach (preg_split('/\r\n|\r|\n/', trim(self::DATA)) as $line) {
            $p = explode('|', $line);
            $code = array_shift($p);
            if (count($p) !== count(self::KEYS)) {
                $bad[] = $code . ' (' . count($p) . ' values)';
            }
        }
        return $bad;
    }

    private const DATA = <<<'TR'
en|Welcome|Change Password|Settings|Logout|Back|Home|All properties (combined)|Dark|Light|Help assistant|Ask|My Account|Accounting & Finance|Banquets & Events|Billing & Folio|Channel Manager|Chain & Properties|Front Desk|Guests & CRM|Housekeeping & Laundry|HR & Recruitment|Inventory & Stores|Kitchen & Restaurant|Maintenance & Assets|Marketing|Messages & Calls|Network & Referrals|Purchasing & Suppliers|Reports & Analytics|Reservations|Revenue Management|Rooms & Rates|Security|Service Standards|Spa & Leisure|Subscription & Billing|Transport|Users & Access|Hotel Profile|Activity
fr|Bienvenue|Changer le mot de passe|Paramètres|Déconnexion|Retour|Accueil|Tous les établissements (combiné)|Sombre|Clair|Assistant d'aide|Demander|Mon compte|Comptabilité et finance|Banquets et événements|Facturation et folio|Gestionnaire de canaux|Chaîne et établissements|Réception|Clients et CRM|Gouvernante et blanchisserie|RH et recrutement|Stocks et magasins|Cuisine et restaurant|Maintenance et actifs|Marketing|Messages et appels|Réseau et parrainages|Achats et fournisseurs|Rapports et analyses|Réservations|Gestion des revenus|Chambres et tarifs|Sécurité|Normes de service|Spa et loisirs|Abonnement et facturation|Transport|Utilisateurs et accès|Profil de l'hôtel|Activité
es|Bienvenido|Cambiar contraseña|Configuración|Cerrar sesión|Atrás|Inicio|Todas las propiedades (combinado)|Oscuro|Claro|Asistente de ayuda|Preguntar|Mi cuenta|Contabilidad y finanzas|Banquetes y eventos|Facturación y folio|Gestor de canales|Cadena y propiedades|Recepción|Huéspedes y CRM|Limpieza y lavandería|RR. HH. y selección|Inventario y almacenes|Cocina y restaurante|Mantenimiento y activos|Marketing|Mensajes y llamadas|Red y referidos|Compras y proveedores|Informes y análisis|Reservas|Gestión de ingresos|Habitaciones y tarifas|Seguridad|Estándares de servicio|Spa y ocio|Suscripción y facturación|Transporte|Usuarios y accesos|Perfil del hotel|Actividad
de|Willkommen|Passwort ändern|Einstellungen|Abmelden|Zurück|Start|Alle Häuser (gesamt)|Dunkel|Hell|Hilfeassistent|Fragen|Mein Konto|Buchhaltung und Finanzen|Bankette und Events|Abrechnung und Folio|Channel-Manager|Kette und Häuser|Rezeption|Gäste und CRM|Housekeeping und Wäscherei|Personal und Recruiting|Lager und Bestand|Küche und Restaurant|Wartung und Anlagen|Marketing|Nachrichten und Anrufe|Netzwerk und Empfehlungen|Einkauf und Lieferanten|Berichte und Analysen|Reservierungen|Revenue-Management|Zimmer und Preise|Sicherheit|Servicestandards|Spa und Freizeit|Abo und Abrechnung|Transport|Benutzer und Zugriff|Hotelprofil|Aktivität
pt|Bem-vindo|Alterar senha|Configurações|Sair|Voltar|Início|Todas as propriedades (combinado)|Escuro|Claro|Assistente de ajuda|Perguntar|Minha conta|Contabilidade e finanças|Banquetes e eventos|Faturamento e folio|Gestor de canais|Rede e propriedades|Recepção|Hóspedes e CRM|Governança e lavanderia|RH e recrutamento|Estoque e almoxarifado|Cozinha e restaurante|Manutenção e ativos|Marketing|Mensagens e chamadas|Rede e indicações|Compras e fornecedores|Relatórios e análises|Reservas|Gestão de receitas|Quartos e tarifas|Segurança|Padrões de serviço|Spa e lazer|Assinatura e cobrança|Transporte|Usuários e acesso|Perfil do hotel|Atividade
it|Benvenuto|Cambia password|Impostazioni|Esci|Indietro|Home|Tutte le strutture (combinato)|Scuro|Chiaro|Assistente di aiuto|Chiedi|Il mio account|Contabilità e finanza|Banchetti ed eventi|Fatturazione e folio|Channel manager|Catena e strutture|Reception|Ospiti e CRM|Governanti e lavanderia|Risorse umane e selezione|Magazzino e scorte|Cucina e ristorante|Manutenzione e beni|Marketing|Messaggi e chiamate|Rete e segnalazioni|Acquisti e fornitori|Report e analisi|Prenotazioni|Revenue management|Camere e tariffe|Sicurezza|Standard di servizio|Spa e tempo libero|Abbonamento e fatturazione|Trasporti|Utenti e accessi|Profilo hotel|Attività
ru|Добро пожаловать|Сменить пароль|Настройки|Выйти|Назад|Главная|Все отели (вместе)|Тёмная|Светлая|Помощник|Спросить|Мой аккаунт|Бухгалтерия и финансы|Банкеты и мероприятия|Счета и фолио|Channel-менеджер|Сеть и объекты|Ресепшн|Гости и CRM|Хаускипинг и прачечная|Кадры и найм|Склады и запасы|Кухня и ресторан|Обслуживание и активы|Маркетинг|Сообщения и звонки|Сеть и рефералы|Закупки и поставщики|Отчёты и аналитика|Бронирования|Управление доходами|Номера и тарифы|Безопасность|Стандарты сервиса|Спа и досуг|Подписка и оплата|Транспорт|Пользователи и доступ|Профиль отеля|Активность
uk|Ласкаво просимо|Змінити пароль|Налаштування|Вийти|Назад|Головна|Усі готелі (разом)|Темна|Світла|Помічник|Запитати|Мій обліковий запис|Бухгалтерія та фінанси|Банкети та події|Рахунки та фоліо|Channel-менеджер|Мережа та об'єкти|Рецепція|Гості та CRM|Хаускіпінг і пральня|Кадри та найм|Склади та запаси|Кухня та ресторан|Обслуговування та активи|Маркетинг|Повідомлення та дзвінки|Мережа та реферали|Закупівлі та постачальники|Звіти та аналітика|Бронювання|Управління доходами|Номери та тарифи|Безпека|Стандарти сервісу|Спа та дозвілля|Підписка та оплата|Транспорт|Користувачі та доступ|Профіль готелю|Активність
pl|Witamy|Zmień hasło|Ustawienia|Wyloguj|Wstecz|Strona główna|Wszystkie obiekty (łącznie)|Ciemny|Jasny|Asystent pomocy|Zapytaj|Moje konto|Księgowość i finanse|Bankiety i wydarzenia|Rozliczenia i folio|Menedżer kanałów|Sieć i obiekty|Recepcja|Goście i CRM|Pokoje i pralnia|HR i rekrutacja|Magazyny i zapasy|Kuchnia i restauracja|Konserwacja i majątek|Marketing|Wiadomości i połączenia|Sieć i polecenia|Zakupy i dostawcy|Raporty i analizy|Rezerwacje|Zarządzanie przychodami|Pokoje i stawki|Bezpieczeństwo|Standardy obsługi|Spa i rekreacja|Subskrypcja i rozliczenia|Transport|Użytkownicy i dostęp|Profil hotelu|Aktywność
tr|Hoş geldiniz|Şifre değiştir|Ayarlar|Çıkış|Geri|Ana sayfa|Tüm tesisler (birleşik)|Koyu|Açık|Yardım asistanı|Sor|Hesabım|Muhasebe ve finans|Ziyafet ve etkinlikler|Faturalama ve folyo|Kanal yöneticisi|Zincir ve tesisler|Resepsiyon|Misafirler ve CRM|Kat hizmetleri ve çamaşırhane|İK ve işe alım|Stok ve depolar|Mutfak ve restoran|Bakım ve varlıklar|Pazarlama|Mesajlar ve aramalar|Ağ ve yönlendirmeler|Satın alma ve tedarikçiler|Raporlar ve analiz|Rezervasyonlar|Gelir yönetimi|Odalar ve fiyatlar|Güvenlik|Hizmet standartları|Spa ve eğlence|Abonelik ve faturalama|Ulaşım|Kullanıcılar ve erişim|Otel profili|Etkinlik
id|Selamat datang|Ubah kata sandi|Pengaturan|Keluar|Kembali|Beranda|Semua properti (gabungan)|Gelap|Terang|Asisten bantuan|Tanya|Akun saya|Akuntansi dan keuangan|Perjamuan dan acara|Penagihan dan folio|Pengelola kanal|Jaringan dan properti|Resepsionis|Tamu dan CRM|Tata graha dan binatu|SDM dan rekrutmen|Persediaan dan gudang|Dapur dan restoran|Pemeliharaan dan aset|Pemasaran|Pesan dan panggilan|Jaringan dan referral|Pembelian dan pemasok|Laporan dan analitik|Reservasi|Manajemen pendapatan|Kamar dan tarif|Keamanan|Standar layanan|Spa dan rekreasi|Langganan dan tagihan|Transportasi|Pengguna dan akses|Profil hotel|Aktivitas
ms|Selamat datang|Tukar kata laluan|Tetapan|Log keluar|Kembali|Laman utama|Semua hartanah (gabungan)|Gelap|Cerah|Pembantu bantuan|Tanya|Akaun saya|Perakaunan dan kewangan|Jamuan dan acara|Pengebilan dan folio|Pengurus saluran|Rangkaian dan hartanah|Meja depan|Tetamu dan CRM|Pengemasan bilik dan dobi|HR dan pengambilan pekerja|Stok dan stor|Dapur dan restoran|Penyelenggaraan dan aset|Pemasaran|Mesej dan panggilan|Rangkaian dan rujukan|Pembelian dan pembekal|Laporan dan analitik|Tempahan|Pengurusan hasil|Bilik dan kadar|Keselamatan|Standard perkhidmatan|Spa dan rekreasi|Langganan dan pengebilan|Pengangkutan|Pengguna dan akses|Profil hotel|Aktiviti
vi|Chào mừng|Đổi mật khẩu|Cài đặt|Đăng xuất|Quay lại|Trang chủ|Tất cả cơ sở (gộp)|Tối|Sáng|Trợ lý trợ giúp|Hỏi|Tài khoản của tôi|Kế toán và tài chính|Tiệc và sự kiện|Thanh toán và folio|Quản lý kênh|Chuỗi và cơ sở|Lễ tân|Khách và CRM|Buồng phòng và giặt là|Nhân sự và tuyển dụng|Kho và hàng tồn|Bếp và nhà hàng|Bảo trì và tài sản|Tiếp thị|Tin nhắn và cuộc gọi|Mạng lưới và giới thiệu|Mua hàng và nhà cung cấp|Báo cáo và phân tích|Đặt phòng|Quản lý doanh thu|Phòng và giá|An ninh|Tiêu chuẩn dịch vụ|Spa và giải trí|Gói đăng ký và thanh toán|Vận chuyển|Người dùng và quyền truy cập|Hồ sơ khách sạn|Hoạt động
th|ยินดีต้อนรับ|เปลี่ยนรหัสผ่าน|การตั้งค่า|ออกจากระบบ|ย้อนกลับ|หน้าแรก|ทุกโรงแรม (รวม)|มืด|สว่าง|ผู้ช่วย|ถาม|บัญชีของฉัน|บัญชีและการเงิน|งานเลี้ยงและอีเวนต์|การเรียกเก็บเงินและโฟลิโอ|ตัวจัดการช่องทาง|เครือและโรงแรม|ส่วนหน้า|แขกและ CRM|แม่บ้านและซักรีด|บุคคลและสรรหา|คลังและสต็อก|ครัวและร้านอาหาร|ซ่อมบำรุงและสินทรัพย์|การตลาด|ข้อความและการโทร|เครือข่ายและการแนะนำ|จัดซื้อและซัพพลายเออร์|รายงานและวิเคราะห์|การจอง|การจัดการรายได้|ห้องและอัตรา|ความปลอดภัย|มาตรฐานการบริการ|สปาและสันทนาการ|สมาชิกและการเรียกเก็บเงิน|การขนส่ง|ผู้ใช้และสิทธิ์|โปรไฟล์โรงแรม|กิจกรรม
ja|ようこそ|パスワード変更|設定|ログアウト|戻る|ホーム|全施設（合算）|ダーク|ライト|ヘルプアシスタント|質問|マイアカウント|会計・財務|宴会・イベント|請求・フォリオ|チャネルマネージャー|チェーン・施設|フロント|宿泊客・CRM|ハウスキーピング・ランドリー|人事・採用|在庫・倉庫|厨房・レストラン|保守・資産|マーケティング|メッセージ・通話|ネットワーク・紹介|購買・仕入先|レポート・分析|予約|収益管理|客室・料金|セキュリティ|サービス基準|スパ・レジャー|サブスクリプション・請求|送迎|ユーザー・アクセス|ホテルプロフィール|アクティビティ
ko|환영합니다|비밀번호 변경|설정|로그아웃|뒤로|홈|전체 시설(통합)|어두운 모드|밝은 모드|도움말 도우미|질문|내 계정|회계 및 재무|연회 및 행사|청구 및 폴리오|채널 매니저|체인 및 시설|프런트 데스크|고객 및 CRM|하우스키핑 및 세탁|인사 및 채용|재고 및 창고|주방 및 레스토랑|유지보수 및 자산|마케팅|메시지 및 통화|네트워크 및 추천|구매 및 공급업체|보고서 및 분석|예약|수익 관리|객실 및 요금|보안|서비스 기준|스파 및 레저|구독 및 청구|교통|사용자 및 접근|호텔 프로필|활동
zh|欢迎|修改密码|设置|退出|返回|首页|全部酒店（合并）|深色|浅色|帮助助手|提问|我的账户|会计与财务|宴会与活动|账单与房账|渠道管理|集团与酒店|前台|客人与客户管理|客房与洗衣|人事与招聘|库存与仓库|厨房与餐厅|维修与资产|营销|消息与通话|网络与推荐|采购与供应商|报表与分析|预订|收益管理|房型与价格|安保|服务标准|水疗与休闲|订阅与计费|交通|用户与权限|酒店资料|活动
hi|स्वागत है|पासवर्ड बदलें|सेटिंग्स|लॉग आउट|वापस|होम|सभी होटल (संयुक्त)|डार्क|लाइट|सहायता सहायक|पूछें|मेरा खाता|लेखा और वित्त|भोज और आयोजन|बिलिंग और फोलियो|चैनल मैनेजर|श्रृंखला और संपत्तियाँ|फ्रंट डेस्क|अतिथि और सीआरएम|हाउसकीपिंग और लॉन्ड्री|एचआर और भर्ती|इन्वेंट्री और भंडार|रसोई और रेस्तरां|रखरखाव और संपत्ति|मार्केटिंग|संदेश और कॉल|नेटवर्क और रेफरल|खरीद और आपूर्तिकर्ता|रिपोर्ट और विश्लेषण|आरक्षण|राजस्व प्रबंधन|कमरे और दरें|सुरक्षा|सेवा मानक|स्पा और मनोरंजन|सदस्यता और बिलिंग|परिवहन|उपयोगकर्ता और पहुँच|होटल प्रोफ़ाइल|गतिविधि
mr|स्वागत आहे|पासवर्ड बदला|सेटिंग्ज|लॉग आउट|मागे|मुख्यपृष्ठ|सर्व हॉटेल्स (एकत्रित)|गडद|फिकट|मदत सहाय्यक|विचारा|माझे खाते|लेखा आणि वित्त|मेजवानी आणि कार्यक्रम|बिलिंग आणि फोलिओ|चॅनेल व्यवस्थापक|साखळी आणि मालमत्ता|फ्रंट डेस्क|पाहुणे आणि सीआरएम|हाउसकीपिंग आणि लॉन्ड्री|मनुष्यबळ आणि भरती|साठा आणि भांडार|स्वयंपाकघर आणि रेस्टॉरंट|देखभाल आणि मालमत्ता|विपणन|संदेश आणि कॉल|नेटवर्क आणि शिफारसी|खरेदी आणि पुरवठादार|अहवाल आणि विश्लेषण|आरक्षणे|महसूल व्यवस्थापन|खोल्या आणि दर|सुरक्षा|सेवा मानके|स्पा आणि विरंगुळा|सदस्यता आणि बिलिंग|वाहतूक|वापरकर्ते आणि प्रवेश|हॉटेल प्रोफाइल|क्रियाकलाप
bn|স্বাগতম|পাসওয়ার্ড পরিবর্তন|সেটিংস|লগআউট|পিছনে|হোম|সব হোটেল (একত্রে)|ডার্ক|লাইট|সহায়ক|জিজ্ঞাসা|আমার অ্যাকাউন্ট|হিসাব ও অর্থ|ভোজ ও অনুষ্ঠান|বিলিং ও ফোলিও|চ্যানেল ম্যানেজার|চেইন ও প্রপার্টি|ফ্রন্ট ডেস্ক|অতিথি ও সিআরএম|হাউসকিপিং ও লন্ড্রি|এইচআর ও নিয়োগ|মজুদ ও ভান্ডার|রান্নাঘর ও রেস্তোরাঁ|রক্ষণাবেক্ষণ ও সম্পদ|মার্কেটিং|বার্তা ও কল|নেটওয়ার্ক ও রেফারেল|ক্রয় ও সরবরাহকারী|প্রতিবেদন ও বিশ্লেষণ|রিজার্ভেশন|রাজস্ব ব্যবস্থাপনা|কক্ষ ও রেট|নিরাপত্তা|সেবার মান|স্পা ও বিনোদন|সাবস্ক্রিপশন ও বিলিং|পরিবহন|ব্যবহারকারী ও অ্যাক্সেস|হোটেল প্রোফাইল|কার্যকলাপ
ta|வரவேற்கிறோம்|கடவுச்சொல்லை மாற்று|அமைப்புகள்|வெளியேறு|பின்|முகப்பு|அனைத்து விடுதிகள் (ஒருங்கிணைந்து)|இருள்|ஒளி|உதவி உதவியாளர்|கேள்|என் கணக்கு|கணக்கியல் மற்றும் நிதி|விருந்து மற்றும் நிகழ்வுகள்|கட்டணம் மற்றும் ஃபோலியோ|சேனல் மேலாளர்|சங்கிலி மற்றும் விடுதிகள்|முன்பதிவு மேசை|விருந்தினர் மற்றும் CRM|அறைப் பராமரிப்பு மற்றும் சலவை|மனிதவளம் மற்றும் பணியமர்த்தல்|சரக்கு மற்றும் கிடங்குகள்|சமையலறை மற்றும் உணவகம்|பராமரிப்பு மற்றும் சொத்துகள்|சந்தைப்படுத்தல்|செய்திகள் மற்றும் அழைப்புகள்|நெட்வொர்க் மற்றும் பரிந்துரைகள்|கொள்முதல் மற்றும் சப்ளையர்கள்|அறிக்கைகள் மற்றும் பகுப்பாய்வு|முன்பதிவுகள்|வருவாய் மேலாண்மை|அறைகள் மற்றும் கட்டணங்கள்|பாதுகாப்பு|சேவைத் தரநிலைகள்|ஸ்பா மற்றும் பொழுதுபோக்கு|சந்தா மற்றும் கட்டணம்|போக்குவரத்து|பயனர்கள் மற்றும் அணுகல்|விடுதி சுயவிவரம்|செயல்பாடு
te|స్వాగతం|పాస్‌వర్డ్ మార్చు|సెట్టింగ్‌లు|లాగ్ అవుట్|వెనుకకు|హోమ్|అన్ని హోటళ్లు (కలిపి)|డార్క్|లైట్|సహాయ సహాయకుడు|అడగండి|నా ఖాతా|అకౌంటింగ్ మరియు ఫైనాన్స్|విందులు మరియు కార్యక్రమాలు|బిల్లింగ్ మరియు ఫోలియో|ఛానల్ మేనేజర్|చైన్ మరియు ఆస్తులు|ఫ్రంట్ డెస్క్|అతిథులు మరియు CRM|హౌస్‌కీపింగ్ మరియు లాండ్రీ|HR మరియు నియామకం|ఇన్వెంటరీ మరియు స్టోర్లు|వంటగది మరియు రెస్టారెంట్|నిర్వహణ మరియు ఆస్తులు|మార్కెటింగ్|సందేశాలు మరియు కాల్స్|నెట్‌వర్క్ మరియు రిఫరల్స్|కొనుగోళ్లు మరియు సరఫరాదారులు|నివేదికలు మరియు విశ్లేషణ|రిజర్వేషన్లు|ఆదాయ నిర్వహణ|గదులు మరియు ధరలు|భద్రత|సేవా ప్రమాణాలు|స్పా మరియు విశ్రాంతి|సభ్యత్వం మరియు బిల్లింగ్|రవాణా|వినియోగదారులు మరియు యాక్సెస్|హోటల్ ప్రొఫైల్|కార్యకలాపం
pa|ਜੀ ਆਇਆਂ ਨੂੰ|ਪਾਸਵਰਡ ਬਦਲੋ|ਸੈਟਿੰਗਾਂ|ਲਾਗ ਆਊਟ|ਪਿੱਛੇ|ਮੁੱਖ ਪੰਨਾ|ਸਾਰੇ ਹੋਟਲ (ਇਕੱਠੇ)|ਗੂੜ੍ਹਾ|ਹਲਕਾ|ਮਦਦ ਸਹਾਇਕ|ਪੁੱਛੋ|ਮੇਰਾ ਖਾਤਾ|ਲੇਖਾ ਅਤੇ ਵਿੱਤ|ਦਾਅਵਤਾਂ ਅਤੇ ਸਮਾਗਮ|ਬਿਲਿੰਗ ਅਤੇ ਫੋਲੀਓ|ਚੈਨਲ ਮੈਨੇਜਰ|ਚੇਨ ਅਤੇ ਜਾਇਦਾਦਾਂ|ਫਰੰਟ ਡੈਸਕ|ਮਹਿਮਾਨ ਅਤੇ ਸੀਆਰਐਮ|ਹਾਊਸਕੀਪਿੰਗ ਅਤੇ ਲਾਂਡਰੀ|ਐਚਆਰ ਅਤੇ ਭਰਤੀ|ਭੰਡਾਰ ਅਤੇ ਸਟੋਰ|ਰਸੋਈ ਅਤੇ ਰੈਸਟੋਰੈਂਟ|ਸਾਂਭ-ਸੰਭਾਲ ਅਤੇ ਜਾਇਦਾਦ|ਮਾਰਕੀਟਿੰਗ|ਸੁਨੇਹੇ ਅਤੇ ਕਾਲਾਂ|ਨੈੱਟਵਰਕ ਅਤੇ ਰੈਫਰਲ|ਖਰੀਦ ਅਤੇ ਸਪਲਾਇਰ|ਰਿਪੋਰਟਾਂ ਅਤੇ ਵਿਸ਼ਲੇਸ਼ਣ|ਰਿਜ਼ਰਵੇਸ਼ਨਾਂ|ਆਮਦਨ ਪ੍ਰਬੰਧਨ|ਕਮਰੇ ਅਤੇ ਦਰਾਂ|ਸੁਰੱਖਿਆ|ਸੇਵਾ ਮਿਆਰ|ਸਪਾ ਅਤੇ ਮਨੋਰੰਜਨ|ਗਾਹਕੀ ਅਤੇ ਬਿਲਿੰਗ|ਆਵਾਜਾਈ|ਵਰਤੋਂਕਾਰ ਅਤੇ ਪਹੁੰਚ|ਹੋਟਲ ਪ੍ਰੋਫਾਈਲ|ਸਰਗਰਮੀ
ar|مرحبًا|تغيير كلمة المرور|الإعدادات|تسجيل الخروج|رجوع|الرئيسية|كل الفنادق (مجمّع)|داكن|فاتح|مساعد المساعدة|اسأل|حسابي|المحاسبة والمالية|الولائم والفعاليات|الفوترة والفوليو|مدير القنوات|السلسلة والفنادق|مكتب الاستقبال|النزلاء وإدارة العلاقات|التدبير المنزلي والمغسلة|الموارد البشرية والتوظيف|المخزون والمستودعات|المطبخ والمطعم|الصيانة والأصول|التسويق|الرسائل والمكالمات|الشبكة والإحالات|المشتريات والموردون|التقارير والتحليلات|الحجوزات|إدارة الإيرادات|الغرف والأسعار|الأمن|معايير الخدمة|السبا والترفيه|الاشتراك والفوترة|النقل|المستخدمون والصلاحيات|ملف الفندق|النشاط
ur|خوش آمدید|پاس ورڈ تبدیل کریں|ترتیبات|لاگ آؤٹ|واپس|ہوم|تمام ہوٹل (مجموعی)|گہرا|ہلکا|مدد معاون|پوچھیں|میرا اکاؤنٹ|اکاؤنٹنگ اور مالیات|ضیافتیں اور تقریبات|بلنگ اور فولیو|چینل مینیجر|چین اور پراپرٹیز|فرنٹ ڈیسک|مہمان اور سی آر ایم|ہاؤس کیپنگ اور لانڈری|ایچ آر اور بھرتی|انوینٹری اور اسٹورز|کچن اور ریستوراں|دیکھ بھال اور اثاثے|مارکیٹنگ|پیغامات اور کالز|نیٹ ورک اور حوالہ جات|خریداری اور سپلائرز|رپورٹس اور تجزیہ|ریزرویشنز|ریونیو مینجمنٹ|کمرے اور نرخ|سیکیورٹی|سروس معیارات|اسپا اور تفریح|سبسکرپشن اور بلنگ|ٹرانسپورٹ|صارفین اور رسائی|ہوٹل پروفائل|سرگرمی
pa-Arab|جی آیاں نوں|پاس ورڈ بدلو|سیٹنگاں|لاگ آؤٹ|پِچھے|مُکھ صفحہ|سارے ہوٹل (اکٹھے)|گوڑھا|ہلکا|مدد سہائک|پُچھو|میرا کھاتہ|حساب تے مالیات|دعوتاں تے تقریباں|بلنگ تے فولیو|چینل منیجر|چین تے جائیداداں|فرنٹ ڈیسک|مہمان تے سی آر ایم|ہاؤس کیپنگ تے لانڈری|ایچ آر تے بھرتی|ذخیرہ تے سٹور|رسوئی تے ریستوراں|سانبھ سنبھال تے اثاثے|مارکیٹنگ|سنیہے تے کالاں|نیٹ ورک تے حوالے|خرید تے سپلائر|رپورٹاں تے تجزیہ|ریزرویشناں|آمدن پربندھ|کمرے تے ریٹ|سیکیورٹی|سروس معیار|سپا تے تفریح|سبسکرپشن تے بلنگ|ٹرانسپورٹ|ورتوں والے تے رسائی|ہوٹل پروفائل|سرگرمی
fa|خوش آمدید|تغییر گذرواژه|تنظیمات|خروج|بازگشت|خانه|همه هتل‌ها (تجمیعی)|تیره|روشن|دستیار راهنما|بپرس|حساب من|حسابداری و مالی|ضیافت و رویدادها|صورتحساب و فولیو|مدیر کانال|زنجیره و هتل‌ها|پذیرش|مهمانان و CRM|خانه‌داری و لباسشویی|منابع انسانی و استخدام|انبار و موجودی|آشپزخانه و رستوران|نگهداری و دارایی‌ها|بازاریابی|پیام‌ها و تماس‌ها|شبکه و معرفی|خرید و تأمین‌کنندگان|گزارش‌ها و تحلیل|رزروها|مدیریت درآمد|اتاق‌ها و نرخ‌ها|امنیت|استانداردهای خدمات|اسپا و تفریح|اشتراک و صورتحساب|حمل‌ونقل|کاربران و دسترسی|مشخصات هتل|فعالیت
ps|ښه راغلاست|پټنوم بدل کړئ|ترتیبات|وتل|شاته|کور|ټول هوټلونه (یو ځای)|تیاره|رڼا|د مرستې مرستیال|وپوښتئ|زما حساب|محاسبه او مالي|ضیافتونه او مراسم|بلینګ او فولیو|د چینل مدیر|زنځیر او ملکیتونه|مخکینی میز|میلمانه او CRM|هاوس کیپینګ او کالي مینځل|بشري سرچینې او استخدام|زېرمه او ګودامونه|پخلنځی او رستورانت|ساتنه او شتمنۍ|بازارموندنه|پیغامونه او زنګونه|شبکه او معرفي|پېرود او عرضه کوونکي|راپورونه او تحلیل|ریزرویشنونه|د عوایدو مدیریت|خونې او نرخونه|امنیت|د خدمتونو معیارونه|سپا او ساتیرۍ|ګډون او بلینګ|ترانسپورت|کاروونکي او لاسرسی|د هوټل پروفایل|فعالیت
sw|Karibu|Badilisha nenosiri|Mipangilio|Toka|Nyuma|Mwanzo|Hoteli zote (kwa pamoja)|Giza|Mwanga|Msaidizi wa msaada|Uliza|Akaunti yangu|Uhasibu na fedha|Karamu na matukio|Bili na folio|Msimamizi wa njia|Mnyororo na mali|Dawati la mapokezi|Wageni na CRM|Usafi wa vyumba na ufuaji|Rasilimali watu na ajira|Hesabu ya bidhaa na stoo|Jikoni na mgahawa|Matengenezo na mali|Masoko|Ujumbe na simu|Mtandao na rufaa|Manunuzi na wasambazaji|Ripoti na uchambuzi|Uhifadhi|Usimamizi wa mapato|Vyumba na viwango|Usalama|Viwango vya huduma|Spa na burudani|Usajili na bili|Usafiri|Watumiaji na ufikiaji|Wasifu wa hoteli|Shughuli
ha|Barka da zuwa|Canja kalmar sirri|Saituna|Fita|Baya|Gida|Dukkan otal (a haɗe)|Duhu|Haske|Mataimakin taimako|Tambaya|Asusuna|Lissafi da kuɗi|Liyafa da taruka|Biyan kuɗi da folio|Manajan tashoshi|Sarkar da kadarori|Teburin liyafar baƙi|Baƙi da CRM|Tsaftar ɗakuna da wanki|Albarkatun ma'aikata da ɗaukar aiki|Kaya da ɗakunan ajiya|Kicin da gidan abinci|Gyara da kadarori|Talla|Saƙonni da kira|Hanyar sadarwa da shawarwari|Sayayya da masu kaya|Rahotanni da bincike|Ajiyar ɗakuna|Sarrafa kuɗin shiga|Ɗakuna da farashi|Tsaro|Ma'aunin hidima|Spa da nishaɗi|Biyan kuɗin shiga da lissafi|Sufuri|Masu amfani da shiga|Bayanan otal|Ayyuka
fil|Maligayang pagdating|Palitan ang password|Mga setting|Mag-logout|Bumalik|Home|Lahat ng property (pinagsama)|Madilim|Maliwanag|Katulong sa tulong|Magtanong|Aking account|Accounting at pananalapi|Salu-salo at mga kaganapan|Billing at folio|Tagapamahala ng channel|Chain at mga property|Front desk|Mga bisita at CRM|Housekeeping at laundry|HR at recruitment|Imbentaryo at mga bodega|Kusina at restaurant|Maintenance at mga asset|Marketing|Mga mensahe at tawag|Network at referral|Pagbili at mga supplier|Mga ulat at analytics|Mga reserbasyon|Pamamahala ng kita|Mga kuwarto at rate|Seguridad|Pamantayan ng serbisyo|Spa at libangan|Subscription at billing|Transportasyon|Mga user at access|Profile ng hotel|Aktibidad
TR;
}
ST_EOF, 'Data: starting screen texts for 30 languages (machine-made, flagged for review)');

    dah_put('app/Support/Nav.php', <<<'ST_EOF'
<?php

namespace App\Support;

use App\Models\User;
use App\Services\AssistantService;

/**
 * The sections a person may open, with their sub-features, sorted A-Z in the person's language.
 * One list feeds both looks: the Home tiles (tile view) and the left menu (web view).
 */
class Nav
{
    /** @return array<int,array{key:string,label:string,url:string,features:array,phase:string,svg:string,hue:int,count:int}> */
    public static function tree(User $u): array
    {
        $out = [];
        foreach (app(AssistantService::class)->structure($u) as $key => $m) {
            $out[] = [
                'key' => (string) $key,
                'label' => $m['label'],
                'url' => $m['url'],
                'features' => $m['features'],
                'phase' => (string) $m['phase'],
                'svg' => Modules::svg((string) $key),
                'hue' => Modules::hue((string) $key),
                'count' => count($m['features']),
            ];
        }
        return self::sort($out);
    }

    /** Alphabetical order in the person's language (PHP intl collation when it is installed, plain order otherwise). */
    public static function sort(array $items): array
    {
        $coll = null;
        if (class_exists(\Collator::class)) {
            try {
                $coll = new \Collator(str_replace('-', '_', T::locale()));
            } catch (\Throwable $e) {
                $coll = null;
            }
        }
        usort($items, function ($a, $b) use ($coll) {
            return $coll ? (int) $coll->compare($a['label'], $b['label']) : strcmp(mb_strtolower($a['label']), mb_strtolower($b['label']));
        });
        return $items;
    }

    /** Small icons of the look switch and the menu. */
    public static function icon(string $name): string
    {
        $p = [
            'tiles' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
            'web' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M5.5 8h1.5M5.5 11h1.5M5.5 14h1.5"/>',
            'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
            'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
            'console' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        ];
        return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
    }
}
ST_EOF, 'Helper: sections of a person for the Home tiles and the left menu (A-Z), icons');

    dah_put('app/Support/HelpIndex.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * The built-in keyword help (used when there is no API key, the assistant is off in AI mode, or the call fails).
 * It only ever points to screens the person may open.
 */
class HelpIndex
{
    /** Topics that exist from sub-phases 1.1 to 1.3: [keywords, label, route, screen needed (null = everybody)]. */
    public static function topics(): array
    {
        return [
            [['password', 'passwords', 'forgot', 'change password', 'sign in', 'login', 'log in'], 'Change Password', 'account.password', null],
            [['account', 'profile', 'name', 'email', 'phone', 'language', 'time zone', 'timezone', 'theme', 'dark', 'light'], 'My Account (language, time zone, theme)', 'account.show', null],
            [['settings', 'preset', 'tree', 'features', 'tick', 'lock', 'locked', 'option', 'options', 'default'], 'Settings (features, presets and options)', 'settings.index', 'settings'],
            [['user', 'users', 'staff', 'employee', 'person', 'people', 'add user', 'status', 'block', 'suspend'], 'Users & Access', 'access.users.index', 'users'],
            [['role', 'roles', 'permission', 'permissions', 'access', 'rights', 'who can'], 'Roles & Permissions', 'access.roles.index', 'roles'],
            [['history', 'sign-in', 'signin', 'logins', 'devices', 'ip'], 'Sign-in history', 'access.history.index', 'login_history'],
            [['property', 'properties', 'hotel', 'hotels', 'branch', 'chain', 'outlet', 'department', 'store'], 'Chain & Properties', 'properties.index', 'properties'],
        ];
    }

    /** @param array<int,array{label:string,words:string,url:string}> $items extra searchable items (modules and sub-features) */
    public static function search(string $question, array $items, int $limit = 3): array
    {
        $q = mb_strtolower($question);
        $tokens = array_values(array_unique(array_filter(preg_split('/[^\p{L}\p{N}\-]+/u', $q) ?: [], fn ($t) => mb_strlen($t) >= 3)));
        $scored = [];
        foreach ($items as $it) {
            $hay = mb_strtolower($it['label'] . ' ' . $it['words']);
            $score = 0;
            foreach ($tokens as $t) {
                if (mb_strpos($hay, $t) !== false) {
                    $score += mb_strpos(mb_strtolower($it['label']), $t) !== false ? 3 : 1;
                }
            }
            foreach (explode('|', (string) ($it['phrases'] ?? '')) as $ph) {
                if ($ph !== '' && mb_strpos($q, $ph) !== false) {
                    $score += 4;
                }
            }
            if ($score > 0) {
                $scored[] = [$score, $it];
            }
        }
        usort($scored, fn ($a, $b) => $b[0] <=> $a[0]);
        return array_map(fn ($s) => ['label' => $s[1]['label'], 'url' => $s[1]['url']], array_slice($scored, 0, $limit));
    }
}
ST_EOF, 'Helper: built-in keyword help for the assistant');

    dah_put('app/Services/FeatureService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Support\Modules;
use App\Support\Presets;
use App\Support\SettingsMerge;
use Illuminate\Support\Facades\DB;

/**
 * The Settings tree: which sub-features are switched on, per chain and per property, with presets and head-office locks.
 * Stored as settings rows  "features.<module>" (a list of sub-feature keys) and "hotel.preset".
 * Nothing is stored until somebody changes something: until then the preset of the hotel type decides.
 * A tile shows on Home only when the tree, the plan and the person's role all allow it; the same check guards the pages.
 */
class FeatureService
{
    private static array $memo = [];
    private static array $accountMemo = [];

    public static function flush(): void
    {
        self::$memo = [];
        self::$accountMemo = [];
    }

    /** The row of the hotel account that matters here: preset, plan modules, plan AI switch. */
    public function accountInfo(?string $accountId): array
    {
        if ($accountId === null) {
            return ['preset' => Presets::DEFAULT, 'plan_name' => null, 'modules' => null, 'ai' => true];
        }
        if (!isset(self::$accountMemo[$accountId])) {
            $r = DB::table('hotel_accounts as a')->leftJoin('plans as p', 'p.id', '=', 'a.plan_id')
                ->where('a.id', $accountId)->first(['a.hotel_type_preset', 'a.default_language', 'a.default_timezone', 'p.name as plan_name', 'p.features as plan_features']);
            $feat = $r && $r->plan_features ? (json_decode((string) $r->plan_features, true) ?: []) : [];
            self::$accountMemo[$accountId] = [
                'preset' => ($r && Presets::exists((string) $r->hotel_type_preset)) ? (string) $r->hotel_type_preset : Presets::DEFAULT,
                'plan_name' => $r->plan_name ?? null,
                'modules' => (isset($feat['modules']) && is_array($feat['modules'])) ? array_values($feat['modules']) : null, // null = every module
                'ai' => !array_key_exists('ai', $feat) || (bool) $feat['ai'],
                'language' => $r->default_language ?? 'en',
                'timezone' => $r->default_timezone ?? 'UTC',
            ];
        }
        return self::$accountMemo[$accountId];
    }

    /** The preset in force for these levels (a stored choice beats the hotel type column). */
    public static function presetFrom(array $levels, array $rows, string $columnPreset): string
    {
        $m = SettingsMerge::merge($levels, $rows, 'hotel.preset', $columnPreset);
        return (is_string($m['value']) && Presets::exists($m['value'])) ? $m['value'] : $columnPreset;
    }

    /**
     * Pure rule. @return array<string,array{keys:array,source:string,locked:bool,lockedBy:?string}> module => state
     */
    public static function compute(array $levels, array $rows, string $preset): array
    {
        $out = [];
        foreach (array_keys(Modules::tree()) as $m) {
            $valid = Modules::featureKeys($m);
            $default = Presets::features($preset, $m);
            $r = SettingsMerge::merge($levels, $rows, 'features.' . $m, $default);
            $keys = is_array($r['value']) ? $r['value'] : $default;
            $keys = array_values(array_filter($valid, fn ($k) => in_array($k, $keys, true))); // catalogue order, unknown keys dropped
            $out[$m] = ['keys' => $keys, 'source' => $r['source'] === 'default' ? 'preset' : $r['source'], 'locked' => $r['locked'], 'lockedBy' => $r['lockedBy']];
        }
        return $out;
    }

    /** Effective tree for a set of ids. */
    public function effective(?string $accountId, ?string $regionId, ?string $propertyId): array
    {
        $sig = ($accountId ?? '-') . '|' . ($regionId ?? '-') . '|' . ($propertyId ?? '-');
        if (!isset(self::$memo[$sig])) {
            $levels = SettingsMerge::levels($accountId, $regionId, $propertyId);
            $rows = SettingsMerge::load($levels, ['features.', 'hotel.preset']);
            $preset = self::presetFrom($levels, $rows, $this->accountInfo($accountId)['preset']);
            self::$memo[$sig] = ['preset' => $preset, 'modules' => self::compute($levels, $rows, $preset)];
        }
        return self::$memo[$sig];
    }

    /** Effective tree of what the person is looking at now. */
    public function forContext(): array
    {
        $c = SettingsMerge::contextIds();
        return $this->effective($c['account'], $c['region'], $c['property']) + ['ids' => $c];
    }

    /** Why a person cannot open a module (and sub-feature), or null when he can. */
    public function denial(User $u, string $module, ?string $featureKey = null): ?string
    {
        if (!Modules::has($module)) {
            return 'unknown';
        }
        $all = Modules::all()[$module];
        $perm = app(PermissionService::class);
        $ctx = app(\App\Support\TenantContext::class);

        if ($ctx->accountId() === null) {
            // Network admins have no hotel: only the Network tile (its screens arrive in 6.2).
            return ($module === 'network' && $u->scope === 'network') ? null : 'permission';
        }

        if (!empty($all['admin'])) {
            $ok = match ($module) {
                'access' => $perm->can($u, 'users', 'view') || $perm->can($u, 'roles', 'view') || $perm->can($u, 'login_history', 'view'),
                'settings' => $perm->can($u, 'settings', 'view'),
                default => $perm->can($u, 'mod_' . $module, 'view'),
            };
            return $ok ? null : 'permission';
        }

        $screen = Modules::screenFor($module);
        if ($screen === null || !$perm->can($u, $screen, 'view')) {
            return 'permission';
        }

        $info = $this->accountInfo($ctx->accountId());
        if ($info['modules'] !== null && !in_array($module, $info['modules'], true)) {
            return 'plan';
        }

        $state = $this->forContext()['modules'][$module] ?? null;
        if ($state === null || !$state['keys']) {
            return 'off';
        }
        if ($featureKey !== null && !in_array($featureKey, $state['keys'], true)) {
            return 'off';
        }
        return null;
    }

    /** Module keys for the Home grid (unsorted). */
    public function visibleModules(User $u): array
    {
        $out = [];
        foreach (array_keys(Modules::all()) as $m) {
            if ($this->denial($u, $m) === null) {
                $out[] = $m;
            }
        }
        return $out;
    }

    /* ---------------------------------------------------------------- saving ---------------------------------------------------------------- */

    private function ref(string $scope, array $ids): string
    {
        return $scope === 'platform' ? 'platform' : $scope . ':' . ($ids[$scope] ?? '');
    }

    /**
     * Saves the ticked tree at one scope ('account' or 'property').
     * Only differences from the level above are stored, so later changes at head office keep flowing down.
     * Modules that a higher level has locked are never touched. Returns ['changed' => [...], 'skipped' => [...]].
     */
    public function save(string $scope, array $ids, array $submitted, ?array $locks, bool $mayLock): array
    {
        $levels = SettingsMerge::levelsUpTo($scope, $ids);
        $parentLevels = array_slice($levels, 0, -1);
        $rows = SettingsMerge::load($levels, ['features.', 'hotel.preset']);
        $column = $this->accountInfo($ids['account'] ?? null)['preset'];
        $preset = self::presetFrom($levels, $rows, $column);
        $current = self::compute($levels, $rows, $preset);
        // The level above a property is the chain (with the chain's preset); the level above a chain is its own preset.
        $parent = self::compute($parentLevels, $rows, $scope === 'account' ? $preset : self::presetFrom($parentLevels, $rows, $column));
        $resolver = app(SettingsResolver::class);
        $ref = $this->ref($scope, $ids);

        $changed = [];
        $skipped = [];
        foreach (array_keys(Modules::tree()) as $m) {
            if ($current[$m]['locked'] && $current[$m]['lockedBy'] !== $scope) {
                $skipped[] = $m;
                continue;
            }
            $valid = Modules::featureKeys($m);
            $want = array_values(array_filter($valid, fn ($k) => in_array($k, (array) ($submitted[$m] ?? []), true)));
            $own = $rows[$ref]['features.' . $m] ?? null;
            $keep = $locks === null || !$mayLock;
            $wantLock = $scope === 'account' && ($keep ? (bool) ($own['locked'] ?? false) : !empty($locks[$m]));

            $same = $want === $parent[$m]['keys'];
            if ($same && !$wantLock) {
                if ($own !== null) {
                    Setting::query()->where('scope_ref', $ref)->where('setting_key', 'features.' . $m)->delete();
                    $changed[] = $m;
                }
                continue;
            }
            if ($own === null || $own['value'] !== $want || (bool) $own['locked'] !== $wantLock) {
                $resolver->set($scope, $ids, 'features.' . $m, $want, $wantLock);
                $changed[] = $m;
            }
        }
        self::flush();
        return ['changed' => $changed, 'skipped' => $skipped];
    }

    /**
     * "Default" and "Apply preset": the hotel-type preset becomes the choice of this chain or property and its tree is set to
     * the preset's feature list. Modules locked by a higher level stay as they are. Own locks are kept.
     * @return array{changed:array,skipped:array}
     */
    public function applyPreset(string $scope, array $ids, string $preset, bool $mayLock): array
    {
        if (!Presets::exists($preset)) {
            throw new \InvalidArgumentException('Unknown preset.');
        }
        app(SettingsResolver::class)->set($scope, $ids, 'hotel.preset', $preset);
        self::flush();
        return $this->save($scope, $ids, Presets::all($preset), null, $mayLock);
    }
}
ST_EOF, 'Service: Settings tree (presets, inheritance, locks, plan and role check for every tile)');

    dah_put('app/Services/OptionService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\Language;
use App\Models\Setting;
use App\Support\SettingOptions;
use App\Support\SettingsMerge;

/**
 * System options of the Settings page (language, time zone, theme, AI assistant, offline, print, PDF, export, import,
 * sensitive export, retention, tax mode). Same inheritance and locks as the tree.
 */
class OptionService
{
    private static array $memo = [];

    public static function flush(): void
    {
        self::$memo = [];
    }

    /** @return array<string,array{value:string,source:string,locked:bool,lockedBy:?string}> */
    public function effective(?string $accountId, ?string $regionId, ?string $propertyId): array
    {
        $sig = ($accountId ?? '-') . '|' . ($regionId ?? '-') . '|' . ($propertyId ?? '-');
        if (!isset(self::$memo[$sig])) {
            $levels = SettingsMerge::levels($accountId, $regionId, $propertyId);
            $rows = SettingsMerge::load($levels, ['opt.']);
            $info = app(FeatureService::class)->accountInfo($accountId);
            $out = [];
            foreach (SettingOptions::all() as $name => $o) {
                $default = SettingOptions::defaultOf($name);
                // The hotel account carries its own starting language and time zone (set at registration).
                if ($name === 'language' && $accountId !== null) {
                    $default = (string) ($info['language'] ?? $default);
                }
                if ($name === 'timezone' && $accountId !== null) {
                    $default = (string) ($info['timezone'] ?? $default);
                }
                $m = SettingsMerge::merge($levels, $rows, SettingOptions::key($name), $default);
                $v = SettingOptions::clean($name, $m['value']);
                $out[$name] = ['value' => $v ?? $default, 'source' => $m['source'], 'locked' => $m['locked'], 'lockedBy' => $m['lockedBy']];
            }
            self::$memo[$sig] = $out;
        }
        return self::$memo[$sig];
    }

    /** One option for what the person is looking at now. */
    public function get(string $name): string
    {
        $c = SettingsMerge::contextIds();
        return $this->effective($c['account'], $c['region'], $c['property'])[$name]['value'] ?? SettingOptions::defaultOf($name);
    }

    /** The value somebody SAVED in Settings for this option (account, region or property), or null when nothing was saved. */
    public function chosen(string $name): ?string
    {
        $c = SettingsMerge::contextIds();
        $e = $this->effective($c['account'], $c['region'], $c['property'])[$name] ?? null;
        return ($e !== null && $e['source'] !== 'default') ? (string) $e['value'] : null;
    }

    /** True when an on/off option is on. */
    public function on(string $name): bool
    {
        return $this->get($name) === 'on';
    }

    /**
     * Saves options at one scope. Only differences from the level above are stored.
     * Returns ['changed' => [names], 'skipped' => [names locked above], 'invalid' => [names]].
     */
    public function save(string $scope, array $ids, array $values, array $locks, bool $mayLock): array
    {
        $levels = SettingsMerge::levelsUpTo($scope, $ids);
        $parentLevels = array_slice($levels, 0, -1);
        $rows = SettingsMerge::load($levels, ['opt.']);
        $accountId = $ids['account'] ?? null;
        $info = app(FeatureService::class)->accountInfo($accountId);
        $current = $this->effective($accountId, $scope === 'property' ? ($ids['region'] ?? null) : null, $scope === 'property' ? ($ids['property'] ?? null) : null);
        $parent = $scope === 'property'
            ? $this->effective($accountId, $ids['region'] ?? null, null)
            : $this->effective(null, null, null);
        $ref = $scope . ':' . ($ids[$scope] ?? '');
        $resolver = app(SettingsResolver::class);

        $changed = [];
        $skipped = [];
        $invalid = [];
        foreach (SettingOptions::all() as $name => $o) {
            if (!array_key_exists($name, $values)) {
                continue;
            }
            if ($current[$name]['locked'] && $current[$name]['lockedBy'] !== $scope) {
                $skipped[] = $name;
                continue;
            }
            $v = SettingOptions::clean($name, $values[$name]);
            if ($v !== null && $name === 'language' && !Language::query()->where('code', $v)->where('is_enabled', true)->exists()) {
                $v = null;
            }
            if ($v === null) {
                $invalid[] = $name;
                continue;
            }
            $key = SettingOptions::key($name);
            $own = $rows[$ref][$key] ?? null;
            $wantLock = $scope === 'account' && ($mayLock ? !empty($locks[$name]) : (bool) ($own['locked'] ?? false));

            $pv = $parent[$name]['value'];
            if ($scope === 'account' && in_array($name, ['language', 'timezone'], true)) {
                $pv = (string) ($info[$name] ?? $pv); // a chain's own starting language and zone come from its registration
            }
            if ($v === $pv && !$wantLock) {
                if ($own !== null) {
                    Setting::query()->where('scope_ref', $ref)->where('setting_key', $key)->delete();
                    $changed[] = $name;
                }
                continue;
            }
            if ($own === null || (string) $own['value'] !== $v || (bool) $own['locked'] !== $wantLock) {
                $resolver->set($scope, $ids, $key, $v, $wantLock);
                $changed[] = $name;
            }
        }
        self::flush();
        return ['changed' => $changed, 'skipped' => $skipped, 'invalid' => $invalid];
    }
}
ST_EOF, 'Service: system options with inheritance and locks');

    dah_put('app/Services/FormatService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\User;
use App\Support\SettingsMerge;
use App\Support\T;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

/**
 * Dates, times and numbers as the person expects to see them.
 * Everything is stored in UTC; it is shown in the person's own time zone:
 * person's zone -> property zone -> chain default -> UTC. Date format, 12/24-hour clock and week start come from Settings.
 */
class FormatService
{
    /** The time zone for a person (IANA name). */
    public function zoneFor(?User $user): string
    {
        $candidates = [];
        if ($user && !empty($user->timezone)) {
            $candidates[] = (string) $user->timezone;
        }
        $c = SettingsMerge::contextIds();
        $pid = $c['property'] ?? ($user->home_property_id ?? null);
        if ($pid) {
            $candidates[] = (string) DB::table('properties')->where('id', $pid)->value('timezone');
        }
        $candidates[] = app(OptionService::class)->get('timezone');
        foreach ($candidates as $z) {
            if ($z !== '' && in_array($z, DateTimeZone::listIdentifiers(), true)) {
                return $z;
            }
        }
        return 'UTC';
    }

    /** Pure: formats a UTC moment. $clock is '24' or '12'. */
    public static function render($utc, string $zone, string $dateFormat, string $clock, bool $withTime = true, bool $withZone = true): string
    {
        if ($utc === null || $utc === '') {
            return '-';
        }
        $d = $utc instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($utc)
            : new DateTimeImmutable((string) $utc, new DateTimeZone('UTC'));
        $d = $d->setTimezone(new DateTimeZone($zone));
        $out = $d->format($dateFormat);
        if ($withTime) {
            $out .= ' ' . $d->format($clock === '12' ? 'g:i a' : 'H:i');
            if ($withZone) {
                $out .= ' ' . $d->format('T');
            }
        }
        return $out;
    }

    public function dateTime($utc, ?User $user = null, bool $withZone = true): string
    {
        $o = app(OptionService::class);
        return self::render($utc, $this->zoneFor($user), $o->get('date_format'), $o->get('clock'), true, $withZone);
    }

    public function date($utc, ?User $user = null): string
    {
        return self::render($utc, $this->zoneFor($user), app(OptionService::class)->get('date_format'), '24', false, false);
    }

    /** Number with the grouping and decimal marks of the person's language (needs the PHP intl extension; plain format otherwise). */
    public function number(float|int $n, int $decimals = 2): string
    {
        if (class_exists(\NumberFormatter::class)) {
            try {
                $f = new \NumberFormatter(str_replace('-', '_', T::locale()), \NumberFormatter::DECIMAL);
                $f->setAttribute(\NumberFormatter::FRACTION_DIGITS, $decimals);
                $s = $f->format($n);
                if ($s !== false) {
                    return $s;
                }
            } catch (\Throwable $e) {
                // fall through
            }
        }
        return number_format((float) $n, $decimals, '.', ',');
    }
}
ST_EOF, 'Service: dates in the zone of the person, 12/24-hour clock, numbers by language');

    dah_put('app/Services/AssistantService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\User;
use App\Support\HelpIndex;
use App\Support\Modules;
use App\Support\T;
use Illuminate\Support\Facades\Http;

/**
 * The help assistant (basic, sub-phase 1.3). It answers "where do I find ..." questions about the screens this person may use.
 * It sends the Claude API only the question and the NAMES of the person's allowed sections - never guest, reservation,
 * payment, HR or financial data - and falls back to a built-in keyword help when there is no key or the call fails.
 * Drafting replies, suggesting rates and reports come in sub-phase 7.2; anything with money or messages will need a confirm button.
 */
class AssistantService
{
    /** The question with e-mail addresses, long numbers and long strings of digits removed, cut to 300 characters. */
    public static function clean(string $q): string
    {
        $q = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[e-mail removed]', $q) ?? $q;
        $q = preg_replace('/\+?\d[\d\s().\-]{4,}\d/', '[number removed]', $q) ?? $q;
        $q = trim(preg_replace('/\s+/u', ' ', $q) ?? $q);
        return mb_substr($q, 0, 300);
    }

    /** [module key => ['label' => translated name, 'url' => ..., 'features' => [[label, url|null, built]], 'phase' => x]] for this person. */
    public function structure(User $u): array
    {
        $features = app(FeatureService::class);
        $state = $features->forContext()['modules'];
        $out = [];
        foreach ($features->visibleModules($u) as $m) {
            $meta = Modules::all()[$m];
            $list = [];
            if (!empty($meta['admin'])) {
                $keys = Modules::featureKeys($m);
            } else {
                $keys = $state[$m]['keys'] ?? [];
            }
            foreach ($keys as $k) {
                $label = Modules::features($m)[$k] ?? $k;
                $built = isset(Modules::BUILT[$k]);
                $list[] = ['label' => $label, 'url' => $built ? route(Modules::BUILT[$k]) : route('module.feature', ['module' => $m, 'feature' => substr($k, strlen($m) + 1)]), 'built' => $built];
            }
            $out[$m] = [
                'label' => T::module($m),
                'url' => isset($meta['direct']) ? route($meta['direct']) : route('module.show', ['module' => $m]),
                'features' => $list,
                'phase' => $meta['phase'],
            ];
        }
        return $out;
    }

    /** Items for the keyword help: the fixed topics the person may use, then his modules and sub-features. */
    public function items(User $u, array $structure): array
    {
        $perm = app(PermissionService::class);
        $items = [];
        foreach (HelpIndex::topics() as [$words, $label, $route, $screen]) {
            if ($screen === null || $perm->can($u, $screen, 'view')) {
                $items[] = ['label' => $label, 'words' => implode(' ', $words), 'phrases' => implode('|', array_filter($words, fn ($w) => str_contains($w, ' '))), 'url' => route($route)];
            }
        }
        foreach ($structure as $m) {
            $items[] = ['label' => $m['label'], 'words' => implode(' ', array_column($m['features'], 'label')), 'url' => $m['url']];
            foreach ($m['features'] as $f) {
                $items[] = ['label' => $f['label'], 'words' => $m['label'], 'url' => $f['url']];
            }
        }
        return $items;
    }

    /** The system prompt: rules, language and the list of allowed sections. */
    public function systemPrompt(array $structure, string $languageName): string
    {
        $lines = [];
        foreach ($structure as $m) {
            $names = array_map(fn ($f) => $f['label'] . ($f['built'] ? '' : ' (not available yet, arrives in sub-phase ' . $m['phase'] . ')'), $m['features']);
            $lines[] = '- ' . $m['label'] . ($names ? ': ' . implode('; ', $names) : '');
        }
        return "You are the help assistant of Dahiinn, a hotel management system.\n"
            . "Answer only about the sections listed below. They are the only sections this person may use.\n"
            . "Answer in " . $languageName . ". Use 150 words or fewer. Do not invent features. If a section is marked not available yet, say so.\n"
            . "Do not give legal or tax advice. You cannot see guest, reservation, payment, staff or financial data; if asked for it, say so and name the screen where the person can look it up.\n"
            . "Sections:\n" . implode("\n", $lines);
    }

    /** @return array{answer:string,links:array,source:string} source is 'ai' or 'help' */
    public function ask(User $u, string $question, string $languageName): array
    {
        $q = self::clean($question);
        $structure = $this->structure($u);
        $links = HelpIndex::search($q, $this->items($u, $structure));

        $key = (string) config('dahiinn.anthropic.key', '');
        $plan = app(FeatureService::class)->accountInfo(app(\App\Support\TenantContext::class)->accountId());
        if ($key !== '' && $q !== '' && $plan['ai']) {
            try {
                $res = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])
                    ->timeout(20)
                    ->post('https://api.anthropic.com/v1/messages', [
                        'model' => (string) config('dahiinn.anthropic.model', 'claude-sonnet-5-5'),
                        'max_tokens' => 500,
                        'system' => $this->systemPrompt($structure, $languageName),
                        'messages' => [['role' => 'user', 'content' => $q]],
                    ]);
                if ($res->successful()) {
                    $text = trim((string) ($res->json('content.0.text') ?? ''));
                    if ($text !== '') {
                        return ['answer' => $text, 'links' => $links, 'source' => 'ai'];
                    }
                }
            } catch (\Throwable $e) {
                // fall back to the built-in help below; the key is never written to a log
            }
        }

        $answer = $links
            ? 'These sections may help:'
            : 'I could not find that in your sections. Try the Settings page, My Account or the tiles on Home.';
        return ['answer' => $answer, 'links' => $links, 'source' => 'help'];
    }
}
ST_EOF, 'Service: help assistant (Claude API with privacy rules, keyword help as fallback)');

    dah_put('app/Http/Middleware/ApplyLocale.php', <<<'ST_EOF'
<?php

namespace App\Http\Middleware;

use App\Services\FeatureService;
use App\Services\OptionService;
use App\Support\T;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

/**
 * Sets the language of the screens (person -> language saved in Settings -> English), the writing direction (right-to-left for
 * Arabic, Urdu, Persian, Pashto and Shahmukhi), the theme and the help assistant switch for every signed-in page.
 */
class ApplyLocale
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user) {
            $ctx = app(TenantContext::class);
            $opts = app(OptionService::class);
            $hasAccount = $ctx->accountId() !== null;

            // English is the default. Only the person's own choice (My Account), or a language that head office or the
            // hotel has saved in Settings, changes it. The address book language of a property never switches the screens.
            $chain = [$user->locale, $hasAccount ? $opts->chosen('language') : null, 'en'];
            T::setChain($chain);

            $theme = (string) ($user->theme ?: ($hasAccount ? $opts->get('theme') : 'auto'));
            if (!in_array($theme, ['auto', 'light', 'dark'], true)) {
                $theme = 'auto';
            }

            $ai = $hasAccount && $opts->on('ai_assistant') && app(FeatureService::class)->accountInfo($ctx->accountId())['ai'];

            View::share('ui', [
                'locale' => T::locale(),
                'dir' => T::direction(),
                'theme' => $theme,
                'layout' => in_array((string) $user->layout, ['tiles', 'sidebar'], true) ? (string) $user->layout : 'tiles',
                'ai' => $ai,
            ]);
        }
        return $next($request);
    }
}
ST_EOF, 'Middleware: language, writing direction, theme and assistant switch for every page');

    dah_put('app/Http/Middleware/EnsureModuleAccess.php', <<<'ST_EOF'
<?php

namespace App\Http\Middleware;

use App\Services\FeatureService;
use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Server-side block for the module pages: the tile, the sub-feature, the plan and the person's permission are all checked
 * here, so hiding a tile is never the only protection. Later modules use the same alias on their own routes
 * (dahiinn.module with the route parameters {module} and {feature}).
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next)
    {
        $params = $request->route()->parameters();
        $module = (string) ($params['module'] ?? '');
        $feature = $params['feature'] ?? null;

        if (!Modules::has($module)) {
            abort(404);
        }
        $fkey = null;
        if ($feature !== null && $feature !== '') {
            $fkey = $module . '.' . $feature;
            if (!isset(Modules::features($module)[$fkey])) {
                abort(404);
            }
        }

        $why = app(FeatureService::class)->denial(Auth::user(), $module, $fkey);
        if ($why !== null) {
            abort(403, match ($why) {
                'off' => 'This section is switched off in Settings.',
                'plan' => 'Your plan does not include this section.',
                default => 'You do not have permission for this section.',
            });
        }
        return $next($request);
    }
}
ST_EOF, 'Middleware: server-side guard of module and sub-feature pages');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far.');
}

/* ===================== END OF PART 1 of 3 - continue with part 2 ===================== */

/* ====================================================================== */
/* PART 2 of 3 - (Dahiinn P1.S3) controllers, routes, pages, CSS, JavaScript */
/* ====================================================================== */

function dah_files_web_php(): void
{
    dah_head('Writing controllers and routes');

    dah_put('app/Http/Controllers/HomeController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\HotelAccount;
use App\Models\Property;
use App\Services\FeatureService;
use App\Services\PlanLimitService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The signed-in start page: the grid of module tiles (6 columns, alphabetical in the person's language) and the property switcher. */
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

        // Only sections that are ticked in Settings, allowed by the plan and allowed for this role are built at all,
        // so the grid has no holes: the other tiles simply move up. The same list feeds the side menu of the web view.
        $tiles = \App\Support\Nav::tree($user);

        return view('app.home', compact('account', 'properties', 'usage', 'limits', 'tiles'));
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
ST_EOF, 'Controller: Home grid of tiles (alphabetical, no gaps) and property switcher');

    dah_put('app/Http/Controllers/ModuleController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\HotelAccount;
use App\Models\Property;
use App\Services\FeatureService;
use App\Services\FormatService;
use App\Support\Modules;
use App\Support\T;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;

/**
 * The dashboard page of every Home tile and a page for every sub-feature. Access is checked by the dahiinn.module middleware.
 * Until the real screens of a module arrive (the sub-phase is named on the page) its sub-features open an honest placeholder:
 * nothing on these pages is invented data.
 */
class ModuleController extends Controller
{
    /** Where a sub-feature that is not built yet is planned, when that differs from its module. */
    private const PHASE_OVERRIDE = [
        'chain.regions_clusters' => '7.4',
        'chain.transfers_stock_staff' => '3.2',
        'chain.chain_dashboard' => '7.4',
        'chain.property_comparison' => '7.4',
    ];

    public function show(string $module)
    {
        $meta = Modules::all()[$module];
        if (isset($meta['direct'])) {
            return redirect()->route($meta['direct']);
        }

        $user = Auth::user();
        $ctx = app(TenantContext::class);
        $state = app(FeatureService::class)->forContext()['modules'][$module] ?? null;
        $keys = !empty($meta['admin']) ? Modules::featureKeys($module) : ($state['keys'] ?? []);
        $labels = Modules::features($module);

        $features = [];
        foreach ($keys as $k) {
            $slug = substr($k, strlen($module) + 1);
            $features[] = [
                'label' => $labels[$k],
                'url' => isset(Modules::BUILT[$k]) ? route(Modules::BUILT[$k]) : route('module.feature', ['module' => $module, 'feature' => $slug]),
                'built' => isset(Modules::BUILT[$k]),
                'phase' => self::PHASE_OVERRIDE[$k] ?? $meta['phase'],
            ];
        }

        // The only real numbers on a dashboard in 1.3 are the ones that already exist.
        $facts = [];
        if ($module === 'chain') {
            $facts['Properties you can see'] = (string) Property::query()->count();
        }
        if ($module === 'profile' && $ctx->accountId()) {
            $a = HotelAccount::query()->with('plan')->find($ctx->accountId());
            if ($a) {
                $fmt = app(FormatService::class);
                $facts['Hotel or chain'] = (string) $a->name;
                $facts['Type'] = $a->account_type === 'chain' ? 'Chain / group' : 'Independent hotel';
                $facts['Plan'] = $a->plan ? (string) $a->plan->name : '-';
                $facts['Trial ends'] = $a->trial_ends_at ? $fmt->date($a->trial_ends_at, $user) : '-';
                $facts['Web address'] = (string) ($a->slug ?? '-');
            }
        }

        return view('modules.show', [
            'module' => $module,
            'title' => T::module($module),
            'phase' => $meta['phase'],
            'features' => $features,
            'facts' => $facts,
        ]);
    }

    public function feature(string $module, string $feature)
    {
        $fkey = $module . '.' . $feature;
        if (isset(Modules::BUILT[$fkey])) {
            return redirect()->route(Modules::BUILT[$fkey]);
        }
        $meta = Modules::all()[$module];

        return view('modules.feature', [
            'module' => $module,
            'moduleTitle' => T::module($module),
            'label' => Modules::features($module)[$fkey],
            'phase' => self::PHASE_OVERRIDE[$fkey] ?? $meta['phase'],
        ]);
    }
}
ST_EOF, 'Controller: module dashboards and sub-feature pages');

    dah_put('app/Http/Controllers/HotelSettingsController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Language;
use App\Models\Property;
use App\Services\AuditService;
use App\Services\FeatureService;
use App\Services\OptionService;
use App\Services\PermissionService;
use App\Support\Modules;
use App\Support\Presets;
use App\Support\SettingOptions;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * The Settings page of a hotel or chain: the feature tree (module -> sub-features), presets, system options,
 * inheritance chain -> property and head-office locks. (The platform's own settings are in the platform console.)
 * Who may look (view), change (edit) and lock (approve) is decided by the "settings" permission and its reach.
 */
class HotelSettingsController extends Controller
{
    /** The scopes this person may look at or change: 'account' (the whole chain) and/or single properties. */
    private function choices(bool $forEdit): array
    {
        $user = Auth::user();
        $perm = app(PermissionService::class);
        $ctx = app(TenantContext::class);
        $action = $forEdit ? 'edit' : 'view';
        $out = [];

        $props = $ctx->runCombined(fn () => Property::query()->orderBy('name')->get(['id', 'name', 'city', 'region_id'])->all());
        $allowedIds = $perm->propertyIds($user, 'settings', $action);

        $level = $perm->level($user, 'settings', $action);
        if ($level === 'all' && in_array($user->scope, ['platform', 'account'], true)) {
            $out['account'] = ['label' => 'The whole chain (every property inherits this)', 'region' => null, 'property' => null];
        }
        foreach ($props as $p) {
            if (in_array((string) $p->id, $allowedIds, true)) {
                $out[(string) $p->id] = ['label' => 'Property: ' . $p->name . ($p->city ? ' - ' . $p->city : ''), 'region' => $p->region_id ? (string) $p->region_id : null, 'property' => (string) $p->id];
            }
        }
        return $out;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $perm = app(PermissionService::class);
        $ctx = app(TenantContext::class);
        $accountId = $perm->accountOf($user);
        abort_if($accountId === null, 403, 'Settings belong to a hotel or chain. Open a hotel workspace first.');

        $canEdit = $perm->can($user, 'settings', 'edit');
        $choices = $this->choices($canEdit);
        if (!$choices && $canEdit) {
            $canEdit = false;
            $choices = $this->choices(false);
        }
        abort_if(!$choices, 403, 'No property is assigned to you.');

        $scopeValue = (string) $request->query('scope', '');
        if (!isset($choices[$scopeValue])) {
            $pid = $ctx->propertyId();
            $scopeValue = ($pid !== null && isset($choices[$pid]) && !isset($choices['account'])) ? $pid : (string) array_key_first($choices);
        }
        $c = $choices[$scopeValue];
        $isAccount = $scopeValue === 'account';

        $features = app(FeatureService::class)->effective($accountId, $c['region'], $c['property']);
        $options = app(OptionService::class)->effective($accountId, $c['region'], $c['property']);
        $info = app(FeatureService::class)->accountInfo($accountId);
        $mayLock = $canEdit && $isAccount && $perm->can($user, 'settings', 'approve') && in_array($user->scope, ['platform', 'account'], true);

        $grouped = [];
        foreach (SettingOptions::all() as $name => $o) {
            $grouped[$o['group']][$name] = $o;
        }

        return view('settings.index', [
            'choices' => $choices,
            'scopeValue' => $scopeValue,
            'isAccount' => $isAccount,
            'canEdit' => $canEdit,
            'mayLock' => $mayLock,
            'tree' => Modules::tree(),
            'state' => $features['modules'],
            'preset' => $features['preset'],
            'presets' => Presets::LABELS,
            'groups' => $grouped,
            'options' => $options,
            'info' => $info,
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name', 'native_name']),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(Request $request, AuditService $audit)
    {
        $user = Auth::user();
        $perm = app(PermissionService::class);
        $accountId = $perm->accountOf($user);
        abort_if($accountId === null, 403);

        $choices = $this->choices(true);
        $scopeValue = (string) $request->input('scope', '');
        abort_unless(isset($choices[$scopeValue]), 403, 'You may not change the settings of that place.');

        $c = $choices[$scopeValue];
        $scope = $scopeValue === 'account' ? 'account' : 'property';
        $ids = ['account' => $accountId, 'region' => $c['region'], 'property' => $c['property']];
        $mayLock = $scope === 'account' && $perm->can($user, 'settings', 'approve') && in_array($user->scope, ['platform', 'account'], true);

        $features = app(FeatureService::class);
        $options = app(OptionService::class);
        $action = (string) $request->input('action', 'save');
        $log = ['scope' => $scope];
        $message = 'Settings were saved.';
        $skipped = [];

        try {
            if ($action === 'default' || $action === 'preset') {
                $preset = $action === 'preset' ? (string) $request->input('preset', '') : $features->effective($accountId, $c['region'], $scope === 'property' ? $c['property'] : null)['preset'];
                if (!Presets::exists($preset)) {
                    return back()->withErrors(['preset' => 'Choose one of the hotel types.'])->withInput();
                }
                $r = $features->applyPreset($scope, $ids, $preset, $mayLock);
                $skipped = $r['skipped'];
                $log += ['preset' => $preset, 'modules_changed' => $r['changed']];
                $message = 'The feature tree now follows "' . Presets::LABELS[$preset] . '".';
            } else {
                $f = $features->save($scope, $ids, (array) $request->input('f', []), (array) $request->input('lock', []), $mayLock);
                $o = $options->save($scope, $ids, (array) $request->input('o', []), (array) $request->input('olock', []), $mayLock);
                $skipped = $f['skipped'];
                $log += ['modules_changed' => $f['changed'], 'options_changed' => $o['changed']];
                if ($o['invalid']) {
                    $message .= ' These options were not valid and were left as they were: ' . implode(', ', array_map(fn ($n) => SettingOptions::all()[$n]['label'], $o['invalid'])) . '.';
                }
                if ($o['skipped']) {
                    $skipped = array_merge($skipped, array_map(fn ($n) => 'option ' . $n, $o['skipped']));
                }
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['settings' => $e->getMessage()]);
        }

        FeatureService::flush();
        OptionService::flush();
        if ($log['scope'] && (!empty($log['modules_changed']) || !empty($log['options_changed']) || isset($log['preset']))) {
            $audit->log('settings.updated', null, $log, $accountId, $c['property']);
        }

        $redirect = redirect()->route('settings.index', ['scope' => $scopeValue])->with('ok', $message);
        if ($skipped) {
            $redirect->with('warn', 'Some items are locked by head office and were not changed.');
        }
        return $redirect;
    }
}
ST_EOF, 'Controller: Settings page (tree, hotel type, options, locks)');

    dah_put('app/Http/Controllers/AssistantController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Language;
use App\Services\AssistantService;
use App\Services\FeatureService;
use App\Services\OptionService;
use App\Support\T;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The floating help assistant. Switchable in Settings (and by plan); the question is cleaned before it leaves the server. */
class AssistantController extends Controller
{
    public function ask(Request $request, AssistantService $assistant)
    {
        $ctx = app(TenantContext::class);
        $on = $ctx->accountId() !== null
            && app(OptionService::class)->on('ai_assistant')
            && app(FeatureService::class)->accountInfo($ctx->accountId())['ai'];
        if (!$on) {
            return response()->json(['answer' => 'The help assistant is switched off for your hotel.', 'links' => [], 'source' => 'off'], 403);
        }

        $d = $request->validate(['question' => ['required', 'string', 'min:2', 'max:600']]);
        $language = (string) (Language::query()->where('code', T::locale())->value('name') ?: 'English');

        return response()->json($assistant->ask(Auth::user(), $d['question'], $language));
    }
}
ST_EOF, 'Controller: help assistant endpoint');

    dah_put('app/Http/Controllers/MyAccountController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Language;
use App\Services\AuditService;
use App\Services\IdentityService;
use App\Services\LoginHistoryService;
use App\Support\PasswordPolicy;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * The Account page: every signed-in person manages his own profile and password here and nowhere else
 * (nobody manages himself through the people screens).
 */
class MyAccountController extends Controller
{
    public function show(LoginHistoryService $history)
    {
        $user = Auth::user();
        return view('account.show', [
            'user' => $user,
            'roleLabel' => Roles::label((string) $user->role_key),
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name', 'native_name']),
            'timezones' => \DateTimeZone::listIdentifiers(),
            'events' => $history->recentFor($user, 15),
            'eventNames' => LoginHistoryService::EVENTS,
        ]);
    }

    public function update(Request $request, AuditService $audit)
    {
        $user = Auth::user();
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40', Rule::unique('users', 'phone')->ignore($user->id)],
            'locale' => ['nullable', 'exists:languages,code'],
            'timezone' => ['nullable', 'timezone'],
            'theme' => ['nullable', 'in:auto,light,dark'],
        ]);

        $user->forceFill([
            'name' => trim($d['name']),
            'email' => ($d['email'] ?? null) ?: null,
            'phone' => ($d['phone'] ?? null) ?: null,
            'locale' => ($d['locale'] ?? null) ?: $user->locale,
            'timezone' => ($d['timezone'] ?? null) ?: $user->timezone,
            'theme' => ($d['theme'] ?? null) ?: $user->theme,
        ]);
        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed) {
            $audit->log('user.profile_updated', $user, ['changed' => $changed], $user->hotel_account_id, $user->home_property_id);
        }
        return redirect()->route('account.show')->with('ok', 'Your details were saved.');
    }

    /** The theme button in the header: saves the person's choice (light or dark) and returns to the same page. */
    public function theme(Request $request)
    {
        $d = $request->validate(['theme' => ['required', 'in:auto,light,dark']]);
        $user = Auth::user();
        $user->forceFill(['theme' => $d['theme']])->save();
        return back();
    }

    /** The look switch: "tiles" (tile view) or "sidebar" (web view with a left menu). Saved for the person, used on every page. */
    public function layout(Request $request)
    {
        $d = $request->validate(['layout' => ['required', 'in:tiles,sidebar']]);
        $user = Auth::user();
        $user->forceFill(['layout' => $d['layout']])->save();
        return back();
    }

    public function passwordForm()
    {
        $user = Auth::user();
        return view('account.password', ['forced' => (bool) $user->must_change_password, 'hint' => PasswordPolicy::hint()]);
    }

    public function passwordUpdate(Request $request, IdentityService $identity)
    {
        $d = $request->validate([
            'current_password' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:100', 'confirmed'],
        ]);

        $identity->changeOwnPassword(Auth::user(), $d['current_password'], $d['password'], $request, $request->session()->getId());

        return redirect()->route('home')->with('ok', 'Your password was changed. Your other sign-ins on other devices were ended.');
    }
}
ST_EOF, 'Controller: My Account (adds theme) and Change Password');

    dah_put('routes/web.php', <<<'ST_EOF'
<?php

use App\Http\Controllers\MyAccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HotelSettingsController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\Platform\AccountController;
use App\Http\Controllers\Platform\ActivityController;
use App\Http\Controllers\Platform\DashboardController;
use App\Http\Controllers\LoginHistoryController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\Platform\PlanController;
use App\Http\Controllers\Platform\SettingsController;
use App\Http\Controllers\Platform\SignInController;
use App\Http\Controllers\Platform\UserController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\StructureController;
use App\Http\Controllers\UserAccessController;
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

// ---- Signed in: idle timeout, forced password change, tenant context, then the permission of each screen ---------
Route::middleware(['auth', 'dahiinn.active', 'dahiinn.idle', 'dahiinn.context', 'dahiinn.locale', 'dahiinn.password'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/switch-property', [HomeController::class, 'switchProperty'])->name('property.switch');

    // Your own account: every signed-in person, no permission needed (nobody manages himself anywhere else).
    Route::get('/account', [MyAccountController::class, 'show'])->name('account.show');
    Route::put('/account', [MyAccountController::class, 'update'])->name('account.update');
    Route::get('/account/password', [MyAccountController::class, 'passwordForm'])->name('account.password');
    Route::put('/account/password', [MyAccountController::class, 'passwordUpdate'])->name('account.password.update');
    Route::post('/account/theme', [MyAccountController::class, 'theme'])->name('account.theme');
    Route::post('/account/layout', [MyAccountController::class, 'layout'])->name('account.layout');

    // Help assistant (the switch, the plan and the cleaning of the question are checked inside)
    Route::post('/assistant', [AssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');

    // Module dashboards and sub-feature pages: tile, plan, permission and Settings tree are checked by dahiinn.module
    Route::get('/m/{module}', [ModuleController::class, 'show'])->where('module', '[a-z_]+')->middleware('dahiinn.module')->name('module.show');
    Route::get('/m/{module}/{feature}', [ModuleController::class, 'feature'])->where(['module' => '[a-z_]+', 'feature' => '[a-z0-9_]+'])->middleware('dahiinn.module')->name('module.feature');

    // Settings of the hotel or chain
    Route::get('/settings', [HotelSettingsController::class, 'index'])->middleware('dahiinn.can:settings,view')->name('settings.index');
    Route::put('/settings', [HotelSettingsController::class, 'update'])->middleware('dahiinn.can:settings,edit')->name('settings.update');

    // Chain & Properties
    Route::middleware('dahiinn.can:properties,view')->group(function () {
        Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
    });
    Route::middleware('dahiinn.can:properties,add')->group(function () {
        Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
        Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
    });
    Route::middleware('dahiinn.can:properties,edit')->group(function () {
        Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->name('properties.edit');
        Route::put('/properties/{property}', [PropertyController::class, 'update'])->name('properties.update');
        Route::post('/properties/{property}/structure/{type}', [StructureController::class, 'store'])
            ->where('type', 'outlets|departments|stores')->name('structure.store');
        Route::delete('/structure/{type}/{id}', [StructureController::class, 'destroy'])
            ->where('type', 'outlets|departments|stores')->name('structure.destroy');
    });
    Route::post('/properties/{property}/status', [PropertyController::class, 'status'])->middleware('dahiinn.can:properties,approve')->name('properties.status');
    Route::middleware('dahiinn.can:properties,delete')->group(function () {
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');
        Route::post('/properties/{id}/restore', [PropertyController::class, 'restore'])->name('properties.restore');
    });

    // Users & Access
    Route::get('/access/users', [UserAccessController::class, 'index'])->middleware('dahiinn.can:users,view')->name('access.users.index');
    Route::middleware('dahiinn.can:users,add')->group(function () {
        Route::get('/access/users/create', [UserAccessController::class, 'create'])->name('access.users.create');
        Route::post('/access/users', [UserAccessController::class, 'store'])->name('access.users.store');
    });
    Route::middleware('dahiinn.can:users,edit')->group(function () {
        Route::get('/access/users/{id}/edit', [UserAccessController::class, 'edit'])->name('access.users.edit');
        Route::put('/access/users/{id}', [UserAccessController::class, 'update'])->name('access.users.update');
        Route::post('/access/users/{id}/status', [UserAccessController::class, 'status'])->name('access.users.status');
        Route::post('/access/users/{id}/reset-password', [UserAccessController::class, 'resetPassword'])->name('access.users.reset');
        Route::get('/access/users/{id}/permissions', [PermissionController::class, 'user'])->name('access.users.permissions');
        Route::put('/access/users/{id}/permissions', [PermissionController::class, 'updateUser'])->name('access.users.permissions.update');
        Route::post('/access/users/{id}/permissions/reset', [PermissionController::class, 'resetUser'])->name('access.users.permissions.reset');
    });
    Route::middleware('dahiinn.can:users,delete')->group(function () {
        Route::delete('/access/users/{id}', [UserAccessController::class, 'destroy'])->name('access.users.destroy');
        Route::post('/access/users/{id}/restore', [UserAccessController::class, 'restore'])->name('access.users.restore');
    });

    // Roles & Permissions
    Route::middleware('dahiinn.can:roles,view')->group(function () {
        Route::get('/access/roles', [PermissionController::class, 'roles'])->name('access.roles.index');
        Route::get('/access/roles/{role}', [PermissionController::class, 'role'])->where('role', '[a-z_]+')->name('access.roles.show');
    });
    Route::middleware('dahiinn.can:roles,edit')->group(function () {
        Route::put('/access/roles/{role}', [PermissionController::class, 'updateRole'])->where('role', '[a-z_]+')->name('access.roles.update');
        Route::post('/access/roles/{role}/reset', [PermissionController::class, 'resetRole'])->where('role', '[a-z_]+')->name('access.roles.reset');
    });

    // Sign-in history
    Route::get('/access/history', [LoginHistoryController::class, 'index'])->middleware('dahiinn.can:login_history,view')->name('access.history.index');
    Route::get('/access/history/export', [LoginHistoryController::class, 'export'])->middleware('dahiinn.can:login_history,export')->name('access.history.export');
});

// ---- Platform console: Platform Owner (Original) and (Staff) only ---------------------------------------------
Route::middleware(['auth', 'dahiinn.active', 'dahiinn.idle', 'dahiinn.context', 'dahiinn.locale', 'dahiinn.password', 'dahiinn.platform'])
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
        Route::post('/users/{id}/reset-password', [UserController::class, 'reset'])->name('users.reset');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');

        Route::get('/sign-ins', [SignInController::class, 'index'])->name('signins');

        Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
        Route::post('/activity/verify', [ActivityController::class, 'verify'])->name('activity.verify');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });
ST_EOF, 'Routes: adds Settings, module pages, assistant, theme');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far.');
}

function dah_files_views(): void
{
    dah_head('Writing pages, CSS and JavaScript');

    dah_put('public/css/dahiinn.css', <<<'ST_EOF'
:root {
    --bg: #eef3f8;
    --card: #ffffff;
    --text: #1b2433;
    --muted: #667085;
    --line: #dde3ee;
    --brand: #0f6fd6;
    --brand-2: #0a4fa0;
    --brand-text: #ffffff;
    --tile: #2a72a1;
    --tile-hover: #215d86;
    --tile-ink: #1f5f8f;
    --grey-btn: #7f8c8d;
    --ok: #12805c;
    --ok-bg: #e3f6ee;
    --warn: #a15c07;
    --warn-bg: #fff3dc;
    --danger: #c0262d;
    --danger-bg: #fdeaea;
    --shadow: 0 1px 2px rgba(16, 24, 40, .06), 0 4px 12px rgba(16, 24, 40, .05);
    --radius: 12px;
    --font: system-ui, -apple-system, "Segoe UI", Roboto, Tahoma, "Noto Sans", "Noto Sans Arabic", "Noto Naskh Arabic", "Noto Nastaliq Urdu", "Noto Sans Devanagari", "Noto Sans Bengali", "Noto Sans Tamil", "Noto Sans Telugu", "Noto Sans Gurmukhi", "Noto Sans Thai", "Noto Sans SC", "Noto Sans JP", "Noto Sans KR", "Microsoft YaHei", "Yu Gothic", "Malgun Gothic", "Nirmala UI", "Leelawadee UI", Arial, sans-serif;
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
        --tile-ink: #7dbcf0;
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
    --tile-ink: #7dbcf0;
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

/* ---- sub-phase 1.2: tiles, matrix, secrets ---- */
.grid.cols-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); }
.tiles .tile { display: flex; flex-direction: column; gap: 6px; color: var(--text); min-height: 96px; }
.tiles .tile:hover { border-color: var(--brand); text-decoration: none; }
.center { text-align: center !important; }
.small { font-size: .78rem; }
table.matrix td, table.matrix th { vertical-align: middle; }
table.matrix input[type=checkbox] { width: 18px; height: 18px; }
.checks { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 6px 14px; }
code.secret { font-size: 1.15rem; padding: 4px 10px; letter-spacing: .5px; user-select: all; }
[hidden] { display: none !important; }
@media (max-width: 1000px) { .grid.cols-5 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) { .grid.cols-5 { grid-template-columns: 1fr; } }

/* ---- sub-phase 1.3: Home grid, module pages, Settings tree, theme, right-to-left, help assistant ---- */

/* Home: exactly 6 equal, compact columns on a laptop, so the whole grid is visible without scrolling. Tiles that are not allowed are never built, so the rest move up and leave no hole.
   One plain colour, writing only: no icons, no gradients, no lines. */
.home-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; grid-auto-flow: row; }
.home-tile { display: flex; align-items: center; justify-content: center; min-height: 62px; padding: 6px 10px; text-align: center; background: var(--tile); color: #fff; font-weight: 600; font-size: .9rem; line-height: 1.25; border-radius: 9px; text-decoration: none; transition: background .12s ease; }
.home-tile:hover { background: var(--tile-hover); color: #fff; text-decoration: none; }
.home-tile:focus-visible { outline: 3px solid var(--tile-ink); outline-offset: 2px; }
.home-tile .name { overflow-wrap: anywhere; }
@media (max-width: 1199px) { .home-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); } }
@media (max-width: 999px) { .home-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
@media (max-width: 799px) { .home-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 599px) { .home-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; } .home-tile { min-height: 60px; font-size: .88rem; } }

/* Heading of Home and the look switch (Tile view / Web view) */
.home-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
.home-head h1 { margin: 0; }
.home-head.hero { max-width: none; margin: 0 0 20px; text-align: start; padding: 18px 22px; border-radius: 12px; background: var(--card); border: 1px solid var(--line); border-inline-start: 5px solid var(--tile); }
.home-head.hero h1 { font-size: 1.6rem; }
.seg { display: inline-flex; padding: 3px; gap: 2px; margin: 0; background: var(--bg); border-radius: 999px; box-shadow: inset 0 0 0 1px var(--line); }
.seg button { font: inherit; font-weight: 600; font-size: .88rem; padding: 6px 16px; border: 0; border-radius: 999px; background: transparent; color: var(--muted); cursor: pointer; }
.seg button.on { background: var(--tile); color: #fff; }
.seg button:not(.on):hover { color: var(--text); }

/* Header buttons: solid blue, logout grey (as in the sample screen) */
.brand { color: var(--tile-ink); }
.toplink { background: var(--tile); border: 0; color: #fff; border-radius: 10px; padding: 9px 18px; font-weight: 600; }
.toplink:hover { background: var(--tile-hover); color: #fff; text-decoration: none; }
.toplink.logout { background: var(--grey-btn); }
.toplink.logout:hover { background: #667477; }
.topright { gap: 10px; }
.navtoggle { display: none; border: 0; background: var(--tile); color: #fff; font-weight: 600; border-radius: 10px; padding: 8px 14px; cursor: pointer; }

/* TILE VIEW (whole site): the header, the Back/Home bar and the page sit in ONE white rounded panel on the soft blue page (as in the sample screen) */
.layout-tiles .topbar { position: static; max-width: 1440px; margin: 18px auto 0; padding: 22px 26px 8px; border: 0; border-radius: 16px 16px 0 0; box-shadow: var(--shadow); }
.layout-tiles .welcome { font-size: 1rem; }
.layout-tiles .welcome strong a { font-size: 1.6rem; font-weight: 800; color: var(--tile-ink); }
.layout-tiles .toplink { padding: 11px 20px; border-radius: 10px; font-size: .98rem; }
.layout-tiles .pagebar { max-width: 1440px; margin: 0 auto; padding: 8px 26px 0; background: var(--card); box-shadow: var(--shadow); }
.layout-tiles .container { max-width: 1440px; margin: 0 auto 40px; padding: 10px 26px 28px; background: var(--card); border-radius: 0 0 16px 16px; box-shadow: var(--shadow); }
.layout-tiles .banner { max-width: 1440px; margin: 14px auto 0; border-radius: 10px; }

/* WEB VIEW (whole site): full-width header, left menu, the page fills the rest */
.layout-sidebar .topbar { position: sticky; top: 0; z-index: 40; border-radius: 0; box-shadow: 0 1px 0 var(--line); }
.layout-sidebar .container { max-width: none; padding: 24px 32px 48px; }
.layout-sidebar .pagebar { max-width: none; padding: 16px 32px 0; }
.app-shell { display: grid; grid-template-columns: 276px minmax(0, 1fr); align-items: start; }
.sidebar { position: sticky; top: var(--topbar-h, 58px); height: calc(100vh - var(--topbar-h, 58px)); overflow-y: auto; padding: 14px 12px 24px; background: var(--card); border-inline-end: 1px solid var(--line); }
.sb-search { margin-bottom: 10px; }
.sb-title { margin: 16px 10px 6px; font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
.sb-link, .sb-group > summary { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 8px; color: var(--text); text-decoration: none; cursor: pointer; list-style: none; }
.sb-group > summary::-webkit-details-marker { display: none; }
.sb-link:hover, .sb-group > summary:hover { background: var(--bg); text-decoration: none; }
.sb-link.active, .sb-group.active > summary { background: var(--tile); color: #fff; font-weight: 700; }
.sb-link .lbl, .sb-group .lbl { flex: 1; min-width: 0; overflow-wrap: anywhere; font-size: .92rem; }
.sb-group .cnt { font-size: .72rem; opacity: .75; }
.sb-group > summary::after { content: ""; width: 7px; height: 7px; border-inline-end: 2px solid currentColor; border-block-end: 2px solid currentColor; opacity: .55; transform: rotate(45deg); transition: transform .15s; }
.sb-group[open] > summary::after { transform: rotate(-135deg); }
.sb-sub { display: flex; flex-direction: column; margin: 2px 0 8px 14px; margin-inline: 14px 0; padding-inline-start: 10px; border-inline-start: 2px solid var(--line); }
.sb-sub a { padding: 5px 10px; border-radius: 6px; color: var(--muted); font-size: .88rem; text-decoration: none; }
.sb-sub a:hover { color: var(--text); background: var(--bg); }
.sb-sub a.active { color: var(--tile-ink); font-weight: 700; background: color-mix(in srgb, var(--tile) 12%, transparent); }
.sb-sub .soon { display: inline-block; width: 6px; height: 6px; margin-inline-start: 6px; border-radius: 50%; background: var(--muted); opacity: .45; vertical-align: middle; }
.layout-sidebar .content { min-width: 0; }

/* Web view Home: directory of sections */
.sec-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; }
.sec-card { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; }
.sec-card h3 { margin: 0 0 6px; }
.sec-card h3 a { color: var(--tile-ink); }
.sec-card ul { list-style: none; margin: 0; padding: 0; }
.sec-card li a { display: block; padding: 3px 0; color: var(--text); font-size: .92rem; }
.sec-card li a:hover { color: var(--tile-ink); }
.sec-card .more { display: inline-block; margin-top: 6px; font-size: .88rem; font-weight: 600; }
.feature-table td:first-child { font-weight: 600; }

@media (max-width: 899px) {
    .navtoggle { display: inline-flex; }
    .app-shell { grid-template-columns: minmax(0, 1fr); }
    .sidebar { position: fixed; z-index: 60; top: var(--topbar-h, 58px); inset-inline-start: 0; width: 300px; max-width: 86vw; transform: translateX(-105%); transition: transform .2s ease; box-shadow: var(--shadow); }
    [dir="rtl"] .sidebar { transform: translateX(105%); }
    .nav-open .sidebar { transform: none; }
    .layout-sidebar .container, .layout-sidebar .pagebar { padding-inline: 16px; }
    .layout-tiles .topbar, .layout-tiles .pagebar, .layout-tiles .container { margin-inline: 10px; }
}

/* Module pages */
.feature-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
.feature-grid .feature { display: flex; flex-direction: column; gap: 8px; align-items: flex-start; color: var(--text); }
.feature-grid .feature:hover { text-decoration: none; border-color: var(--brand); }
.btn[aria-disabled="true"] { opacity: .55; cursor: not-allowed; }

/* Settings: the feature tree in 4 columns (3 on smaller laptops, 2 and 1 on small screens) */
.tree { column-count: 4; column-gap: 14px; }
.tree-mod { break-inside: avoid; margin: 0 0 14px; padding: 12px 14px; display: inline-block; width: 100%; }
.tree-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px; }
.tree-feats { display: flex; flex-direction: column; gap: 3px; padding-inline-start: 4px; }
.tree-lock { margin-top: 8px; padding-top: 6px; border-top: 1px dashed var(--line); }
.opt-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; align-items: start; }
.savebar { position: sticky; bottom: 0; padding: 12px 0; margin-top: 16px; background: var(--bg); }
@media (max-width: 1100px) { .tree { column-count: 3; } .opt-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 800px) { .tree { column-count: 2; } }
@media (max-width: 520px) { .tree { column-count: 1; } .opt-grid { grid-template-columns: 1fr; } }

.theme-form { margin: 0; }

/* Right-to-left (Arabic, Urdu, Persian, Pashto, Shahmukhi): flex and grid mirror by themselves; text alignment is set here */
[dir="rtl"] body { text-align: right; }
[dir="rtl"] table.list th, [dir="rtl"] table.list td { text-align: right; }
[dir="rtl"] .right { text-align: left; }
[dir="rtl"] .stat { text-align: right; }
[dir="rtl"] .alert ul, [dir="rtl"] .plan ul.ticks { padding-left: 0; padding-right: 18px; }
[dir="rtl"] input[type=email], [dir="rtl"] input[type=number], [dir="rtl"] code { direction: ltr; text-align: left; unicode-bidi: plaintext; }

/* Help assistant (bottom corner, on every signed-in page) */
.assistant { position: fixed; inset-inline-end: 18px; bottom: 18px; z-index: 50; }
.assistant-toggle { width: 48px; height: 48px; border-radius: 50%; border: 0; background: var(--brand); color: var(--brand-text); font-size: 1.4rem; font-weight: 800; cursor: pointer; box-shadow: var(--shadow); }
.assistant-panel { position: absolute; inset-inline-end: 0; bottom: 60px; width: min(360px, calc(100vw - 36px)); background: var(--card); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); padding: 12px; }
.assistant-log { max-height: 280px; overflow-y: auto; margin: 8px 0; display: flex; flex-direction: column; gap: 8px; }
.assistant-log .msg { padding: 8px 10px; border-radius: 10px; background: var(--bg); overflow-wrap: anywhere; }
.assistant-log .msg.me { background: var(--brand); color: var(--brand-text); align-self: flex-end; }
.assistant-log .links { display: flex; flex-direction: column; gap: 4px; margin-top: 6px; }
#assistant-form { display: flex; gap: 6px; margin-bottom: 6px; }
@media print { .assistant, .topbar, .pagebar { display: none !important; } }
ST_EOF, 'Stylesheet: Home tiles, web view with left menu, Settings tree, themes, right-to-left, assistant');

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

    // Role choice shows the matching property fields (one property, several properties, whole chain).
    document.querySelectorAll('select[data-role-select]').forEach(function (sel) {
        var scopes = {};
        try { scopes = JSON.parse(sel.getAttribute('data-scopes') || '{}'); } catch (e) { scopes = {}; }
        var update = function () {
            var scope = scopes[sel.value] || 'property';
            document.querySelectorAll('[data-show-for]').forEach(function (el) {
                el.hidden = el.getAttribute('data-show-for') !== scope;
            });
        };
        sel.addEventListener('change', update);
        update();
    });

    // Copy button (temporary password).
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-copy'));
            if (!target) { return; }
            var text = target.textContent.trim();
            var done = function () { btn.textContent = 'Copied'; };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done, function () { window.prompt('Copy this password:', text); });
            } else {
                window.prompt('Copy this password:', text);
            }
        });
    });

    // Confirm before replacing ticks (Apply hotel type, Default).
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!window.confirm(btn.getAttribute('data-confirm'))) { e.preventDefault(); }
        });
    });

    // Settings tree: the box in front of a section ticks or clears all its sub-features, and shows "some" when mixed.
    document.querySelectorAll('[data-module]').forEach(function (box) {
        var all = box.querySelector('[data-all]');
        var items = Array.prototype.slice.call(box.querySelectorAll('.tree-feats input[type=checkbox]'));
        if (!all || !items.length) { return; }
        var sync = function () {
            var on = items.filter(function (i) { return i.checked; }).length;
            all.checked = on === items.length;
            all.indeterminate = on > 0 && on < items.length;
        };
        all.addEventListener('change', function () {
            items.forEach(function (i) { if (!i.disabled) { i.checked = all.checked; } });
            sync();
        });
        items.forEach(function (i) { i.addEventListener('change', sync); });
        sync();
    });

    // Web view: the menu button (small screens), the search box of the left menu, and the height of the header.
    var topbar = document.querySelector('.topbar');
    if (topbar) { document.documentElement.style.setProperty('--topbar-h', topbar.offsetHeight + 'px'); }
    var navBtn = document.querySelector('[data-navtoggle]');
    if (navBtn) {
        navBtn.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
    }
    var sbFilter = document.getElementById('sb-filter');
    if (sbFilter) {
        sbFilter.addEventListener('input', function () {
            var q = sbFilter.value.trim().toLowerCase();
            document.querySelectorAll('#sidebar [data-sb-item]').forEach(function (el) {
                var hit = q === '' || (el.getAttribute('data-sb-text') || '').indexOf(q) !== -1;
                el.hidden = !hit;
                if (el.tagName === 'DETAILS' && q !== '' && hit) { el.open = true; }
            });
        });
    }

    // Help assistant: opens a small panel, sends the question to the server and shows the answer with links.
    var assistant = document.getElementById('assistant');
    if (assistant) {
        var toggle = document.getElementById('assistant-toggle');
        var panel = document.getElementById('assistant-panel');
        var log = document.getElementById('assistant-log');
        var form = document.getElementById('assistant-form');
        var input = document.getElementById('assistant-q');
        var token = document.querySelector('meta[name="csrf-token"]');
        var add = function (text, me, links) {
            var d = document.createElement('div');
            d.className = 'msg' + (me ? ' me' : '');
            d.textContent = text;
            if (links && links.length) {
                var l = document.createElement('div');
                l.className = 'links';
                links.forEach(function (k) {
                    var a = document.createElement('a');
                    a.href = k.url;
                    a.textContent = k.label;
                    l.appendChild(a);
                });
                d.appendChild(l);
            }
            log.appendChild(d);
            log.scrollTop = log.scrollHeight;
        };
        toggle.addEventListener('click', function () {
            var open = panel.hidden;
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) { input.focus(); }
        });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var q = input.value.trim();
            if (q.length < 2) { return; }
            add(q, true);
            input.value = '';
            fetch(assistant.getAttribute('data-url'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.getAttribute('content') : '' },
                body: JSON.stringify({ question: q })
            }).then(function (r) { return r.json(); }).then(function (j) {
                add(j.answer || '...', false, j.links);
            }).catch(function () {
                add('The help assistant could not be reached. Please try again.', false);
            });
        });
    }
})();
ST_EOF, 'Script: Settings tree helpers, confirm buttons, help assistant panel');

    dah_put('resources/views/layouts/app.blade.php', <<<'ST_EOF'
@php
    $shell = \App\Support\Shell::data();
    $u = $shell['user'];
    $ui = $ui ?? ['locale' => 'en', 'dir' => 'ltr', 'theme' => 'auto', 'ai' => false, 'layout' => 'tiles'];
    $side = ($ui['layout'] ?? 'tiles') === 'sidebar';
    $perm = app(\App\Services\PermissionService::class);
    $settingsUrl = null;
    if ($u->isPlatformOwner() && !$shell['workspace']) {
        $settingsUrl = route('platform.settings');
    } elseif ($perm->can($u, 'settings', 'view')) {
        $settingsUrl = route('settings.index');
    }
    $nextTheme = $ui['theme'] === 'dark' ? 'light' : 'dark';
@endphp
<!DOCTYPE html>
<html lang="{{ $ui['locale'] }}" dir="{{ $ui['dir'] }}" @if ($ui['theme'] !== 'auto') data-theme="{{ $ui['theme'] }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dahiinn') - Dahiinn</title>
    <link rel="stylesheet" href="{{ asset('css/dahiinn.css') }}">
</head>
<body class="{{ $side ? 'layout-sidebar' : 'layout-tiles' }}">
<header class="topbar">
    <div class="topbar-left">
        @if ($side)
            <button type="button" class="navtoggle" data-navtoggle>Menu</button>
        @endif
        <a class="brand" href="{{ route('home') }}">Dahiinn</a>
        <div class="welcome">{{ \App\Support\T::get('welcome') }}, <strong><a href="{{ route('account.show') }}">{{ $u->name }}</a></strong> <span class="muted">- {{ $shell['title'] }}</span></div>
        @if ($shell['showSwitcher'])
            <form method="POST" action="{{ route('property.switch') }}" class="switcher">
                @csrf
                <label for="property-switch" class="sr-only">{{ \App\Support\T::get('all_properties') }}</label>
                <select id="property-switch" name="property" data-autosubmit>
                    <option value="all" @selected($shell['currentId'] === 'all')>{{ \App\Support\T::get('all_properties') }}</option>
                    @foreach ($shell['properties'] as $p)
                        <option value="{{ $p->id }}" @selected($shell['currentId'] === (string) $p->id)>{{ $p->name }}{{ $p->city ? ' - ' . $p->city : '' }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-sm" type="submit">OK</button></noscript>
            </form>
        @endif
        <form method="POST" action="{{ route('account.theme') }}" class="inline theme-form">
            @csrf
            <input type="hidden" name="theme" value="{{ $nextTheme }}">
            <button class="toplink" type="submit" title="{{ \App\Support\T::get($nextTheme) }}">{{ \App\Support\T::get($nextTheme) }}</button>
        </form>
        <form method="POST" action="{{ route('account.layout') }}" class="inline theme-form">
            @csrf
            <input type="hidden" name="layout" value="{{ $side ? 'tiles' : 'sidebar' }}">
            <button class="toplink" type="submit">{{ $side ? 'Tile view' : 'Web view' }}</button>
        </form>
    </div>
    <nav class="topright">
        <a class="toplink" href="{{ route('account.password') }}">{{ \App\Support\T::get('change_password') }}</a>
        @if ($settingsUrl)
            <a class="toplink" href="{{ $settingsUrl }}">{{ \App\Support\T::get('settings') }}</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="toplink logout" type="submit">{{ \App\Support\T::get('logout') }}</button>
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

@if ($side)
<div class="app-shell">
    @include('partials.sidebar')
    <div class="content">
@endif

@if (trim($__env->yieldContent('is_home')) === '')
    <div class="pagebar">
        <a class="btn btn-ghost" href="{{ route('home') }}" data-back>{{ \App\Support\T::get('back') }}</a>
        <a class="btn btn-ghost" href="{{ route('home') }}">{{ \App\Support\T::get('home') }}</a>
    </div>
@endif

<main class="container">
    @include('partials.flash')
    @yield('content')
</main>

@if ($side)
    </div>
</div>
@endif

@if (!empty($ui['ai']))
    @include('partials.assistant')
@endif

<script src="{{ asset('js/dahiinn.js') }}"></script>
</body>
</html>
ST_EOF, 'Layout: locked shell with tile view or web view (left menu), theme and look switch, Back and Home, assistant');

    dah_put('resources/views/app/home.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', \App\Support\T::get('home'))
@section('is_home', '1')

@section('content')
@php
    $side = (($ui['layout'] ?? 'tiles') === 'sidebar');
    $who = auth()->user();
@endphp

<div class="home-head {{ $side ? 'hero' : '' }}">
    <div>
        @if ($side)
            <h1>{{ \App\Support\T::get('welcome') }}, {{ $who->name }}</h1>
            <p class="muted" style="margin:0">{{ \App\Support\Shell::data()['title'] }}</p>
        @else
            <h1>{{ \App\Support\T::get('home') }}</h1>
        @endif
    </div>
    <form method="POST" action="{{ route('account.layout') }}" class="seg" aria-label="Look of the pages">
        @csrf
        <button type="submit" name="layout" value="tiles" class="{{ $side ? '' : 'on' }}">Tile view</button>
        <button type="submit" name="layout" value="sidebar" class="{{ $side ? 'on' : '' }}">Web view</button>
    </form>
</div>

@if (! $side)
    {{-- TILE VIEW: one plain colour, writing only --}}
    @if (count($tiles))
        <div class="home-grid">
            @foreach ($tiles as $t)
                <a class="home-tile" href="{{ $t['url'] }}"><span class="name">{{ $t['label'] }}</span></a>
            @endforeach
        </div>
    @else
        <div class="card">
            <p>No section is available for you yet. Ask your manager to give you access. Owners can switch sections on in Settings.</p>
        </div>
    @endif
@endif

@if ($account)
    <div class="grid cols-3" style="margin-top:18px">
        <div class="card stat">
            <div class="num">{{ $properties->count() }}</div>
            <div class="label">Properties you can see</div>
        </div>
        <div class="card stat">
            <div class="num">{{ $account->plan ? $account->plan->name : '-' }}</div>
            <div class="label">Plan</div>
        </div>
        <div class="card stat">
            <div class="num">{{ $account->trial_ends_at ? app(\App\Services\FormatService::class)->date($account->trial_ends_at, auth()->user()) : '-' }}</div>
            <div class="label">Trial ends</div>
        </div>
    </div>
@endif

@if ($side)
    {{-- WEB VIEW: a directory of sections with their sub-features, as a website would show it --}}
    <h2>Sections</h2>
    @if (count($tiles))
        <div class="sec-grid">
            @foreach ($tiles as $t)
                <section class="sec-card">
                    <h3><a href="{{ $t['url'] }}">{{ $t['label'] }}</a></h3>
                    @if (count($t['features']))
                        <ul>
                            @foreach (array_slice($t['features'], 0, 8) as $f)
                                <li><a href="{{ $f['url'] }}">{{ $f['label'] }}</a></li>
                            @endforeach
                        </ul>
                        @if (count($t['features']) > 8)
                            <a class="more" href="{{ $t['url'] }}">View all ({{ count($t['features']) }})</a>
                        @endif
                    @endif
                </section>
            @endforeach
        </div>
    @else
        <div class="card">
            <p>No section is available for you yet. Ask your manager to give you access. Owners can switch sections on in Settings.</p>
        </div>
    @endif
@endif

@if (! $account)
    <div class="card" style="margin-top:18px">
        <p>Your account is not linked to a hotel. The Network console (your hotels and earnings) opens in sub-phase 6.2.</p>
    </div>
@else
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
@endsection
ST_EOF, 'Page: Home grid of module tiles');

    dah_put('resources/views/modules/show.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $side = (($ui['layout'] ?? 'tiles') === 'sidebar');
    $pending = collect($features)->where('built', false)->count();
@endphp
<div class="head">
    <h1>{{ $title }}</h1>
</div>

@if (count($facts))
    <div class="card" style="margin-bottom:14px">
        <dl class="facts">
            @foreach ($facts as $k => $v)
                <dt>{{ $k }}</dt><dd>{{ $v }}</dd>
            @endforeach
        </dl>
    </div>
@endif

@if ($pending > 0)
    <div class="card" style="margin-bottom:14px">
        <h3>Dashboard</h3>
        <p class="muted" style="margin:0">Counts, charts and recent entries for this section arrive together with its screens in sub-phase {{ $phase }}. Nothing on this page is sample data.</p>
    </div>
@endif

<h2>Sub-features</h2>
@if (count($features))
    @if (! $side)
        <div class="home-grid">
            @foreach ($features as $f)
                <a class="home-tile" href="{{ $f['url'] }}"><span class="name">{{ $f['label'] }}</span></a>
            @endforeach
        </div>
    @else
        <div class="table-wrap">
            <table class="list feature-table">
                <thead><tr><th>Sub-feature</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($features as $f)
                    <tr>
                        <td><a href="{{ $f['url'] }}">{{ $f['label'] }}</a></td>
                        <td>@if ($f['built'])<span class="badge badge-active">Open</span>@else<span class="muted">Arrives in sub-phase {{ $f['phase'] }}</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@else
    <div class="card"><p class="muted" style="margin:0">No sub-feature is ticked for this section in Settings.</p></div>
@endif
@endsection
ST_EOF, 'Page: module dashboard');

    dah_put('resources/views/modules/feature.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $label)

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => $module]) }}">{{ $moduleTitle }}</a></div>
        <h1>{{ $label }}</h1>
    </div>
    <div class="inline">
        <span class="btn btn-ghost" aria-disabled="true" title="Arrives in sub-phase {{ $phase }}">Open list</span>
        <span class="btn btn-ghost" aria-disabled="true" title="Arrives in sub-phase {{ $phase }}">+ Add new</span>
    </div>
</div>

<div class="card">
    <p>The list and the form of <strong>{{ $label }}</strong> arrive in sub-phase {{ $phase }}.</p>
    <p class="muted" style="margin:0">This page is already protected the way the finished screen will be: it opens only when the section is ticked in Settings, included in the plan and allowed for your role.</p>
</div>
@endsection
ST_EOF, 'Page: sub-feature page (protected placeholder)');

    dah_put('resources/views/settings/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Settings')

@section('content')
@php
    $curScope = $isAccount ? 'account' : 'property';
    $where = ['default' => 'built-in default', 'preset' => 'hotel-type preset', 'platform' => 'platform default', 'account' => 'set for the chain', 'region' => 'set for the region', 'property' => 'set for this property'];
@endphp
<div class="head">
    <h1>Settings</h1>
</div>

@if (!$canEdit)
    <div class="alert alert-warn">You can look at these settings, but you may not change them.</div>
@endif
@if ($errors->any())
    <div class="alert alert-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="GET" action="{{ route('settings.index') }}" class="toolbar">
    <div class="field" style="min-width:320px">
        <label for="scope-pick">Settings for</label>
        <select id="scope-pick" name="scope" data-autosubmit>
            @foreach ($choices as $value => $c)
                <option value="{{ $value }}" @selected($scopeValue === (string) $value)>{{ $c['label'] }}</option>
            @endforeach
        </select>
    </div>
    <noscript><button class="btn" type="submit">Show</button></noscript>
</form>
<p class="muted">Order of inheritance: platform, then the chain, then the property. A lower level may change a value unless head office has locked it.</p>

<div class="card" style="margin-bottom:16px">
    <h2 style="margin-top:0">Hotel type</h2>
    <p>The tree below follows <strong>{{ $presets[$preset] ?? $preset }}</strong> until somebody changes it. These are starting points: please check them against how your hotel really works.</p>
    @if ($canEdit)
        <div class="toolbar">
            <form method="POST" action="{{ route('settings.update') }}" class="inline">
                @csrf
                @method('PUT')
                <input type="hidden" name="scope" value="{{ $scopeValue }}">
                <input type="hidden" name="action" value="preset">
                <label for="preset" class="sr-only">Hotel type</label>
                <select id="preset" name="preset">
                    @foreach ($presets as $k => $label)
                        <option value="{{ $k }}" @selected($preset === $k)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn" type="submit" data-confirm="Replace the ticks of this place with the standard list of the chosen hotel type?">Apply this hotel type</button>
            </form>
            <form method="POST" action="{{ route('settings.update') }}" class="inline">
                @csrf
                @method('PUT')
                <input type="hidden" name="scope" value="{{ $scopeValue }}">
                <input type="hidden" name="action" value="default">
                <button class="btn" type="submit" data-confirm="Restore the default feature set of {{ $presets[$preset] ?? $preset }}? Your own ticks here will be replaced.">Default</button>
            </form>
        </div>
    @endif
</div>

<form method="POST" action="{{ route('settings.update') }}" id="settings-form">
    @csrf
    @method('PUT')
    <input type="hidden" name="scope" value="{{ $scopeValue }}">
    <input type="hidden" name="action" value="save">

    <h2>Sections and sub-features</h2>
    <p class="muted">Tick what this {{ $isAccount ? 'chain' : 'property' }} uses. Only ticked sections appear on Home, and only for people whose role and plan allow them.@if ($mayLock) With "Lock for properties" you stop properties from changing a section.@endif</p>

    <div class="tree">
        @foreach ($tree as $mkey => $m)
            @php
                $st = $state[$mkey];
                $lockedAbove = $st['locked'] && $st['lockedBy'] !== $curScope;
                $off = !$canEdit || $lockedAbove;
            @endphp
            <div class="card tree-mod" data-module>
                <div class="tree-head">
                    <label class="check">
                        <input type="checkbox" data-all @disabled($off) aria-label="{{ \App\Support\T::module($mkey) }}">
                        <strong>{{ \App\Support\T::module($mkey) }}</strong>
                    </label>
                    @if ($lockedAbove)
                        <span class="badge badge-pending">locked by head office</span>
                    @elseif ($st['locked'])
                        <span class="badge badge-pending">locked for properties</span>
                    @endif
                </div>
                <div class="tree-feats">
                    @foreach (\App\Support\Modules::features($mkey) as $fk => $label)
                        <label class="check small">
                            <input type="checkbox" name="f[{{ $mkey }}][]" value="{{ $fk }}" @checked(in_array($fk, $st['keys'], true)) @disabled($off)>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($mayLock)
                    <label class="check small tree-lock">
                        <input type="checkbox" name="lock[{{ $mkey }}]" value="1" @checked($st['locked'] && $st['lockedBy'] === 'account')>
                        <span>Lock for properties</span>
                    </label>
                @endif
            </div>
        @endforeach
    </div>

    <h2>System options</h2>
    <div class="opt-grid">
        @foreach ($groups as $gname => $list)
            <div class="card">
                <h3>{{ $gname }}</h3>
                @foreach ($list as $name => $o)
                    @php
                        $e = $options[$name];
                        $lockedAbove = $e['locked'] && $e['lockedBy'] !== $curScope;
                        $off = !$canEdit || $lockedAbove;
                    @endphp
                    <div class="field">
                        <label for="o-{{ $name }}">{{ $o['label'] }}</label>
                        @if ($o['type'] === 'choice')
                            <select id="o-{{ $name }}" name="o[{{ $name }}]" @disabled($off)>
                                @foreach ($o['choices'] as $cv => $cl)
                                    <option value="{{ $cv }}" @selected((string) $e['value'] === (string) $cv)>{{ $cl }}</option>
                                @endforeach
                            </select>
                        @elseif ($o['type'] === 'number')
                            <input type="number" id="o-{{ $name }}" name="o[{{ $name }}]" value="{{ $e['value'] }}" min="{{ $o['min'] }}" max="{{ $o['max'] }}" @disabled($off)>
                        @elseif ($o['type'] === 'language')
                            <select id="o-{{ $name }}" name="o[{{ $name }}]" @disabled($off)>
                                @foreach ($languages as $l)
                                    <option value="{{ $l->code }}" @selected($e['value'] === $l->code)>{{ $l->native_name }} ({{ $l->name }})</option>
                                @endforeach
                            </select>
                        @elseif ($o['type'] === 'timezone')
                            <select id="o-{{ $name }}" name="o[{{ $name }}]" @disabled($off)>
                                @foreach ($timezones as $tz)
                                    <option value="{{ $tz }}" @selected($e['value'] === $tz)>{{ $tz }}</option>
                                @endforeach
                            </select>
                        @endif
                        <div class="hint">
                            {{ $where[$e['source']] ?? $e['source'] }}@if ($lockedAbove) - locked by head office @elseif ($e['locked']) - locked for properties @endif
                            @if (!empty($o['hint']))<br>{{ $o['hint'] }}@endif
                        </div>
                        @if ($mayLock)
                            <label class="check small"><input type="checkbox" name="olock[{{ $name }}]" value="1" @checked($e['locked'] && $e['lockedBy'] === 'account')> <span>Lock for properties</span></label>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach

        <div class="card">
            <h3>Your plan</h3>
            <dl class="facts">
                <dt>Plan</dt><dd>{{ $info['plan_name'] ?? '-' }}</dd>
                <dt>Sections</dt><dd>{{ $info['modules'] === null ? 'every section' : count($info['modules']) . ' sections' }}</dd>
                <dt>Help assistant</dt><dd>{{ $info['ai'] ? 'included' : 'not included' }}</dd>
            </dl>
            <p class="muted small" style="margin:8px 0 0">A section that the plan does not include never shows on Home, even when it is ticked here.</p>
        </div>
    </div>

    @if ($canEdit)
        <div class="savebar">
            <button class="btn btn-primary btn-lg" type="submit">Save settings</button>
        </div>
    @endif
</form>
@endsection
ST_EOF, 'Page: Settings (tree in columns, hotel type, options, locks)');

    dah_put('resources/views/partials/sidebar.blade.php', <<<'ST_EOF'
@php
    $nav = \App\Support\Nav::tree($u);
    $cur = request()->url();
    $consoleLinks = [];
    if ($shell['platform'] && !$shell['workspace']) {
        foreach ([['platform.dashboard', 'Dashboard'], ['platform.accounts.index', 'Hotel accounts'], ['platform.plans.index', 'Plans'], ['platform.users.index', 'Logins'], ['platform.signins', 'Sign-ins'], ['platform.activity', 'Activity'], ['platform.settings', 'Settings']] as [$r, $l]) {
            $consoleLinks[] = ['url' => route($r), 'label' => $l];
        }
    }
@endphp
<aside class="sidebar" id="sidebar" aria-label="Menu">
    <div class="sb-search">
        <input type="search" id="sb-filter" placeholder="Search sections" aria-label="Search sections" autocomplete="off">
    </div>
    <nav class="sb-nav">
        <a class="sb-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}" data-sb-item data-sb-text="{{ mb_strtolower(\App\Support\T::get('home')) }}">
            <span class="lbl">{{ \App\Support\T::get('home') }}</span>
        </a>

        @if (count($consoleLinks))
            <div class="sb-title">Platform console</div>
            @foreach ($consoleLinks as $c)
                <a class="sb-link {{ $cur === $c['url'] ? 'active' : '' }}" href="{{ $c['url'] }}" data-sb-item data-sb-text="{{ mb_strtolower($c['label']) }}">
                    <span class="lbl">{{ $c['label'] }}</span>
                </a>
            @endforeach
        @endif

        @if (count($nav))
            <div class="sb-title">Sections</div>
        @endif
        @foreach ($nav as $m)
            @php
                $active = $cur === $m['url'] || str_starts_with($cur, url('/m/' . $m['key']));
                foreach ($m['features'] as $f) {
                    if ($cur === $f['url']) {
                        $active = true;
                    }
                }
                $hay = mb_strtolower($m['label'] . ' ' . implode(' ', array_column($m['features'], 'label')));
            @endphp
            @if (count($m['features']))
                <details class="sb-group {{ $active ? 'active' : '' }}" @if ($active) open @endif data-sb-item data-sb-text="{{ $hay }}">
                    <summary>
                        <span class="lbl">{{ $m['label'] }}</span>
                        <span class="cnt">{{ $m['count'] }}</span>
                    </summary>
                    <div class="sb-sub">
                        <a href="{{ $m['url'] }}" class="{{ $cur === $m['url'] ? 'active' : '' }}">{{ $m['label'] }} - overview</a>
                        @foreach ($m['features'] as $f)
                            <a href="{{ $f['url'] }}" class="{{ $cur === $f['url'] ? 'active' : '' }}">{{ $f['label'] }}@if (!$f['built'])<i class="soon" title="Arrives in sub-phase {{ $m['phase'] ?? '' }}"></i>@endif</a>
                        @endforeach
                    </div>
                </details>
            @else
                <a class="sb-link {{ $active ? 'active' : '' }}" href="{{ $m['url'] }}" data-sb-item data-sb-text="{{ $hay }}">
                    <span class="lbl">{{ $m['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>
</aside>
ST_EOF, 'Partial: left menu of the web view (sections, sub-sections, search)');

    dah_put('resources/views/partials/assistant.blade.php', <<<'ST_EOF'
<div class="assistant" id="assistant" data-url="{{ route('assistant.ask') }}">
    <button type="button" class="assistant-toggle" id="assistant-toggle" aria-expanded="false" aria-controls="assistant-panel" title="{{ \App\Support\T::get('help') }}">
        <span aria-hidden="true">?</span><span class="sr-only">{{ \App\Support\T::get('help') }}</span>
    </button>
    <div class="assistant-panel" id="assistant-panel" hidden>
        <div class="assistant-head"><strong>{{ \App\Support\T::get('help') }}</strong></div>
        <div class="assistant-log" id="assistant-log" aria-live="polite"></div>
        <form id="assistant-form" autocomplete="off">
            <input type="text" id="assistant-q" name="question" maxlength="300" required aria-label="{{ \App\Support\T::get('ask') }}">
            <button class="btn btn-primary btn-sm" type="submit">{{ \App\Support\T::get('ask') }}</button>
        </form>
        <div class="muted small">Please do not type guest names, payment details or staff details here.</div>
    </div>
</div>
ST_EOF, 'Partial: floating help assistant');

    dah_put('resources/views/account/show.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'My Account')

@section('content')
<div class="head">
    <h1>My Account</h1>
    <a class="btn btn-primary" href="{{ route('account.password') }}">Change Password</a>
</div>

<div class="grid cols-2">
    <div class="card">
        <h2 style="margin-top:0">Who you are</h2>
        <dl class="facts">
            <dt>User ID</dt><dd><code>{{ $user->user_code }}</code></dd>
            <dt>Role</dt><dd>{{ $roleLabel }}</dd>
            <dt>Hotel</dt><dd>{{ $user->account ? $user->account->name : '-' }}</dd>
            <dt>Property</dt><dd>{{ $user->homeProperty ? $user->homeProperty->name : ($user->scope === 'account' ? 'The whole chain' : '-') }}</dd>
            <dt>Status</dt><dd><span class="badge badge-{{ $user->status }}">{{ $user->status }}</span></dd>
            <dt>Password changed</dt><dd>{{ $user->password_changed_at ? $user->password_changed_at->format('Y-m-d H:i') . ' UTC' : 'never (you still have the first password)' }}</dd>
            <dt>Last sign-in</dt><dd>{{ $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i') . ' UTC' : '-' }}</dd>
        </dl>
        <p class="muted" style="margin-top:12px">Your User ID, role and status are set by your manager. Only they can change them.</p>
    </div>

    <form method="POST" action="{{ route('account.update') }}" class="card">
        @csrf
        @method('PUT')
        <h2 style="margin-top:0">My details</h2>
        <div class="field">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required>
        </div>
        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="190">
        </div>
        <div class="field">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="40">
            <div class="hint">You can sign in with your User ID, your e-mail or your phone number.</div>
        </div>
        <div class="field">
            <label for="locale">Language</label>
            <select id="locale" name="locale">
                @foreach ($languages as $lang)
                    <option value="{{ $lang->code }}" @selected(old('locale', $user->locale) === $lang->code)>{{ $lang->native_name }} ({{ $lang->name }})</option>
                @endforeach
            </select>
            <div class="hint">The header and the Home tiles switch to your language at once. Other screens follow as they are translated; where a text is missing you see English. Arabic, Urdu, Persian, Pashto and Shahmukhi read right to left.</div>
        </div>
        <div class="field">
            <label for="timezone">Time zone</label>
            <select id="timezone" name="timezone">
                @foreach ($timezones as $tz)
                    <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="theme">Theme</label>
            <select id="theme" name="theme">
                @foreach (['auto' => 'Follow my device', 'light' => 'Light', 'dark' => 'Dark'] as $tv => $tl)
                    <option value="{{ $tv }}" @selected(old('theme', $user->theme ?: 'auto') === $tv)>{{ $tl }}</option>
                @endforeach
            </select>
            <div class="hint">The button beside your name in the header switches between light and dark quickly.</div>
        </div>
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
</div>

<h2>My recent sign-ins</h2>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time (UTC)</th><th>What happened</th><th>IP address</th><th>Browser</th><th>Device</th></tr></thead>
        <tbody>
        @forelse ($events as $e)
            <tr>
                <td class="nowrap">{{ $e->created_at }}</td>
                <td>{{ $eventNames[$e->event] ?? $e->event }}@if ($e->reason)<div class="muted">{{ $e->reason }}</div>@endif</td>
                <td>{{ $e->ip ?: '-' }}</td>
                <td>{{ $e->browser ?: '-' }} / {{ $e->os ?: '-' }}</td>
                <td>{{ $e->device ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Nothing recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted" style="margin-top:10px">If you see a sign-in here that was not you, change your password now and tell your manager.</p>
@endsection
ST_EOF, 'Page: My Account (adds theme)');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far.');
}

/* ===================== END OF PART 2 of 3 - continue with part 3 ===================== */

/* ====================================================================== */
/* PART 3 of 3 - (Dahiinn P1.S3) install and self-test commands, main flow */
/* ====================================================================== */

function dah_files_commands(): void
{
    dah_head('Writing the install and self-test commands');

    dah_put('app/Console/Commands/DahiinnInstall.php', <<<'ST_EOF'
<?php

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
ST_EOF, 'Command: Dahiinn:install (adds languages and screen texts, 1.3 checks)');

    dah_put('app/Console/Commands/DahiinnSelftest.php', <<<'ST_EOF'
<?php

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
use App\Services\AssistantService;
use App\Services\AuditService;
use App\Services\FeatureService;
use App\Services\FormatService;
use App\Services\OptionService;
use App\Services\IdentityService;
use App\Services\LoginHistoryService;
use App\Services\LoginService;
use App\Services\PermissionService;
use App\Services\PlanLimitService;
use App\Services\SettingsResolver;
use App\Services\StatusService;
use App\Support\Modules;
use App\Support\Money;
use App\Support\PasswordPolicy;
use App\Support\PermissionDefaults;
use App\Support\Presets;
use App\Support\Roles;
use App\Support\Screens;
use App\Support\SeedTranslations;
use App\Support\SettingOptions;
use App\Support\SettingsMerge;
use App\Support\Shell;
use App\Support\T;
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
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;
use ReflectionProperty;
use RuntimeException;

/**
 * Dahiinn self-test (sub-phase 1.3 adds groups 16 to 19). Run:  php artisan Dahiinn:selftest      (add --no-http to skip the page tests)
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
                $this->groupTree();
                $this->groupLanguage();
            } else {
                $this->group('Isolation, chain, status and plan-limit checks');
                $this->skip('all demo-data checks', 'no demo data found; run: php artisan Dahiinn:install');
            }

            $this->groupCatalogue();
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
                if (str_starts_with($k, 'mod_')) {
                    continue; // module tiles are his job screens, tested in group 17
                }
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
            // Since 1.3 the front desk agent has module tiles by default, so a revoke stores explicit "denied" rows for them.
            // Nothing that still ALLOWS may be left.
            $left = DB::table('permission_grants')->where('hotel_account_id', $acc)->where('subject', 'front_desk_agent')->where('allowed', true)->count();
            return ($l === 'none' && $left === 0) ? true : 'after the revoke: reach "' . $l . '", ' . $left . ' allowing grant rows left';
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
        $this->page('front desk agent: home shows his module tiles but no administration tile', '/home', 'isb.frontdesk', [200], ['Front Desk'], ['Users &amp; Access', 'Roles &amp; Permissions']);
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
        $this->page('chain owner: home lists the administration tiles', '/home', 'chainA.owner', [200], ['Users &amp; Access', 'Chain &amp; Properties', 'Settings']);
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

    /* ------------------------------------------------------------------ */
    /* 16. Catalogue, presets, options, rules, texts (sub-phase 1.3)         */
    /* ------------------------------------------------------------------ */

    private function groupCatalogue(): void
    {
        $this->group('16. Module catalogue, presets, options, inheritance rules and texts (sub-phase 1.3)');

        $this->t('the catalogue has 25 Settings-tree modules and 4 admin tiles, with the sub-feature counts of the master prompt', function () {
            $want = ['accounting' => 22, 'banquets' => 6, 'billing' => 7, 'channel' => 5, 'chain' => 7, 'front_desk' => 10, 'guests' => 8, 'housekeeping' => 7, 'hr' => 14,
                'inventory' => 10, 'kitchen' => 9, 'maintenance' => 5, 'marketing' => 6, 'messages' => 5, 'network' => 6, 'purchasing' => 8, 'reports' => 7, 'reservations' => 6,
                'revenue' => 5, 'rooms' => 7, 'security' => 5, 'standards' => 4, 'spa' => 4, 'subscription' => 5, 'transport' => 5];
            $tree = Modules::tree();
            if (count($tree) !== 25) {
                return count($tree) . ' modules in the tree, expected 25';
            }
            $admin = array_filter(Modules::all(), fn ($m) => !empty($m['admin']));
            if (count($admin) !== 4) {
                return count($admin) . ' admin tiles, expected 4';
            }
            foreach ($want as $m => $n) {
                $got = count(Modules::featureKeys($m));
                if ($got !== $n) {
                    return $m . ' has ' . $got . ' sub-features, expected ' . $n;
                }
                if (count(array_unique(Modules::featureKeys($m))) !== $got) {
                    return $m . ' has two sub-features with the same key';
                }
            }
            return true;
        });

        $this->t('every tile has an icon and a colour, and the side menu sorts A-Z', function () {
            foreach (array_keys(Modules::all()) as $m) {
                if (!Modules::hasIcon($m) || strpos(Modules::svg($m), '<svg') !== 0) {
                    return 'no icon for ' . $m;
                }
                if (Modules::hue($m) < 0 || Modules::hue($m) > 359) {
                    return 'bad colour for ' . $m;
                }
            }
            $x = \App\Support\Nav::sort([['label' => 'Zeta'], ['label' => 'alpha'], ['label' => 'Beta']]);
            return array_column($x, 'label') === ['alpha', 'Beta', 'Zeta'] ? true : 'order ' . json_encode(array_column($x, 'label'));
        });

        $this->t('every preset names real modules and sub-features, and each bigger hotel type contains the smaller one', function () {
            $order = ['small', 'mid_level', 'resort', 'luxury', 'chain'];
            foreach ($order as $p) {
                foreach (Presets::spec()[$p] as $m => $list) {
                    if (!isset(Modules::tree()[$m])) {
                        return $p . ' names the unknown module ' . $m;
                    }
                    foreach (Presets::features($p, $m) as $k) {
                        if (!in_array($k, Modules::featureKeys($m), true)) {
                            return $p . ' names the unknown sub-feature ' . $k;
                        }
                    }
                }
            }
            for ($i = 1; $i < count($order); $i++) {
                foreach (array_keys(Modules::tree()) as $m) {
                    $missing = array_diff(Presets::features($order[$i - 1], $m), Presets::features($order[$i], $m));
                    if ($missing) {
                        return $order[$i] . ' lacks ' . implode(', ', $missing) . ' of ' . $order[$i - 1];
                    }
                }
            }
            return count(Presets::features('chain', 'chain')) === 7 ? true : 'the chain preset does not hold all 7 chain sub-features';
        });

        $this->t('option values are cleaned: bad choices, numbers, time zones and languages are refused', function () {
            $cases = [
                ['clock', '24', '24'], ['clock', '13', null], ['theme', 'dark', 'dark'], ['theme', 'purple', null], ['ai_assistant', 'off', 'off'],
                ['chat_retention_days', '5', null], ['chat_retention_days', '90', '90'], ['chat_retention_days', 'abc', null],
                ['timezone', 'Asia/Karachi', 'Asia/Karachi'], ['timezone', 'Mars/Base', null], ['language', 'pa-Arab', 'pa-Arab'], ['language', '<script>', null],
                ['unknown_option', 'x', null],
            ];
            foreach ($cases as [$name, $in, $want]) {
                $got = SettingOptions::clean($name, $in);
                if ($got !== $want) {
                    return $name . '=' . $in . ': expected ' . var_export($want, true) . ', got ' . var_export($got, true);
                }
            }
            return true;
        });

        $this->t('inheritance rule: the lowest level wins, a lock stops everything below it, unknown sub-features are dropped', function () {
            $levels = SettingsMerge::levels('A', 'R', 'P');
            $rows = [
                'account:A' => ['features.spa' => ['value' => ['spa.nonsense', 'spa.services'], 'locked' => true]],
                'property:P' => ['features.spa' => ['value' => ['spa.bookings'], 'locked' => false], 'features.kitchen' => ['value' => [], 'locked' => false]],
            ];
            $c = FeatureService::compute($levels, $rows, 'luxury');
            if ($c['spa']['keys'] !== ['spa.services'] || $c['spa']['source'] !== 'account' || $c['spa']['locked'] !== true || $c['spa']['lockedBy'] !== 'account') {
                return 'spa: ' . json_encode($c['spa']);
            }
            if ($c['kitchen']['keys'] !== [] || $c['kitchen']['source'] !== 'property') {
                return 'kitchen: ' . json_encode($c['kitchen']);
            }
            if ($c['front_desk']['source'] !== 'preset' || $c['front_desk']['keys'] !== Presets::features('luxury', 'front_desk')) {
                return 'front_desk should follow the preset: ' . json_encode($c['front_desk']);
            }
            $m = SettingsMerge::merge($levels, ['platform' => ['x' => ['value' => 1, 'locked' => false]], 'region:R' => ['x' => ['value' => 2, 'locked' => false]]], 'x', 0);
            return ($m['value'] === 2 && $m['source'] === 'region') ? true : json_encode($m);
        });

        $this->t('every sub-feature with a real screen points to a route that exists', function () {
            foreach (Modules::BUILT as $fkey => $route) {
                if (Modules::findFeature($fkey) === null) {
                    return $fkey . ' is not in the catalogue';
                }
                if (!Route::has($route)) {
                    return $fkey . ' points to the missing route ' . $route;
                }
            }
            return true;
        });

        $this->t('every module tile has its permission screen in the matrix (except the three with real screens)', function () {
            foreach (Modules::all() as $k => $m) {
                if (in_array($k, ['chain', 'settings', 'access'], true)) {
                    continue;
                }
                if (!Screens::has('mod_' . $k, 'view')) {
                    return 'no screen mod_' . $k;
                }
            }
            return Screens::has('settings', 'approve') ? true : 'the settings screen has no approve (lock) action';
        });

        $this->t('screen texts: 30 languages (31 with both Punjabi scripts), every text present, built-in list well formed', function () {
            $all = \App\Support\SeedTranslations::all();
            if (\App\Support\SeedTranslations::malformed()) {
                return 'malformed lines: ' . implode(', ', \App\Support\SeedTranslations::malformed());
            }
            if (count($all) !== 31) {
                return count($all) . ' languages, expected 31 (30 languages, Punjabi in two scripts)';
            }
            foreach ($all as $code => $texts) {
                foreach ($texts as $k => $v) {
                    if (trim($v) === '') {
                        return $code . ' has an empty text for ' . $k;
                    }
                }
            }
            foreach (['ar', 'ur', 'fa', 'ps', 'pa-Arab', 'hi', 'zh', 'ja'] as $c) {
                if (!isset($all[$c])) {
                    return 'language ' . $c . ' is missing';
                }
            }
            return true;
        });

        $this->t('dates follow the person: stored UTC, shown in his zone, 24/12-hour clock, daylight saving', function () {
            $a = FormatService::render('2026-10-27 22:30:00', 'Asia/Karachi', 'd/m/Y', '24');
            $b = FormatService::render('2026-10-27 22:30:00', 'Asia/Karachi', 'Y-m-d', '12');
            $c = FormatService::render('2026-07-01 12:00:00', 'America/New_York', 'm/d/Y', '24');
            $d = FormatService::render('2026-01-01 12:00:00', 'America/New_York', 'm/d/Y', '24');
            $e = FormatService::render('2026-10-27 22:30:00', 'UTC', 'd.m.Y', '24', false, false);
            $want = ['28/10/2026 03:30 PKT', '2026-10-28 3:30 am PKT', '07/01/2026 08:00 EDT', '01/01/2026 07:00 EST', '27.10.2026'];
            return $this->eq([$a, $b, $c, $d, $e], $want, 'rendered dates');
        });

        $this->t('the help assistant removes e-mail addresses and phone numbers and cuts the question to 300 characters', function () {
            $q = AssistantService::clean('Mail me at someone@example.com or call +92 300 1234567 about booking 12345678');
            if (strpos($q, '@') !== false || preg_match('/\d{6}/', $q)) {
                return 'not cleaned: ' . $q;
            }
            return mb_strlen(AssistantService::clean(str_repeat('a b ', 200))) <= 300 ? true : 'longer than 300';
        });
    }

    /* ------------------------------------------------------------------ */
    /* 17. Settings tree with real data (sub-phase 1.3)                     */
    /* ------------------------------------------------------------------ */

    private function treeIds(): array
    {
        $isb = $this->id('isb');
        $lhr = $this->id('lhr');
        $reg = fn (string $p) => ((string) DB::table('properties')->where('id', $p)->value('region_id')) ?: null;
        return [
            'A' => ['account' => $this->id('A')],
            'isb' => ['account' => $this->id('A'), 'region' => $reg($isb), 'property' => $isb],
            'lhr' => ['account' => $this->id('A'), 'region' => $reg($lhr), 'property' => $lhr],
        ];
    }

    private function resetCaches(): void
    {
        FeatureService::flush();
        OptionService::flush();
        PermissionService::flush();
    }

    /** Inside a rolled-back step only: forget the Settings your chain and its properties saved, so the test starts from the preset. */
    private function cleanTree(): void
    {
        $acc = $this->id('A');
        $refs = ['account:' . $acc];
        foreach (DB::table('properties')->where('hotel_account_id', $acc)->pluck('id') as $pid) {
            $refs[] = 'property:' . $pid;
        }
        DB::table('settings')->whereIn('scope_ref', $refs)->where(function ($w) {
            $w->where('setting_key', 'like', 'features.%')->orWhere('setting_key', 'like', 'opt.%')->orWhere('setting_key', 'hotel.preset');
        })->delete();
        $this->resetCaches();
    }

    private function groupTree(): void
    {
        $this->group('17. Settings tree: presets, inheritance, locks, plan and role (sub-phase 1.3)');
        $this->resetCaches();
        $features = app(FeatureService::class);
        $options = app(OptionService::class);
        $ids = $this->treeIds();
        $acc = $this->id('A');
        $rowsBefore = DB::table('settings')->where(function ($w) {
            $w->where('setting_key', 'like', 'features.%')->orWhere('setting_key', 'like', 'opt.%')->orWhere('setting_key', 'hotel.preset');
        })->count();

        $this->t('a chain with no saved choice follows the preset of its hotel type', fn () => $this->rolled(function () use ($features, $acc) {
            $this->cleanTree();
            $this->resetCaches();
            $e = $features->effective($acc, null, null);
            $want = (string) DB::table('hotel_accounts')->where('id', $acc)->value('hotel_type_preset');
            if ($e['preset'] !== $want) {
                return 'preset ' . $e['preset'] . ', the hotel type says ' . $want;
            }
            $fd = $e['modules']['front_desk'];
            return ($fd['keys'] === \App\Support\Presets::features($want, 'front_desk') && $fd['source'] === 'preset') ? true : json_encode($fd);
        }));

        $this->t('unticking a module at chain level removes its tile and blocks its pages on the server', fn () => $this->rolled(function () use ($features, $ids) {
            $this->cleanTree();
            $this->resetCaches();
            $owner = $this->actAs('chainA.owner');
            if ($features->denial($owner, 'kitchen') !== null || !in_array('kitchen', $features->visibleModules($owner), true)) {
                return 'the kitchen tile should be available before the change';
            }
            $submitted = Presets::all('chain');
            $submitted['kitchen'] = [];
            $features->save('account', $ids['A'], $submitted, null, true);
            $this->resetCaches();
            $owner = $this->actAs('chainA.owner');
            if ($features->denial($owner, 'kitchen') !== 'off' || $features->denial($owner, 'kitchen', 'kitchen.pos') !== 'off') {
                return 'kitchen pages are still open after untick';
            }
            if (in_array('kitchen', $features->visibleModules($owner), true)) {
                return 'the kitchen tile is still listed';
            }
            return in_array('front_desk', $features->visibleModules($owner), true) ? true : 'another tile disappeared as well';
        }));

        $this->t('only differences from the level above are stored (saving the preset again stores nothing)', fn () => $this->rolled(function () use ($features, $ids, $acc) {
            $this->cleanTree();
            $this->resetCaches();
            $count = fn () => DB::table('settings')->where('scope_ref', 'account:' . $acc)->where('setting_key', 'like', 'features.%')->count();
            $preset = $features->effective($acc, null, null)['preset'];
            // First save: brings the chain to the preset whatever was stored before (anything left over is tidied).
            $first = $features->save('account', $ids['A'], Presets::all($preset), null, true);
            $afterFirst = $count();
            $this->resetCaches();
            // Second save of the same preset: it must change nothing and add no row.
            $second = $features->save('account', $ids['A'], Presets::all($preset), null, true);
            $afterSecond = $count();
            if ($second['changed'] !== [] || $afterSecond !== $afterFirst) {
                return 'second save changed ' . json_encode($second['changed']) . ', rows ' . $afterFirst . ' -> ' . $afterSecond . ' (first save changed ' . json_encode($first['changed']) . ')';
            }
            // Rows that remain must differ from the level above (platform); a row equal to it would be a needless copy.
            $levels = \App\Support\SettingsMerge::levels($acc, null, null);
            $rows = \App\Support\SettingsMerge::load($levels, ['features.']);
            $parent = FeatureService::compute([$levels[0]], $rows, $preset);
            foreach ($rows['account:' . $acc] ?? [] as $key => $row) {
                $m = substr((string) $key, 9);
                if (isset($parent[$m]) && $row['value'] === $parent[$m]['keys'] && !$row['locked']) {
                    return 'a stored row repeats the level above: ' . $key;
                }
            }
            return true;
        }));

        $this->t('head-office lock: a property cannot change a locked module, can change the others, and still inherits later chain changes', fn () => $this->rolled(function () use ($features, $ids, $acc) {
            $this->cleanTree();
            $this->resetCaches();
            $preset = $features->effective($acc, null, null)['preset'];
            $base = Presets::all($preset);
            $features->save('account', $ids['A'], $base, ['housekeeping' => '1'], true);
            $this->resetCaches();

            $sub = $base;
            $sub['housekeeping'] = [];
            $sub['kitchen'] = ['kitchen.pos'];
            $r = $features->save('property', $ids['isb'], $sub, null, false);
            $this->resetCaches();
            if (!in_array('housekeeping', $r['skipped'], true) || !in_array('kitchen', $r['changed'], true)) {
                return 'skipped ' . json_encode($r['skipped']) . ', changed ' . json_encode($r['changed']);
            }
            $isb = $features->effective($acc, $ids['isb']['region'], $ids['isb']['property'])['modules'];
            $lhr = $features->effective($acc, $ids['lhr']['region'], $ids['lhr']['property'])['modules'];
            if ($isb['housekeeping']['keys'] !== $base['housekeeping'] || $isb['housekeeping']['locked'] !== true) {
                return 'the locked module changed at the property';
            }
            if ($isb['kitchen']['keys'] !== ['kitchen.pos'] || $lhr['kitchen']['keys'] !== $base['kitchen']) {
                return 'the property change leaked to another property or did not apply';
            }
            $new = $base;
            $new['kitchen'] = ['kitchen.menu'];
            $features->save('account', $ids['A'], $new, null, true);
            $this->resetCaches();
            $isb = $features->effective($acc, $ids['isb']['region'], $ids['isb']['property'])['modules'];
            $lhr = $features->effective($acc, $ids['lhr']['region'], $ids['lhr']['property'])['modules'];
            return ($isb['kitchen']['keys'] === ['kitchen.pos'] && $lhr['kitchen']['keys'] === ['kitchen.menu']) ? true : 'chain change did not flow down as expected';
        }));

        $this->t('a person without the "approve" right cannot lock', fn () => $this->rolled(function () use ($features, $ids, $acc) {
            $this->cleanTree();
            $this->resetCaches();
            $preset = $features->effective($acc, null, null)['preset'];
            $features->save('account', $ids['A'], Presets::all($preset), ['spa' => '1'], false);
            $n = DB::table('settings')->where('scope_ref', 'account:' . $acc)->where('setting_key', 'features.spa')->count();
            return $n === 0 ? true : 'a lock row was written without the right';
        }));

        $this->t('"Apply hotel type" and "Default": a small hotel loses the spa, a chain gets it back', fn () => $this->rolled(function () use ($features, $ids, $acc) {
            $this->cleanTree();
            $this->resetCaches();
            $features->applyPreset('account', $ids['A'], 'small', true);
            $this->resetCaches();
            $owner = $this->actAs('chainA.owner');
            if ($features->effective($acc, null, null)['preset'] !== 'small' || $features->denial($owner, 'spa') !== 'off') {
                return 'the small hotel type did not switch the spa off';
            }
            $features->applyPreset('account', $ids['A'], 'chain', true);
            $this->resetCaches();
            $owner = $this->actAs('chainA.owner');
            return $features->denial($owner, 'spa') === null ? true : 'the chain type did not switch the spa on again';
        }));

        $this->t('the plan decides too: a module outside the plan is refused even when ticked', fn () => $this->rolled(function () use ($features, $acc) {
            $this->cleanTree();
            $plan = DB::table('hotel_accounts')->where('id', $acc)->value('plan_id');
            DB::table('plans')->where('id', $plan)->update(['features' => json_encode(['modules' => ['reservations', 'chain'], 'ai' => false])]);
            $this->resetCaches();
            $owner = $this->actAs('chainA.owner');
            $a = $features->denial($owner, 'reservations');
            $b = $features->denial($owner, 'front_desk');
            $ai = $features->accountInfo($acc)['ai'];
            return ($a === null && $b === 'plan' && $ai === false) ? true : 'reservations=' . var_export($a, true) . ' front_desk=' . var_export($b, true) . ' ai=' . var_export($ai, true);
        }));

        $this->t('the role decides too: housekeeper, front desk agent, general manager, network admin', function () use ($features) {
            $this->resetCaches();
            $cases = [
                ['isb.housekeeper', 'accounting', 'permission'], ['isb.housekeeper', 'housekeeping', null], ['isb.housekeeper', 'access', 'permission'],
                ['isb.frontdesk', 'front_desk', null], ['isb.frontdesk', 'settings', 'permission'], ['isb.frontdesk', 'subscription', 'permission'],
                ['isb.gm', 'access', null], ['isb.gm', 'settings', null], ['isb.gm', 'front_desk', null],
                ['network.admin', 'network', null], ['network.admin', 'front_desk', 'permission'],
            ];
            foreach ($cases as [$code, $module, $want]) {
                $u = $this->actAs($code);
                $got = $features->denial($u, $module);
                if ($got !== $want) {
                    return $code . ' on ' . $module . ': expected ' . var_export($want, true) . ', got ' . var_export($got, true);
                }
            }
            return true;
        });

        $this->t('options inherit chain -> property, a lock stops the property, a bad value is refused', fn () => $this->rolled(function () use ($options, $ids, $acc) {
            $this->cleanTree();
            $this->resetCaches();
            $r = $options->save('account', $ids['A'], ['language' => 'ur', 'clock' => '12'], ['language' => '1'], true);
            $this->resetCaches();
            $e = $options->effective($acc, $ids['isb']['region'], $ids['isb']['property']);
            if ($e['language']['value'] !== 'ur' || $e['language']['source'] !== 'account' || $e['language']['locked'] !== true || $e['clock']['value'] !== '12') {
                return 'the chain values did not reach the property: ' . json_encode([$e['language'], $e['clock']]);
            }
            $p = $options->save('property', $ids['isb'], ['language' => 'ar', 'clock' => '24', 'theme' => 'purple'], [], false);
            $this->resetCaches();
            $e = $options->effective($acc, $ids['isb']['region'], $ids['isb']['property']);
            if (!in_array('language', $p['skipped'], true) || !in_array('theme', $p['invalid'], true) || $e['clock']['value'] !== '24' || $e['clock']['source'] !== 'property' || $e['language']['value'] !== 'ur') {
                return 'skipped ' . json_encode($p['skipped']) . ' invalid ' . json_encode($p['invalid']) . ' ' . json_encode([$e['language']['value'], $e['clock']]);
            }
            $bad = $options->save('account', $ids['A'], ['language' => 'xx'], [], true);
            return in_array('language', $bad['invalid'], true) ? true : 'an unknown language was accepted';
        }));

        $this->t('the tests left no settings behind', function () use ($rowsBefore) {
            $n = DB::table('settings')->where(function ($w) {
                $w->where('setting_key', 'like', 'features.%')->orWhere('setting_key', 'like', 'opt.%')->orWhere('setting_key', 'hotel.preset');
            })->count();
            return $this->eq($n, $rowsBefore, 'setting rows');
        });
    }

    /* ------------------------------------------------------------------ */
    /* 18. Languages, right-to-left, texts, assistant (sub-phase 1.3)       */
    /* ------------------------------------------------------------------ */

    private function groupLanguage(): void
    {
        $this->group('18. Languages (English by default), right-to-left, fallback chain, formats and help assistant (sub-phase 1.3)');
        $this->resetCaches();

        $this->t('every language of the screen-text list exists, with all texts stored; five are right-to-left', function () {
            $keys = count(SeedTranslations::KEYS);
            foreach (SeedTranslations::all() as $code => $texts) {
                if (!DB::table('languages')->where('code', $code)->exists()) {
                    return 'language ' . $code . ' is missing in the languages table';
                }
                $n = DB::table('translations')->where('locale', $code)->count();
                if ($n < $keys) {
                    return $code . ' has ' . $n . ' stored texts, expected ' . $keys;
                }
            }
            foreach (['ar', 'ur', 'fa', 'ps', 'pa-Arab'] as $c) {
                if (DB::table('languages')->where('code', $c)->value('direction') !== 'rtl') {
                    return $c . ' is not right-to-left';
                }
            }
            return DB::table('translations')->where('needs_review', true)->count() > 0 ? true : 'no text carries the "needs review" flag';
        });

        $this->t('writing direction: Arabic, Urdu, Persian, Pashto and Shahmukhi are rtl; English, Hindi and Chinese are ltr', function () {
            T::flush();
            foreach (['ar', 'ur', 'fa', 'ps', 'pa-Arab'] as $c) {
                if (T::direction($c) !== 'rtl') {
                    return $c . ' is not rtl';
                }
            }
            foreach (['en', 'hi', 'zh', 'ja'] as $c) {
                if (T::direction($c) !== 'ltr') {
                    return $c . ' is not ltr';
                }
            }
            return true;
        });

        $this->t('fallback chain: person -> language saved in Settings -> English; a missing text shows English, then the key', fn () => $this->rolled(function () {
            T::flush();
            DB::table('translations')->insert(['locale' => 'ur', 'text_key' => 'selftest.only_ur', 'text_value' => 'URDU', 'needs_review' => true, 'created_at' => now(), 'updated_at' => now()]);
            T::setChain(['ur', 'en']);
            $a = T::get('selftest.only_ur');
            T::setChain(['xx', 'ur']);
            $b = T::get('selftest.only_ur');
            T::setChain(['fr']);
            $c = T::get('selftest.only_ur');
            $d = T::get('home');
            T::setChain(['xx']);
            $e = T::get('home');
            T::flush();
            return $this->eq([$a, $b, $c, $d, $e], ['URDU', 'URDU', 'selftest.only_ur', T::english()['home'] ? DB::table('translations')->where('locale', 'fr')->where('text_key', 'home')->value('text_value') : '', T::english()['home']], 'texts from the chain');
        }));

        $this->t('Home tile names exist in every language and differ from English in most', function () {
            $en = [];
            foreach (array_keys(Modules::all()) as $m) {
                $en[$m] = Modules::label($m);
            }
            foreach (['de', 'ar', 'ur', 'hi', 'zh'] as $code) {
                T::setChain([$code]);
                $diff = 0;
                foreach (array_keys(Modules::all()) as $m) {
                    $t = T::module($m);
                    if (trim($t) === '') {
                        T::flush();
                        return $code . ' has an empty name for ' . $m;
                    }
                    if ($t !== $en[$m]) {
                        $diff++;
                    }
                }
                T::flush();
                if ($diff < 20) {
                    return $code . ': only ' . $diff . ' of 29 tile names are translated';
                }
            }
            return true;
        });

        $this->t('numbers follow the language (German 1.234,50)', function () {
            if (!class_exists(\NumberFormatter::class)) {
                return true; // the PHP intl extension is not installed: the plain format is used; reported in the final notes
            }
            T::setChain(['de']);
            $n = app(FormatService::class)->number(1234.5, 2);
            T::flush();
            return in_array($n, ['1.234,50', "1\u{202F}234,50", '1 234,50'], true) ? ($n === '1.234,50' ? true : 'unexpected German format: ' . $n) : 'unexpected German format: ' . $n;
        });

        $this->t('the time zone of a person: his own first', function () {
            $u = $this->actAs('isb.frontdesk');
            $u->timezone = 'Pacific/Auckland';
            return $this->eq(app(FormatService::class)->zoneFor($u), 'Pacific/Auckland', 'zone');
        });

        $this->t('help assistant without a key: keyword help with links the person may open', function () {
            config(['dahiinn.anthropic.key' => '']);
            $this->resetCaches();
            $fd = $this->actAs('isb.frontdesk');
            $svc = app(AssistantService::class);
            $r = $svc->ask($fd, 'How do I change my password?', 'English');
            $urls = array_column($r['links'], 'url');
            if ($r['source'] !== 'help' || !array_filter($urls, fn ($u) => str_ends_with($u, '/account/password'))) {
                return 'password question: ' . json_encode($r);
            }
            $r = $svc->ask($fd, 'where do I add a new user', 'English');
            if (array_filter(array_column($r['links'], 'url'), fn ($u) => strpos($u, '/access/users') !== false)) {
                return 'the front desk agent was pointed to Users & Access';
            }
            $this->resetCaches();
            $owner = $this->actAs('chainA.owner');
            $r = $svc->ask($owner, 'where do I add a new user', 'English');
            return array_filter(array_column($r['links'], 'url'), fn ($u) => strpos($u, '/access/users') !== false) ? true : 'the owner was not pointed to Users & Access: ' . json_encode($r);
        });

        $this->t('help assistant privacy: the prompt lists section names of this person only, never people or data', function () {
            $this->resetCaches();
            $fd = $this->actAs('isb.frontdesk');
            $svc = app(AssistantService::class);
            $p = $svc->systemPrompt($svc->structure($fd), 'English');
            foreach (['Front Desk'] as $must) {
                if (strpos($p, $must) === false) {
                    return 'the prompt lacks ' . $must;
                }
            }
            foreach (['Accounting', 'isb.frontdesk', 'Demo Grand', '@'] as $never) {
                if (strpos($p, $never) !== false) {
                    return 'the prompt contains "' . $never . '"';
                }
            }
            return strpos($p, '150 words') !== false ? true : 'the 150-word rule is missing';
        });
    }

    private function groupHttpShell(): void
    {
        $this->group('19. Pages of sub-phase 1.3 (real requests, nothing is written)');
        $this->resetCaches();

        $this->page('chain owner: Home grid with the main tiles', '/home', 'chainA.owner', [200], ['home-grid', 'Front Desk', 'Housekeeping', 'Users &amp; Access', 'Settings'], ['No section is available']);
        $this->page('front desk agent: only his tiles, no Settings link', '/home', 'isb.frontdesk', [200], ['Front Desk', 'Reservations'], ['Accounting &amp; Finance', 'Users &amp; Access', '>Settings<']);
        $this->page('housekeeper: housekeeping tile, no accounting tile', '/home', 'isb.housekeeper', [200], ['Housekeeping'], ['Accounting &amp; Finance', 'Front Desk']);

        $this->t('Home tiles are in alphabetical order', function () {
            [$status, $body] = $this->http('/home', 'chainA.owner');
            if ($status !== 200) {
                return 'status ' . $status;
            }
            preg_match_all('/class="name">([^<]*)</', $body, $m);
            $names = array_map(fn ($x) => html_entity_decode($x, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $m[1]);
            if (count($names) < 10) {
                return 'only ' . count($names) . ' tiles';
            }
            $sorted = $names;
            $coll = class_exists(\Collator::class) ? new \Collator('en') : null;
            usort($sorted, fn ($a, $b) => $coll ? (int) $coll->compare($a, $b) : strcmp(mb_strtolower($a), mb_strtolower($b)));
            return $names === $sorted ? true : 'order is ' . implode(' | ', $names);
        });

        $this->t('the style sheet keeps exactly 6 columns for the Home grid and shows no grid lines', function () {
            $css = (string) file_get_contents(public_path('css/dahiinn.css'));
            if (!preg_match('/\.home-grid\s*\{[^}]*repeat\(6,/', $css)) {
                return 'the .home-grid rule does not have 6 columns';
            }
            return preg_match('/\.home-grid\s*\{[^}]*border/', $css) ? 'the grid has a border' : true;
        });

        $this->t('header order is Change Password, Settings, Logout; Back and Home on every page except Home', function () {
            [, $body] = $this->http('/home', 'chainA.owner');
            $a = strpos($body, 'Change Password');
            $b = strpos($body, '>Settings<');
            $c = strpos($body, '>Logout<');
            if ($a === false || $b === false || $c === false || !($a < $b && $b < $c)) {
                return 'positions ' . json_encode([$a, $b, $c]);
            }
            if (strpos($body, 'class="pagebar"') !== false) {
                return 'Home shows the Back/Home bar';
            }
            [, $acc] = $this->http('/account', 'chainA.owner');
            [, $set] = $this->http('/settings', 'chainA.owner');
            return (strpos($acc, 'class="pagebar"') !== false && strpos($set, 'class="pagebar"') !== false) ? true : 'a page lacks the Back/Home bar';
        });

        $this->page('module dashboard opens and lists its sub-features', '/m/front_desk', 'isb.frontdesk', [200], ['Arrivals', 'Night Audit']);
        $this->page('chain module shows the built screens as open', '/m/chain', 'chainA.owner', [200], ['Properties', 'Chain Settings']);
        $this->page('Users & Access module', '/m/access', 'chainA.owner', [200], ['Roles &amp; Permissions']);
        $this->page('sub-feature placeholder says when it arrives', '/m/front_desk/arrivals', 'isb.frontdesk', [200], ['sub-phase 2.4']);
        $this->page('a module of another job is refused (role)', '/m/accounting', 'isb.frontdesk', [403]);
        $this->page('owner-only module refused for staff', '/m/subscription', 'isb.frontdesk', [403]);
        $this->page('unknown module', '/m/nonsense', 'chainA.owner', [404]);
        $this->page('unknown sub-feature', '/m/front_desk/nonsense', 'chainA.owner', [404]);
        $this->page('module pages need a sign-in', '/m/front_desk', null, [302], [], [], '/login');
        $this->page('the Settings tile goes to Settings', '/m/settings', 'chainA.owner', [302], [], [], '/settings');

        $this->page('Settings: chain owner sees the tree, presets and options', '/settings', 'chainA.owner', [200], ['Hotel type', 'Sections and sub-features', 'Accounting &amp; Finance', 'The whole chain', 'Default']);
        $this->page('Settings: general manager sees his property only', '/settings', 'isb.gm', [200], ['Property: Demo Grand Islamabad'], ['The whole chain']);
        $this->page('Settings: front desk agent refused', '/settings', 'isb.frontdesk', [403]);
        $this->page('Settings: platform owner needs a hotel workspace', '/settings', 'platform.owner', [403]);
        $this->page('Settings needs a sign-in', '/settings', null, [302], [], [], '/login');

        $this->t('a module switched off in Settings is refused by the page itself, not only hidden', fn () => $this->rolled(function () {
            $this->cleanTree();
            $ids = $this->treeIds();
            $all = Presets::all('chain');
            $all['kitchen'] = [];
            app(FeatureService::class)->save('account', $ids['A'], $all, null, true);
            $this->resetCaches();
            [$status, $body] = $this->http('/m/kitchen', 'chainA.owner');
            [, $home] = $this->http('/home', 'chainA.owner');
            if ($status !== 403) {
                return '/m/kitchen answered ' . $status;
            }
            return strpos($home, 'Kitchen &amp; Restaurant') === false ? true : 'the tile is still on Home';
        }));

        $this->t('the help assistant button follows the Settings switch', fn () => $this->rolled(function () {
            $this->resetCaches();
            [, $on] = $this->http('/home', 'chainA.owner');
            $ids = $this->treeIds();
            app(OptionService::class)->save('account', $ids['A'], ['ai_assistant' => 'off'], [], true);
            $this->resetCaches();
            [, $off] = $this->http('/home', 'chainA.owner');
            return (strpos($on, 'id="assistant"') !== false && strpos($off, 'id="assistant"') === false) ? true : 'on=' . (int) (strpos($on, 'id="assistant"') !== false) . ' off=' . (int) (strpos($off, 'id="assistant"') !== false);
        }));

        $this->t('the theme of a person: dark on request, nothing forced otherwise', fn () => $this->rolled(function () {
            DB::table('users')->where('user_code', 'isb.frontdesk')->update(['theme' => 'dark']);
            [, $dark] = $this->http('/home', 'isb.frontdesk');
            DB::table('users')->where('user_code', 'isb.frontdesk')->update(['theme' => null]);
            $this->resetCaches();
            [, $auto] = $this->http('/home', 'isb.frontdesk');
            return (strpos($dark, 'data-theme="dark"') !== false && strpos($auto, 'data-theme=') === false) ? true : 'the theme attribute is wrong';
        }));

        $this->t('tile view has no letter badge, web view has the left menu with sections and sub-sections on every page', fn () => $this->rolled(function () {
            DB::table('users')->where('user_code', 'chainA.owner')->update(['layout' => null]);
            $this->resetCaches();
            [, $tiles] = $this->http('/home', 'chainA.owner');
            if (strpos($tiles, 'class="mark"') !== false || strpos($tiles, 'class="sidebar"') !== false || strpos($tiles, 'class="home-tile"') === false) {
                return 'tile view: a letter badge or a sidebar is present, or the tiles are missing';
            }
            if (strpos($tiles, 'Web view') === false) {
                return 'tile view: the look switch is missing';
            }
            if (strpos($tiles, '<svg') !== false) {
                return 'tile view: an icon is still drawn';
            }
            [, $mod] = $this->http('/m/front_desk', 'chainA.owner');
            if (strpos($mod, 'home-tile') === false || strpos($mod, 'Arrivals') === false) {
                return 'tile view: the module page is not shown as tiles';
            }
            DB::table('users')->where('user_code', 'chainA.owner')->update(['layout' => 'sidebar']);
            $this->resetCaches();
            [, $homeW] = $this->http('/home', 'chainA.owner');
            if (strpos($homeW, 'class="home-tile"') !== false || strpos($homeW, 'sec-card') === false || strpos($homeW, '<svg') !== false) {
                return 'web view: Home still shows tiles or an icon, or the section directory is missing';
            }
            [, $modW] = $this->http('/m/front_desk', 'chainA.owner');
            if (strpos($modW, 'feature-table') === false || strpos($modW, 'class="home-tile"') !== false) {
                return 'web view: the module page is not shown as a table';
            }
            foreach (['/home' => ['Welcome'], '/settings' => ['Sections and sub-features'], '/m/front_desk' => ['Night Audit']] as $uri => $words) {
                [$status, $body] = $this->http($uri, 'chainA.owner');
                if ($status !== 200 || strpos($body, 'class="sidebar"') === false || strpos($body, 'sb-group') === false || strpos($body, 'layout-sidebar') === false) {
                    return $uri . ': status ' . $status . ' or the left menu is missing';
                }
                foreach ($words as $w) {
                    if (strpos($body, $w) === false) {
                        return $uri . ' lacks "' . $w . '"';
                    }
                }
            }
            [, $arr] = $this->http('/m/front_desk/arrivals', 'chainA.owner');
            return (strpos($arr, 'class="active"') !== false) ? true : 'the open page is not highlighted in the left menu';
        }));

        $this->t('web view also wraps the platform console, with its own links', fn () => $this->rolled(function () {
            DB::table('users')->where('user_code', 'platform.owner')->update(['layout' => 'sidebar']);
            $this->resetCaches();
            [$status, $body] = $this->http('/platform', 'platform.owner');
            return ($status === 200 && strpos($body, 'class="sidebar"') !== false && strpos($body, 'Hotel accounts') !== false) ? true : 'status ' . $status;
        }));

        $this->t('English is the default: a person with no language of his own sees English even in an Arabic hotel', fn () => $this->rolled(function () {
            $acc = $this->id('C');
            $lang = (string) DB::table('properties')->where('hotel_account_id', $acc)->value('language');
            DB::table('settings')->where('scope_ref', 'like', '%' . $acc . '%')->where('setting_key', 'opt.language')->delete();
            DB::table('users')->where('user_code', 'palminn.owner')->update(['locale' => null]);
            $this->resetCaches();
            [$status, $body] = $this->http('/home', 'palminn.owner');
            T::flush();
            if ($status !== 200) {
                return 'status ' . $status;
            }
            return (strpos($body, 'lang="en"') !== false && strpos($body, 'dir="ltr"') !== false)
                ? true
                : 'the page was not English (the Palm Inn property language is "' . $lang . '")';
        }));

        $this->t('an Arabic-speaking person gets right-to-left pages with Arabic tile names', fn () => $this->rolled(function () {
            DB::table('users')->where('user_code', 'isb.frontdesk')->update(['locale' => 'ar']);
            $this->resetCaches();
            [$status, $body] = $this->http('/home', 'isb.frontdesk');
            $word = SeedTranslations::all()['ar']['mod.front_desk'];
            T::flush();
            if ($status !== 200 || strpos($body, 'dir="rtl"') === false || strpos($body, 'lang="ar"') === false) {
                return 'status ' . $status . ', the page is not marked rtl/ar';
            }
            return strpos($body, htmlspecialchars($word, ENT_QUOTES)) !== false ? true : 'the Arabic tile name is not on the page';
        }));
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
        $this->groupHttpShell();
    }
}
ST_EOF, 'Command: Dahiinn:selftest (adds groups 16 to 19: catalogue, tree, languages, pages)');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files recorded so far.');
}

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
    $path = $dir . DS . DAH_MANIFEST_FILE;
    $lines = [
        'Dahiinn P1.S3 ID-0003 LOCKED ' . DAH_REVISION . ' - manifest of generated files',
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

    /* ---------------- 1. PC, project, database ---------------- */
    if (!$o['files-only']) {
        dah_check_environment();
    }
    if (!is_dir($dir)) {
        dah_fail('The project folder ' . $dir . ' does not exist. This installer upgrades sub-phase 1.2: run Dahiinn_P1_S2_001_LOCKED.php first.');
    }
    if (!is_writable($dir)) {
        dah_fail('The folder ' . $dir . ' is not writable. Check that it is not read-only.');
    }
    $pdo = null;
    if (!$o['files-only']) {
        dah_head('Project and MySQL database');
        dah_require_project($dir);
        try {
            $pdo = dah_db_connect($o, (string) $o['db-name']);
        } catch (PDOException $e) {
            dah_say('  [FAIL] Could not connect to the database ' . $o['db-name'] . ' at ' . $o['db-host'] . ':' . $o['db-port'] . ' as user "' . $o['db-user'] . '".');
            dah_say('         MySQL said: ' . $e->getMessage());
            dah_say();
            dah_say('  What to do:');
            dah_say('    1. In Laragon press "Start All" and wait until MySQL shows as running.');
            dah_say('    2. If your MySQL user or password is different, add --db-user=... --db-pass=... to the command.');
            return 1;
        }
        dah_ok('Connected to database ' . $o['db-name'] . '.');
    }
    dah_guard_version($dir, $pdo);

    /* ---------------- 2. application files ---------------- */
    dah_head('Writing the sub-phase 1.3 files');
    dah_files_core();
    dah_files_web_php();
    dah_files_commands();
    dah_files_views();

    $manifest = dah_write_manifest($dir);
    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files written. Manifest: ' . dah_rel($dir, $manifest));
    if ($GLOBALS['DAH']['backup']) {
        dah_ok(count($GLOBALS['DAH']['backup']) . ' files of sub-phase 1.2 were replaced. Copies are in ' . dah_rel($dir, (string) $GLOBALS['DAH']['backup_dir']));
    }

    if ($o['files-only']) {
        dah_head('Done (--files-only)');
        dah_ok('The application files were written. No database step was run.');
        return 0;
    }

    /* ---------------- 3. syntax check before touching the database ---------------- */
    dah_head('Checking the written code');
    if (dah_lint_generated($dir) > 0) {
        dah_fail('Some generated files have a syntax error (listed above). The database was not touched. Paste this screen to me and I will send the corrected file. '
            . 'Copies of your earlier files are in ' . dah_rel($dir, (string) ($GLOBALS['DAH']['backup_dir'] ?? 'storage/app')) . '.');
    }
    foreach (['config:clear', 'route:clear', 'view:clear'] as $cmd) {
        dah_artisan($cmd . ' --ansi');
    }

    /* ---------------- 4. migrations ---------------- */
    dah_head('Database tables (migrations)');
    $code = dah_artisan('migrate --force');
    if ($code !== 0) {
        dah_fail('The migrations stopped with an error (exit code ' . $code . '). Read the message above. Your data is safe: every migration checks before it creates. Paste this screen to me.');
    }
    dah_ok('All tables are in place.');

    /* ---------------- 5. reference data, owners, demo ---------------- */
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

    /* ---------------- 6. version markers ---------------- */
    dah_head('Version markers');
    dah_marker_write($dir);
    if ($pdo) {
        dah_db_marker_write($pdo);
    }
    dah_ok('Version ' . DAH_VERSION . ' recorded in storage/app/Dahiinn_version.json and in the database.');

    /* ---------------- 7. checks ---------------- */
    dah_head('Install check');
    $checkCode = dah_artisan('Dahiinn:install --check');

    dah_head('Full code check (syntax, routes, views)');
    $codeCheck = dah_run_check($dir);

    dah_head('Self-test (isolation, permissions, sign-in rules, settings tree, languages, pages)');
    $selftestCode = dah_artisan('Dahiinn:selftest');

    /* ---------------- 8. final report ---------------- */
    dah_say();
    dah_say('==============================================================');
    dah_say(' DAHIINN P1.S3 - FINAL REPORT');
    dah_say('==============================================================');
    dah_say('  Install check : ' . ($checkCode === 0 ? 'PASS' : 'PROBLEMS (see above)'));
    dah_say('  Code check    : ' . ($codeCheck === 0 ? 'PASS' : 'PROBLEMS (see above)'));
    dah_say('  Self-test     : ' . ($selftestCode === 0 ? 'ALL PASSED' : 'FAILURES (see the list above)'));
    dah_say('  Files written : ' . count($GLOBALS['DAH']['manifest']) . '  (list: ' . dah_rel($dir, $manifest) . ')');
    dah_say();
    dah_say('  Open the site:');
    dah_say('    - Laragon with auto virtual hosts:  http://dahiinn.test');
    dah_say('    - or in this folder run  php artisan serve  and open  http://127.0.0.1:8000');
    dah_say('  Your logins did not change. The twelve key logins and passwords are in CREDENTIALS_P1_S1.txt.');
    dah_say('  New in 1.3: Home is now a grid of module tiles (6 compact columns, alphabetical). Settings (top right)');
    dah_say('  holds the feature tree, hotel types, options and head-office locks. Dark/light button, 30 languages with');
    dah_say('  right-to-left, time zones and the help assistant (the "?" button) are in every page.');
    dah_say('  The module screens themselves (rooms, reservations, ...) arrive in Phases 2 to 7; their tiles and');
    dah_say('  sub-feature pages are real, protected placeholders that name the sub-phase in which they arrive.');
    dah_say('  Machine-made translations are flagged "needs review". The AI answers use a built-in keyword help until');
    dah_say('  ANTHROPIC_API_KEY is set in the .env file.');
    dah_say();
    dah_say('  Next sub-phase: 1.4 (form engine, list toolkit, audit log, approvals, notifications, templates, offline shell).');
    dah_say('==============================================================');

    return ($checkCode === 0 && $codeCheck === 0 && $selftestCode === 0) ? 0 : 1;
}

exit(dah_main($argv));

/* ===================== END OF PART 3 of 3 - the installer is complete ===================== */
