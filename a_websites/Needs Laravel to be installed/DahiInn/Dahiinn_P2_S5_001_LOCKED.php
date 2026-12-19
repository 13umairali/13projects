<?php
/**


 * Dahiinn P2.S5 ID-0001 LOCKED R1
 *
 * DAHIINN - Hotel Management SaaS
 * Installer for Phase 2, Sub-phase 2.5 (Billing and Folio: guest folios, split windows, payments, invoices, credit notes,
 * deposits, corporate and agent statements). An UPGRADE of sub-phase 2.4.
 * Locked file name : Dahiinn_P2_S5_001_LOCKED.php   (assembled from 3 numbered parts)
 * Revision         : R1
 *
 * Run it from the Laragon Terminal, inside C:\Laragon\www\DahiInn :
 *     php Dahiinn_P2_S5_001_LOCKED.php
 *
 * PART MAP (the three parts are joined in order into ONE php file):
 *   part 1 : header, options, helpers, version markers, file writer (with automatic backup), --check,
 *            then the code: billing service and controller, front desk, registers
 *   part 2 : the pages (Blade views), routes, catalogue
 *   part 3 : self-test (groups 30 and 31), main program flow, final report
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    echo "Please run this file from a terminal:  php Dahiinn_P2_S5_001_LOCKED.php\n";
    exit(1);
}

date_default_timezone_set('UTC');

const DS = DIRECTORY_SEPARATOR;
const DAH_PRODUCT = 'Dahiinn';
const DAH_PHASE = 2;
const DAH_SUB = 5;
const DAH_VERSION = '2.5';
const DAH_REVISION = 'R1';
const DAH_INSTALLER_FILE = 'Dahiinn_P2_S5_001_LOCKED.php';
const DAH_TAG = 'Dahiinn P2.S5';
const DAH_MANIFEST_FILE = 'Dahiinn_P2_S5_003_LOCKED.txt';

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
    dah_say('This installer UPGRADES a project that already runs sub-phase 2.4.');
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

/* Stops unless this folder is a Dahiinn project at version 2.4 or newer. */
function dah_require_project(string $dir): void
{
    if (!is_file($dir . DS . 'artisan')) {
        dah_fail('There is no Laravel project in ' . $dir . '. This installer upgrades sub-phase 2.4: run Dahiinn_P2_S4_001_LOCKED.php first.');
    }
    $m = dah_marker_read($dir);
    $v = $m['version'] ?? null;
    if ($v === null) {
        dah_fail('The project in ' . $dir . ' has no Dahiinn version marker (storage/app/Dahiinn_version.json). Run Dahiinn_P1_S1_001_LOCKED.php first.');
    }
    if (version_compare((string) $v, '2.4', '<')) {
        dah_fail('The project is at version ' . $v . '. This installer needs sub-phase 2.4 (run Dahiinn_P2_S4_001_LOCKED.php first).');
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
        $GLOBALS['DAH']['backup_dir'] = dah_dir() . DS . 'storage' . DS . 'app' . DS . 'Dahiinn_backup_P2_S5_' . gmdate('Ymd_His');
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

/* ====================================================================== */
/* PART 1 of 3 - (Dahiinn P2.S5) services, controllers, engine, registers */
/* ====================================================================== */

function dah_files_code(): void
{
    dah_put('app/Support/Registers.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * The registers built on the form engine. A register is a list of records with one form, one list, print, PDF, Excel / CSV,
 * import, select all and delete. Later sub-phases add their own registers (guests, suppliers, items ...) with just a spec here.
 *
 *  screen          : permission screen that guards it (view, add, edit, delete, print, export, import)
 *  module/feature  : where it sits on Home
 *  delete_approval : a person who may delete but may not approve only SENDS a delete request to an approver
 *  check / prepare : 'Class@method' hooks: check() adds rules to validation, prepare() computes values just before saving (reservations)
 *  show_extra      : a view included under the record page (action buttons)
 *  offline         : the form may be queued on the device while offline (never for registers with sensitive fields)
 *  unique          : fields whose value must differ between the records of one property (letters in any case)
 *  used_by         : [register, field, label] lists: a record that is still used there cannot be deleted
 *  rules           : extra Laravel rules per field, for example 'end' => 'after_or_equal:start'
 *  needs_property  : the record belongs to ONE property, so a property must be chosen in the top bar (automatic when there is only one)
 *  title_template  : the list title built from fields, for example '{room_type} {start}'
 *  links           : extra buttons on the list page: [label, route name]
 *  internal        : used by the code only, no list page of its own
 */
class Registers
{
    public static function all(): array
    {
        return [
            'address_book' => [
                'label' => 'Address Book',
                'singular' => 'contact',
                'screen' => 'mod_profile',
                'module' => 'profile',
                'feature' => 'address_book',
                'title_field' => 'full_name',
                'delete_approval' => true,
                'offline' => false,   // holds a sensitive field (ID number): never stored in the browser
                'fields' => [
                    'full_name|Full name|text|rl',
                    'company|Company|text|l',
                    'phone|Phone|phone|l',
                    'email|E-mail|email|l',
                    'country|Country (2 letters)|country|l',
                    'id_number|ID / passport number|id_number|e',
                    'credit_limit|Credit limit|money|',
                    'vip|VIP|checkbox|l',
                    'notes|Notes|textarea|',
                ],
            ],
            'reminders' => [
                'label' => 'Reminders',
                'singular' => 'reminder',
                'screen' => 'mod_profile',
                'module' => 'profile',
                'feature' => 'reminders',
                'title_field' => 'what',
                'delete_approval' => false,
                'offline' => true,
                'fields' => [
                    'what|What|text|rl',
                    'due|Due date|date|rl',
                    'priority|Priority|select|l|low=Low,normal=Normal,high=High',
                    'done|Done|checkbox|l',
                    'note|Note|textarea|',
                ],
            ],
            // ------------------------------------------------------------------ Rooms & Rates (sub-phase 2.1)
            'room_types' => [
                'label' => 'Room Types', 'singular' => 'room type', 'screen' => 'mod_rooms', 'module' => 'rooms', 'feature' => 'room_types',
                'title_field' => 'name', 'delete_approval' => false, 'offline' => false,
                'unique' => ['code'],
                'used_by' => [['rooms', 'room_type', 'rooms'], ['rates', 'room_type', 'rate rows'], ['packages', 'room_type', 'packages'], ['inventory_overrides', 'room_type', 'calendar settings'], ['reservations', 'room_type', 'reservations'], ['group_blocks', 'room_type', 'group blocks'], ['waitlist', 'room_type', 'waiting-list entries']],
                'fields' => [
                    'code|Code|text|rl',
                    'name|Name|text|rl',
                    'bed_type|Bed type|select|l|single=Single,twin=Twin,double=Double,queen=Queen,king=King,suite=Suite',
                    'base_occupancy|Standard occupancy (adults)|number|rl',
                    'max_adults|Maximum adults|number|rl',
                    'max_children|Maximum children|number|r',
                    'size_m2|Size in square metres|number|',
                    'view|View|select||city=City,garden=Garden,sea=Sea,pool=Pool,mountain=Mountain,none=None',
                    'base_rate|Base rate per night|money|rl',
                    'extra_adult|Extra adult per night|money|',
                    'extra_child|Child per night|money|',
                    'amenities|Amenities|textarea|',
                    'active|Active|checkbox|ld',
                ],
            ],
            'rooms' => [
                'label' => 'Rooms', 'singular' => 'room', 'screen' => 'mod_rooms', 'module' => 'rooms', 'feature' => 'rooms',
                'title_field' => 'number', 'delete_approval' => false, 'offline' => false,
                'unique' => ['number'], 'needs_property' => true,
                'links' => [['Inventory calendar', 'rooms.calendar']],
                'fields' => [
                    'number|Room number|text|rl',
                    'room_type|Room type|lookup|rl|room_types',
                    'floor|Floor|text|l',
                    'status|Status|select|rl|clean=Clean,dirty=Dirty,inspected=Inspected,out_of_order=Out of order,out_of_service=Out of service',
                    'smoking|Smoking room|checkbox|',
                    'connecting|Connecting room number|text|',
                    'notes|Notes|textarea|',
                ],
            ],
            'rate_plans' => [
                'label' => 'Rate Plans', 'singular' => 'rate plan', 'screen' => 'mod_rooms', 'module' => 'rooms', 'feature' => 'rate_plans',
                'title_field' => 'name', 'delete_approval' => false, 'offline' => false,
                'unique' => ['code'],
                'used_by' => [['rates', 'rate_plan', 'rate rows'], ['reservations', 'rate_plan', 'reservations']],
                'fields' => [
                    'code|Code|text|rl',
                    'name|Name|text|rl',
                    'meal_plan|Meal plan|select|rl|room_only=Room only,bb=Bed and breakfast,hb=Half board,fb=Full board,ai=All inclusive',
                    'adjust_percent|Adjustment against the base rate (%, minus = cheaper)|number|l',
                    'refundable|Refundable|checkbox|ld',
                    'cancel_days|Free cancellation until (days before arrival)|number|',
                    'min_stay|Minimum nights|number|',
                    'active|Active|checkbox|ld',
                ],
            ],
            'seasons' => [
                'label' => 'Seasons', 'singular' => 'season', 'screen' => 'mod_rooms', 'module' => 'rooms', 'feature' => 'seasons',
                'title_field' => 'name', 'delete_approval' => false, 'offline' => false,
                'rules' => ['end' => 'after_or_equal:start'],
                'fields' => [
                    'name|Name|text|rl',
                    'start|From date|date|rl',
                    'end|To date (included)|date|rl',
                    'adjust_percent|Adjustment against the base rate (%, minus = cheaper)|number|rl',
                    'priority|Priority (higher wins when seasons overlap)|number|l',
                ],
            ],
            'rates' => [
                'label' => 'Rates', 'singular' => 'rate', 'screen' => 'mod_rooms', 'module' => 'rooms', 'feature' => 'rates',
                'title_field' => 'rate', 'title_template' => '{room_type}: {start} to {end}', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true,
                'rules' => ['end' => 'after_or_equal:start'],
                'links' => [['Price check', 'rooms.quote']],
                'fields' => [
                    'room_type|Room type|lookup|rl|room_types',
                    'rate_plan|Rate plan (blank = every plan)|lookup|l|rate_plans',
                    'start|From date|date|rl',
                    'end|To date (included)|date|rl',
                    'rate|Rate per night|money|rl',
                    'weekend_rate|Weekend rate (Friday and Saturday nights)|money|l',
                ],
            ],
            'packages' => [
                'label' => 'Packages', 'singular' => 'package', 'screen' => 'mod_rooms', 'module' => 'rooms', 'feature' => 'packages',
                'title_field' => 'name', 'delete_approval' => false, 'offline' => false,
                'unique' => ['code'],
                'used_by' => [['reservations', 'package', 'reservations']],
                'rules' => ['end' => 'after_or_equal:start'],
                'fields' => [
                    'code|Code|text|rl',
                    'name|Name|text|rl',
                    'price_mode|Price is charged|select|rl|per_night=Per night,per_stay=Per stay,per_person_night=Per person per night',
                    'price|Price|money|rl',
                    'start|Valid from|date|rl',
                    'end|Valid to (included)|date|rl',
                    'room_type|Only for this room type (blank = all)|lookup|l|room_types',
                    'description|Description and what is included|textarea|',
                    'active|Active|checkbox|ld',
                ],
            ],
            'inventory_overrides' => [
                'label' => 'Inventory settings', 'singular' => 'setting', 'screen' => 'mod_rooms', 'module' => 'rooms', 'feature' => 'inventory_calendar',
                'title_field' => 'day', 'title_template' => '{room_type} {day}', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true, 'internal' => true,
                'fields' => [
                    'room_type|Room type|lookup|r|room_types',
                    'day|Date|date|r',
                    'stop_sell|Stop sell|checkbox|',
                    'sell_limit|Sell at most (rooms)|number|',
                ],
            ],
            // ------------------------------------------------------------------ Reservations (sub-phase 2.2)
            'reservations' => [
                'label' => 'Reservations', 'singular' => 'reservation', 'screen' => 'mod_reservations', 'module' => 'reservations', 'feature' => 'reservations',
                'title_field' => 'guest_name', 'title_template' => '{number} - {guest_name}', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true,
                'check' => 'App\\Services\\ReservationService@check', 'prepare' => 'App\\Services\\ReservationService@prepare',
                'show_extra' => 'reservations._actions',
                'rules' => ['check_out' => 'after:check_in'],
                'links' => [['Cancellations & no-shows', 'reservations.cancellations'], ['Online bookings', 'reservations.online']],
                'fields' => [
                    'number|Reservation number|text|lh',
                    'guest_name|Guest name|text|rl',
                    'guest|Guest profile (optional)|lookup||guests',
                    'phone|Phone|phone|l',
                    'email|E-mail|email|',
                    'room_type|Room type|lookup|rl|room_types',
                    'rate_plan|Rate plan|lookup||rate_plans',
                    'package|Package|lookup||packages',
                    'corporate|Corporate account|lookup||corporate_accounts',
                    'agent|Agent|lookup||agents',
                    'group_block|Group block|lookup||group_blocks',
                    'check_in|Check-in date|date|rl',
                    'check_out|Check-out date|date|rl',
                    'adults|Adults|number|rl',
                    'children|Children|number|',
                    'source|Source|select|l|direct=Direct,phone=Phone,walk_in=Walk-in,agent=Agent,online=Online,other=Other',
                    'tentative|Tentative (a hold that is not confirmed yet)|checkbox|',
                    'status|Status|select|lh|tentative=Tentative,confirmed=Confirmed,cancelled=Cancelled,no_show=No-show,checked_in=Checked in,checked_out=Checked out',
                    'room|Room|lookup|lh|rooms',
                    'arrived_at|Arrived at|datetime|h',
                    'departed_at|Departed at|datetime|h',
                    'total|Total price|money|lh',
                    'commission|Agent commission|money|h',
                    'cancel_reason|Cancellation reason|text|h',
                    'cancel_fee|Cancellation fee|money|h',
                    'cancelled_on|Cancelled on|date|h',
                    'notes|Notes|textarea|',
                ],
            ],
            'group_blocks' => [
                'label' => 'Group Blocks', 'singular' => 'group block', 'screen' => 'mod_reservations', 'module' => 'reservations', 'feature' => 'group_blocks',
                'title_field' => 'name', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true,
                'check' => 'App\\Services\\ReservationService@checkBlock',
                'used_by' => [['reservations', 'group_block', 'reservations']],
                'rules' => ['end' => 'after_or_equal:start'],
                'fields' => [
                    'name|Group name|text|rl',
                    'contact|Contact person|text|l',
                    'phone|Phone|phone|',
                    'email|E-mail|email|',
                    'room_type|Room type|lookup|rl|room_types',
                    'rooms|Rooms held per night|number|rl',
                    'start|First night|date|rl',
                    'end|Last night (included)|date|rl',
                    'cutoff|Release date (rooms not picked up go back on sale after it)|date|l',
                    'status|Status|select|rl|tentative=Tentative,definite=Definite,released=Released',
                    'rate|Group rate per night (blank = normal rates)|money|',
                    'notes|Notes|textarea|',
                ],
            ],
            'waitlist' => [
                'label' => 'Waitlist', 'singular' => 'waiting-list entry', 'screen' => 'mod_reservations', 'module' => 'reservations', 'feature' => 'waitlist',
                'title_field' => 'guest_name', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true,
                'rules' => ['check_out' => 'after:check_in'],
                'links' => [['Match with free rooms', 'reservations.waitlist_match']],
                'fields' => [
                    'guest_name|Guest name|text|rl',
                    'phone|Phone|phone|l',
                    'email|E-mail|email|',
                    'room_type|Room type wanted|lookup|rl|room_types',
                    'check_in|Check-in date|date|rl',
                    'check_out|Check-out date|date|rl',
                    'adults|Adults|number|rl',
                    'children|Children|number|',
                    'status|Status|select|rl|waiting=Waiting,offered=Offered,converted=Booked,expired=Expired',
                    'notes|Notes|textarea|',
                ],
            ],
            'booking_engine' => [
                'label' => 'Booking Engine Settings', 'singular' => 'setting', 'screen' => 'mod_reservations', 'module' => 'reservations', 'feature' => 'booking_engine_settings',
                'title_field' => 'enabled', 'title_template' => 'Booking engine', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true, 'internal' => true,
                'fields' => [
                    'enabled|Accept online bookings|checkbox|',
                    'window_days|How far ahead a guest may book (days)|number|',
                    'min_nights|Fewest nights per online booking|number|',
                    'max_nights|Most nights per online booking|number|',
                    'default_plan|Rate plan offered online|lookup||rate_plans',
                    'deposit_percent|Deposit asked for (%)|percent|',
                    'hold_minutes|Hold an unpaid online booking for (minutes)|number|',
                    'policy|Booking and cancellation policy shown to the guest|textarea|',
                ],
            ],
            // ------------------------------------------------------------------ Guests & CRM (sub-phase 2.3)
            'guests' => [
                'label' => 'Guest Register', 'singular' => 'guest', 'screen' => 'mod_guests', 'module' => 'guests', 'feature' => 'guest_register',
                'title_field' => 'full_name', 'delete_approval' => true, 'offline' => false,      // holds a sensitive field (ID number): never stored in the browser
                'unique' => ['email'],
                'prepare' => 'App\\Services\\GuestService@prepareGuest',
                'show_extra' => 'guests._profile',
                'used_by' => [['reservations', 'guest', 'reservations'], ['guest_preferences', 'guest', 'preferences'], ['consents', 'guest', 'consent records'], ['feedback', 'guest', 'feedback entries'], ['loyalty', 'guest', 'loyalty entries']],
                'links' => [['Blacklist / VIP', 'guests.flags'], ['Loyalty balances', 'guests.loyalty']],
                'fields' => [
                    'full_name|Full name|text|rl',
                    'phone|Phone|phone|l',
                    'email|E-mail|email|l',
                    'nationality|Nationality (2 letters)|country|l',
                    'dob|Date of birth|date|',
                    'gender|Gender|select||female=Female,male=Male,other=Other',
                    'id_type|ID document|select||passport=Passport,national_id=National ID,driving_licence=Driving licence,other=Other',
                    'id_number|ID / passport number|id_number|e',
                    'address|Address|textarea|',
                    'city|City|text|l',
                    'company|Corporate account|lookup||corporate_accounts',
                    'guest_status|Status|select|lh|normal=Normal,vip=VIP,blacklisted=Blacklisted',
                    'flag_reason|Reason for the status|text|h',
                    'flagged_on|Status set on|date|h',
                    'notes|Notes|textarea|',
                ],
            ],
            'corporate_accounts' => [
                'label' => 'Corporate Accounts', 'singular' => 'corporate account', 'screen' => 'mod_guests', 'module' => 'guests', 'feature' => 'corporate_accounts',
                'title_field' => 'name', 'delete_approval' => false, 'offline' => false,
                'unique' => ['code'],
                'used_by' => [['guests', 'company', 'guests'], ['reservations', 'corporate', 'reservations']],
                'fields' => [
                    'code|Code|text|rl',
                    'name|Company name|text|rl',
                    'contact|Contact person|text|l',
                    'phone|Phone|phone|l',
                    'email|E-mail|email|',
                    'address|Address|textarea|',
                    'tax_id|Tax or registration number|text|',
                    'credit_limit|Credit limit|money|l',
                    'payment_terms|Payment terms (days)|number|',
                    'discount_percent|Agreed discount on room rates (%)|percent|l',
                    'active|Active|checkbox|ld',
                    'notes|Notes|textarea|',
                ],
            ],
            'agents' => [
                'label' => 'Agents', 'singular' => 'agent', 'screen' => 'mod_guests', 'module' => 'guests', 'feature' => 'agents',
                'title_field' => 'name', 'delete_approval' => false, 'offline' => false,
                'unique' => ['code'],
                'used_by' => [['reservations', 'agent', 'reservations']],
                'fields' => [
                    'code|Code|text|rl',
                    'name|Name|text|rl',
                    'agent_type|Type|select|rl|travel_agent=Travel agent,tour_operator=Tour operator,online_agency=Online agency,corporate_booker=Corporate booker,other=Other',
                    'contact|Contact person|text|l',
                    'phone|Phone|phone|l',
                    'email|E-mail|email|',
                    'country|Country (2 letters)|country|',
                    'commission_percent|Commission (%)|percent|l',
                    'payment_terms|Payment terms (days)|number|',
                    'active|Active|checkbox|ld',
                    'notes|Notes|textarea|',
                ],
            ],
            'guest_preferences' => [
                'label' => 'Preferences', 'singular' => 'preference', 'screen' => 'mod_guests', 'module' => 'guests', 'feature' => 'preferences',
                'title_field' => 'preference', 'title_template' => '{guest}: {preference}', 'delete_approval' => false, 'offline' => false,
                'fields' => [
                    'guest|Guest|lookup|rl|guests',
                    'category|Kind|select|rl|room=Room,bed=Bed and bedding,pillow=Pillow,food=Food and drink,newspaper=Newspaper,transport=Transport,other=Other',
                    'preference|Preference|text|rl',
                    'notes|Notes|textarea|',
                ],
            ],
            'consents' => [
                'label' => 'Consents', 'singular' => 'consent record', 'screen' => 'mod_guests', 'module' => 'guests', 'feature' => 'consents',
                'title_field' => 'consent_type', 'title_template' => '{guest}: {consent_type}', 'delete_approval' => false, 'offline' => false,
                'fields' => [
                    'guest|Guest|lookup|rl|guests',
                    'consent_type|Consent for|select|rl|marketing_email=Marketing e-mail,marketing_sms=Marketing SMS,data_processing=Keeping my data,photo=Photos,third_party=Sharing with partners',
                    'status|Decision|select|rl|given=Given,withdrawn=Withdrawn',
                    'date|Date|date|rl',
                    'method|How it was given|select|l|paper=Paper form,registration=Registration card,email=E-mail,verbal=Verbally,web=Website',
                    'notes|Notes|textarea|',
                ],
            ],
            'feedback' => [
                'label' => 'Feedback & Reviews', 'singular' => 'review', 'screen' => 'mod_guests', 'module' => 'guests', 'feature' => 'feedback_reviews',
                'title_field' => 'rating', 'title_template' => '{date}: {rating}/5', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true,
                'rules' => ['rating' => 'between:1,5', 'cleanliness' => 'between:1,5', 'service' => 'between:1,5', 'location' => 'between:1,5', 'value' => 'between:1,5'],
                'fields' => [
                    'date|Date|date|rl',
                    'guest|Guest (optional)|lookup|l|guests',
                    'source|Where it came from|select|rl|in_person=In person,card=Comment card,email=E-mail,google=Google,tripadvisor=TripAdvisor,booking_site=Booking site,other=Other',
                    'rating|Overall rating (1 to 5)|number|rl',
                    'cleanliness|Cleanliness (1 to 5)|number|',
                    'service|Service (1 to 5)|number|',
                    'location|Location (1 to 5)|number|',
                    'value|Value for money (1 to 5)|number|',
                    'comments|What the guest said|textarea|',
                    'status|Follow-up|select|rl|new=New,responded=Responded,resolved=Resolved',
                    'response|Our reply or action|textarea|',
                ],
            ],
            'folios' => [
                'label' => 'Guest Folios', 'singular' => 'folio', 'screen' => 'mod_billing', 'module' => 'billing', 'feature' => 'guest_folios',
                'title_field' => 'number', 'title_template' => '{number} - {guest_name}', 'delete_approval' => true, 'offline' => false,
                'needs_property' => true,
                'check' => 'App\\Services\\BillingService@blockForm',
                'show_extra' => 'billing._folio',
                'links' => [['Split windows', 'billing.windows']],
                'fields' => [
                    'number|Folio number|text|lh',
                    'reservation|Reservation|lookup|lh|reservations',
                    'guest_name|Guest|text|lh',
                    'status|Status|select|lh|open=Open,closed=Closed',
                    'closed_on|Closed on|date|h',
                ],
            ],
            'folio_charges' => [
                'label' => 'Folio Charges', 'singular' => 'charge', 'screen' => 'mod_billing', 'module' => 'billing', 'feature' => 'guest_folios',
                'title_field' => 'description', 'delete_approval' => true, 'offline' => false,
                'needs_property' => true, 'internal' => true,
                'fields' => [
                    'folio|Folio|lookup|lh|folios',
                    'window|Window|select|lh|A=A,B=B,C=C,D=D',
                    'date|Date|date|lh',
                    'description|Description|text|lh',
                    'category|Category|select|lh|room=Room,food=Food,minibar=Minibar,laundry=Laundry,phone=Phone,transport=Transport,tax=Tax,adjustment=Adjustment,other=Other',
                    'amount|Amount|money|lh',
                    'voided|Voided|checkbox|h',
                    'void_reason|Void reason|text|h',
                ],
            ],
            'payments' => [
                'label' => 'Payments', 'singular' => 'payment', 'screen' => 'mod_billing', 'module' => 'billing', 'feature' => 'payments',
                'title_field' => 'method', 'title_template' => '{kind} {amount} {method}', 'delete_approval' => true, 'offline' => false,
                'needs_property' => true,
                'check' => 'App\\Services\\BillingService@blockForm',
                'fields' => [
                    'folio|Folio|lookup|lh|folios',
                    'window|Window|select|lh|A=A,B=B,C=C,D=D',
                    'date|Date|date|lh',
                    'kind|Type|select|lh|payment=Payment,refund=Refund',
                    'method|Method|select|lh|cash=Cash,card=Card,bank=Bank transfer,cheque=Cheque,deposit=Deposit,other=Other',
                    'amount|Amount|money|lh',
                    'reference|Reference|text|lh',
                ],
            ],
            'deposits' => [
                'label' => 'Deposits', 'singular' => 'deposit', 'screen' => 'mod_billing', 'module' => 'billing', 'feature' => 'deposits',
                'title_field' => 'amount', 'title_template' => '{reservation}: {amount}', 'delete_approval' => true, 'offline' => false,
                'needs_property' => true,
                'check' => 'App\\Services\\BillingService@checkDeposit', 'prepare' => 'App\\Services\\BillingService@prepareDeposit',
                'show_extra' => 'billing._deposit',
                'fields' => [
                    'reservation|Reservation|lookup|rl|reservations',
                    'amount|Amount|money|rl',
                    'date|Date|date|rl',
                    'method|Method|select|rl|cash=Cash,card=Card,bank=Bank transfer,cheque=Cheque,other=Other',
                    'reference|Reference|text|l',
                    'status|Status|select|lh|held=Held,applied=Applied to the folio,refunded=Refunded',
                    'folio|Folio|lookup|h|folios',
                    'applied_on|Applied on|date|h',
                    'refunded_on|Refunded on|date|h',
                    'notes|Notes|textarea|',
                ],
            ],
            'invoices' => [
                'label' => 'Invoices', 'singular' => 'invoice', 'screen' => 'mod_billing', 'module' => 'billing', 'feature' => 'invoices',
                'title_field' => 'number', 'title_template' => '{number} - {guest_name}', 'delete_approval' => true, 'offline' => false,
                'needs_property' => true,
                'check' => 'App\\Services\\BillingService@blockForm',
                'show_extra' => 'billing._invoice',
                'fields' => [
                    'number|Invoice number|text|lh',
                    'folio|Folio|lookup|lh|folios',
                    'window|Window|select|lh|A=A,B=B,C=C,D=D',
                    'date|Date|date|lh',
                    'guest_name|Billed to|text|lh',
                    'reservation_number|Reservation|text|h',
                    'total|Total|money|lh',
                    'credited|Credited|money|h',
                ],
            ],
            'credit_notes' => [
                'label' => 'Credit Notes', 'singular' => 'credit note', 'screen' => 'mod_billing', 'module' => 'billing', 'feature' => 'credit_notes',
                'title_field' => 'number', 'title_template' => '{number} - {invoice}', 'delete_approval' => true, 'offline' => false,
                'needs_property' => true,
                'check' => 'App\\Services\\BillingService@blockForm',
                'fields' => [
                    'number|Credit note number|text|lh',
                    'invoice|Invoice|lookup|lh|invoices',
                    'date|Date|date|lh',
                    'amount|Amount|money|lh',
                    'reason|Reason|text|lh',
                ],
            ],
            'registration_cards' => [
                'label' => 'Registration Cards', 'singular' => 'registration card', 'screen' => 'mod_front_desk', 'module' => 'front_desk', 'feature' => 'registration_cards',
                'title_field' => 'guest_name', 'title_template' => '{guest_name} - {signed_on}', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true,
                'fields' => [
                    'reservation|Reservation|lookup|lh|reservations',
                    'guest_name|Guest name|text|rl',
                    'nationality|Nationality (2 letters)|country|rl',
                    'id_type|ID type|select|l|passport=Passport,national_id=National ID,driving_licence=Driving licence,other=Other',
                    'id_number|ID / passport number|id_number|e',
                    'address|Home address|textarea|',
                    'purpose|Purpose of visit|select||leisure=Leisure,business=Business,family=Family or friends,medical=Medical,other=Other',
                    'companions|Accompanying guests (names)|textarea|',
                    'vehicle|Vehicle plate|text|',
                    'signed_name|Guest signature (typed name)|signature_name|rl',
                    'signed_on|Signed on|date|rl',
                ],
            ],
            'shift_handovers' => [
                'label' => 'Shift Handover', 'singular' => 'handover', 'screen' => 'mod_front_desk', 'module' => 'front_desk', 'feature' => 'shift_handover',
                'title_field' => 'date', 'title_template' => '{date} - {shift}', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true,
                'prepare' => 'App\\Services\\FrontDeskService@prepareHandover',
                'show_extra' => 'front_desk._handover',
                'fields' => [
                    'shift|Shift|select|rl|morning=Morning,evening=Evening,night=Night',
                    'date|Date|date|rl',
                    'handed_to|Handed over to (name)|text|l',
                    'cash_in_drawer|Cash in drawer|money|',
                    'pending_tasks|Pending tasks|textarea|',
                    'notes|Notes|textarea|',
                    'status|Status|select|lh|open=Open,acknowledged=Acknowledged',
                    'acknowledged_by|Acknowledged by|text|h',
                    'acknowledged_on|Acknowledged on|datetime|h',
                ],
            ],
            'night_audits' => [
                'label' => 'Night Audits', 'singular' => 'night audit', 'screen' => 'mod_front_desk', 'module' => 'front_desk', 'feature' => 'night_audit',
                'title_field' => 'day', 'delete_approval' => false, 'offline' => false,
                'needs_property' => true, 'internal' => true,
                'fields' => [
                    'day|Business day|date|rlh',
                ],
            ],
            'loyalty' => [
                'label' => 'Loyalty', 'singular' => 'loyalty entry', 'screen' => 'mod_guests', 'module' => 'guests', 'feature' => 'loyalty',
                'title_field' => 'points', 'title_template' => '{guest}: {points}', 'delete_approval' => false, 'offline' => false,
                'check' => 'App\\Services\\GuestService@checkLoyalty',
                'links' => [['Balances and tiers', 'guests.loyalty']],
                'fields' => [
                    'guest|Guest|lookup|rl|guests',
                    'date|Date|date|rl',
                    'points|Points (minus = used)|number|rl',
                    'reason|Reason|text|rl',
                ],
            ],
        ];
    }

    /** Address of the list page of a register (the route name is built in a variable so the code check can follow it). */
    public static function url(string $key): string
    {
        $name = 'reg.' . $key . '.index';
        return route($name);
    }

    public static function has(string $key): bool
    {
        return isset(self::all()[$key]);
    }

    public static function get(string $key): array
    {
        $r = self::all()[$key] ?? null;
        if ($r === null) {
            throw new \InvalidArgumentException('Unknown register: ' . $key);
        }
        $r['key'] = $key;
        $r['parsed'] = FormSpec::parse($r['fields']);
        $r['has_sensitive'] = (bool) array_filter($r['parsed'], fn ($f) => $f['sensitive']);
        if ($r['has_sensitive']) {
            $r['offline'] = false;    // standing rule: sensitive values are never kept in the browser outbox
        }
        return $r;
    }
}
ST_EOF, 'Registers: Guest Folios, Folio Charges, Payments, Deposits, Invoices, Credit Notes');

    dah_put('app/Services/BillingService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Billing and Folio. All money is whole minor units (cents).
 *
 *  - One FOLIO per reservation (made the first time it is opened or charged). Charges and payments sit in WINDOWS A to D
 *    (A = the guest, B to D = for example the company or a sharing guest). A window's balance = charges - payments.
 *  - The night audit posts the room charge of the closed night to the folio of every in-house guest (once per night).
 *  - A folio can only be CLOSED after the guest has checked out and every window has a balance of zero. Closing writes one invoice
 *    per window that has charges. A closed folio and an invoice are never changed: a mistake is corrected with a CREDIT NOTE.
 *  - A guest cannot be checked out while a window of the folio is not settled (balance not zero).
 *  - A DEPOSIT is money taken before or during the stay; applying it makes a payment (method "deposit") on window A.
 *  - Refunds (payments with kind "refund") and credit notes are a manager's decision (permission "approve").
 * Records of charges, payments, invoices and credit notes are written by the program only; the forms of those registers refuse input.
 */
class BillingService
{
    public const WINDOWS = ['A', 'B', 'C', 'D'];
    public const METHODS = ['cash', 'card', 'bank', 'cheque', 'deposit', 'other'];
    public const CATEGORIES = ['room', 'food', 'minibar', 'laundry', 'phone', 'transport', 'tax', 'adjustment', 'other'];

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    /** Writes one record straight into a register (the form rules do not apply to program-made records). */
    private function make(string $register, string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        $rec->property_id = $propertyId;
        $rec->save();
        app(AuditService::class)->log('record.created', $rec, ['register' => $register, 'fields' => array_keys($data)], app(TenantContext::class)->accountId(), $propertyId);
        app(RecordService::class)->flushCache();
        return $rec;
    }

    private function touch(Record $rec, array $changes, string $register, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => $register, 'fields' => array_keys($changes), 'action' => $action], app(TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    private function number(string $register, string $prefix): string
    {
        $n = Record::withTrashed()->where('register', $register)->count() + 1;
        do {
            $number = $prefix . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
            $n++;
        } while (Record::withTrashed()->where('register', $register)->where('data->number', $number)->exists());
        return $number;
    }

    public function money(int $minor): string
    {
        return Money::format($minor, app(RecordService::class)->currency());
    }

    /** Hook of the registers that are written by the program only. */
    public function blockForm(array $clean, ?Record $ignore): void
    {
        throw ValidationException::withMessages(['property' => 'These records are made by the program (from the folio page), not typed in here.']);
    }

    /* ------------------------------ folios ------------------------------ */

    public function folioOf(Record $res): ?Record
    {
        return Record::query()->where('register', 'folios')->where('data->reservation', (string) $res->id)->first();
    }

    public function folioFor(Record $res): Record
    {
        $f = $this->folioOf($res);
        if ($f) {
            return $f;
        }
        $d = (array) $res->data;
        $number = $this->number('folios', 'F');
        return $this->make('folios', (string) $res->property_id, [
            'number' => $number, 'reservation' => (string) $res->id, 'guest_name' => (string) ($d['guest_name'] ?? ''), 'status' => 'open',
        ], $number . ' - ' . ($d['guest_name'] ?? ''));
    }

    /** @return array<int,Record> charges that count (not voided), oldest first */
    public function charges(Record $folio): array
    {
        return Record::query()->where('register', 'folio_charges')->where('data->folio', (string) $folio->id)
            ->orderBy('data->date')->orderBy('created_at')->get()->filter(fn ($c) => empty($c->data['voided']))->values()->all();
    }

    /** @return array<int,Record> all charges including voided ones */
    public function allCharges(Record $folio): array
    {
        return Record::query()->where('register', 'folio_charges')->where('data->folio', (string) $folio->id)
            ->orderBy('data->date')->orderBy('created_at')->get()->all();
    }

    public function payments(Record $folio): array
    {
        return Record::query()->where('register', 'payments')->where('data->folio', (string) $folio->id)
            ->orderBy('data->date')->orderBy('created_at')->get()->all();
    }

    /** Signed amount of a payment record: a refund is minus. */
    private function signed(Record $p): int
    {
        return (($p->data['kind'] ?? 'payment') === 'refund' ? -1 : 1) * (int) ($p->data['amount'] ?? 0);
    }

    /** @return array{charges:array,paid:array,balance:array,total:int,paid_total:int,due:int} per window A to D and in all */
    public function totals(Record $folio): array
    {
        $c = $p = array_fill_keys(self::WINDOWS, 0);
        foreach ($this->charges($folio) as $x) {
            $c[$x->data['window'] ?? 'A'] += (int) $x->data['amount'];
        }
        foreach ($this->payments($folio) as $x) {
            $p[$x->data['window'] ?? 'A'] += $this->signed($x);
        }
        $b = [];
        foreach (self::WINDOWS as $w) {
            $b[$w] = $c[$w] - $p[$w];
        }
        return ['charges' => $c, 'paid' => $p, 'balance' => $b, 'total' => array_sum($c), 'paid_total' => array_sum($p), 'due' => array_sum($b)];
    }

    /** Windows of the reservation's folio that are not settled: window => balance. Empty when there is no folio. */
    public function unsettled(Record $res): array
    {
        $f = $this->folioOf($res);
        return $f ? array_filter($this->totals($f)['balance'], fn ($v) => $v !== 0) : [];
    }

    private function mustBeOpen(Record $folio): void
    {
        if (($folio->data['status'] ?? 'open') !== 'open') {
            $this->fail('This folio is closed: it cannot be changed. Use a credit note on the invoice to correct it.');
        }
    }

    private function window(string $w): string
    {
        $w = strtoupper(trim($w));
        if (!in_array($w, self::WINDOWS, true)) {
            $this->fail('Choose window A, B, C or D.');
        }
        return $w;
    }

    private function dateOk(string $d): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || strtotime($d) === false) {
            $this->fail('Write the date as year-month-day.');
        }
        return $d;
    }

    public function postCharge(Record $folio, string $window, string $description, string $category, int $amount, ?string $date, ?User $by = null, ?string $night = null): Record
    {
        $this->mustBeOpen($folio);
        $window = $this->window($window);
        $description = trim($description);
        if ($description === '') {
            $this->fail('Write what the charge is for.');
        }
        if (!in_array($category, self::CATEGORIES, true)) {
            $this->fail('Choose a category.');
        }
        if ($amount === 0) {
            $this->fail('The amount cannot be zero.');
        }
        if ($amount < 0 && $category !== 'adjustment') {
            $this->fail('A minus amount is only allowed as an "adjustment" (a discount).');
        }
        $data = [
            'folio' => (string) $folio->id, 'window' => $window, 'date' => $this->dateOk($date ?: $this->today($by)), 'description' => mb_substr($description, 0, 190),
            'category' => $category, 'amount' => $amount, 'voided' => false,
        ];
        if ($night !== null) {
            $data['night'] = $night;
        }
        return $this->make('folio_charges', (string) $folio->property_id, $data, $description);
    }

    public function pay(Record $folio, string $window, string $kind, string $method, int $amount, string $reference = '', ?string $date = null, ?User $by = null): Record
    {
        $this->mustBeOpen($folio);
        $window = $this->window($window);
        if (!in_array($kind, ['payment', 'refund'], true)) {
            $this->fail('Choose payment or refund.');
        }
        if (!in_array($method, self::METHODS, true)) {
            $this->fail('Choose how it was paid.');
        }
        if ($amount <= 0) {
            $this->fail('The amount must be more than zero.');
        }
        if ($kind === 'refund') {
            $paid = $this->totals($folio)['paid'][$window];
            if ($amount > $paid) {
                $this->fail('Only ' . $this->money(max(0, $paid)) . ' was paid in window ' . $window . ': you cannot refund more.');
            }
        }
        return $this->make('payments', (string) $folio->property_id, [
            'folio' => (string) $folio->id, 'window' => $window, 'date' => $this->dateOk($date ?: $this->today($by)), 'kind' => $kind,
            'method' => $method, 'amount' => $amount, 'reference' => mb_substr(trim($reference), 0, 190),
        ], ucfirst($kind) . ' ' . $this->money($amount) . ' ' . $method);
    }

    public function moveCharge(Record $folio, Record $charge, string $window): void
    {
        $this->mustBeOpen($folio);
        $window = $this->window($window);
        if ((string) ($charge->data['folio'] ?? '') !== (string) $folio->id || !empty($charge->data['voided'])) {
            $this->fail('This charge is not on the folio.');
        }
        if (($charge->data['window'] ?? 'A') === $window) {
            $this->fail('The charge is already in window ' . $window . '.');
        }
        $this->touch($charge, ['window' => $window], 'folio_charges', 'move_window');
    }

    public function voidCharge(Record $folio, Record $charge, string $reason): void
    {
        $this->mustBeOpen($folio);
        $reason = trim($reason);
        if ($reason === '') {
            $this->fail('Write the reason for voiding the charge.');
        }
        if ((string) ($charge->data['folio'] ?? '') !== (string) $folio->id || !empty($charge->data['voided'])) {
            $this->fail('This charge is not on the folio or is already voided.');
        }
        $this->touch($charge, ['voided' => true, 'void_reason' => mb_substr($reason, 0, 190)], 'folio_charges', 'void');
    }

    /** Room charge of one closed night for every in-house guest of the property (once per night). @return int charges posted */
    public function postRoomCharges(string $propertyId, string $day, ?User $by = null): int
    {
        $posted = 0;
        $res = app(ReservationService::class);
        $rows = Record::query()->where('register', 'reservations')->where('property_id', $propertyId)->where('data->status', 'checked_in')
            ->where('data->check_in', '<=', $day)->where('data->check_out', '>', $day)->get();
        foreach ($rows as $r) {
            $folio = $this->folioFor($r);
            if (($folio->data['status'] ?? 'open') !== 'open') {
                continue;
            }
            $exists = Record::query()->where('register', 'folio_charges')->where('data->folio', (string) $folio->id)->where('data->night', $day)->exists();
            if ($exists) {
                continue;
            }
            $d = (array) $r->data;
            $q = $res->quote($d, $propertyId);
            $amount = null;
            foreach (($q['nights'] ?? []) as $n) {
                if (($n['date'] ?? '') === $day) {
                    $amount = (int) $n['amount'];
                }
            }
            if ($amount === null) {
                $nights = max(1, (int) ((strtotime((string) $d['check_out']) - strtotime((string) $d['check_in'])) / 86400));
                $amount = intdiv(2 * (int) ($d['total'] ?? 0) + $nights, 2 * $nights);
            }
            if ($amount === 0) {
                continue;
            }
            $this->postCharge($folio, 'A', 'Room ' . app(RecordService::class)->titleOf('rooms', $d['room'] ?? null) . ' - night of ' . $day, 'room', $amount, $day, $by, $day);
            $posted++;
        }
        return $posted;
    }

    /* ------------------------------ closing and invoices ------------------------------ */

    /** @return array<int,Record> the invoices written */
    public function closeFolio(Record $folio, ?User $by = null): array
    {
        $this->mustBeOpen($folio);
        $res = Record::query()->where('register', 'reservations')->find($folio->data['reservation'] ?? '');
        if (!$res || ($res->data['status'] ?? '') !== 'checked_out') {
            $this->fail('Check the guest out first: a folio is closed after the stay.');
        }
        $t = $this->totals($folio);
        $open = array_filter($t['balance'], fn ($v) => $v !== 0);
        if ($open) {
            $this->fail('Window ' . implode(', ', array_keys($open)) . ' is not settled (' . implode(', ', array_map(fn ($w, $v) => $w . ': ' . $this->money($v), array_keys($open), $open)) . '). Take the payment or move the charges first.');
        }
        $today = $this->today($by);
        return DB::transaction(function () use ($folio, $res, $t, $today) {
            $out = [];
            foreach (self::WINDOWS as $w) {
                $lines = [];
                foreach ($this->charges($folio) as $c) {
                    if (($c->data['window'] ?? 'A') === $w) {
                        $lines[] = ['date' => $c->data['date'], 'description' => $c->data['description'], 'category' => $c->data['category'], 'amount' => (int) $c->data['amount']];
                    }
                }
                if (!$lines || $t['charges'][$w] === 0) {
                    continue;
                }
                $number = $this->number('invoices', 'I');
                $bill = ($w !== 'A' && !empty($res->data['corporate'])) ? app(RecordService::class)->titleOf('corporate_accounts', $res->data['corporate']) : (string) ($res->data['guest_name'] ?? '');
                $out[] = $this->make('invoices', (string) $folio->property_id, [
                    'number' => $number, 'folio' => (string) $folio->id, 'window' => $w, 'date' => $today, 'total' => $t['charges'][$w], 'credited' => 0,
                    'guest_name' => $bill, 'reservation_number' => (string) ($res->data['number'] ?? ''), 'lines' => $lines,
                ], $number . ' - ' . $bill);
            }
            $this->touch($folio, ['status' => 'closed', 'closed_on' => $today], 'folios', 'close');
            return $out;
        });
    }

    public function creditNote(Record $invoice, int $amount, string $reason, ?User $by = null): Record
    {
        $reason = trim($reason);
        if ($reason === '') {
            $this->fail('Write the reason for the credit note.');
        }
        if ($amount <= 0) {
            $this->fail('The amount must be more than zero.');
        }
        $left = (int) $invoice->data['total'] - (int) ($invoice->data['credited'] ?? 0);
        if ($amount > $left) {
            $this->fail('At most ' . $this->money($left) . ' is left to credit on this invoice.');
        }
        return DB::transaction(function () use ($invoice, $amount, $reason, $by) {
            $number = $this->number('credit_notes', 'C');
            $note = $this->make('credit_notes', (string) $invoice->property_id, [
                'number' => $number, 'invoice' => (string) $invoice->id, 'date' => $this->today($by), 'amount' => $amount, 'reason' => mb_substr($reason, 0, 190),
            ], $number . ' - ' . ($invoice->data['number'] ?? ''));
            $this->touch($invoice, ['credited' => (int) ($invoice->data['credited'] ?? 0) + $amount], 'invoices', 'credit');
            return $note;
        });
    }

    /* ------------------------------ deposits ------------------------------ */

    public function checkDeposit(array $clean, ?Record $ignore): void
    {
        if ($ignore && ($ignore->data['status'] ?? 'held') !== 'held') {
            throw ValidationException::withMessages(['amount' => 'This deposit is ' . ($ignore->data['status'] ?? '') . ': it cannot be changed.']);
        }
        if ($ignore === null || (string) ($clean['reservation'] ?? '') !== (string) ($ignore->data['reservation'] ?? '')) {
            $r = Record::query()->where('register', 'reservations')->find($clean['reservation'] ?? '');
            if (!$r || !in_array($r->data['status'] ?? '', ReservationService::HOLDING, true)) {
                throw ValidationException::withMessages(['reservation' => 'A deposit needs a reservation that is tentative, confirmed or in-house.']);
            }
        }
        if (Money::toMinor((string) ($clean['amount'] ?? '0'), app(RecordService::class)->currency()) <= 0) {
            throw ValidationException::withMessages(['amount' => 'The amount must be more than zero.']);
        }
    }

    public function prepareDeposit(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['status'] = 'held';
        }
        return $data;
    }

    public function applyDeposit(Record $dep, ?User $by = null): Record
    {
        if (($dep->data['status'] ?? '') !== 'held') {
            $this->fail('This deposit is ' . ($dep->data['status'] ?? '') . ': only a held deposit can be applied.');
        }
        $res = Record::query()->where('register', 'reservations')->find($dep->data['reservation'] ?? '');
        if (!$res || !in_array($res->data['status'] ?? '', ['confirmed', 'checked_in'], true)) {
            $this->fail('A deposit is applied while the reservation is confirmed or the guest is in-house.');
        }
        return DB::transaction(function () use ($dep, $res, $by) {
            $folio = $this->folioFor($res);
            $pay = $this->pay($folio, 'A', 'payment', 'deposit', (int) $dep->data['amount'], (string) ($dep->data['reference'] ?? ''), null, $by);
            $this->touch($dep, ['status' => 'applied', 'folio' => (string) $folio->id, 'applied_on' => $this->today($by)], 'deposits', 'apply');
            return $pay;
        });
    }

    public function refundDeposit(Record $dep, ?User $by = null): void
    {
        if (($dep->data['status'] ?? '') !== 'held') {
            $this->fail('This deposit is ' . ($dep->data['status'] ?? '') . ': only a held deposit can be refunded.');
        }
        $this->touch($dep, ['status' => 'refunded', 'refunded_on' => $this->today($by)], 'deposits', 'refund');
    }

    /* ------------------------------ statements ------------------------------ */

    /** Folios of the reservations linked to a corporate account or an agent: rows and the total still to collect. */
    public function statement(string $type, string $id): array
    {
        $field = $type === 'agent' ? 'agent' : 'corporate';
        $rows = [];
        $due = 0;
        foreach (Record::query()->where('register', 'reservations')->where('data->' . $field, $id)->orderByDesc('data->check_in')->limit(300)->get() as $r) {
            $f = $this->folioOf($r);
            $t = $f ? $this->totals($f) : null;
            $d = (array) $r->data;
            $rows[] = [
                'id' => (string) $r->id, 'number' => (string) ($d['number'] ?? ''), 'guest' => (string) ($d['guest_name'] ?? ''), 'in' => (string) ($d['check_in'] ?? ''),
                'out' => (string) ($d['check_out'] ?? ''), 'status' => (string) ($d['status'] ?? ''), 'folio' => $f ? (string) $f->id : null,
                'folio_status' => $f ? (string) ($f->data['status'] ?? '') : '-', 'charges' => $t['total'] ?? 0, 'paid' => $t['paid_total'] ?? 0, 'due' => $t['due'] ?? 0,
                'commission' => $field === 'agent' ? (int) ($d['commission'] ?? 0) : 0,
            ];
            $due += $t['due'] ?? 0;
        }
        return ['rows' => $rows, 'due' => $due, 'commission' => array_sum(array_column($rows, 'commission'))];
    }
}
ST_EOF, 'Service: folios, windows, charges, payments, deposits, invoices, credit notes, statements');

    dah_put('app/Services/FrontDeskService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Registers;
use App\Support\TenantContext;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of the Front Desk (arrivals, check-in, check-out, room move, walk-in, night audit, shift handover).
 *
 *  - "Today" is the business date in the time zone of the person (their own, else the property's, else the chain's, else UTC).
 *  - Check-in: a CONFIRMED reservation, on or after its arrival date and before its departure date, into a room of the booked type that is
 *    sellable (not out of order / out of service), clean or inspected (a dirty room only with a manager's approval) and not occupied.
 *    A registration card (nationality, ID, signature) is written in the same step.
 *  - Check-out: the reservation becomes "checked out", the room becomes DIRTY (housekeeping cleans it), and loyalty points are earned
 *    (assumption, confirm please: 10 points per night stayed when the reservation has a guest profile). An early departure is allowed.
 *  - Room move: only for a guest who is in-house; the new room must be free and clean; the old room becomes dirty; every move is kept in the
 *    reservation's room history with its reason. The price is not changed by a move.
 *  - Night audit: closes the business day one day at a time, in order and posts the room charge of the night to every in-house folio. It is blocked while a guest who should have left is still in-house,
 *    and while arrivals of that day are unresolved (unless the person chooses to mark them as no-shows).
 *  - Shift handover: written by one shift, acknowledged by a DIFFERENT person.
 */
class FrontDeskService
{
    public const POINTS_PER_NIGHT = 10;
    public const UNSELLABLE = ['out_of_order', 'out_of_service'];

    /** The business date (Y-m-d) in the time zone of the person. */
    public function today(?User $user = null): string
    {
        return $this->now($user)->format('Y-m-d');
    }

    /** Now, as the text a date-time field keeps (Y-m-dTH:i). */
    public function stamp(?User $user = null): string
    {
        return $this->now($user)->format('Y-m-d\TH:i');
    }

    private function now(?User $user = null): DateTimeImmutable
    {
        $user = $user ?? Auth::user();
        try {
            $tz = new DateTimeZone(app(FormatService::class)->zoneFor($user));
        } catch (\Throwable $e) {
            $tz = new DateTimeZone('UTC');
        }
        return new DateTimeImmutable('now', $tz);
    }

    private function res(): ReservationService
    {
        return app(ReservationService::class);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function nightsBetween(string $in, string $out): int
    {
        $a = new DateTimeImmutable($in, new DateTimeZone('UTC'));
        $b = new DateTimeImmutable($out, new DateTimeZone('UTC'));
        return max(0, (int) $a->diff($b)->format('%r%a'));
    }

    /* ------------------------------ lists ------------------------------ */

    private function row(Record $r): array
    {
        $d = (array) $r->data;
        $records = app(RecordService::class);
        return [
            'id' => (string) $r->id, 'number' => (string) ($d['number'] ?? ''), 'guest' => (string) ($d['guest_name'] ?? ''),
            'status' => (string) ($d['status'] ?? ''), 'in' => (string) ($d['check_in'] ?? ''), 'out' => (string) ($d['check_out'] ?? ''),
            'type' => $records->titleOf('room_types', $d['room_type'] ?? null),
            'room' => !empty($d['room']) ? $records->titleOf('rooms', $d['room']) : '',
            'heads' => (int) ($d['adults'] ?? 0) + (int) ($d['children'] ?? 0), 'total' => (int) ($d['total'] ?? 0),
            'phone' => (string) ($d['phone'] ?? ''), 'arrived' => (string) ($d['arrived_at'] ?? ''), 'departed' => (string) ($d['departed_at'] ?? ''),
        ];
    }

    private function q()
    {
        return Record::query()->where('register', 'reservations');
    }

    /** Guests expected on $day (and, for today, the late ones whose arrival date has passed), plus the ones already in. */
    public function arrivals(string $day, string $today): array
    {
        $rows = [];
        $q = $this->q()->whereIn('data->status', ['tentative', 'confirmed']);
        $day === $today ? $q->where('data->check_in', '<=', $day) : $q->where('data->check_in', $day);
        foreach ($q->orderBy('data->check_in')->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            $row['state'] = $row['in'] < $day ? 'late' : 'expected';
            $rows[] = $row;
        }
        foreach ($this->q()->whereIn('data->status', ['checked_in', 'checked_out'])->where('data->check_in', $day)->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            $row['state'] = 'arrived';
            $rows[] = $row;
        }
        return $rows;
    }

    /** Guests due to leave on $day (and, for today, the ones who should have left already), plus the ones already gone. */
    public function departures(string $day, string $today): array
    {
        $rows = [];
        $q = $this->q()->where('data->status', 'checked_in');
        $day === $today ? $q->where('data->check_out', '<=', $day) : $q->where('data->check_out', $day);
        foreach ($q->orderBy('data->check_out')->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            $row['state'] = $row['out'] < $day ? 'overdue' : 'due';
            $rows[] = $row;
        }
        foreach ($this->q()->where('data->status', 'checked_out')->where('data->departed_at', 'like', $day . '%')->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            $row['state'] = 'left';
            $rows[] = $row;
        }
        return $rows;
    }

    public function inHouse(): array
    {
        $rows = [];
        foreach ($this->q()->where('data->status', 'checked_in')->orderBy('title')->limit(500)->get() as $r) {
            $rows[] = $this->row($r);
        }
        return $rows;
    }

    /** Search page of check-in / check-out / room move: reservations of one status whose number, guest or room matches the text. */
    public function find(string $mode, string $text, string $today): array
    {
        $text = mb_strtolower(trim($text));
        $q = $this->q();
        if ($mode === 'check_in') {
            $q->where('data->status', 'confirmed')->where('data->check_in', '<=', $today)->where('data->check_out', '>', $today);
        } else {
            $q->where('data->status', 'checked_in');
        }
        $rows = [];
        foreach ($q->orderBy('data->check_in')->orderBy('title')->limit(500)->get() as $r) {
            $row = $this->row($r);
            if ($text !== '' && strpos(mb_strtolower($row['number'] . ' ' . $row['guest'] . ' ' . $row['room']), $text) === false) {
                continue;
            }
            $rows[] = $row;
        }
        return $rows;
    }

    /* ------------------------------ rooms ------------------------------ */

    /** The room of this property, or a ValidationException. */
    private function roomOf(string $roomId, string $propertyId, string $field): Record
    {
        $room = Record::query()->where('register', 'rooms')->where('property_id', $propertyId)->find($roomId);
        if (!$room) {
            $this->fail($field, 'Choose a room of this property.');
        }
        return $room;
    }

    /** The in-house reservation that uses this room right now, other than $ignoreId. */
    public function occupant(string $roomId, ?string $ignoreId = null): ?Record
    {
        $q = $this->q()->where('data->status', 'checked_in')->where('data->room', $roomId);
        if ($ignoreId !== null) {
            $q->where('id', '!=', $ignoreId);
        }
        return $q->first();
    }

    /** Rooms the guest could be given: room id => [number, status, occupied, type id, usable]. */
    public function roomChoices(string $propertyId, ?string $typeId, ?string $ignoreId = null): array
    {
        $out = [];
        $q = Record::query()->where('register', 'rooms')->where('property_id', $propertyId);
        if ($typeId !== null) {
            $q->where('data->room_type', $typeId);
        }
        $taken = [];
        foreach ($this->q()->where('property_id', $propertyId)->where('data->status', 'checked_in')->get(['id', 'data']) as $r) {
            if (!empty($r->data['room'])) {
                $taken[(string) $r->data['room']] = (string) $r->id;
            }
        }
        foreach ($q->orderBy('title')->limit(500)->get() as $room) {
            $d = (array) $room->data;
            $status = (string) ($d['status'] ?? 'clean');
            $occ = isset($taken[(string) $room->id]) && (string) $taken[(string) $room->id] !== (string) $ignoreId;
            $out[(string) $room->id] = [
                'number' => (string) $room->title, 'status' => $status, 'occupied' => $occ, 'type' => (string) ($d['room_type'] ?? ''),
                'usable' => !$occ && !in_array($status, self::UNSELLABLE, true),
            ];
        }
        return $out;
    }

    /** The room must be usable now. A dirty room needs $override (a manager's approval). */
    private function mustBeReady(Record $room, bool $override, string $field, ?string $ignoreResId = null): void
    {
        $status = (string) ($room->data['status'] ?? 'clean');
        if (in_array($status, self::UNSELLABLE, true)) {
            $this->fail($field, 'Room ' . $room->title . ' is ' . str_replace('_', ' ', $status) . ' and cannot be given to a guest.');
        }
        $by = $this->occupant((string) $room->id, $ignoreResId);
        if ($by) {
            $this->fail($field, 'Room ' . $room->title . ' is occupied by ' . ($by->data['guest_name'] ?? 'another guest') . ' (' . ($by->data['number'] ?? '') . ').');
        }
        if (!in_array($status, ['clean', 'inspected'], true) && !$override) {
            $this->fail($field, 'Room ' . $room->title . ' is not clean yet (' . $status . '). Choose a clean room, or ask a manager to approve a dirty room.');
        }
    }

    private function setRoomStatus(?string $roomId, string $status): void
    {
        if (!$roomId) {
            return;
        }
        $room = Record::query()->where('register', 'rooms')->find($roomId);
        if ($room && !in_array($room->data['status'] ?? '', self::UNSELLABLE, true)) {
            $room->fill(['data' => array_merge((array) $room->data, ['status' => $status])])->save();
            app(AuditService::class)->log('record.updated', $room, ['register' => 'rooms', 'fields' => ['status'], 'action' => 'front_desk'], app(TenantContext::class)->accountId(), $room->property_id);
            app(RecordService::class)->flushCache();
        }
    }

    /* ------------------------------ check-in ------------------------------ */

    /** The stored ID number of the guest profile (kept encrypted), or ''. */
    private function storedId(array $d): string
    {
        if (empty($d['guest'])) {
            return '';
        }
        $g = Record::query()->where('register', 'guests')->find($d['guest']);
        return $g ? (string) (app(RecordService::class)->decrypt($g)['id_number'] ?? '') : '';
    }

    /**
     * Checks a guest in. $card = the registration card fields (guest_name, nationality, id_type, id_number, address, purpose, companions, vehicle, signed_name).
     * @return Record the registration card
     */
    public function checkIn(Record $rec, string $roomId, array $card, User $by, bool $override = false): Record
    {
        $d = (array) $rec->data;
        $status = (string) ($d['status'] ?? '');
        if ($status === 'tentative') {
            throw new \InvalidArgumentException('This reservation is still tentative: confirm it first.');
        }
        if ($status !== 'confirmed') {
            throw new \InvalidArgumentException('This reservation is ' . str_replace('_', '-', $status) . ': it cannot be checked in.');
        }
        $today = $this->today($by);
        if ($today < (string) $d['check_in']) {
            throw new \InvalidArgumentException('The guest arrives on ' . $d['check_in'] . ': check-in opens on that day.');
        }
        if ($today >= (string) $d['check_out']) {
            throw new \InvalidArgumentException('The planned departure (' . $d['check_out'] . ') has passed: change the dates of the reservation first.');
        }
        $room = $this->roomOf($roomId, (string) $rec->property_id, 'room');
        if ((string) ($room->data['room_type'] ?? '') !== (string) ($d['room_type'] ?? '')) {
            $this->fail('room', 'Room ' . $room->title . ' is not of the booked type.');
        }
        $this->mustBeReady($room, $override, 'room', (string) $rec->id);

        $records = app(RecordService::class);
        $reg = Registers::get('registration_cards');
        $input = [
            'guest_name' => trim((string) ($card['guest_name'] ?? '')) !== '' ? $card['guest_name'] : ($d['guest_name'] ?? ''),
            'nationality' => strtoupper(trim((string) ($card['nationality'] ?? ''))),
            'id_type' => $card['id_type'] ?? '', 'id_number' => trim((string) ($card['id_number'] ?? '')),
            'address' => $card['address'] ?? '', 'purpose' => $card['purpose'] ?? '', 'companions' => $card['companions'] ?? '',
            'vehicle' => $card['vehicle'] ?? '', 'signed_name' => $card['signed_name'] ?? '', 'signed_on' => $today,
        ];
        if ($input['id_number'] === '') {
            $input['id_number'] = $this->storedId($d);
        }
        if ($input['id_number'] === '') {
            $this->fail('id_number', 'Write the ID or passport number of the guest.');
        }
        if (trim((string) $input['signed_name']) === '') {
            $this->fail('signed_name', 'The guest must sign the card: type the signature (name) of the guest.');
        }
        if ($input['nationality'] === '') {
            $this->fail('nationality', 'Write the nationality of the guest (2 letters, for example PK).');
        }
        $input = array_filter($input, fn ($v) => $v !== null && $v !== '');
        $clean = $records->validate($reg, $input, true);

        return DB::transaction(function () use ($records, $reg, $clean, $rec, $d, $room, $by, $today) {
            $card = $records->save($reg, null, $clean, $by);
            $card->fill(['data' => array_merge((array) $card->data, ['reservation' => (string) $rec->id])])->save();
            $history = (array) ($d['room_history'] ?? []);
            $history[] = ['room' => (string) $room->title, 'from' => $today, 'reason' => 'Check-in'];
            $this->res()->update($rec, [
                'status' => 'checked_in', 'room' => (string) $room->id, 'arrived_at' => $this->stamp($by), 'room_history' => $history,
            ], 'check_in');
            return $card;
        });
    }

    /* ------------------------------ check-out ------------------------------ */

    /** @return array{points:int,early:bool,late:bool} */
    public function checkOut(Record $rec, User $by): array
    {
        $d = (array) $rec->data;
        if (($d['status'] ?? '') !== 'checked_in') {
            throw new \InvalidArgumentException('This reservation is ' . str_replace('_', '-', (string) ($d['status'] ?? '?')) . ': only a guest who is in-house can be checked out.');
        }
        $open = app(BillingService::class)->unsettled($rec);
        if ($open) {
            $bill = app(BillingService::class);
            throw new \InvalidArgumentException('The folio is not settled (' . implode(', ', array_map(fn ($w, $v) => 'window ' . $w . ': ' . $bill->money($v), array_keys($open), $open)) . '): take the payment before checking the guest out.');
        }
        $today = $this->today($by);
        $early = $today < (string) $d['check_out'];
        $late = $today > (string) $d['check_out'];
        $nights = $early ? $this->nightsBetween((string) $d['check_in'], $today) : $this->nightsBetween((string) $d['check_in'], (string) $d['check_out']);
        $nights = max(1, $nights);
        DB::transaction(function () use ($rec, $d, $by) {
            $this->res()->update($rec, ['status' => 'checked_out', 'departed_at' => $this->stamp($by)], 'check_out');
            $this->setRoomStatus($d['room'] ?? null, 'dirty');
        });

        $points = 0;
        if (!empty($d['guest']) && empty($d['points_earned'])) {
            try {
                $points = $nights * self::POINTS_PER_NIGHT;
                $records = app(RecordService::class);
                $reg = Registers::get('loyalty');
                $records->save($reg, null, $records->validate($reg, [
                    'guest' => (string) $d['guest'], 'date' => $today, 'points' => (string) $points, 'reason' => 'Stay ' . ($d['number'] ?? ''),
                ], true), $by);
                $this->res()->update($rec->refresh(), ['points_earned' => $points], 'loyalty');
            } catch (\Throwable $e) {
                $points = 0;     // a loyalty problem never blocks a check-out
            }
        }
        return ['points' => $points, 'early' => $early, 'late' => $late];
    }

    /* ------------------------------ room move ------------------------------ */

    public function moveRoom(Record $rec, string $roomId, string $reason, User $by, bool $override = false): void
    {
        $d = (array) $rec->data;
        if (($d['status'] ?? '') !== 'checked_in') {
            throw new \InvalidArgumentException('Only a guest who is in-house can be moved to another room.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            $this->fail('reason', 'Write the reason for the move.');
        }
        if ($roomId === (string) ($d['room'] ?? '')) {
            $this->fail('room', 'The guest is already in this room.');
        }
        $room = $this->roomOf($roomId, (string) $rec->property_id, 'room');
        $this->mustBeReady($room, $override, 'room', (string) $rec->id);

        $today = $this->today($by);
        $newType = (string) ($room->data['room_type'] ?? '');
        if ($newType !== (string) ($d['room_type'] ?? '') && $today < (string) $d['check_out']) {
            $dates = InventoryService::dates($today, $this->nightsBetween($today, (string) $d['check_out']));
            $avail = app(InventoryService::class)->forProperty((string) $rec->property_id)->availability($newType, $dates, (string) $rec->id);
            $none = array_keys(array_filter($avail, fn ($a) => $a['available'] < 1));
            if ($none) {
                $this->fail('room', 'That room type is fully booked on ' . implode(', ', array_slice($none, 0, 3)) . ': later arrivals need it.');
            }
        }
        $old = $d['room'] ?? null;
        $history = (array) ($d['room_history'] ?? []);
        $history[] = ['room' => (string) $room->title, 'from' => $today, 'reason' => mb_substr($reason, 0, 190)];
        DB::transaction(function () use ($rec, $room, $newType, $history, $old) {
            $this->res()->update($rec, ['room' => (string) $room->id, 'room_type' => $newType, 'room_history' => $history], 'room_move');
            $this->setRoomStatus($old, 'dirty');
        });
    }

    /* ------------------------------ walk-in ------------------------------ */

    /**
     * A guest without a booking: the reservation, the registration card and the check-in in one step.
     * $in = guest_name, phone, email, room, check_out, adults, children, rate_plan, plus the registration card fields.
     * @return array{0:Record,1:Record} reservation, card
     */
    public function walkIn(array $in, User $by, bool $override = false): array
    {
        $propertyId = $this->res()->propertyFor(null);
        $room = $this->roomOf((string) ($in['room'] ?? ''), $propertyId, 'room');
        $today = $this->today($by);
        $guest = null;
        if (trim((string) ($in['email'] ?? '')) !== '') {
            $guest = Record::query()->where('register', 'guests')->where('data->email', trim((string) $in['email']))->first();
        }
        $records = app(RecordService::class);
        $reg = Registers::get('reservations');
        $input = array_filter([
            'guest_name' => $in['guest_name'] ?? '', 'guest' => $guest ? (string) $guest->id : '', 'phone' => $in['phone'] ?? '', 'email' => $in['email'] ?? '',
            'room_type' => (string) ($room->data['room_type'] ?? ''), 'rate_plan' => $in['rate_plan'] ?? '',
            'check_in' => $today, 'check_out' => $in['check_out'] ?? '', 'adults' => $in['adults'] ?? '1', 'children' => $in['children'] ?? '0',
            'source' => 'walk_in',
        ], fn ($v) => $v !== null && $v !== '');
        return DB::transaction(function () use ($records, $reg, $input, $room, $in, $by, $override) {
            $res = $records->save($reg, null, $records->validate($reg, $input, true), $by);
            $card = $this->checkIn($res->refresh(), (string) $room->id, $in, $by, $override);
            return [$res->refresh(), $card];
        });
    }

    /* ------------------------------ night audit ------------------------------ */

    public function lastAudit(string $propertyId): ?string
    {
        $v = Record::query()->where('register', 'night_audits')->where('property_id', $propertyId)->max('data->day');
        return $v ? (string) $v : null;
    }

    /** The day the next audit closes: the day after the last closed one, or today for the first audit. */
    public function nextAuditDay(string $propertyId, string $today): string
    {
        $last = $this->lastAudit($propertyId);
        return $last === null ? $today : (new DateTimeImmutable($last, new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
    }

    /** What stands in the way of closing $day, and the numbers of the day. */
    public function auditPreview(string $propertyId, string $day): array
    {
        $q = fn () => $this->q()->where('property_id', $propertyId);
        $overdue = $q()->where('data->status', 'checked_in')->where('data->check_out', '<=', $day)->count();
        $open = $q()->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_in', '<=', $day)->get(['id']);
        $inHouse = $q()->where('data->status', 'checked_in')->get(['id', 'data']);
        $sellable = Record::query()->where('register', 'rooms')->where('property_id', $propertyId)->whereNotIn('data->status', self::UNSELLABLE)->count();
        $heads = 0;
        $revenue = 0;
        foreach ($inHouse as $r) {
            $d = (array) $r->data;
            $heads += (int) ($d['adults'] ?? 0) + (int) ($d['children'] ?? 0);
            $n = max(1, $this->nightsBetween((string) $d['check_in'], (string) $d['check_out']));
            $revenue += intdiv(2 * (int) ($d['total'] ?? 0) + $n, 2 * $n);       // total / nights, half up
        }
        $rooms = $inHouse->count();
        return [
            'overdue' => $overdue, 'unresolved' => $open->count(), 'in_house' => $rooms, 'heads' => $heads, 'sellable' => $sellable,
            'occupancy_tenths' => $sellable > 0 ? (int) round($rooms * 1000 / $sellable) : 0, 'room_revenue' => $revenue,
            'arrivals' => $q()->whereIn('data->status', ['checked_in', 'checked_out'])->where('data->arrived_at', 'like', $day . '%')->count(),
            'departures' => $q()->where('data->status', 'checked_out')->where('data->departed_at', 'like', $day . '%')->count(),
        ];
    }

    public function closeAudit(User $by, bool $markNoShows = false): Record
    {
        $propertyId = $this->res()->propertyFor(null);
        $today = $this->today($by);
        $day = $this->nextAuditDay($propertyId, $today);
        if ($day > $today) {
            throw new \InvalidArgumentException('The business day ' . $this->lastAudit($propertyId) . ' is already closed; the next one can be closed on ' . $day . '.');
        }
        $p = $this->auditPreview($propertyId, $day);
        if ($p['overdue'] > 0) {
            throw new \InvalidArgumentException($p['overdue'] . ' guest(s) who should have left by ' . $day . ' are still in-house: check them out, or move their departure date.');
        }
        if ($p['unresolved'] > 0 && !$markNoShows) {
            throw new \InvalidArgumentException($p['unresolved'] . ' arrival(s) of ' . $day . ' or earlier were not checked in. Check them in, cancel them, or tick "mark the remaining arrivals as no-shows".');
        }
        return DB::transaction(function () use ($propertyId, $day, $by, $markNoShows) {
            $noShows = 0;
            if ($markNoShows) {
                foreach ($this->q()->where('property_id', $propertyId)->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_in', '<=', $day)->get() as $r) {
                    $this->res()->noShow($r, $day);
                    $noShows++;
                }
            }
            $charged = app(BillingService::class)->postRoomCharges($propertyId, $day, $by);
            $p = $this->auditPreview($propertyId, $day);
            $data = [
                'day' => $day, 'arrivals' => $p['arrivals'], 'departures' => $p['departures'], 'in_house' => $p['in_house'], 'heads' => $p['heads'],
                'no_shows' => $noShows, 'room_charges' => $charged, 'sellable' => $p['sellable'], 'occupancy_tenths' => $p['occupancy_tenths'], 'room_revenue' => $p['room_revenue'],
                'closed_by' => (string) ($by->name ?? $by->user_code ?? ''), 'closed_at' => $this->stamp($by),
            ];
            $rec = new Record(['title' => $day, 'data' => $data, 'search_text' => $day]);
            $rec->register = 'night_audits';
            $rec->property_id = $propertyId;
            $rec->save();
            app(AuditService::class)->log('record.created', $rec, ['register' => 'night_audits', 'fields' => ['day']], app(TenantContext::class)->accountId(), $propertyId);
            app(RecordService::class)->flushCache();
            return $rec;
        });
    }

    public function audits(int $limit = 14): array
    {
        $out = [];
        foreach (Record::query()->where('register', 'night_audits')->orderByDesc('data->day')->limit($limit)->get() as $r) {
            $out[] = (array) $r->data + ['id' => (string) $r->id];
        }
        return $out;
    }

    /* ------------------------------ shift handover ------------------------------ */

    /** Save hook of the Shift Handover register: a new handover is "open". */
    public function prepareHandover(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['status'] = 'open';
            $data['acknowledged_by'] = null;
            $data['acknowledged_on'] = null;
        }
        return $data;
    }

    public function acknowledge(Record $rec, User $by): void
    {
        if (($rec->data['status'] ?? '') !== 'open') {
            throw new \InvalidArgumentException('This handover is already acknowledged.');
        }
        if ((string) $rec->created_by === (string) $by->id) {
            throw new \InvalidArgumentException('The person who wrote the handover cannot acknowledge it: the next shift must.');
        }
        $rec->fill(['data' => array_merge((array) $rec->data, [
            'status' => 'acknowledged', 'acknowledged_by' => (string) ($by->name ?? $by->user_code ?? ''), 'acknowledged_on' => $this->stamp($by),
        ])])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => 'shift_handovers', 'fields' => ['status'], 'action' => 'acknowledge'], app(TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }
}
ST_EOF, 'Service: front desk (check-out waits for a settled folio; night audit posts room charges)');

    dah_put('app/Http/Controllers/BillingController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\BillingService;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The actions of Billing and Folio: open a folio, post a charge, take a payment or refund, move or void a charge, close the folio,
 * apply or refund a deposit, write a credit note, the windows overview and the corporate / agent statements.
 * Charges, payments, moves and closing need "edit" (the front desk agent has it); refunds and credit notes need "approve" (a manager).
 */
class BillingController extends Controller
{
    public function __construct(private BillingService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'billing', 'billing.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_billing', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function folio(string $id): Record
    {
        return Record::query()->where('register', 'folios')->findOrFail($id);
    }

    private function show(Record $folio)
    {
        return redirect()->route('records.show', ['register' => 'folios', 'id' => $folio->id]);
    }

    /** "12.50" to minor units, or null when it is not a valid amount. */
    private function minor(string $text): ?int
    {
        if (!preg_match('/^-?\d{1,10}(\.\d{1,3})?$/', trim($text))) {
            return null;
        }
        return Money::toMinor(trim($text), $this->records->currency());
    }

    public function open(string $id)
    {
        $this->gate('guest_folios', 'edit');
        $res = Record::query()->where('register', 'reservations')->findOrFail($id);
        return $this->show($this->svc->folioFor($res));
    }

    private function run(Record $folio, callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            return $this->show($folio)->with('warn', $e->getMessage());
        }
        return $this->show($folio)->with('ok', $ok);
    }

    public function charge(Request $r, string $id)
    {
        $this->gate('guest_folios', 'add');
        $folio = $this->folio($id);
        $in = $r->validate(['window' => 'required|in:A,B,C,D', 'description' => 'required|string|max:190', 'category' => 'required|string', 'amount' => 'required|string', 'date' => 'nullable|date_format:Y-m-d']);
        $amount = $this->minor($in['amount']);
        if ($amount === null) {
            return $this->show($folio)->with('warn', 'Write the amount like 25.00.');
        }
        return $this->run($folio, fn () => $this->svc->postCharge($folio, $in['window'], $in['description'], $in['category'], $amount, $in['date'] ?? null, Auth::user()), 'The charge is posted.');
    }

    public function payment(Request $r, string $id)
    {
        $in = $r->validate(['window' => 'required|in:A,B,C,D', 'kind' => 'required|in:payment,refund', 'method' => 'required|string', 'amount' => 'required|string', 'reference' => 'nullable|string|max:190', 'date' => 'nullable|date_format:Y-m-d']);
        $this->gate('payments', $in['kind'] === 'refund' ? 'approve' : 'add');
        $folio = $this->folio($id);
        $amount = $this->minor($in['amount']);
        if ($amount === null) {
            return $this->show($folio)->with('warn', 'Write the amount like 25.00.');
        }
        return $this->run($folio, fn () => $this->svc->pay($folio, $in['window'], $in['kind'], $in['method'], $amount, (string) ($in['reference'] ?? ''), $in['date'] ?? null, Auth::user()),
            $in['kind'] === 'refund' ? 'The refund is recorded.' : 'The payment is recorded.');
    }

    public function move(Request $r, string $id, string $cid)
    {
        $this->gate('split_windows', 'edit');
        $folio = $this->folio($id);
        $in = $r->validate(['window' => 'required|in:A,B,C,D']);
        $charge = Record::query()->where('register', 'folio_charges')->findOrFail($cid);
        return $this->run($folio, fn () => $this->svc->moveCharge($folio, $charge, $in['window']), 'The charge is moved to window ' . $in['window'] . '.');
    }

    public function void(Request $r, string $id, string $cid)
    {
        $this->gate('guest_folios', 'edit');
        $folio = $this->folio($id);
        $in = $r->validate(['reason' => 'required|string|max:190']);
        $charge = Record::query()->where('register', 'folio_charges')->findOrFail($cid);
        return $this->run($folio, fn () => $this->svc->voidCharge($folio, $charge, $in['reason']), 'The charge is voided.');
    }

    public function close(string $id)
    {
        $this->gate('invoices', 'edit');
        $folio = $this->folio($id);
        try {
            $inv = $this->svc->closeFolio($folio, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $this->show($folio)->with('warn', $e->getMessage());
        }
        return $this->show($folio->refresh())->with('ok', 'The folio is closed. Invoices written: ' . count($inv) . '.');
    }

    public function depositApply(string $id)
    {
        $this->gate('deposits', 'edit');
        $dep = Record::query()->where('register', 'deposits')->findOrFail($id);
        try {
            $this->svc->applyDeposit($dep, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'deposits', 'id' => $dep->id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'deposits', 'id' => $dep->id])->with('ok', 'The deposit is now a payment on the guest folio.');
    }

    public function depositRefund(string $id)
    {
        $this->gate('deposits', 'approve');
        $dep = Record::query()->where('register', 'deposits')->findOrFail($id);
        try {
            $this->svc->refundDeposit($dep, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'deposits', 'id' => $dep->id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'deposits', 'id' => $dep->id])->with('ok', 'The deposit is marked as refunded.');
    }

    public function creditNote(Request $r, string $id)
    {
        $this->gate('credit_notes', 'approve');
        $inv = Record::query()->where('register', 'invoices')->findOrFail($id);
        $in = $r->validate(['amount' => 'required|string', 'reason' => 'required|string|max:190']);
        $amount = $this->minor($in['amount']);
        $back = redirect()->route('records.show', ['register' => 'invoices', 'id' => $inv->id]);
        if ($amount === null) {
            return $back->with('warn', 'Write the amount like 25.00.');
        }
        try {
            $this->svc->creditNote($inv, $amount, $in['reason'], Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $back->with('warn', $e->getMessage());
        }
        return $back->with('ok', 'The credit note is written.');
    }

    public function windows()
    {
        $this->gate('split_windows', 'view');
        $rows = [];
        foreach (Record::query()->where('register', 'folios')->where('data->status', 'open')->orderBy('title')->limit(300)->get() as $f) {
            $t = $this->svc->totals($f);
            $rows[] = ['id' => (string) $f->id, 'title' => (string) $f->title, 'balance' => $t['balance'], 'due' => $t['due']];
        }
        return view('billing.windows', ['rows' => $rows, 'currency' => $this->records->currency()]);
    }

    public function statements(Request $r)
    {
        $this->gate('corporate_agent_statements', 'view');
        $type = $r->query('type') === 'agent' ? 'agent' : 'corporate';
        $account = (string) $r->query('account', '');
        $data = $account !== '' ? $this->svc->statement($type, $account) : null;
        return view('billing.statements', [
            'type' => $type, 'account' => $account, 'data' => $data, 'currency' => $this->records->currency(),
            'choices' => $this->records->choices($type === 'agent' ? 'agents' : 'corporate_accounts'),
            'name' => $account !== '' ? $this->records->titleOf($type === 'agent' ? 'agents' : 'corporate_accounts', $account) : '',
        ]);
    }
}
ST_EOF, 'Controller: Billing and Folio actions and pages');

    dah_put('app/Http/Controllers/RecordController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Services\SensitiveLog;
use App\Support\FormSpec;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * One controller for every register built on the form engine: list (search, sort, pages, select all), form, delete and restore,
 * print, PDF, Excel / CSV, import. The register decides the fields; the permission screen of the register decides who may do what.
 */
class RecordController extends Controller
{
    private const EXPORT_LIMIT = 5000;

    public function __construct(private RecordService $svc, private DocumentService $docs, private AuditService $audit)
    {
    }

    /* ----------------------------- helpers ----------------------------- */

    private function reg(string $key): array
    {
        if (!Registers::has($key) || !empty(Registers::all()[$key]['internal'])) {
            abort(404);
        }
        $reg = Registers::get($key);
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, $reg['module'], $reg['module'] . '.' . $reg['feature']) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        return $reg;
    }

    private function gate(array $reg, string $action): void
    {
        if (!app(PermissionService::class)->can(Auth::user(), $reg['screen'], $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function can(array $reg, string $action): bool
    {
        return app(PermissionService::class)->can(Auth::user(), $reg['screen'], $action);
    }

    private function filters(Request $r): array
    {
        return [
            'q' => mb_substr((string) $r->query('q', ''), 0, 100),
            'sort' => (string) $r->query('sort', 'title'),
            'dir' => $r->query('dir') === 'desc' ? 'desc' : 'asc',
            'trash' => $r->query('trash') ? 1 : 0,
            'per' => in_array((int) $r->query('per', 25), [25, 50, 100], true) ? (int) $r->query('per', 25) : 25,
        ];
    }

    private function listColumns(array $reg): array
    {
        return array_values(array_filter($reg['parsed'], fn ($f) => $f['list']));
    }

    /** The records a print or export covers: the ticked rows (ids=a,b,c) or everything the search shows. */
    private function selection(array $reg, Request $r)
    {
        $q = $this->svc->query($reg, $this->filters($r));
        $ids = array_filter(explode(',', (string) $r->query('ids', '')), fn ($x) => preg_match('/^[0-9a-fA-F\-]{36}$/', $x) === 1);
        if ($ids) {
            $q->whereIn('id', $ids);
        }
        return $q->limit(self::EXPORT_LIMIT)->get();
    }

    private function back(array $reg)
    {
        return redirect(Registers::url($reg['key']));
    }

    /* ----------------------------- list ----------------------------- */

    public function index(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'view');
        $f = $this->filters($request);
        $page = $this->svc->query($reg, $f)->paginate($f['per'])->withQueryString();

        $cols = $this->listColumns($reg);
        $names = array_column($cols, 'name');
        $log = [];
        $rows = [];
        foreach ($page as $rec) {
            $rows[] = ['rec' => $rec, 'v' => $this->svc->present($reg, $rec, Auth::user(), 'view', $log, $names)];
        }
        SensitiveLog::flush($log);

        return view('engine.index', [
            'reg' => $reg, 'cols' => $cols, 'rows' => $rows, 'page' => $page, 'f' => $f,
            'can' => [
                'add' => $this->can($reg, 'add'), 'edit' => $this->can($reg, 'edit'), 'delete' => $this->can($reg, 'delete'),
                'print' => $this->can($reg, 'print'), 'export' => $this->can($reg, 'export'), 'import' => $this->can($reg, 'import'),
            ],
            'needsApproval' => $reg['delete_approval'] && !app(PermissionService::class)->can(Auth::user(), 'approvals', 'approve'),
        ]);
    }

    /* ----------------------------- form ----------------------------- */

    public function create(string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'add');
        // ?f[field]=value fills the new form (used by links such as "Make a reservation" on the waiting list)
        $prefill = [];
        foreach ((array) request()->query('f', []) as $n => $v) {
            foreach ($reg['parsed'] as $f) {
                if ($f['name'] === $n && !$f['sensitive'] && $f['type'] !== 'file' && empty($f['hidden']) && is_scalar($v)) {
                    $prefill[$n] = mb_substr((string) $v, 0, 190);
                }
            }
        }
        return view('engine.form', ['reg' => $reg, 'rec' => null, 'values' => $prefill, 'currency' => $this->svc->currency(), 'canReveal' => RecordService::canReveal(Auth::user())]);
    }

    public function store(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'add');
        $clean = $this->svc->validate($reg, $request->all(), true);
        $rec = $this->svc->save($reg, null, $clean, Auth::user(), $request->allFiles());
        return $this->back($reg)->with('ok', ucfirst($reg['singular']) . ' "' . $rec->title . '" was saved.');
    }

    public function show(string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'view');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        $log = [];
        $values = $this->svc->present($reg, $rec, Auth::user(), 'view', $log);
        SensitiveLog::flush($log);
        return view('engine.show', ['reg' => $reg, 'rec' => $rec, 'values' => $values, 'can' => ['edit' => $this->can($reg, 'edit'), 'print' => $this->can($reg, 'print'), 'add' => $this->can($reg, 'add'), 'approve' => $this->can($reg, 'approve')]]);
    }

    public function edit(string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'edit');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        $log = [];
        $values = $this->svc->formValues($reg, $rec, Auth::user(), $log);
        SensitiveLog::flush($log);
        $masked = [];
        if (!RecordService::canReveal(Auth::user())) {
            $dummy = [];
            $shown = $this->svc->present($reg, $rec, Auth::user(), 'view', $dummy);
            foreach ($reg['parsed'] as $f) {
                if ($f['sensitive']) {
                    $masked[$f['name']] = $shown[$f['name']] ?? '';
                }
            }
        }
        return view('engine.form', ['reg' => $reg, 'rec' => $rec, 'values' => $values, 'masked' => $masked, 'currency' => $this->svc->currency(), 'canReveal' => RecordService::canReveal(Auth::user())]);
    }

    public function update(Request $request, string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'edit');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        $clean = $this->svc->validate($reg, $request->all(), false, $rec);
        $rec = $this->svc->save($reg, $rec, $clean, Auth::user(), $request->allFiles());
        return $this->back($reg)->with('ok', ucfirst($reg['singular']) . ' "' . $rec->title . '" was updated.');
    }

    /* ----------------------------- delete / restore ----------------------------- */

    /** Deletes the record, or sends a delete request when the register needs approval and the person cannot approve. Returns 'deleted' or 'requested'. */
    private function removeOrRequest(array $reg, Record $rec): string
    {
        $needs = $reg['delete_approval'] && !app(PermissionService::class)->can(Auth::user(), 'approvals', 'approve');
        if ($needs) {
            app(ApprovalService::class)->request('record.delete', 'Delete ' . $reg['singular'] . ' "' . $rec->title . '"', $rec,
                ['register' => $reg['key']], Auth::user(), $rec->property_id);
            return 'requested';
        }
        $this->svc->delete($reg, $rec);
        return 'deleted';
    }

    public function destroy(string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'delete');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        if (($block = $this->svc->deleteBlock($reg, $rec)) !== null) {
            return $this->back($reg)->with('warn', $block);
        }
        $r = $this->removeOrRequest($reg, $rec);
        return $this->back($reg)->with('ok', $r === 'deleted' ? 'Deleted. It can be restored from the trash view.' : 'A delete request was sent for approval. Nothing was deleted yet.');
    }

    public function bulkDelete(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'delete');
        $q = Record::query()->where('register', $reg['key']);
        if ($request->input('all_matching')) {
            $q = $this->svc->query($reg, ['q' => (string) $request->input('q', ''), 'trash' => 0]);
        } else {
            $ids = array_filter((array) $request->input('ids', []), fn ($x) => preg_match('/^[0-9a-fA-F\-]{36}$/', (string) $x) === 1);
            if (!$ids) {
                return $this->back($reg)->with('warn', 'Tick at least one row first.');
            }
            $q->whereIn('id', $ids);
        }
        $deleted = 0;
        $requested = 0;
        $blocked = [];
        foreach ($q->limit(self::EXPORT_LIMIT)->get() as $rec) {
            if (($block = $this->svc->deleteBlock($reg, $rec)) !== null) {
                $blocked[] = $block;
                continue;
            }
            $this->removeOrRequest($reg, $rec) === 'deleted' ? $deleted++ : $requested++;
        }
        $msg = [];
        if ($deleted) {
            $msg[] = $deleted . ' deleted (they can be restored from the trash view)';
        }
        if ($requested) {
            $msg[] = $requested . ' sent for approval';
        }
        if ($blocked) {
            $msg[] = count($blocked) . ' kept because other records still use them (first: ' . $blocked[0] . ')';
        }
        return $this->back($reg)->with('ok', $msg ? implode(', ', $msg) . '.' : 'Nothing matched.');
    }

    public function restore(string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'delete');
        $rec = Record::query()->onlyTrashed()->where('register', $reg['key'])->findOrFail($id);
        $this->svc->restore($reg, $rec);
        return redirect(Registers::url($reg['key']))->with('ok', 'Restored.');
    }

    /* ----------------------------- print, PDF, Excel / CSV ----------------------------- */

    private function documentData(array $reg, Request $r, string $action, bool $allFields): array
    {
        $user = Auth::user();
        $fields = array_values(array_filter($reg['parsed'], fn ($f) => $f['type'] !== 'file' && ($allFields || $f['list'])));
        $names = array_column($fields, 'name');
        $log = [];
        $rows = [];
        $records = $this->selection($reg, $r);
        foreach ($records as $rec) {
            $v = $this->svc->present($reg, $rec, $user, $action, $log, $names);
            $rows[] = array_map(fn ($n) => $v[$n] ?? '', $names);
        }
        SensitiveLog::flush($log);
        $this->audit->log('record.' . ($action === 'print' ? 'printed' : 'exported'), null,
            ['register' => $reg['key'], 'rows' => count($rows)], app(TenantContext::class)->accountId(), app(TenantContext::class)->propertyId());
        return [
            'header' => $this->docs->header($user),
            'title' => $reg['label'],
            'columns' => array_column($fields, 'label'),
            'rows' => $rows,
            'filters' => (string) $r->query('q', ''),
        ];
    }

    public function print(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'print');
        $d = $this->documentData($reg, $request, 'print', false);
        return view('engine.print', $d + ['autoprint' => true, 'pdf' => false, 'notice' => (string) $request->query('notice', '')]);
    }

    public function pdf(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'print');
        if (!class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            // No PDF package here: the print page opens and the browser's "Save as PDF" does the same job.
            return redirect()->route('records.print', ['register' => $reg['key'], 'q' => $request->query('q'), 'ids' => $request->query('ids'), 'notice' => 'The PDF package is not installed on this computer. Choose "Save as PDF" in the print window instead.']);
        }
        $d = $this->documentData($reg, $request, 'print', false);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('engine.print', $d + ['autoprint' => false, 'pdf' => true, 'notice' => ''])->setPaper('a4', 'landscape');
        return $pdf->download(str_replace('_', '-', $reg['key']) . '-' . gmdate('Ymd-His') . '.pdf');
    }

    /** A cell that starts with = + - or @ would be run as a formula by Excel: a leading apostrophe makes it plain text. */
    public static function safeCell($v): string
    {
        $s = (string) $v;
        return ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) && !is_numeric($s)) ? "'" . $s : $s;
    }

    public function export(Request $request, string $register, string $format)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'export');
        $d = $this->documentData($reg, $request, 'export', true);
        $h = $d['header'];
        $top = [[$h['name']], [$h['property'] . ($h['address'] !== '' ? ' - ' . $h['address'] : '')], [$reg['label'] . ' - issued ' . $h['issued']], []];
        $name = str_replace('_', '-', $reg['key']) . '-' . gmdate('Ymd-His');

        if ($format === 'xlsx' && class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $book->getActiveSheet();
            $line = 1;
            foreach (array_merge($top, [$d['columns']], $d['rows']) as $row) {
                $col = 1;
                foreach ($row as $cell) {
                    $sheet->setCellValueExplicit([$col++, $line], self::safeCell($cell), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $line++;
            }
            return response()->streamDownload(function () use ($book) {
                (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
            }, $name . '.xlsx');
        }

        return response()->streamDownload(function () use ($top, $d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");                    // so Excel reads accents correctly
            foreach (array_merge($top, [$d['columns']], $d['rows']) as $row) {
                fputcsv($out, array_map([self::class, 'safeCell'], $row), ',', '"', '\\');
            }
            fclose($out);
        }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ----------------------------- import ----------------------------- */

    public function importForm(string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'import');
        return view('engine.import', ['reg' => $reg, 'result' => null]);
    }

    public function importTemplate(string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'import');
        $labels = FormSpec::labels($reg['parsed']);
        return response()->streamDownload(function () use ($labels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $labels, ',', '"', '\\');
            fclose($out);
        }, str_replace('_', '-', $reg['key']) . '-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importStore(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'import');
        $request->validate(['file' => ['required', 'file', 'max:5120']]);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            return back()->withErrors(['file' => 'Upload a CSV or Excel file.']);
        }
        try {
            $rows = $this->svc->readUpload($file);
            [$created, $errors] = $this->svc->import($reg, $rows, Auth::user());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        return view('engine.import', ['reg' => $reg, 'result' => ['created' => $created, 'errors' => $errors, 'total' => count($rows)]]);
    }

    /* ----------------------------- files ----------------------------- */

    public function file(string $register, string $id, string $field)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'view');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        $isFile = array_filter($reg['parsed'], fn ($f) => $f['name'] === $field && $f['type'] === 'file');
        $info = $rec->data['_files'][$field] ?? null;
        if (!$isFile || !$info || !Storage::exists($info['path'])) {
            abort(404);
        }
        return Storage::download($info['path'], $info['name']);
    }
}
ST_EOF, 'Controller: register pages (show page knows the add and approve permissions)');

    dah_put('app/Http/Controllers/ModuleController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\HotelAccount;
use App\Models\Property;
use App\Models\Record;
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
        if ($module === 'rooms') {
            $count = fn (string $reg) => Record::query()->where('register', $reg)->count();
            $facts['Room types'] = (string) $count('room_types');
            $facts['Rooms'] = (string) $count('rooms');
            $facts['Rooms out of order or service'] = (string) Record::query()->where('register', 'rooms')->whereIn('data->status', ['out_of_order', 'out_of_service'])->count();
            $facts['Rate plans'] = (string) $count('rate_plans');
        }
        if ($module === 'guests') {
            $g = fn () => Record::query()->where('register', 'guests');
            $facts['Guests'] = (string) $g()->count();
            $facts['VIP guests'] = (string) $g()->where('data->guest_status', 'vip')->count();
            $facts['Blacklisted guests'] = (string) $g()->where('data->guest_status', 'blacklisted')->count();
            $facts['Corporate accounts'] = (string) Record::query()->where('register', 'corporate_accounts')->count();
            $ratings = Record::query()->where('register', 'feedback')->get(['data'])->map(fn ($r) => (float) ($r->data['rating'] ?? 0))->filter(fn ($x) => $x > 0);
            $facts['Average rating'] = $ratings->count() ? number_format($ratings->avg(), 1) . ' / 5 (' . $ratings->count() . ' reviews)' : '-';
        }
        if ($module === 'reservations') {
            $res = fn () => Record::query()->where('register', 'reservations');
            $today = now()->utc()->format('Y-m-d');
            $facts['Active reservations'] = (string) $res()->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_out', '>', $today)->count();
            $facts['Arriving today'] = (string) $res()->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_in', $today)->count();
            $facts['Tentative bookings'] = (string) $res()->where('data->status', 'tentative')->count();
            $facts['Waiting list'] = (string) Record::query()->where('register', 'waitlist')->where('data->status', 'waiting')->count();
        }
        if ($module === 'billing') {
            $bill = app(\App\Services\BillingService::class);
            $open = Record::query()->where('register', 'folios')->where('data->status', 'open')->limit(300)->get();
            $facts['Open folios'] = (string) $open->count();
            $facts['Owed on open folios'] = $bill->money((int) $open->sum(fn ($f) => $bill->totals($f)['due']));
            $facts['Deposits held'] = (string) Record::query()->where('register', 'deposits')->where('data->status', 'held')->count();
            $facts['Invoices'] = (string) Record::query()->where('register', 'invoices')->count();
        }
        if ($module === 'front_desk') {
            $res = fn () => Record::query()->where('register', 'reservations');
            $today = app(\App\Services\FrontDeskService::class)->today($user);
            $facts['Arriving today'] = (string) $res()->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_in', '<=', $today)->count();
            $facts['Leaving today'] = (string) $res()->where('data->status', 'checked_in')->where('data->check_out', '<=', $today)->count();
            $facts['Guests in-house (rooms)'] = (string) $res()->where('data->status', 'checked_in')->count();
            $facts['Last night audit'] = (string) (Record::query()->where('register', 'night_audits')->max('data->day') ?: '-');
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
ST_EOF, 'Controller: module dashboards (Billing facts)');

    dah_ok('6 code files written.');
}

/* ===================== END OF PART 1 of 3 - continue with part 2 ===================== */
/* ====================================================================== */
/* PART 2 of 3 - pages, routes, catalogue (Dahiinn P2.S5) */
/* ====================================================================== */

function dah_files_views(): void
{
    dah_put('resources/views/billing/_folio.blade.php', <<<'ST_EOF'
@php
    $bill = app(\App\Services\BillingService::class);
    $t = $bill->totals($rec);
    $open = ($rec->data['status'] ?? 'open') === 'open';
    $cur = app(\App\Services\RecordService::class)->currency();
    $fmt = fn ($v) => \App\Support\Money::format((int) $v, $cur);
    $charges = $bill->allCharges($rec);
    $pays = $bill->payments($rec);
    $res = \App\Models\Record::query()->where('register', 'reservations')->find($rec->data['reservation'] ?? '');
    $canAdd = $can['add'] ?? false;
    $canEdit = $can['edit'] ?? false;
    $canApprove = $can['approve'] ?? false;
@endphp
<div class="card" style="margin-top:14px">
    <h3>Folio: {{ $open ? 'open' : 'closed' }}@if ($res) <span class="muted"><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $res->id]) }}">{{ $res->data['number'] ?? '' }}</a></span>@endif</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Window</th><th class="right">Charges</th><th class="right">Paid</th><th class="right">Balance</th></tr></thead>
            <tbody>
            @foreach (\App\Services\BillingService::WINDOWS as $w)
                @if ($t['charges'][$w] !== 0 || $t['paid'][$w] !== 0 || $w === 'A')
                <tr><td>{{ $w }}</td><td class="right">{{ $fmt($t['charges'][$w]) }}</td><td class="right">{{ $fmt($t['paid'][$w]) }}</td><td class="right">{{ $fmt($t['balance'][$w]) }}</td></tr>
                @endif
            @endforeach
            <tr><td><strong>All</strong></td><td class="right"><strong>{{ $fmt($t['total']) }}</strong></td><td class="right"><strong>{{ $fmt($t['paid_total']) }}</strong></td><td class="right"><strong>{{ $fmt($t['due']) }}</strong></td></tr>
            </tbody>
        </table>
    </div>
</div>
<div class="card" style="margin-top:14px">
    <h3>Charges</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Description</th><th>Category</th><th>Window</th><th class="right">Amount</th><th></th></tr></thead>
            <tbody>
            @forelse ($charges as $c)
                @php $void = !empty($c->data['voided']); @endphp
                <tr>
                    <td>{{ $c->data['date'] ?? '' }}</td>
                    <td>@if ($void)<s>{{ $c->data['description'] ?? '' }}</s> <span class="muted">voided: {{ $c->data['void_reason'] ?? '' }}</span>@else {{ $c->data["description"] ?? "" }} @endif</td>
                    <td>{{ ucfirst((string) ($c->data['category'] ?? '')) }}</td><td>{{ $c->data['window'] ?? 'A' }}</td><td class="right">{{ $fmt($c->data['amount'] ?? 0) }}</td>
                    <td class="right">
                        @if ($open && $canEdit && !$void)
                            <form method="POST" action="{{ route('billing.move', ['id' => $rec->id, 'cid' => $c->id]) }}" class="inline">@csrf
                                <select name="window" aria-label="Move to window">@foreach (\App\Services\BillingService::WINDOWS as $w)<option value="{{ $w }}" @selected(($c->data['window'] ?? 'A') === $w)>{{ $w }}</option>@endforeach</select>
                                <button class="btn" type="submit">Move</button></form>
                            <form method="POST" action="{{ route('billing.void', ['id' => $rec->id, 'cid' => $c->id]) }}" class="inline">@csrf
                                <input type="text" name="reason" placeholder="Reason to void" maxlength="190" required aria-label="Reason to void">
                                <button class="btn btn-danger" type="submit" data-confirm="Void this charge?">Void</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No charges yet. The night audit posts the room charge of every night.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($open && $canAdd)
    <form method="POST" action="{{ route('billing.charge', ['id' => $rec->id]) }}" style="margin-top:10px">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="c_desc">Description</label><input type="text" id="c_desc" name="description" maxlength="190" required></div>
            <div class="field"><label for="c_cat">Category</label><select id="c_cat" name="category">@foreach (\App\Services\BillingService::CATEGORIES as $k)<option value="{{ $k }}">{{ ucfirst($k) }}</option>@endforeach</select></div>
            <div class="field"><label for="c_amt">Amount (minus only for an adjustment)</label><input type="text" id="c_amt" name="amount" inputmode="decimal" required></div>
            <div class="field"><label for="c_win">Window</label><select id="c_win" name="window">@foreach (\App\Services\BillingService::WINDOWS as $w)<option value="{{ $w }}">{{ $w }}</option>@endforeach</select></div>
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit">Post the charge</button></div>
    </form>
    @endif
</div>
<div class="card" style="margin-top:14px">
    <h3>Payments</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Reference</th><th>Window</th><th class="right">Amount</th></tr></thead>
            <tbody>
            @forelse ($pays as $p)
                <tr><td>{{ $p->data['date'] ?? '' }}</td><td>{{ ucfirst((string) ($p->data['kind'] ?? '')) }}</td><td>{{ ucfirst((string) ($p->data['method'] ?? '')) }}</td><td>{{ $p->data['reference'] ?? '' }}</td><td>{{ $p->data['window'] ?? 'A' }}</td>
                    <td class="right">{{ ($p->data['kind'] ?? '') === 'refund' ? '-' : '' }}{{ $fmt($p->data['amount'] ?? 0) }}</td></tr>
            @empty
                <tr><td colspan="6" class="muted">No payments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($open && $canAdd)
    <form method="POST" action="{{ route('billing.payment', ['id' => $rec->id]) }}" style="margin-top:10px">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="p_amt">Amount</label><input type="text" id="p_amt" name="amount" inputmode="decimal" required></div>
            <div class="field"><label for="p_method">Method</label><select id="p_method" name="method">@foreach (['cash' => 'Cash', 'card' => 'Card', 'bank' => 'Bank transfer', 'cheque' => 'Cheque', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="field"><label for="p_win">Window</label><select id="p_win" name="window">@foreach (\App\Services\BillingService::WINDOWS as $w)<option value="{{ $w }}">{{ $w }}</option>@endforeach</select></div>
            <div class="field"><label for="p_ref">Reference (card slip, cheque number)</label><input type="text" id="p_ref" name="reference" maxlength="190"></div>
            @if ($canApprove)<div class="field"><label for="p_kind">Type</label><select id="p_kind" name="kind"><option value="payment">Payment</option><option value="refund">Refund (manager)</option></select></div>@else<input type="hidden" name="kind" value="payment">@endif
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit">Record</button></div>
    </form>
    @endif
</div>
@if ($open && $canEdit)
<div class="card" style="margin-top:14px">
    <h3>Close the folio</h3>
    <p class="muted">Only after the guest has checked out and every window has a balance of zero. Closing writes one invoice per window that has charges. After that nothing on the folio can be changed: use a credit note.</p>
    <form method="POST" action="{{ route('billing.close', ['id' => $rec->id]) }}">@csrf<button class="btn btn-primary" type="submit" data-confirm="Close this folio and write the invoices?">Close the folio and write the invoices</button></form>
</div>
@endif
ST_EOF, 'Partial: the folio (windows, charges, payments, closing)');

    dah_put('resources/views/billing/_invoice.blade.php', <<<'ST_EOF'
@php
    $cur = app(\App\Services\RecordService::class)->currency();
    $fmt = fn ($v) => \App\Support\Money::format((int) $v, $cur);
    $left = (int) ($rec->data['total'] ?? 0) - (int) ($rec->data['credited'] ?? 0);
    $notes = \App\Models\Record::query()->where('register', 'credit_notes')->where('data->invoice', (string) $rec->id)->orderBy('created_at')->get();
@endphp
<div class="card" style="margin-top:14px">
    <h3>Invoice lines (reservation {{ $rec->data['reservation_number'] ?? '' }})</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Description</th><th>Category</th><th class="right">Amount</th></tr></thead>
            <tbody>
            @foreach (($rec->data['lines'] ?? []) as $l)
                <tr><td>{{ $l['date'] ?? '' }}</td><td>{{ $l['description'] ?? '' }}</td><td>{{ ucfirst((string) ($l['category'] ?? '')) }}</td><td class="right">{{ $fmt($l['amount'] ?? 0) }}</td></tr>
            @endforeach
            <tr><td colspan="3"><strong>Total</strong></td><td class="right"><strong>{{ $fmt($rec->data['total'] ?? 0) }}</strong></td></tr>
            <tr><td colspan="3">Credited</td><td class="right">{{ $fmt($rec->data['credited'] ?? 0) }}</td></tr>
            <tr><td colspan="3"><strong>Net</strong></td><td class="right"><strong>{{ $fmt($left) }}</strong></td></tr>
            </tbody>
        </table>
    </div>
    @if ($notes->count())
        <h3>Credit notes</h3>
        <ul>@foreach ($notes as $n)<li>{{ $n->data['number'] ?? '' }} - {{ $n->data['date'] ?? '' }} - {{ $fmt($n->data['amount'] ?? 0) }} - {{ $n->data['reason'] ?? '' }}</li>@endforeach</ul>
    @endif
    @if (($can['approve'] ?? false) && $left > 0)
    <form method="POST" action="{{ route('billing.credit', ['id' => $rec->id]) }}" style="margin-top:10px">
        @csrf
        <div class="form-grid">
            <div class="field"><label for="cn_amt">Credit note amount (at most {{ $fmt($left) }})</label><input type="text" id="cn_amt" name="amount" inputmode="decimal" required></div>
            <div class="field"><label for="cn_reason">Reason</label><input type="text" id="cn_reason" name="reason" maxlength="190" required></div>
        </div>
        <div class="savebar"><button class="btn btn-primary" type="submit" data-confirm="Write this credit note?">Write the credit note</button></div>
    </form>
    @endif
</div>
ST_EOF, 'Partial: invoice lines and credit notes');

    dah_put('resources/views/billing/_deposit.blade.php', <<<'ST_EOF'
@php $ds = $rec->data['status'] ?? 'held'; @endphp
<div class="card" style="margin-top:14px">
    <h3>Status: {{ ['held' => 'Held', 'applied' => 'Applied to the guest folio', 'refunded' => 'Refunded'][$ds] ?? $ds }}</h3>
    @if ($ds === 'held')
        @if ($can['edit'] ?? false)<form method="POST" action="{{ route('billing.deposit.apply', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Apply to the guest folio</button></form>@endif
        @if ($can['approve'] ?? false)<form method="POST" action="{{ route('billing.deposit.refund', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn" type="submit" data-confirm="Mark this deposit as refunded to the guest?">Refund to the guest (manager)</button></form>@endif
        <p class="muted">Apply it when the reservation is confirmed or the guest is in-house: it becomes a payment (method Deposit) in window A.</p>
    @elseif ($ds === 'applied')
        <p class="muted">Applied on {{ $rec->data['applied_on'] ?? '-' }}.@if (!empty($rec->data['folio'])) <a href="{{ route('records.show', ['register' => 'folios', 'id' => $rec->data['folio']]) }}">Open the folio</a>@endif</p>
    @else
        <p class="muted">Refunded on {{ $rec->data['refunded_on'] ?? '-' }}.</p>
    @endif
</div>
ST_EOF, 'Partial: deposit status and buttons');

    dah_put('resources/views/billing/windows.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Split windows')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'billing']) }}">Billing &amp; Folio</a></div>
        <h1>Split windows</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('folios') }}">Guest Folios</a></div>
</div>
<p class="muted">Window A is the guest. Windows B to D hold charges that someone else pays (a company, a sharing guest). Open a folio to move a charge to another window. Open folios only.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Folio</th>@foreach (\App\Services\BillingService::WINDOWS as $w)<th class="right">Window {{ $w }}</th>@endforeach<th class="right">Owed</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'folios', 'id' => $r['id']]) }}">{{ $r['title'] }}</a></td>
                @foreach (\App\Services\BillingService::WINDOWS as $w)<td class="right">{{ \App\Support\Money::format($r['balance'][$w], $currency) }}</td>@endforeach
                <td class="right">{{ \App\Support\Money::format($r['due'], $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No open folios.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
ST_EOF, 'Page: split windows overview');

    dah_put('resources/views/billing/statements.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Corporate and agent statements')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'billing']) }}">Billing &amp; Folio</a></div>
        <h1>Corporate / agent statements</h1>
    </div>
</div>
<form method="GET" class="toolbar" style="margin-bottom:12px">
    <div><label for="type">Statement for</label><select id="type" name="type"><option value="corporate" @selected($type === 'corporate')>A corporate account</option><option value="agent" @selected($type === 'agent')>An agent</option></select></div>
    <div class="grow"><label for="account">Account</label><select id="account" name="account"><option value="">Choose</option>@foreach ($choices as $id => $t)<option value="{{ $id }}" @selected($account === (string) $id)>{{ $t }}</option>@endforeach</select></div>
    <div><button class="btn btn-primary" type="submit">Show</button></div>
</form>
<p class="muted">Change the type, press Show, then choose the account from the new list. The statement lists the reservations linked to the account and what is still owed on their folios.</p>
@if ($data)
<div class="card" style="margin-bottom:14px">
    <dl class="facts">
        <dt>{{ $name }}</dt><dd>{{ count($data['rows']) }} reservations</dd>
        <dt>Still owed on the folios</dt><dd>{{ \App\Support\Money::format($data['due'], $currency) }}</dd>
        @if ($type === 'agent')<dt>Commission on these reservations</dt><dd>{{ \App\Support\Money::format($data['commission'], $currency) }}</dd>@endif
    </dl>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Reservation</th><th>Guest</th><th>Stay</th><th>Folio</th><th class="right">Charges</th><th class="right">Paid</th><th class="right">Owed</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $r['id']]) }}">{{ $r['number'] }}</a></td><td>{{ $r['guest'] }}</td><td>{{ $r['in'] }} to {{ $r['out'] }}</td>
                <td>@if ($r['folio'])<a href="{{ route('records.show', ['register' => 'folios', 'id' => $r['folio']]) }}">{{ $r['folio_status'] }}</a>@else - @endif</td>
                <td class="right">{{ \App\Support\Money::format($r['charges'], $currency) }}</td><td class="right">{{ \App\Support\Money::format($r['paid'], $currency) }}</td><td class="right">{{ \App\Support\Money::format($r['due'], $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No reservations are linked to this account.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif
@endsection
ST_EOF, 'Page: corporate and agent statements');

    dah_put('resources/views/reservations/_actions.blade.php', <<<'ST_EOF'
@php
    $st = $rec->data['status'] ?? '';
    $canEdit = $can['edit'] ?? false;
@endphp
@if ($canEdit)
<div class="card" style="margin-top:14px">
    <h3>Status: {{ ucfirst(str_replace('_', '-', $st)) }}</h3>
    @if ($st === 'tentative')
        <form method="POST" action="{{ route('reservations.confirm', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Confirm the booking</button></form>
    @endif
    @if (in_array($st, ['tentative', 'confirmed'], true))
        <form method="POST" action="{{ route('reservations.cancel', ['id' => $rec->id]) }}" class="toolbar" style="margin-top:10px">
            @csrf
            <div class="grow"><label for="reason">Reason for cancelling</label><input type="text" id="reason" name="reason" maxlength="190" required></div>
            <div><button class="btn btn-danger" type="submit" data-confirm="Cancel this reservation?">Cancel the reservation</button></div>
        </form>
        <form method="POST" action="{{ route('reservations.no_show', ['id' => $rec->id]) }}" class="inline" style="margin-top:10px">@csrf<button class="btn" type="submit" data-confirm="Record this guest as a no-show?">Guest did not arrive (no-show)</button></form>
    @endif
    @if ($st === 'confirmed')
        <p style="margin-top:10px"><a class="btn btn-primary" href="{{ route('front_desk.check_in.form', ['id' => $rec->id]) }}">Check in</a></p>
    @endif
    @if ($st === 'checked_in')
        <p class="muted">In room {{ app(\App\Services\RecordService::class)->titleOf('rooms', $rec->data['room'] ?? null) }}, arrived {{ str_replace('T', ' ', (string) ($rec->data['arrived_at'] ?? '')) }}.</p>
        <a class="btn btn-primary" href="{{ route('front_desk.check_out.form', ['id' => $rec->id]) }}">Check out</a>
        <a class="btn" href="{{ route('front_desk.move.form', ['id' => $rec->id]) }}">Move room</a>
    @endif
    @if ($st === 'checked_out')
        <p class="muted">Left on {{ str_replace('T', ' ', (string) ($rec->data['departed_at'] ?? '')) }}.</p>
    @endif
    @if (in_array($st, ['confirmed', 'checked_in', 'checked_out'], true))
        <p style="margin-top:10px">
            <a class="btn" href="{{ route('billing.folio.open', ['id' => $rec->id]) }}">Guest folio</a>
            @if (in_array($st, ['confirmed', 'checked_in'], true))<a class="btn" href="{{ route('records.create', ['register' => 'deposits', 'f' => ['reservation' => $rec->id]]) }}">Take a deposit</a>@endif
        </p>
    @endif
    @if (in_array($st, ['cancelled', 'no_show'], true))
        <p class="muted">Cancelled on {{ $rec->data['cancelled_on'] ?? '-' }}: {{ $rec->data['cancel_reason'] ?? '' }}</p>
        <form method="POST" action="{{ route('reservations.reinstate', ['id' => $rec->id]) }}" class="inline">@csrf<button class="btn" type="submit">Reinstate (needs a free room)</button></form>
    @endif
</div>
@endif
ST_EOF, 'Partial: reservation buttons (guest folio, deposit)');

    dah_ok('6 pages written.');
}

function dah_files_patched(): void
{
    dah_put('routes/web.php', <<<'ST_EOF'
<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\MyAccountController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\SensitiveLogController;
use App\Http\Controllers\ShellExtrasController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TemplateController;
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
Route::pattern('register', '[a-z_]+');

// ---- Public: front page, registration availability check, sign in -------------------------------------------
Route::get('/', [PublicController::class, 'home'])->name('public.home');
Route::get('/register', [PublicController::class, 'registerForm'])->name('public.register');
Route::post('/register/check', [PublicController::class, 'registerCheck'])->middleware('throttle:20,1')->name('public.register.check');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
// The page the service worker shows when there is no connection (public, holds no hotel data).
Route::get('/offline', [ShellExtrasController::class, 'offline'])->name('offline');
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

    // ---- Sub-phase 1.4 ----------------------------------------------------------------------------------------
    // Notifications and the sync endpoint: every signed-in person (each one sees only his own messages).
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/count', [NotificationController::class, 'count'])->name('notifications.count');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read_all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/sync/token', [SyncController::class, 'token'])->name('sync.token');
    Route::post('/sync', [SyncController::class, 'push'])->middleware('throttle:60,1')->name('sync.push');

    // Activity: audit log, sensitive-access log, approvals, document templates
    Route::get('/activity/log', [AuditLogController::class, 'index'])->middleware('dahiinn.can:audit_log,view')->name('activity.index');
    Route::get('/activity/log/print', [AuditLogController::class, 'print'])->middleware('dahiinn.can:audit_log,print')->name('activity.print');
    Route::get('/activity/log/export', [AuditLogController::class, 'export'])->middleware('dahiinn.can:audit_log,export')->name('activity.export');
    Route::post('/activity/log/verify', [AuditLogController::class, 'verify'])->middleware('dahiinn.can:audit_log,approve')->name('activity.verify');
    Route::get('/activity/sensitive', [SensitiveLogController::class, 'index'])->middleware('dahiinn.can:sensitive_log,view')->name('sensitive.index');
    Route::get('/activity/sensitive/export', [SensitiveLogController::class, 'export'])->middleware('dahiinn.can:sensitive_log,export')->name('sensitive.export');
    Route::get('/approvals', [ApprovalController::class, 'index'])->middleware('dahiinn.can:approvals,view')->name('approvals.index');
    Route::post('/approvals/{id}/decide', [ApprovalController::class, 'decide'])->middleware('dahiinn.can:approvals,approve')->name('approvals.decide');
    Route::get('/templates', [TemplateController::class, 'index'])->middleware('dahiinn.can:templates,view')->name('templates.index');
    Route::get('/templates/create', [TemplateController::class, 'create'])->middleware('dahiinn.can:templates,add')->name('templates.create');
    Route::post('/templates', [TemplateController::class, 'store'])->middleware('dahiinn.can:templates,add')->name('templates.store');
    Route::get('/templates/{id}/edit', [TemplateController::class, 'edit'])->middleware('dahiinn.can:templates,edit')->name('templates.edit');
    Route::put('/templates/{id}', [TemplateController::class, 'update'])->middleware('dahiinn.can:templates,edit')->name('templates.update');
    Route::delete('/templates/{id}', [TemplateController::class, 'destroy'])->middleware('dahiinn.can:templates,delete')->name('templates.destroy');
    Route::get('/templates/{id}/preview', [TemplateController::class, 'preview'])->middleware('dahiinn.can:templates,view')->name('templates.preview');
    Route::get('/profile/details', [ShellExtrasController::class, 'details'])->middleware('dahiinn.can:mod_profile,view')->name('profile.details');

    // Registers built on the form engine. The list page of each register has its own name (reg.<register>.index);
    // everything else is one set of routes, guarded inside RecordController by the register's own permission screen.
    foreach (array_keys(array_filter(\App\Support\Registers::all(), fn ($r) => empty($r['internal']))) as $registerKey) {
        Route::get('/r/' . $registerKey, [RecordController::class, 'index'])->defaults('register', $registerKey)->name('reg.' . $registerKey . '.index');
    }
    // Rooms & Rates: the inventory calendar and the price check (permissions are checked inside RoomsController)
    Route::get('/rooms/calendar', [\App\Http\Controllers\RoomsController::class, 'calendar'])->name('rooms.calendar');
    Route::post('/rooms/calendar', [\App\Http\Controllers\RoomsController::class, 'calendarSave'])->name('rooms.calendar.save');
    Route::get('/rooms/quote', [\App\Http\Controllers\RoomsController::class, 'quote'])->name('rooms.quote');

    // Reservations: status buttons and the pages that are not plain lists (permissions are checked inside ReservationsController)
    Route::post('/reservations/{id}/confirm', [\App\Http\Controllers\ReservationsController::class, 'confirm'])->name('reservations.confirm');
    Route::post('/reservations/{id}/cancel', [\App\Http\Controllers\ReservationsController::class, 'cancel'])->name('reservations.cancel');
    Route::post('/reservations/{id}/no-show', [\App\Http\Controllers\ReservationsController::class, 'noShow'])->name('reservations.no_show');
    Route::post('/reservations/{id}/reinstate', [\App\Http\Controllers\ReservationsController::class, 'reinstate'])->name('reservations.reinstate');
    Route::get('/reservations/cancellations', [\App\Http\Controllers\ReservationsController::class, 'cancellations'])->name('reservations.cancellations');
    Route::get('/reservations/online', [\App\Http\Controllers\ReservationsController::class, 'online'])->name('reservations.online');
    Route::get('/reservations/waitlist-match', [\App\Http\Controllers\ReservationsController::class, 'waitlistMatch'])->name('reservations.waitlist_match');
    Route::get('/reservations/booking-engine', [\App\Http\Controllers\ReservationsController::class, 'engine'])->name('reservations.engine');
    Route::post('/reservations/booking-engine', [\App\Http\Controllers\ReservationsController::class, 'engineSave'])->name('reservations.engine.save');

    // Guests & CRM: Blacklist / VIP and loyalty balances (permissions are checked inside GuestsController)
    Route::get('/guests/flags', [\App\Http\Controllers\GuestsController::class, 'flags'])->name('guests.flags');
    Route::post('/guests/flags', [\App\Http\Controllers\GuestsController::class, 'flagSave'])->name('guests.flags.save');
    Route::get('/guests/loyalty', [\App\Http\Controllers\GuestsController::class, 'loyalty'])->name('guests.loyalty');

    // Front Desk: arrivals, departures, in-house, check-in, check-out, room move, walk-in, night audit (permissions are checked inside FrontDeskController)
    Route::get('/front-desk/arrivals', [\App\Http\Controllers\FrontDeskController::class, 'arrivals'])->name('front_desk.arrivals');
    Route::get('/front-desk/departures', [\App\Http\Controllers\FrontDeskController::class, 'departures'])->name('front_desk.departures');
    Route::get('/front-desk/in-house', [\App\Http\Controllers\FrontDeskController::class, 'inHouse'])->name('front_desk.in_house');
    Route::get('/front-desk/check-in', [\App\Http\Controllers\FrontDeskController::class, 'checkInFind'])->name('front_desk.check_in');
    Route::get('/front-desk/check-out', [\App\Http\Controllers\FrontDeskController::class, 'checkOutFind'])->name('front_desk.check_out');
    Route::get('/front-desk/room-move', [\App\Http\Controllers\FrontDeskController::class, 'moveFind'])->name('front_desk.room_move');
    Route::get('/front-desk/walk-in', [\App\Http\Controllers\FrontDeskController::class, 'walkIn'])->name('front_desk.walk_in');
    Route::post('/front-desk/walk-in', [\App\Http\Controllers\FrontDeskController::class, 'walkInSave'])->name('front_desk.walk_in.save');
    Route::get('/front-desk/night-audit', [\App\Http\Controllers\FrontDeskController::class, 'nightAudit'])->name('front_desk.night_audit');
    Route::post('/front-desk/night-audit', [\App\Http\Controllers\FrontDeskController::class, 'nightAuditClose'])->name('front_desk.night_audit.close');
    Route::get('/front-desk/{id}/check-in', [\App\Http\Controllers\FrontDeskController::class, 'checkInForm'])->name('front_desk.check_in.form');
    Route::post('/front-desk/{id}/check-in', [\App\Http\Controllers\FrontDeskController::class, 'checkInSave'])->name('front_desk.check_in.save');
    Route::get('/front-desk/{id}/check-out', [\App\Http\Controllers\FrontDeskController::class, 'checkOutForm'])->name('front_desk.check_out.form');
    Route::post('/front-desk/{id}/check-out', [\App\Http\Controllers\FrontDeskController::class, 'checkOutSave'])->name('front_desk.check_out.save');
    Route::get('/front-desk/{id}/move', [\App\Http\Controllers\FrontDeskController::class, 'moveForm'])->name('front_desk.move.form');
    Route::post('/front-desk/{id}/move', [\App\Http\Controllers\FrontDeskController::class, 'moveSave'])->name('front_desk.move.save');
    Route::post('/front-desk/handovers/{id}/acknowledge', [\App\Http\Controllers\FrontDeskController::class, 'acknowledge'])->name('front_desk.handover.ack');

    // Billing and Folio (permissions are checked inside BillingController)
    $billing = \App\Http\Controllers\BillingController::class;
    Route::get('/billing/windows', [$billing, 'windows'])->name('billing.windows');
    Route::get('/billing/statements', [$billing, 'statements'])->name('billing.statements');
    Route::get('/billing/reservations/{id}/folio', [$billing, 'open'])->name('billing.folio.open');
    Route::post('/billing/folios/{id}/charge', [$billing, 'charge'])->name('billing.charge');
    Route::post('/billing/folios/{id}/payment', [$billing, 'payment'])->name('billing.payment');
    Route::post('/billing/folios/{id}/charges/{cid}/move', [$billing, 'move'])->name('billing.move');
    Route::post('/billing/folios/{id}/charges/{cid}/void', [$billing, 'void'])->name('billing.void');
    Route::post('/billing/folios/{id}/close', [$billing, 'close'])->name('billing.close');
    Route::post('/billing/deposits/{id}/apply', [$billing, 'depositApply'])->name('billing.deposit.apply');
    Route::post('/billing/deposits/{id}/refund', [$billing, 'depositRefund'])->name('billing.deposit.refund');
    Route::post('/billing/invoices/{id}/credit', [$billing, 'creditNote'])->name('billing.credit');

    Route::prefix('r/{register}')->group(function () {
        Route::get('/new', [RecordController::class, 'create'])->name('records.create');
        Route::post('/', [RecordController::class, 'store'])->name('records.store');
        Route::get('/print', [RecordController::class, 'print'])->name('records.print');
        Route::get('/pdf', [RecordController::class, 'pdf'])->name('records.pdf');
        Route::get('/export/{format}', [RecordController::class, 'export'])->where('format', 'csv|xlsx')->name('records.export');
        Route::get('/import', [RecordController::class, 'importForm'])->name('records.import');
        Route::get('/import/template', [RecordController::class, 'importTemplate'])->name('records.import.template');
        Route::post('/import', [RecordController::class, 'importStore'])->name('records.import.store');
        Route::post('/bulk-delete', [RecordController::class, 'bulkDelete'])->name('records.bulk');
        Route::get('/{id}', [RecordController::class, 'show'])->name('records.show');
        Route::get('/{id}/edit', [RecordController::class, 'edit'])->name('records.edit');
        Route::put('/{id}', [RecordController::class, 'update'])->name('records.update');
        Route::delete('/{id}', [RecordController::class, 'destroy'])->name('records.destroy');
        Route::post('/{id}/restore', [RecordController::class, 'restore'])->name('records.restore');
        Route::get('/{id}/file/{field}', [RecordController::class, 'file'])->where('field', '[a-z_]+')->name('records.file');
    });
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
ST_EOF, 'Routes (2.5 adds the Billing pages)');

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
        'profile.hotel_details' => 'profile.details',
        'profile.address_book' => 'reg.address_book.index',
        'profile.reminders' => 'reg.reminders.index',
        'activity.activity_log' => 'activity.index',
        'activity.sensitive_access_log' => 'sensitive.index',
        'activity.approvals' => 'approvals.index',
        'activity.document_templates' => 'templates.index',
        'rooms.room_types' => 'reg.room_types.index',
        'rooms.rooms' => 'reg.rooms.index',
        'rooms.rate_plans' => 'reg.rate_plans.index',
        'rooms.rates' => 'reg.rates.index',
        'rooms.seasons' => 'reg.seasons.index',
        'rooms.packages' => 'reg.packages.index',
        'rooms.inventory_calendar' => 'rooms.calendar',
        'guests.guest_register' => 'reg.guests.index',
        'guests.corporate_accounts' => 'reg.corporate_accounts.index',
        'guests.agents' => 'reg.agents.index',
        'guests.blacklist_vip' => 'guests.flags',
        'guests.preferences' => 'reg.guest_preferences.index',
        'guests.consents' => 'reg.consents.index',
        'guests.feedback_reviews' => 'reg.feedback.index',
        'guests.loyalty' => 'reg.loyalty.index',
        'reservations.reservations' => 'reg.reservations.index',
        'reservations.group_blocks' => 'reg.group_blocks.index',
        'reservations.waitlist' => 'reg.waitlist.index',
        'reservations.booking_engine_settings' => 'reservations.engine',
        'reservations.online_bookings' => 'reservations.online',
        'reservations.cancellations_no_shows' => 'reservations.cancellations',
        'billing.guest_folios' => 'reg.folios.index',
        'billing.split_windows' => 'billing.windows',
        'billing.payments' => 'reg.payments.index',
        'billing.invoices' => 'reg.invoices.index',
        'billing.credit_notes' => 'reg.credit_notes.index',
        'billing.deposits' => 'reg.deposits.index',
        'billing.corporate_agent_statements' => 'billing.statements',
        'front_desk.arrivals' => 'front_desk.arrivals',
        'front_desk.departures' => 'front_desk.departures',
        'front_desk.in_house' => 'front_desk.in_house',
        'front_desk.check_in' => 'front_desk.check_in',
        'front_desk.check_out' => 'front_desk.check_out',
        'front_desk.room_move' => 'front_desk.room_move',
        'front_desk.walk_in' => 'front_desk.walk_in',
        'front_desk.night_audit' => 'front_desk.night_audit',
        'front_desk.shift_handover' => 'reg.shift_handovers.index',
        'front_desk.registration_cards' => 'reg.registration_cards.index',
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
            'profile' => ['label' => 'Hotel Profile', 'phase' => '1.4', 'admin' => true, 'features' => ['Hotel Details', 'Address Book', 'Reminders']],
            'activity' => ['label' => 'Activity', 'phase' => '1.4', 'admin' => true, 'features' => ['Activity Log', 'Sensitive Access Log', 'Approvals', 'Document Templates']],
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
ST_EOF, 'Catalogue (2.5: the seven Billing features are real screens)');

    dah_ok('2 files updated (copies of the old ones are kept).');
}

/* ===================== END OF PART 2 of 3 - continue with part 3 ===================== */
/* ====================================================================== */
/* PART 3 of 3 - self-test, main flow, final report (Dahiinn P2.S5) */
/* ====================================================================== */

function dah_files_selftest(): void
{
    dah_put('app/Console/Commands/DahiinnSelftest.php', <<<'ST_EOF'
<?php

namespace App\Console\Commands;

use App\Http\Controllers\RecordController;
use App\Http\Controllers\SyncController;
use App\Http\Middleware\IdleTimeout;
use App\Models\Record;
use App\Services\ApprovalService;
use App\Services\DocumentService;
use App\Services\NotificationService;
use App\Services\RecordService;
use App\Services\SensitiveLog;
use App\Support\FormSpec;
use App\Support\Registers;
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
use App\Services\InventoryService;
use App\Services\RateService;
use App\Services\GuestService;
use App\Services\FrontDeskService;
use App\Services\BillingService;
use App\Services\ReservationService;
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
 * Dahiinn self-test (sub-phase 1.3 adds groups 16 to 19, sub-phase 1.4 adds groups 20 and 21). Run:  php artisan Dahiinn:selftest      (add --no-http to skip the page tests)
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
                $this->groupEngine(true);
                $this->groupRooms();
                $this->groupReservations();
                $this->groupGuests();
                $this->groupFrontDesk();
                $this->groupBilling();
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
            if (!$demo) {
                $this->groupEngine(false);
            }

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

        // The person may have switched to Web view in the browser (stored in users.layout): the tile checks need the tile layout.
        $this->t('chain owner: Home grid with the main tiles', fn () => $this->rolled(function () {
            DB::table('users')->where('user_code', 'chainA.owner')->update(['layout' => 'tiles']);
            $this->resetCaches();
            [$status, $body] = $this->http('/home', 'chainA.owner');
            if ($status !== 200) {
                return 'status ' . $status;
            }
            foreach (['home-grid', 'Front Desk', 'Housekeeping', 'Users &amp; Access', 'Settings'] as $c) {
                if (strpos($body, $c) === false) {
                    return 'the page does not contain "' . $c . '"';
                }
            }
            return strpos($body, 'No section is available') === false ? true : 'the page says no section is available';
        }));
        $this->page('front desk agent: only his tiles, no Settings link', '/home', 'isb.frontdesk', [200], ['Front Desk', 'Reservations'], ['Accounting &amp; Finance', 'Users &amp; Access', '>Settings<']);
        $this->page('housekeeper: housekeeping tile, no accounting tile', '/home', 'isb.housekeeper', [200], ['Housekeeping'], ['Accounting &amp; Finance', 'Front Desk']);

        $this->t('Home tiles are in alphabetical order', fn () => $this->rolled(function () {
            DB::table('users')->where('user_code', 'chainA.owner')->update(['layout' => 'tiles']);
            $this->resetCaches();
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
        }));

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
        $this->page('sub-feature placeholder says when it arrives', '/m/messages/chat', 'isb.frontdesk', [200], ['sub-phase 5.7']);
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
            [, $arr] = $this->http('/m/housekeeping/room_status_board', 'chainA.owner');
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

    /* ------------------------------------------------------------------ */
    /* 20. Form engine, list toolkit, audit viewer, approvals, notifications, templates, sensitive log, sync (sub-phase 1.4) */
    /* ------------------------------------------------------------------ */

    private function groupEngine(bool $demo): void
    {
        $this->group('20. Form engine, list toolkit, approvals, notifications, templates, sensitive log and sync (sub-phase 1.4)');

        foreach (['records', 'approval_requests', 'dahiinn_notifications', 'doc_templates', 'sensitive_access_logs', 'sync_receipts'] as $table) {
            $this->t('table ' . $table . ' exists', fn () => Schema::hasTable($table) ?: 'missing');
        }

        $this->t('the offline shell files exist: service worker, manifest, outbox script', function () {
            $sw = @file_get_contents(public_path('sw.js'));
            $js = @file_get_contents(public_path('js/dahiinn-offline.js'));
            $mf = json_decode((string) @file_get_contents(public_path('manifest.webmanifest')), true);
            if (!$sw || strpos($sw, 'clear-caches') === false || strpos($sw, '/offline') === false) {
                return 'public/sw.js is missing or incomplete';
            }
            if (!$js || strpos($js, 'indexedDB') === false || strpos($js, '/sync') === false || strpos($js, '419') === false) {
                return 'public/js/dahiinn-offline.js is missing or incomplete';
            }
            return (is_array($mf) && ($mf['start_url'] ?? '') === '/home') ? true : 'the manifest is missing or has no start_url';
        });

        $this->t('form spec: lines are parsed, an unknown type is refused', function () {
            $reg = Registers::get('address_book');
            $names = array_column($reg['parsed'], 'name');
            if (!in_array('full_name', $names, true) || !in_array('id_number', $names, true)) {
                return 'fields missing: ' . implode(',', $names);
            }
            $f = array_values(array_filter($reg['parsed'], fn ($x) => $x['name'] === 'id_number'))[0];
            if (!$f['sensitive'] || $f['list']) {
                return 'id_number should be sensitive and not a list column';
            }
            if (!$reg['has_sensitive'] || $reg['offline']) {
                return 'a register with a sensitive field must never be offline';
            }
            if (Registers::get('reminders')['offline'] !== true) {
                return 'reminders should work offline';
            }
            return $this->throws(fn () => FormSpec::parse(['x|X|nonsense|r']), InvalidArgumentException::class);
        });

        $this->t('form spec: validation accepts good input and refuses bad input', function () {
            $reg = Registers::get('address_book');
            $rules = FormSpec::rules($reg['parsed']);
            $good = ['full_name' => 'Ann Lee', 'phone' => '+92 300 1234567', 'email' => 'ann@example.com', 'country' => 'PK', 'id_number' => 'AB-1234567', 'credit_limit' => '1250.50'];
            $v = \Illuminate\Support\Facades\Validator::make($good, $rules);
            if ($v->fails()) {
                return 'good input refused: ' . json_encode($v->errors()->all());
            }
            foreach ([['full_name' => ''], ['email' => 'not-an-email'], ['id_number' => 'a'], ['phone' => 'abc'], ['country' => 'pk'], ['credit_limit' => '12,5']] as $bad) {
                if (!\Illuminate\Support\Facades\Validator::make(array_merge($good, $bad), $rules)->fails()) {
                    return 'bad input accepted: ' . json_encode($bad);
                }
            }
            return true;
        });

        $this->t('form spec: money becomes integer minor units, checkbox becomes true/false, sensitive values are kept apart', function () {
            $reg = Registers::get('address_book');
            [$plain, $secure] = FormSpec::clean($reg['parsed'], ['full_name' => 'Ann', 'credit_limit' => '1250.50', 'id_number' => 'AB-1234567', 'vip' => '1'], 'USD');
            if ($plain['credit_limit'] !== 125050) {
                return 'credit_limit is ' . var_export($plain['credit_limit'] ?? null, true);
            }
            [$p2] = FormSpec::clean($reg['parsed'], ['full_name' => 'Ann', 'credit_limit' => '1250'], 'JPY');
            if ($p2['credit_limit'] !== 1250 || $p2['vip'] !== false) {
                return 'JPY or checkbox wrong: ' . json_encode($p2);
            }
            return (isset($secure['id_number']) && !isset($plain['id_number'])) ? true : 'the sensitive value is not kept apart';
        });

        $this->t('form spec: IBAN check, masking and money display', function () {
            if (!FormSpec::ibanValid('GB82 WEST 1234 5698 7654 32') || FormSpec::ibanValid('GB82 WEST 1234 5698 7654 33')) {
                return 'IBAN mod-97 check is wrong';
            }
            if (FormSpec::mask('1234567890') !== '******7890' || FormSpec::mask('abc') !== '****') {
                return 'masking is wrong: ' . FormSpec::mask('1234567890') . ' / ' . FormSpec::mask('abc');
            }
            return FormSpec::display(['type' => 'money', 'options' => []], 125050, 'USD') === '1,250.50 USD' ? true : 'money display: ' . FormSpec::display(['type' => 'money', 'options' => []], 125050, 'USD');
        });

        $this->t('CSV and Excel safety: a cell that starts with = + - @ cannot run as a formula', function () {
            $a = RecordController::safeCell('=HYPERLINK("x")');
            $b = RecordController::safeCell('-5');
            $c = RecordController::safeCell('Ann');
            return ($a === "'=HYPERLINK(\"x\")" && $b === '-5' && $c === 'Ann') ? true : json_encode([$a, $b, $c]);
        });

        $this->t('import: CSV with comma or semicolon and a BOM is read; more than 2000 rows is refused', function () {
            $rows = RecordService::gridToRows(RecordService::parseCsv("\xEF\xBB\xBFFull name;Phone\nAnn;+92 300 111222\n;;\nBob;+92 300 333444\n"));
            if (count($rows) !== 2 || $rows[1]['Full name'] !== 'Bob') {
                return 'rows read: ' . json_encode($rows);
            }
            $reg = Registers::get('address_book');
            return $this->throws(fn () => app(RecordService::class)->import($reg, array_fill(0, 2001, ['Full name' => 'x']), new User()), \RuntimeException::class);
        });

        $this->t('document templates: merge fields are filled, an unknown field becomes empty, the page escapes HTML', function () {
            $t = DocumentService::merge('Dear {{ guest_name }}, {{guest_name}} / {{ nothing }}!', ['guest_name' => '<b>X</b>']);
            if ($t !== 'Dear <b>X</b>, <b>X</b> / !') {
                return 'merge result: ' . $t;
            }
            $html = view('templates.letter', [
                'header' => ['name' => 'H', 'monogram' => 'H', 'logo' => null, 'property' => 'P', 'address' => 'A', 'issued' => 'now'],
                'subject' => 'S', 'body' => '<script>alert(1)</script>', 'tpl' => (object) ['name' => 'T'],
            ])->render();
            return (strpos($html, '<script>alert(1)</script>') === false && strpos($html, '&lt;script&gt;') !== false) ? true : 'the letter page did not escape the body';
        });

        if (!$demo) {
            $this->skip('database checks of the engines', 'no demo data; run: php artisan Dahiinn:install');
            return;
        }

        $svc = app(RecordService::class);
        $reg = Registers::get('address_book');
        $input = ['full_name' => 'Selftest Guest', 'company' => 'Selftest Co', 'phone' => '+92 300 1234567', 'email' => 'st@example.com', 'country' => 'PK',
            'id_number' => 'ZX9876543', 'credit_limit' => '1250.50', 'vip' => '1', 'notes' => 'hello'];

        $this->t('a saved record keeps the sensitive value encrypted and out of the search text', fn () => $this->rolled(function () use ($svc, $reg, $input) {
            $owner = $this->actAs('chainA.owner');
            $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $owner);
            $row = DB::table('records')->where('id', $rec->id)->first();
            if (strpos((string) $row->secure, 'ZX9876543') !== false || strpos((string) $row->data, 'ZX9876543') !== false || strpos((string) $row->search_text, 'zx9876543') !== false) {
                return 'the ID number was found in clear text in the database row';
            }
            if (($svc->decrypt($rec)['id_number'] ?? null) !== 'ZX9876543') {
                return 'the value does not decrypt';
            }
            $want = Money::toMinor('1250.50', $svc->currency());
            if (($rec->data['credit_limit'] ?? null) !== $want) {
                return 'credit_limit stored as ' . var_export($rec->data['credit_limit'] ?? null, true) . ', expected ' . $want;
            }
            return strpos((string) $row->search_text, 'selftest guest') !== false ? true : 'the name is not searchable';
        }));

        $this->t('sensitive values: clear for rank 50 and above, masked below, every clear view is logged', fn () => $this->rolled(function () use ($svc, $reg, $input) {
            $owner = $this->actAs('chainA.owner');
            $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $owner);

            $log = [];
            $v = $svc->present($reg, $rec, $owner, 'view', $log);
            if ($v['id_number'] !== 'ZX9876543' || count($log) !== 1 || $log[0]['field'] !== 'id_number') {
                return 'owner view: ' . json_encode([$v['id_number'], count($log)]);
            }
            $before = DB::table('sensitive_access_logs')->count();
            SensitiveLog::flush($log);
            if (DB::table('sensitive_access_logs')->count() !== $before + 1) {
                return 'the log row was not written';
            }

            $low = $this->user('isb.frontdesk');
            $log2 = [];
            $v2 = $svc->present($reg, $rec, $low, 'view', $log2);
            if ($v2['id_number'] !== '*****6543' || $log2 !== []) {
                return 'front desk view: ' . json_encode([$v2['id_number'], count($log2)]);
            }
            return true;
        }));

        $this->t('the audit log names the changed fields and never the sensitive value', fn () => $this->rolled(function () use ($svc, $reg, $input) {
            $owner = $this->actAs('chainA.owner');
            $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $owner);
            $upd = $input;
            $upd['phone'] = '+92 300 7654321';
            $upd['id_number'] = '';
            $svc->save($reg, $rec->fresh(), $svc->validate($reg, $upd, false), $owner);
            $logs = AuditLog::query()->where('subject_id', $rec->id)->orderBy('id')->get();
            if ($logs->pluck('action')->all() !== ['record.created', 'record.updated']) {
                return 'audit actions: ' . json_encode($logs->pluck('action')->all());
            }
            $all = json_encode($logs->pluck('details')->all());
            if (strpos($all, 'ZX9876543') !== false || strpos($all, '7654321') !== false) {
                return 'a value was written to the audit log';
            }
            if (($svc->decrypt($rec->fresh())['id_number'] ?? null) !== 'ZX9876543') {
                return 'a blank sensitive field on update should keep the stored value';
            }
            return in_array('phone', $logs[1]->details['fields'], true) ? true : 'the changed field name is missing: ' . json_encode($logs[1]->details);
        }));

        $this->t('records of one hotel are invisible to another hotel', fn () => $this->rolled(function () use ($svc, $reg, $input) {
            $owner = $this->actAs('chainA.owner');
            $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $owner);
            if (Record::query()->find($rec->id) === null) {
                return 'the owner cannot see his own record';
            }
            $this->actAs('palminn.owner');
            $seen = Record::query()->find($rec->id) !== null || $svc->query($reg, ['q' => 'selftest'])->count() > 0;
            return $seen ? 'another hotel could see the record' : true;
        }));

        $this->t('list: search finds words from any column, sorting by a field works, trash and restore work', fn () => $this->rolled(function () use ($svc, $reg, $input) {
            $owner = $this->actAs('chainA.owner');
            $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $owner);
            foreach (['selftest guest', 'selftest co', 'zzzz'] as $i => $word) {
                $n = $svc->query($reg, ['q' => $word])->count();
                if (($i < 2 && $n < 1) || ($i === 2 && $n !== 0)) {
                    return 'search "' . $word . '" found ' . $n;
                }
            }
            $svc->query($reg, ['sort' => 'phone', 'dir' => 'desc'])->get();
            $svc->query($reg, ['sort' => 'id_number'])->get();   // a sensitive column falls back to the title and must not break
            $svc->delete($reg, $rec);
            if ($svc->query($reg, ['q' => 'selftest'])->count() !== 0 || $svc->query($reg, ['q' => 'selftest', 'trash' => 1])->count() !== 1) {
                return 'soft delete did not move the row to the trash';
            }
            $svc->restore($reg, Record::query()->onlyTrashed()->find($rec->id));
            return $svc->query($reg, ['q' => 'selftest'])->count() === 1 ? true : 'restore did not bring the row back';
        }));

        $this->t('import: good rows are saved, bad rows are listed with their line number', fn () => $this->rolled(function () use ($svc, $reg) {
            $owner = $this->actAs('chainA.owner');
            [$created, $errors] = $svc->import($reg, [
                ['Full name' => 'Imp One', 'Phone' => '+92 300 1112223', 'Country (2 letters)' => 'pk'],
                ['Full name' => '', 'Phone' => '12'],
            ], $owner);
            if ($created !== 1 || count($errors) !== 1 || $errors[0]['line'] !== 3) {
                return 'created ' . $created . ', errors ' . json_encode($errors);
            }
            return $svc->query($reg, ['q' => 'imp one'])->count() === 1 ? true : 'the good row was not saved';
        }));

        $this->t('approvals: request, notify the approver, no self-approval, approve deletes, a second decision is refused', fn () => $this->rolled(function () use ($svc, $reg, $input) {
            $owner = $this->actAs('chainA.owner');
            $gm = $this->user('isb.gm');
            $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $owner);
            $apr = app(ApprovalService::class);
            $nots = app(NotificationService::class);

            $req = $apr->request('record.delete', 'Delete contact "Selftest Guest"', $rec, ['register' => 'address_book'], $gm);
            if ($req->status !== 'pending') {
                return 'the request is not pending';
            }
            $ownerNotes = DB::table('dahiinn_notifications')->where('user_id', (string) $owner->id)->where('title', 'like', 'Approval needed%')->count();
            if ($ownerNotes < 1) {
                return 'the approver got no notification';
            }
            $self = $this->throws(fn () => $apr->decide($req, $gm, true), AuthorizationException::class);
            if ($self !== true) {
                return 'self approval: ' . $self;
            }
            $apr->decide($req, $owner, true, 'ok');
            if (Record::query()->find($rec->id) !== null || Record::query()->onlyTrashed()->find($rec->id) === null) {
                return 'approving did not delete the record';
            }
            if ($req->fresh()->status !== 'approved' || $nots->unread($gm) < 1) {
                return 'status ' . $req->fresh()->status . ', requester unread ' . $nots->unread($gm);
            }
            $twice = $this->throws(fn () => $apr->decide($req->fresh(), $owner, false), \LogicException::class);
            return $twice === true ? true : 'a decided request can be decided again: ' . $twice;
        }));

        $this->t('approvals: rejecting changes nothing', fn () => $this->rolled(function () use ($svc, $reg, $input) {
            $owner = $this->actAs('chainA.owner');
            $gm = $this->user('isb.gm');
            $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $owner);
            $apr = app(ApprovalService::class);
            $req = $apr->request('record.delete', 'Delete', $rec, [], $gm);
            $apr->decide($req, $owner, false, 'no');
            return (Record::query()->find($rec->id) !== null && $req->fresh()->status === 'rejected') ? true : 'the record changed or the status is wrong';
        }));

        $this->t('notifications: each person sees only his own, unread count, mark read', fn () => $this->rolled(function () {
            $a = $this->user('chainA.owner');
            $b = $this->user('isb.frontdesk');
            $n = app(NotificationService::class);
            $n->send([(string) $a->id], 'Selftest message', 'body', null, 'info', $this->id('A'));
            if ($n->unread($a) < 1) {
                return 'the owner has no unread message';
            }
            if ($n->listFor($b)->total() !== 0 && DB::table('dahiinn_notifications')->where('user_id', (string) $b->id)->where('title', 'Selftest message')->exists()) {
                return 'another person got the message';
            }
            $id = (string) DB::table('dahiinn_notifications')->where('user_id', (string) $a->id)->where('title', 'Selftest message')->value('id');
            $n->markRead($b, $id);                         // a stranger cannot mark it
            $still = DB::table('dahiinn_notifications')->where('id', $id)->whereNull('read_at')->exists();
            $n->markRead($a, $id);
            $done = !DB::table('dahiinn_notifications')->where('id', $id)->whereNull('read_at')->exists();
            return ($still && $done) ? true : 'mark read: stranger ' . var_export(!$still, true) . ', owner ' . var_export($done, true);
        }));

        $this->t('document header: hotel name, monogram, property address and the date issued with its time zone', fn () => $this->rolled(function () {
            $owner = $this->actAs('chainA.owner');
            $h = app(DocumentService::class)->header($owner);
            if ($h['name'] !== 'Demo Grand Hotels' || $h['monogram'] === '' || $h['address'] === '' || $h['property'] === '') {
                return 'header: ' . json_encode($h);
            }
            return preg_match('/\d{1,2}:\d{2}.*[A-Za-z0-9+\-]{2,}$/', $h['issued']) === 1 ? true : 'issued has no time and zone: ' . $h['issued'];
        }));

        $this->t('templates: the standard letters are created once and are per hotel', fn () => $this->rolled(function () {
            $this->actAs('chainA.owner');
            $docs = app(DocumentService::class);
            $first = $docs->ensureDefaults();
            $second = $docs->ensureDefaults();
            if ($first < 4 || $second !== 0) {
                return 'added ' . $first . ' then ' . $second;
            }
            $this->actAs('palminn.owner');
            return \App\Models\DocTemplate::query()->count() === 0 ? true : 'another hotel sees these templates';
        }));

        $this->t('sync: an operation is applied once, a repeat is answered from the receipt, wrong or forbidden ones are refused', fn () => $this->rolled(function () {
            $owner = $this->actAs('chainA.owner');
            Auth::guard('web')->setUser($owner);
            try {
                $sync = app(SyncController::class);
                $id = (string) Str::uuid();
                $op = ['id' => $id, 'type' => 'record.create', 'register' => 'reminders', 'fields' => ['what' => 'Selftest call', 'due' => '2026-12-01', 'priority' => 'high']];
                $r1 = $sync->one($op);
                $r2 = $sync->one($op);
                $count = Record::query()->where('register', 'reminders')->where('title', 'Selftest call')->count();
                if ($r1['status'] !== 'ok' || $r2['status'] !== 'duplicate' || $count !== 1) {
                    return 'first ' . json_encode($r1) . ', repeat ' . json_encode($r2) . ', records ' . $count;
                }
                $bad = $sync->one(['id' => (string) Str::uuid(), 'type' => 'record.create', 'register' => 'reminders', 'fields' => ['what' => 'X', 'due' => 'not-a-date']]);
                if ($bad['status'] !== 'error') {
                    return 'an invalid date was accepted';
                }
                $sens = $sync->one(['id' => (string) Str::uuid(), 'type' => 'record.create', 'register' => 'address_book', 'fields' => ['full_name' => 'X']]);
                if ($sens['status'] !== 'error') {
                    return 'a register with sensitive fields was changed through the offline path';
                }
                $none = $sync->one(['id' => 'not-an-id', 'type' => 'record.create']);
                return $none['status'] === 'error' ? true : 'an operation without a valid id was accepted';
            } finally {
                Auth::guard('web')->forgetUser();
            }
        }));

        $this->t('permissions: the new screens exist and the front desk agent holds none of them', function () {
            $perm = app(PermissionService::class);
            $u = $this->user('isb.frontdesk');
            foreach (['audit_log' => 'view', 'sensitive_log' => 'view', 'approvals' => 'view', 'templates' => 'view'] as $s => $a) {
                if (!Screens::has($s, $a)) {
                    return 'screen ' . $s . ' is missing';
                }
                if ($perm->level($u, $s, $a) !== 'none') {
                    return 'front desk holds ' . $s . '.' . $a;
                }
            }
            return Screens::has('audit_log', 'approve') ? true : 'audit_log has no approve (verify) action';
        });
    }

    /* ------------------------------------------------------------------ */
    /* 22. Rooms & Rates (sub-phase 2.1)                                    */
    /* ------------------------------------------------------------------ */

    /** Signs in as a demo user with ONE property selected (the registers of Rooms & Rates belong to one property). */
    private function atProperty(string $code, string $propKey): User
    {
        $u = $this->user($code);
        $this->ctx()->initForUser($u, null, $this->id($propKey));
        app(RecordService::class)->flushCache();
        return $u;
    }

    /** Creates one record through the same service the forms use. */
    private function mk(string $register, array $input, User $by): Record
    {
        $svc = app(RecordService::class);
        $reg = Registers::get($register);
        $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $by);
        $svc->flushCache();
        return $rec;
    }

    /** A small hotel: room type Deluxe (base 100.00), three rooms (one out of order), plans, a season, a package. */
    private function roomsFixture(User $u): array
    {
        $deluxe = $this->mk('room_types', ['code' => 'DLX', 'name' => 'Deluxe', 'bed_type' => 'double', 'base_occupancy' => '2', 'max_adults' => '3', 'max_children' => '1', 'base_rate' => '100.00', 'extra_adult' => '20.00', 'extra_child' => '10.00', 'active' => '1'], $u);
        foreach ([['101', 'clean'], ['102', 'dirty'], ['103', 'out_of_order']] as [$n, $st]) {
            $this->mk('rooms', ['number' => $n, 'room_type' => (string) $deluxe->id, 'status' => $st], $u);
        }
        $bb = $this->mk('rate_plans', ['code' => 'BB', 'name' => 'Bed and breakfast', 'meal_plan' => 'bb', 'adjust_percent' => '10', 'refundable' => '1', 'min_stay' => '2', 'active' => '1'], $u);
        $season = $this->mk('seasons', ['name' => 'Summer', 'start' => '2030-06-01', 'end' => '2030-06-30', 'adjust_percent' => '50', 'priority' => '1'], $u);
        return ['type' => (string) $deluxe->id, 'plan' => (string) $bb->id, 'season' => $season];
    }

    private function cents(string $major): int
    {
        return Money::toMinor($major, app(RecordService::class)->currency());
    }

    private function groupRooms(): void
    {
        $this->group('22. Rooms & Rates: room types, rooms, plans, seasons, rates, packages, price check and inventory calendar (sub-phase 2.1)');

        $this->t('the seven Rooms & Rates sub-features have real screens', function () {
            foreach (['room_types', 'rooms', 'rate_plans', 'rates', 'seasons', 'packages', 'inventory_calendar'] as $k) {
                if (!isset(Modules::BUILT['rooms.' . $k])) {
                    return 'rooms.' . $k . ' is not wired';
                }
            }
            return true;
        });

        $this->t('Rooms & Rates registers all parse; the calendar settings register is hidden', function () {
            foreach (['room_types', 'rooms', 'rate_plans', 'seasons', 'rates', 'packages', 'inventory_overrides'] as $k) {
                Registers::get($k);
            }
            return !empty(Registers::all()['inventory_overrides']['internal']) ? true : 'inventory_overrides must be internal';
        });

        $this->t('money rule: 10% on 10005 minor units rounds half up to 11006 (exact decimal math)', function () {
            return $this->eq(RateService::percent(10005, '10'), 11006, 'percent') === true
                && $this->eq(RateService::percent(100, '-100'), 0, 'zero') === true ? true : 'rounding is wrong';
        });

        $this->t('weekend nights are Friday and Saturday', function () {
            // 2030-06-07 is a Friday, 2030-06-09 a Sunday
            return (RateService::isWeekend('2030-06-07') && RateService::isWeekend('2030-06-08') && !RateService::isWeekend('2030-06-09')) ? true : 'wrong weekend days';
        });

        $this->t('a room type needs a unique code, rooms need an existing room type, a number is unique per property', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $svc = app(RecordService::class);
            $r = $this->throws(fn () => $svc->validate(Registers::get('room_types'), ['code' => 'dlx', 'name' => 'Other', 'base_occupancy' => '1', 'max_adults' => '1', 'max_children' => '0', 'base_rate' => '10.00'], true), ValidationException::class);
            if ($r !== true) {
                return 'duplicate code (any letter case): ' . $r;
            }
            $r = $this->throws(fn () => $svc->validate(Registers::get('rooms'), ['number' => '999', 'room_type' => (string) Str::uuid(), 'status' => 'clean'], true), ValidationException::class);
            if ($r !== true) {
                return 'unknown room type: ' . $r;
            }
            $r = $this->throws(fn () => $svc->validate(Registers::get('rooms'), ['number' => '101', 'room_type' => $f['type'], 'status' => 'clean'], true), ValidationException::class);
            return $r === true ? true : 'duplicate room number: ' . $r;
        }));

        $this->t('rooms cannot be created while "all properties" is selected for a chain', fn () => $this->rolled(function () {
            $u = $this->actAs('chainA.owner');
            $this->ctx()->initForUser($u, null, null);
            $svc = app(RecordService::class);
            $reg = Registers::get('rooms');
            return $this->throws(fn () => $svc->save($reg, null, ['number' => '1', 'room_type' => (string) Str::uuid(), 'status' => 'clean'], $u), ValidationException::class);
        }));

        $this->t('a room type that rooms still use cannot be deleted', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $svc = app(RecordService::class);
            $rec = Record::query()->find($f['type']);
            $why = $svc->deleteBlock(Registers::get('room_types'), $rec);
            return ($why !== null && stripos($why, 'room') !== false) ? true : 'delete was not blocked: ' . var_export($why, true);
        }));

        $this->t('rate: base rate, season and plan combine (100.00 +50% season +10% plan = 165.00)', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $rs = app(RateService::class);
            $plain = $rs->nightRate($f['type'], null, '2030-05-15')['amount'];
            $season = $rs->nightRate($f['type'], null, '2030-06-12')['amount'];
            $both = $rs->nightRate($f['type'], $f['plan'], '2030-06-12')['amount'];
            if ($plain !== $this->cents('100.00')) {
                return 'base: ' . $plain;
            }
            if ($season !== $this->cents('150.00')) {
                return 'season: ' . $season;
            }
            return $this->eq($both, $this->cents('165.00'), 'season + plan');
        }));

        $this->t('rate: an explicit rate row beats the season; weekend rate on Friday and Saturday; later start wins', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->mk('rates', ['room_type' => $f['type'], 'start' => '2030-06-01', 'end' => '2030-06-30', 'rate' => '200.00', 'weekend_rate' => '250.00'], $u);
            $this->mk('rates', ['room_type' => $f['type'], 'start' => '2030-06-10', 'end' => '2030-06-14', 'rate' => '300.00'], $u);
            $rs = app(RateService::class);
            $a = $rs->nightRate($f['type'], null, '2030-06-04')['amount'];   // Tuesday
            $b = $rs->nightRate($f['type'], null, '2030-06-07')['amount'];   // Friday
            $c = $rs->nightRate($f['type'], null, '2030-06-12')['amount'];   // inside the later row
            $d = $rs->nightRate($f['type'], $f['plan'], '2030-06-04')['amount']; // row for every plan, moved by the plan (+10%)
            foreach ([[$a, '200.00', 'weekday'], [$b, '250.00', 'weekend'], [$c, '300.00', 'later row'], [$d, '220.00', 'with plan']] as [$got, $want, $what]) {
                if ($got !== $this->cents($want)) {
                    return $what . ': expected ' . $want . ' got ' . $got;
                }
            }
            return true;
        }));

        $this->t('a rate row for one plan is used as it is, and wins over a row for every plan', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->mk('rates', ['room_type' => $f['type'], 'start' => '2030-09-01', 'end' => '2030-09-30', 'rate' => '200.00'], $u);
            $this->mk('rates', ['room_type' => $f['type'], 'rate_plan' => $f['plan'], 'start' => '2030-09-01', 'end' => '2030-09-30', 'rate' => '180.00'], $u);
            $rs = app(RateService::class);
            return $this->eq($rs->nightRate($f['type'], $f['plan'], '2030-09-05')['amount'], $this->cents('180.00'), 'plan row')
                ?: true;
        }));

        $this->t('quote: 3 nights, 3 adults and 1 child add the extra-person charges', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $q = app(RateService::class)->quote(['room_type' => $f['type'], 'check_in' => '2030-05-10', 'check_out' => '2030-05-13', 'adults' => 3, 'children' => 1]);
            if ($q['errors']) {
                return 'errors: ' . implode(' | ', $q['errors']);
            }
            // rooms 3 x 100.00, extras (1 extra adult 20.00 + 1 child 10.00) x 3 nights = 90.00
            if ($q['room_total'] !== $this->cents('300.00') || $q['extra_total'] !== $this->cents('90.00')) {
                return 'room ' . $q['room_total'] . ' extra ' . $q['extra_total'];
            }
            return $this->eq($q['total'], $this->cents('390.00'), 'total');
        }));

        $this->t('quote refuses: bad dates, too many guests, a plan minimum stay', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $rs = app(RateService::class);
            $base = ['room_type' => $f['type'], 'check_in' => '2030-05-10', 'check_out' => '2030-05-12', 'adults' => 2, 'children' => 0];
            if (!$rs->quote(['check_out' => '2030-05-10'] + $base)['errors']) {
                return 'check-out equal to check-in was accepted';
            }
            if (!$rs->quote(['adults' => 4] + $base)['errors']) {
                return '4 adults accepted for a room of at most 3';
            }
            if (!$rs->quote(['adults' => 3, 'children' => 2] + $base)['errors']) {
                return '5 people accepted for a room of at most 4';
            }
            if (!$rs->quote(['rate_plan' => $f['plan'], 'check_out' => '2030-05-11'] + $base)['errors']) {
                return 'one night accepted for a plan with a 2-night minimum';
            }
            return $rs->quote(['rate_plan' => $f['plan']] + $base)['errors'] ? 'two nights refused for the plan' : true;
        }));

        $this->t('quote with a package: per night, per stay and per person per night', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $mk = fn ($code, $mode, $price) => (string) $this->mk('packages', ['code' => $code, 'name' => $code, 'price_mode' => $mode, 'price' => $price, 'start' => '2030-05-01', 'end' => '2030-05-31', 'active' => '1'], $u)->id;
            $n = $mk('PN', 'per_night', '5.00');
            $s = $mk('PS', 'per_stay', '30.00');
            $p = $mk('PP', 'per_person_night', '4.00');
            $rs = app(RateService::class);
            $in = ['room_type' => $f['type'], 'check_in' => '2030-05-10', 'check_out' => '2030-05-12', 'adults' => 2, 'children' => 1];
            foreach ([[$n, '10.00'], [$s, '30.00'], [$p, '24.00']] as [$pk, $want]) {
                $q = $rs->quote(['package' => $pk] + $in);
                if ($q['errors'] || $q['package_total'] !== $this->cents($want)) {
                    return 'package total ' . $q['package_total'] . ' (wanted ' . $want . ') ' . implode('|', $q['errors']);
                }
            }
            $q = $rs->quote(['package' => $n, 'check_in' => '2030-06-10', 'check_out' => '2030-06-12'] + $in);
            return $q['errors'] ? true : 'a package outside its dates was accepted';
        }));

        $this->t('calendar: totals ignore out-of-order rooms; stop sell, limit and open work; stop-sold nights refuse a quote', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $inv = app(InventoryService::class);
            $rates = app(RateService::class);
            $g = $inv->grid('2030-05-10', 3, null, $rates);
            if (($g['rows'][$f['type']]['cells']['2030-05-10']['available'] ?? null) !== 2) {
                return 'expected 2 free rooms (3 rooms, 1 out of order)';
            }
            $inv->apply($f['type'], '2030-05-11', '2030-05-11', 'stop', null, $u);
            $inv->apply($f['type'], '2030-05-12', '2030-05-12', 'limit', 1, $u);
            $g = $inv->grid('2030-05-10', 3, null, app(RateService::class));
            $c = $g['rows'][$f['type']]['cells'];
            if ($c['2030-05-11']['available'] !== 0 || !$c['2030-05-11']['stop'] || $c['2030-05-12']['available'] !== 1) {
                return 'stop or limit not shown: ' . json_encode($c);
            }
            $q = app(RateService::class)->quote(['room_type' => $f['type'], 'check_in' => '2030-05-10', 'check_out' => '2030-05-12', 'adults' => 1, 'children' => 0]);
            if (!$q['errors']) {
                return 'a stay over a stop-sold night was priced';
            }
            $inv->apply($f['type'], '2030-05-10', '2030-05-12', 'open', null, $u);
            $g = app(InventoryService::class)->grid('2030-05-10', 3, null, app(RateService::class));
            return ($g['rows'][$f['type']]['cells']['2030-05-11']['available'] === 2 && Record::query()->where('register', 'inventory_overrides')->count() === 0) ? true : 'open did not clear the settings';
        }));

        $this->t('calendar: a change is limited to 120 days, and a wrong order of dates is refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $inv = app(InventoryService::class);
            $a = $this->throws(fn () => $inv->apply($f['type'], '2030-01-01', '2030-12-31', 'stop', null, $u), InvalidArgumentException::class);
            if ($a !== true) {
                return '120-day limit: ' . $a;
            }
            return $this->throws(fn () => $inv->apply($f['type'], '2030-05-10', '2030-05-01', 'stop', null, $u), InvalidArgumentException::class);
        }));

        $this->t('isolation: another hotel sees none of these room types, rooms or rates', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $this->ctx()->reset();
            $this->actAs('palminn.owner');
            app(RecordService::class)->flushCache();
            $n = Record::query()->whereIn('register', ['room_types', 'rooms', 'rate_plans', 'seasons'])->count();
            return $n === 0 ? true : 'the other hotel sees ' . $n . ' records';
        }));

        $this->t('import: a room is matched to its room type by name', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $svc = app(RecordService::class);
            $res = $svc->import(Registers::get('rooms'), [['number' => '201', 'room_type' => 'Deluxe', 'status' => 'clean'], ['number' => '202', 'room_type' => 'No such type', 'status' => 'clean']], $u);
            $made = Record::query()->where('register', 'rooms')->where('data->number', '201')->count();
            return ($made === 1) ? true : 'imported ' . $made . ' of the good row; result ' . json_encode($res);
        }));

        $this->ctx()->reset();
    }

    private function groupHttpRooms(): void
    {
        $this->group('23. Pages of sub-phase 2.1 (real requests, nothing is kept)');

        $this->page('Room Types list opens for the chain owner', '/r/room_types', 'chainA.owner', [200], ['Room Types']);
        $this->page('Rooms list opens and offers the inventory calendar', '/r/rooms', 'chainA.owner', [200], ['Inventory calendar']);
        $this->page('Rate Plans, Seasons, Rates and Packages open', '/r/rate_plans', 'chainA.owner', [200], ['Rate Plans']);
        $this->page('Seasons list opens', '/r/seasons', 'chainA.owner', [200], ['Seasons']);
        $this->page('Rates list opens and offers the price check', '/r/rates', 'chainA.owner', [200], ['Price check']);
        $this->page('Packages list opens', '/r/packages', 'chainA.owner', [200], ['Packages']);
        $this->page('add room type form opens', '/r/room_types/new', 'chainA.owner', [200], ['Base rate per night']);
        $this->page('the hidden calendar settings register has no page (404, or 405 because only the form post route matches)', '/r/inventory_overrides', 'chainA.owner', [404, 405]);
        $this->page('the hidden calendar settings register has no form either', '/r/inventory_overrides/new', 'chainA.owner', [404]);
        $this->page('Room Types is closed for the front desk agent', '/r/room_types', 'isb.frontdesk', [403]);
        $this->page('inventory calendar says to choose a property when the chain owner sees all', '/rooms/calendar', 'chainA.owner', [200], ['Choose one property']);
        $this->page('inventory calendar opens for a single-property manager', '/rooms/calendar', 'isb.gm', [200], ['Inventory calendar']);
        $this->page('inventory calendar is closed for the front desk agent', '/rooms/calendar', 'isb.frontdesk', [403]);
        $this->page('price check opens', '/rooms/quote', 'chainA.owner', [200], ['Price check', 'Work out the price']);
        $this->page('price check is closed for the front desk agent', '/rooms/quote', 'isb.frontdesk', [403]);
        $this->page('Rooms & Rates tile entries go to the real screens', '/m/rooms/room_types', 'chainA.owner', [302], [], [], '/r/room_types');
        $this->page('Rooms & Rates dashboard shows real counts', '/m/rooms', 'chainA.owner', [200], ['Room types']);
    }

    /* ------------------------------------------------------------------ */
    /* 24. Reservations (sub-phase 2.2)                                     */
    /* ------------------------------------------------------------------ */

    /** One reservation made through the same validation and save code as the form. */
    private function res(User $u, string $type, array $over = []): Record
    {
        return $this->mk('reservations', $over + ['guest_name' => 'Test Guest', 'room_type' => $type, 'check_in' => '2030-05-10', 'check_out' => '2030-05-12', 'adults' => '2', 'children' => '0', 'source' => 'direct'], $u);
    }

    private function avail(string $type, string $from = '2030-05-10', int $days = 2): array
    {
        $dates = InventoryService::dates($from, $days);
        return app(InventoryService::class)->availability($type, $dates);
    }

    private function groupReservations(): void
    {
        $this->group('24. Reservations: booking, availability, group blocks, cancellations, no-shows, waitlist and booking engine (sub-phase 2.2)');

        $this->t('the six Reservations features have real screens, and the hooks of the registers exist', function () {
            foreach (['reservations', 'group_blocks', 'waitlist', 'booking_engine_settings', 'online_bookings', 'cancellations_no_shows'] as $k) {
                if (!isset(Modules::BUILT['reservations.' . $k])) {
                    return 'reservations.' . $k . ' is not wired';
                }
            }
            foreach (['reservations', 'group_blocks'] as $k) {
                $reg = Registers::get($k);
                [$class, $method] = explode('@', $reg['check']);
                if (!method_exists($class, $method)) {
                    return $class . '@' . $method . ' is missing';
                }
            }
            return true;
        });

        $this->t('hidden fields (number, status, total) are not on the form rules and cannot be imported', function () {
            $rules = FormSpec::rules(Registers::get('reservations')['parsed']);
            foreach (['number', 'status', 'total', 'cancel_fee'] as $n) {
                if (isset($rules[$n])) {
                    return $n . ' can be sent from a form';
                }
            }
            return count(FormSpec::labels(Registers::get('reservations')['parsed'])) === 17 ? true : 'unexpected number of import columns (wanted 17): ' . count(FormSpec::labels(Registers::get('reservations')['parsed']));
        });

        $this->t('a reservation gets a number, is confirmed and priced (2 nights x 100.00); status and total cannot be forced from the form', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['status' => 'cancelled', 'total' => '1.00']);
            $d = (array) $r->data;
            if (!preg_match('/^R\d{6}$/', (string) ($d['number'] ?? ''))) {
                return 'number: ' . var_export($d['number'] ?? null, true);
            }
            if (($d['status'] ?? '') !== 'confirmed') {
                return 'status ' . var_export($d['status'] ?? null, true);
            }
            if (strpos((string) $r->title, $d['number']) === false || strpos((string) $r->title, 'Test Guest') === false) {
                return 'title: ' . $r->title;
            }
            return $this->eq($d['total'] ?? null, $this->cents('200.00'), 'total');
        }));

        $this->t('a second reservation gets the next number', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $a = $this->res($u, $f['type']);
            $b = $this->res($u, $f['type'], ['check_in' => '2030-07-01', 'check_out' => '2030-07-02']);
            return ((int) substr($b->data['number'], 1)) === ((int) substr($a->data['number'], 1)) + 1 ? true : $a->data['number'] . ' then ' . $b->data['number'];
        }));

        $this->t('rooms run out: 2 sellable rooms take 2 bookings (a tentative one holds a room), the third is refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $a = $this->res($u, $f['type'], ['tentative' => '1']);
            if (($a->data['status'] ?? '') !== 'tentative') {
                return 'tentative box did not make a tentative booking';
            }
            $this->res($u, $f['type']);
            $av = $this->avail($f['type']);
            if ($av['2030-05-10']['available'] !== 0 || $av['2030-05-10']['booked'] !== 2) {
                return 'availability: ' . json_encode($av);
            }
            return $this->throws(fn () => $this->res($u, $f['type']), ValidationException::class);
        }));

        $this->t('a stay that only overlaps one full night is refused; the night after check-out is free', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->res($u, $f['type']);
            $this->res($u, $f['type']);
            $over = $this->throws(fn () => $this->res($u, $f['type'], ['check_in' => '2030-05-11', 'check_out' => '2030-05-13']), ValidationException::class);
            if ($over !== true) {
                return 'overlap: ' . $over;
            }
            $this->res($u, $f['type'], ['check_in' => '2030-05-12', 'check_out' => '2030-05-13']);   // starts on the check-out day: free
            return true;
        }));

        $this->t('a cancelled reservation gives its room back; the calendar shows booked rooms', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $a = $this->res($u, $f['type']);
            $this->res($u, $f['type']);
            $g = app(InventoryService::class)->grid('2030-05-10', 2, null, app(RateService::class));
            if (($g['rows'][$f['type']]['cells']['2030-05-10']['booked'] ?? null) !== 2) {
                return 'calendar does not show 2 booked rooms';
            }
            app(ReservationService::class)->cancel($a, 'Guest changed plans');
            $av = $this->avail($f['type']);
            if ($av['2030-05-10']['available'] !== 1) {
                return 'no room came back: ' . json_encode($av);
            }
            $this->res($u, $f['type']);
            return true;
        }));

        $this->t('refused: a start in the past, too many guests, a closed (stop-sold) night, a plan minimum stay', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            foreach ([
                'past' => ['check_in' => '2020-01-01', 'check_out' => '2020-01-03'],
                'guests' => ['adults' => '4'],
                'plan minimum' => ['rate_plan' => $f['plan'], 'check_out' => '2030-05-11'],
                'dates reversed' => ['check_in' => '2030-05-12', 'check_out' => '2030-05-10'],
            ] as $what => $over) {
                $r = $this->throws(fn () => $this->res($u, $f['type'], $over), ValidationException::class);
                if ($r !== true) {
                    return $what . ': ' . $r;
                }
            }
            app(InventoryService::class)->apply($f['type'], '2030-05-11', '2030-05-11', 'stop', null, $u);
            $r = $this->throws(fn () => $this->res($u, $f['type']), ValidationException::class);
            return $r === true ? true : 'stop sell: ' . $r;
        }));

        $this->t('a guest who changes only the notes keeps the room even when the hotel is full', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $a = $this->res($u, $f['type']);
            $this->res($u, $f['type']);
            $svc = app(RecordService::class);
            $reg = Registers::get('reservations');
            $input = ['guest_name' => 'Test Guest', 'room_type' => $f['type'], 'check_in' => '2030-05-10', 'check_out' => '2030-05-12', 'adults' => '2', 'children' => '0', 'source' => 'direct', 'notes' => 'late arrival'];
            $svc->save($reg, $a, $svc->validate($reg, $input, false, $a), $u);
            $a->refresh();
            if (($a->data['notes'] ?? '') !== 'late arrival') {
                return 'notes not saved';
            }
            return $this->eq($a->data['total'] ?? null, $this->cents('200.00'), 'the price must not change');
        }));

        $this->t('cancel needs a reason; a tentative booking costs nothing; a non-refundable confirmed booking costs the first night', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $nr = $this->mk('rate_plans', ['code' => 'NR', 'name' => 'Non refundable', 'meal_plan' => 'room_only', 'adjust_percent' => '0', 'refundable' => '0', 'active' => '1'], $u);
            $rs = app(ReservationService::class);
            $a = $this->res($u, $f['type'], ['rate_plan' => (string) $nr->id]);
            $why = $this->throws(fn () => $rs->cancel($a, '  '), InvalidArgumentException::class);
            if ($why !== true) {
                return 'blank reason: ' . $why;
            }
            $fee = $rs->cancel($a, 'Changed plans');
            if ($fee !== $this->cents('100.00')) {
                return 'non-refundable fee ' . $fee;
            }
            $a->refresh();
            if (($a->data['status'] ?? '') !== 'cancelled' || ($a->data['cancel_reason'] ?? '') !== 'Changed plans' || empty($a->data['cancelled_on'])) {
                return 'cancel fields not stored: ' . json_encode($a->data);
            }
            $t = $this->res($u, $f['type'], ['tentative' => '1']);
            if ($rs->cancel($t, 'Not needed') !== 0) {
                return 'a tentative booking must cost nothing';
            }
            $c = $this->res($u, $f['type'], ['rate_plan' => $f['plan'], 'check_out' => '2030-05-13']);   // refundable plan, far in the future
            return $this->eq($rs->cancel($c, 'Illness'), 0, 'refundable plan, early cancellation');
        }));

        $this->t('a cancelled booking cannot be changed, cancelled twice, or marked no-show; it can be reinstated only when a room is free', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $rs = app(ReservationService::class);
            $a = $this->res($u, $f['type']);
            $rs->cancel($a, 'Test');
            $a->refresh();
            $svc = app(RecordService::class);
            $reg = Registers::get('reservations');
            $input = ['guest_name' => 'Test Guest', 'room_type' => $f['type'], 'check_in' => '2030-05-10', 'check_out' => '2030-05-12', 'adults' => '2'];
            foreach ([
                'edit' => [fn () => $svc->validate($reg, $input, false, $a), ValidationException::class],
                'cancel twice' => [fn () => $rs->cancel($a, 'Again'), InvalidArgumentException::class],
                'no-show' => [fn () => $rs->noShow($a), InvalidArgumentException::class],
            ] as $what => [$fn, $class]) {
                $r = $this->throws($fn, $class);
                if ($r !== true) {
                    return $what . ': ' . $r;
                }
            }
            $b = $this->res($u, $f['type']);
            $c = $this->res($u, $f['type']);
            $r = $this->throws(fn () => $rs->reinstate($a), ValidationException::class);
            if ($r !== true) {
                return 'reinstate in a full hotel: ' . $r;
            }
            $rs->cancel($c, 'Free a room');
            $rs->reinstate($a);
            $a->refresh();
            return (($a->data['status'] ?? '') === 'confirmed' && empty($a->data['cancel_reason'])) ? true : 'reinstate did not clear the cancellation: ' . json_encode($a->data);
        }));

        $this->t('a no-show cannot be recorded before the arrival date, and a no-show of a non-refundable booking costs the first night', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $rs = app(ReservationService::class);
            $a = $this->res($u, $f['type']);
            $early = $this->throws(fn () => $rs->noShow($a), InvalidArgumentException::class);
            if ($early !== true) {
                return 'future arrival: ' . $early;
            }
            // move the arrival into the past directly (a form refuses it), to test the rule itself
            $a->fill(['data' => array_merge((array) $a->data, ['check_in' => '2020-01-01', 'check_out' => '2020-01-03'])])->save();
            $fee = $rs->noShow($a);
            return ($fee === $this->cents('100.00') && ($a->fresh()->data['status'] ?? '') === 'no_show') ? true : 'fee ' . $fee;
        }));

        $this->t('group block: it holds rooms; ordinary bookings cannot use them; block bookings use them once and get the group rate', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $block = $this->mk('group_blocks', ['name' => 'Wedding party', 'room_type' => $f['type'], 'rooms' => '2', 'start' => '2030-05-10', 'end' => '2030-05-11', 'status' => 'definite', 'rate' => '80.00'], $u);
            $av = $this->avail($f['type']);
            if ($av['2030-05-10']['available'] !== 0) {
                return 'the block does not hold the rooms: ' . json_encode($av);
            }
            $r = $this->throws(fn () => $this->res($u, $f['type']), ValidationException::class);
            if ($r !== true) {
                return 'ordinary booking in a held block: ' . $r;
            }
            $a = $this->res($u, $f['type'], ['group_block' => (string) $block->id]);
            $this->res($u, $f['type'], ['group_block' => (string) $block->id]);
            $av = $this->avail($f['type']);
            if ($av['2030-05-10']['booked'] !== 2) {
                return 'rooms must be counted once (2), got ' . $av['2030-05-10']['booked'];
            }
            if (($a->data['total'] ?? null) !== $this->cents('160.00')) {
                return 'group rate: ' . var_export($a->data['total'] ?? null, true);
            }
            $r = $this->throws(fn () => $this->res($u, $f['type'], ['group_block' => (string) $block->id]), ValidationException::class);
            if ($r !== true) {
                return 'a third booking in a block of 2: ' . $r;
            }
            $why = app(RecordService::class)->deleteBlock(Registers::get('group_blocks'), $block);
            return ($why !== null && stripos($why, 'reservations') !== false) ? true : 'a block with bookings can be deleted';
        }));

        $this->t('group block: more rooms than are free is refused; after the release date only the picked-up rooms are held', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->throws(fn () => $this->mk('group_blocks', ['name' => 'Too big', 'room_type' => $f['type'], 'rooms' => '3', 'start' => '2030-05-10', 'end' => '2030-05-11', 'status' => 'definite'], $u), ValidationException::class);
            if ($r !== true) {
                return 'block of 3 with 2 rooms in the hotel: ' . $r;
            }
            $this->mk('group_blocks', ['name' => 'Expired hold', 'room_type' => $f['type'], 'rooms' => '2', 'start' => '2030-05-10', 'end' => '2030-05-11', 'cutoff' => '2020-01-01', 'status' => 'definite'], $u);
            $av = $this->avail($f['type']);
            return $av['2030-05-10']['available'] === 2 ? true : 'the released rooms are still held: ' . json_encode($av);
        }));

        $this->t('booking engine: online bookings follow the minimum nights and the booking window', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->mk('booking_engine', ['enabled' => '1', 'min_nights' => '3', 'max_nights' => '5', 'window_days' => '30'], $u);
            $a = $this->throws(fn () => $this->res($u, $f['type'], ['source' => 'online']), ValidationException::class);
            if ($a !== true) {
                return 'online 2 nights with a minimum of 3: ' . $a;
            }
            $b = $this->throws(fn () => $this->res($u, $f['type'], ['source' => 'online', 'check_out' => '2030-05-13']), ValidationException::class);
            if ($b !== true) {
                return 'online booking 2030 with a 30-day window: ' . $b;
            }
            $this->res($u, $f['type']);   // a staff booking (source direct) is not limited by the online settings
            return true;
        }));

        $this->t('waitlist: an entry is stored per property and its room type cannot be deleted while it waits', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $w = $this->mk('waitlist', ['guest_name' => 'Waiting Wendy', 'room_type' => $f['type'], 'check_in' => '2030-05-10', 'check_out' => '2030-05-12', 'adults' => '2', 'status' => 'waiting'], $u);
            $why = app(RecordService::class)->deleteBlock(Registers::get('room_types'), Record::query()->find($f['type']));
            return ($w->property_id !== null && $why !== null) ? true : 'property ' . var_export($w->property_id, true);
        }));

        $this->t('isolation: another hotel sees none of these reservations, blocks or waiting-list entries', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->res($u, $f['type']);
            $this->mk('group_blocks', ['name' => 'G', 'room_type' => $f['type'], 'rooms' => '1', 'start' => '2030-08-01', 'end' => '2030-08-02', 'status' => 'tentative'], $u);
            $this->ctx()->reset();
            $this->actAs('palminn.owner');
            $n = Record::query()->whereIn('register', ['reservations', 'group_blocks', 'waitlist', 'booking_engine'])->count();
            return $n === 0 ? true : 'the other hotel sees ' . $n . ' records';
        }));

        $this->t('another property of the same chain does not use these rooms', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->res($u, $f['type']);
            $this->res($u, $f['type']);
            $this->ctx()->initForUser($u, null, $this->id('lhr'));
            app(RecordService::class)->flushCache();
            $av = app(InventoryService::class)->forProperty($this->id('lhr'))->availability($f['type'], ['2030-05-10']);
            return ($av['2030-05-10']['booked'] === 0 && $av['2030-05-10']['sellable'] === 0) ? true : 'Lahore sees ' . json_encode($av);
        }));

        $this->ctx()->reset();
    }

    private function groupHttpReservations(): void
    {
        $this->group('25. Pages of sub-phase 2.2 (real requests, nothing is kept)');

        $this->page('Reservations list opens for the chain owner', '/r/reservations', 'chainA.owner', [200], ['Reservations', 'Cancellations']);
        $this->page('new reservation form: guest, dates and no computed fields', '/r/reservations/new', 'chainA.owner', [200], ['Guest name', 'Check-in date', 'Tentative'], ['Total price', 'Reservation number']);
        $this->page('a link can fill the new reservation form', '/r/reservations/new?f[guest_name]=Ann+Lee&f[adults]=2', 'chainA.owner', [200], ['Ann Lee']);
        $this->page('Group Blocks, Waitlist lists open', '/r/group_blocks', 'chainA.owner', [200], ['Group Blocks']);
        $this->page('Waitlist list offers the match page', '/r/waitlist', 'chainA.owner', [200], ['Match with free rooms']);
        $this->page('cancellations page opens', '/reservations/cancellations', 'chainA.owner', [200], ['Cancellation fees']);
        $this->page('online bookings page opens', '/reservations/online', 'chainA.owner', [200], ['Online bookings']);
        $this->page('booking engine settings ask for one property when the chain owner sees all', '/reservations/booking-engine', 'chainA.owner', [200], ['Choose one property']);
        $this->page('booking engine settings open for a single-property manager', '/reservations/booking-engine', 'isb.gm', [200], ['Booking engine settings', 'Accept online bookings']);
        $this->page('waitlist match asks for one property when the chain owner sees all', '/reservations/waitlist-match', 'chainA.owner', [200], ['Choose one property']);
        $this->page('the hidden booking engine register has no list page', '/r/booking_engine', 'chainA.owner', [404, 405]);
        $this->page('the front desk agent works with reservations', '/r/reservations', 'isb.frontdesk', [200], ['Reservations']);
        $this->page('the front desk agent may open the group blocks list', '/r/group_blocks', 'isb.frontdesk', [200]);
        $this->page('the front desk agent still has no Rooms & Rates', '/r/room_types', 'isb.frontdesk', [403]);
        $this->page('Reservations tile entries go to the real screens', '/m/reservations/reservations', 'chainA.owner', [302], [], [], '/r/reservations');
        $this->page('Booking Engine Settings tile entry goes to its page', '/m/reservations/booking_engine_settings', 'chainA.owner', [302], [], [], '/reservations/booking-engine');
        $this->page('Reservations dashboard shows real counts', '/m/reservations', 'chainA.owner', [200], ['Active reservations', 'Waiting list']);

        $this->t('a reservation and a waiting-list entry show up on their pages (single-property manager)', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['guest_name' => 'Pageview Person']);
            $this->mk('waitlist', ['guest_name' => 'Waiting Wendy', 'room_type' => $f['type'], 'check_in' => '2030-06-20', 'check_out' => '2030-06-22', 'adults' => '2', 'status' => 'waiting'], $u);
            [$s1, $b1, , $e1] = $this->http('/r/reservations', 'isb.gm');
            if ($s1 !== 200 || strpos($b1, $r->data['number']) === false) {
                return 'list: status ' . $s1 . ($e1 ? ': ' . $e1 : '');
            }
            [$s3, $b3, , $e3] = $this->http('/r/reservations/' . $r->id, 'isb.gm');
            if ($s3 !== 200 || strpos($b3, 'Cancel the reservation') === false) {
                return 'record page: status ' . $s3 . ($e3 ? ': ' . $e3 : '');
            }
            [$s4, $b4, , $e4] = $this->http('/reservations/waitlist-match', 'isb.gm');
            return ($s4 === 200 && strpos($b4, 'Waiting Wendy') !== false && strpos($b4, 'Make a reservation') !== false) ? true : 'match page: status ' . $s4 . ($e4 ? ': ' . $e4 : '');
        }));
    }

    /* ------------------------------------------------------------------ */
    /* 26. Guests & CRM (sub-phase 2.3)                                     */
    /* ------------------------------------------------------------------ */

    private function guest(User $u, array $over = []): Record
    {
        return $this->mk('guests', $over + ['full_name' => 'Ann Lee', 'email' => 'ann.lee@example.com', 'phone' => '+92 300 1234567'], $u);
    }

    private function groupGuests(): void
    {
        $this->group('26. Guests & CRM: guest register, corporate accounts, agents, blacklist, preferences, consents, reviews and loyalty (sub-phase 2.3)');

        $this->t('the eight Guests & CRM features have real screens, and the hooks exist', function () {
            foreach (['guest_register', 'corporate_accounts', 'agents', 'blacklist_vip', 'preferences', 'consents', 'feedback_reviews', 'loyalty'] as $k) {
                if (!isset(Modules::BUILT['guests.' . $k])) {
                    return 'guests.' . $k . ' is not wired';
                }
            }
            foreach (['guests' => 'prepare', 'loyalty' => 'check'] as $reg => $hook) {
                [$class, $method] = explode('@', Registers::get($reg)[$hook]);
                if (!method_exists($class, $method)) {
                    return $class . '@' . $method . ' is missing';
                }
            }
            return Registers::get('guests')['has_sensitive'] && !Registers::get('guests')['offline'] ? true : 'the guest register must have a sensitive field and never work offline';
        });

        $this->t('a guest starts as "normal"; the status cannot be forced from the form; the e-mail address is unique (any letter case)', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $g = $this->guest($u, ['guest_status' => 'vip', 'flag_reason' => 'x']);
            if (($g->data['guest_status'] ?? '') !== 'normal') {
                return 'status ' . var_export($g->data['guest_status'] ?? null, true);
            }
            return $this->throws(fn () => $this->guest($u, ['full_name' => 'Other', 'email' => 'ANN.LEE@example.com']), ValidationException::class);
        }));

        $this->t('the ID number is stored encrypted, masked for the front desk agent and clear for the owner', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $g = $this->guest($u, ['id_number' => 'ZX9876543', 'id_type' => 'passport']);
            $svc = app(RecordService::class);
            if (isset($g->data['id_number']) || ($svc->decrypt($g)['id_number'] ?? null) !== 'ZX9876543') {
                return 'the ID number is not kept in the encrypted part only';
            }
            $log = [];
            $reg = Registers::get('guests');
            $fd = $svc->present($reg, $g, $this->user('isb.frontdesk'), 'view', $log);
            $ow = $svc->present($reg, $g, $u, 'view', $log);
            if ($fd['id_number'] !== FormSpec::mask('ZX9876543') || $fd['id_number'] === 'ZX9876543') {
                return 'front desk sees ' . $fd['id_number'];
            }
            return $ow['id_number'] === 'ZX9876543' ? true : 'owner sees ' . $ow['id_number'];
        }));

        $this->t('status: VIP needs no reason; a blacklist needs one; clearing removes the reason', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $g = $this->guest($u);
            $gs = app(GuestService::class);
            $gs->setStatus($g, 'vip', null, $u);
            if (($g->fresh()->data['guest_status'] ?? '') !== 'vip') {
                return 'not VIP';
            }
            $r = $this->throws(fn () => $gs->setStatus($g, 'blacklisted', ' ', $u), InvalidArgumentException::class);
            if ($r !== true) {
                return 'blacklist without a reason: ' . $r;
            }
            $gs->setStatus($g, 'blacklisted', 'Damaged the room', $u);
            $d = (array) $g->fresh()->data;
            if (($d['flag_reason'] ?? '') !== 'Damaged the room' || empty($d['flagged_on'])) {
                return 'reason not kept';
            }
            $gs->setStatus($g, 'normal', null, $u);
            $d = (array) $g->fresh()->data;
            return (($d['guest_status'] ?? '') === 'normal' && empty($d['flag_reason'])) ? true : 'not cleared: ' . json_encode($d);
        }));

        $this->t('a blacklisted guest gets no reservation (by profile or by e-mail); after the blacklist is lifted the booking works', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $g = $this->guest($u);
            app(GuestService::class)->setStatus($g, 'blacklisted', 'Unpaid bill', $u);
            $a = $this->throws(fn () => $this->res($u, $f['type'], ['guest' => (string) $g->id]), ValidationException::class);
            if ($a !== true) {
                return 'by profile: ' . $a;
            }
            $b = $this->throws(fn () => $this->res($u, $f['type'], ['email' => 'Ann.Lee@Example.com']), ValidationException::class);
            if ($b !== true) {
                return 'by e-mail: ' . $b;
            }
            app(GuestService::class)->setStatus($g, 'normal', null, $u);
            $this->res($u, $f['type'], ['guest' => (string) $g->id]);
            return true;
        }));

        $this->t('corporate account: the agreed discount lowers the room rate (2 nights x 100.00 less 10% = 180.00); an inactive account is refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->mk('corporate_accounts', ['code' => 'ACME', 'name' => 'Acme Ltd', 'discount_percent' => '10', 'credit_limit' => '5000.00', 'active' => '1'], $u);
            $r = $this->res($u, $f['type'], ['corporate' => (string) $c->id]);
            if (($r->data['total'] ?? null) !== $this->cents('180.00')) {
                return 'total ' . var_export($r->data['total'] ?? null, true);
            }
            $off = $this->mk('corporate_accounts', ['code' => 'OLD', 'name' => 'Old Ltd', 'discount_percent' => '5', 'active' => '0'], $u);
            return $this->throws(fn () => $this->res($u, $f['type'], ['corporate' => (string) $off->id, 'check_in' => '2030-08-01', 'check_out' => '2030-08-02']), ValidationException::class);
        }));

        $this->t('agent: the commission is a percentage of the total (10% of 200.00 = 20.00); an inactive agent is refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $a = $this->mk('agents', ['code' => 'TRV', 'name' => 'Travel Co', 'agent_type' => 'travel_agent', 'commission_percent' => '10', 'active' => '1'], $u);
            $r = $this->res($u, $f['type'], ['agent' => (string) $a->id]);
            if (($r->data['commission'] ?? null) !== $this->cents('20.00')) {
                return 'commission ' . var_export($r->data['commission'] ?? null, true);
            }
            $plain = $this->res($u, $f['type'], ['check_in' => '2030-08-01', 'check_out' => '2030-08-02']);
            if (($plain->data['commission'] ?? null) !== 0) {
                return 'a booking without an agent must have 0 commission';
            }
            $off = $this->mk('agents', ['code' => 'OLD', 'name' => 'Old Agent', 'agent_type' => 'other', 'commission_percent' => '5', 'active' => '0'], $u);
            return $this->throws(fn () => $this->res($u, $f['type'], ['agent' => (string) $off->id, 'check_in' => '2030-09-01', 'check_out' => '2030-09-02']), ValidationException::class);
        }));

        $this->t('delete guards: a guest, corporate account or agent that other records use cannot be deleted', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $g = $this->guest($u);
            $c = $this->mk('corporate_accounts', ['code' => 'ACME', 'name' => 'Acme Ltd', 'active' => '1'], $u);
            $a = $this->mk('agents', ['code' => 'TRV', 'name' => 'Travel Co', 'agent_type' => 'travel_agent', 'active' => '1'], $u);
            $this->res($u, $f['type'], ['guest' => (string) $g->id, 'corporate' => (string) $c->id, 'agent' => (string) $a->id]);
            $svc = app(RecordService::class);
            foreach (['guests' => $g, 'corporate_accounts' => $c, 'agents' => $a] as $reg => $rec) {
                $why = $svc->deleteBlock(Registers::get($reg), $rec);
                if ($why === null || stripos($why, 'reservations') === false) {
                    return $reg . ' can be deleted';
                }
            }
            return true;
        }));

        $this->t('guest history: bookings, nights and value count only bookings that are not cancelled', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $g = $this->guest($u);
            $this->res($u, $f['type'], ['guest' => (string) $g->id]);
            $x = $this->res($u, $f['type'], ['guest' => (string) $g->id, 'check_in' => '2030-07-01', 'check_out' => '2030-07-04']);
            app(ReservationService::class)->cancel($x, 'Changed plans');
            $p = app(GuestService::class)->profile((string) $g->id);
            if ($p['active'] !== 1 || $p['cancelled'] !== 1 || $p['nights'] !== 2 || count($p['bookings']) !== 2) {
                return 'profile: ' . json_encode(array_diff_key($p, ['prefs' => 1, 'consents' => 1]));
            }
            return $this->eq($p['spend'], $this->cents('200.00'), 'value');
        }));

        $this->t('consents: the newest decision wins, an older one entered later does not override it', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $g = $this->guest($u);
            $mk = fn ($status, $date) => $this->mk('consents', ['guest' => (string) $g->id, 'consent_type' => 'marketing_email', 'status' => $status, 'date' => $date, 'method' => 'paper'], $u);
            $mk('given', '2030-01-01');
            $mk('withdrawn', '2030-02-01');
            $mk('given', '2029-12-01');
            $c = app(GuestService::class)->consents((string) $g->id);
            return (($c['marketing_email']['status'] ?? '') === 'withdrawn' && $c['marketing_email']['date'] === '2030-02-01') ? true : 'current: ' . json_encode($c);
        }));

        $this->t('loyalty: the balance cannot go below zero, 0 points are refused, tiers follow the balance', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $g = $this->guest($u);
            $add = fn ($pts) => $this->mk('loyalty', ['guest' => (string) $g->id, 'date' => '2030-03-01', 'points' => (string) $pts, 'reason' => 'Test'], $u);
            $gs = app(GuestService::class);
            $add(500);
            foreach ([-600 => 'overdraw', 0 => 'zero'] as $pts => $what) {
                $r = $this->throws(fn () => $add($pts), ValidationException::class);
                if ($r !== true) {
                    return $what . ': ' . $r;
                }
            }
            $add(-200);
            if ($gs->balance((string) $g->id) !== 300 || GuestService::tier(300) !== 'none') {
                return 'balance ' . $gs->balance((string) $g->id);
            }
            $add(5000);
            return ($gs->balance((string) $g->id) === 5300 && GuestService::tier(5300) === 'gold' && GuestService::tier(10000) === 'platinum' && GuestService::tier(1000) === 'silver') ? true : 'tiers are wrong';
        }));

        $this->t('reviews: a rating must be 1 to 5; a review belongs to the property', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $mk = fn ($rating) => $this->mk('feedback', ['date' => '2030-03-01', 'source' => 'card', 'rating' => (string) $rating, 'status' => 'new', 'comments' => 'Nice stay'], $u);
            foreach ([6, 0] as $bad) {
                $r = $this->throws(fn () => $mk($bad), ValidationException::class);
                if ($r !== true) {
                    return 'rating ' . $bad . ': ' . $r;
                }
            }
            $f = $mk(4);
            return ($f->property_id !== null && strpos((string) $f->title, '4/5') !== false) ? true : 'title ' . $f->title . ', property ' . var_export($f->property_id, true);
        }));

        $this->t('isolation: another hotel sees none of the guests, corporate accounts, agents, consents or loyalty entries', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $g = $this->guest($u);
            $this->mk('corporate_accounts', ['code' => 'ACME', 'name' => 'Acme Ltd', 'active' => '1'], $u);
            $this->mk('consents', ['guest' => (string) $g->id, 'consent_type' => 'photo', 'status' => 'given', 'date' => '2030-01-01'], $u);
            $this->mk('loyalty', ['guest' => (string) $g->id, 'date' => '2030-03-01', 'points' => '100', 'reason' => 'Test'], $u);
            $this->ctx()->reset();
            $this->actAs('palminn.owner');
            $n = Record::query()->whereIn('register', ['guests', 'corporate_accounts', 'agents', 'guest_preferences', 'consents', 'feedback', 'loyalty'])->count();
            return $n === 0 ? true : 'the other hotel sees ' . $n . ' records';
        }));

        $this->ctx()->reset();
    }


    /* ------------------------------------------------------------------ */
    /* 28. Front Desk (sub-phase 2.4)                                       */
    /* ------------------------------------------------------------------ */

    private function fd(): FrontDeskService
    {
        return app(FrontDeskService::class);
    }

    /** A confirmed reservation arriving today for two nights (the business date of the given person). */
    private function fdRes(User $u, string $type, array $over = []): Record
    {
        $t = $this->fd()->today($u);
        return $this->res($u, $type, $over + ['check_in' => $t, 'check_out' => date('Y-m-d', strtotime($t . ' +2 day'))]);
    }

    private function fdCard(array $over = []): array
    {
        return $over + ['nationality' => 'PK', 'id_type' => 'passport', 'id_number' => 'AB1234567', 'signed_name' => 'Test Guest'];
    }

    private function roomId(string $number): string
    {
        return (string) Record::query()->where('register', 'rooms')->where('title', $number)->value('id');
    }

    /** The message of whatever the closure throws (validation messages joined), or null when nothing is thrown. */
    private function caught(callable $fn): ?string
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            return $e instanceof ValidationException ? implode(' ', collect($e->errors())->flatten()->all()) : $e->getMessage();
        }
        return null;
    }

    private function mustSay(?string $msg, string $needle)
    {
        if ($msg === null) {
            return 'nothing was refused (wanted a message with "' . $needle . '")';
        }
        return stripos($msg, $needle) !== false ? true : 'the message was "' . $msg . '" (wanted "' . $needle . '")';
    }

    private function groupFrontDesk(): void
    {
        $this->group('28. Front Desk: check-in, check-out, room move, walk-in, night audit, handover and registration cards (sub-phase 2.4)');

        $this->t('the ten Front Desk features have real screens, and the register hooks exist', function () {
            foreach (['arrivals', 'departures', 'in_house', 'check_in', 'check_out', 'room_move', 'walk_in', 'night_audit', 'shift_handover', 'registration_cards'] as $k) {
                if (!isset(Modules::BUILT['front_desk.' . $k])) {
                    return 'front_desk.' . $k . ' is not wired';
                }
            }
            [$class, $method] = explode('@', Registers::get('shift_handovers')['prepare']);
            if (!method_exists($class, $method)) {
                return $class . '@' . $method . ' is missing';
            }
            if (empty(Registers::all()['night_audits']['internal'])) {
                return 'night_audits must be internal';
            }
            $card = Registers::get('registration_cards');
            return $card['has_sensitive'] && !$card['offline'] ? true : 'the registration card must have a sensitive ID field and never work offline';
        });

        $this->t('a tentative reservation cannot be checked in, and neither can a guest before the arrival date', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $a = $this->fdRes($u, $f['type'], ['tentative' => '1']);
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkIn($a, $this->roomId('101'), $this->fdCard(), $u)), 'confirm it first');
            if ($m !== true) {
                return $m;
            }
            $t = $this->fd()->today($u);
            $b = $this->res($u, $f['type'], ['check_in' => date('Y-m-d', strtotime($t . ' +5 day')), 'check_out' => date('Y-m-d', strtotime($t . ' +7 day'))]);
            return $this->mustSay($this->caught(fn () => $this->fd()->checkIn($b, $this->roomId('101'), $this->fdCard(), $u)), 'check-in opens on that day');
        }));

        $this->t('check-in: the room is taken, the registration card is saved (ID kept encrypted) and the guest holds the room', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->fdRes($u, $f['type']);
            $card = $this->fd()->checkIn($r, $this->roomId('101'), $this->fdCard(), $u);
            $r = $r->refresh();
            $d = (array) $r->data;
            if (($d['status'] ?? '') !== 'checked_in' || ($d['room'] ?? '') !== $this->roomId('101') || empty($d['arrived_at'])) {
                return 'reservation: ' . json_encode($d);
            }
            if (($card->data['reservation'] ?? '') !== (string) $r->id || isset($card->data['id_number'])) {
                return 'the card must point to the reservation and must not keep the ID in plain data: ' . json_encode($card->data);
            }
            if ((app(RecordService::class)->decrypt($card)['id_number'] ?? '') !== 'AB1234567') {
                return 'the ID number is not in the encrypted part';
            }
            $av = $this->avail($f['type'], $this->fd()->today($u), 2);
            $first = reset($av);
            $p = app(GuestService::class);
            return $this->eq($first['booked'], 1, 'rooms booked tonight');
        }));

        $this->t('check-in is refused without the signature or the ID, and nothing is half-saved', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->fdRes($u, $f['type']);
            $before = Record::query()->where('register', 'registration_cards')->count();
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkIn($r, $this->roomId('101'), $this->fdCard(['signed_name' => '']), $u)), 'signature');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkIn($r, $this->roomId('101'), $this->fdCard(['id_number' => '']), $u)), 'ID or passport number');
            if ($m !== true) {
                return $m;
            }
            if (Record::query()->where('register', 'registration_cards')->count() !== $before || ($r->refresh()->data['status'] ?? '') !== 'confirmed') {
                return 'something was saved although the check-in was refused';
            }
            return true;
        }));

        $this->t('rooms: a dirty room needs a manager override, an out-of-order room, an occupied room and a room of another type are refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $suite = $this->mk('room_types', ['code' => 'STE', 'name' => 'Suite', 'bed_type' => 'king', 'base_occupancy' => '2', 'max_adults' => '3', 'max_children' => '1', 'base_rate' => '200.00', 'extra_adult' => '20.00', 'extra_child' => '10.00', 'active' => '1'], $u);
            $this->mk('rooms', ['number' => '201', 'room_type' => (string) $suite->id, 'status' => 'clean'], $u);
            $a = $this->fdRes($u, $f['type']);
            $b = $this->fdRes($u, $f['type']);
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkIn($a, $this->roomId('102'), $this->fdCard(), $u)), 'not clean');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkIn($a, $this->roomId('103'), $this->fdCard(), $u)), 'out of order');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkIn($a, $this->roomId('201'), $this->fdCard(), $u)), 'booked type');
            if ($m !== true) {
                return $m;
            }
            $this->fd()->checkIn($a, $this->roomId('101'), $this->fdCard(), $u);
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkIn($b, $this->roomId('101'), $this->fdCard(), $u)), 'occupied');
            if ($m !== true) {
                return $m;
            }
            $this->fd()->checkIn($b, $this->roomId('102'), $this->fdCard(), $u, true);
            return ($b->refresh()->data['status'] ?? '') === 'checked_in' ? true : 'the manager override did not check the guest in';
        }));

        $this->t('check-out: the room becomes dirty, the stay frees the room for the rest of the stay, 10 loyalty points per night are earned once', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $g = $this->guest($u, ['full_name' => 'Loyal Lena', 'email' => 'lena@example.com']);
            $r = $this->fdRes($u, $f['type'], ['guest' => (string) $g->id]);
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkOut($r, $u)), 'in-house');
            if ($m !== true) {
                return $m;
            }
            $this->fd()->checkIn($r, $this->roomId('101'), $this->fdCard(), $u);
            $t = $this->fd()->today($u);
            $res = $this->fd()->checkOut($r->refresh(), $u);
            $r = $r->refresh();
            if (($r->data['status'] ?? '') !== 'checked_out' || empty($r->data['departed_at']) || !$res['early']) {
                return 'reservation: ' . json_encode($r->data) . ' / ' . json_encode($res);
            }
            if ((string) Record::query()->where('register', 'rooms')->find($this->roomId('101'))->data['status'] !== 'dirty') {
                return 'the room is not dirty after check-out';
            }
            $m = $this->eq(app(GuestService::class)->balance((string) $g->id), 10, 'loyalty balance');
            if ($m !== true) {
                return $m;
            }
            $av = $this->avail($f['type'], $t, 2);
            if (reset($av)['booked'] !== 0) {
                return 'the room is still counted as booked after the guest left';
            }
            return $this->mustSay($this->caught(fn () => $this->fd()->checkOut($r, $u)), 'in-house');
        }));

        $this->t('an in-house reservation can be extended but not moved to another arrival date; a checked-out one cannot be edited', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $t = $this->fd()->today($u);
            $r = $this->fdRes($u, $f['type']);
            $this->fd()->checkIn($r, $this->roomId('101'), $this->fdCard(), $u);
            $svc = app(RecordService::class);
            $reg = Registers::get('reservations');
            $base = ['guest_name' => 'Test Guest', 'room_type' => $f['type'], 'check_in' => $t, 'check_out' => date('Y-m-d', strtotime($t . ' +3 day')), 'adults' => '2', 'children' => '0', 'source' => 'direct'];
            $svc->save($reg, $r->refresh(), $svc->validate($reg, $base, false, $r), $u);
            $d = (array) $r->refresh()->data;
            if (($d['status'] ?? '') !== 'checked_in' || ($d['room'] ?? '') !== $this->roomId('101') || ($d['total'] ?? null) !== $this->cents('300.00')) {
                return 'after the extension: ' . json_encode($d);
            }
            $m = $this->mustSay($this->caught(fn () => $svc->validate($reg, ['check_in' => date('Y-m-d', strtotime($t . ' +1 day'))] + $base, false, $r)), 'in-house');
            if ($m !== true) {
                return $m;
            }
            $this->fd()->checkOut($r->refresh(), $u);
            return $this->mustSay($this->caught(fn () => $svc->validate($reg, $base, false, $r->refresh())), 'checked out');
        }));

        $this->t('room move: reason needed, same or occupied room refused, old room dirty, history kept, another room type keeps the price', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->mk('rooms', ['number' => '104', 'room_type' => $f['type'], 'status' => 'clean'], $u);
            $suite = $this->mk('room_types', ['code' => 'STE', 'name' => 'Suite', 'bed_type' => 'king', 'base_occupancy' => '2', 'max_adults' => '3', 'max_children' => '1', 'base_rate' => '200.00', 'extra_adult' => '20.00', 'extra_child' => '10.00', 'active' => '1'], $u);
            $this->mk('rooms', ['number' => '201', 'room_type' => (string) $suite->id, 'status' => 'clean'], $u);
            $r = $this->fdRes($u, $f['type']);
            $this->fd()->checkIn($r, $this->roomId('101'), $this->fdCard(), $u);
            foreach ([[$this->roomId('104'), '', 'reason'], [$this->roomId('101'), 'x', 'already in this room']] as [$room, $why, $needle]) {
                $m = $this->mustSay($this->caught(fn () => $this->fd()->moveRoom($r->refresh(), $room, $why, $u)), $needle);
                if ($m !== true) {
                    return $m;
                }
            }
            $b = $this->fdRes($u, $f['type']);
            $this->fd()->checkIn($b, $this->roomId('104'), $this->fdCard(), $u);
            $m = $this->mustSay($this->caught(fn () => $this->fd()->moveRoom($r->refresh(), $this->roomId('104'), 'Noise', $u)), 'occupied');
            if ($m !== true) {
                return $m;
            }
            $this->fd()->moveRoom($r->refresh(), $this->roomId('201'), 'Upgrade for a complaint', $u);
            $d = (array) $r->refresh()->data;
            if (($d['room'] ?? '') !== $this->roomId('201') || ($d['room_type'] ?? '') !== (string) $suite->id || ($d['total'] ?? null) !== $this->cents('200.00')) {
                return 'after the move: ' . json_encode($d);
            }
            if (count($d['room_history'] ?? []) !== 2) {
                return 'room history: ' . json_encode($d['room_history'] ?? null);
            }
            return Record::query()->where('register', 'rooms')->find($this->roomId('101'))->data['status'] === 'dirty' ? true : 'the old room is not dirty';
        }));

        $this->t('walk-in: reservation, card and check-in in one step; same e-mail is linked to the guest; a refusal leaves nothing behind', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $g = $this->guest($u, ['full_name' => 'Walk Wanda', 'email' => 'wanda@example.com']);
            $t = $this->fd()->today($u);
            $in = ['guest_name' => 'Walk Wanda', 'email' => 'wanda@example.com', 'room' => $this->roomId('101'), 'check_out' => date('Y-m-d', strtotime($t . ' +1 day')), 'adults' => '1', 'children' => '0'];
            $before = Record::query()->where('register', 'reservations')->count();
            $m = $this->mustSay($this->caught(fn () => $this->fd()->walkIn($in + $this->fdCard(['signed_name' => '']), $u)), 'signature');
            if ($m !== true) {
                return $m;
            }
            if (Record::query()->where('register', 'reservations')->count() !== $before) {
                return 'a reservation was left behind after the refusal';
            }
            [$r, $card] = $this->fd()->walkIn($in + $this->fdCard(['signed_name' => 'Walk Wanda']), $u);
            $d = (array) $r->data;
            if (($d['status'] ?? '') !== 'checked_in' || ($d['source'] ?? '') !== 'walk_in' || ($d['guest'] ?? '') !== (string) $g->id || ($d['room'] ?? '') !== $this->roomId('101') || ($d['check_in'] ?? '') !== $t) {
                return 'walk-in reservation: ' . json_encode($d);
            }
            if (($d['total'] ?? null) !== $this->cents('100.00') || ($card->data['reservation'] ?? '') !== (string) $r->id) {
                return 'total or card link wrong: ' . json_encode($d);
            }
            return true;
        }));

        $this->t('night audit: blocked by unresolved arrivals, closes with no-shows, records the numbers, goes one day at a time', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $t = $this->fd()->today($u);
            $a = $this->fdRes($u, $f['type']);
            $b = $this->fdRes($u, $f['type'], ['check_out' => date('Y-m-d', strtotime($t . ' +1 day'))]);
            $this->fd()->checkIn($a, $this->roomId('101'), $this->fdCard(), $u);
            $pid = $this->id('isb');
            if ($this->fd()->nextAuditDay($pid, $t) !== $t) {
                return 'the first audit should close today';
            }
            $m = $this->mustSay($this->caught(fn () => $this->fd()->closeAudit($u)), 'not checked in');
            if ($m !== true) {
                return $m;
            }
            $rec = $this->fd()->closeAudit($u, true);
            $d = (array) $rec->data;
            $want = ['day' => $t, 'arrivals' => 1, 'in_house' => 1, 'heads' => 2, 'no_shows' => 1, 'sellable' => 2, 'occupancy_tenths' => 500, 'room_revenue' => $this->cents('100.00')];
            foreach ($want as $k => $v) {
                if (($d[$k] ?? null) !== $v) {
                    return $k . ': expected ' . var_export($v, true) . ', got ' . var_export($d[$k] ?? null, true);
                }
            }
            if (($b->refresh()->data['status'] ?? '') !== 'no_show') {
                return 'the open arrival was not marked as a no-show';
            }
            $m = $this->mustSay($this->caught(fn () => $this->fd()->closeAudit($u)), 'already closed');
            if ($m !== true) {
                return $m;
            }
            $this->atProperty('chainA.owner', 'lhr');
            return $this->fd()->lastAudit($this->id('lhr')) === null ? true : 'another property sees this audit';
        }));

        $this->t('night audit is blocked while a guest who should have left is still in-house', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $t = $this->fd()->today($u);
            $a = $this->fdRes($u, $f['type']);
            $this->fd()->checkIn($a, $this->roomId('101'), $this->fdCard(), $u);
            $a->refresh()->fill(['data' => array_merge((array) $a->data, ['check_out' => date('Y-m-d', strtotime($t . ' -1 day'))])])->save();
            return $this->mustSay($this->caught(fn () => $this->fd()->closeAudit($u)), 'still in-house');
        }));

        $this->t('shift handover: new is open; the writer cannot acknowledge it, another person can, once', fn () => $this->rolled(function () {
            $u = $this->atProperty('isb.frontdesk', 'isb');
            $h = $this->mk('shift_handovers', ['shift' => 'morning', 'date' => '2030-01-01', 'handed_to' => 'Evening team', 'pending_tasks' => 'Call the taxi'], $u);
            $h->forceFill(['created_by' => $u->id])->save();
            if (($h->data['status'] ?? '') !== 'open') {
                return 'status ' . var_export($h->data['status'] ?? null, true);
            }
            $m = $this->mustSay($this->caught(fn () => $this->fd()->acknowledge($h->refresh(), $u)), 'cannot acknowledge');
            if ($m !== true) {
                return $m;
            }
            $gm = $this->user('isb.gm');
            $this->fd()->acknowledge($h->refresh(), $gm);
            $d = (array) $h->refresh()->data;
            if (($d['status'] ?? '') !== 'acknowledged' || empty($d['acknowledged_by'])) {
                return 'after acknowledging: ' . json_encode($d);
            }
            return $this->mustSay($this->caught(fn () => $this->fd()->acknowledge($h->refresh(), $gm)), 'already acknowledged');
        }));

        $this->t('permissions: the front desk agent may check in and close the audit but not approve a dirty room', function () {
            PermissionService::flush();
            $perm = app(PermissionService::class);
            $fa = $this->user('isb.frontdesk');
            $gm = $this->user('isb.gm');
            foreach (['view', 'add', 'edit'] as $a) {
                if ($perm->level($fa, 'mod_front_desk', $a) === 'none') {
                    return 'the front desk agent lacks ' . $a;
                }
            }
            if ($perm->level($fa, 'mod_front_desk', 'approve') !== 'none') {
                return 'the front desk agent must not approve';
            }
            return $perm->level($gm, 'mod_front_desk', 'approve') !== 'none' ? true : 'the general manager must approve';
        });

        $this->t('an in-house or checked-out stay still counts as a stay on the guest page (not as cancelled)', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $g = $this->guest($u, ['full_name' => 'Stay Sam', 'email' => 'sam@example.com']);
            $r = $this->fdRes($u, $f['type'], ['guest' => (string) $g->id]);
            $this->fd()->checkIn($r, $this->roomId('101'), $this->fdCard(), $u);
            $p = app(GuestService::class)->profile((string) $g->id);
            return $p['active'] === 1 && $p['cancelled'] === 0 && $p['nights'] === 2 ? true : 'profile: ' . json_encode([$p['active'], $p['cancelled'], $p['nights']]);
        }));
    }


    /* ------------------------------------------------------------------ */
    /* 30. Billing and Folio (sub-phase 2.5)                                */
    /* ------------------------------------------------------------------ */

    private function bill(): BillingService
    {
        return app(BillingService::class);
    }

    /** A guest who is in-house (arrived today for two nights, 100.00 a night) and the folio of the stay. */
    private function inHouse(User $u, array $f, array $over = []): array
    {
        $r = $this->fdRes($u, $f['type'], $over);
        $this->fd()->checkIn($r, $this->roomId('101'), $this->fdCard(), $u);
        return [$r->refresh(), $this->bill()->folioFor($r->refresh())];
    }

    private function groupBilling(): void
    {
        $this->group('30. Billing and Folio: folios, windows, payments, deposits, invoices and credit notes (sub-phase 2.5)');

        $this->t('the seven Billing features have real screens; program-made registers refuse form input', function () {
            foreach (['guest_folios', 'split_windows', 'payments', 'invoices', 'credit_notes', 'deposits', 'corporate_agent_statements'] as $k) {
                if (!isset(Modules::BUILT['billing.' . $k])) {
                    return 'billing.' . $k . ' is not wired';
                }
            }
            if (empty(Registers::all()['folio_charges']['internal'])) {
                return 'folio_charges must be internal';
            }
            foreach (['folios', 'payments', 'invoices', 'credit_notes'] as $k) {
                $m = $this->caught(fn () => app(RecordService::class)->validate(Registers::get($k), [], true));
                if ($m === null) {
                    return $k . ' accepted a typed record';
                }
            }
            return true;
        });

        $this->t('a folio is made once per reservation; charges and payments give the balance per window', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f);
            if (!preg_match('/^F\d{6}$/', (string) $folio->data['number']) || $this->bill()->folioFor($r)->id !== $folio->id) {
                return 'folio number or reuse: ' . json_encode($folio->data);
            }
            $b = $this->bill();
            $b->postCharge($folio, 'A', 'Room 101', 'room', $this->cents('50.00'), null, $u);
            $b->postCharge($folio, 'B', 'Dinner', 'food', $this->cents('30.00'), null, $u);
            $b->pay($folio, 'A', 'payment', 'cash', $this->cents('20.00'), '', null, $u);
            $t = $b->totals($folio);
            if ($t['balance']['A'] !== $this->cents('30.00') || $t['balance']['B'] !== $this->cents('30.00') || $t['due'] !== $this->cents('60.00')) {
                return 'totals: ' . json_encode($t);
            }
            foreach ([
                [fn () => $b->postCharge($folio, 'A', 'x', 'food', -100, null, $u), 'adjustment'],
                [fn () => $b->postCharge($folio, 'A', 'x', 'food', 0, null, $u), 'zero'],
                [fn () => $b->postCharge($folio, 'E', 'x', 'food', 100, null, $u), 'window'],
                [fn () => $b->pay($folio, 'A', 'refund', 'cash', $this->cents('25.00'), '', null, $u), 'cannot refund more'],
            ] as [$fn, $needle]) {
                $m = $this->mustSay($this->caught($fn), $needle);
                if ($m !== true) {
                    return $m;
                }
            }
            $b->postCharge($folio, 'A', 'Discount', 'adjustment', -$this->cents('10.00'), null, $u);
            $b->pay($folio, 'A', 'refund', 'cash', $this->cents('5.00'), '', null, $u);
            return $this->eq($b->totals($folio)['balance']['A'], $this->cents('30.00') - $this->cents('10.00') + $this->cents('5.00'), 'window A after a discount and a refund');
        }));

        $this->t('a charge can be moved to another window or voided (reason needed); voided charges do not count', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [, $folio] = $this->inHouse($u, $f);
            $b = $this->bill();
            $c1 = $b->postCharge($folio, 'A', 'Laundry', 'laundry', $this->cents('15.00'), null, $u);
            $c2 = $b->postCharge($folio, 'A', 'Phone', 'phone', $this->cents('5.00'), null, $u);
            $b->moveCharge($folio, $c1, 'B');
            $m = $this->mustSay($this->caught(fn () => $b->moveCharge($folio, $c1->refresh(), 'B')), 'already in window');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $b->voidCharge($folio, $c2, ' ')), 'reason');
            if ($m !== true) {
                return $m;
            }
            $b->voidCharge($folio, $c2, 'Wrong room');
            $t = $b->totals($folio);
            return $t['balance']['B'] === $this->cents('15.00') && $t['balance']['A'] === 0 ? true : 'totals: ' . json_encode($t['balance']);
        }));

        $this->t('check-out is refused while a window is not settled, and allowed after the payment', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f);
            $this->bill()->postCharge($folio, 'A', 'Minibar', 'minibar', $this->cents('12.00'), null, $u);
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkOut($r->refresh(), $u)), 'not settled');
            if ($m !== true) {
                return $m;
            }
            $this->bill()->pay($folio, 'A', 'payment', 'card', $this->cents('12.00'), 'slip 1', null, $u);
            $this->fd()->checkOut($r->refresh(), $u);
            return ($r->refresh()->data['status'] ?? '') === 'checked_out' ? true : 'the guest was not checked out';
        }));

        $this->t('the night audit posts the room charge of the night once for every in-house guest', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$r] = $this->inHouse($u, $f);
            $audit = $this->fd()->closeAudit($u);
            $folio = $this->bill()->folioOf($r);
            $cs = $folio ? $this->bill()->charges($folio) : [];
            if (count($cs) !== 1 || (int) $cs[0]->data['amount'] !== $this->cents('100.00') || ($cs[0]->data['category'] ?? '') !== 'room' || ($audit->data['room_charges'] ?? null) !== 1) {
                return 'charges: ' . json_encode(array_map(fn ($c) => $c->data, $cs)) . ' audit: ' . json_encode($audit->data);
            }
            return $this->bill()->postRoomCharges($this->id('isb'), $this->fd()->today($u), $u) === 0 ? true : 'the night was charged twice';
        }));

        $this->t('closing the folio: after check-out only, all windows settled, one invoice per window; a closed folio cannot change', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f);
            $b = $this->bill();
            $b->postCharge($folio, 'A', 'Room night', 'room', $this->cents('100.00'), null, $u);
            $b->postCharge($folio, 'B', 'Company dinner', 'food', $this->cents('40.00'), null, $u);
            $b->pay($folio, 'A', 'payment', 'cash', $this->cents('100.00'), '', null, $u);
            $b->pay($folio, 'B', 'payment', 'bank', $this->cents('30.00'), '', null, $u);
            $m = $this->mustSay($this->caught(fn () => $b->closeFolio($folio, $u)), 'check the guest out');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->fd()->checkOut($r->refresh(), $u)), 'window B');
            if ($m !== true) {
                return $m;
            }
            $b->pay($folio, 'B', 'payment', 'bank', $this->cents('10.00'), '', null, $u);
            $this->fd()->checkOut($r->refresh(), $u);
            $inv = $b->closeFolio($folio->refresh(), $u);
            if (count($inv) !== 2 || ($folio->refresh()->data['status'] ?? '') !== 'closed') {
                return 'invoices: ' . count($inv) . ', folio ' . ($folio->data['status'] ?? '');
            }
            $a = collect($inv)->first(fn ($i) => $i->data['window'] === 'A');
            if (!preg_match('/^I\d{6}$/', (string) $a->data['number']) || $a->data['total'] !== $this->cents('100.00') || count($a->data['lines']) !== 1) {
                return 'invoice A: ' . json_encode($a->data);
            }
            return $this->mustSay($this->caught(fn () => $b->postCharge($folio->refresh(), 'A', 'Late', 'other', 100, null, $u)), 'closed');
        }));

        $this->t('credit note: at most what is left on the invoice, reason needed, the invoice shows what was credited', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f);
            $b = $this->bill();
            $b->postCharge($folio, 'A', 'Room night', 'room', $this->cents('100.00'), null, $u);
            $b->pay($folio, 'A', 'payment', 'cash', $this->cents('100.00'), '', null, $u);
            $this->fd()->checkOut($r->refresh(), $u);
            $inv = $b->closeFolio($folio->refresh(), $u)[0];
            foreach ([['40.00', '', 'reason'], ['150.00', 'Too much', 'left to credit'], ['0.00', 'Nothing', 'more than zero']] as [$amt, $why, $needle]) {
                $m = $this->mustSay($this->caught(fn () => $b->creditNote($inv->refresh(), $this->cents($amt), $why, $u)), $needle);
                if ($m !== true) {
                    return $m;
                }
            }
            $note = $b->creditNote($inv->refresh(), $this->cents('40.00'), 'Noisy room', $u);
            if (!preg_match('/^C\d{6}$/', (string) $note->data['number']) || $inv->refresh()->data['credited'] !== $this->cents('40.00')) {
                return 'credit note or credited amount wrong';
            }
            return $this->mustSay($this->caught(fn () => $b->creditNote($inv->refresh(), $this->cents('70.00'), 'Again', $u)), 'left to credit');
        }));

        $this->t('deposits: held, applied once as a payment on window A, refunded by a manager; not for a cancelled reservation', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type']);
            $dep = $this->mk('deposits', ['reservation' => (string) $r->id, 'amount' => '50.00', 'date' => '2030-05-01', 'method' => 'cash', 'reference' => 'DEP-1'], $u);
            if (($dep->data['status'] ?? '') !== 'held' || $dep->data['amount'] !== $this->cents('50.00')) {
                return 'deposit: ' . json_encode($dep->data);
            }
            $pay = $this->bill()->applyDeposit($dep, $u);
            $folio = $this->bill()->folioOf($r);
            $t = $this->bill()->totals($folio);
            if (($pay->data['method'] ?? '') !== 'deposit' || $t['paid']['A'] !== $this->cents('50.00') || ($dep->refresh()->data['status'] ?? '') !== 'applied') {
                return 'after applying: ' . json_encode($t['paid']) . ' ' . json_encode($dep->data);
            }
            $m = $this->mustSay($this->caught(fn () => $this->bill()->applyDeposit($dep->refresh(), $u)), 'only a held deposit');
            if ($m !== true) {
                return $m;
            }
            $dep2 = $this->mk('deposits', ['reservation' => (string) $r->id, 'amount' => '20.00', 'date' => '2030-05-02', 'method' => 'card'], $u);
            $this->bill()->refundDeposit($dep2, $u);
            if (($dep2->refresh()->data['status'] ?? '') !== 'refunded') {
                return 'the deposit was not refunded';
            }
            $other = $this->res($u, $f['type'], ['check_in' => '2030-08-01', 'check_out' => '2030-08-03']);
            app(ReservationService::class)->cancel($other, 'Changed plans');
            return $this->mustSay($this->caught(fn () => $this->mk('deposits', ['reservation' => (string) $other->id, 'amount' => '10.00', 'date' => '2030-05-02', 'method' => 'cash'], $u)), 'tentative, confirmed or in-house');
        }));

        $this->t('statement: the reservations of a corporate account with what is still owed on their folios', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->mk('corporate_accounts', ['code' => 'ACM', 'name' => 'Acme Ltd', 'discount_percent' => '0', 'active' => '1'], $u);
            [$r, $folio] = $this->inHouse($u, $f, ['corporate' => (string) $c->id]);
            $this->bill()->postCharge($folio, 'B', 'Room', 'room', $this->cents('80.00'), null, $u);
            $s = $this->bill()->statement('corporate', (string) $c->id);
            return count($s['rows']) === 1 && $s['due'] === $this->cents('80.00') && $s['rows'][0]['number'] === $r->data['number'] ? true : 'statement: ' . json_encode($s);
        }));

        $this->t('permissions: the front desk agent posts and takes payments but does not approve refunds or credit notes', function () {
            PermissionService::flush();
            $perm = app(PermissionService::class);
            $fa = $this->user('isb.frontdesk');
            foreach (['view', 'add', 'edit'] as $a) {
                if ($perm->level($fa, 'mod_billing', $a) === 'none') {
                    return 'the front desk agent lacks ' . $a;
                }
            }
            if ($perm->level($fa, 'mod_billing', 'approve') !== 'none') {
                return 'the front desk agent must not approve';
            }
            return $perm->level($this->user('isb.gm'), 'mod_billing', 'approve') !== 'none' ? true : 'the general manager must approve';
        });
    }

    private function groupHttpBilling(): void
    {
        $this->group('31. Pages of sub-phase 2.5 (real requests, nothing is kept)');

        foreach (['folios' => 'Guest Folios', 'payments' => 'Payments', 'invoices' => 'Invoices', 'credit_notes' => 'Credit Notes', 'deposits' => 'Deposits'] as $reg => $label) {
            $this->page($label . ' list opens for the front desk agent', '/r/' . $reg, 'isb.frontdesk', [200], [$label]);
        }
        $this->page('Split windows opens', '/billing/windows', 'isb.frontdesk', [200], ['Split windows', 'Window A']);
        $this->page('Corporate / agent statements open', '/billing/statements', 'isb.frontdesk', [200], ['Corporate / agent statements']);
        $this->page('the hidden charges register is not a page', '/r/folio_charges', 'chainA.owner', [404, 405]);
        $this->page('Guest Folios tile entry goes to the real screen', '/m/billing/guest_folios', 'chainA.owner', [302], [], [], '/r/folios');
        $this->page('Split Windows tile entry goes to its page', '/m/billing/split_windows', 'chainA.owner', [302], [], [], '/billing/windows');
        $this->page('Billing dashboard shows real counts', '/m/billing', 'chainA.owner', [200], ['Open folios', 'Deposits held']);

        $this->t('folio page, deposit page, invoice page and the reservation page show the money', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f, ['guest_name' => 'Billing Bella']);
            $b = $this->bill();
            $b->postCharge($folio, 'A', 'Spa visit', 'other', $this->cents('45.00'), null, $u);
            $dep = $this->mk('deposits', ['reservation' => (string) $r->id, 'amount' => '25.00', 'date' => '2030-05-01', 'method' => 'cash'], $u);
            $checks = [
                ['isb.frontdesk', '/billing/reservations/' . $r->id . '/folio', 302, []],
                ['isb.frontdesk', '/r/folios/' . $folio->id, 200, ['Billing Bella', 'Spa visit', 'Post the charge', 'Record', 'Close the folio']],
                ['isb.frontdesk', '/r/deposits/' . $dep->id, 200, ['Held', 'Apply to the guest folio']],
                ['isb.frontdesk', '/r/reservations/' . $r->id, 200, ['Guest folio', 'Take a deposit']],
                ['isb.frontdesk', '/billing/windows', 200, ['Billing Bella']],
                ['isb.gm', '/r/folios/' . $folio->id, 200, ['Refund (manager)']],
            ];
            foreach ($checks as [$who, $uri, $status, $needles]) {
                [$s, $body, , $e] = $this->http($uri, $who);
                if ($s !== $status) {
                    return $uri . ': status ' . $s . ' (wanted ' . $status . ')' . ($e ? ': ' . $e : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            $this->atProperty('chainA.owner', 'isb');
            $b->pay($folio, 'A', 'payment', 'cash', $this->cents('45.00'), '', null, $u);
            $this->fd()->checkOut($r->refresh(), $u);
            $inv = $b->closeFolio($folio->refresh(), $u)[0];
            foreach ([['isb.gm', ['Invoice lines', 'Spa visit', 'Write the credit note']], ['isb.frontdesk', ['Invoice lines']]] as [$who, $needles]) {
                [$s, $body, , $e] = $this->http('/r/invoices/' . $inv->id, $who);
                if ($s !== 200) {
                    return 'invoice page: status ' . $s . ($e ? ': ' . $e : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return 'invoice page of ' . $who . ' does not contain "' . $n . '"';
                    }
                }
            }
            [, $body] = $this->http('/r/invoices/' . $inv->id, 'isb.frontdesk');
            return strpos($body, 'Write the credit note') === false ? true : 'the front desk agent sees the credit note form';
        }));
    }

    private function groupHttpGuests(): void
    {
        $this->group('27. Pages of sub-phase 2.3 (real requests, nothing is kept)');

        $this->page('Guest Register opens for the chain owner', '/r/guests', 'chainA.owner', [200], ['Guest Register', 'Blacklist / VIP']);
        $this->page('new guest form: ID field present, no program-set fields', '/r/guests/new', 'chainA.owner', [200], ['Full name', 'ID / passport number'], ['Status set on']);
        foreach (['corporate_accounts' => 'Corporate Accounts', 'agents' => 'Agents', 'guest_preferences' => 'Preferences', 'consents' => 'Consents', 'feedback' => 'Feedback', 'loyalty' => 'Loyalty'] as $reg => $label) {
            $this->page($label . ' list opens', '/r/' . $reg, 'chainA.owner', [200], [$label]);
        }
        $this->page('Blacklist / VIP page opens for the chain owner', '/guests/flags', 'chainA.owner', [200], ['Blacklist / VIP', 'Blacklisted (a manager decision)']);
        $this->page('the general manager may blacklist', '/guests/flags', 'isb.gm', [200], ['Blacklisted (a manager decision)']);
        $this->page('the front desk agent may mark a VIP but not blacklist', '/guests/flags', 'isb.frontdesk', [200], ['Blacklist / VIP'], ['Blacklisted (a manager decision)']);
        $this->page('loyalty balances open', '/guests/loyalty', 'chainA.owner', [200], ['Balances and tiers', 'Platinum']);
        $this->page('the front desk agent works with the guest register', '/r/guests', 'isb.frontdesk', [200], ['Guest Register']);
        $this->page('Guest Register tile entry goes to the real screen', '/m/guests/guest_register', 'chainA.owner', [302], [], [], '/r/guests');
        $this->page('Blacklist / VIP tile entry goes to its page', '/m/guests/blacklist_vip', 'chainA.owner', [302], [], [], '/guests/flags');
        $this->page('Guests dashboard shows real counts', '/m/guests', 'chainA.owner', [200], ['Blacklisted guests', 'Average rating']);

        $this->t('a guest page shows status, history, preferences and consents', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $g = $this->guest($u, ['full_name' => 'Pageview Pat', 'email' => 'pat@example.com']);
            $r = $this->res($u, $f['type'], ['guest' => (string) $g->id]);
            $this->mk('guest_preferences', ['guest' => (string) $g->id, 'category' => 'pillow', 'preference' => 'Extra firm pillows'], $u);
            $this->mk('consents', ['guest' => (string) $g->id, 'consent_type' => 'marketing_sms', 'status' => 'given', 'date' => '2030-01-01'], $u);
            [$s, $b, , $e] = $this->http('/r/guests/' . $g->id, 'isb.gm');
            if ($s !== 200) {
                return 'status ' . $s . ($e ? ': ' . $e : '');
            }
            foreach (['Pageview Pat', 'Extra firm pillows', 'Marketing SMS', $r->data['number'], 'New reservation for this guest'] as $needle) {
                if (strpos($b, $needle) === false) {
                    return 'the page does not contain "' . $needle . '"';
                }
            }
            return true;
        }));
    }


    private function groupHttpFrontDesk(): void
    {
        $this->group('29. Pages of sub-phase 2.4 (real requests, nothing is kept)');

        $this->page('Arrivals opens for the front desk agent', '/front-desk/arrivals', 'isb.frontdesk', [200], ['Arrivals', 'Walk-in']);
        $this->page('Departures opens', '/front-desk/departures', 'isb.frontdesk', [200], ['Departures']);
        $this->page('In-House opens', '/front-desk/in-house', 'isb.frontdesk', [200], ['In-House']);
        $this->page('Check-in search opens', '/front-desk/check-in', 'isb.frontdesk', [200], ['Check-in', 'Find by reservation number']);
        $this->page('Check-out search opens', '/front-desk/check-out', 'isb.frontdesk', [200], ['Check-out', 'room number']);
        $this->page('Room Move search opens', '/front-desk/room-move', 'isb.frontdesk', [200], ['Room Move']);
        $this->page('Walk-in form opens with the registration card', '/front-desk/walk-in', 'isb.frontdesk', [200], ['Walk-in guest', 'Registration card', 'Book and check in']);
        $this->page('Walk-in asks the chain owner to choose a property', '/front-desk/walk-in', 'chainA.owner', [200], ['Choose one property']);
        $this->page('Night audit opens', '/front-desk/night-audit', 'isb.frontdesk', [200], ['Night audit', 'Close the business day']);
        $this->page('Registration Cards list opens', '/r/registration_cards', 'isb.frontdesk', [200], ['Registration Cards']);
        $this->page('Shift Handover list opens', '/r/shift_handovers', 'isb.frontdesk', [200], ['Shift Handover']);
        $this->page('the hidden night audit register is not a page', '/r/night_audits', 'chainA.owner', [404, 405]);
        $this->page('Arrivals tile entry goes to its page', '/m/front_desk/arrivals', 'chainA.owner', [302], [], [], '/front-desk/arrivals');
        $this->page('Night Audit tile entry goes to its page', '/m/front_desk/night_audit', 'chainA.owner', [302], [], [], '/front-desk/night-audit');
        $this->page('Registration Cards tile entry goes to the real screen', '/m/front_desk/registration_cards', 'chainA.owner', [302], [], [], '/r/registration_cards');
        $this->page('Front Desk dashboard shows real counts', '/m/front_desk', 'chainA.owner', [200], ['Arriving today', 'Guests in-house']);

        $this->t('arrivals, check-in form, in-house list, check-out page and the reservation page show the stay', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $fa = $this->user('isb.frontdesk');
            $t = $this->fd()->today($fa);
            $r = $this->res($u, $f['type'], ['guest_name' => 'Pageview Paula', 'check_in' => $t, 'check_out' => date('Y-m-d', strtotime($t . ' +2 day'))]);
            $num = (string) $r->data['number'];
            $checks = [
                ['/front-desk/arrivals', ['Pageview Paula', 'Check in']],
                ['/front-desk/check-in?q=paula', ['Pageview Paula']],
                ['/front-desk/' . $r->id . '/check-in', ['Registration card', '101 - clean', 'Check in and save the card']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$s, $b, , $e] = $this->http($uri, 'isb.frontdesk');
                if ($s !== 200) {
                    return $uri . ': status ' . $s . ($e ? ': ' . $e : '');
                }
                foreach ($needles as $n) {
                    if (strpos($b, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            $this->atProperty('chainA.owner', 'isb');
            $this->fd()->checkIn($r->refresh(), $this->roomId('101'), $this->fdCard(), $fa);
            $checks = [
                ['/front-desk/in-house', ['Pageview Paula', 'Move room']],
                ['/front-desk/check-out?q=101', ['Pageview Paula']],
                ['/front-desk/' . $r->id . '/check-out', ['Check out', 'The room becomes dirty']],
                ['/front-desk/' . $r->id . '/move', ['New room', 'Reason']],
                ['/r/reservations/' . $r->id, [$num, 'Checked in', 'Move room']],
                ['/r/registration_cards', ['Pageview Paula']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$s, $b, , $e] = $this->http($uri, 'isb.frontdesk');
                if ($s !== 200) {
                    return $uri . ': status ' . $s . ($e ? ': ' . $e : '');
                }
                foreach ($needles as $n) {
                    if (strpos($b, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function groupHttpEngine(): void
    {
        $this->group('21. Pages of sub-phase 1.4 (real requests, nothing is kept)');

        $this->page('Address Book list opens for the chain owner', '/r/address_book', 'chainA.owner', [200], ['Address Book', 'Add contact']);
        $this->page('Address Book add form opens', '/r/address_book/new', 'chainA.owner', [200], ['Full name', 'ID / passport number']);
        $this->page('Reminders list opens, and its form is marked for offline use', '/r/reminders/new', 'chainA.owner', [200], ['data-offline-form']);
        $this->page('Address Book is closed for the front desk agent', '/r/address_book', 'isb.frontdesk', [403]);
        $this->page('Address Book needs a sign-in', '/r/address_book', null, [302], [], [], '/login');
        $this->page('an unknown register is a 404', '/r/nothing/new', 'chainA.owner', [404]);
        $this->page('print page carries the hotel name and the date issued', '/r/address_book/print', 'chainA.owner', [200], ['Demo Grand Hotels', 'Issued']);
        $this->page('print is closed for the front desk agent', '/r/address_book/print', 'isb.frontdesk', [403]);
        $this->page('CSV export downloads', '/r/address_book/export/csv', 'chainA.owner', [200]);
        $this->page('import page and template', '/r/address_book/import', 'chainA.owner', [200], ['Download the template']);
        $this->page('import template downloads', '/r/address_book/import/template', 'chainA.owner', [200]);
        $this->page('activity log opens for the chain owner', '/activity/log', 'chainA.owner', [200], ['Activity Log']);
        $this->page('activity log opens for the general manager', '/activity/log', 'isb.gm', [200], ['Activity Log']);
        $this->page('activity log is closed for the front desk agent', '/activity/log', 'isb.frontdesk', [403]);
        $this->page('activity log needs a hotel (platform owner without workspace)', '/activity/log', 'platform.owner', [403]);
        $this->page('sensitive access log opens for the chain owner', '/activity/sensitive', 'chainA.owner', [200], ['Sensitive Access Log']);
        $this->page('sensitive access log is closed for the general manager', '/activity/sensitive', 'isb.gm', [403]);
        $this->page('approvals inbox opens for the chain owner and the general manager', '/approvals', 'chainA.owner', [200], ['Approvals']);
        $this->page('approvals inbox opens for the general manager', '/approvals', 'isb.gm', [200], ['Approvals']);
        $this->page('approvals are closed for the front desk agent', '/approvals', 'isb.frontdesk', [403]);
        $this->page('hotel details page', '/profile/details', 'chainA.owner', [200], ['Hotel Details', 'Demo Grand Hotels']);
        $this->page('notifications page opens for everybody signed in', '/notifications', 'isb.frontdesk', [200], ['Notifications']);
        $this->page('the bell count answers', '/notifications/count', 'isb.frontdesk', [200], ['unread']);
        $this->page('a fresh CSRF token is offered', '/sync/token', 'isb.frontdesk', [200], ['token']);
        $this->page('the offline page opens without a sign-in', '/offline', null, [200], ['offline']);
        $this->page('Home carries the sync badge, the bell and the manifest', '/home', 'chainA.owner', [200], ['id="sync-badge"', 'manifest.webmanifest', 'Notifications']);
        $this->page('Activity Log tile entry goes to the real screen', '/m/activity/activity_log', 'chainA.owner', [302], [], [], '/activity/log');

        $this->t('document templates page opens and lists the standard letters', fn () => $this->rolled(function () {
            [$s, $b, , $err] = $this->http('/templates', 'chainA.owner');
            if ($s !== 200) {
                return 'status ' . $s . ($err ? ': ' . $err : '');
            }
            return (strpos($b, 'Welcome letter') !== false && strpos($b, 'guest_name') !== false) ? true : 'the standard letters are not listed';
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
        $this->groupHttpEngine();
        $this->groupHttpRooms();
        $this->groupHttpReservations();
        $this->groupHttpGuests();
        $this->groupHttpFrontDesk();
        $this->groupHttpBilling();
    }
}
ST_EOF, 'Self-test (2.5 adds groups 30 and 31)');

    dah_ok('Self-test updated.');
}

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
        'Dahiinn P2.S5 ID-0003 LOCKED ' . DAH_REVISION . ' - manifest of generated files',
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
        dah_fail('The project folder ' . $dir . ' does not exist. This installer upgrades sub-phase 2.4: run Dahiinn_P2_S4_001_LOCKED.php first.');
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
    dah_head('Writing the sub-phase 2.5 files');
    dah_files_code();
    dah_files_views();
    dah_files_patched();
    dah_files_selftest();

    $manifest = dah_write_manifest($dir);
    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files written. Manifest: ' . dah_rel($dir, $manifest));
    if ($GLOBALS['DAH']['backup']) {
        dah_ok(count($GLOBALS['DAH']['backup']) . ' files of sub-phase 2.4 were replaced. Copies are in ' . dah_rel($dir, (string) $GLOBALS['DAH']['backup_dir']));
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

    dah_head('Self-test (isolation, permissions, sign-in rules, settings tree, languages, engines, rooms and rates, reservations, guests, front desk, billing, pages)');
    $selftestCode = dah_artisan('Dahiinn:selftest');

    /* ---------------- 8. final report ---------------- */
    dah_say();
    dah_say('==============================================================');
    dah_say(' DAHIINN P2.S5 - FINAL REPORT');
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
    dah_say('  New in 2.5: the Billing & Folio tile is real. Every stay has a Guest Folio with windows A to D; the night audit posts the room');
    dah_say('  charge of each night; take Payments (cash, card, bank), Deposits and refunds; a guest cannot check out until the folio is settled;');
    dah_say('  closing the folio writes the Invoices; Credit Notes correct an invoice; Corporate / Agent Statements show what is owed.');
    dah_say('  Open a reservation of a guest who is in-house and press "Guest folio". Not yet: automatic tax, printed invoice layout, payment cards.');
    dah_say();
    dah_say('  Next sub-phase: 2.6 (to be agreed).');
    dah_say('==============================================================');

    return ($checkCode === 0 && $codeCheck === 0 && $selftestCode === 0) ? 0 : 1;
}

exit(dah_main($argv));
