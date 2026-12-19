<?php
/**
 * Dahiinn P1.S2 ID-0001 LOCKED R1
 *
 * DAHIINN - Hotel Management SaaS
 * Installer for Phase 1, Sub-phase 1.2 (Identity: sign-in rules, roles and rank, permissions with property reach,
 * sign-in history, Account page, password change). An UPGRADE of sub-phase 1.1.
 * Locked file name : Dahiinn_P1_S2_001_LOCKED.php   (assembled from 3 numbered parts)
 * Revision         : R1
 *
 * Run it from the Laragon Terminal, inside C:\Laragon\www\DahiInn :
 *     php Dahiinn_P1_S2_001_LOCKED.php
 *
 * PART MAP (the three parts are joined in order into ONE php file):
 *   part 1 : header, options, checks, helpers, file writer with backup, --check,
 *            then the foundation files (migration, helpers, services, middleware, model, config)
 *   part 2 : controllers, routes, pages, stylesheet, script
 *   part 3 : the commands Dahiinn:install and Dahiinn:selftest, then the main program flow and the final report
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    echo "Please run this file from a terminal:  php Dahiinn_P1_S2_001_LOCKED.php\n";
    exit(1);
}

date_default_timezone_set('UTC');

const DS = DIRECTORY_SEPARATOR;
const DAH_PRODUCT = 'Dahiinn';
const DAH_PHASE = 1;
const DAH_SUB = 2;
const DAH_VERSION = '1.2';
const DAH_REVISION = 'R1';
const DAH_INSTALLER_FILE = 'Dahiinn_P1_S2_001_LOCKED.php';
const DAH_TAG = 'Dahiinn P1.S2';

$GLOBALS['DAH'] = [
    'opt' => [],
    'counter' => 3,      // ID-0001 installer, ID-0002 command guide, ID-0003 manifest; generated files start at ID-0004
    'manifest' => [],
    'backup' => ['dir' => null, 'count' => 0],
];

/* ------------------------------------------------------------------ */
/* Output helpers, program runner, version markers, --check            */
/* (the same helpers as the 1.1 installer)                              */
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

/* Copies a file of an earlier sub-phase into storage/app/Dahiinn_backup_P1_S1_<time>/ before it is replaced. */
function dah_backup(string $path, string $rel): void
{
    if (!is_file($path)) {
        return;
    }
    $head = (string) @file_get_contents($path, false, null, 0, 400);
    if (strpos($head, 'Dahiinn P1.S2') !== false) {
        return; // written by this sub-phase before: nothing to keep
    }
    if ($GLOBALS['DAH']['backup']['dir'] === null) {
        $GLOBALS['DAH']['backup']['dir'] = dah_dir() . DS . 'storage' . DS . 'app' . DS . 'Dahiinn_backup_P1_S1_' . gmdate('Ymd_His');
    }
    $to = $GLOBALS['DAH']['backup']['dir'] . DS . str_replace('/', DS, $rel);
    if (!is_dir(dirname($to))) {
        @mkdir(dirname($to), 0777, true);
    }
    if (@copy($path, $to)) {
        $GLOBALS['DAH']['backup']['count']++;
    }
}

/* Writes one application file. Adds the locked ID header comment, keeps a backup of an older version, records the file for the manifest. */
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
    dah_backup($path, $rel);
    if (file_put_contents($path, $content) === false) {
        dah_fail('Could not write ' . $path);
    }

    $GLOBALS['DAH']['manifest'][] = ['id' => $id, 'path' => $rel, 'purpose' => $purpose];
    return $id;
}

/* ------------------------------------------------------------------ */
/* Command line options                                                */
/* ------------------------------------------------------------------ */

function dah_usage(): void
{
    dah_say('Dahiinn installer - Phase ' . DAH_PHASE . ', Sub-phase ' . DAH_SUB . ' (version ' . DAH_VERSION . ', ' . DAH_REVISION . ')');
    dah_say('This is an UPGRADE of sub-phase 1.1. It needs the 1.1 project that is already installed.');
    dah_say();
    dah_say('Usage:  php ' . DAH_INSTALLER_FILE . ' [options]');
    dah_say();
    dah_say('  --dir=PATH            project folder (default C:\\Laragon\\www\\DahiInn)');
    dah_say('  --db-name=NAME        database name (default: taken from the project .env, else Dahiinn_v1)');
    dah_say('  --db-host=HOST        MySQL host (default: from .env)');
    dah_say('  --db-port=PORT        MySQL port (default: from .env)');
    dah_say('  --db-user=USER        MySQL user (default: from .env)');
    dah_say('  --db-pass=PASSWORD    MySQL password (default: from .env)');
    dah_say('  --no-demo             do not create missing demo data (same meaning as in 1.1)');
    dah_say('  --files-only          write the application files only (no migration, no database step)');
    dah_say('  --check               do not install: run php -l on every generated PHP file, list route names,');
    dah_say('                        view references and duplicate paths');
    dah_say('  --help                show this text');
}

function dah_parse_args(array $argv): array
{
    $defaultDir = dah_is_windows() ? 'C:\\Laragon\\www\\DahiInn' : (getcwd() . DS . 'DahiInn');
    $o = [
        'dir' => $defaultDir,
        'db-name' => null,
        'db-host' => null,
        'db-port' => null,
        'db-user' => null,
        'db-pass' => null,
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
    return $o;
}

/* Reads KEY=VALUE lines of the project .env (quotes removed). */
function dah_read_env(string $dir): array
{
    $file = $dir . DS . '.env';
    $out = [];
    if (!is_file($file)) {
        return $out;
    }
    foreach (preg_split('/\R/', (string) file_get_contents($file)) as $line) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*)$/', $line, $m)) {
            $out[$m[1]] = trim($m[2], " \t\"'");
        }
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/* Checks                                                              */
/* ------------------------------------------------------------------ */

function dah_check_environment(): void
{
    dah_head('Checking your PC');
    if (!function_exists('proc_open')) {
        dah_fail('The PHP function proc_open is disabled in php.ini (disable_functions). The installer needs it to run artisan.');
    }
    if (version_compare(PHP_VERSION, '8.2.0', '<')) {
        dah_fail('PHP ' . PHP_VERSION . ' is too old. Dahiinn needs PHP 8.2 or newer.');
    }
    dah_ok('PHP ' . PHP_VERSION . ' (' . PHP_BINARY . ')');
    foreach (['mbstring', 'openssl', 'pdo_mysql', 'fileinfo', 'ctype', 'tokenizer', 'json'] as $ext) {
        if (!extension_loaded($ext)) {
            dah_fail('The PHP extension "' . $ext . '" is not enabled. In Laragon: right-click the window > PHP > Extensions, tick it, open a NEW terminal and run again.');
        }
    }
    dah_ok('Required PHP extensions are enabled.');
}

/* The 1.1 project must be there: Laravel files, vendor folder and the .env file. */
function dah_require_project(string $dir): void
{
    dah_head('Checking the project folder');
    foreach (['artisan', 'vendor' . DS . 'autoload.php', '.env', 'app' . DS . 'Support' . DS . 'TenantContext.php'] as $must) {
        if (!file_exists($dir . DS . $must)) {
            dah_fail('The folder ' . $dir . ' does not hold the sub-phase 1.1 project (missing: ' . $must . '). '
                . 'Run the sub-phase 1.1 installer first: php Dahiinn_P1_S1_001_LOCKED.php. If your project is in another folder, add --dir=THAT\\FOLDER.');
        }
    }
    dah_ok('Sub-phase 1.1 project found in ' . $dir);
}

function dah_db_connect(array $o): PDO
{
    $dsn = 'mysql:host=' . $o['db-host'] . ';port=' . $o['db-port'] . ';dbname=' . $o['db-name'] . ';charset=utf8mb4';
    return new PDO($dsn, (string) $o['db-user'], (string) $o['db-pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
}

/* Fills the database options from the project .env where the command line gave none, then connects. */
function dah_db_open(array &$o, array $env): PDO
{
    dah_head('MySQL database');
    $o['db-name'] = $o['db-name'] ?? ($env['DB_DATABASE'] ?? 'Dahiinn_v1');
    $o['db-host'] = $o['db-host'] ?? ($env['DB_HOST'] ?? '127.0.0.1');
    $o['db-port'] = $o['db-port'] ?? ($env['DB_PORT'] ?? '3306');
    $o['db-user'] = $o['db-user'] ?? ($env['DB_USERNAME'] ?? 'root');
    $o['db-pass'] = $o['db-pass'] ?? ($env['DB_PASSWORD'] ?? '');
    try {
        $pdo = dah_db_connect($o);
    } catch (PDOException $e) {
        dah_say('  [FAIL] Could not connect to database ' . $o['db-name'] . ' at ' . $o['db-host'] . ':' . $o['db-port'] . ' as user "' . $o['db-user'] . '".');
        dah_say('         MySQL said: ' . $e->getMessage());
        dah_say();
        dah_say('  What to do: in Laragon press "Start All" and wait until MySQL shows as running, then run the same command again.');
        exit(1);
    }
    dah_ok('Connected to database ' . $o['db-name'] . '.');
    return $pdo;
}

/* Stops if the project is newer than this installer, or older than 1.1. */
function dah_guard_version(string $dir, ?PDO $pdo): void
{
    $fileV = dah_marker_read($dir)['version'] ?? null;
    $dbV = $pdo ? dah_db_marker_read($pdo) : null;

    foreach (['storage/app/Dahiinn_version.json' => $fileV, 'database table dahiinn_meta' => $dbV] as $where => $v) {
        if ($v !== null && version_compare((string) $v, DAH_VERSION, '>')) {
            dah_fail('This project is already at Dahiinn version ' . $v . ' (recorded in ' . $where . '). '
                . 'This installer is version ' . DAH_VERSION . ' and must not run over a newer one. Use the installer of the newest sub-phase you have.');
        }
    }
    $have = $fileV ?? $dbV;
    if ($have === null || version_compare((string) $have, '1.1', '<')) {
        dah_fail('No sub-phase 1.1 version marker was found. Run the sub-phase 1.1 installer first.');
    }
    dah_ok('Existing Dahiinn version ' . $have . ' found; upgrading to ' . DAH_VERSION . '.');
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
    $path = $dir . DS . 'Dahiinn_P1_S2_003_LOCKED.txt';
    $lines = [
        'Dahiinn P1.S2 ID-0003 LOCKED ' . DAH_REVISION . ' - manifest of generated files',
        'Version ' . DAH_VERSION . ', written (UTC) ' . gmdate('Y-m-d H:i:s'),
        'ID-0001  ' . DAH_INSTALLER_FILE . '  -  the installer itself',
        'ID-0002  Dahiinn_P1_S2_002_LOCKED.txt  -  the command guide',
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

/* ====================================================================== */
/* Foundation files of sub-phase 1.2                                       */
/* ====================================================================== */

function dah_files_core(): void
{
    dah_head('Writing identity foundation (tables, rules, services, middleware)');

    dah_put('database/migrations/2026_10_24_100100_create_dahiinn_identity_tables.php', <<<'ST_EOF'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Sub-phase 1.2: identity tables.
 |  - users: password age, failed-login counter, temporary lock, last sign-in address
 |  - login_history: who signed in (or tried to), when, from which address and device (append-only)
 |  - permission_grants: per hotel account, per role or per user, per screen and action, with a property scope
 | Every step checks before it creates, so running it twice is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $t) {
                if (!Schema::hasColumn('users', 'password_changed_at')) {
                    $t->timestamp('password_changed_at')->nullable();
                }
                if (!Schema::hasColumn('users', 'failed_login_count')) {
                    $t->unsignedSmallInteger('failed_login_count')->default(0);
                }
                if (!Schema::hasColumn('users', 'locked_until')) {
                    $t->timestamp('locked_until')->nullable();
                }
                if (!Schema::hasColumn('users', 'last_login_ip')) {
                    $t->string('last_login_ip', 45)->nullable();
                }
            });
        }

        if (!Schema::hasTable('login_history')) {
            Schema::create('login_history', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('user_id')->nullable()->index();
                $t->string('user_code', 190)->nullable()->index();   // what was typed, even for unknown users
                $t->string('event', 30)->index();                    // success|failed|locked|blocked|logout|timeout|password_changed|password_reset
                $t->string('reason', 255)->nullable();
                $t->string('ip', 45)->nullable();
                $t->string('user_agent', 255)->nullable();
                $t->string('browser', 40)->nullable();
                $t->string('os', 40)->nullable();
                $t->string('device', 20)->nullable();                // desktop|mobile|tablet
                $t->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (!Schema::hasTable('permission_grants')) {
            Schema::create('permission_grants', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->string('subject_type', 10);                      // role | user
                $t->string('subject', 60);                           // role key, or user id
                $t->string('screen', 60);
                $t->string('action', 20);                            // view|add|edit|delete|approve|print|export|import
                $t->boolean('allowed')->default(true);
                $t->string('scope', 10)->default('all');             // this | selected | all
                $t->uuid('granted_by')->nullable();
                $t->timestamps();
                $t->unique(['hotel_account_id', 'subject_type', 'subject', 'screen', 'action'], 'uq_permission_grant');
                $t->foreign('hotel_account_id')->references('id')->on('hotel_accounts')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_grants');
        Schema::dropIfExists('login_history');
    }
};
ST_EOF, 'Migration: login_history, permission_grants, password age and lock columns on users');

    dah_put('app/Support/Screens.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * Catalogue of screens and the actions each one has. Permissions are given per screen and per action.
 * Later sub-phases add their screens here (reservations, front desk, housekeeping ...).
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

    public static function all(): array
    {
        return [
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
        ];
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
ST_EOF, 'Helper: catalogue of screens and actions (permissions are per screen and action)');

    dah_put('app/Support/ScopeLevel.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * The property reach of a permission: none < this < selected < all.
 *   this     = the home property only
 *   selected = the properties assigned to the person (plus the home property)
 *   all      = every property the person's own scope allows (the whole chain for chain-level people)
 */
class ScopeLevel
{
    public const LEVELS = ['none' => 0, 'this' => 1, 'selected' => 2, 'all' => 3];

    public const LABELS = [
        'this' => 'This property',
        'selected' => 'Selected properties',
        'all' => 'All properties of the chain',
    ];

    public static function rank(string $level): int
    {
        return self::LEVELS[$level] ?? 0;
    }

    public static function min(string $a, string $b): string
    {
        return self::rank($a) <= self::rank($b) ? $a : $b;
    }

    public static function valid(?string $level): bool
    {
        return $level !== null && $level !== 'none' && isset(self::LEVELS[$level]);
    }

    /** The widest reach a person (or a role) with this scope can ever have. */
    public static function forScope(string $scope): string
    {
        return match ($scope) {
            'platform', 'account' => 'all',
            'properties' => 'selected',
            'property' => 'this',
            default => 'none',
        };
    }
}
ST_EOF, 'Helper: property reach levels (none, this, selected, all)');

    dah_put('app/Support/PermissionDefaults.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * What each role may do before anybody changes anything: [screen => [actions]].
 * The reach (property scope) of a default permission is the widest reach the role has.
 * An owner can change these per role and per person on the Roles & Permissions screen; those changes are
 * stored as grants (see PermissionService) and never edit this file.
 */
class PermissionDefaults
{
    public static function forRole(string $role): array
    {
        $screens = Screens::all();
        $full = [];
        foreach ($screens as $key => $s) {
            $full[$key] = $s['actions'];
        }

        return match ($role) {
            'chain_owner' => $full,

            'regional_manager', 'group_accountant', 'group_purchasing_manager', 'group_revenue_manager' => [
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
            ],

            'hr_manager' => [
                'users' => ['view', 'add', 'edit'],
            ],

            default => [],
        };
    }

    public static function allows(string $role, string $screen, string $action): bool
    {
        return in_array($action, self::forRole($role)[$screen] ?? [], true);
    }
}
ST_EOF, 'Helper: default permissions of every role');

    dah_put('app/Support/PasswordPolicy.php', <<<'ST_EOF'
<?php

namespace App\Support;

/**
 * Password rules for every sign-in: at least N characters (default 10), upper and lower case letters and a digit,
 * not the User ID, not a very common password. generate() makes temporary passwords that satisfy these rules.
 */
class PasswordPolicy
{
    private const COMMON = [
        'password', 'password1', 'password123', 'qwerty', 'qwertyuiop', 'letmein', 'welcome', 'welcome1', 'admin', 'administrator',
        'iloveyou', 'abc123', 'monkey', 'dragon', 'hotel', 'hotel123', 'dahiinn', 'changeme', 'passw0rd', 'p@ssw0rd',
    ];

    public static function minLength(): int
    {
        $n = function_exists('config') ? (int) config('dahiinn.security.password_min_length', 10) : 10;
        return max(8, $n);
    }

    public static function hint(): string
    {
        return 'At least ' . self::minLength() . ' characters, with an upper case letter, a lower case letter and a digit. '
            . 'It must not contain your User ID.';
    }

    /** Returns a list of plain-language problems; an empty list means the password is acceptable. */
    public static function errors(string $password, ?string $userCode = null): array
    {
        $e = [];
        if (mb_strlen($password) < self::minLength()) {
            $e[] = 'The password must have at least ' . self::minLength() . ' characters.';
        }
        if (mb_strlen($password) > 100) {
            $e[] = 'The password must have at most 100 characters.';
        }
        if (!preg_match('/\p{Ll}/u', $password)) {
            $e[] = 'The password needs at least one lower case letter.';
        }
        if (!preg_match('/\p{Lu}/u', $password)) {
            $e[] = 'The password needs at least one upper case letter.';
        }
        if (!preg_match('/\d/', $password)) {
            $e[] = 'The password needs at least one digit.';
        }
        $code = $userCode !== null ? mb_strtolower(trim($userCode)) : '';
        if ($code !== '' && mb_strlen($code) >= 3 && mb_strpos(mb_strtolower($password), $code) !== false) {
            $e[] = 'The password must not contain your User ID.';
        }
        if (in_array(mb_strtolower($password), self::COMMON, true)) {
            $e[] = 'This password is too common. Choose another one.';
        }
        return $e;
    }

    /** A random temporary password that passes errors(). Letters that look alike (I, l, O, 0) are left out. */
    public static function generate(int $length = 14): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digit = '23456789';
        $all = $upper . $lower . $digit;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digit[random_int(0, strlen($digit) - 1)],
        ];
        $length = max($length, self::minLength() + 2);
        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }
}
ST_EOF, 'Helper: password rules and temporary password generator');

    dah_put('app/Services/PermissionService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\User;
use App\Support\PermissionDefaults;
use App\Support\Roles;
use App\Support\ScopeLevel;
use App\Support\Screens;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Who may do what, where.
 *
 * Order of decision for a person, a screen and an action:
 *   1. the person's own grant (stored)          - set by a manager ranked above him
 *   2. the grant of his role in his hotel account (stored)
 *   3. the built-in default of the role (PermissionDefaults)
 * The result is a reach (none, this, selected, all) that can never be wider than the person's own scope
 * (a front desk agent of one property can never reach another property, whatever a grant says).
 * Platform owners (rank 90 and 100) may do everything inside the hotel workspace they have opened.
 */
class PermissionService
{
    /** accountId => ["type|subject|screen|action" => ['allowed' => bool, 'scope' => string]] */
    private static array $grants = [];

    /** Forget the loaded grants (after every change, and between tests). */
    public static function flush(): void
    {
        self::$grants = [];
    }

    private function grantsFor(string $accountId): array
    {
        if (!isset(self::$grants[$accountId])) {
            $map = [];
            foreach (DB::table('permission_grants')->where('hotel_account_id', $accountId)->get() as $r) {
                $map[$r->subject_type . '|' . $r->subject . '|' . $r->screen . '|' . $r->action] = [
                    'allowed' => (bool) $r->allowed,
                    'scope' => (string) $r->scope,
                ];
            }
            self::$grants[$accountId] = $map;
        }
        return self::$grants[$accountId];
    }

    /** The hotel account whose grants apply: the person's own, or the open workspace of a platform owner. */
    public function accountOf(User $u): ?string
    {
        if ($u->scope === 'platform') {
            return app(TenantContext::class)->accountId();
        }
        return !empty($u->hotel_account_id) ? (string) $u->hotel_account_id : null;
    }

    /** The widest reach this person can ever have. */
    public function userMax(User $u): string
    {
        return ScopeLevel::forScope((string) $u->scope);
    }

    /**
     * One cell of the matrix: ['allowed' => bool, 'scope' => string, 'source' => 'user'|'role'|'default'].
     * With $user = null only the role level is looked at.
     */
    public function cell(string $roleKey, ?User $user, string $screen, string $action, ?string $accountId): array
    {
        if ($accountId !== null) {
            $g = $this->grantsFor($accountId);
            if ($user !== null) {
                $k = 'user|' . $user->id . '|' . $screen . '|' . $action;
                if (isset($g[$k])) {
                    return $g[$k] + ['source' => 'user'];
                }
            }
            $k = 'role|' . $roleKey . '|' . $screen . '|' . $action;
            if (isset($g[$k])) {
                return $g[$k] + ['source' => 'role'];
            }
        }
        return [
            'allowed' => PermissionDefaults::allows($roleKey, $screen, $action),
            'scope' => ScopeLevel::forScope(Roles::scopeOf($roleKey)),
            'source' => 'default',
        ];
    }

    /** The reach of this person for one screen and action: none, this, selected or all. */
    public function level(User $u, string $screen, string $action): string
    {
        if (!Screens::has($screen, $action)) {
            return 'none';
        }
        if ($u->scope === 'platform') {
            return (int) $u->rank >= 90 ? 'all' : 'none';
        }
        if ($u->scope === 'network' || empty($u->hotel_account_id)) {
            return 'none';
        }

        $cell = $this->cell((string) $u->role_key, $u, $screen, $action, (string) $u->hotel_account_id);
        if (!$cell['allowed'] || !ScopeLevel::valid($cell['scope'])) {
            return 'none';
        }
        return ScopeLevel::min($cell['scope'], $this->userMax($u));
    }

    public function can(?User $u, string $screen, string $action = 'view'): bool
    {
        return $u !== null && $this->level($u, $screen, $action) !== 'none';
    }

    /** Ids of the properties this permission reaches (live properties of the person's hotel account only). */
    public function propertyIds(User $u, string $screen, string $action): array
    {
        $level = $this->level($u, $screen, $action);
        $accountId = $this->accountOf($u);
        if ($level === 'none' || $accountId === null) {
            return [];
        }

        $valid = DB::table('properties')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->pluck('id')->map(fn ($i) => (string) $i)->all();

        if ($level === 'all' && in_array($u->scope, ['platform', 'account'], true)) {
            return $valid;
        }

        $ids = [];
        if (!empty($u->home_property_id)) {
            $ids[] = (string) $u->home_property_id;
        }
        if ($level !== 'this') {
            foreach (DB::table('user_property_access')->where('user_id', $u->id)->pluck('property_id') as $pid) {
                $ids[] = (string) $pid;
            }
        }
        return array_values(array_intersect(array_unique($ids), $valid));
    }

    public function allowsProperty(User $u, string $screen, string $action, ?string $propertyId): bool
    {
        return $propertyId !== null && in_array((string) $propertyId, $this->propertyIds($u, $screen, $action), true);
    }

    /* ------------------------------------------------------------------ */
    /* Changing grants                                                      */
    /* ------------------------------------------------------------------ */

    /**
     * Saves the matrix of one role or one person.
     * $matrix = [screen => ['scope' => this|selected|all, 'actions' => [action, ...]]]
     *
     * Rules, enforced here and not only on the screen:
     *  - a role may be changed only by someone who ranks above it and has "Roles & Permissions: edit" for all properties;
     *  - a person may be changed only by someone who may manage him (rank, scope, never himself);
     *  - the actor can only change a cell he holds himself, and never gives a wider reach than his own;
     *  - a cell that equals the default is stored as "no grant", so resetting is always clean.
     * Returns the number of grants that were added, changed or removed.
     */
    public function saveMatrix(User $actor, string $accountId, string $subjectType, string $subject, array $matrix): int
    {
        [$roleKey, $target, $naturalMax] = $this->subjectInfo($actor, $accountId, $subjectType, $subject);
        $changed = 0;

        foreach (Screens::all() as $screen => $def) {
            $row = $matrix[$screen] ?? [];
            $postedScope = (string) ($row['scope'] ?? 'all');
            $postedActions = array_map('strval', (array) ($row['actions'] ?? []));

            foreach ($def['actions'] as $action) {
                $mine = $this->level($actor, $screen, $action);
                if ($mine === 'none') {
                    continue;
                }
                $cur = $this->cell($roleKey, $target, $screen, $action, $accountId);
                $curScope = ScopeLevel::min(ScopeLevel::valid($cur['scope']) ? $cur['scope'] : 'none', $naturalMax);
                if ($cur['allowed'] && ScopeLevel::rank($curScope) > ScopeLevel::rank($mine)) {
                    continue; // reaches further than the actor himself: not his to change
                }

                $want = in_array($action, $postedActions, true);
                $scope = ScopeLevel::valid($postedScope) ? $postedScope : 'all';
                $scope = ScopeLevel::min(ScopeLevel::min($scope, $mine), $naturalMax);
                if ($want && $scope === 'none') {
                    continue;
                }

                $base = $subjectType === 'user'
                    ? $this->cell($roleKey, null, $screen, $action, $accountId)
                    : ['allowed' => PermissionDefaults::allows($roleKey, $screen, $action), 'scope' => $naturalMax];
                $baseScope = ScopeLevel::min(ScopeLevel::valid($base['scope']) ? $base['scope'] : 'none', $naturalMax);

                $same = ($want === (bool) $base['allowed']) && (!$want || $scope === $baseScope);
                $key = [
                    'hotel_account_id' => $accountId,
                    'subject_type' => $subjectType,
                    'subject' => $subject,
                    'screen' => $screen,
                    'action' => $action,
                ];

                if ($same) {
                    if (DB::table('permission_grants')->where($key)->delete() > 0) {
                        $changed++;
                    }
                    continue;
                }

                $values = ['allowed' => $want ? 1 : 0, 'scope' => $want ? $scope : 'all', 'granted_by' => (string) $actor->id];
                $existing = DB::table('permission_grants')->where($key)->first();
                if ($existing) {
                    if ((int) $existing->allowed !== $values['allowed'] || $existing->scope !== $values['scope']) {
                        DB::table('permission_grants')->where($key)->update($values + ['updated_at' => gmdate('Y-m-d H:i:s')]);
                        $changed++;
                    }
                } else {
                    DB::table('permission_grants')->insert($key + $values + [
                        'id' => (string) Str::uuid(),
                        'created_at' => gmdate('Y-m-d H:i:s'),
                        'updated_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                    $changed++;
                }
            }
        }

        self::flush();
        return $changed;
    }

    /** Removes the stored grants of one role or person (only the cells the actor may change). Returns the number removed. */
    public function resetSubject(User $actor, string $accountId, string $subjectType, string $subject): int
    {
        $this->subjectInfo($actor, $accountId, $subjectType, $subject);
        $removed = 0;
        foreach (Screens::all() as $screen => $def) {
            foreach ($def['actions'] as $action) {
                if ($this->level($actor, $screen, $action) === 'none') {
                    continue;
                }
                $removed += DB::table('permission_grants')->where([
                    'hotel_account_id' => $accountId,
                    'subject_type' => $subjectType,
                    'subject' => $subject,
                    'screen' => $screen,
                    'action' => $action,
                ])->delete();
            }
        }
        self::flush();
        return $removed;
    }

    /** Checks who may change this subject. Returns [role key, target user or null, the subject's widest reach]. */
    private function subjectInfo(User $actor, string $accountId, string $subjectType, string $subject): array
    {
        if ($this->accountOf($actor) !== $accountId) {
            throw new AuthorizationException('That hotel account is not yours.');
        }

        if ($subjectType === 'role') {
            $def = Roles::all()[$subject] ?? null;
            if (!$def || in_array($def['scope'], ['platform', 'network'], true)) {
                throw new AuthorizationException('That role cannot be changed here.');
            }
            if ((int) $def['rank'] >= (int) $actor->rank) {
                throw new AuthorizationException('You can only change roles ranked below you.');
            }
            if ($this->level($actor, 'roles', 'edit') !== 'all') {
                throw new AuthorizationException('Changing a role needs permission for all properties.');
            }
            return [$subject, null, ScopeLevel::forScope($def['scope'])];
        }

        if ($subjectType === 'user') {
            $target = User::query()->find($subject);
            if (!$target || !app(AccessPolicy::class)->canManageUser($actor, $target, 'edit')) {
                throw new AuthorizationException('You cannot change the permissions of this person.');
            }
            return [(string) $target->role_key, $target, $this->userMax($target)];
        }

        throw new AuthorizationException('Unknown subject type.');
    }
}
ST_EOF, 'Service: permission engine (screen, action, property reach, grants per role and per person)');

    dah_put('app/Services/AccessPolicy.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\User;
use App\Support\Roles;
use App\Support\ScopeLevel;
use Illuminate\Support\Facades\DB;

/**
 * The rank rule and the property reach for people:
 *  - you may manage only people ranked below you, never yourself (your own data: Account page);
 *  - only people of your own hotel account (a platform owner: of the hotel workspace he has opened);
 *  - only people whose properties are all inside your reach for that screen and action.
 * One query builds the answer, so the list screens and the single-person checks can never disagree.
 */
class AccessPolicy
{
    public function __construct(private PermissionService $perm)
    {
    }

    /**
     * The people this actor may see (or act on) for a screen and an action.
     * Returns an Eloquent query that can be filtered, counted and paginated.
     */
    public function visibleUsers(User $actor, string $screen = 'users', string $action = 'view', bool $withTrashed = false)
    {
        $q = $withTrashed ? User::withTrashed() : User::query();
        $accountId = $this->perm->accountOf($actor);
        $level = $this->perm->level($actor, $screen, $action);

        if ($accountId === null || $level === 'none') {
            return $q->whereRaw('1 = 0');
        }

        $q->where('users.hotel_account_id', $accountId)
            ->where('users.rank', '<', (int) $actor->rank)
            ->whereNotIn('users.scope', ['platform', 'network']);

        // Chain-level people (and platform owners inside a workspace) with the widest reach see the whole account.
        if ($level === 'all' && in_array($actor->scope, ['platform', 'account'], true)) {
            return $q;
        }

        $ids = $this->perm->propertyIds($actor, $screen, $action);
        if (!$ids) {
            return $q->whereRaw('1 = 0');
        }

        return $q->where(function ($w) use ($ids) {
            // People of one property: that property must be inside the reach.
            $w->where(function ($a) use ($ids) {
                $a->where('users.scope', 'property')->whereIn('users.home_property_id', $ids);
            })
            // People of several properties: every one of their properties must be inside the reach.
            ->orWhere(function ($b) use ($ids) {
                $b->where('users.scope', 'properties')
                    ->where(function ($h) use ($ids) {
                        $h->whereNull('users.home_property_id')->orWhereIn('users.home_property_id', $ids);
                    })
                    ->whereExists(function ($s) {
                        $s->select(DB::raw(1))->from('user_property_access')->whereColumn('user_property_access.user_id', 'users.id');
                    })
                    ->whereNotExists(function ($s) use ($ids) {
                        $s->select(DB::raw(1))->from('user_property_access')
                            ->whereColumn('user_property_access.user_id', 'users.id')
                            ->whereNotIn('user_property_access.property_id', $ids);
                    });
            });
        });
    }

    /** May this actor do this ("view", "edit", "add", "delete") to this person? Never to himself. */
    public function canManageUser(User $actor, User $target, string $action = 'edit', bool $withTrashed = false): bool
    {
        if ((string) $actor->id === (string) $target->id) {
            return false;
        }
        return $this->visibleUsers($actor, 'users', $action, $withTrashed)->whereKey($target->id)->exists();
    }

    /**
     * Roles this actor may give: ranked below him, hotel roles only, and not reaching wider than his own permission.
     * Guests are created by the booking process, not here.
     */
    public function assignableRoles(User $actor, string $action = 'add'): array
    {
        $level = $this->perm->level($actor, 'users', $action);
        if ($level === 'none') {
            return [];
        }
        $out = [];
        foreach (Roles::all() as $key => $def) {
            if (in_array($def['scope'], ['platform', 'network'], true) || $key === 'guest') {
                continue;
            }
            if ((int) $def['rank'] >= (int) $actor->rank) {
                continue;
            }
            if (ScopeLevel::rank(ScopeLevel::forScope($def['scope'])) > ScopeLevel::rank($level)) {
                continue;
            }
            $out[$key] = $def;
        }
        return $out;
    }

    /** Roles whose permissions this actor may edit: hotel roles ranked below him (only with "all properties" reach). */
    public function editableRoles(User $actor): array
    {
        $out = [];
        foreach (Roles::all() as $key => $def) {
            if (in_array($def['scope'], ['platform', 'network'], true)) {
                continue;
            }
            if ((int) $def['rank'] < (int) $actor->rank) {
                $out[$key] = $def;
            }
        }
        return $out;
    }

    public function canEditRole(User $actor, string $roleKey): bool
    {
        return isset($this->editableRoles($actor)[$roleKey]) && $this->perm->level($actor, 'roles', 'edit') === 'all';
    }

    /** Properties this actor may assign to people (id, name, city, status). */
    public function propertyChoices(User $actor, string $action = 'add'): array
    {
        $ids = $this->perm->propertyIds($actor, 'users', $action);
        if (!$ids) {
            return [];
        }
        return DB::table('properties')->whereIn('id', $ids)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'city', 'status'])->all();
    }
}
ST_EOF, 'Service: rank rule and property reach for people (who may be seen and changed)');

    dah_put('app/Services/LoginHistoryService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sign-in history: every sign-in, failed attempt, lock, block, sign-out, idle timeout and password change,
 * with the time (UTC), the network address and the device. Rows are only ever added, never changed.
 */
class LoginHistoryService
{
    public const EVENTS = [
        'success' => 'Signed in',
        'failed' => 'Wrong password or User ID',
        'locked' => 'Locked after too many wrong passwords',
        'blocked' => 'Refused (account not active or locked)',
        'logout' => 'Signed out',
        'timeout' => 'Signed out after being idle',
        'password_changed' => 'Password changed',
        'password_reset' => 'Password reset by a manager',
    ];

    public function __construct(private AccessPolicy $policy, private PermissionService $perm)
    {
    }

    /** Browser, operating system and device type from a User-Agent text. Simple and good enough for a history list. */
    public static function parseAgent(?string $ua): array
    {
        $ua = (string) $ua;
        if ($ua === '') {
            return [null, null, null];
        }

        $browser = 'Other';
        foreach ([
            'Edge' => '/\bEdg(?:e|A|iOS)?\//',
            'Opera' => '/\b(?:OPR|Opera)\//',
            'Firefox' => '/\b(?:Firefox|FxiOS)\//',
            'Chrome' => '/\b(?:Chrome|CriOS)\//',
            'Safari' => '/\bSafari\//',
            'Internet Explorer' => '/\b(?:MSIE |Trident\/)/',
        ] as $name => $re) {
            if (preg_match($re, $ua)) {
                $browser = $name;
                break;
            }
        }

        $os = 'Other';
        foreach ([
            'Windows' => '/Windows NT/',
            'Android' => '/Android/',
            'iOS' => '/\b(?:iPhone|iPad|iPod)\b/',
            'macOS' => '/Mac OS X|Macintosh/',
            'Linux' => '/Linux|X11/',
        ] as $name => $re) {
            if (preg_match($re, $ua)) {
                $os = $name;
                break;
            }
        }

        $device = 'desktop';
        if (preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua)) {
            $device = 'tablet';
        } elseif (preg_match('/Mobi|iPhone|iPod|Android/i', $ua)) {
            $device = 'mobile';
        }

        return [$browser, $os, $device];
    }

    /** Adds one row. A problem here must never stop a sign-in, so errors are reported and swallowed. */
    public function record(string $event, ?User $user, ?string $typedCode, ?Request $request = null, ?string $reason = null): void
    {
        try {
            $ua = $request ? mb_substr((string) $request->userAgent(), 0, 255) : null;
            [$browser, $os, $device] = self::parseAgent($ua);

            DB::table('login_history')->insert([
                'id' => (string) Str::uuid(),
                'hotel_account_id' => $user && !empty($user->hotel_account_id) ? (string) $user->hotel_account_id : null,
                'user_id' => $user ? (string) $user->id : null,
                'user_code' => $user ? (string) $user->user_code : ($typedCode !== null ? mb_substr($typedCode, 0, 190) : null),
                'event' => $event,
                'reason' => $reason !== null ? mb_substr($reason, 0, 255) : null,
                'ip' => $request ? $request->ip() : null,
                'user_agent' => $ua,
                'browser' => $browser,
                'os' => $os,
                'device' => $device,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** The last events of one person (for his own Account page). */
    public function recentFor(User $user, int $limit = 15): array
    {
        return DB::table('login_history')->where('user_id', $user->id)->orderByDesc('created_at')->limit($limit)->get()->all();
    }

    /**
     * Sign-in history a manager may see: his own events and those of the people he may view
     * (rank below him, inside his reach). Returns a query ready for filters and paging.
     */
    public function listFor(User $actor, array $f = [])
    {
        $accountId = $this->perm->accountOf($actor);
        $q = DB::table('login_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.user_id')
            ->select('h.*', 'u.name as user_name', 'u.role_key as user_role');

        if ($accountId === null || $this->perm->level($actor, 'login_history', 'view') === 'none') {
            return $q->whereRaw('1 = 0');
        }

        $visible = $this->policy->visibleUsers($actor, 'login_history', 'view', true)->select('users.id');
        $q->where('h.hotel_account_id', $accountId)
            ->where(function ($w) use ($visible, $actor) {
                $w->whereIn('h.user_id', $visible)->orWhere('h.user_id', (string) $actor->id);
            });

        return $this->applyFilters($q, $f);
    }

    /** Everything on the platform (platform console only). */
    public function listAll(array $f = [])
    {
        $q = DB::table('login_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.user_id')
            ->leftJoin('hotel_accounts as a', 'a.id', '=', 'h.hotel_account_id')
            ->select('h.*', 'u.name as user_name', 'u.role_key as user_role', 'a.name as account_name');
        return $this->applyFilters($q, $f);
    }

    private function applyFilters($q, array $f)
    {
        $text = trim((string) ($f['q'] ?? ''));
        if ($text !== '') {
            $q->where(function ($w) use ($text) {
                $w->where('h.user_code', 'like', '%' . $text . '%')->orWhere('u.name', 'like', '%' . $text . '%');
            });
        }
        $event = (string) ($f['event'] ?? '');
        if ($event !== '' && isset(self::EVENTS[$event])) {
            $q->where('h.event', $event);
        }
        $from = (string) ($f['from'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $q->where('h.created_at', '>=', $from . ' 00:00:00');
        }
        $to = (string) ($f['to'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $q->where('h.created_at', '<=', $to . ' 23:59:59');
        }
        return $q->orderByDesc('h.created_at');
    }
}
ST_EOF, 'Service: sign-in history (address, browser, device) and its lists');

    dah_put('app/Services/LoginService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The sign-in decision. The controller only starts the session when this returns ok.
 *  - at most 5 attempts per minute for the same User ID from the same address (throttle);
 *  - 10 wrong passwords in a row lock that login for 15 minutes (both numbers can be changed in config/dahiinn.php);
 *  - the reason a login is refused (suspended, blocked, locked ...) is shown only AFTER the correct password,
 *    so nobody can find out which User IDs exist or what state they are in;
 *  - every outcome is written to the sign-in history.
 */
class LoginService
{
    public function __construct(
        private StatusService $status,
        private AuditService $audit,
        private LoginHistoryService $history
    ) {
    }

    public function throttleKey(string $login, ?string $ip): string
    {
        return 'dahiinn-login:' . mb_strtolower(trim($login)) . '|' . $ip;
    }

    private function fail(string $message): array
    {
        return ['ok' => false, 'user' => null, 'message' => $message];
    }

    /** @return array{ok: bool, user: ?User, message: ?string} */
    public function attempt(Request $request, string $login, string $password): array
    {
        $login = trim($login);
        $key = $this->throttleKey($login, $request->ip());
        $maxFails = max(3, (int) config('dahiinn.security.max_failed_logins', 10));
        $lockMinutes = max(1, (int) config('dahiinn.security.lock_minutes', 15));

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->fail('Too many sign-in attempts. Please try again in ' . RateLimiter::availableIn($key) . ' seconds.');
        }

        $user = User::query()
            ->where('user_code', $login)
            ->orWhere('email', $login)
            ->orWhere('phone', $login)
            ->first();

        if (!$user || !Hash::check($password, (string) $user->password)) {
            RateLimiter::hit($key, 60);

            if ($user) {
                $count = (int) $user->failed_login_count + 1;
                $update = ['failed_login_count' => $count];
                $locked = $count >= $maxFails;
                if ($locked) {
                    $update = ['failed_login_count' => 0, 'locked_until' => gmdate('Y-m-d H:i:s', time() + 60 * $lockMinutes)];
                }
                DB::table('users')->where('id', $user->id)->update($update);

                $this->history->record('failed', $user, $login, $request, 'wrong password');
                if ($locked) {
                    $this->history->record('locked', $user, $login, $request, 'locked for ' . $lockMinutes . ' minutes');
                    $this->audit->log('user.locked', $user, ['minutes' => $lockMinutes], $user->hotel_account_id, $user->home_property_id);
                }
            } else {
                $this->history->record('failed', null, $login, $request, 'unknown user');
            }
            return $this->fail('The User ID or the password is not correct.');
        }

        // From here on the password was correct, so the reason for a refusal may be shown.
        if ($user->locked_until !== null && $user->locked_until->isFuture()) {
            $this->history->record('blocked', $user, $login, $request, 'temporarily locked');
            return $this->fail('This login is locked for a short time after too many wrong passwords. Try again after '
                . $user->locked_until->format('H:i') . ' UTC, or ask your manager to reset your password.');
        }

        $reason = $this->status->loginBlockReason($user);
        if ($reason !== null) {
            $this->history->record('blocked', $user, $login, $request, $reason);
            return $this->fail($reason);
        }

        RateLimiter::clear($key);
        DB::table('users')->where('id', $user->id)->update([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => gmdate('Y-m-d H:i:s'),
            'last_login_ip' => $request->ip(),
        ]);
        $this->history->record('success', $user, $login, $request);
        $this->audit->log('user.login', $user, ['via' => 'password'], $user->hotel_account_id, $user->home_property_id);

        return ['ok' => true, 'user' => $user, 'message' => null];
    }
}
ST_EOF, 'Service: sign-in decision (throttle, temporary lock, status reason after correct password)');

    dah_put('app/Services/IdentityService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\User;
use App\Support\PasswordPolicy;
use App\Support\Roles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Everything that creates or changes a person's identity, in one place so the screens and the self-test use the
 * same rules: create a user, edit a user, reset a password, change your own password.
 * The rank rule and the property reach are checked here (AccessPolicy), not only on the screens.
 */
class IdentityService
{
    public function __construct(
        private AuditService $audit,
        private EventService $events,
        private AccessPolicy $policy,
        private PermissionService $perm,
        private PlanLimitService $limits,
        private LoginHistoryService $history
    ) {
    }

    /**
     * Works out the home property and the property list for a role, and checks that the actor may assign them.
     * @return array{0: ?string, 1: array}  [home property id, property ids to store in user_property_access]
     */
    private function resolveProperties(User $actor, string $roleScope, array $d, string $action): array
    {
        $allowed = $this->perm->propertyIds($actor, 'users', $action);

        if ($roleScope === 'account') {
            return [null, []];
        }

        if ($roleScope === 'property') {
            $pid = (string) ($d['home_property_id'] ?? '');
            if ($pid === '' || !in_array($pid, $allowed, true)) {
                throw new AuthorizationException('Choose a property that you are allowed to give to this person.');
            }
            return [$pid, []];
        }

        // properties
        $ids = array_values(array_unique(array_map('strval', (array) ($d['property_ids'] ?? []))));
        if (!$ids) {
            throw new InvalidArgumentException('Choose at least one property for this person.');
        }
        foreach ($ids as $id) {
            if (!in_array($id, $allowed, true)) {
                throw new AuthorizationException('One of the chosen properties is outside your own reach.');
            }
        }
        return [$ids[0], $ids];
    }

    private function storeAccess(string $userId, array $propertyIds, ?string $grantedBy): void
    {
        DB::table('user_property_access')->where('user_id', $userId)->delete();
        foreach ($propertyIds as $pid) {
            DB::table('user_property_access')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $userId,
                'property_id' => $pid,
                'granted_by' => $grantedBy,
                'created_at' => gmdate('Y-m-d H:i:s'),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Creates a person in the actor's hotel account with a temporary password that must be changed at first sign-in.
     * $d: user_code, name, email?, phone?, role_key, home_property_id? (property roles), property_ids? (several-property roles)
     * @return array{0: User, 1: string}  [the new user, the temporary password (shown once)]
     */
    public function createUser(User $actor, array $d): array
    {
        $accountId = $this->perm->accountOf($actor);
        if ($accountId === null) {
            throw new AuthorizationException('Open a hotel workspace first.');
        }

        $roles = $this->policy->assignableRoles($actor, 'add');
        $roleKey = (string) ($d['role_key'] ?? '');
        if (!isset($roles[$roleKey])) {
            throw new AuthorizationException('You cannot give this role. You can only create people ranked below you, inside your own reach.');
        }
        $def = $roles[$roleKey];
        [$home, $access] = $this->resolveProperties($actor, $def['scope'], $d, 'add');

        $code = trim((string) ($d['user_code'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $code)) {
            throw new InvalidArgumentException('The User ID needs 3 to 40 letters, digits, dots, dashes or underscores.');
        }
        if (User::withTrashed()->where('user_code', $code)->exists()) {
            throw new InvalidArgumentException('This User ID is already used.');
        }

        $this->limits->assertCanAddUser($accountId);   // RuntimeException with a clear text when the plan is full

        $password = PasswordPolicy::generate();

        $user = DB::transaction(function () use ($actor, $accountId, $d, $code, $roleKey, $def, $home, $access, $password) {
            $u = User::create([
                'hotel_account_id' => $accountId,
                'home_property_id' => $home,
                'user_code' => $code,
                'name' => trim((string) $d['name']),
                'email' => ($d['email'] ?? null) ?: null,
                'phone' => ($d['phone'] ?? null) ?: null,
                'password' => $password,
                'role_key' => $roleKey,
                'rank' => $def['rank'],
                'scope' => $def['scope'],
                'status' => 'active',
                'must_change_password' => true,
                'locale' => 'en',
                'timezone' => 'UTC',
                'created_by' => (string) $actor->id,
            ]);
            $this->storeAccess((string) $u->id, $access, (string) $actor->id);

            $this->audit->log('user.created', $u, ['user_code' => $code, 'role' => $roleKey], $accountId, $home);
            $this->events->record('user.created', ['id' => (string) $u->id, 'role' => $roleKey], $accountId, $home);
            return $u;
        });

        return [$user, $password];
    }

    /** Changes name, contact data, role and properties of a person ranked below the actor. Returns the changed field names. */
    public function updateUser(User $actor, User $target, array $d): array
    {
        if (!$this->policy->canManageUser($actor, $target, 'edit')) {
            throw new AuthorizationException('You cannot change this person.');
        }

        $roleKey = (string) ($d['role_key'] ?? $target->role_key);
        $roles = $this->policy->assignableRoles($actor, 'edit');
        if ($roleKey !== (string) $target->role_key && !isset($roles[$roleKey])) {
            throw new AuthorizationException('You cannot give this role. You can only give roles ranked below you, inside your own reach.');
        }
        $def = Roles::all()[$roleKey] ?? null;
        if (!$def) {
            throw new InvalidArgumentException('Unknown role.');
        }
        [$home, $access] = $this->resolveProperties($actor, $def['scope'], $d, 'edit');

        return DB::transaction(function () use ($actor, $target, $d, $roleKey, $def, $home, $access) {
            $target->forceFill([
                'name' => trim((string) ($d['name'] ?? $target->name)),
                'email' => array_key_exists('email', $d) ? (($d['email'] ?: null)) : $target->email,
                'phone' => array_key_exists('phone', $d) ? (($d['phone'] ?: null)) : $target->phone,
                'role_key' => $roleKey,
                'rank' => $def['rank'],
                'scope' => $def['scope'],
                'home_property_id' => $home,
            ]);
            $changed = array_keys($target->getDirty());
            $target->save();
            $this->storeAccess((string) $target->id, $access, (string) $actor->id);

            $this->audit->log('user.updated', $target, ['changed' => $changed], (string) $target->hotel_account_id, $home);
            return $changed;
        });
    }

    /** Ends every open session of a person (database sessions), except the one named in $keep. */
    private function endSessions(string $userId, ?string $keep = null): void
    {
        if (!Schema::hasTable('sessions')) {
            return;
        }
        $q = DB::table('sessions')->where('user_id', $userId);
        if ($keep !== null) {
            $q->where('id', '!=', $keep);
        }
        $q->delete();
    }

    /** A manager sets a new temporary password. The person must change it at the next sign-in. Returns the password (shown once). */
    public function resetPassword(User $actor, User $target, ?Request $request = null): string
    {
        if (!$this->policy->canManageUser($actor, $target, 'edit')) {
            throw new AuthorizationException('You cannot reset the password of this person.');
        }
        return $this->forceReset($actor, $target, $request);
    }

    /** Same, without the reach check: for the platform console, where the caller has already checked the rank rule. */
    public function forceReset(User $actor, User $target, ?Request $request = null): string
    {
        if ((string) $actor->id === (string) $target->id) {
            throw new AuthorizationException('Use the Account page to change your own password.');
        }
        if ((int) $actor->rank <= (int) $target->rank) {
            throw new AuthorizationException('You can only manage people ranked below you.');
        }

        $password = PasswordPolicy::generate();
        $target->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'password_changed_at' => null,
            'failed_login_count' => 0,
            'locked_until' => null,
            'remember_token' => Str::random(60),
        ])->save();
        $this->endSessions((string) $target->id);

        $this->history->record('password_reset', $target, (string) $target->user_code, $request, 'reset by ' . $actor->user_code);
        $this->audit->log('user.password_reset', $target, ['by' => (string) $actor->user_code], $target->hotel_account_id, $target->home_property_id);
        return $password;
    }

    /**
     * Changes your own password. Needs the current password; the new one must follow the password rules and differ.
     * All your other sessions end. Throws ValidationException with plain messages.
     */
    public function changeOwnPassword(User $user, string $current, string $new, ?Request $request = null, ?string $keepSessionId = null): void
    {
        if (!Hash::check($current, (string) $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is not correct.']);
        }
        $errors = PasswordPolicy::errors($new, (string) $user->user_code);
        if ($errors) {
            throw ValidationException::withMessages(['password' => $errors]);
        }
        if (Hash::check($new, (string) $user->password)) {
            throw ValidationException::withMessages(['password' => 'The new password must be different from the current one.']);
        }

        $user->forceFill([
            'password' => $new,
            'must_change_password' => false,
            'password_changed_at' => gmdate('Y-m-d H:i:s'),
            'failed_login_count' => 0,
            'locked_until' => null,
            'remember_token' => Str::random(60),
        ])->save();
        $this->endSessions((string) $user->id, $keepSessionId);

        $this->history->record('password_changed', $user, (string) $user->user_code, $request);
        $this->audit->log('user.password_changed', $user, [], $user->hotel_account_id, $user->home_property_id);
    }
}
ST_EOF, 'Service: create user, edit user, reset password, change own password');

    dah_put('app/Http/Middleware/IdleTimeout.php', <<<'ST_EOF'
<?php

namespace App\Http\Middleware;

use App\Services\LoginHistoryService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs a person out after a period without any click (default 30 minutes; 8 hours when "Keep me signed in" was ticked).
 * The numbers live in config/dahiinn.php (security); the Settings screen for them arrives in sub-phase 1.3.
 */
class IdleTimeout
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user && $request->hasSession()) {
            $session = $request->session();
            $minutes = $session->get('dahiinn.remembered')
                ? (int) config('dahiinn.security.idle_minutes_remembered', 480)
                : (int) config('dahiinn.security.idle_minutes', 30);
            $last = (int) $session->get('dahiinn.last_activity', time());

            if ($minutes > 0 && (time() - $last) > $minutes * 60) {
                app(LoginHistoryService::class)->record('timeout', $user, (string) $user->user_code, $request, 'idle for more than ' . $minutes . ' minutes');
                Auth::logout();
                $session->invalidate();
                $session->regenerateToken();
                return redirect()->route('login')->with('login_error', 'You were signed out because there was no activity for ' . $minutes . ' minutes. Please sign in again.');
            }
            $session->put('dahiinn.last_activity', time());
        }
        return $next($request);
    }
}
ST_EOF, 'Middleware: sign out after idle time');

    dah_put('app/Http/Middleware/EnforcePasswordChange.php', <<<'ST_EOF'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A person whose password was set by somebody else (new staff, reset) can use nothing but the
 * "Change password" page and Logout until he has chosen his own password.
 */
class EnforcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user && $user->must_change_password && !$request->routeIs('account.password', 'account.password.update', 'logout')) {
            return redirect()->route('account.password')->with('warn', 'Please choose your own password before you continue.');
        }
        return $next($request);
    }
}
ST_EOF, 'Middleware: forced password change for temporary passwords');

    dah_put('app/Http/Middleware/RequirePermission.php', <<<'ST_EOF'
<?php

namespace App\Http\Middleware;

use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Section guard, used as  dahiinn.can:users,view  - the server refuses the page whatever the menu shows. */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string $screen, string $action = 'view')
    {
        abort_unless(app(PermissionService::class)->can(Auth::user(), $screen, $action), 403, 'You do not have permission for this screen.');
        return $next($request);
    }
}
ST_EOF, 'Middleware: section guard (dahiinn.can:screen,action)');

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
            'password_changed_at' => 'datetime',
            'locked_until' => 'datetime',
            'failed_login_count' => 'integer',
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

    /** The home property, read without the tenant scope (the caller has already decided that this person may be shown). */
    public function homeProperty()
    {
        return $this->belongsTo(Property::class, 'home_property_id')->withoutGlobalScopes();
    }

    /** Assigned properties (several-property roles), read without the tenant scope. */
    public function accessProperties()
    {
        return $this->belongsToMany(Property::class, 'user_property_access', 'user_id', 'property_id')->withoutGlobalScopes();
    }
}
ST_EOF, 'Model: User (adds password age, lock, home property and access relations)');

    dah_put('config/dahiinn.php', <<<'ST_EOF'
<?php

/*
 | Dahiinn defaults. Every value here is "default, owner to confirm".
 | The real values live in the `settings` table (platform scope) and can be edited by the Platform Owner.
 | This file is only the fallback when no setting row exists.
 */
return [
    'product' => 'Dahiinn',
    'version' => '1.2',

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

    // Sign-in and password rules (sub-phase 1.2). The Settings screen for these arrives in 1.3.
    'security' => [
        'password_min_length' => 10,
        'idle_minutes' => 30,              // signed out after this many minutes without a click
        'idle_minutes_remembered' => 480,  // the same, when "Keep me signed in" was ticked
        'max_failed_logins' => 10,         // wrong passwords in a row before a temporary lock
        'lock_minutes' => 15,
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
    ],
];
ST_EOF, 'Config: defaults plus sign-in and password rules (version 1.2)');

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
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
ST_EOF, 'Bootstrap: registers the Dahiinn middleware aliases (adds idle, password, can)');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files written so far.');
}

/* ===================== END OF PART 1 of 3 - continue with part 2 ===================== */
/* ====================================================================== */
/* PART 2 of 3 - controllers, routes, pages, stylesheet, script (Dahiinn P1.S2) */
/* ====================================================================== */

function dah_files_web(): void
{
    dah_head('Writing controllers, routes, pages, stylesheet and script');

    dah_put('app/Http/Controllers/AuthController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Services\LoginHistoryService;
use App\Services\LoginService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sign in and sign out. The decision (password, throttle, temporary lock, account status) is in LoginService.
 * Every outcome is written to the sign-in history. Two-factor sign-in arrives in Phase 7.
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

    public function login(Request $request, LoginService $login)
    {
        $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $result = $login->attempt($request, (string) $request->input('login'), (string) $request->input('password'));
        if (!$result['ok']) {
            return back()->withInput($request->only('login'))->withErrors(['login' => $result['message']]);
        }

        $user = $result['user'];
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('dahiinn.last_activity', time());
        $request->session()->put('dahiinn.remembered', $request->boolean('remember'));

        // A person with a temporary password goes straight to the page where he chooses his own.
        if ($user->must_change_password) {
            return redirect()->route('account.password')->with('warn', 'Please choose your own password before you continue.');
        }
        return redirect()->intended($user->isPlatformOwner() ? route('platform.dashboard') : route('home'));
    }

    public function logout(Request $request, LoginHistoryService $history)
    {
        $user = Auth::user();
        if ($user) {
            $history->record('logout', $user, (string) $user->user_code, $request);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('public.home');
    }
}
ST_EOF, 'Controller: sign in and sign out with history');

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
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name']),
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
        ]);

        $user->forceFill([
            'name' => trim($d['name']),
            'email' => ($d['email'] ?? null) ?: null,
            'phone' => ($d['phone'] ?? null) ?: null,
            'locale' => ($d['locale'] ?? null) ?: $user->locale,
            'timezone' => ($d['timezone'] ?? null) ?: $user->timezone,
        ]);
        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed) {
            $audit->log('user.profile_updated', $user, ['changed' => $changed], $user->hotel_account_id, $user->home_property_id);
        }
        return redirect()->route('account.show')->with('ok', 'Your details were saved.');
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
ST_EOF, 'Controller: Account page and password change');

    dah_put('app/Http/Controllers/UserAccessController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccessPolicy;
use App\Services\IdentityService;
use App\Services\PermissionService;
use App\Services\StatusService;
use App\Support\Roles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;

/**
 * Users & Access: the people of one hotel account (or of the hotel workspace a platform owner has opened).
 * Who is listed, and who may be changed, is decided by AccessPolicy (rank below yours, inside your property reach).
 */
class UserAccessController extends Controller
{
    public function __construct(
        private AccessPolicy $policy,
        private PermissionService $perm,
        private IdentityService $identity
    ) {
    }

    /** Finds one person this actor may act on. Anybody else is "not found", so nothing about other hotels leaks. */
    private function target(string $id, string $action, bool $withTrashed = false): User
    {
        $user = User::withTrashed()->find($id);
        abort_unless($user && $this->policy->canManageUser(Auth::user(), $user, $action, $withTrashed), 404);
        return $user;
    }

    private function hotelRoles(): array
    {
        $out = [];
        foreach (Roles::all() as $key => $def) {
            if (!in_array($def['scope'], ['platform', 'network'], true)) {
                $out[$key] = $def['label'];
            }
        }
        return $out;
    }

    private function formData(string $action, ?User $target = null): array
    {
        $actor = Auth::user();
        $roles = $this->policy->assignableRoles($actor, $action);
        if ($target && !isset($roles[$target->role_key]) && isset(Roles::all()[$target->role_key])) {
            $roles[$target->role_key] = Roles::all()[$target->role_key];
        }
        $scopes = [];
        foreach ($roles as $key => $def) {
            $scopes[$key] = $def['scope'];
        }

        return [
            'roles' => $roles,
            'roleScopes' => $scopes,
            'properties' => $this->policy->propertyChoices($actor, $action),
            'selectedIds' => $target ? DB::table('user_property_access')->where('user_id', $target->id)->pluck('property_id')->map(fn ($i) => (string) $i)->all() : [],
        ];
    }

    public function index(Request $request)
    {
        $actor = Auth::user();
        $trashed = $request->boolean('trashed') && $this->perm->level($actor, 'users', 'delete') !== 'none';
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $role = (string) $request->query('role', '');

        $query = $this->policy->visibleUsers($actor, 'users', 'view', $trashed)->with('homeProperty')->withCount('accessProperties as access_count');
        if ($trashed) {
            $query->whereNotNull('users.deleted_at');
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('users.user_code', 'like', '%' . $q . '%')
                    ->orWhere('users.name', 'like', '%' . $q . '%')
                    ->orWhere('users.email', 'like', '%' . $q . '%')
                    ->orWhere('users.phone', 'like', '%' . $q . '%');
            });
        }
        if (in_array($status, StatusService::STATUSES, true)) {
            $query->where('users.status', $status);
        }
        if ($role !== '' && isset(Roles::all()[$role])) {
            $query->where('users.role_key', $role);
        }

        $users = $query->orderByDesc('users.rank')->orderBy('users.name')->paginate(25)->withQueryString();

        $can = [
            'add' => $this->perm->level($actor, 'users', 'add') !== 'none',
            'edit' => $this->perm->level($actor, 'users', 'edit') !== 'none',
            'delete' => $this->perm->level($actor, 'users', 'delete') !== 'none',
        ];
        $rowCan = [];
        foreach ($users as $u) {
            $rowCan[$u->id] = [
                'edit' => $can['edit'] && !$trashed && $this->policy->canManageUser($actor, $u, 'edit'),
                'delete' => $can['delete'] && $this->policy->canManageUser($actor, $u, 'delete', $trashed),
            ];
        }

        return view('access.users.index', [
            'users' => $users,
            'q' => $q,
            'status' => $status,
            'role' => $role,
            'trashed' => $trashed,
            'roles' => $this->hotelRoles(),
            'roleDefs' => Roles::all(),
            'statuses' => StatusService::STATUSES,
            'can' => $can,
            'rowCan' => $rowCan,
        ]);
    }

    public function create()
    {
        return view('access.users.form', $this->formData('add') + ['person' => null]);
    }

    private function rules(array $roleKeys, ?string $ignoreId, bool $withCode): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($ignoreId)],
            'phone' => ['nullable', 'string', 'max:40', Rule::unique('users', 'phone')->ignore($ignoreId)],
            'role_key' => ['required', Rule::in($roleKeys)],
            'home_property_id' => ['nullable', 'string', 'max:36'],
            'property_ids' => ['nullable', 'array'],
            'property_ids.*' => ['string', 'max:36'],
        ];
        if ($withCode) {
            $rules['user_code'] = ['required', 'regex:/^[A-Za-z0-9._-]{3,40}$/', Rule::unique('users', 'user_code')];
        }
        return $rules;
    }

    public function store(Request $request)
    {
        $actor = Auth::user();
        $roles = $this->policy->assignableRoles($actor, 'add');
        $d = $request->validate($this->rules(array_keys($roles), null, true), [
            'user_code.regex' => 'The User ID needs 3 to 40 letters, digits, dots, dashes or underscores.',
        ]);

        try {
            [$user, $password] = $this->identity->createUser($actor, $d);
        } catch (AuthorizationException|InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['person' => $e->getMessage()]);
        }

        return view('access.users.created', [
            'person' => $user,
            'password' => $password,
            'heading' => 'Person created',
            'backUrl' => route('access.users.index'),
            'backLabel' => 'Back to Users & Access',
        ]);
    }

    public function edit(string $id)
    {
        $person = $this->target($id, 'edit');
        return view('access.users.form', $this->formData('edit', $person) + ['person' => $person]);
    }

    public function update(Request $request, string $id)
    {
        $actor = Auth::user();
        $person = $this->target($id, 'edit');
        $roles = $this->formData('edit', $person)['roles'];
        $d = $request->validate($this->rules(array_keys($roles), (string) $person->id, false));

        try {
            $changed = $this->identity->updateUser($actor, $person, $d);
        } catch (AuthorizationException|InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['person' => $e->getMessage()]);
        }

        return redirect()->route('access.users.index')->with('ok', $changed ? 'Saved: ' . $person->name . '.' : 'Nothing was changed.');
    }

    public function status(Request $request, string $id, StatusService $status)
    {
        $person = $this->target($id, 'edit');
        $d = $request->validate([
            'status' => ['required', Rule::in(StatusService::STATUSES)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $status->change($person, $d['status'], $d['reason'] ?? null, Auth::user());
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }
        return back()->with('ok', $person->name . ' is now ' . $d['status'] . '.');
    }

    public function resetPassword(Request $request, string $id)
    {
        $person = $this->target($id, 'edit');
        try {
            $password = $this->identity->resetPassword(Auth::user(), $person, $request);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }

        return view('access.users.created', [
            'person' => $person,
            'password' => $password,
            'heading' => 'Password reset',
            'backUrl' => route('access.users.index'),
            'backLabel' => 'Back to Users & Access',
        ]);
    }

    public function destroy(string $id, StatusService $status)
    {
        $person = $this->target($id, 'delete');
        try {
            $status->remove($person, Auth::user());
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }
        return back()->with('ok', $person->name . ' was removed. The login can be restored from the removed list.');
    }

    public function restore(string $id, StatusService $status)
    {
        $person = $this->target($id, 'delete', true);
        try {
            $status->restore($person, Auth::user());
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }
        return back()->with('ok', $person->name . ' was restored.');
    }
}
ST_EOF, 'Controller: Users & Access (add, edit, status, reset password, remove, restore)');

    dah_put('app/Http/Controllers/PermissionController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccessPolicy;
use App\Services\AuditService;
use App\Services\PermissionService;
use App\Support\Roles;
use App\Support\ScopeLevel;
use App\Support\Screens;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Roles & Permissions: the matrix of screens and actions with a property reach, per role and per person.
 * A person can only tick what he holds himself, and only for people and roles ranked below him.
 */
class PermissionController extends Controller
{
    public function __construct(private AccessPolicy $policy, private PermissionService $perm)
    {
    }

    private function accountId(): string
    {
        $id = $this->perm->accountOf(Auth::user());
        abort_if($id === null, 403, 'Open a hotel workspace first.');
        return $id;
    }

    /** The rows of the matrix screen: for every screen, every action with its state and whether this actor may change it. */
    private function matrix(string $roleKey, ?User $target, string $naturalMax, bool $editable): array
    {
        $actor = Auth::user();
        $accountId = $this->accountId();
        $rows = [];

        foreach (Screens::all() as $screen => $def) {
            $cells = [];
            $shown = null;
            $widestMine = 'none';

            foreach ($def['actions'] as $action) {
                $cell = $this->perm->cell($roleKey, $target, $screen, $action, $accountId);
                $mine = $this->perm->level($actor, $screen, $action);
                $cur = ScopeLevel::min(ScopeLevel::valid($cell['scope']) ? $cell['scope'] : 'none', $naturalMax);

                $cells[$action] = [
                    'allowed' => (bool) $cell['allowed'],
                    'source' => $cell['source'],
                    'editable' => $editable && $mine !== 'none' && !($cell['allowed'] && ScopeLevel::rank($cur) > ScopeLevel::rank($mine)),
                ];
                if ($cell['allowed'] && ($shown === null || ScopeLevel::rank($cur) > ScopeLevel::rank($shown))) {
                    $shown = $cur;
                }
                if (ScopeLevel::rank($mine) > ScopeLevel::rank($widestMine)) {
                    $widestMine = $mine;
                }
            }

            $choices = [];
            foreach (ScopeLevel::LABELS as $level => $label) {
                if (ScopeLevel::rank($level) <= ScopeLevel::rank($naturalMax) && ScopeLevel::rank($level) <= ScopeLevel::rank($widestMine)) {
                    $choices[$level] = $label;
                }
            }

            $rows[$screen] = [
                'label' => $def['label'],
                'note' => $def['note'],
                'actions' => $def['actions'],
                'cells' => $cells,
                'scope' => ($shown !== null && $shown !== 'none') ? $shown : ($choices ? array_key_last($choices) : $naturalMax),
                'choices' => $choices,
            ];
        }
        return $rows;
    }

    /* ---------------- roles ---------------- */

    public function roles()
    {
        $actor = Auth::user();
        $accountId = $this->accountId();

        $counts = DB::table('users')->where('hotel_account_id', $accountId)->whereNull('deleted_at')
            ->selectRaw('role_key, count(*) as n')->groupBy('role_key')->pluck('n', 'role_key')->all();

        $roles = $this->policy->editableRoles($actor);
        uasort($roles, fn ($a, $b) => [$b['rank'], $a['label']] <=> [$a['rank'], $b['label']]);

        return view('access.roles.index', [
            'roles' => $roles,
            'counts' => $counts,
            'canEdit' => $this->perm->level($actor, 'roles', 'edit') === 'all',
            'overrides' => DB::table('permission_grants')->where('hotel_account_id', $accountId)->where('subject_type', 'role')
                ->selectRaw('subject, count(*) as n')->groupBy('subject')->pluck('n', 'subject')->all(),
        ]);
    }

    public function role(string $role)
    {
        $actor = Auth::user();
        abort_unless(isset($this->policy->editableRoles($actor)[$role]), 404);
        $def = Roles::all()[$role];
        $canEdit = $this->policy->canEditRole($actor, $role);

        return view('access.roles.matrix', [
            'title' => $def['label'],
            'subtitle' => 'Everybody with this role in your hotel account gets these permissions.',
            'rows' => $this->matrix($role, null, ScopeLevel::forScope($def['scope']), $canEdit),
            'canEdit' => $canEdit,
            'formAction' => route('access.roles.update', $role),
            'resetAction' => route('access.roles.reset', $role),
            'backUrl' => route('access.roles.index'),
            'backLabel' => 'All roles',
        ]);
    }

    public function updateRole(Request $request, string $role, AuditService $audit)
    {
        $actor = Auth::user();
        abort_unless($this->policy->canEditRole($actor, $role), 403, 'You cannot change this role.');
        $accountId = $this->accountId();

        try {
            $n = $this->perm->saveMatrix($actor, $accountId, 'role', $role, (array) $request->input('perm', []));
        } catch (AuthorizationException $e) {
            return back()->withErrors(['perm' => $e->getMessage()]);
        }
        $audit->log('permission.role_changed', null, ['role' => $role, 'changed' => $n], $accountId, null);
        return redirect()->route('access.roles.show', $role)->with('ok', $n . ' permission setting(s) changed for this role.');
    }

    public function resetRole(string $role, AuditService $audit)
    {
        $actor = Auth::user();
        abort_unless($this->policy->canEditRole($actor, $role), 403, 'You cannot change this role.');
        $accountId = $this->accountId();

        try {
            $n = $this->perm->resetSubject($actor, $accountId, 'role', $role);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['perm' => $e->getMessage()]);
        }
        $audit->log('permission.role_reset', null, ['role' => $role, 'removed' => $n], $accountId, null);
        return redirect()->route('access.roles.show', $role)->with('ok', 'The role is back to its standard permissions.');
    }

    /* ---------------- one person ---------------- */

    private function person(string $id): User
    {
        $person = User::query()->find($id);
        abort_unless($person && $this->policy->canManageUser(Auth::user(), $person, 'edit'), 404);
        return $person;
    }

    public function user(string $id)
    {
        $person = $this->person($id);

        return view('access.roles.matrix', [
            'title' => 'Personal permissions: ' . $person->name,
            'subtitle' => 'Role: ' . Roles::label((string) $person->role_key) . '. Ticks here are added to, or taken away from, what the role gives. "from role" means nothing was changed for this person.',
            'rows' => $this->matrix((string) $person->role_key, $person, $this->perm->userMax($person), true),
            'canEdit' => true,
            'formAction' => route('access.users.permissions.update', $person->id),
            'resetAction' => route('access.users.permissions.reset', $person->id),
            'backUrl' => route('access.users.index'),
            'backLabel' => 'Back to Users & Access',
        ]);
    }

    public function updateUser(Request $request, string $id, AuditService $audit)
    {
        $person = $this->person($id);
        $accountId = $this->accountId();

        try {
            $n = $this->perm->saveMatrix(Auth::user(), $accountId, 'user', (string) $person->id, (array) $request->input('perm', []));
        } catch (AuthorizationException $e) {
            return back()->withErrors(['perm' => $e->getMessage()]);
        }
        $audit->log('permission.user_changed', $person, ['changed' => $n], $accountId, $person->home_property_id);
        return redirect()->route('access.users.permissions', $person->id)->with('ok', $n . ' permission setting(s) changed for ' . $person->name . '.');
    }

    public function resetUser(string $id, AuditService $audit)
    {
        $person = $this->person($id);
        $accountId = $this->accountId();

        try {
            $n = $this->perm->resetSubject(Auth::user(), $accountId, 'user', (string) $person->id);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['perm' => $e->getMessage()]);
        }
        $audit->log('permission.user_reset', $person, ['removed' => $n], $accountId, $person->home_property_id);
        return redirect()->route('access.users.permissions', $person->id)->with('ok', $person->name . ' now has exactly the permissions of the role.');
    }
}
ST_EOF, 'Controller: Roles & Permissions matrix per role and per person');

    dah_put('app/Http/Controllers/LoginHistoryController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Services\LoginHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Sign-in history of the people a manager may see: time (UTC), event, network address, browser and device. */
class LoginHistoryController extends Controller
{
    private function filters(Request $request): array
    {
        return [
            'q' => (string) $request->query('q', ''),
            'event' => (string) $request->query('event', ''),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];
    }

    public function index(Request $request, LoginHistoryService $history)
    {
        $f = $this->filters($request);
        $rows = $history->listFor(Auth::user(), $f)->paginate(30)->withQueryString();

        return view('access.history.index', ['rows' => $rows, 'f' => $f, 'events' => LoginHistoryService::EVENTS]);
    }

    /** CSV download (the newest 5000 rows that match the filters). */
    public function export(Request $request, LoginHistoryService $history)
    {
        $f = $this->filters($request);
        $rows = $history->listFor(Auth::user(), $f)->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Time (UTC)', 'User ID', 'Name', 'Event', 'Reason', 'IP address', 'Browser', 'System', 'Device']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->created_at, $r->user_code, $r->user_name, $r->event, $r->reason, $r->ip, $r->browser, $r->os, $r->device]);
            }
            fclose($out);
        }, 'sign-in-history-' . gmdate('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
ST_EOF, 'Controller: sign-in history and CSV export');

    dah_put('app/Http/Controllers/Platform/SignInController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Services\LoginHistoryService;
use Illuminate\Http\Request;

/** Every sign-in and failed attempt on the platform, newest first (platform owners only). */
class SignInController extends PlatformController
{
    public function index(Request $request, LoginHistoryService $history)
    {
        $f = [
            'q' => (string) $request->query('q', ''),
            'event' => (string) $request->query('event', ''),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];
        $rows = $history->listAll($f)->paginate(40)->withQueryString();

        return view('platform.signins.index', ['rows' => $rows, 'f' => $f, 'events' => LoginHistoryService::EVENTS]);
    }
}
ST_EOF, 'Controller: platform-wide sign-ins');

    dah_put('app/Http/Controllers/Platform/UserController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers\Platform;

use App\Models\User;
use App\Services\IdentityService;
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

    /** A new temporary password for a login ranked below the signed-in owner. The person must change it at the next sign-in. */
    public function reset(Request $request, string $id, IdentityService $identity)
    {
        $user = User::query()->findOrFail($id);
        try {
            $password = $identity->forceReset(Auth::user(), $user, $request);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }

        return view('access.users.created', [
            'person' => $user,
            'password' => $password,
            'heading' => 'Password reset',
            'backUrl' => route('platform.users.index'),
            'backLabel' => 'Back to logins',
        ]);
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
ST_EOF, 'Controller: all logins on the platform (adds password reset)');

    dah_put('app/Http/Controllers/HomeController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\HotelAccount;
use App\Models\Property;
use App\Services\PermissionService;
use App\Services\PlanLimitService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The signed-in start page (links follow the permissions) and the property switcher. The Home tile grid arrives in 1.3. */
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

        // The administration links follow the permissions of the person (the module tiles arrive in sub-phase 1.3).
        $perm = app(PermissionService::class);
        $links = [['route' => 'account.show', 'label' => 'My Account', 'text' => 'Your details, language, time zone and password']];
        foreach ([
            ['properties', 'properties.index', 'Chain & Properties', 'Hotels of the chain: add, edit, status, structure'],
            ['users', 'access.users.index', 'Users & Access', 'People, roles, status and passwords'],
            ['roles', 'access.roles.index', 'Roles & Permissions', 'Who may do what, and on which properties'],
            ['login_history', 'access.history.index', 'Sign-in history', 'Who signed in, from where and on which device'],
        ] as [$screen, $route, $label, $text]) {
            if ($ctx->accountId() !== null && $perm->can($user, $screen, 'view')) {
                $links[] = ['route' => $route, 'label' => $label, 'text' => $text];
            }
        }

        return view('app.home', compact('account', 'properties', 'usage', 'limits', 'links'));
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
ST_EOF, 'Controller: signed-in home (administration links follow permissions) and property switcher');

    dah_put('app/Http/Controllers/PropertyController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Language;
use App\Models\Property;
use App\Models\Region;
use App\Services\AuditService;
use App\Services\EventService;
use App\Services\PermissionService;
use App\Services\PlanLimitService;
use App\Services\StatusService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Chain and Properties: add, edit, activate, deactivate, suspend, block, remove and restore a property. Guarded by the permissions (screen "properties"). */
class PropertyController extends Controller
{
    /**
     * Permission check for the Chain & Properties screen: the person needs the action "properties.<action>", inside the
     * property reach of that permission. Adding a property needs the widest reach (a new property belongs to the whole chain).
     * A platform owner needs a hotel workspace first.
     */
    private function authorizeManage(string $action = 'view', ?string $propertyId = null): TenantContext
    {
        $user = Auth::user();
        $ctx = app(TenantContext::class);
        abort_unless($user, 403);
        abort_if($ctx->accountId() === null, 403, 'Open a hotel workspace first.');

        $perm = app(PermissionService::class);
        $level = $perm->level($user, 'properties', $action);
        abort_if($level === 'none', 403, 'You do not have permission for this.');
        if ($action === 'add') {
            abort_unless($level === 'all', 403, 'Adding a property needs permission for all properties of the chain.');
        }
        if ($propertyId !== null) {
            abort_unless($perm->allowsProperty($user, 'properties', $action, $propertyId), 403, 'This property is outside your permission.');
        }
        return $ctx;
    }

    /** What the screen may show as buttons. The server checks again on every request. */
    private function abilities(): array
    {
        $perm = app(PermissionService::class);
        $user = Auth::user();
        return [
            'add' => $perm->level($user, 'properties', 'add') === 'all',
            'edit' => $perm->level($user, 'properties', 'edit') !== 'none',
            'approve' => $perm->level($user, 'properties', 'approve') !== 'none',
            'delete' => $perm->level($user, 'properties', 'delete') !== 'none',
        ];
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
        $ctx = $this->authorizeManage('view');
        $perm = app(PermissionService::class);
        $visible = $perm->propertyIds(Auth::user(), 'properties', 'view');

        $properties = $ctx->runCombined(fn () => Property::query()->with('region')->whereIn('id', $visible)->orderBy('name')->get());
        $removed = $perm->level(Auth::user(), 'properties', 'delete') === 'all'
            ? Property::withoutGlobalScopes()->onlyTrashed()->where('hotel_account_id', $ctx->accountId())->orderBy('name')->get()
            : collect();

        $svc = app(PlanLimitService::class);
        $usage = $svc->usage((string) $ctx->accountId());
        $limits = $svc->limits((string) $ctx->accountId());

        return view('properties.index', [
            'properties' => $properties,
            'removed' => $removed,
            'usage' => $usage,
            'limits' => $limits,
            'statuses' => StatusService::STATUSES,
            'can' => $this->abilities(),
        ]);
    }

    public function create()
    {
        $this->authorizeManage('add');
        return view('properties.form', $this->formData() + ['property' => null, 'regionName' => '']);
    }

    public function store(Request $request, PlanLimitService $limits, AuditService $audit, EventService $events)
    {
        $ctx = $this->authorizeManage('add');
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
        $ctx = $this->authorizeManage('edit', $property);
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
        $ctx = $this->authorizeManage('edit', $property);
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
        $this->authorizeManage('approve', $property);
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
        $this->authorizeManage('delete', $property);
        $property = $this->managed($property);
        $status->remove($property, Auth::user());
        return back()->with('ok', '"' . $property->name . '" was removed. You can restore it from the list of removed properties.');
    }

    public function restore(string $id, StatusService $status)
    {
        $ctx = $this->authorizeManage('delete');
        abort_unless(app(PermissionService::class)->level(Auth::user(), 'properties', 'delete') === 'all', 403, 'Restoring needs permission for all properties.');
        $property = Property::withoutGlobalScopes()->onlyTrashed()
            ->where('hotel_account_id', $ctx->accountId())->findOrFail($id);
        $status->restore($property, Auth::user());
        return back()->with('ok', '"' . $property->name . '" was restored.');
    }
}
ST_EOF, 'Controller: Chain & Properties, now guarded by permissions');

    dah_put('app/Http/Controllers/StructureController.php', <<<'ST_EOF'
<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Outlet;
use App\Models\Property;
use App\Models\Store;
use App\Services\AuditService;
use App\Services\PermissionService;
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
        abort_unless(app(PermissionService::class)->level(Auth::user(), 'properties', 'edit') !== 'none', 403, 'You do not have permission to change the structure of a property.');
        return self::TYPES[$type];
    }

    public function store(Request $request, string $property, string $type, AuditService $audit)
    {
        [$class, $typeColumn, $label] = $this->config($type);

        // Looked up here, not by route-model binding (binding runs before the tenant context exists), and in the
        // combined view so that the property switcher does not hide the property being edited.
        $property = app(TenantContext::class)->runCombined(fn () => Property::query()->findOrFail($property));
        abort_unless(app(PermissionService::class)->allowsProperty(Auth::user(), 'properties', 'edit', (string) $property->id), 403, 'This property is outside your permission.');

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
        abort_unless(app(PermissionService::class)->allowsProperty(Auth::user(), 'properties', 'edit', (string) $row->property_id), 403, 'This property is outside your permission.');
        $name = $row->name;
        $accountId = (string) $row->hotel_account_id;
        $propertyId = (string) $row->property_id;
        $row->delete();

        $audit->log(strtolower($label) . '.removed', $row, ['name' => $name], $accountId, $propertyId);

        return back()->with('ok', $label . ' "' . $name . '" was removed.');
    }
}
ST_EOF, 'Controller: outlets, departments, stores, now guarded by permissions');

    dah_put('routes/web.php', <<<'ST_EOF'
<?php

use App\Http\Controllers\MyAccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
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
Route::middleware(['auth', 'dahiinn.active', 'dahiinn.idle', 'dahiinn.context', 'dahiinn.password'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/switch-property', [HomeController::class, 'switchProperty'])->name('property.switch');

    // Your own account: every signed-in person, no permission needed (nobody manages himself anywhere else).
    Route::get('/account', [MyAccountController::class, 'show'])->name('account.show');
    Route::put('/account', [MyAccountController::class, 'update'])->name('account.update');
    Route::get('/account/password', [MyAccountController::class, 'passwordForm'])->name('account.password');
    Route::put('/account/password', [MyAccountController::class, 'passwordUpdate'])->name('account.password.update');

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
Route::middleware(['auth', 'dahiinn.active', 'dahiinn.idle', 'dahiinn.context', 'dahiinn.password', 'dahiinn.platform'])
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
ST_EOF, 'Routes: public, signed-in (with permission guards), platform console');

    dah_put('resources/views/partials/flash.blade.php', <<<'ST_EOF'
@if (session('ok'))
    <div class="alert alert-ok">{{ session('ok') }}</div>
@endif
@if (session('warn'))
    <div class="alert alert-warn">{{ session('warn') }}</div>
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
ST_EOF, 'Partial: success, warning and error messages');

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
        <div class="welcome">Welcome, <strong><a href="{{ route('account.show') }}">{{ $u->name }}</a></strong> <span class="muted">- {{ $shell['title'] }}</span></div>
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
        <a class="toplink" href="{{ route('account.password') }}">Change Password</a>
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
ST_EOF, 'Layout: signed-in shell (Change Password now live)');

    dah_put('resources/views/app/home.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Home')
@section('is_home', '1')

@section('content')
<div class="head">
    <h1>Home</h1>
</div>

<h2>Administration</h2>
<div class="grid cols-5 tiles">
    @foreach ($links as $l)
        <a class="card tile" href="{{ route($l['route']) }}">
            <strong>{{ $l['label'] }}</strong>
            <span class="muted">{{ $l['text'] }}</span>
        </a>
    @endforeach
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
ST_EOF, 'Page: signed-in home with administration links');

    dah_put('resources/views/properties/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Chain & Properties')

@section('content')
<div class="head">
    <h1>Chain &amp; Properties</h1>
    @if ($can['add'])
        <a class="btn btn-primary" href="{{ route('properties.create') }}">+ Add property</a>
    @endif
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
                <td>@if ($can['edit'])<a href="{{ route('properties.edit', $property->id) }}">{{ $property->name }}</a>@else{{ $property->name }}@endif</td>
                <td>{{ $property->city }}{{ $property->country_code ? ', ' . $property->country_code : '' }}</td>
                <td>{{ $property->region ? $property->region->name : '-' }}</td>
                <td>{{ $property->declared_rooms }}</td>
                <td>
                    <span class="badge badge-{{ $property->status }}">{{ $property->status }}</span>
                    @if ($property->status_reason)<div class="muted">{{ $property->status_reason }}</div>@endif
                </td>
                <td>
                    @if ($can['approve'])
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
                    @endif
                </td>
                <td class="right nowrap">
                    @if ($can['edit'])
                        <a class="btn btn-sm" href="{{ route('properties.edit', $property->id) }}">Edit</a>
                    @endif
                    @if ($can['delete'])
                    <form class="inline" method="POST" action="{{ route('properties.destroy', $property->id) }}" onsubmit="return confirm('Remove this property? It can be restored later.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                    </form>
                    @endif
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
ST_EOF, 'Page: Chain & Properties (buttons follow permissions)');

    dah_put('resources/views/platform/_nav.blade.php', <<<'ST_EOF'
@php $active = $active ?? ''; @endphp
<nav class="tabs">
    <a href="{{ route('platform.dashboard') }}" class="{{ $active === 'dashboard' ? 'active' : '' }}">Dashboard</a>
    <a href="{{ route('platform.accounts.index') }}" class="{{ $active === 'accounts' ? 'active' : '' }}">Hotels</a>
    <a href="{{ route('platform.plans.index') }}" class="{{ $active === 'plans' ? 'active' : '' }}">Plans</a>
    <a href="{{ route('platform.users.index') }}" class="{{ $active === 'users' ? 'active' : '' }}">Logins</a>
    <a href="{{ route('platform.signins') }}" class="{{ $active === 'signins' ? 'active' : '' }}">Sign-ins</a>
    <a href="{{ route('platform.activity') }}" class="{{ $active === 'activity' ? 'active' : '' }}">Activity</a>
    <a href="{{ route('platform.settings') }}" class="{{ $active === 'settings' ? 'active' : '' }}">Settings</a>
</nav>
ST_EOF, 'Partial: platform console tabs (adds Sign-ins)');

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
                        <form class="inline" method="POST" action="{{ route('platform.users.reset', $u->id) }}" onsubmit="return confirm('Set a new temporary password for this login? The person must change it at the next sign-in.')">
                            @csrf
                            <button class="btn btn-sm" type="submit">Reset password</button>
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
<p class="muted" style="margin-top:10px">You can change only logins ranked below you, and never your own (use Change Password at the top for that). A reset password is shown once and must be changed at the next sign-in.</p>
@endsection
ST_EOF, 'Page: platform logins (adds Reset password)');

    dah_put('resources/views/platform/signins/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Sign-ins')

@section('content')
<h1>Sign-ins</h1>
@include('platform._nav', ['active' => 'signins'])

<form method="GET" action="{{ route('platform.signins') }}" class="toolbar">
    <div class="grow">
        <label for="q">User ID or name</label>
        <input type="search" id="q" name="q" value="{{ $f['q'] }}">
    </div>
    <div>
        <label for="event">What happened</label>
        <select id="event" name="event">
            <option value="">All</option>
            @foreach ($events as $key => $label)
                <option value="{{ $key }}" @selected($f['event'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="from">From</label>
        <input type="text" id="from" name="from" value="{{ $f['from'] }}" placeholder="YYYY-MM-DD" maxlength="10">
    </div>
    <div>
        <label for="to">To</label>
        <input type="text" id="to" name="to" value="{{ $f['to'] }}" placeholder="YYYY-MM-DD" maxlength="10">
    </div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time (UTC)</th><th>User</th><th>Hotel</th><th>What happened</th><th>IP address</th><th>Browser / system</th><th>Device</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="nowrap">{{ $r->created_at }}</td>
                <td><code>{{ $r->user_code }}</code>@if ($r->user_name)<div class="muted">{{ $r->user_name }}</div>@endif</td>
                <td>{{ $r->account_name ?: '-' }}</td>
                <td>{{ $events[$r->event] ?? $r->event }}@if ($r->reason)<div class="muted">{{ $r->reason }}</div>@endif</td>
                <td>{{ $r->ip ?: '-' }}</td>
                <td>{{ $r->browser ?: '-' }} / {{ $r->os ?: '-' }}</td>
                <td>{{ $r->device ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No sign-ins recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $rows->links('pagination::bootstrap-4') }}
@endsection
ST_EOF, 'Page: platform sign-ins');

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
                    <option value="{{ $lang->code }}" @selected(old('locale', $user->locale) === $lang->code)>{{ $lang->name }}</option>
                @endforeach
            </select>
            <div class="hint">The screens switch to your language in sub-phase 1.3.</div>
        </div>
        <div class="field">
            <label for="timezone">Time zone</label>
            <select id="timezone" name="timezone">
                @foreach ($timezones as $tz)
                    <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                @endforeach
            </select>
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
ST_EOF, 'Page: My Account');

    dah_put('resources/views/account/password.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Change Password')

@section('content')
<div class="narrow-wide">
    <h1>Change Password</h1>

    @if ($forced)
        <div class="alert alert-warn">Your password was set by someone else. Choose your own password now. You can use nothing else until you do.</div>
    @endif

    <form method="POST" action="{{ route('account.password.update') }}" class="card">
        @csrf
        @method('PUT')
        <div class="field">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required autofocus>
        </div>
        <div class="field">
            <label for="password">New password</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required>
            <div class="hint">{{ $hint }}</div>
        </div>
        <div class="field">
            <label for="password_confirmation">New password again</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="btn btn-primary" type="submit">Save new password</button>
    </form>
    <p class="muted" style="margin-top:10px">When you save, your other sign-ins on other devices end. This one stays open.</p>
</div>
@endsection
ST_EOF, 'Page: Change Password');

    dah_put('resources/views/access/users/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Users & Access')

@section('content')
<div class="head">
    <h1>Users &amp; Access</h1>
    @if ($can['add'])
        <a class="btn btn-primary" href="{{ route('access.users.create') }}">+ Add person</a>
    @endif
</div>

<p class="muted">You see and manage only people ranked below you, inside the properties you may reach. Nobody manages himself here: use My Account for that.</p>

<form method="GET" action="{{ route('access.users.index') }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="User ID, name, e-mail or phone">
    </div>
    <div>
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="">All</option>
            @foreach ($roles as $key => $label)
                <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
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
    @if ($can['delete'])
        <div><label class="check"><input type="checkbox" name="trashed" value="1" @checked($trashed)> Removed only</label></div>
    @endif
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead>
        <tr><th>User ID</th><th>Name</th><th>Role</th><th>Property</th><th>Status</th><th>Last sign-in (UTC)</th><th>Actions</th></tr>
        </thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td><code>{{ $u->user_code }}</code>@if ($u->must_change_password)<div class="muted">must change password</div>@endif</td>
                <td>{{ $u->name }}<div class="muted">{{ $u->email ?: $u->phone }}</div></td>
                <td>{{ \App\Support\Roles::label((string) $u->role_key) }}</td>
                <td>
                    @if ($u->scope === 'account')
                        The whole chain
                    @elseif ($u->scope === 'properties')
                        {{ $u->access_count }} propert{{ (int) $u->access_count === 1 ? 'y' : 'ies' }}
                    @else
                        {{ $u->homeProperty ? $u->homeProperty->name : '-' }}
                    @endif
                </td>
                <td>
                    <span class="badge badge-{{ $u->deleted_at ? 'removed' : $u->status }}">{{ $u->deleted_at ? 'removed' : $u->status }}</span>
                    @if ($u->status_reason)<div class="muted">{{ $u->status_reason }}</div>@endif
                    @if ($u->locked_until && $u->locked_until->isFuture())<div class="muted">locked until {{ $u->locked_until->format('H:i') }} UTC</div>@endif
                </td>
                <td class="nowrap">{{ $u->last_login_at ? $u->last_login_at->format('Y-m-d H:i') : '-' }}</td>
                <td>
                    @if ($u->deleted_at)
                        @if ($rowCan[$u->id]['delete'])
                            <form class="inline" method="POST" action="{{ route('access.users.restore', $u->id) }}">
                                @csrf
                                <button class="btn btn-sm" type="submit">Restore</button>
                            </form>
                        @endif
                    @else
                        @if ($rowCan[$u->id]['edit'])
                            <a class="btn btn-sm" href="{{ route('access.users.edit', $u->id) }}">Edit</a>
                            <a class="btn btn-sm" href="{{ route('access.users.permissions', $u->id) }}">Permissions</a>
                            <form class="inline" method="POST" action="{{ route('access.users.reset', $u->id) }}" onsubmit="return confirm('Set a new temporary password for this person? He must change it at the next sign-in.')">
                                @csrf
                                <button class="btn btn-sm" type="submit">Reset password</button>
                            </form>
                            <form class="inline" method="POST" action="{{ route('access.users.status', $u->id) }}">
                                @csrf
                                <select name="status" aria-label="New status">
                                    @foreach ($statuses as $s)
                                        <option value="{{ $s }}" @selected($s === $u->status)>{{ $s }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="reason" placeholder="Reason" maxlength="200">
                                <button class="btn btn-sm" type="submit">Apply</button>
                            </form>
                        @endif
                        @if ($rowCan[$u->id]['delete'])
                            <form class="inline" method="POST" action="{{ route('access.users.destroy', $u->id) }}" onsubmit="return confirm('Remove this person? The login can be restored later.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">Remove</button>
                            </form>
                        @endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No people match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $users->links('pagination::bootstrap-4') }}
@endsection
ST_EOF, 'Page: Users & Access list');

    dah_put('resources/views/access/users/form.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $person ? 'Edit person' : 'Add person')

@section('content')
<div class="head">
    <h1>{{ $person ? 'Edit ' . $person->name : 'Add person' }}</h1>
</div>

@if (count($roles) === 0)
    <div class="alert alert-warn">You may not give any role. Only people ranked below you can be created, and only inside your own reach.</div>
@else
<form method="POST" action="{{ $person ? route('access.users.update', $person->id) : route('access.users.store') }}" class="card">
    @csrf
    @if ($person)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="field">
            <label for="user_code">User ID</label>
            @if ($person)
                <input type="text" id="user_code" value="{{ $person->user_code }}" disabled>
                <div class="hint">The User ID cannot be changed.</div>
            @else
                <input type="text" id="user_code" name="user_code" value="{{ old('user_code') }}" maxlength="40" required placeholder="e.g. isb.reception2">
                <div class="hint">3 to 40 letters, digits, dots, dashes or underscores. The person signs in with it.</div>
            @endif
        </div>
        <div class="field">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $person ? $person->name : '') }}" maxlength="120" required>
        </div>
        <div class="field">
            <label for="role_key">Role</label>
            <select id="role_key" name="role_key" data-role-select data-scopes='@json($roleScopes)' required>
                @foreach ($roles as $key => $def)
                    <option value="{{ $key }}" @selected(old('role_key', $person ? $person->role_key : '') === $key)>{{ $def['label'] }}</option>
                @endforeach
            </select>
            <div class="hint">Only roles ranked below yours are listed.</div>
        </div>
        <div class="field">
            <label for="email">E-mail (optional)</label>
            <input type="email" id="email" name="email" value="{{ old('email', $person ? $person->email : '') }}" maxlength="190">
        </div>
        <div class="field">
            <label for="phone">Phone (optional)</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $person ? $person->phone : '') }}" maxlength="40">
        </div>

        <div class="field" data-show-for="property">
            <label for="home_property_id">Property</label>
            <select id="home_property_id" name="home_property_id">
                <option value="">- choose -</option>
                @foreach ($properties as $p)
                    <option value="{{ $p->id }}" @selected(old('home_property_id', $person ? $person->home_property_id : '') === (string) $p->id)>{{ $p->name }}{{ $p->city ? ' - ' . $p->city : '' }}</option>
                @endforeach
            </select>
            <div class="hint">The one property this person works in.</div>
        </div>

        <div class="field span-3" data-show-for="properties">
            <label>Properties</label>
            <div class="checks">
                @foreach ($properties as $p)
                    <label class="check">
                        <input type="checkbox" name="property_ids[]" value="{{ $p->id }}" @checked(in_array((string) $p->id, array_map('strval', (array) old('property_ids', $selectedIds)), true))>
                        {{ $p->name }}{{ $p->city ? ' - ' . $p->city : '' }}
                    </label>
                @endforeach
            </div>
            <div class="hint">This role works in several properties: tick every one.</div>
        </div>

        <div class="field span-3" data-show-for="account">
            <div class="hint">This role covers the whole chain. No property is chosen.</div>
        </div>
    </div>

    @if (!$person)
        <p class="muted">The system makes a temporary password and shows it once after you save. The person must choose his own password at the first sign-in.</p>
    @endif

    <button class="btn btn-primary" type="submit">{{ $person ? 'Save' : 'Create person' }}</button>
    <a class="btn btn-ghost" href="{{ route('access.users.index') }}">Cancel</a>
</form>
@endif
@endsection
ST_EOF, 'Page: add or edit a person');

    dah_put('resources/views/access/users/created.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $heading)

@section('content')
<div class="narrow-wide">
    <h1>{{ $heading }}</h1>

    <div class="card">
        <dl class="facts">
            <dt>Name</dt><dd>{{ $person->name }}</dd>
            <dt>User ID</dt><dd><code>{{ $person->user_code }}</code></dd>
            <dt>Role</dt><dd>{{ \App\Support\Roles::label((string) $person->role_key) }}</dd>
            <dt>Temporary password</dt>
            <dd>
                <code class="secret" id="temp-password">{{ $password }}</code>
                <button type="button" class="btn btn-sm" data-copy="#temp-password">Copy</button>
            </dd>
        </dl>
    </div>

    <div class="alert alert-warn" style="margin-top:14px">
        This password is shown <strong>once</strong>. It is not saved anywhere in readable form. Give it to the person in private.
        At the first sign-in the person must choose his own password. If you lose this page, use "Reset password" to make a new one.
    </div>

    <p><a class="btn btn-primary" href="{{ $backUrl }}">{{ $backLabel }}</a></p>
</div>
@endsection
ST_EOF, 'Page: temporary password shown once');

    dah_put('resources/views/access/roles/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="head">
    <h1>Roles &amp; Permissions</h1>
</div>

<p class="muted">
    Every person gets the permissions of his role. You can see, and change, only roles ranked below you.
    A change to a role affects everybody with that role in your hotel account. Single people can be given more or less on their own page.
    Multi-factor sign-in arrives in Phase 7.
</p>

<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Role</th><th>Rank</th><th>Reach</th><th>People</th><th>Changed from standard</th><th></th></tr></thead>
        <tbody>
        @forelse ($roles as $key => $def)
            <tr>
                <td>{{ $def['label'] }}</td>
                <td>{{ $def['rank'] }}</td>
                <td>{{ ['account' => 'Whole chain', 'properties' => 'Several properties', 'property' => 'One property'][$def['scope']] ?? $def['scope'] }}</td>
                <td>{{ $counts[$key] ?? 0 }}</td>
                <td>{{ ($overrides[$key] ?? 0) > 0 ? $overrides[$key] . ' setting(s)' : 'standard' }}</td>
                <td class="right"><a class="btn btn-sm" href="{{ route('access.roles.show', $key) }}">{{ $canEdit ? 'Open' : 'View' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">There are no roles ranked below you.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
ST_EOF, 'Page: roles list');

    dah_put('resources/views/access/roles/matrix.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $cols = [];
    foreach ($rows as $row) {
        foreach ($row['actions'] as $a) {
            if (!in_array($a, $cols, true)) {
                $cols[] = $a;
            }
        }
    }
    $labels = \App\Support\Screens::ACTION_LABELS;
@endphp
<div class="head">
    <h1>{{ $title }}</h1>
    <a class="btn btn-ghost" href="{{ $backUrl }}">{{ $backLabel }}</a>
</div>
<p class="muted">{{ $subtitle }}</p>

@if (!$canEdit)
    <div class="alert alert-warn">You can look at this page, but you may not change it.</div>
@endif

<form method="POST" action="{{ $formAction }}">
    @csrf
    @method('PUT')
    <div class="table-wrap">
        <table class="list matrix">
            <thead>
            <tr>
                <th>Screen</th>
                @foreach ($cols as $c)
                    <th class="center">{{ $labels[$c] ?? $c }}</th>
                @endforeach
                <th>Reach (properties)</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($rows as $screen => $row)
                <tr>
                    <td>
                        <strong>{{ $row['label'] }}</strong>
                        <div class="muted">{{ $row['note'] }}</div>
                    </td>
                    @foreach ($cols as $c)
                        <td class="center">
                            @if (isset($row['cells'][$c]))
                                @php $cell = $row['cells'][$c]; @endphp
                                <input type="checkbox" name="perm[{{ $screen }}][actions][]" value="{{ $c }}"
                                       @checked($cell['allowed']) @disabled(!$cell['editable'])
                                       aria-label="{{ $row['label'] }}: {{ $labels[$c] ?? $c }}">
                                @if ($cell['source'] !== 'default')
                                    <div class="muted small">{{ $cell['source'] === 'user' ? 'changed for this person' : 'changed for this role' }}</div>
                                @endif
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                    @endforeach
                    <td>
                        @if (count($row['choices']) > 0)
                            <select name="perm[{{ $screen }}][scope]" aria-label="Reach for {{ $row['label'] }}" @disabled(!$canEdit)>
                                @foreach ($row['choices'] as $level => $label)
                                    <option value="{{ $level }}" @selected($row['scope'] === $level)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <span class="muted">{{ \App\Support\ScopeLevel::LABELS[$row['scope']] ?? '-' }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <p class="muted" style="margin-top:10px">
        One reach per screen: it applies to every ticked action of that screen. Reach can never be wider than the person's own properties.
        You can only change what you hold yourself, and never give a wider reach than your own.
    </p>

    @if ($canEdit)
        <button class="btn btn-primary" type="submit">Save permissions</button>
    @endif
</form>

@if ($canEdit)
    <form method="POST" action="{{ $resetAction }}" style="margin-top:12px" onsubmit="return confirm('Remove all changes and go back to the standard permissions?')">
        @csrf
        <button class="btn btn-danger" type="submit">Back to standard permissions</button>
    </form>
@endif
@endsection
ST_EOF, 'Page: permission matrix (role or person)');

    dah_put('resources/views/access/history/index.blade.php', <<<'ST_EOF'
@extends('layouts.app')

@section('title', 'Sign-in history')

@section('content')
@php $exportQuery = array_filter($f, fn ($v) => $v !== ''); @endphp
<div class="head">
    <h1>Sign-in history</h1>
    @if (app(\App\Services\PermissionService::class)->can(auth()->user(), 'login_history', 'export'))
        <a class="btn" href="{{ route('access.history.export', $exportQuery) }}">Download CSV</a>
    @endif
</div>
<p class="muted">Times are UTC. You see your own sign-ins and those of the people ranked below you, inside your property reach.</p>

<form method="GET" action="{{ route('access.history.index') }}" class="toolbar">
    <div class="grow">
        <label for="q">User ID or name</label>
        <input type="search" id="q" name="q" value="{{ $f['q'] }}">
    </div>
    <div>
        <label for="event">What happened</label>
        <select id="event" name="event">
            <option value="">All</option>
            @foreach ($events as $key => $label)
                <option value="{{ $key }}" @selected($f['event'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="from">From</label>
        <input type="text" id="from" name="from" value="{{ $f['from'] }}" placeholder="YYYY-MM-DD" maxlength="10">
    </div>
    <div>
        <label for="to">To</label>
        <input type="text" id="to" name="to" value="{{ $f['to'] }}" placeholder="YYYY-MM-DD" maxlength="10">
    </div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time (UTC)</th><th>User</th><th>What happened</th><th>IP address</th><th>Browser / system</th><th>Device</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="nowrap">{{ $r->created_at }}</td>
                <td><code>{{ $r->user_code }}</code>@if ($r->user_name)<div class="muted">{{ $r->user_name }}</div>@endif</td>
                <td>{{ $events[$r->event] ?? $r->event }}@if ($r->reason)<div class="muted">{{ $r->reason }}</div>@endif</td>
                <td>{{ $r->ip ?: '-' }}</td>
                <td>{{ $r->browser ?: '-' }} / {{ $r->os ?: '-' }}</td>
                <td>{{ $r->device ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No sign-ins match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $rows->links('pagination::bootstrap-4') }}
@endsection
ST_EOF, 'Page: sign-in history');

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
ST_EOF, 'Stylesheet: theme tokens plus 1.2 additions (tiles, matrix)');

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
})();
ST_EOF, 'Script: back button, switcher, role fields, copy button');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files written so far.');
}

/* ===================== END OF PART 2 of 3 - continue with part 3 ===================== */
/* ====================================================================== */
/* PART 3 of 3 - commands, main program flow, final report (Dahiinn P1.S2) */
/*                                                                         */
/* Join the parts in this order into ONE file (Windows, in the folder that  */
/* holds the part files):                                                  */
/*   copy /b Dahiinn_P1_S2_001_LOCKED_part1of3.txt + ...part2of3.txt +      */
/*           ...part3of3.txt Dahiinn_P1_S2_001_LOCKED.php                   */
/* The command guide (file 002) shows the exact boxes.                      */
/* ====================================================================== */

function dah_files_commands(): void
{
    dah_head('Writing the install command and the self-test');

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

    protected $description = 'Dahiinn: loads reference data, creates the platform owners and the demo skeleton (never overwrites users); sub-phase 1.2 adds the identity upgrade step.';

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

        foreach (['users', 'languages', 'countries', 'timezones', 'plans', 'partner_networks', 'hotel_accounts', 'regions', 'properties', 'outlets', 'departments', 'stores', 'user_property_access', 'subscriptions', 'settings', 'audit_logs', 'domain_events', 'dahiinn_meta', 'login_history', 'permission_grants'] as $t) {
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

        foreach (['password_changed_at', 'failed_login_count', 'locked_until', 'last_login_ip'] as $col) {
            $say(Schema::hasColumn('users', $col), 'column users.' . $col);
        }

        $routes = ['account.show', 'account.update', 'account.password', 'account.password.update', 'access.users.index', 'access.users.create', 'access.users.store', 'access.users.edit', 'access.users.update',
            'access.users.status', 'access.users.reset', 'access.users.permissions', 'access.users.permissions.update', 'access.users.permissions.reset', 'access.users.destroy', 'access.users.restore',
            'access.roles.index', 'access.roles.show', 'access.roles.update', 'access.roles.reset', 'access.history.index', 'access.history.export', 'platform.signins', 'platform.users.reset',
            'public.home', 'public.register', 'login', 'logout', 'home', 'property.switch', 'properties.index', 'properties.store', 'platform.dashboard', 'platform.accounts.index', 'platform.plans.index', 'platform.users.index', 'platform.activity', 'platform.settings'];
        foreach ($routes as $r) {
            $say(Route::has($r), 'route ' . $r);
        }

        $views = ['account.show', 'account.password', 'access.users.index', 'access.users.form', 'access.users.created', 'access.roles.index', 'access.roles.matrix', 'access.history.index', 'platform.signins.index',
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
ST_EOF, 'Command: Dahiinn:install (adds the identity upgrade step)');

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
            $codes = $rows->pluck('h.user_code')->all();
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
            $codes = $rows->pluck('h.user_code')->all();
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
ST_EOF, 'Command: Dahiinn:selftest (1.1 checks plus permissions, sign-in, passwords, history, pages)');

    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files written so far.');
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

    /* ---------------- --check only ---------------- */
    if ($o['check']) {
        return dah_run_check($dir);
    }

    /* ---------------- 1. PC, project, database, version ---------------- */
    dah_check_environment();
    dah_require_project($dir);
    $env = dah_read_env($dir);

    $pdo = null;
    if (!$o['files-only']) {
        $pdo = dah_db_open($o, $env);
        $GLOBALS['DAH']['opt'] = $o;
    }
    dah_guard_version($dir, $pdo);

    /* ---------------- 2. application files ---------------- */
    dah_files_core();
    dah_files_web();
    dah_files_commands();

    $manifest = dah_write_manifest($dir);
    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files written. Manifest: ' . dah_rel($dir, $manifest));
    if ($GLOBALS['DAH']['backup']['count'] > 0) {
        dah_ok($GLOBALS['DAH']['backup']['count'] . ' files of sub-phase 1.1 were replaced; the old versions are kept in ' . dah_rel($dir, (string) $GLOBALS['DAH']['backup']['dir']));
    }

    if ($o['files-only']) {
        dah_head('Done (--files-only)');
        dah_ok('The application files were written. No migration or database step was run.');
        return 0;
    }

    /* ---------------- 3. syntax check before touching the database ---------------- */
    dah_head('Checking the written code');
    if (dah_lint_generated($dir) > 0) {
        dah_fail('Some generated files have a syntax error (listed above). Nothing was written to the database. Paste this screen to me and I will send the corrected file.');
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

    /* ---------------- 5. reference data, identity upgrade ---------------- */
    dah_head('Reference data and identity upgrade');
    $args = 'Dahiinn:install';
    if ($o['no-demo']) {
        $args .= ' --no-demo';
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

    dah_head('Self-test (1.1 isolation checks plus permissions, rank rule, sign-in rules, passwords, history, pages)');
    $selftestCode = dah_artisan('Dahiinn:selftest');

    /* ---------------- 8. final report ---------------- */
    dah_say();
    dah_say('==============================================================');
    dah_say(' DAHIINN P1.S2 - FINAL REPORT');
    dah_say('==============================================================');
    dah_say('  Install check : ' . ($checkCode === 0 ? 'PASS' : 'PROBLEMS (see above)'));
    dah_say('  Code check    : ' . ($codeCheck === 0 ? 'PASS' : 'PROBLEMS (see above)'));
    dah_say('  Self-test     : ' . ($selftestCode === 0 ? 'ALL PASSED' : 'FAILURES (see the list above)'));
    dah_say('  Files written : ' . count($GLOBALS['DAH']['manifest']) . '  (list: ' . dah_rel($dir, $manifest) . ')');
    dah_say();
    dah_say('  Open the site:  php artisan serve  in this folder, then  http://127.0.0.1:8000  (or http://dahiinn.test with Laragon).');
    dah_say('  Sign in at /login . Key logins are unchanged from 1.1 (see CREDENTIALS_P1_S1.txt).');
    dah_say('  New in 1.2: Change Password and My Account (top of every page), Users & Access, Roles & Permissions,');
    dah_say('  Sign-in history, platform Sign-ins. People you create get a temporary password and must change it at first sign-in.');
    dah_say();
    dah_say('  Next sub-phase: 1.3 (locked UI shell: Home grid, Settings tree, themes, 30 languages, time zones).');
    dah_say('==============================================================');

    return ($checkCode === 0 && $codeCheck === 0 && $selftestCode === 0) ? 0 : 1;
}

exit(dah_main($argv));

/* ===================== END OF PART 3 of 3 - the installer is complete ===================== */
