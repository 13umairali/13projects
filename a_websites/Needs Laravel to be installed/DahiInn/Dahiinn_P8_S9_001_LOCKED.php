<?php
/**


































 * Dahiinn P8.S9 ID-0001 LOCKED R1
 *
 * DAHIINN - Hotel Management SaaS
 * Installer for Phase 8, Sub-phase 8.9 (More chart types: funnel, waterfall, bars against a target, heat map, table with colour rules, matrix with totals, and saved views).
 * An UPGRADE of sub-phase 8.8. No new database table: it changes the chart script, theme file and chart service.
 * Locked file name : Dahiinn_P8_S9_001_LOCKED.php   (assembled from 3 numbered parts)
 * Revision         : R1
 *
 * Run it from the Laragon Terminal, inside C:\\Laragon\\www\\DahiInn :
 *     php Dahiinn_P8_S9_001_LOCKED.php
 *
 * PART MAP (the three parts are joined in order into ONE php file):
 *   part 1 : header, options, helpers, version markers, file writer (with automatic backup), --check,
 *            then the code: chart script, theme file, chart service, Settings list, service worker cache version
 *   part 2 : the pages (Blade views), routes, page shell
 *   part 3 : self-test (groups 82 to 87), main program flow, final report
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    echo "Please run this file from a terminal:  php Dahiinn_P8_S9_001_LOCKED.php\n";
    exit(1);
}

date_default_timezone_set('UTC');

const DS = DIRECTORY_SEPARATOR;
const DAH_PRODUCT = 'Dahiinn';
const DAH_PHASE = 8;
const DAH_SUB = 9;
const DAH_VERSION = '8.9';
const DAH_REVISION = 'R1';
const DAH_INSTALLER_FILE = 'Dahiinn_P8_S9_001_LOCKED.php';
const DAH_TAG = 'Dahiinn P8.S9';
const DAH_MANIFEST_FILE = 'Dahiinn_P8_S9_003_LOCKED.txt';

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
    dah_say('This installer UPGRADES a project that already runs sub-phase 8.8.');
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

/* Stops unless this folder is a Dahiinn project at version 8.8 or newer. */
function dah_require_project(string $dir): void
{
    if (!is_file($dir . DS . 'artisan')) {
        dah_fail('There is no Laravel project in ' . $dir . '. This installer upgrades sub-phase 8.8: run Dahiinn_P8_S8_001_LOCKED.php first.');
    }
    $m = dah_marker_read($dir);
    $v = $m['version'] ?? null;
    if ($v === null) {
        dah_fail('The project in ' . $dir . ' has no Dahiinn version marker (storage/app/Dahiinn_version.json). Run Dahiinn_P1_S1_001_LOCKED.php first.');
    }
    if (version_compare((string) $v, '8.8', '<')) {
        dah_fail('The project is at version ' . $v . '. This installer needs sub-phase 8.8 (run Dahiinn_P8_S8_001_LOCKED.php first).');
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
        $GLOBALS['DAH']['backup_dir'] = dah_dir() . DS . 'storage' . DS . 'app' . DS . 'Dahiinn_backup_P8_S9_' . gmdate('Ymd_His');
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
    $bin = strncmp($content, 'BASE64:', 7) === 0;
    if ($bin) {
        $content = (string) base64_decode(substr($content, 7), true);
        if ($content === '') {
            dah_fail('The picture file ' . $rel . ' inside this installer is damaged.');
        }
    }

    if ($bin) {
        // picture files carry no text tag
    } elseif (substr($name, -10) === '.blade.php') {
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

    if (!$bin && ($content === '' || substr($content, -1) !== "\n")) {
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
            if (substr((string) $n, -1) === '.') {
                continue; /* the name is finished in code: not checkable here */
            }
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
/* PART 1 of 3 - (Dahiinn P8.S8) Power BI style layer */
/* ====================================================================== */

function dah_files_code(): void
{
    dah_put('public/js/dahiinn-charts.js', <<<'ST_EOF'
/* Dahiinn P8.S9 ID-0052 LOCKED R1 */
/*
 * Dahiinn charts kit: plain JavaScript and inline SVG. No library, no CDN, works offline.
 * - Every colour is a CSS variable (--ch-1 ... --ch-7, --ch-text, --ch-label, --ch-grid, --ch-track, --dash-card). No colour is written in this file.
 * - Sharp: no blur, no glow and no filter anywhere.
 * - Bad data never breaks a chart: text, nulls, NaN and negative numbers become zero; long lists are limited; long labels are shortened.
 * Data shapes (the server calculates the numbers):
 *   area {labels, series:[{name, values}]}      mirror {labels, up, down}            tubes {items:[{label, value 0..100}]}
 *   rings {steps:[{label, value}]}              hbars {items:[{label, value, max?}]}  donut {segments:[{label, value}], center}
 *   gauge {value, max, label}                   radar {axes, series:[{name, values}]} barline {labels, bars, line}
 *   mountains {labels, series}                  monthbars {values (12)}               tabs {tabs:[{label, chart, data}]}
 *   wheel {phases:[{label, done | value}]}
 *   funnel {steps:[{label, value}]}             waterfall {items:[{label, value (may be negative)}], total?}   bullet {items:[{label, value, target?, max?}]}
 *   heatmap {rows:[labels], cols:[labels], values:[[numbers]], max?}
 *   table {columns:[{label, align?, kind?:'bar', good?, bad?, dir?:'high'|'low'}], rows:[[cell]]}   cell = text, number or {v, tone?:'good'|'warn'|'bad'}
 *   matrix {rowsLabel?, cols:[labels], rows:[{label, values:[numbers]}], totals?:true}
 * Dashboard JSON: {asOf, currency?, kpis:[{label, value, hint?, target?:{label,pct}, change?:{text,dir,good}, spark?:[numbers]}], charts:[{id, type, title, sub?, size, data, error?}],
 *   slicers?:[{param,label,value,options:[{id,label}]}], filters?:[{param,label,value}]}
 * Power BI style (only when Settings allows it): KPI cards with target, change and sparkline; slicers; click a bar or month to filter the other charts (hbars/monthbars items carry id and data.click = the filter name); full screen per chart.
 */
(function (global) {
    'use strict';

    var uid = 0;
    var CFG = { types: {}, export: true, topN: 8, maxPoints: 400, powerbi: false, savedViews: false, locale: undefined, labels: {} };
    var TYPES = ['area', 'mirror', 'tubes', 'rings', 'hbars', 'donut', 'gauge', 'radar', 'barline', 'mountains', 'monthbars', 'tabs', 'wheel', 'funnel', 'waterfall', 'bullet', 'heatmap', 'table', 'matrix'];
    var TXT = {
        empty: 'No data yet. Add entries to see your own numbers here.',
        loading: 'Loading...',
        error: 'This chart could not be loaded.',
        retry: 'Try again',
        off: 'This chart type is switched off in Settings.',
        nums: 'Show numbers',
        other: 'Other',
        asof: 'As of',
        offline: 'You are offline. Showing the last loaded figures.',
        full: 'Full screen',
        close: 'Close',
        clear: 'Clear filters',
        target: 'Target',
        views: 'Views',
        pickView: 'Choose a saved view',
        saveView: 'Save view',
        delView: 'Delete view',
        viewName: 'Name this view',
        good: 'good',
        watch: 'watch',
        low: 'low'
    };

    /* ------------------------------------------------------------ helpers ------------------------------------------------------------ */

    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function num(v) {
        var n = typeof v === 'number' ? v : parseFloat(v);
        return isFinite(n) ? n : 0;
    }
    function pos(v) {
        var n = num(v);
        return n < 0 ? 0 : n;
    }
    function arr(v) {
        return Object.prototype.toString.call(v) === '[object Array]' ? v : [];
    }
    function short(s, n) {
        s = String(s === null || s === undefined ? '' : s);
        return s.length > n ? s.slice(0, n - 1) + '…' : s;
    }
    function fmt(n) {
        n = num(n);
        try {
            return n.toLocaleString(CFG.locale || undefined, { maximumFractionDigits: 2 });
        } catch (e) {
            return String(Math.round(n * 100) / 100);
        }
    }
    function r1(n) {
        return Math.round(n * 10) / 10;
    }
    function col(i) {
        return 'var(--ch-' + ((((i % 7) + 7) % 7) + 1) + ')';
    }
    /* two shades of the same theme colour: the colour itself and the colour mixed with the text colour of the theme */
    function deep(i) {
        return 'color-mix(in srgb, ' + col(i) + ' 72%, var(--ch-text))';
    }
    function id(p) {
        uid += 1;
        return 'dch' + p + uid;
    }
    function open(w, h, label) {
        return '<svg class="dch-svg' + (w >= 600 ? ' w' : '') + '" viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="' + esc(label) + '" shape-rendering="geometricPrecision" xmlns="http://www.w3.org/2000/svg">';
    }
    /* a solid blend of two theme colours; the area ones fade into the card colour, never into transparency */
    function grad(gid, c1, c2, vertical) {
        return '<linearGradient id="' + gid + '" x1="0" y1="0" x2="' + (vertical === false ? 1 : 0) + '" y2="' + (vertical === false ? 0 : 1) + '">' +
            '<stop offset="0" style="stop-color:' + c1 + '"/><stop offset="1" style="stop-color:' + c2 + '"/></linearGradient>';
    }
    function niceMax(m) {
        if (!(m > 0)) { return 1; }
        var p = Math.pow(10, Math.floor(Math.log(m) / Math.LN10));
        var f = m / p;
        var n = f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10;
        return n * p;
    }
    function smooth(pts, top, bottom) {
        if (!pts.length) { return ''; }
        var d = 'M' + r1(pts[0][0]) + ',' + r1(pts[0][1]);
        for (var i = 0; i < pts.length - 1; i++) {
            var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
            var c1y = Math.min(bottom, Math.max(top, p1[1] + (p2[1] - p0[1]) / 6));
            var c2y = Math.min(bottom, Math.max(top, p2[1] - (p3[1] - p1[1]) / 6));
            d += 'C' + r1(p1[0] + (p2[0] - p0[0]) / 6) + ',' + r1(c1y) + ' ' + r1(p2[0] - (p3[0] - p1[0]) / 6) + ',' + r1(c2y) + ' ' + r1(p2[0]) + ',' + r1(p2[1]);
        }
        return d;
    }
    function polar(cx, cy, r, deg) {
        var a = (deg - 90) * Math.PI / 180;
        return [cx + r * Math.cos(a), cy + r * Math.sin(a)];
    }
    function arc(cx, cy, r, a0, a1) {
        var s = polar(cx, cy, r, a0), e = polar(cx, cy, r, a1);
        return 'M' + r1(s[0]) + ',' + r1(s[1]) + 'A' + r + ',' + r + ' 0 ' + ((a1 - a0) > 180 ? 1 : 0) + ' 1 ' + r1(e[0]) + ',' + r1(e[1]);
    }
    function slice(cx, cy, r0, r1, a0, a1) {
        if (a1 - a0 >= 359.99) { a1 = a0 + 359.99; }
        var s0 = polar(cx, cy, r1, a0), e0 = polar(cx, cy, r1, a1), s1 = polar(cx, cy, r0, a1), e1 = polar(cx, cy, r0, a0);
        var big = (a1 - a0) > 180 ? 1 : 0;
        return 'M' + r1x(s0) + 'A' + r1 + ',' + r1 + ' 0 ' + big + ' 1 ' + r1x(e0) + 'L' + r1x(s1) + 'A' + r0 + ',' + r0 + ' 0 ' + big + ' 0 ' + r1x(e1) + 'Z';
    }
    function r1x(p) {
        return r1(p[0]) + ',' + r1(p[1]);
    }
    function tip(title, lines) {
        return ' data-tip="' + esc([title].concat(lines || []).join('\n')) + '"';
    }
    function limit(list, n) {
        return list.length > n ? list.slice(0, n) : list;
    }
    function labelsOf(d, n) {
        var l = arr(d && d.labels).map(function (x) { return String(x === null || x === undefined ? '' : x); });
        while (l.length < n) { l.push(String(l.length + 1)); }
        return l;
    }
    function monthNames() {
        var out = [];
        for (var i = 0; i < 12; i++) {
            try {
                out.push(new Date(2024, i, 1).toLocaleDateString(CFG.locale || undefined, { month: 'short' }));
            } catch (e) {
                out.push(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][i]);
            }
        }
        return out;
    }
    function xLabelsSvg(labels, xs, y, maxFit) {
        var step = Math.max(1, Math.ceil(labels.length / maxFit)), out = '';
        for (var i = 0; i < labels.length; i += step) {
            out += '<text x="' + r1(xs[i]) + '" y="' + y + '" text-anchor="middle">' + esc(short(labels[i], 10)) + '</text>';
        }
        return out;
    }
    function yAxis(L, R, T, B, max, ticks) {
        var out = '';
        for (var i = 0; i <= ticks; i++) {
            var y = B - (B - T) * i / ticks;
            out += '<line class="grid" x1="' + L + '" x2="' + R + '" y1="' + r1(y) + '" y2="' + r1(y) + '"/>';
            out += '<text x="' + (L - 6) + '" y="' + r1(y + 4) + '" text-anchor="end">' + esc(fmt(max * i / ticks)) + '</text>';
        }
        return out;
    }
    function legend(names) {
        if (names.length < 2) { return ''; }
        return '<ul class="dch-legend">' + names.map(function (n, i) { return '<li><i style="background:' + col(i) + '"></i>' + esc(short(n, 28)) + '</li>'; }).join('') + '</ul>';
    }
    function cleanSeries(list, n) {
        return arr(list).slice(0, 7).map(function (s, i) {
            var v = arr(s && s.values).slice(0, CFG.maxPoints).map(pos);
            while (v.length < n) { v.push(0); }
            v = v.slice(0, n);
            return { name: String((s && s.name) || ('Series ' + (i + 1))), values: v };
        });
    }
    function total(a) {
        var t = 0;
        for (var i = 0; i < a.length; i++) { t += a[i]; }
        return t;
    }

    /* each renderer returns {html, rows (for "Show numbers"), empty} */

    /* ------------------------------------------------------------ 1. smooth area line ------------------------------------------------------------ */
    function area(d) {
        var labels = limit(arr(d && d.labels), CFG.maxPoints);
        var n = labels.length;
        var series = cleanSeries(d && d.series, n);
        if (!n || !series.length) { return { empty: true }; }
        labels = labelsOf({ labels: labels }, n);
        var W = 640, H = 260, L = 46, R = 14, T = 14, B = 232;
        var max = 0, s, i;
        for (s = 0; s < series.length; s++) { for (i = 0; i < n; i++) { max = Math.max(max, series[s].values[i]); } }
        max = niceMax(max);
        var xs = [];
        for (i = 0; i < n; i++) { xs.push(n === 1 ? (L + R + W - 2 * R) / 2 : L + (W - L - R) * i / (n - 1)); }
        var y = function (v) { return B - (B - T) * v / max; };
        var defs = '', body = '';
        for (s = series.length - 1; s >= 0; s--) {
            var gid = id('a');
            defs += grad(gid, col(s), 'var(--dash-card)');
            var pts = series[s].values.map(function (v, k) { return [xs[k], y(v)]; });
            var line = smooth(pts, T, B);
            if (n > 1) { body += '<path d="' + line + 'L' + r1(xs[n - 1]) + ',' + B + 'L' + r1(xs[0]) + ',' + B + 'Z" style="fill:url(#' + gid + ')"/>'; }
            body += '<path d="' + line + '" style="fill:none;stroke:' + col(s) + ';stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round"/>';
        }
        var cols = '', slot = n === 1 ? W - L - R : (W - L - R) / (n - 1);
        for (i = 0; i < n; i++) {
            var lines = series.map(function (se) { return se.name + ': ' + fmt(se.values[i]); });
            cols += '<g class="dch-col" tabindex="0"' + tip(labels[i], lines) + '><rect class="dch-hit" x="' + r1(xs[i] - slot / 2) + '" y="' + T + '" width="' + r1(slot) + '" height="' + (B - T) + '" style="fill:transparent"/>' +
                '<line class="dch-vline" x1="' + r1(xs[i]) + '" x2="' + r1(xs[i]) + '" y1="' + T + '" y2="' + B + '"/>' +
                series.map(function (se, k) { return '<circle class="dch-dot dot" cx="' + r1(xs[i]) + '" cy="' + r1(y(se.values[i])) + '" r="4.5" style="stroke:' + col(k) + '"/>'; }).join('') + '</g>';
        }
        var rows = [['']. concat(series.map(function (x) { return x.name; }))];
        for (i = 0; i < n; i++) { rows.push([labels[i]].concat(series.map(function (x) { return fmt(x.values[i]); }))); }
        return {
            html: open(W, H, 'Area chart') + '<defs>' + defs + '</defs>' + yAxis(L, W - R, T, B, max, 4) + body + xLabelsSvg(labels, xs, 252, 9) + cols + '</svg>' + legend(series.map(function (x) { return x.name; })),
            rows: rows
        };
    }

    /* ------------------------------------------------------------ 2. mirrored bars ------------------------------------------------------------ */
    function mirror(d) {
        var up = limit(arr(d && d.up).map(pos), CFG.maxPoints), down = limit(arr(d && d.down).map(pos), CFG.maxPoints);
        var n = Math.max(up.length, down.length);
        if (!n || (total(up) + total(down)) === 0) { return { empty: true }; }
        while (up.length < n) { up.push(0); }
        while (down.length < n) { down.push(0); }
        var labels = labelsOf(d, n).slice(0, n);
        var W = 640, H = 270, L = 46, R = 14, mid = 130, half = 104;
        var max = niceMax(Math.max.apply(null, up.concat(down)));
        var slot = (W - L - R) / n, bw = Math.max(4, Math.min(28, slot * 0.6));
        var g1 = id('m'), g2 = id('m');
        var out = '<defs>' + grad(g1, col(0), deep(0)) + grad(g2, col(1), deep(1)) + '</defs>';
        out += '<line class="grid" x1="' + L + '" x2="' + (W - R) + '" y1="' + mid + '" y2="' + mid + '"/>';
        out += '<text x="' + (L - 6) + '" y="' + (mid - half + 4) + '" text-anchor="end">' + esc(fmt(max)) + '</text><text x="' + (L - 6) + '" y="' + (mid + half + 4) + '" text-anchor="end">' + esc(fmt(max)) + '</text><text x="' + (L - 6) + '" y="' + (mid + 4) + '" text-anchor="end">0</text>';
        var xs = [], i;
        for (i = 0; i < n; i++) {
            var cx = L + slot * i + slot / 2, hu = half * up[i] / max, hd = half * down[i] / max;
            xs.push(cx);
            out += '<g class="dch-col" tabindex="0"' + tip(labels[i], [(CFG.labels.up || 'Up') + ': ' + fmt(up[i]), (CFG.labels.down || 'Down') + ': ' + fmt(down[i])]) + '>' +
                '<rect class="dch-hit" x="' + r1(cx - slot / 2) + '" y="10" width="' + r1(slot) + '" height="' + (2 * half + 20) + '" style="fill:transparent"/>' +
                '<rect class="dch-bar" x="' + r1(cx - bw / 2) + '" y="' + r1(mid - hu) + '" width="' + r1(bw) + '" height="' + r1(hu) + '" rx="4" style="fill:url(#' + g1 + ')"/>' +
                '<rect class="dch-bar" x="' + r1(cx - bw / 2) + '" y="' + mid + '" width="' + r1(bw) + '" height="' + r1(hd) + '" rx="4" style="fill:url(#' + g2 + ')"/></g>';
        }
        out += xLabelsSvg(labels, xs, 262, 10);
        var rows = [['', CFG.labels.up || 'Up', CFG.labels.down || 'Down']];
        for (i = 0; i < n; i++) { rows.push([labels[i], fmt(up[i]), fmt(down[i])]); }
        return { html: open(W, H, 'Mirrored bars') + out + '</svg>' + legend([CFG.labels.up || 'Up', CFG.labels.down || 'Down']), rows: rows };
    }

    /* ------------------------------------------------------------ 3. tall thin tube meters ------------------------------------------------------------ */
    function tubes(d) {
        var items = limit(arr(d && d.items), 12);
        if (!items.length) { return { empty: true }; }
        var n = items.length, slot = 70, W = Math.max(300, n * slot), H = 250, th = 150, tw = 26, top = 36;
        var pid = id('t'), out = '<defs><pattern id="' + pid + '" patternUnits="userSpaceOnUse" width="8" height="8" patternTransform="rotate(45)"><rect width="8" height="8" style="fill:var(--ch-1)"/><rect width="4" height="8" style="fill:color-mix(in srgb, var(--ch-1) 72%, var(--ch-text))"/></pattern></defs>';
        var rows = [['', '%']];
        items.forEach(function (it, i) {
            var v = Math.min(100, pos(it && it.value)), cx = slot * i + slot / 2, h = th * v / 100, label = String((it && it.label) || '');
            rows.push([label, fmt(v)]);
            out += '<g class="dch-col" tabindex="0"' + tip(label, [fmt(v) + '%']) + '>' +
                '<rect class="track" x="' + (cx - tw / 2) + '" y="' + top + '" width="' + tw + '" height="' + th + '" rx="' + tw / 2 + '"/>' +
                (h > 0 ? '<rect x="' + (cx - tw / 2) + '" y="' + r1(top + th - h) + '" width="' + tw + '" height="' + r1(h) + '" rx="' + tw / 2 + '" style="fill:' + (i === 0 ? 'url(#' + pid + ')' : col(i)) + '"/>' : '') +
                '<text class="t-main" x="' + cx + '" y="' + (top - 10) + '" text-anchor="middle" style="font-size:13px">' + esc(fmt(v)) + '%</text>' +
                '<text x="' + cx + '" y="' + (top + th + 18) + '" text-anchor="middle">' + esc(short(label, 11)) + '</text></g>';
        });
        return { html: open(W, H, 'Tube meters') + out + '</svg>', rows: rows };
    }

    /* ------------------------------------------------------------ 4. stacked rings that grow step by step ------------------------------------------------------------ */
    function rings(d) {
        var steps = limit(arr(d && d.steps), 8);
        if (!steps.length) { return { empty: true }; }
        var n = steps.length, slot = 74, W = Math.max(300, n * slot), H = 62 + n * 26 + 40, base = H - 46;
        var out = '', rows = [['', '']];
        steps.forEach(function (s, i) {
            var cx = slot * i + slot / 2, label = String((s && s.label) || ''), v = num(s && s.value);
            rows.push([label, fmt(v)]);
            var g = '';
            for (var k = 0; k <= i; k++) { g += '<circle cx="' + cx + '" cy="' + (base - k * 24) + '" r="10" style="fill:none;stroke:' + col(i) + ';stroke-width:5"/>'; }
            out += '<g class="dch-col" tabindex="0"' + tip(label, [fmt(v)]) + '>' + g + '<text x="' + cx + '" y="' + (base + 28) + '" text-anchor="middle">' + esc(short(label, 11)) + '</text>' +
                '<text class="t-main" x="' + cx + '" y="' + (base + 42) + '" text-anchor="middle">' + esc(fmt(v)) + '</text></g>';
        });
        return { html: open(W, H + 8, 'Rings growing step by step') + out + '</svg>', rows: rows };
    }

    /* ------------------------------------------------------------ 5. horizontal progress bars ------------------------------------------------------------ */
    function hbars(d) {
        var items = limit(arr(d && d.items), Math.max(CFG.topN, 12));
        if (!items.length) { return { empty: true }; }
        var vals = items.map(function (x) { return pos(x && x.value); });
        var maxAll = Math.max.apply(null, vals);
        if (!(maxAll > 0)) { return { empty: true }; }
        var W = 640, rowH = 40, H = items.length * rowH + 12, L = 160, R = 56, bw = W - L - R, rows = [['', '', '%']], out = '', defs = '';
        var click = CFG.powerbi && d && d.click ? String(d.click) : '';
        items.forEach(function (it, i) {
            var label = String((it && it.label) || ''), v = vals[i], mx = pos(it && it.max) || maxAll, p = Math.min(100, mx > 0 ? v / mx * 100 : 0), y = 6 + i * rowH, gid = id('h');
            var cid = click && it && it.id !== undefined && it.id !== null ? ' data-dch-param="' + esc(click) + '" data-dch-id="' + esc(it.id) + '" role="button"' : '';
            defs += grad(gid, col(i), deep(i), false);
            rows.push([label, fmt(v), fmt(p) + '%']);
            out += '<g class="dch-col' + (cid ? ' dch-clk' : '') + (it && it.on ? ' dch-on' : '') + '" tabindex="0"' + cid + tip(label, [fmt(v), fmt(p) + '%']) + '>' +
                '<text x="' + (L - 8) + '" y="' + (y + 19) + '" text-anchor="end" style="fill:var(--ch-text)">' + esc(short(label, 22)) + '</text>' +
                '<rect class="track" x="' + L + '" y="' + (y + 6) + '" width="' + bw + '" height="14" rx="7"/>' +
                (p > 0 ? '<rect class="dch-bar" x="' + L + '" y="' + (y + 6) + '" width="' + r1(Math.max(14, bw * p / 100)) + '" height="14" rx="7" style="fill:url(#' + gid + ')"/>' : '') +
                '<text x="' + (W - R + 8) + '" y="' + (y + 17) + '">' + esc(fmt(p)) + '%</text></g>';
        });
        return { html: open(W, H, 'Progress bars') + '<defs>' + defs + '</defs>' + out + '</svg>', rows: rows };
    }

    /* ------------------------------------------------------------ 6. donut ------------------------------------------------------------ */
    function donut(d) {
        var segs = arr(d && d.segments).map(function (s) { return { label: String((s && s.label) || ''), value: pos(s && s.value) }; }).filter(function (s) { return s.value > 0; });
        if (!segs.length) { return { empty: true }; }
        segs.sort(function (a, b) { return b.value - a.value; });
        if (segs.length > CFG.topN) {
            var rest = segs.slice(CFG.topN - 1), sum = 0;
            rest.forEach(function (s) { sum += s.value; });
            segs = segs.slice(0, CFG.topN - 1).concat([{ label: TXT.other, value: sum }]);
        }
        var tot = 0;
        segs.forEach(function (s) { tot += s.value; });
        var W = 320, H = 250, cx = 160, cy = 118, R0 = 58, R1 = 100, a = 0, out = '', rows = [['', '', '%']];
        segs.forEach(function (s, i) {
            var span = 360 * s.value / tot, p = s.value / tot * 100;
            rows.push([s.label, fmt(s.value), fmt(p) + '%']);
            out += '<path class="dch-bar edge" d="' + slice(cx, cy, R0, R1, a, a + span) + '" style="fill:' + col(i) + '"' + tip(s.label, [fmt(s.value), fmt(p) + '% of ' + fmt(tot)]) + ' tabindex="0"/>';
            a += span;
        });
        var c = d && d.center, cmain = c && typeof c === 'object' ? c.value : c, csub = c && typeof c === 'object' ? c.label : '';
        if (cmain === undefined || cmain === null || cmain === '') { cmain = fmt(tot); }
        out += '<text class="t-main" x="' + cx + '" y="' + (cy + 2) + '" text-anchor="middle" style="font-size:22px">' + esc(short(cmain, 12)) + '</text>';
        if (csub) { out += '<text x="' + cx + '" y="' + (cy + 20) + '" text-anchor="middle">' + esc(short(csub, 16)) + '</text>'; }
        return { html: open(W, H, 'Donut chart') + out + '</svg>' + legend(segs.map(function (s) { return s.label; })), rows: rows };
    }

    /* ------------------------------------------------------------ 7. half-circle gauge ------------------------------------------------------------ */
    function gauge(d) {
        var max = pos(d && d.max) || 100, v = Math.min(max, pos(d && d.value)), p = v / max;
        if (d === null || d === undefined || (d.value === undefined && d.max === undefined)) { return { empty: true }; }
        var W = 320, H = 200, cx = 160, cy = 160, r = 112, a = -90 + 180 * p, e = polar(cx, cy, r, a), gid = id('g');
        var out = '<defs>' + grad(gid, col(0), col(1), false) + '</defs>' +
            '<path class="track-s" d="' + arc(cx, cy, r, -90, 90) + '" style="stroke-width:18;stroke-linecap:round"/>' +
            (p > 0 ? '<path d="' + arc(cx, cy, r, -90, a) + '" style="fill:none;stroke:url(#' + gid + ');stroke-width:18;stroke-linecap:round"/>' +
                '<circle cx="' + r1(e[0]) + '" cy="' + r1(e[1]) + '" r="9" class="dot" style="stroke:' + col(1) + '"/>' : '') +
            '<text class="t-main" x="' + cx + '" y="' + (cy - 14) + '" text-anchor="middle" style="font-size:30px">' + esc(fmt(v)) + '</text>' +
            '<text x="' + cx + '" y="' + (cy + 8) + '" text-anchor="middle">' + esc(short((d && d.label) || '', 26)) + ' / ' + esc(fmt(max)) + '</text>' +
            '<text x="' + (cx - r) + '" y="' + (cy + 28) + '" text-anchor="middle">0</text><text x="' + (cx + r) + '" y="' + (cy + 28) + '" text-anchor="middle">' + esc(fmt(max)) + '</text>';
        return { html: open(W, H, 'Gauge') + '<g' + tip((d && d.label) || 'Gauge', [fmt(v) + ' / ' + fmt(max), fmt(p * 100) + '%']) + ' class="dch-col" tabindex="0">' + out + '</g></svg>', rows: [['', ''], [String((d && d.label) || ''), fmt(v) + ' / ' + fmt(max)]] };
    }

    /* ------------------------------------------------------------ 8. radar ------------------------------------------------------------ */
    function radar(d) {
        var axes = limit(arr(d && d.axes).map(String), 10);
        if (axes.length < 3) { return { empty: true }; }
        var series = cleanSeries(d && d.series, axes.length).slice(0, 4);
        var max = pos(d && d.max);
        if (!max) { series.forEach(function (s) { s.values.forEach(function (v) { max = Math.max(max, v); }); }); }
        if (!series.length || !(max > 0)) { return { empty: true }; }
        max = niceMax(max);
        var W = 360, H = 300, cx = 180, cy = 150, R = 100, n = axes.length, out = '', k, i;
        for (k = 1; k <= 4; k++) {
            var ring = [];
            for (i = 0; i < n; i++) { ring.push(r1x(polar(cx, cy, R * k / 4, 360 * i / n))); }
            out += '<polygon points="' + ring.join(' ') + '" style="fill:none;stroke:var(--ch-grid);stroke-width:1"/>';
        }
        for (i = 0; i < n; i++) {
            var e = polar(cx, cy, R, 360 * i / n), t = polar(cx, cy, R + 16, 360 * i / n);
            out += '<line class="grid" x1="' + cx + '" y1="' + cy + '" x2="' + r1(e[0]) + '" y2="' + r1(e[1]) + '"/><text x="' + r1(t[0]) + '" y="' + r1(t[1] + 4) + '" text-anchor="middle">' + esc(short(axes[i], 12)) + '</text>';
        }
        series.forEach(function (s, si) {
            var pts = s.values.map(function (v, j) { return r1x(polar(cx, cy, R * Math.min(1, v / max), 360 * j / n)); });
            out += '<polygon points="' + pts.join(' ') + '" style="fill:' + col(si) + ';fill-opacity:.28;stroke:' + col(si) + ';stroke-width:2.5;stroke-linejoin:round"/>';
            s.values.forEach(function (v, j) {
                var p = polar(cx, cy, R * Math.min(1, v / max), 360 * j / n);
                out += '<circle class="dch-col dot" tabindex="0" cx="' + r1(p[0]) + '" cy="' + r1(p[1]) + '" r="5" style="stroke:' + col(si) + '"' + tip(axes[j], [s.name + ': ' + fmt(v)]) + '/>';
            });
        });
        var rows = [[''].concat(series.map(function (s) { return s.name; }))];
        axes.forEach(function (a, j) { rows.push([a].concat(series.map(function (s) { return fmt(s.values[j]); }))); });
        return { html: open(W, H, 'Radar chart') + out + '</svg>' + legend(series.map(function (s) { return s.name; })), rows: rows };
    }

    /* ------------------------------------------------------------ 9. rounded bars plus a smooth line ------------------------------------------------------------ */
    function barline(d) {
        var bars = limit(arr(d && d.bars).map(pos), CFG.maxPoints), line = limit(arr(d && d.line).map(pos), CFG.maxPoints);
        var n = Math.max(bars.length, line.length);
        if (!n || (total(bars) + total(line)) === 0) { return { empty: true }; }
        while (bars.length < n) { bars.push(0); }
        while (line.length < n) { line.push(0); }
        var labels = labelsOf(d, n).slice(0, n), W = 640, H = 260, L = 46, R = 14, T = 14, B = 232;
        var max = niceMax(Math.max.apply(null, bars.concat(line))), slot = (W - L - R) / n, bw = Math.max(4, Math.min(30, slot * 0.55)), gid = id('b');
        var y = function (v) { return B - (B - T) * v / max; };
        var out = '<defs>' + grad(gid, col(0), deep(0)) + '</defs>' + yAxis(L, W - R, T, B, max, 4), xs = [], pts = [], i;
        for (i = 0; i < n; i++) {
            var cx = L + slot * i + slot / 2;
            xs.push(cx);
            pts.push([cx, y(line[i])]);
            out += '<rect class="dch-bar" x="' + r1(cx - bw / 2) + '" y="' + r1(y(bars[i])) + '" width="' + r1(bw) + '" height="' + r1(B - y(bars[i])) + '" rx="5" style="fill:url(#' + gid + ')"/>';
        }
        out += '<path d="' + smooth(pts, T, B) + '" style="fill:none;stroke:' + col(2) + ';stroke-width:2.5;stroke-linecap:round"/>';
        var nm = (d && d.names) || {}, bn = nm.bars || 'Bars', ln = nm.line || 'Line', cols = '';
        for (i = 0; i < n; i++) {
            cols += '<g class="dch-col" tabindex="0"' + tip(labels[i], [bn + ': ' + fmt(bars[i]), ln + ': ' + fmt(line[i])]) + '><rect class="dch-hit" x="' + r1(xs[i] - slot / 2) + '" y="' + T + '" width="' + r1(slot) + '" height="' + (B - T) + '" style="fill:transparent"/>' +
                '<circle class="dot" cx="' + r1(xs[i]) + '" cy="' + r1(pts[i][1]) + '" r="4" style="stroke:' + col(2) + '"/></g>';
        }
        var rows = [['', bn, ln]];
        for (i = 0; i < n; i++) { rows.push([labels[i], fmt(bars[i]), fmt(line[i])]); }
        return { html: open(W, H, 'Bars and line') + out + xLabelsSvg(labels, xs, 252, 10) + cols + '</svg>' + legend([bn, ln].map(String)), rows: rows };
    }

    /* ------------------------------------------------------------ 10. mountain curves ------------------------------------------------------------ */
    function mountains(d) {
        var labels = limit(arr(d && d.labels), CFG.maxPoints), n = labels.length, series = cleanSeries(d && d.series, n);
        if (n < 2 || !series.length) { return { empty: true }; }
        labels = labelsOf({ labels: labels }, n);
        var W = 640, H = 250, L = 46, R = 14, T = 14, B = 222, max = 0, s, i;
        series.forEach(function (se) { se.values.forEach(function (v) { max = Math.max(max, v); }); });
        if (!(max > 0)) { return { empty: true }; }
        max = niceMax(max);
        var xs = [];
        for (i = 0; i < n; i++) { xs.push(L + (W - L - R) * i / (n - 1)); }
        var y = function (v) { return B - (B - T) * v / max; }, defs = '', body = '';
        for (s = series.length - 1; s >= 0; s--) {
            var gid = id('p');
            defs += grad(gid, col(s), 'var(--dash-card)');
            var line = smooth(series[s].values.map(function (v, k) { return [xs[k], y(v)]; }), T, B);
            body += '<path d="' + line + 'L' + r1(xs[n - 1]) + ',' + B + 'L' + r1(xs[0]) + ',' + B + 'Z" style="fill:url(#' + gid + ')"/><path d="' + line + '" style="fill:none;stroke:' + col(s) + ';stroke-width:2"/>';
        }
        var cols = '', slot = (W - L - R) / (n - 1);
        for (i = 0; i < n; i++) {
            cols += '<g class="dch-col" tabindex="0"' + tip(labels[i], series.map(function (se) { return se.name + ': ' + fmt(se.values[i]); })) + '><rect class="dch-hit" x="' + r1(xs[i] - slot / 2) + '" y="' + T + '" width="' + r1(slot) + '" height="' + (B - T) + '" style="fill:transparent"/><line class="dch-vline" x1="' + r1(xs[i]) + '" x2="' + r1(xs[i]) + '" y1="' + T + '" y2="' + B + '"/></g>';
        }
        var rows = [[''].concat(series.map(function (x) { return x.name; }))];
        for (i = 0; i < n; i++) { rows.push([labels[i]].concat(series.map(function (x) { return fmt(x.values[i]); }))); }
        return { html: open(W, H, 'Mountain curves') + '<defs>' + defs + '</defs>' + yAxis(L, W - R, T, B, max, 4) + body + xLabelsSvg(labels, xs, 242, 9) + cols + '</svg>' + legend(series.map(function (x) { return x.name; })), rows: rows };
    }

    /* ------------------------------------------------------------ 11. monthly bars ------------------------------------------------------------ */
    function monthbars(d) {
        var v = arr(d && d.values).slice(0, 12).map(pos);
        while (v.length < 12) { v.push(0); }
        if (total(v) === 0) { return { empty: true }; }
        var names = monthNames(), W = 640, H = 250, L = 46, R = 14, T = 14, B = 220, max = niceMax(Math.max.apply(null, v)), slot = (W - L - R) / 12, bw = Math.min(30, slot * 0.6), gid = id('o'), out = '<defs>' + grad(gid, col(0), deep(0)) + '</defs>' + yAxis(L, W - R, T, B, max, 4), rows = [['', '']];
        var click = CFG.powerbi && d && d.click ? String(d.click) : '', ids = arr(d && d.ids), sel = d && d.sel !== undefined && d.sel !== null ? parseInt(d.sel, 10) : -1;
        v.forEach(function (x, i) {
            var cx = L + slot * i + slot / 2, h = (B - T) * x / max;
            var cid = click && ids[i] ? ' data-dch-param="' + esc(click) + '" data-dch-id="' + esc(ids[i]) + '" role="button"' : '';
            rows.push([names[i], fmt(x)]);
            out += '<g class="dch-col' + (cid ? ' dch-clk' : '') + (i === sel ? ' dch-on' : '') + '" tabindex="0"' + cid + tip(names[i], [fmt(x)]) + '><rect class="dch-hit" x="' + r1(cx - slot / 2) + '" y="' + T + '" width="' + r1(slot) + '" height="' + (B - T) + '" style="fill:transparent"/>' +
                (h > 0 ? '<rect class="dch-bar" x="' + r1(cx - bw / 2) + '" y="' + r1(B - h) + '" width="' + r1(bw) + '" height="' + r1(h) + '" rx="6" style="fill:url(#' + gid + ')"/>' : '') +
                '<text x="' + r1(cx) + '" y="240" text-anchor="middle">' + esc(names[i]) + '</text></g>';
        });
        return { html: open(W, H, 'Monthly bars') + out + '</svg>', rows: rows };
    }

    /* ------------------------------------------------------------ 12. half-circle wheel of phases ------------------------------------------------------------ */
    function wheel(d) {
        var ph = limit(arr(d && d.phases), 10);
        if (!ph.length) { return { empty: true }; }
        var n = ph.length, W = 320, H = 200, cx = 160, cy = 160, R0 = 58, R1 = 112, gap = 2, span = 180 / n, out = '', rows = [['', '']], done = 0;
        ph.forEach(function (p, i) {
            var label = String((p && p.label) || ''), isDone = p && (p.done === true || p.done === 1 || p.done === '1' || pos(p && p.value) >= 100);
            if (isDone) { done++; }
            var a0 = -90 + span * i + gap / 2, a1 = -90 + span * (i + 1) - gap / 2;
            rows.push([label, isDone ? 'Done' : (p && p.value !== undefined ? fmt(p.value) + '%' : 'Open')]);
            out += '<path class="dch-bar" d="' + slice(cx, cy, R0, R1, a0, a1) + '" style="fill:' + (isDone ? col(i) : 'var(--ch-track)') + '" tabindex="0"' + tip(label, [isDone ? 'Done' : (p && p.value !== undefined ? fmt(p.value) + '%' : 'Open')]) + '/>';
        });
        out += '<text class="t-main" x="' + cx + '" y="' + (cy - 6) + '" text-anchor="middle" style="font-size:24px">' + done + '/' + n + '</text><text x="' + cx + '" y="' + (cy + 12) + '" text-anchor="middle">' + esc(CFG.labels.done || 'done') + '</text>';
        return { html: open(W, H, 'Wheel of phases') + out + '</svg><ul class="dch-legend">' + ph.map(function (p, i) { return '<li><i style="background:' + col(i) + '"></i>' + esc(short((p && p.label) || '', 24)) + '</li>'; }).join('') + '</ul>', rows: rows };
    }


    /* ------------------------------------------------------------ 8.9 more chart types ------------------------------------------------------------ */

    /** Steps that narrow, each against the largest and against the step before. */
    function funnel(d) {
        var steps = limit(arr(d && d.steps), 8).map(function (s) { return { label: String((s && s.label) || ''), value: pos(s && s.value) }; });
        var first = 0;
        steps.forEach(function (s) { if (s.value > first) { first = s.value; } });
        if (!steps.length || !(first > 0)) { return { empty: true }; }
        var W = 640, rowH = 44, H = steps.length * rowH + 12, L = 130, R = 130, bw = W - L - R, rows = [['', 'Count', '% of largest', '% of previous step']], out = '', defs = '';
        steps.forEach(function (s, i) {
            var p = s.value / first, w = Math.max(4, bw * p), x = L + (bw - w) / 2, y = 6 + i * rowH, gid = id('f');
            var prev = i > 0 && steps[i - 1].value > 0 ? s.value / steps[i - 1].value * 100 : null;
            defs += grad(gid, col(i), deep(i), false);
            rows.push([s.label, fmt(s.value), fmt(p * 100) + '%', prev === null ? '' : fmt(prev) + '%']);
            out += '<g class="dch-col" tabindex="0"' + tip(s.label, [fmt(s.value), fmt(p * 100) + '% of the largest'].concat(prev === null ? [] : [fmt(prev) + '% of the step before'])) + '>' +
                '<text x="' + (L - 8) + '" y="' + (y + 22) + '" text-anchor="end" style="fill:var(--ch-text)">' + esc(short(s.label, 18)) + '</text>' +
                '<rect class="dch-bar" x="' + r1(x) + '" y="' + y + '" width="' + r1(w) + '" height="34" rx="4" style="fill:url(#' + gid + ')"/>' +
                '<text x="' + (W - R + 8) + '" y="' + (y + 22) + '">' + esc(fmt(s.value)) + (prev === null ? '' : ' (' + esc(fmt(prev)) + '%)') + '</text></g>';
        });
        return { html: open(W, H, 'Funnel') + '<defs>' + defs + '</defs>' + out + '</svg>', rows: rows };
    }

    /** Steps that add and take away, ending in a total. Gains and losses carry a sign as well as a colour. */
    function waterfall(d) {
        var items = limit(arr(d && d.items), 12).map(function (x) { return { label: String((x && x.label) || ''), value: num(x && x.value) }; });
        if (!items.length) { return { empty: true }; }
        var run = 0, bars = [], lo = 0, hi = 0, rows = [['', 'Change', 'Running total']];
        items.forEach(function (it) {
            var a = run, b = run + it.value;
            run = b;
            bars.push({ label: it.label, from: a, to: b, v: it.value, total: false });
            lo = Math.min(lo, a, b);
            hi = Math.max(hi, a, b);
        });
        if (d && d.total) {
            bars.push({ label: String(d.total), from: 0, to: run, v: run, total: true });
            lo = Math.min(lo, run);
            hi = Math.max(hi, run);
        }
        if (!(hi - lo > 0)) { return { empty: true }; }
        var W = 640, H = 290, L = 52, R = 12, T = 26, B = 46, pw = W - L - R, ph = H - T - B, n = bars.length, slot = pw / n, bw = Math.min(60, slot * 0.64), out = '';
        function y(v) { return T + ph * (hi - v) / (hi - lo); }
        out += '<line class="grid" x1="' + L + '" x2="' + (W - R) + '" y1="' + r1(y(0)) + '" y2="' + r1(y(0)) + '"/>' +
            '<text x="' + (L - 6) + '" y="' + r1(y(0) + 4) + '" text-anchor="end">0</text>';
        if (hi > 0) { out += '<text x="' + (L - 6) + '" y="' + (T + 4) + '" text-anchor="end">' + esc(fmt(hi)) + '</text>'; }
        if (lo < 0) { out += '<text x="' + (L - 6) + '" y="' + (T + ph + 4) + '" text-anchor="end">' + esc(fmt(lo)) + '</text>'; }
        bars.forEach(function (b, i) {
            var x = L + slot * i + (slot - bw) / 2, top = y(Math.max(b.from, b.to)), h = Math.max(2, Math.abs(y(b.from) - y(b.to)));
            var fill = b.total ? col(0) : (b.v >= 0 ? 'var(--ok, var(--ch-5))' : 'var(--danger, var(--ch-3))');
            var sign = b.total ? '' : (b.v > 0 ? '+' : '');
            rows.push([b.label, b.total ? '' : sign + fmt(b.v), fmt(b.to)]);
            out += '<g class="dch-col" tabindex="0"' + tip(b.label, [b.total ? fmt(b.v) : sign + fmt(b.v), 'Running total ' + fmt(b.to)]) + '>' +
                '<rect class="dch-bar" x="' + r1(x) + '" y="' + r1(top) + '" width="' + r1(bw) + '" height="' + r1(h) + '" rx="3" style="fill:' + fill + '"/>' +
                '<text x="' + r1(x + bw / 2) + '" y="' + r1(Math.max(T - 6, top - 5)) + '" text-anchor="middle" class="t-main">' + esc(sign + fmt(b.v)) + '</text>' +
                '<text x="' + r1(x + bw / 2) + '" y="' + (H - B + 18) + '" text-anchor="middle">' + esc(short(b.label, 11)) + '</text></g>';
            if (i < n - 1) {
                out += '<line class="grid" x1="' + r1(x + bw) + '" x2="' + r1(L + slot * (i + 1) + (slot - bw) / 2) + '" y1="' + r1(y(b.to)) + '" y2="' + r1(y(b.to)) + '"/>';
            }
        });
        return { html: open(W, H, 'Waterfall') + out + '</svg>', rows: rows };
    }

    /** A figure as a bar against a target tick. */
    function bullet(d) {
        var items = limit(arr(d && d.items), 8).map(function (x) {
            var v = pos(x && x.value), t = pos(x && x.target), m = pos(x && x.max) || Math.max(v, t) * 1.15;
            return { label: String((x && x.label) || ''), v: v, t: t, m: m };
        }).filter(function (x) { return x.m > 0; });
        if (!items.length) { return { empty: true }; }
        var W = 640, rowH = 46, H = items.length * rowH + 12, L = 150, R = 130, bw = W - L - R, rows = [['', 'Value', 'Target']], out = '', defs = '';
        items.forEach(function (it, i) {
            var y = 6 + i * rowH, gid = id('b'), vw = Math.max(0, Math.min(1, it.v / it.m)) * bw, tx = L + Math.min(1, it.t / it.m) * bw, met = it.t > 0 && it.v >= it.t;
            defs += grad(gid, col(i), deep(i), false);
            rows.push([it.label, fmt(it.v), it.t > 0 ? fmt(it.t) : '']);
            out += '<g class="dch-col" tabindex="0"' + tip(it.label, [fmt(it.v)].concat(it.t > 0 ? ['Target ' + fmt(it.t), met ? 'Target reached' : 'Below target'] : [])) + '>' +
                '<text x="' + (L - 8) + '" y="' + (y + 20) + '" text-anchor="end" style="fill:var(--ch-text)">' + esc(short(it.label, 20)) + '</text>' +
                '<rect class="track" x="' + L + '" y="' + (y + 8) + '" width="' + bw + '" height="16" rx="3"/>' +
                (vw > 0 ? '<rect class="dch-bar" x="' + L + '" y="' + (y + 11) + '" width="' + r1(vw) + '" height="10" rx="2" style="fill:url(#' + gid + ')"/>' : '') +
                (it.t > 0 ? '<line x1="' + r1(tx) + '" x2="' + r1(tx) + '" y1="' + (y + 2) + '" y2="' + (y + 30) + '" style="stroke:var(--ch-text);stroke-width:3"/>' : '') +
                '<text x="' + (W - R + 8) + '" y="' + (y + 20) + '">' + esc(fmt(it.v)) + (it.t > 0 ? ' / ' + esc(fmt(it.t)) + (met ? ' \u2713' : '') : '') + '</text></g>';
        });
        return { html: open(W, H, 'Bullet bars against targets') + '<defs>' + defs + '</defs>' + out + '</svg>', rows: rows };
    }

    /** A grid where a stronger colour means a larger number. The numbers are in each cell tip and in the list below. */
    function heatmap(d) {
        var rl = limit(arr(d && d.rows).map(function (x) { return String(x === null || x === undefined ? '' : x); }), 31);
        var cl = limit(arr(d && d.cols).map(function (x) { return String(x === null || x === undefined ? '' : x); }), 24);
        var vals = arr(d && d.values);
        if (!rl.length || !cl.length) { return { empty: true }; }
        var mx = pos(d && d.max), cells = [];
        rl.forEach(function (_, r) {
            var line = arr(vals[r]);
            cells.push(cl.map(function (_c, c) { var v = line[c]; return v === null || v === undefined || v === '' ? null : pos(v); }));
        });
        if (!(mx > 0)) { cells.forEach(function (line) { line.forEach(function (v) { if (v !== null && v > mx) { mx = v; } }); }); }
        if (!(mx > 0)) { return { empty: true }; }
        var W = 640, L = 96, T = 24, cw = (W - L - 8) / cl.length, chh = Math.min(30, Math.max(14, 300 / rl.length)), H = T + rl.length * chh + 30, out = '', rows = [[''].concat(cl)];
        cl.forEach(function (c, i) { out += '<text x="' + r1(L + cw * i + cw / 2) + '" y="' + (T - 8) + '" text-anchor="middle">' + esc(short(c, 6)) + '</text>'; });
        rl.forEach(function (r, ri) {
            var y = T + ri * chh, row = [r];
            out += '<text x="' + (L - 8) + '" y="' + r1(y + chh / 2 + 4) + '" text-anchor="end">' + esc(short(r, 13)) + '</text>';
            cl.forEach(function (c, ci) {
                var v = cells[ri][ci];
                row.push(v === null ? '' : fmt(v));
                if (v === null) { return; }
                var p = Math.min(1, v / mx);
                out += '<rect class="dch-bar edge" tabindex="0" x="' + r1(L + cw * ci) + '" y="' + r1(y) + '" width="' + r1(cw) + '" height="' + r1(chh) + '" style="fill:var(--ch-1);fill-opacity:' + r1(0.1 + 0.9 * p) + '"' + tip(r + ' / ' + c, [fmt(v)]) + '/>';
            });
            rows.push(row);
        });
        var ly = H - 18;
        out += '<text x="' + L + '" y="' + (ly + 10) + '">Low</text>';
        for (var k = 0; k < 5; k++) { out += '<rect x="' + (L + 34 + k * 18) + '" y="' + ly + '" width="16" height="12" style="fill:var(--ch-1);fill-opacity:' + r1(0.1 + 0.9 * k / 4) + '"/>'; }
        out += '<text x="' + (L + 34 + 5 * 18 + 6) + '" y="' + (ly + 10) + '">High (' + esc(fmt(mx)) + ')</text>';
        return { html: open(W, H, 'Heat map') + out + '</svg>', rows: rows };
    }

    function toneOf(v, c) {
        if (!c || c.good === undefined || c.good === null || c.bad === undefined || c.bad === null) { return ''; }
        var g = num(c.good), b = num(c.bad);
        if (c.dir === 'low') { return v <= g ? 'good' : (v > b ? 'bad' : 'warn'); }
        return v >= g ? 'good' : (v < b ? 'bad' : 'warn');
    }
    var MARK = { good: '\u25B2', warn: '\u25CF', bad: '\u25BC' };

    /** A table. A column may be shaded as data bars, or coloured good / watch / low by thresholds; a mark and a hidden word go with each colour. */
    function table(d) {
        var cols = limit(arr(d && d.columns), 12), data = limit(arr(d && d.rows), Math.min(100, CFG.maxPoints));
        if (!cols.length || !data.length) { return { empty: true }; }
        var mx = cols.map(function (c, i) {
            var m = 0;
            if (c && c.kind === 'bar') { data.forEach(function (r) { var x = arr(r)[i]; var v = x && typeof x === 'object' ? x.v : x; if (pos(v) > m) { m = pos(v); } }); }
            return m;
        });
        var rows = [cols.map(function (c) { return String((c && c.label) || ''); })];
        var h = '<div class="dch-tbl"><table class="dch-t"><thead><tr>' + cols.map(function (c) { return '<th class="' + (c && c.align === 'end' ? 'e' : '') + '" scope="col">' + esc((c && c.label) || '') + '</th>'; }).join('') + '</tr></thead><tbody>';
        data.forEach(function (r) {
            var line = arr(r), csv = [];
            h += '<tr>';
            cols.forEach(function (c, i) {
                var x = line[i], v = x && typeof x === 'object' ? x.v : x, tone = x && typeof x === 'object' && x.tone ? String(x.tone) : '';
                var isNum = typeof v === 'number' || (v !== '' && v !== null && isFinite(parseFloat(v)) && String(parseFloat(v)) === String(v).trim());
                if (!tone && isNum && c) { tone = toneOf(num(v), c); }
                if (tone !== 'good' && tone !== 'warn' && tone !== 'bad') { tone = ''; }
                var shown = isNum ? fmt(v) : String(v === null || v === undefined ? '' : v);
                csv.push(shown);
                var inner = esc(shown);
                if (c && c.kind === 'bar' && mx[i] > 0 && isNum) { inner = '<span class="bar" style="width:' + r1(Math.min(100, pos(v) / mx[i] * 100)) + '%"></span><span class="bv">' + inner + '</span>'; }
                if (tone) { inner = '<span class="tm" aria-hidden="true">' + MARK[tone] + '</span> ' + inner + '<span class="sr"> (' + esc(tone === 'good' ? TXT.good : tone === 'warn' ? TXT.watch : TXT.low) + ')</span>'; }
                h += '<td class="' + (isNum || (c && c.align === 'end') ? 'e ' : '') + (tone ? 'tone-' + tone : '') + (c && c.kind === 'bar' ? ' hasbar' : '') + '">' + inner + '</td>';
            });
            h += '</tr>';
            rows.push(csv);
        });
        return { html: h + '</tbody></table></div>', rows: rows, noNums: true };
    }

    /** Rows by columns with the numbers shown, shaded by size, with totals. */
    function matrix(d) {
        var cl = limit(arr(d && d.cols).map(function (x) { return String(x === null || x === undefined ? '' : x); }), 12);
        var data = limit(arr(d && d.rows), 20).map(function (r) {
            var v = arr(r && r.values).slice(0, cl.length).map(num);
            while (v.length < cl.length) { v.push(0); }
            return { label: String((r && r.label) || ''), v: v };
        });
        if (!cl.length || !data.length) { return { empty: true }; }
        var mx = 0, colT = cl.map(function () { return 0; }), grand = 0, totals = !(d && d.totals === false);
        data.forEach(function (r) { r.t = 0; r.v.forEach(function (v, i) { if (v > mx) { mx = v; } r.t += v; colT[i] += v; }); grand += r.t; });
        if (!(mx > 0)) { return { empty: true }; }
        var rows = [[String((d && d.rowsLabel) || '')].concat(cl).concat(totals ? ['Total'] : [])];
        var h = '<div class="dch-tbl"><table class="dch-t dch-m"><thead><tr><th scope="col">' + esc((d && d.rowsLabel) || '') + '</th>' + cl.map(function (c) { return '<th class="e" scope="col">' + esc(short(c, 14)) + '</th>'; }).join('') + (totals ? '<th class="e" scope="col">Total</th>' : '') + '</tr></thead><tbody>';
        data.forEach(function (r) {
            h += '<tr><th scope="row">' + esc(short(r.label, 24)) + '</th>';
            r.v.forEach(function (v) {
                var p = Math.round(8 + 52 * Math.max(0, v) / mx);
                h += '<td class="e" style="background:color-mix(in srgb, var(--ch-1) ' + p + '%, var(--dash-card))">' + esc(fmt(v)) + '</td>';
            });
            h += (totals ? '<td class="e tot">' + esc(fmt(r.t)) + '</td>' : '') + '</tr>';
            rows.push([r.label].concat(r.v.map(fmt)).concat(totals ? [fmt(r.t)] : []));
        });
        if (totals) {
            h += '<tr class="tot"><th scope="row">Total</th>' + colT.map(function (v) { return '<td class="e tot">' + esc(fmt(v)) + '</td>'; }).join('') + '<td class="e tot">' + esc(fmt(grand)) + '</td></tr>';
            rows.push(['Total'].concat(colT.map(fmt)).concat([fmt(grand)]));
        }
        return { html: h + '</tbody></table></div>', rows: rows, noNums: true };
    }

    var RENDER = { area: area, mirror: mirror, tubes: tubes, rings: rings, hbars: hbars, donut: donut, gauge: gauge, radar: radar, barline: barline, mountains: mountains, monthbars: monthbars, wheel: wheel, funnel: funnel, waterfall: waterfall, bullet: bullet, heatmap: heatmap, table: table, matrix: matrix };
    var OPTION_OF = { wheel: 'tabs' };   // tabs and wheel are one switch in Settings

    function allowed(type) {
        var key = OPTION_OF[type] || type;
        return CFG.types[key] !== false;
    }

    /* ------------------------------------------------------------ cards, states, tooltip, export ------------------------------------------------------------ */

    function numsTable(rows) {
        if (!rows || rows.length < 2) { return ''; }
        var h = '<details class="dch-nums"><summary>' + esc(TXT.nums) + '</summary><div class="tw"><table><thead><tr>' + rows[0].map(function (c) { return '<th>' + esc(c) + '</th>'; }).join('') + '</tr></thead><tbody>';
        rows.slice(1).forEach(function (r) { h += '<tr>' + r.map(function (c) { return '<td>' + esc(c) + '</td>'; }).join('') + '</tr>'; });
        return h + '</tbody></table></div></details>';
    }

    /** Draws one chart into a box. Never throws: a bad chart becomes a message box. */
    function draw(box, type, data) {
        var res;
        try {
            if (!allowed(type)) { box.innerHTML = '<div class="dch-empty">' + esc(TXT.off) + '</div>'; box._rows = null; return; }
            if (type === 'tabs') { return drawTabs(box, data); }
            if (!RENDER[type]) { box.innerHTML = '<div class="dch-error">Unknown chart type: ' + esc(type) + '</div>'; return; }
            res = RENDER[type](data || {});
        } catch (e) {
            box.innerHTML = '<div class="dch-error">' + esc(TXT.error) + '</div>';
            box._rows = null;
            return;
        }
        if (!res || res.empty) {
            box.innerHTML = '<div class="dch-empty">' + esc(TXT.empty) + '</div>';
            box._rows = null;
            return;
        }
        box._rows = res.rows || null;
        box.innerHTML = res.html + (res.noNums ? '' : numsTable(res.rows));
    }

    function drawTabs(box, data) {
        var tabs = arr(data && data.tabs).slice(0, 6).filter(function (t) { return t && RENDER[t.chart]; });
        if (!tabs.length) { box.innerHTML = '<div class="dch-empty">' + esc(TXT.empty) + '</div>'; box._rows = null; return; }
        var tid = id('tb');
        box.innerHTML = '<div class="dch-tabs" role="tablist">' + tabs.map(function (t, i) {
            return '<button type="button" class="dch-tab" role="tab" aria-selected="' + (i === 0) + '" data-i="' + i + '" id="' + tid + '-' + i + '">' + esc(short(t.label, 22)) + '</button>';
        }).join('') + '</div><div class="dch-tabbody" role="tabpanel"></div>';
        var body = box.querySelector('.dch-tabbody');
        function show(i) {
            [].forEach.call(box.querySelectorAll('.dch-tab'), function (b, k) { b.setAttribute('aria-selected', String(k === i)); });
            draw(body, tabs[i].chart, tabs[i].data);
            box._rows = body._rows;
        }
        box.querySelector('.dch-tabs').addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('.dch-tab') : null;
            if (b) { show(parseInt(b.getAttribute('data-i'), 10) || 0); }
        });
        show(0);
    }

    function card(spec, onRetry) {
        var el = document.createElement('section');
        var size = spec.size === 'l' || spec.size === 'xl' ? ' s-' + spec.size : '';
        el.className = 'dch-card dch-fade' + size;
        el.setAttribute('data-chart-id', String(spec.id || ''));
        if (spec.type === 'table' || spec.type === 'matrix') { el.classList.add('dch-tblcard'); }
        el.style.setProperty('--cc', col(spec._i || 0));
        el.innerHTML = '<div class="dch-cardhead"><div><h3>' + esc(spec.title || '') + '</h3>' + (spec.sub ? '<p class="c-sub">' + esc(spec.sub) + '</p>' : '') + '</div>' +
            '<div class="dch-cardbtns">' + (CFG.powerbi ? '<button type="button" data-act="full">' + esc(TXT.full) + '</button>' : '') + (CFG.export ? '<button type="button" data-act="png">PNG</button><button type="button" data-act="svg">SVG</button><button type="button" data-act="csv">CSV</button>' : '') + '<button type="button" data-act="print">Print</button></div></div><div class="dch-body"></div>';
        var box = el.querySelector('.dch-body');
        if (spec.error) {
            box.innerHTML = '<div class="dch-error"><span>' + esc(spec.error) + '</span><button type="button" class="dch-btn" data-act="retry">' + esc(TXT.retry) + '</button></div>';
        } else {
            draw(box, spec.type, spec.data);
        }
        el.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('[data-act]') : null;
            if (!b) { return; }
            var act = b.getAttribute('data-act');
            if (act === 'retry' && onRetry) { onRetry(); }
            if (act === 'png') { exportPng(el, spec.title); }
            if (act === 'svg') { exportSvg(el, spec.title); }
            if (act === 'csv') { exportCsv(box._rows, spec.title); }
            if (act === 'print') { printOne(el); }
            if (act === 'full') { toggleFull(el, b); }
        });
        return el;
    }

    /** Full screen for one chart card: the browser's full screen when it is there, else a page-filling card. Escape closes it. */
    function toggleFull(el, btn) {
        var on = !el.classList.contains('dch-full');
        el.classList.toggle('dch-full', on);
        document.documentElement.classList.toggle('dch-hasfull', on);
        if (btn) { btn.textContent = on ? TXT.close : TXT.full; }
        try {
            if (on && el.requestFullscreen) { el.requestFullscreen().catch(function () { /* the page-filling card is enough */ }); }
            if (!on && document.fullscreenElement && document.exitFullscreen) { document.exitFullscreen(); }
        } catch (e) { /* ignore */ }
    }
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') { return; }
        var f = document.querySelector('.dch-card.dch-full');
        if (f) { toggleFull(f, f.querySelector('[data-act="full"]')); }
    });

    function fileName(t, ext) {
        return String(t || 'chart').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.' + ext;
    }
    function save(blob, name) {
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = name;
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    }
    var STYLE_PROPS = ['fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray', 'stop-color', 'fill-opacity', 'font-size', 'font-family', 'font-weight', 'text-anchor', 'display'];
    /** A copy of the SVG with the colours the theme gives at this moment written into it, so a file looks the same outside the page. */
    function standalone(svg) {
        var clone = svg.cloneNode(true), a = svg.querySelectorAll('*'), b = clone.querySelectorAll('*');
        for (var i = 0; i < a.length; i++) {
            var cs = getComputedStyle(a[i]), s = '';
            for (var k = 0; k < STYLE_PROPS.length; k++) {
                var v = cs.getPropertyValue(STYLE_PROPS[k]);
                if (v && !(STYLE_PROPS[k] === 'fill' && String(b[i].getAttribute('style') || '').indexOf('fill:url') > -1)) { s += STYLE_PROPS[k] + ':' + v + ';'; }
            }
            if (String(b[i].getAttribute('style') || '').indexOf('fill:url') > -1) { s += 'fill:' + (b[i].getAttribute('style').match(/fill:\s*(url\([^)]*\))/) || [0, 'none'])[1] + ';'; }
            b[i].setAttribute('style', s);
            b[i].removeAttribute('class');
        }
        var vb = (svg.getAttribute('viewBox') || '0 0 640 260').split(' ');
        clone.setAttribute('width', vb[2]);
        clone.setAttribute('height', vb[3]);
        var bg = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
        bg.setAttribute('width', vb[2]);
        bg.setAttribute('height', vb[3]);
        bg.setAttribute('style', 'fill:' + getComputedStyle(svg.closest('.dch-card') || document.body).backgroundColor);
        clone.insertBefore(bg, clone.firstChild);
        return new XMLSerializer().serializeToString(clone);
    }
    function exportSvg(el, title) {
        var svg = el.querySelector('svg.dch-svg');
        if (!svg) { return; }
        save(new Blob([standalone(svg)], { type: 'image/svg+xml' }), fileName(title, 'svg'));
    }
    function exportPng(el, title) {
        var svg = el.querySelector('svg.dch-svg');
        if (!svg) { return; }
        var vb = (svg.getAttribute('viewBox') || '0 0 640 260').split(' '), w = num(vb[2]) || 640, h = num(vb[3]) || 260;
        var img = new Image();
        img.onload = function () {
            var c = document.createElement('canvas');
            c.width = w * 2;
            c.height = h * 2;
            var g = c.getContext('2d');
            g.scale(2, 2);
            g.drawImage(img, 0, 0, w, h);
            c.toBlob(function (b) { if (b) { save(b, fileName(title, 'png')); } }, 'image/png');
        };
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(standalone(svg));
    }
    function exportCsv(rows, title) {
        if (!rows) { return; }
        var t = rows.map(function (r) { return r.map(function (c) { c = String(c); return /[",\n;]/.test(c) ? '"' + c.replace(/"/g, '""') + '"' : c; }).join(','); }).join('\r\n');
        save(new Blob(['﻿' + t], { type: 'text/csv;charset=utf-8' }), fileName(title, 'csv'));
    }

    /* printing: 'charts' = charts only, 'all' = charts with text and tables, 'text' = page without charts, 'one' = one chart */
    var printing = false;
    function printMode(mode, cardEl) {
        if (printing) { return; }
        printing = true;
        var root = document.documentElement;
        root.setAttribute('data-print', mode);
        if (cardEl) { cardEl.classList.add('dch-printing'); }
        var done = function () {
            root.removeAttribute('data-print');
            if (cardEl) { cardEl.classList.remove('dch-printing'); }
            window.removeEventListener('afterprint', done);
            printing = false;
        };
        window.addEventListener('afterprint', done);
        setTimeout(function () { window.print(); if (!('onafterprint' in window)) { done(); } }, 50);
    }
    function printOne(el) { printMode('one', el); }

    /* the tooltip: one box for the whole page, works with the mouse, touch and the keyboard */
    var tipEl = null;
    function tipBox() {
        if (!tipEl) {
            tipEl = document.createElement('div');
            tipEl.className = 'dch-tip';
            tipEl.setAttribute('role', 'tooltip');
            document.body.appendChild(tipEl);
        }
        return tipEl;
    }
    function showTip(target, x, y) {
        var t = target.getAttribute('data-tip');
        if (!t) { return; }
        var parts = t.split('\n'), box = tipBox();
        box.innerHTML = '<b>' + esc(parts[0]) + '</b>' + parts.slice(1).map(esc).join('<br>');
        box.style.display = 'block';
        var w = box.offsetWidth, h = box.offsetHeight, nx = x + 14, ny = y + 14;
        if (nx + w > window.innerWidth - 8) { nx = Math.max(8, x - w - 14); }
        if (ny + h > window.innerHeight - 8) { ny = Math.max(8, y - h - 14); }
        box.style.left = nx + 'px';
        box.style.top = ny + 'px';
    }
    function hideTip() {
        if (tipEl) { tipEl.style.display = 'none'; }
    }
    document.addEventListener('mousemove', function (e) {
        var t = e.target.closest ? e.target.closest('.dch-body [data-tip]') : null;
        if (t) { showTip(t, e.clientX, e.clientY); } else { hideTip(); }
    });
    document.addEventListener('focusin', function (e) {
        var t = e.target.closest ? e.target.closest('.dch-body [data-tip]') : null;
        if (t && t.getBoundingClientRect) {
            var r = t.getBoundingClientRect();
            showTip(t, r.left + r.width / 2, r.top + 10);
        }
    });
    document.addEventListener('focusout', hideTip);
    document.addEventListener('touchstart', function (e) {
        var t = e.target.closest ? e.target.closest('.dch-body [data-tip]') : null;
        if (t && e.touches && e.touches[0]) { showTip(t, e.touches[0].clientX, e.touches[0].clientY); } else { hideTip(); }
    }, { passive: true });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { hideTip(); } });

    /* ------------------------------------------------------------ dashboards ------------------------------------------------------------ */

    /** A small line of the last values, drawn with the theme colour only. */
    function sparkSvg(list, i) {
        var v = arr(list).map(num).filter(function (x) { return isFinite(x); }).slice(-60);
        if (v.length < 2) { return ''; }
        var mn = Math.min.apply(null, v), mx = Math.max.apply(null, v), rg = mx - mn || 1, W = 120, H = 30, pts = v.map(function (x, k) {
            return r1(2 + (W - 4) * k / (v.length - 1)) + ',' + r1(H - 3 - (H - 6) * (x - mn) / rg);
        });
        var last = pts[pts.length - 1].split(',');
        return '<svg class="k-spark" viewBox="0 0 ' + W + ' ' + H + '" aria-hidden="true" focusable="false"><polyline points="' + pts.join(' ') + '" fill="none" style="stroke:' + col(i) + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' +
            '<circle cx="' + last[0] + '" cy="' + last[1] + '" r="3" style="fill:' + col(i) + '"/></svg>';
    }

    function kpiHtml(k, i) {
        var h = '<div class="dch-kpi dch-fade" style="--kc:' + col(i) + '"><div class="k-label">' + esc(k && k.label) + '</div><div class="k-value">' + esc(k && k.value) + '</div>';
        if (CFG.powerbi && k && k.change && k.change.text) {
            var dir = k.change.dir === 'up' ? '\u25B2' : (k.change.dir === 'down' ? '\u25BC' : '\u25AC');
            h += '<div class="k-change ' + (k.change.good === true ? 'good' : (k.change.good === false ? 'bad' : 'flat')) + '"><span aria-hidden="true">' + dir + '</span> ' + esc(k.change.text) + '</div>';
        }
        if (k && k.hint) { h += '<div class="k-hint">' + esc(k.hint) + '</div>'; }
        if (CFG.powerbi && k && k.target && isFinite(num(k.target.pct))) {
            var pc = Math.max(0, Math.min(100, num(k.target.pct)));
            h += '<div class="k-target" role="img" aria-label="' + esc(k.target.label || TXT.target) + ': ' + fmt(pc) + '%"><div class="k-track"><div class="k-fill" style="width:' + r1(pc) + '%"></div></div><span>' + esc(k.target.label || TXT.target) + '</span></div>';
        }
        if (CFG.powerbi && k && k.spark) { h += sparkSvg(k.spark, i); }
        return h + '</div>';
    }

    /** Slicers (choose a period...) and the chips of the filters that are on. */
    /** Saved views: a name and the slicer and click choices, kept in this browser only (Settings can switch it off). */
    function viewsKey(url) { return 'dch-views:' + url; }
    function viewsLoad(url) {
        var out = [];
        try {
            arr(JSON.parse(localStorage.getItem(viewsKey(url)) || '[]')).forEach(function (v) {
                if (!v || typeof v.name !== 'string' || !v.q || typeof v.q !== 'object') { return; }
                var q = {};
                Object.keys(v.q).slice(0, 8).forEach(function (k) { if (/^[a-z0-9_]{1,20}$/.test(k) && /^[A-Za-z0-9_-]{0,40}$/.test(String(v.q[k]))) { q[k] = String(v.q[k]); } });
                out.push({ name: v.name.slice(0, 30), q: q });
            });
        } catch (e) { out = []; }
        return out.slice(0, 10);
    }
    function viewsStore(url, list) {
        try { localStorage.setItem(viewsKey(url), JSON.stringify(list.slice(0, 10))); } catch (e) { /* storage may be blocked */ }
    }
    function viewsHtml(url, sel) {
        if (!CFG.savedViews || !CFG.powerbi || !url) { return ''; }
        var list = viewsLoad(url);
        return '<div class="dch-views"><span class="dch-slabel">' + esc(TXT.views) + '</span><select data-dch-view aria-label="' + esc(TXT.views) + '"><option value="">' + esc(TXT.pickView) + '</option>' +
            list.map(function (v, i) { return '<option value="' + i + '"' + (sel === i ? ' selected' : '') + '>' + esc(v.name) + '</option>'; }).join('') + '</select>' +
            '<button type="button" class="dch-btn" data-dch-vdel>' + esc(TXT.delView) + '</button>' +
            '<input type="text" maxlength="30" data-dch-vname placeholder="' + esc(TXT.viewName) + '" aria-label="' + esc(TXT.viewName) + '">' +
            '<button type="button" class="dch-btn" data-dch-vsave>' + esc(TXT.saveView) + '</button></div>';
    }

    function slicersHtml(json) {
        var sl = arr(json && json.slicers), fl = arr(json && json.filters);
        if (!sl.length && !fl.length) { return ''; }
        var h = '<div class="dch-slicers">';
        sl.forEach(function (s) {
            h += '<div class="dch-seg" role="group" aria-label="' + esc(s.label) + '"><span class="dch-slabel">' + esc(s.label) + '</span>' +
                arr(s.options).map(function (o) { return '<button type="button" class="dch-btn" data-dch-slice="' + esc(s.param) + '" data-dch-val="' + esc(o.id) + '" aria-pressed="' + String(String(o.id) === String(s.value)) + '">' + esc(o.label) + '</button>'; }).join('') + '</div>';
        });
        if (fl.length) {
            h += '<div class="dch-chips">' + fl.map(function (f) { return '<span class="dch-chip">' + esc(f.label) + ': <strong>' + esc(f.value) + '</strong> <button type="button" data-dch-drop="' + esc(f.param) + '" aria-label="Remove filter">&times;</button></span>'; }).join('') +
                '<button type="button" class="dch-btn" data-dch-clear>' + esc(TXT.clear) + '</button></div>';
        }
        return h + '</div>';
    }

    /** Builds the figure tiles and the chart cards of one dashboard JSON into a container. */
    function paint(root, json, reload) {
        root.innerHTML = '';
        var asof = json && json.asOf ? '<span class="dch-asof">' + esc(TXT.asof) + ' ' + esc(json.asOf) + '</span>' : '';
        var holder = document.querySelector('[data-dch-asof]');
        if (holder) { holder.innerHTML = asof + (json && json.currency ? ' <span class="dch-asof">(' + esc(json.currency) + ')</span>' : ''); }
        if (CFG.powerbi) {
            var sh = slicersHtml(json);
            if (sh) { var sb = document.createElement('div'); sb.innerHTML = sh; root.appendChild(sb.firstChild); }
            var vh = viewsHtml(root._dch && root._dch.url, root._dch ? root._dch.view : null);
            if (vh) { var vb = document.createElement('div'); vb.innerHTML = vh; root.appendChild(vb.firstChild); }
        }
        var kpis = arr(json && json.kpis);
        if (kpis.length) {
            var k = document.createElement('div');
            k.className = 'dch-kpis dch-band';
            k.innerHTML = kpis.map(kpiHtml).join('');
            root.appendChild(k);
        }
        var grid = document.createElement('div');
        grid.className = 'dch-grid dch-band';
        arr(json && json.charts).forEach(function (c, i) {
            c._i = i;
            grid.appendChild(card(c, reload));
        });
        if (!grid.children.length) {
            grid.innerHTML = '<div class="dch-empty" style="grid-column:1/-1">' + esc(TXT.empty) + '</div>';
        }
        root.appendChild(grid);
    }

    /** Loads a dashboard from a JSON address with loading, error (Try again), a 20 second limit and the last loaded figures kept for offline use.
     *  Slicer and click filters are kept in root._dch.q and sent to the server as address parameters; the server does the filtering. */
    function dashboard(root, url) {
        var st = root._dch = root._dch || { q: {} };
        st.url = url;
        function full() {
            var p = [];
            Object.keys(st.q).forEach(function (k) { p.push(encodeURIComponent(k) + '=' + encodeURIComponent(st.q[k])); });
            return url + (p.length ? (url.indexOf('?') < 0 ? '?' : '&') + p.join('&') : '');
        }
        function load() {
            var u = full(), key = 'dch:' + u;
            root.innerHTML = '<div class="dch-load">' + esc(TXT.loading) + '</div>';
            var ctl = typeof AbortController === 'function' ? new AbortController() : null, timer = setTimeout(function () { if (ctl) { ctl.abort(); } }, 20000);
            fetch(u, { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, signal: ctl ? ctl.signal : undefined })
                .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
                .then(function (j) {
                    clearTimeout(timer);
                    try { localStorage.setItem(key, JSON.stringify(j)); } catch (e) { /* storage may be blocked */ }
                    paint(root, j, load);
                })
                .catch(function () {
                    clearTimeout(timer);
                    var last = null;
                    try { last = JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) { last = null; }
                    if (last) {
                        paint(root, last, load);
                        var n = document.createElement('div');
                        n.className = 'dch-empty';
                        n.style.marginBottom = '12px';
                        n.textContent = TXT.offline;
                        root.insertBefore(n, root.firstChild);
                        return;
                    }
                    root.innerHTML = '<div class="dch-error"><span>' + esc(TXT.error) + '</span><button type="button" class="dch-btn" data-retry>' + esc(TXT.retry) + '</button></div>';
                    var b = root.querySelector('[data-retry]');
                    if (b) { b.addEventListener('click', load); }
                });
        }
        if (!st.bound) {
            st.bound = true;
            root.addEventListener('click', function (e) {
                if (!CFG.powerbi || !e.target.closest) { return; }
                var s = e.target.closest('[data-dch-slice]'), c = e.target.closest('[data-dch-id]'), d = e.target.closest('[data-dch-drop]'), x = e.target.closest('[data-dch-clear]');
                var vs = e.target.closest('[data-dch-vsave]'), vd = e.target.closest('[data-dch-vdel]');
                if (vs) {
                    var inp = root.querySelector('[data-dch-vname]'), nm = inp ? inp.value.replace(/[<>]/g, '').trim().slice(0, 30) : '';
                    if (!nm) { if (inp) { inp.focus(); } return; }
                    var list = viewsLoad(url).filter(function (v) { return v.name !== nm; });
                    var q = {};
                    Object.keys(st.q).forEach(function (k) { q[k] = st.q[k]; });
                    list.push({ name: nm, q: q });
                    viewsStore(url, list);
                    st.view = list.length - 1;
                    load();
                    return;
                }
                if (vd) {
                    var sel = root.querySelector('[data-dch-view]'), ix = sel && sel.value !== '' ? parseInt(sel.value, 10) : -1, l2 = viewsLoad(url);
                    if (ix >= 0 && ix < l2.length) { l2.splice(ix, 1); viewsStore(url, l2); st.view = null; load(); }
                    return;
                }
                if (s || c || d || x) { st.view = null; }
                if (s) { st.q[s.getAttribute('data-dch-slice')] = s.getAttribute('data-dch-val'); load(); }
                else if (c) {
                    var p = c.getAttribute('data-dch-param'), v = c.getAttribute('data-dch-id');
                    if (st.q[p] === v) { delete st.q[p]; } else { st.q[p] = v; }
                    load();
                } else if (d) { delete st.q[d.getAttribute('data-dch-drop')]; load(); }
                else if (x) { st.q = {}; load(); }
            });
            root.addEventListener('change', function (e) {
                var t = e.target;
                if (!CFG.powerbi || !t || !t.hasAttribute || !t.hasAttribute('data-dch-view')) { return; }
                var l = viewsLoad(url), i = t.value === '' ? -1 : parseInt(t.value, 10);
                if (i >= 0 && i < l.length) { st.q = l[i].q; st.view = i; load(); }
            });
            root.addEventListener('keydown', function (e) {
                if (!CFG.powerbi || (e.key !== 'Enter' && e.key !== ' ') || !e.target.closest) { return; }
                var c = e.target.closest('[data-dch-id]');
                if (c) { e.preventDefault(); c.dispatchEvent(new MouseEvent('click', { bubbles: true })); }
            });
        }
        load();
    }

    /** The toolbar buttons of a page: print charts only, print all, print without charts. */
    function bindPrint(scope) {
        (scope || document).addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('[data-dch-print]') : null;
            if (b) { printMode(b.getAttribute('data-dch-print')); }
        });
    }

    /** Colour palette and light/dark buttons. The palette is kept in a cookie (one year); the page changes at once, with no reload. */
    function bindPalette(scope) {
        (scope || document).addEventListener('click', function (e) {
            var p = e.target.closest ? e.target.closest('[data-dch-palette]') : null;
            if (p) {
                var v = p.getAttribute('data-dch-palette');
                document.documentElement.setAttribute('data-palette', v);
                document.cookie = 'dah_palette=' + encodeURIComponent(v) + ';path=/;max-age=31536000;samesite=lax';
                [].forEach.call(document.querySelectorAll('[data-dch-palette]'), function (x) { x.setAttribute('aria-pressed', String(x === p)); });
            }
            var m = e.target.closest ? e.target.closest('[data-dch-mode]') : null;
            if (m) {
                var mode = m.getAttribute('data-dch-mode');
                if (mode === 'auto') { document.documentElement.removeAttribute('data-theme'); } else { document.documentElement.setAttribute('data-theme', mode); }
                [].forEach.call(document.querySelectorAll('[data-dch-mode]'), function (x) { x.setAttribute('aria-pressed', String(x === m)); });
            }
        });
    }

    function configure(c) {
        if (!c) { return; }
        if (c.types) { CFG.types = c.types; }
        if (c.export !== undefined) { CFG.export = !!c.export; }
        if (c.topN) { CFG.topN = Math.max(2, Math.min(20, parseInt(c.topN, 10) || 8)); }
        if (c.powerbi !== undefined) { CFG.powerbi = !!c.powerbi; }
        if (c.savedViews !== undefined) { CFG.savedViews = !!c.savedViews; }
        if (c.maxPoints) { CFG.maxPoints = Math.max(10, Math.min(2000, parseInt(c.maxPoints, 10) || 400)); }
        if (c.locale) { CFG.locale = c.locale; }
        if (c.labels) { CFG.labels = c.labels; }
    }

    global.DahCharts = {
        version: '8.9',
        types: TYPES,
        configure: configure,
        draw: draw,
        card: card,
        paint: paint,
        dashboard: dashboard,
        bindPrint: bindPrint,
        bindPalette: bindPalette,
        standalone: standalone,
        _render: RENDER
    };
})(window);
ST_EOF, 'Chart script: funnel, waterfall, bullet, heat map, table, matrix and saved views');

    dah_put('public/css/dahiinn-charts.css', <<<'ST_EOF'
/* Dahiinn P8.S9 ID-0051 LOCKED R1 */
/* Charts theme file: the five colour palettes, the chart variables mapped to the platform theme, the chart cards, and print rules. */
/* Every chart colour is a variable. Nothing in the chart script holds a fixed colour. */

/* ---- chart variables mapped to the platform theme ---- */
:root {
    --ch-text: var(--text);
    --ch-label: var(--muted);
    --ch-grid: var(--line);
    --ch-track: var(--line);
    --dash-bg: var(--bg);
    --dash-card: var(--card);
    --dash-border: var(--line);
    --ch-1: var(--brand); --ch-2: #0e9aa7; --ch-3: #d9731a; --ch-4: #7a4fd6; --ch-5: #2e9e5b; --ch-6: #d6457a; --ch-7: #7d8aa0;
}
/* ---- palettes: set from Settings (default) or by the person (cookie); light and dark ---- */
html[data-palette="ocean"] { --brand:#0f6fd6; --brand-2:#0a4fa0; --tile:#2a72a1; --tile-hover:#215d86; --tile-ink:#1f5f8f; --ch-1:#0f6fd6; --ch-2:#0e9aa7; --ch-3:#d9731a; --ch-4:#7a4fd6; --ch-5:#2e9e5b; --ch-6:#d6457a; --ch-7:#7d8aa0; }
html[data-palette="emerald"] { --brand:#0c8a5b; --brand-2:#086a46; --tile:#1f7a5a; --tile-hover:#18634a; --tile-ink:#17684d; --ch-1:#0c8a5b; --ch-2:#1f9aa6; --ch-3:#c98a14; --ch-4:#5f7fd6; --ch-5:#7fae2a; --ch-6:#d6644a; --ch-7:#6f8f84; }
html[data-palette="sunset"] { --brand:#d1501b; --brand-2:#a83c10; --tile:#b8552d; --tile-hover:#9a4423; --tile-ink:#9a4423; --ch-1:#d1501b; --ch-2:#d99a14; --ch-3:#c2386b; --ch-4:#7a4fd6; --ch-5:#2a8fb0; --ch-6:#5f9f45; --ch-7:#8f7f74; }
html[data-palette="violet"] { --brand:#7a4fd6; --brand-2:#5e38b0; --tile:#6a4aa8; --tile-hover:#563b8b; --tile-ink:#5a3d9a; --ch-1:#7a4fd6; --ch-2:#d6457a; --ch-3:#2e86d6; --ch-4:#d99a14; --ch-5:#2eab84; --ch-6:#d6642e; --ch-7:#8a88a6; }
html[data-palette="slate"] { --brand:#3f6f9a; --brand-2:#2c4f70; --tile:#4a6178; --tile-hover:#3a4e61; --tile-ink:#3a4e61; --ch-1:#3f6f9a; --ch-2:#5b8f96; --ch-3:#b8814a; --ch-4:#7f6aa0; --ch-5:#628f62; --ch-6:#a96666; --ch-7:#7f8a96; }
@media (prefers-color-scheme: dark) {
    html[data-palette="ocean"]:not([data-theme="light"]) { --brand:#4a9bff; --brand-2:#2f7fe0; --tile:#2a72a1; --tile-hover:#215d86; --tile-ink:#7dbcf0; --ch-1:#4a9bff; --ch-2:#2fc1d0; --ch-3:#f3a04d; --ch-4:#a58bff; --ch-5:#4cc983; --ch-6:#ff7aa8; --ch-7:#9aa7bb; }
    html[data-palette="emerald"]:not([data-theme="light"]) { --brand:#3ccf91; --brand-2:#27b079; --tile:#1f7a5a; --tile-hover:#18634a; --tile-ink:#7fe0b8; --ch-1:#3ccf91; --ch-2:#46c8d4; --ch-3:#f0b84a; --ch-4:#8aa4ff; --ch-5:#b4dc5a; --ch-6:#ff8a6e; --ch-7:#9ab8ac; }
    html[data-palette="sunset"]:not([data-theme="light"]) { --brand:#ff8a4d; --brand-2:#e8682a; --tile:#b8552d; --tile-hover:#9a4423; --tile-ink:#ffb48a; --ch-1:#ff8a4d; --ch-2:#f5c24a; --ch-3:#f06a98; --ch-4:#a58bff; --ch-5:#4cb8d8; --ch-6:#8cd16a; --ch-7:#b5a59a; }
    html[data-palette="violet"]:not([data-theme="light"]) { --brand:#a58bff; --brand-2:#8766f0; --tile:#6a4aa8; --tile-hover:#563b8b; --tile-ink:#c8b8ff; --ch-1:#a58bff; --ch-2:#ff7aa8; --ch-3:#5aa8ff; --ch-4:#f5c24a; --ch-5:#4cd0a4; --ch-6:#ff8a5a; --ch-7:#a9a7c2; }
    html[data-palette="slate"]:not([data-theme="light"]) { --brand:#8fb4d8; --brand-2:#6a95bd; --tile:#4a6178; --tile-hover:#3a4e61; --tile-ink:#b5cde6; --ch-1:#8fb4d8; --ch-2:#8cc0c6; --ch-3:#e0ad72; --ch-4:#b6a0d6; --ch-5:#98c498; --ch-6:#d69494; --ch-7:#aab4be; }
}
html[data-palette="ocean"][data-theme="dark"] { --brand:#4a9bff; --brand-2:#2f7fe0; --tile:#2a72a1; --tile-hover:#215d86; --tile-ink:#7dbcf0; --ch-1:#4a9bff; --ch-2:#2fc1d0; --ch-3:#f3a04d; --ch-4:#a58bff; --ch-5:#4cc983; --ch-6:#ff7aa8; --ch-7:#9aa7bb; }
html[data-palette="emerald"][data-theme="dark"] { --brand:#3ccf91; --brand-2:#27b079; --tile:#1f7a5a; --tile-hover:#18634a; --tile-ink:#7fe0b8; --ch-1:#3ccf91; --ch-2:#46c8d4; --ch-3:#f0b84a; --ch-4:#8aa4ff; --ch-5:#b4dc5a; --ch-6:#ff8a6e; --ch-7:#9ab8ac; }
html[data-palette="sunset"][data-theme="dark"] { --brand:#ff8a4d; --brand-2:#e8682a; --tile:#b8552d; --tile-hover:#9a4423; --tile-ink:#ffb48a; --ch-1:#ff8a4d; --ch-2:#f5c24a; --ch-3:#f06a98; --ch-4:#a58bff; --ch-5:#4cb8d8; --ch-6:#8cd16a; --ch-7:#b5a59a; }
html[data-palette="violet"][data-theme="dark"] { --brand:#a58bff; --brand-2:#8766f0; --tile:#6a4aa8; --tile-hover:#563b8b; --tile-ink:#c8b8ff; --ch-1:#a58bff; --ch-2:#ff7aa8; --ch-3:#5aa8ff; --ch-4:#f5c24a; --ch-5:#4cd0a4; --ch-6:#ff8a5a; --ch-7:#a9a7c2; }
html[data-palette="slate"][data-theme="dark"] { --brand:#8fb4d8; --brand-2:#6a95bd; --tile:#4a6178; --tile-hover:#3a4e61; --tile-ink:#b5cde6; --ch-1:#8fb4d8; --ch-2:#8cc0c6; --ch-3:#e0ad72; --ch-4:#b6a0d6; --ch-5:#98c498; --ch-6:#d69494; --ch-7:#aab4be; }
html:not([data-palette]) { --ch-2: #0e9aa7; }
/* ---- page and cards ---- */
.dch-page { max-width: 1280px; margin: 0 auto; }
.dch-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; justify-content: space-between; margin-bottom: 14px; }
.dch-head h1 { margin: 0 0 2px; }
.dch-head p { margin: 0; color: var(--ch-label); }
.dch-toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 0 14px; padding: 10px 12px; background: var(--dash-card); border: 1px solid var(--dash-border); border-radius: var(--radius); }
.dch-toolbar .sp { flex: 1 1 auto; }
.dch-toolbar label { color: var(--ch-label); font-size: 13px; }
.dch-toolbar select { min-height: 34px; }
.dch-asof { color: var(--ch-label); font-size: 12px; }
.dch-btn { display: inline-block; min-height: 34px; padding: 6px 12px; border: 1px solid var(--dash-border); border-radius: 8px; background: var(--dash-card); color: var(--ch-text); font: inherit; font-size: 13px; cursor: pointer; text-decoration: none; }
.dch-btn:hover { border-color: var(--ch-1); }
.dch-btn:focus-visible, .dch-tab:focus-visible, .dch-col:focus-visible { outline: 2px solid var(--ch-1); outline-offset: 2px; }
.dch-btn.is-on { background: var(--ch-1); color: var(--brand-text); border-color: var(--ch-1); }

.dch-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 14px; }
.dch-kpi { position: relative; background: var(--dash-card); border: 1px solid var(--dash-border); border-radius: var(--radius); padding: 16px 14px 12px; overflow: hidden; }
.dch-kpi::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 5px; background: var(--kc, var(--ch-1)); }
.dch-kpi .k-label { color: var(--ch-label); font-size: 13px; }
.dch-kpi .k-value { font-size: 28px; font-weight: 700; line-height: 1.2; color: var(--ch-text); }
.dch-kpi .k-hint { color: var(--ch-label); font-size: 12px; }

.dch-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 14px; }
.dch-card { position: relative; background: var(--dash-card); border: 1px solid var(--dash-border); border-radius: var(--radius); padding: 16px 14px 12px; overflow: hidden; min-width: 0; }
.dch-card::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 5px; background: var(--cc, var(--ch-1)); }
.dch-card.s-l { grid-column: span 2; }
.dch-card.s-xl { grid-column: 1 / -1; }
.dch-card h3 { margin: 0; font-size: 16px; color: var(--ch-text); }
.dch-card .c-sub { margin: 2px 0 8px; color: var(--ch-label); font-size: 12px; }
.dch-cardhead { display: flex; justify-content: space-between; gap: 8px; align-items: flex-start; }
.dch-cardbtns { display: flex; gap: 4px; flex-wrap: wrap; justify-content: flex-end; }
.dch-cardbtns button { min-height: 28px; padding: 2px 8px; border: 1px solid var(--dash-border); border-radius: 6px; background: var(--dash-card); color: var(--ch-label); font: inherit; font-size: 11px; cursor: pointer; }
.dch-cardbtns button:hover { color: var(--ch-text); border-color: var(--ch-1); }
.dch-body { min-height: 120px; }
.dch-svg { display: block; width: 100%; height: auto; max-height: 380px; }
.dch-svg text { fill: var(--ch-label); font-family: var(--font); font-size: 11px; }

.dch-svg.w text { font-size: 15px; }
.dch-svg text.t-main { fill: var(--ch-text); font-weight: 700; }
.dch-svg .grid { stroke: var(--ch-grid); stroke-width: 1; }
.dch-svg .track { fill: var(--ch-track); }
.dch-svg .track-s { stroke: var(--ch-track); fill: none; }
.dch-svg .edge { stroke: var(--dash-card); stroke-width: 1.5; }
.dch-svg .dot { fill: var(--dash-card); stroke-width: 2.5; }
.dch-col .dch-dot, .dch-col .dch-vline { display: none; }
.dch-col:hover .dch-dot, .dch-col:focus .dch-dot, .dch-col:hover .dch-vline, .dch-col:focus .dch-vline { display: inline; }
.dch-col:hover .dch-hit { fill: var(--ch-grid); }
.dch-bar:hover { stroke: var(--ch-text); stroke-width: 1.5; }
.dch-vline { stroke: var(--ch-label); stroke-width: 1; stroke-dasharray: 3 3; }
.dch-legend { display: flex; flex-wrap: wrap; gap: 6px 14px; margin: 8px 0 0; padding: 0; list-style: none; font-size: 12px; color: var(--ch-label); }
.dch-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-inline-end: 5px; vertical-align: -1px; }
.dch-empty, .dch-error, .dch-load { display: flex; flex-direction: column; gap: 8px; align-items: center; justify-content: center; min-height: 120px; padding: 14px; border: 2px dashed var(--ch-grid); border-radius: 10px; color: var(--ch-label); text-align: center; font-size: 13px; }
.dch-error { border-color: var(--danger); color: var(--danger); }
.dch-nums { margin-top: 8px; font-size: 12px; }
.dch-nums summary { cursor: pointer; color: var(--ch-label); }
.dch-nums .tw { overflow-x: auto; max-height: 220px; }
.dch-nums table { border-collapse: collapse; width: 100%; margin-top: 6px; }
.dch-nums th, .dch-nums td { border-bottom: 1px solid var(--ch-grid); padding: 3px 8px; text-align: start; color: var(--ch-text); white-space: nowrap; }
.dch-nums th { color: var(--ch-label); font-weight: 600; }
.dch-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 8px; }
.dch-tab { min-height: 32px; padding: 4px 12px; border: 1px solid var(--dash-border); border-radius: 16px; background: var(--dash-card); color: var(--ch-text); font: inherit; font-size: 13px; cursor: pointer; }
.dch-tab[aria-selected="true"] { background: var(--ch-1); border-color: var(--ch-1); color: var(--brand-text); }
.dch-tip { position: fixed; z-index: 9999; pointer-events: none; max-width: 260px; padding: 8px 10px; border-radius: 8px; background: var(--ch-text); color: var(--dash-card); font-size: 12px; line-height: 1.45; white-space: pre-line; display: none; }
.dch-tip b { display: block; }
.dch-fade { animation: dchfade .35s ease-out; }
@keyframes dchfade { from { opacity: 0; } to { opacity: 1; } }
@media (prefers-reduced-motion: reduce) { .dch-fade { animation: none; } }
.dch-sw { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.dch-sw button { min-height: 34px; padding: 4px 12px; border: 1px solid var(--dash-border); border-radius: 8px; background: var(--dash-card); color: var(--ch-text); font: inherit; font-size: 13px; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
.dch-sw button i { display: inline-block; width: 14px; height: 14px; border-radius: 4px; }
.dch-sw button[aria-pressed="true"] { border-color: var(--ch-1); border-width: 2px; }
.dch-text { background: var(--dash-card); border: 1px solid var(--dash-border); border-radius: var(--radius); padding: 14px; margin-top: 14px; }
.dch-text table { width: 100%; border-collapse: collapse; }
.dch-text th, .dch-text td { border-bottom: 1px solid var(--dash-border); padding: 6px 8px; text-align: start; }

@media (max-width: 760px) {
    .dch-grid { grid-template-columns: 1fr; }
    .dch-card.s-l, .dch-card.s-xl { grid-column: auto; }
    .dch-kpis { grid-template-columns: repeat(2, 1fr); }
}

/* ---- print: charts only (data-print="charts"), page text only (data-print="text"), one chart ("one"), everything (default) ---- */
@media print {
    html { background: #fff !important; }
    body { background: #fff !important; color: #000 !important; padding: 0 !important; }
    .topbar, .pagebar, .assistant, .mbar, .msheet, .msheet-bg, .navtoggle, .dch-toolbar, .dch-cardbtns, .dch-tip, .sidebar, nav, #sync-badge, .bell, .flash { display: none !important; }
    .dch-card, .dch-kpi, .dch-text { break-inside: avoid; box-shadow: none !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .dch-svg, .dch-kpi, .dch-card::before, .dch-kpi::before { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .dch-grid { grid-template-columns: repeat(2, 1fr); }
    .dch-card.s-l, .dch-card.s-xl { grid-column: 1 / -1; }
    .dch-nums { display: none; }
    html[data-print="charts"] .print-text, html[data-print="charts"] .dch-text { display: none !important; }
    html[data-print="text"] .dch-grid, html[data-print="text"] .dch-kpis, html[data-print="text"] .dch-card, html[data-print="text"] .dch-band { display: none !important; }
    html[data-print="one"] .dch-card:not(.dch-printing), html[data-print="one"] .dch-kpis, html[data-print="one"] .dch-text, html[data-print="one"] .print-text { display: none !important; }
    html[data-print="one"] .dch-grid { display: block; }
    html[data-print="one"] .dch-printing { grid-column: 1 / -1; }
}

/* ---- sub-phase 8.6: sub-feature tabs under the top bar, Back and Home at the right ---- */
.pagebar { align-items: flex-start; justify-content: space-between; flex-wrap: wrap; }
.subtabs { display: flex; flex-wrap: wrap; gap: 6px; flex: 1 1 auto; min-width: 0; }
.subtab { display: inline-block; padding: 7px 13px; border: 1px solid var(--line); border-radius: 999px; background: var(--card); color: var(--text); text-decoration: none; font-size: .9rem; line-height: 1.2; }
.subtab:hover { background: var(--tile-hover); color: var(--tile-ink); }
.subtab.active { background: var(--brand); border-color: var(--brand); color: var(--brand-text); font-weight: 600; }
.pagebar-right { display: flex; gap: 8px; margin-inline-start: auto; flex: 0 0 auto; }
@media (max-width: 760px) {
    .pagebar { flex-direction: column-reverse; align-items: stretch; }
    .pagebar-right { margin-inline-start: 0; justify-content: flex-end; }
    .subtabs { flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; }
    .subtab { white-space: nowrap; }
}

/* ---- sub-phase 8.6: print window of a list ---- */
.printbox { position: relative; display: inline-block; }
.printbox > summary { list-style: none; cursor: pointer; }
.printbox > summary::-webkit-details-marker { display: none; }
.printform { position: absolute; z-index: 30; top: 100%; inset-inline-start: 0; margin-top: 6px; min-width: 280px; display: grid; gap: 10px; }
.printform .field label { display: block; font-size: .85rem; color: var(--muted); margin-bottom: 3px; }
.printform [hidden] { display: none !important; }
.printform select, .printform input[type="date"] { width: 100%; }

/* ---- sub-phase 8.8: Power BI style layer (KPI target, change, sparkline; slicers; click filters; full screen) ---- */
.dch-kpi .k-change { font-size: 13px; font-weight: 600; margin-top: 2px; }
.dch-kpi .k-change.good { color: var(--ok); }
.dch-kpi .k-change.bad { color: var(--danger); }
.dch-kpi .k-change.flat { color: var(--ch-label); }
.dch-kpi .k-target { margin-top: 8px; font-size: 12px; color: var(--ch-label); }
.dch-kpi .k-track { height: 6px; border-radius: 3px; background: var(--ch-track); overflow: hidden; margin-bottom: 3px; }
.dch-kpi .k-fill { height: 6px; border-radius: 3px; background: var(--kc, var(--ch-1)); }
.dch-kpi .k-spark { display: block; width: 100%; height: 30px; margin-top: 8px; }
.dch-slicers { display: flex; flex-wrap: wrap; gap: 10px 18px; align-items: center; margin-bottom: 12px; }
.dch-seg { display: inline-flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.dch-slabel { color: var(--ch-label); font-size: 13px; margin-inline-end: 2px; }
.dch-seg .dch-btn[aria-pressed="true"] { background: var(--brand); border-color: var(--brand); color: var(--brand-text); }
.dch-chips { display: inline-flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.dch-chip { display: inline-flex; align-items: center; gap: 4px; padding: 4px 6px 4px 10px; border: 1px solid var(--dash-border); border-radius: 999px; background: var(--dash-card); color: var(--ch-text); font-size: 13px; }
.dch-chip button { border: 0; background: transparent; color: var(--ch-text); cursor: pointer; font-size: 16px; line-height: 1; padding: 0 4px; }
.dch-clk { cursor: pointer; }
.dch-on .dch-bar { stroke: var(--ch-text); stroke-width: 2; }
.dch-card.dch-full { position: fixed; inset: 0; z-index: 90; margin: 0; border-radius: 0; overflow: auto; background: var(--dash-bg); padding: 22px; grid-column: auto; }
.dch-card.dch-full .dch-body { max-width: 1100px; margin: 0 auto; }
html.dch-hasfull body { overflow: hidden; }
@media print {
    .dch-slicers .dch-seg, .dch-chip button, .dch-slicers .dch-btn { display: none !important; }
}
/* ---- 8.9: tables, matrix, saved views ---- */
.dch-tbl { overflow-x: auto; max-height: 420px; }
.dch-t { border-collapse: collapse; width: 100%; font-size: 13px; }
.dch-t th, .dch-t td { padding: 6px 10px; border-bottom: 1px solid var(--ch-grid); text-align: start; color: var(--ch-text); white-space: nowrap; }
.dch-t thead th { position: sticky; top: 0; background: var(--dash-card); color: var(--ch-label); font-weight: 600; border-bottom: 2px solid var(--ch-grid); }
.dch-t .e { text-align: end; }
.dch-t tbody th { font-weight: 600; text-align: start; color: var(--ch-text); }
.dch-t td.tone-good { background: color-mix(in srgb, var(--ok, var(--ch-5)) 18%, var(--dash-card)); }
.dch-t td.tone-warn { background: color-mix(in srgb, var(--warn, var(--ch-2)) 18%, var(--dash-card)); }
.dch-t td.tone-bad { background: color-mix(in srgb, var(--danger, var(--ch-3)) 18%, var(--dash-card)); }
.dch-t .tm { font-size: 10px; color: var(--ch-label); }
.dch-t td.hasbar { position: relative; min-width: 110px; }
.dch-t td.hasbar .bar { position: absolute; inset-block: 6px; inset-inline-start: 0; background: color-mix(in srgb, var(--ch-1) 28%, var(--dash-card)); }
.dch-t td.hasbar .bv { position: relative; }
.dch-t .tot, .dch-t tr.tot th, .dch-t tr.tot td { font-weight: 700; border-top: 2px solid var(--ch-grid); }
.dch-t .sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.dch-tblcard [data-act="png"], .dch-tblcard [data-act="svg"] { display: none; }
.dch-views { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 0 12px; padding: 8px 12px; background: var(--dash-card); border: 1px solid var(--dash-border); border-radius: var(--radius); }
.dch-views select, .dch-views input { min-height: 34px; padding: 4px 8px; border: 1px solid var(--dash-border); border-radius: 8px; background: var(--dash-card); color: var(--ch-text); font: inherit; font-size: 13px; }
@media print { .dch-views { display: none; } .dch-tbl { max-height: none; overflow: visible; } .dch-t thead th { position: static; } }
ST_EOF, 'Chart theme file: styles for tables, matrix and saved views (theme variables only)');

    dah_put('app/Services/ChartService.php', <<<'ST_EOF'
<?php

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The numbers behind the charts (sub-phase 8.4). The server calculates every figure; the browser only draws.
 * What a person sees follows his permissions: a chart whose module he may not open is left out of the page and out of the JSON.
 * Colours are never part of the data: the browser takes them from the active theme.
 */
class ChartService
{
    /** Chart types and the Settings option that switches each one (tabs and the phase wheel share one switch). */
    public const TYPES = ['area', 'mirror', 'tubes', 'rings', 'hbars', 'donut', 'gauge', 'radar', 'barline', 'mountains', 'monthbars', 'tabs', 'wheel', 'funnel', 'waterfall', 'bullet', 'heatmap', 'table', 'matrix'];
    public const PALETTES = ['ocean' => 'Ocean', 'emerald' => 'Emerald', 'sunset' => 'Sunset', 'violet' => 'Violet', 'slate' => 'Slate'];

    /** The dashboards: id => [title, description, module that must be open]. More are added in the next builds. */
    public const DASHBOARDS = [
        'overview' => ['Hotel overview', 'Occupancy, money, bookings, reviews and work in one place.', 'reports'],
        'gallery' => ['Chart Gallery', 'Every chart type with sample numbers, to see the style in each colour theme.', 'reports'],
    ];

    public function __construct(private TenantContext $ctx, private OptionService $opts)
    {
    }

    /* ----------------------------------------------------------------- switches and limits ----------------------------------------------------------------- */

    public function on(): bool
    {
        return $this->opts->on('charts_on');
    }

    /** Power BI style features (KPI targets, slicers, click filters). When off the server ignores every filter parameter. */
    public function pbi(): bool
    {
        return $this->opts->on('chart_powerbi');
    }

    public function typeOn(string $type): bool
    {
        $key = $type === 'wheel' ? 'tabs' : $type;
        return in_array($type, self::TYPES, true) && $this->opts->on('chart_t_' . $key);
    }

    /** Settings the browser needs to draw (nothing secret). */
    public function config(): array
    {
        $types = [];
        foreach (self::TYPES as $t) {
            $types[$t] = $this->typeOn($t);
        }
        return [
            'types' => $types,
            'export' => $this->opts->on('chart_export'),
            'topN' => (int) $this->opts->get('chart_top_n'),
            'maxPoints' => (int) $this->opts->get('chart_max_points'),
            'powerbi' => $this->pbi(),
            'savedViews' => $this->pbi() && $this->opts->on('chart_saved_views'),
        ];
    }

    /** Why this person may not open the chart pages, or null. */
    public function denial(User $u): ?string
    {
        if ($this->ctx->accountId() === null) {
            return 'Charts belong to a hotel or chain. Open a hotel workspace first.';
        }
        if (!$this->on()) {
            return 'Charts are switched off in Settings.';
        }
        if (app(FeatureService::class)->denial($u, 'reports') !== null || !app(PermissionService::class)->can($u, 'mod_reports', 'view')) {
            return 'You do not have permission for Reports & Analytics, which holds the charts.';
        }
        return null;
    }

    /** Why this person may not open the Charts & Power BI page, or null. (Any signed-in person of a hotel may; the pages inside check their own permissions.) */
    public function hubDenial(User $u): ?string
    {
        if ($this->ctx->accountId() === null) {
            return 'Charts belong to a hotel or chain. Open a hotel workspace first.';
        }
        if (!$this->on()) {
            return 'Charts are switched off in Settings.';
        }
        return null;
    }

    public function visibleTo(User $u): bool
    {
        try {
            return $this->hubDenial($u) === null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function moduleOpen(User $u, string $module): bool
    {
        return app(FeatureService::class)->denial($u, $module) === null;
    }

    /* ----------------------------------------------------------------- dashboards ----------------------------------------------------------------- */

    /** The dashboard JSON: {asOf, currency, kpis[], charts[]}. One failing chart becomes a message, never a broken page. */
    public function dashboard(User $u, string $id): ?array
    {
        if (str_starts_with($id, 'module-')) {
            $mod = substr($id, 7);
            $m = app(ModuleChartService::class);
            return $m->denial($u, $mod) === null ? $m->build($u, $mod, $this) : null;
        }
        if (!isset(self::DASHBOARDS[$id])) {
            return null;
        }
        $today = app(FrontDeskService::class)->today($u);
        $cur = app(RecordService::class)->currency();
        $out = ['asOf' => $today, 'currency' => $cur, 'kpis' => [], 'charts' => []];

        if ($id === 'gallery') {
            $out['kpis'] = $this->sampleKpis();
            foreach ($this->sample() as $c) {
                if ($this->typeOn($c['type'])) {
                    $out['charts'][] = $c;
                }
            }
            return $out;
        }

        $ctx = new DashContext($this, $u, $today);
        $pb = $this->pbi();
        if ($pb) {
            $q = request();
            $d = (int) $q->query('days', 14);
            $ctx->days = in_array($d, [7, 14, 30, 90], true) ? $d : 14;
            $cat = (string) $q->query('cat', '');
            $ctx->cat = preg_match('/^[a-z0-9_]{1,40}$/', $cat) === 1 ? $cat : '';
            $mo = (string) $q->query('month', '');
            $ctx->month = (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mo) === 1 && substr($mo, 0, 4) === substr($today, 0, 4)) ? $mo : '';
            $out['slicers'] = [['param' => 'days', 'label' => 'Period', 'value' => (string) $ctx->days, 'options' => [['id' => '7', 'label' => '7 days'], ['id' => '14', 'label' => '14 days'], ['id' => '30', 'label' => '30 days'], ['id' => '90', 'label' => '90 days']]]];
            $out['filters'] = [];
            if ($ctx->cat !== '') {
                $out['filters'][] = ['param' => 'cat', 'label' => 'Department', 'value' => ucfirst(str_replace('_', ' ', $ctx->cat))];
            }
            if ($ctx->month !== '') {
                $out['filters'][] = ['param' => 'month', 'label' => 'Month', 'value' => $ctx->month];
            }
        }
        foreach ($this->overviewKpis() as [$module, $fn]) {
            if (!$this->moduleOpen($u, $module)) {
                continue;
            }
            try {
                $k = $this->{$fn}($ctx);
                if ($k) {
                    $out['kpis'][] = $k;
                }
            } catch (\Throwable $e) {
                // a figure that cannot be calculated is left out; the others stay
            }
        }
        foreach ($this->overviewCharts() as [$cid, $type, $title, $sub, $size, $module, $fn]) {
            if (!$this->moduleOpen($u, $module) || !$this->typeOn($type)) {
                continue;
            }
            try {
                $out['charts'][] = ['id' => $cid, 'type' => $type, 'title' => $title, 'sub' => $sub, 'size' => $size, 'data' => $this->{$fn}($ctx)];
            } catch (\Throwable $e) {
                $out['charts'][] = ['id' => $cid, 'type' => $type, 'title' => $title, 'sub' => $sub, 'size' => $size, 'error' => 'This chart could not be calculated.'];
            }
        }
        return $out;
    }

    /** The address a section's band loads its numbers from, or null when this person gets no band there. */
    public function moduleBand(User $u, string $module): ?array
    {
        $m = app(ModuleChartService::class);
        if (!$this->on() || !$m->possible($u, $module)) {
            return null;
        }
        return ['url' => route('charts.data', ['id' => 'module-' . $module]), 'config' => $this->config()];
    }

    /** Some overview charts by id, for the front page of a section. */
    public function reuse(User $u, string $today, array $ids): array
    {
        $ctx = new DashContext($this, $u, $today);
        $out = [];
        foreach ($this->overviewCharts() as [$cid, $type, $title, $sub, $size, $module, $fn]) {
            if (!in_array($cid, $ids, true) || !$this->moduleOpen($u, $module) || !$this->typeOn($type)) {
                continue;
            }
            try {
                $out[] = ['id' => $cid, 'type' => $type, 'title' => $title, 'sub' => $sub, 'size' => $size, 'data' => $this->{$fn}($ctx)];
            } catch (\Throwable $e) {
                $out[] = ['id' => $cid, 'type' => $type, 'title' => $title, 'sub' => $sub, 'size' => $size, 'error' => 'This chart could not be calculated.'];
            }
        }
        return $out;
    }

    /** The ids of the overview charts (the front-page bands may only name these). */
    public function overviewIds(): array
    {
        return array_column($this->overviewCharts(), 0);
    }

    private function overviewKpis(): array
    {
        return [['front_desk', 'kInHouse'], ['front_desk', 'kOccupancy'], ['front_desk', 'kArrivals'], ['billing', 'kCharges'], ['maintenance', 'kOpenWork'], ['purchasing', 'kBillsOwed']];
    }

    private function overviewCharts(): array
    {
        return [
            ['occupancy', 'area', 'Occupancy by day', 'Share of sellable rooms with a guest, in percent', 'l', 'front_desk', 'cOccupancy'],
            ['gauge', 'gauge', 'Occupancy today', 'Rooms with a guest now', 's', 'front_desk', 'cGauge'],
            ['money', 'mirror', 'Charges and payments by day', 'Charges up, payments down', 'l', 'billing', 'cMoney'],
            ['rooms', 'tubes', 'Room status', 'Share of all rooms, in percent', 's', 'housekeeping', 'cRoomStatus'],
            ['departments', 'hbars', 'Charges by department', 'Money posted to guest bills. Click a bar to filter the other charts', 's', 'billing', 'cDepartments'],
            ['pipeline', 'rings', 'Reservations by stage', 'Number of reservations', 's', 'reservations', 'cPipeline'],
            ['sources', 'donut', 'Where bookings come from', 'Share of bookings', 's', 'reservations', 'cSources'],
            ['reviews', 'radar', 'Guest reviews', 'Average of 1 to 5, this month and earlier', 's', 'guests', 'cReviews'],
            ['daily', 'barline', 'Daily charges with a 3-day average', 'Bars: charges. Line: 3-day average. Shows the clicked month', 'l', 'billing', 'cDaily'],
            ['movement', 'mountains', 'Arrivals and departures', 'From a week ago to a week ahead', 'l', 'front_desk', 'cMovement'],
            ['months', 'monthbars', 'Charges by month, this year', 'Click a month to see its days', 's', 'billing', 'cMonths'],
            ['work', 'tabs', 'Maintenance', 'Open work orders', 's', 'maintenance', 'cWork'],
            ['day', 'wheel', 'The day so far', 'Progress of today\'s routine', 's', 'front_desk', 'cDay'],
            ['funnel', 'funnel', 'Reservation funnel', 'Reservations at each stage, against the largest stage', 's', 'reservations', 'cPipeline'],
            ['heat', 'heatmap', 'Occupancy, last four weeks', 'One row per week, Monday to Sunday. A stronger colour is a fuller hotel', 'l', 'front_desk', 'cHeat'],
            ['target', 'bullet', 'Occupancy against the target', 'The tick is the target set in Settings', 's', 'front_desk', 'cBullet'],
            ['cashflow', 'waterfall', 'Charges, payments and the difference', 'For the period chosen above', 's', 'billing', 'cCashflow'],
            ['deptweeks', 'matrix', 'Charges by department and week', 'The largest departments over the last four weeks', 'l', 'billing', 'cDeptWeeks'],
            ['last7', 'table', 'The last seven days', 'Occupancy is coloured against the target', 'l', 'front_desk', 'cLast7'],
        ];
    }

    /* ----------------------------------------------------------------- figure tiles ----------------------------------------------------------------- */

    /** A change line for a figure card: direction, words and whether the direction is good. */
    private function delta(float $now, float $then, string $unit, string $vs, bool $upIsGood = true, bool $percent = false): ?array
    {
        if ($percent) {
            if ($then <= 0) {
                return null;
            }
            $diff = ($now - $then) / $then * 100;
            $unit = '%';
        } else {
            $diff = $now - $then;
        }
        $dir = $diff > 0.049 ? 'up' : ($diff < -0.049 ? 'down' : 'flat');
        $text = ($dir === 'flat' ? 'No change' : sprintf('%+.1f', $diff) . ($unit === '%' ? '%' : ' ' . $unit)) . ' vs ' . $vs;
        return ['text' => $text, 'dir' => $dir, 'good' => $dir === 'flat' ? null : (($dir === 'up') === $upIsGood)];
    }

    private function sparkDays(DashContext $c, callable $f, int $n = 14): array
    {
        $v = [];
        for ($i = -($n - 1); $i <= 0; $i++) {
            $v[] = round((float) $f($c->day($i)), 2);
        }
        return $v;
    }

    private function kInHouse(DashContext $c): array
    {
        $k = ['label' => 'Guests in house', 'value' => (string) count($c->inHouse()), 'hint' => 'Checked in now'];
        if ($this->pbi()) {
            $k['spark'] = $this->sparkDays($c, fn ($d) => $c->guestsOn($d));
            $k['change'] = $this->delta((float) $c->guestsOn($c->today), (float) $c->guestsOn($c->day(-1)), 'guests', 'yesterday');
        }
        return $k;
    }

    private function kOccupancy(DashContext $c): array
    {
        $now = $c->occupancyOn($c->today);
        $k = ['label' => 'Occupancy today', 'value' => $now . '%', 'hint' => 'Of sellable rooms'];
        if ($this->pbi()) {
            $target = max(1, (int) $this->opts->get('chart_target_occupancy'));
            $k['spark'] = $this->sparkDays($c, fn ($d) => $c->occupancyOn($d));
            $k['change'] = $this->delta($now, $c->occupancyOn($c->day(-7)), 'pts', '7 days ago');
            $k['target'] = ['label' => 'Target ' . $target . '%', 'pct' => round(min(100, $now / $target * 100), 1)];
        }
        return $k;
    }

    private function kArrivals(DashContext $c): array
    {
        $a = 0;
        $d = 0;
        foreach ($c->reservations() as $r) {
            if (in_array($r['status'] ?? '', ['confirmed', 'checked_in', 'tentative'], true) && ($r['check_in'] ?? '') === $c->today) {
                $a++;
            }
            if (in_array($r['status'] ?? '', ['checked_in', 'checked_out'], true) && ($r['check_out'] ?? '') === $c->today) {
                $d++;
            }
        }
        $k = ['label' => 'Arrivals today', 'value' => (string) $a, 'hint' => $d . ' departures today'];
        if ($this->pbi()) {
            $k['spark'] = $this->sparkDays($c, fn ($x) => $c->arrivalsOn($x));
            $k['change'] = $this->delta((float) $a, (float) $c->arrivalsOn($c->day(-1)), 'arrivals', 'yesterday');
        }
        return $k;
    }

    private function kCharges(DashContext $c): array
    {
        $t = $c->allChargesOn($c->today);
        $k = ['label' => 'Charges today', 'value' => $this->money($t, $c), 'hint' => 'Posted to guest bills'];
        if ($this->pbi()) {
            $k['spark'] = $this->sparkDays($c, fn ($d) => $c->allChargesOn($d) / 100);
            $prev = 0;
            for ($i = -7; $i <= -1; $i++) {
                $prev += $c->allChargesOn($c->day($i));
            }
            $k['change'] = $this->delta((float) $t, $prev / 7, '%', 'the last 7 days average', true, true);
        }
        return $k;
    }

    private function kOpenWork(DashContext $c): array
    {
        $n = Record::query()->where('register', 'work_orders')->whereIn('data->status', ['open', 'in_progress', 'on_hold'])->count();
        return ['label' => 'Open work orders', 'value' => (string) $n, 'hint' => 'Maintenance'];
    }

    private function kBillsOwed(DashContext $c): array
    {
        $owed = 0;
        foreach (Record::query()->where('register', 'supplier_bills')->get(['data']) as $b) {
            $owed += max(0, (int) ($b->data['amount'] ?? 0) - (int) ($b->data['paid'] ?? 0));
        }
        return ['label' => 'Owed to suppliers', 'value' => $this->money($owed, $c), 'hint' => 'Unpaid supplier bills'];
    }

    private function money(int $minor, DashContext $c): string
    {
        return $c->currency . ' ' . number_format($minor / 100, 2);
    }

    /* ----------------------------------------------------------------- charts of the overview ----------------------------------------------------------------- */

    private function cOccupancy(DashContext $c): array
    {
        $labels = [];
        $vals = [];
        for ($i = -($c->days - 1); $i <= 0; $i++) {
            $d = $c->day($i);
            $labels[] = substr($d, 5);
            $vals[] = $c->occupancyOn($d);
        }
        return ['labels' => $labels, 'series' => [['name' => 'Occupancy %', 'values' => $vals]]];
    }

    private function cHeat(DashContext $c): array
    {
        $rows = [];
        $vals = [];
        for ($w = 0; $w < 4; $w++) {
            $row = array_fill(0, 7, null);
            for ($i = 0; $i < 7; $i++) {
                $d = $c->day(-27 + 7 * $w + $i);
                $n = (int) (new DateTimeImmutable($d, new DateTimeZone('UTC')))->format('N') - 1;
                $row[$n] = $c->occupancyOn($d);
            }
            $rows[] = 'From ' . substr($c->day(-27 + 7 * $w), 5);
            $vals[] = $row;
        }
        return ['rows' => $rows, 'cols' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'values' => $vals, 'max' => 100];
    }

    private function cBullet(DashContext $c): array
    {
        $target = max(1, (int) $this->opts->get('chart_target_occupancy'));
        $avg = function (int $n) use ($c): float {
            $s = 0.0;
            for ($i = -($n - 1); $i <= 0; $i++) {
                $s += $c->occupancyOn($c->day($i));
            }
            return round($s / $n, 1);
        };
        return ['items' => [
            ['label' => 'Today', 'value' => $c->occupancyOn($c->today), 'target' => $target, 'max' => 100],
            ['label' => 'Last 7 days, average', 'value' => $avg(7), 'target' => $target, 'max' => 100],
            ['label' => 'Last 30 days, average', 'value' => $avg(30), 'target' => $target, 'max' => 100],
        ]];
    }

    private function cCashflow(DashContext $c): array
    {
        $ch = 0;
        $pay = 0;
        for ($i = -(min($c->days, 30) - 1); $i <= 0; $i++) {
            $d = $c->day($i);
            $ch += $c->allChargesOn($d);
            $pay += $c->paymentsOn($d);
        }
        return ['items' => [['label' => 'Charges', 'value' => round($ch / 100, 2)], ['label' => 'Payments', 'value' => -round($pay / 100, 2)]], 'total' => 'Difference'];
    }

    private function cDeptWeeks(DashContext $c): array
    {
        $start = $c->day(-27);
        $by = [];
        $tot = [];
        $s0 = new DateTimeImmutable($start, new DateTimeZone('UTC'));
        foreach ($c->charges() as $x) {
            $d = (string) ($x['date'] ?? '');
            if ($d < $start || $d > $c->today) {
                continue;
            }
            $w = intdiv((int) $s0->diff(new DateTimeImmutable($d, new DateTimeZone('UTC')))->days, 7);
            if ($w < 0 || $w > 3) {
                continue;
            }
            $k = (string) ($x['category'] ?? 'other');
            $by[$k][$w] = ($by[$k][$w] ?? 0) + (int) ($x['amount'] ?? 0);
            $tot[$k] = ($tot[$k] ?? 0) + (int) ($x['amount'] ?? 0);
        }
        arsort($tot);
        $rows = [];
        foreach (array_slice(array_keys($tot), 0, 6) as $k) {
            $v = [];
            for ($w = 0; $w < 4; $w++) {
                $v[] = round(($by[$k][$w] ?? 0) / 100, 2);
            }
            $rows[] = ['label' => ucfirst(str_replace('_', ' ', $k)), 'values' => $v];
        }
        $cols = [];
        for ($w = 0; $w < 4; $w++) {
            $cols[] = 'From ' . substr($c->day(-27 + 7 * $w), 5);
        }
        return ['rowsLabel' => 'Department', 'cols' => $cols, 'rows' => $rows, 'totals' => true];
    }

    private function cLast7(DashContext $c): array
    {
        $t = max(1, (int) $this->opts->get('chart_target_occupancy'));
        $rows = [];
        for ($i = -6; $i <= 0; $i++) {
            $d = $c->day($i);
            $rows[] = [substr($d, 5), $c->occupancyOn($d), $c->arrivalsOn($d), round($c->allChargesOn($d) / 100, 2)];
        }
        return ['columns' => [
            ['label' => 'Day'],
            ['label' => 'Occupancy %', 'align' => 'end', 'good' => $t, 'bad' => (int) round($t * 0.7)],
            ['label' => 'Arrivals', 'align' => 'end'],
            ['label' => 'Charges (' . $c->currency . ')', 'kind' => 'bar'],
        ], 'rows' => $rows];
    }

    private function cGauge(DashContext $c): array
    {
        return ['value' => $c->occupancyOn($c->today), 'max' => 100, 'label' => 'Occupancy %'];
    }

    private function cMoney(DashContext $c): array
    {
        $labels = [];
        $up = [];
        $down = [];
        for ($i = -(min($c->days, 31) - 1); $i <= 0; $i++) {
            $d = $c->day($i);
            $labels[] = substr($d, 5);
            $up[] = $c->chargesOn($d) / 100;
            $down[] = $c->paymentsOn($d) / 100;
        }
        return ['labels' => $labels, 'up' => $up, 'down' => $down];
    }

    private function cRoomStatus(DashContext $c): array
    {
        $n = max(1, count($c->rooms()));
        $by = [];
        foreach ($c->rooms() as $r) {
            $s = (string) ($r['status'] ?? 'clean');
            $by[$s] = ($by[$s] ?? 0) + 1;
        }
        $names = ['clean' => 'Clean', 'inspected' => 'Inspected', 'dirty' => 'Dirty', 'out_of_order' => 'Out of order', 'out_of_service' => 'Out of service'];
        $items = [];
        foreach ($names as $k => $label) {
            if (!empty($by[$k])) {
                $items[] = ['label' => $label, 'value' => round($by[$k] / $n * 100, 1)];
            }
        }
        return ['items' => $items];
    }

    private function cDepartments(DashContext $c): array
    {
        $from = $c->day(-($c->days - 1));
        $by = [];
        foreach ($c->charges() as $x) {
            $d = (string) ($x['date'] ?? '');
            if ($d >= $from && $d <= $c->today) {
                $k = (string) ($x['category'] ?? 'other');
                $by[$k] = ($by[$k] ?? 0) + (int) ($x['amount'] ?? 0);
            }
        }
        arsort($by);
        $items = [];
        foreach (array_slice($by, 0, max(3, (int) $this->opts->get('chart_top_n')), true) as $k => $v) {
            $items[] = ['id' => (string) $k, 'label' => ucfirst(str_replace('_', ' ', $k)), 'value' => round($v / 100, 2), 'on' => $c->cat !== '' && $c->cat === (string) $k];
        }
        return ['items' => $items, 'click' => 'cat'];
    }

    private function cPipeline(DashContext $c): array
    {
        $n = ['tentative' => 0, 'confirmed' => 0, 'checked_in' => 0, 'checked_out' => 0];
        foreach ($c->reservations() as $r) {
            $s = (string) ($r['status'] ?? '');
            if (isset($n[$s])) {
                $n[$s]++;
            }
        }
        return ['steps' => [['label' => 'Tentative', 'value' => $n['tentative']], ['label' => 'Confirmed', 'value' => $n['confirmed']], ['label' => 'In house', 'value' => $n['checked_in']], ['label' => 'Departed', 'value' => $n['checked_out']]]];
    }

    private function cSources(DashContext $c): array
    {
        $by = [];
        foreach ($c->reservations() as $r) {
            if (in_array($r['status'] ?? '', ['cancelled', 'no_show'], true)) {
                continue;
            }
            $k = (string) ($r['source'] ?? 'other');
            $by[$k] = ($by[$k] ?? 0) + 1;
        }
        $segs = [];
        foreach ($by as $k => $v) {
            $segs[] = ['label' => ucfirst(str_replace('_', ' ', $k)), 'value' => $v];
        }
        return ['segments' => $segs, 'center' => ['value' => array_sum($by), 'label' => 'bookings']];
    }

    private function cReviews(DashContext $c): array
    {
        $axes = ['cleanliness' => 'Cleanliness', 'service' => 'Service', 'location' => 'Location', 'value' => 'Value', 'rating' => 'Overall'];
        $month = substr($c->today, 0, 7);
        $now = array_fill_keys(array_keys($axes), []);
        $old = array_fill_keys(array_keys($axes), []);
        foreach (Record::query()->where('register', 'feedback')->get(['data']) as $f) {
            $d = (array) $f->data;
            $bucket = substr((string) ($d['date'] ?? ''), 0, 7) === $month ? 'now' : 'old';
            foreach ($axes as $k => $_) {
                $v = (float) ($d[$k] ?? 0);
                if ($v >= 1 && $v <= 5) {
                    ${$bucket}[$k][] = $v;
                }
            }
        }
        $avg = fn (array $a) => $a ? round(array_sum($a) / count($a), 2) : 0;
        return [
            'axes' => array_values($axes), 'max' => 5,
            'series' => [['name' => 'This month', 'values' => array_map($avg, array_values($now))], ['name' => 'Earlier', 'values' => array_map($avg, array_values($old))]],
        ];
    }

    private function cDaily(DashContext $c): array
    {
        $labels = [];
        $bars = [];
        if ($c->month !== '') {
            // drill-down: every day of the chosen month
            $first = $c->month . '-01';
            $n = (int) date('t', strtotime($first));
            for ($i = 0; $i < $n; $i++) {
                $d = date('Y-m-d', strtotime($first . ' +' . $i . ' day'));
                $labels[] = substr($d, 5);
                $bars[] = round($c->chargesOn($d) / 100, 2);
            }
            $line = [];
            foreach ($bars as $k => $v) {
                $w = array_slice($bars, max(0, $k - 2), min(3, $k + 1));
                $line[] = round(array_sum($w) / max(1, count($w)), 2);
            }
            return ['labels' => $labels, 'bars' => $bars, 'line' => $line, 'names' => ['bars' => 'Charges', 'line' => '3-day average']];
        }
        $n = min(30, max(7, $c->days)) + 2;
        for ($i = -($n - 1); $i <= 0; $i++) {
            $d = $c->day($i);
            $labels[] = substr($d, 5);
            $bars[] = round($c->chargesOn($d) / 100, 2);
        }
        $line = [];
        foreach ($bars as $k => $v) {
            $w = array_slice($bars, max(0, $k - 2), min(3, $k + 1));
            $line[] = round(array_sum($w) / max(1, count($w)), 2);
        }
        return ['labels' => array_slice($labels, 2), 'bars' => array_slice($bars, 2), 'line' => array_slice($line, 2), 'names' => ['bars' => 'Charges', 'line' => '3-day average']];
    }

    private function cMovement(DashContext $c): array
    {
        $labels = [];
        $a = [];
        $d = [];
        for ($i = -7; $i <= 6; $i++) {
            $day = $c->day($i);
            $labels[] = substr($day, 5);
            $a[] = 0;
            $d[] = 0;
        }
        foreach ($c->reservations() as $r) {
            if (in_array($r['status'] ?? '', ['cancelled', 'no_show', 'tentative'], true)) {
                continue;
            }
            $i = (int) round((strtotime((string) ($r['check_in'] ?? '')) - strtotime($c->today)) / 86400);
            $o = (int) round((strtotime((string) ($r['check_out'] ?? '')) - strtotime($c->today)) / 86400);
            if ($i >= -7 && $i <= 6) {
                $a[$i + 7]++;
            }
            if ($o >= -7 && $o <= 6) {
                $d[$o + 7]++;
            }
        }
        return ['labels' => $labels, 'series' => [['name' => 'Arrivals', 'values' => $a], ['name' => 'Departures', 'values' => $d]]];
    }

    private function cMonths(DashContext $c): array
    {
        $m = array_fill(0, 12, 0);
        $year = substr($c->today, 0, 4);
        foreach ($c->charges() as $x) {
            if ($c->cat !== '' && (string) ($x['category'] ?? 'other') !== $c->cat) {
                continue;
            }
            $d = (string) ($x['date'] ?? '');
            if (substr($d, 0, 4) === $year) {
                $m[(int) substr($d, 5, 2) - 1] += (int) ($x['amount'] ?? 0);
            }
        }
        $ids = [];
        for ($i = 1; $i <= 12; $i++) {
            $ids[] = sprintf('%s-%02d', $year, $i);
        }
        return ['values' => array_map(fn ($v) => round($v / 100, 2), $m), 'ids' => $ids, 'click' => 'month', 'sel' => $c->month !== '' ? (int) substr($c->month, 5, 2) - 1 : -1];
    }

    private function cWork(DashContext $c): array
    {
        $by = ['open' => 0, 'in_progress' => 0, 'on_hold' => 0, 'completed' => 0];
        $prio = ['urgent' => 0, 'high' => 0, 'normal' => 0, 'low' => 0];
        foreach (Record::query()->where('register', 'work_orders')->get(['data']) as $w) {
            $s = (string) ($w->data['status'] ?? '');
            if (isset($by[$s])) {
                $by[$s]++;
            }
            if (in_array($s, ['open', 'in_progress', 'on_hold'], true) && isset($prio[$w->data['priority'] ?? ''])) {
                $prio[$w->data['priority']]++;
            }
        }
        $names = ['open' => 'Open', 'in_progress' => 'In progress', 'on_hold' => 'On hold', 'completed' => 'Completed'];
        $segs = [];
        foreach ($names as $k => $l) {
            $segs[] = ['label' => $l, 'value' => $by[$k]];
        }
        $items = [];
        foreach ($prio as $k => $v) {
            $items[] = ['label' => ucfirst($k), 'value' => $v];
        }
        return ['tabs' => [['label' => 'By priority', 'chart' => 'hbars', 'data' => ['items' => $items]], ['label' => 'By status', 'chart' => 'donut', 'data' => ['segments' => $segs, 'center' => ['value' => array_sum($by), 'label' => 'orders']]]]];
    }

    private function cDay(DashContext $c): array
    {
        $arr = 0;
        $arrIn = 0;
        $dep = 0;
        $depOut = 0;
        foreach ($c->reservations() as $r) {
            $s = (string) ($r['status'] ?? '');
            if (($r['check_in'] ?? '') === $c->today && in_array($s, ['confirmed', 'checked_in', 'checked_out'], true)) {
                $arr++;
                $arrIn += $s !== 'confirmed' ? 1 : 0;
            }
            if (($r['check_out'] ?? '') === $c->today && in_array($s, ['checked_in', 'checked_out'], true)) {
                $dep++;
                $depOut += $s === 'checked_out' ? 1 : 0;
            }
        }
        $rooms = max(1, count($c->rooms()));
        $ready = 0;
        foreach ($c->rooms() as $r) {
            $ready += in_array($r['status'] ?? '', ['clean', 'inspected'], true) ? 1 : 0;
        }
        $pc = fn (int $a, int $b) => $b > 0 ? min(100, (int) round($a / $b * 100)) : 100;
        return ['phases' => [
            ['label' => 'Arrivals checked in', 'value' => $pc($arrIn, $arr)],
            ['label' => 'Departures checked out', 'value' => $pc($depOut, $dep)],
            ['label' => 'Rooms ready', 'value' => $pc($ready, $rooms)],
            ['label' => 'Work orders closed', 'value' => $pc(
                Record::query()->where('register', 'work_orders')->where('data->status', 'completed')->count(),
                max(1, Record::query()->where('register', 'work_orders')->whereNotIn('data->status', ['cancelled'])->count())
            )],
        ]];
    }

    /** The tables printed under the charts: today's arrivals and departures (names and rooms). */
    public function todayTables(User $u): array
    {
        $today = app(FrontDeskService::class)->today($u);
        $arr = [];
        $dep = [];
        if (!$this->moduleOpen($u, 'front_desk')) {
            return ['today' => $today, 'arrivals' => [], 'departures' => []];
        }
        foreach (Record::query()->where('register', 'reservations')->get(['data', 'title']) as $r) {
            $d = (array) $r->data;
            $s = (string) ($d['status'] ?? '');
            $row = ['name' => (string) ($d['guest_name'] ?? $r->title), 'from' => (string) ($d['check_in'] ?? ''), 'to' => (string) ($d['check_out'] ?? ''), 'status' => ucfirst(str_replace('_', ' ', $s)), 'adults' => (int) ($d['adults'] ?? 1)];
            if (($d['check_in'] ?? '') === $today && in_array($s, ['confirmed', 'checked_in', 'checked_out', 'tentative'], true)) {
                $arr[] = $row;
            }
            if (($d['check_out'] ?? '') === $today && in_array($s, ['checked_in', 'checked_out'], true)) {
                $dep[] = $row;
            }
        }
        return ['today' => $today, 'arrivals' => array_slice($arr, 0, 50), 'departures' => array_slice($dep, 0, 50)];
    }

    /* ----------------------------------------------------------------- sample numbers (one clearly marked block) ----------------------------------------------------------------- */

    /** Sample figure cards for the gallery (made-up numbers): target, change and trend line. */
    public function sampleKpis(): array
    {
        return [
            ['label' => 'Occupancy', 'value' => '78%', 'hint' => 'Sample figure', 'change' => ['text' => '+3.5 pts vs 7 days ago', 'dir' => 'up', 'good' => true], 'target' => ['label' => 'Target 85%', 'pct' => 91.8], 'spark' => [60, 64, 62, 70, 72, 69, 75, 78]],
            ['label' => 'Owed to suppliers', 'value' => 'USD 8,420.00', 'hint' => 'Sample figure', 'change' => ['text' => '+6.2% vs last week', 'dir' => 'up', 'good' => false], 'spark' => [5, 5.5, 6, 6.2, 7, 7.5, 8, 8.4]],
            ['label' => 'Complaints', 'value' => '3', 'hint' => 'Sample figure', 'change' => ['text' => '-2.0 complaints vs yesterday', 'dir' => 'down', 'good' => true], 'spark' => [6, 5, 7, 4, 5, 4, 5, 3]],
        ];
    }

    /** SAMPLE NUMBERS FOR THE CHART GALLERY. They are made-up figures, shown only on the gallery page. */
    public function sample(): array
    {
        $l = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14'];
        return [
            ['id' => 'g-area', 'type' => 'area', 'title' => 'Smooth area line', 'sub' => 'Hover or touch a point to see its value', 'size' => 'l', 'data' => ['labels' => $l, 'series' => [['name' => 'This year', 'values' => [55, 60, 58, 70, 75, 82, 88, 80, 76, 72, 79, 85, 90, 86]], ['name' => 'Last year', 'values' => [40, 45, 50, 52, 60, 62, 66, 64, 60, 58, 61, 66, 70, 68]]]]],
            ['id' => 'g-mirror', 'type' => 'mirror', 'title' => 'Mirrored bars', 'sub' => 'Two opposite things', 'size' => 'l', 'data' => ['labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'up' => [120, 140, 130, 160, 190, 230, 210], 'down' => [80, 90, 100, 95, 120, 150, 140]]],
            ['id' => 'g-tubes', 'type' => 'tubes', 'title' => 'Tube meters', 'sub' => 'Percent of a whole', 'size' => 's', 'data' => ['items' => [['label' => 'Clean', 'value' => 62], ['label' => 'Dirty', 'value' => 21], ['label' => 'Inspected', 'value' => 12], ['label' => 'Blocked', 'value' => 5]]]],
            ['id' => 'g-rings', 'type' => 'rings', 'title' => 'Rings growing step by step', 'sub' => 'A pipeline in stages', 'size' => 's', 'data' => ['steps' => [['label' => 'Step 1', 'value' => 12], ['label' => 'Step 2', 'value' => 40], ['label' => 'Step 3', 'value' => 24], ['label' => 'Step 4', 'value' => 141]]]],
            ['id' => 'g-hbars', 'type' => 'hbars', 'title' => 'Progress bars', 'sub' => 'Each with its own colour blend', 'size' => 's', 'data' => ['items' => [['label' => 'Rooms', 'value' => 52000], ['label' => 'Food', 'value' => 21000], ['label' => 'Bar', 'value' => 9000], ['label' => 'Laundry', 'value' => 2500]]]],
            ['id' => 'g-donut', 'type' => 'donut', 'title' => 'Ring (donut)', 'sub' => 'Shares with a number in the middle', 'size' => 's', 'data' => ['segments' => [['label' => 'Direct', 'value' => 40], ['label' => 'Online', 'value' => 30], ['label' => 'Agent', 'value' => 18], ['label' => 'Phone', 'value' => 8], ['label' => 'Walk-in', 'value' => 4]], 'center' => ['value' => 100, 'label' => 'bookings']]],
            ['id' => 'g-gauge', 'type' => 'gauge', 'title' => 'Half-circle gauge', 'sub' => 'One figure against its limit', 'size' => 's', 'data' => ['value' => 78, 'max' => 100, 'label' => 'Occupancy %']],
            ['id' => 'g-radar', 'type' => 'radar', 'title' => 'Radar', 'sub' => 'Two shapes that overlap', 'size' => 's', 'data' => ['axes' => ['Cleanliness', 'Service', 'Location', 'Value', 'Overall'], 'max' => 5, 'series' => [['name' => 'This month', 'values' => [4.6, 4.4, 4.8, 4.1, 4.5]], ['name' => 'Earlier', 'values' => [4.2, 4.0, 4.7, 3.9, 4.1]]]]],
            ['id' => 'g-barline', 'type' => 'barline', 'title' => 'Rounded bars with a smooth line', 'sub' => 'Bars and a trend', 'size' => 'l', 'data' => ['labels' => ['W1', 'W2', 'W3', 'W4', 'W5', 'W6'], 'bars' => [40, 52, 47, 60, 66, 71], 'line' => [35, 44, 50, 55, 61, 64], 'names' => ['bars' => 'Charges', 'line' => 'Payments']]],
            ['id' => 'g-mountains', 'type' => 'mountains', 'title' => 'Mountain curves', 'sub' => 'Several peaks fading out', 'size' => 'l', 'data' => ['labels' => $l, 'series' => [['name' => 'Arrivals', 'values' => [4, 6, 9, 7, 5, 8, 12, 10, 6, 5, 7, 9, 11, 8]], ['name' => 'Departures', 'values' => [3, 5, 6, 9, 7, 6, 8, 11, 9, 6, 5, 6, 8, 10]]]]],
            ['id' => 'g-months', 'type' => 'monthbars', 'title' => 'Monthly bars', 'sub' => 'January to December', 'size' => 's', 'data' => ['values' => [12, 15, 14, 18, 22, 25, 30, 28, 20, 17, 14, 19]]],
            ['id' => 'g-tabs', 'type' => 'tabs', 'title' => 'Small tabs', 'sub' => 'Tabs switch what the chart shows', 'size' => 's', 'data' => ['tabs' => [['label' => 'Bars', 'chart' => 'hbars', 'data' => ['items' => [['label' => 'Rooms', 'value' => 50], ['label' => 'Food', 'value' => 20]]]], ['label' => 'Ring', 'chart' => 'donut', 'data' => ['segments' => [['label' => 'A', 'value' => 2], ['label' => 'B', 'value' => 1]], 'center' => ['value' => 3, 'label' => 'items']]]]]],
            ['id' => 'g-funnel', 'type' => 'funnel', 'title' => 'Funnel', 'sub' => 'Each step against the largest and the step before', 'size' => 's', 'data' => ['steps' => [['label' => 'Enquiries', 'value' => 240], ['label' => 'Quotes', 'value' => 160], ['label' => 'Bookings', 'value' => 96], ['label' => 'Stays', 'value' => 81]]]],
            ['id' => 'g-waterfall', 'type' => 'waterfall', 'title' => 'Waterfall', 'sub' => 'Gains up, losses down, ending in a total', 'size' => 's', 'data' => ['items' => [['label' => 'Rooms', 'value' => 520], ['label' => 'Food', 'value' => 210], ['label' => 'Discounts', 'value' => -90], ['label' => 'Refunds', 'value' => -35]], 'total' => 'Net']],
            ['id' => 'g-bullet', 'type' => 'bullet', 'title' => 'Bars against a target', 'sub' => 'The tick is the target', 'size' => 's', 'data' => ['items' => [['label' => 'Occupancy', 'value' => 78, 'target' => 70, 'max' => 100], ['label' => 'Repeat guests', 'value' => 22, 'target' => 30, 'max' => 100], ['label' => 'Reviews 4+', 'value' => 91, 'target' => 85, 'max' => 100]]]],
            ['id' => 'g-heatmap', 'type' => 'heatmap', 'title' => 'Heat map', 'sub' => 'A stronger colour is a larger number', 'size' => 'l', 'data' => ['rows' => ['Week 1', 'Week 2', 'Week 3', 'Week 4'], 'cols' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'values' => [[52, 55, 60, 64, 80, 92, 85], [50, 58, 61, 66, 83, 95, 88], [48, 54, 59, 70, 86, 97, 90], [55, 57, 63, 68, 84, 94, 87]], 'max' => 100]],
            ['id' => 'g-table', 'type' => 'table', 'title' => 'Table with colour rules', 'sub' => 'Colour, a mark and a word go together; bars show size', 'size' => 'l', 'data' => ['columns' => [['label' => 'Day'], ['label' => 'Occupancy %', 'align' => 'end', 'good' => 70, 'bad' => 50], ['label' => 'Complaints', 'align' => 'end', 'good' => 1, 'bad' => 3, 'dir' => 'low'], ['label' => 'Charges', 'kind' => 'bar']], 'rows' => [['Mon', 62, 1, 4200], ['Tue', 74, 0, 5100], ['Wed', 48, 4, 3000], ['Thu', 81, 2, 6200]]]],
            ['id' => 'g-matrix', 'type' => 'matrix', 'title' => 'Matrix with totals', 'sub' => 'Numbers shaded by size', 'size' => 'l', 'data' => ['rowsLabel' => 'Department', 'cols' => ['Week 1', 'Week 2', 'Week 3', 'Week 4'], 'rows' => [['label' => 'Rooms', 'values' => [5200, 5400, 5100, 5900]], ['label' => 'Food', 'values' => [2100, 2000, 2300, 2500]], ['label' => 'Bar', 'values' => [900, 1100, 800, 1200]]], 'totals' => true]],
            ['id' => 'g-wheel', 'type' => 'wheel', 'title' => 'Wheel of phases', 'sub' => 'Phases or a timeline', 'size' => 's', 'data' => ['phases' => [['label' => 'Plan', 'done' => true], ['label' => 'Build', 'done' => true], ['label' => 'Test', 'done' => false], ['label' => 'Launch', 'done' => false]]]],
        ];
    }
}

/** What one dashboard request reads once (reservations, rooms, charges, payments), so many charts do not read it again. */
class DashContext
{
    public string $currency;
    public int $days = 14;
    public string $cat = '';
    public string $month = '';
    private ?array $res = null;
    private ?array $rooms = null;
    private ?array $charges = null;
    private ?array $pays = null;
    private array $chargeDay = [];
    private array $chargeDayAll = [];
    private array $payDay = [];

    public function __construct(public ChartService $svc, public User $user, public string $today)
    {
        $this->currency = app(RecordService::class)->currency();
    }

    public function day(int $offset): string
    {
        return (new DateTimeImmutable($this->today, new DateTimeZone('UTC')))->modify(($offset >= 0 ? '+' : '') . $offset . ' day')->format('Y-m-d');
    }

    public function reservations(): array
    {
        if ($this->res === null) {
            $this->res = [];
            foreach (Record::query()->where('register', 'reservations')->where('data->check_out', '>=', $this->day(-100))->get(['data']) as $r) {
                $this->res[] = (array) $r->data;
            }
        }
        return $this->res;
    }

    public function rooms(): array
    {
        if ($this->rooms === null) {
            $this->rooms = [];
            foreach (Record::query()->where('register', 'rooms')->get(['data']) as $r) {
                $this->rooms[] = (array) $r->data;
            }
        }
        return $this->rooms;
    }

    public function charges(): array
    {
        if ($this->charges === null) {
            $this->charges = [];
            foreach (Record::query()->where('register', 'folio_charges')->where('data->date', '>=', min(substr($this->today, 0, 4) . '-01-01', $this->day(-100)))->get(['data']) as $r) {
                $d = (array) $r->data;
                if (!empty($d['voided'])) {
                    continue;
                }
                $this->charges[] = $d;
                $k = (string) ($d['date'] ?? '');
                $amt = (int) ($d['amount'] ?? 0);
                $this->chargeDayAll[$k] = ($this->chargeDayAll[$k] ?? 0) + $amt;
                if ($this->cat === '' || (string) ($d['category'] ?? 'other') === $this->cat) {
                    $this->chargeDay[$k] = ($this->chargeDay[$k] ?? 0) + $amt;
                }
            }
        }
        return $this->charges;
    }

    /** Charges of a day for the charts (limited to the department chosen by a click, when one is). */
    public function chargesOn(string $d): int
    {
        $this->charges();
        return $this->chargeDay[$d] ?? 0;
    }

    /** Charges of a day, whatever filter is on (for the figure cards). */
    public function allChargesOn(string $d): int
    {
        $this->charges();
        return $this->chargeDayAll[$d] ?? 0;
    }

    /** Arrivals expected or arrived on a day. */
    public function arrivalsOn(string $d): int
    {
        $n = 0;
        foreach ($this->reservations() as $r) {
            if (($r['check_in'] ?? '') === $d && in_array($r['status'] ?? '', ['confirmed', 'checked_in', 'checked_out', 'tentative'], true)) {
                $n++;
            }
        }
        return $n;
    }

    /** Guests staying the night of a day. */
    public function guestsOn(string $d): int
    {
        $n = 0;
        foreach ($this->reservations() as $r) {
            if (in_array($r['status'] ?? '', ['checked_in', 'checked_out'], true) && ($r['check_in'] ?? '9') <= $d && ($r['check_out'] ?? '') > $d) {
                $n++;
            }
        }
        return $n;
    }

    public function paymentsOn(string $d): int
    {
        if ($this->pays === null) {
            $this->pays = [];
            foreach (Record::query()->where('register', 'payments')->where('data->date', '>=', $this->day(-40))->get(['data']) as $r) {
                $x = (array) $r->data;
                if (($x['kind'] ?? 'payment') === 'payment') {
                    $k = (string) ($x['date'] ?? '');
                    $this->payDay[$k] = ($this->payDay[$k] ?? 0) + (int) ($x['amount'] ?? 0);
                }
            }
        }
        return $this->payDay[$d] ?? 0;
    }

    public function inHouse(): array
    {
        return array_values(array_filter($this->reservations(), fn ($r) => ($r['status'] ?? '') === 'checked_in'));
    }

    /** Percent of sellable rooms with a guest on that night. */
    public function occupancyOn(string $d): float
    {
        $sellable = 0;
        foreach ($this->rooms() as $r) {
            $sellable += in_array($r['status'] ?? '', ['out_of_order', 'out_of_service'], true) ? 0 : 1;
        }
        $sellable = max(1, $sellable);
        return round(min(100, $this->guestsOn($d) / $sellable * 100), 1);
    }
}
ST_EOF, 'Chart service: six new chart types, new overview charts, gallery samples');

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
            'charts_on' => ['label' => 'Charts and graphs', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'Switches every chart, the Chart Gallery and the dashboards on or off. When off they are also blocked on the server.', 'group' => 'Charts'],
            'chart_palette' => ['label' => 'Colour theme (Ocean, Emerald, Sunset, Violet, Slate)', 'type' => 'choice', 'default' => 'ocean', 'choices' => ['ocean' => 'Ocean', 'emerald' => 'Emerald', 'sunset' => 'Sunset', 'violet' => 'Violet', 'slate' => 'Slate'], 'hint' => 'Colours the charts and the whole platform. Light or dark is set by Default theme above.', 'group' => 'Look'],
            'chart_band' => ['label' => 'Charts at the front of each section', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'A band of charts above the sub-features of every section (Rooms, Guests, Billing and so on). When off it is also blocked on the server.', 'group' => 'Charts'],
            'chart_powerbi' => ['label' => 'Power BI style features', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'KPI cards with target, change and trend line, period slicers, click-to-filter, drill-down to a month and full screen. When off, the server ignores filters and sends plain figures.', 'group' => 'Charts'],
            'chart_target_occupancy' => ['label' => 'Occupancy target (percent)', 'type' => 'number', 'default' => '70', 'min' => 10, 'max' => 100, 'hint' => 'Shown as a target bar on the occupancy figure card.', 'group' => 'Charts'],
            'chart_export' => ['label' => 'Chart export (PNG, SVG, CSV)', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'The export buttons on each chart. The Print buttons stay.', 'group' => 'Charts'],
            'chart_top_n' => ['label' => 'Largest items shown in a chart (the rest become Other)', 'type' => 'number', 'default' => '8', 'min' => 3, 'max' => 20, 'group' => 'Charts'],
            'chart_max_points' => ['label' => 'Most points drawn in one chart', 'type' => 'number', 'default' => '400', 'min' => 10, 'max' => 2000, 'hint' => 'Longer lists are cut by the server.', 'group' => 'Charts'],
            'chart_t_area' => ['label' => 'Chart type: smooth area line', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_mirror' => ['label' => 'Chart type: mirrored bars', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_tubes' => ['label' => 'Chart type: tube meters', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_rings' => ['label' => 'Chart type: stacked rings', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_hbars' => ['label' => 'Chart type: progress bars', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_donut' => ['label' => 'Chart type: ring (donut)', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_gauge' => ['label' => 'Chart type: half-circle gauge', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_radar' => ['label' => 'Chart type: radar', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_barline' => ['label' => 'Chart type: bars with a line', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_mountains' => ['label' => 'Chart type: mountain curves', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_monthbars' => ['label' => 'Chart type: monthly bars', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_saved_views' => ['label' => 'Saved views (period and filters kept under a name)', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'hint' => 'A person can save the slicer and click choices of the overview under a name. They are kept in that person\'s browser. Needs Power BI style features.', 'group' => 'Charts'],
            'chart_t_funnel' => ['label' => 'Chart type: funnel', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_waterfall' => ['label' => 'Chart type: waterfall', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_bullet' => ['label' => 'Chart type: bars against a target', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_heatmap' => ['label' => 'Chart type: heat map', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_table' => ['label' => 'Chart type: table with colour rules', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_matrix' => ['label' => 'Chart type: matrix with totals', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
            'chart_t_tabs' => ['label' => 'Chart type: tabs and the phase wheel', 'type' => 'choice', 'default' => 'on', 'choices' => $yes, 'group' => 'Charts'],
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
ST_EOF, 'Settings list: a switch for each new chart type and for saved views (group Charts)');

    dah_put('public/sw.js', <<<'ST_EOF'
/* Dahiinn service worker (sub-phase 1.4). Keeps only the page frame: styles, scripts, icon and the offline page.
   Pages with hotel data are never stored here. */
var VERSION = 'dahiinn-shell-v8.9';
var SHELL = ['/offline', '/css/dahiinn.css', '/css/dahiinn-engine.css', '/js/dahiinn.js', '/js/dahiinn-engine.js', '/js/dahiinn-offline.js', '/css/dahiinn-mobile.css', '/js/dahiinn-mobile.js', '/icons/dahiinn-192.png', '/icons/dahiinn-512.png', '/icons/apple-touch-icon.png', '/manifest.webmanifest', '/icons/dahiinn.svg'];

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(VERSION).then(function (cache) {
        return Promise.all(SHELL.map(function (url) { return cache.add(url).catch(function () {}); }));
    }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (k) { return k !== VERSION; }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('message', function (event) {
    if (event.data && event.data.type === 'clear-caches') {
        event.waitUntil(caches.keys().then(function (keys) { return Promise.all(keys.map(function (k) { return caches.delete(k); })); }));
    }
});

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') { return; }
    var url = new URL(req.url);
    if (url.origin !== self.location.origin) { return; }

    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(function () { return caches.match('/offline'); }));
        return;
    }
    if (/\.(css|js|svg|png|ico|webmanifest)$/.test(url.pathname) && url.pathname !== '/sw.js') {
        event.respondWith(caches.match(req).then(function (hit) {
            var net = fetch(req).then(function (res) {
                if (res && res.ok) { var copy = res.clone(); caches.open(VERSION).then(function (c) { c.put(req, copy); }); }
                return res;
            }).catch(function () { return hit; });
            return hit || net;
        }));
    }
});
ST_EOF, 'Service worker: new cache version so the phone gets the new files');

    dah_ok('5 code files written.');
}

/* ===================== END OF PART 1 of 3 - continue with part 2 ===================== */
/* ====================================================================== */
/* PART 2 of 3 - pages, routes, catalogue (Dahiinn P8.S8) */
/* ====================================================================== */

function dah_files_views(): void
{
    dah_ok('0 pages written.');
}

function dah_files_patched(): void
{
    dah_ok('0 files updated (copies of the old ones are kept).');
}

/* ===================== END OF PART 2 of 3 - continue with part 3 ===================== */
/* ====================================================================== */
/* PART 3 of 3 - self-test, main flow, final report (Dahiinn P8.S8) */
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
                $this->groupHousekeeping();
                $this->groupInventory();
                $this->groupPurchasing();
                $this->groupKitchen();
                $this->groupWrapUp();
                $this->groupBanquets();
                $this->groupAccounting();
                $this->groupFinance();
                $this->groupBooks();
                $this->groupHr();
                $this->groupHrPeople();
                $this->groupTransport();
                $this->groupMaintenance();
                $this->groupSecurity();
                $this->groupMarketing();
                $this->groupMessages();
                $this->groupNetwork();
                $this->groupSubscription();
                $this->groupChannel();
                $this->groupRevenue();
                $this->groupStandardsSpa();
                $this->groupReports();
                $this->groupChainWide();
                $this->groupMobile();
                $this->groupDemoHotel();
                $this->groupDemoExtras();
                $this->groupCharts();
                $this->groupChartBands();
                $this->groupTabsAndPrint();
                $this->groupDocumentPrint();
                $this->groupPowerBi();
                $this->groupMoreCharts();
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
        $this->page('a built sub-feature tile opens its screen', '/m/chain/regions_clusters', 'chainA.owner', [302], [], [], '/r/region_clusters');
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
            foreach (['/m/chain', '/m/front_desk', '/chain/dashboard'] as $uri) {
                [, $arr] = $this->http($uri, 'chainA.owner');
                if (strpos($arr, 'class="active"') !== false) {
                    return true;
                }
            }
            return 'the open page is not highlighted in the left menu';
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
            $count = function () {
                $this->ctx()->reset();
                $this->actAs('palminn.owner');
                app(RecordService::class)->flushCache();
                return Record::query()->whereIn('register', ['room_types', 'rooms', 'rate_plans', 'seasons'])->count();
            };
            $before = $count();   // the other hotel may already hold its own records: only a CHANGE would be a leak
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $after = $count();
            return $after === $before ? true : 'the other hotel saw ' . $before . ' records before and ' . $after . ' after the first hotel added its rooms';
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

    private function hk(): \App\Services\HousekeepingService
    {
        return app(\App\Services\HousekeepingService::class);
    }

    private function roomRec(string $number): Record
    {
        return Record::query()->where('register', 'rooms')->findOrFail($this->roomId($number));
    }

    private function groupHousekeeping(): void
    {
        $this->group('32. Housekeeping & Laundry: room status, tasks, inspections, lost and found, minibar, laundry and linen (sub-phase 3.1)');

        $this->t('the seven Housekeeping features have real screens; the minibar log refuses form input', function () {
            foreach (['room_status_board', 'task_assignment', 'inspections', 'lost_found', 'minibar', 'laundry', 'linen_stock'] as $k) {
                if (!isset(Modules::BUILT['housekeeping.' . $k])) {
                    return 'housekeeping.' . $k . ' is not wired';
                }
            }
            if (empty(Registers::all()['minibar_log']['internal'])) {
                return 'minibar_log must be internal';
            }
            $m = $this->caught(fn () => app(RecordService::class)->validate(Registers::get('minibar_log'), [], true));
            return $m === null ? 'minibar_log accepted a typed record' : true;
        });

        $this->t('room status: same status refused, inspected only from clean, out of order needs a reason and an empty room, and returns as dirty', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $hk = $this->hk();
            $r101 = $this->roomRec('101');
            $m = $this->mustSay($this->caught(fn () => $hk->setStatus($r101, 'clean', null, $u)), 'already');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $hk->setStatus($this->roomRec('102'), 'inspected', null, $u)), 'only a clean room');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $hk->setStatus($r101, 'out_of_order', '', $u)), 'reason');
            if ($m !== true) {
                return $m;
            }
            $hk->setStatus($r101, 'inspected', null, $u);
            $hk->setStatus($this->roomRec('101'), 'out_of_service', 'Painting', $u);
            if (($this->roomRec('101')->data['status'] ?? '') !== 'out_of_service') {
                return 'the room is not out of service';
            }
            $m = $this->mustSay($this->caught(fn () => $hk->setStatus($this->roomRec('101'), 'clean', null, $u)), 'dirty');
            if ($m !== true) {
                return $m;
            }
            $hk->setStatus($this->roomRec('101'), 'dirty', null, $u);
            return ($this->roomRec('101')->data['status'] ?? '') === 'dirty' ? true : 'the room did not come back as dirty';
        }));

        $this->t('a room with a guest cannot be put out of order', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->inHouse($u, $f);
            return $this->mustSay($this->caught(fn () => $this->hk()->setStatus($this->roomRec('101'), 'out_of_order', 'Leak', $u)), 'guest is in room');
        }));

        $this->t('the board counts the rooms by status and shows the guest', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->inHouse($u, $f, ['guest_name' => 'Board Bob']);
            $b = $this->hk()->board();
            $c = $b['counts'];
            if ($c['clean'] !== 1 || $c['dirty'] !== 1 || $c['out_of_order'] !== 1) {
                return 'counts: ' . json_encode($c);
            }
            $row = collect($b['rows'])->firstWhere('number', '101');
            if (!$row || !$row['occupied'] || $row['guest'] !== 'Board Bob') {
                return 'room 101 row: ' . json_encode($row);
            }
            return count($this->hk()->board('dirty')['rows']) === 1 ? true : 'the filter does not work';
        }));

        $this->t('an out-of-order room reduces what can be sold; back as dirty it counts again', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $svc = app(RecordService::class);
            $svc->flushCache();
            $before = $this->avail($f['type'])['2030-05-10']['sellable'];
            $this->hk()->setStatus($this->roomRec('102'), 'out_of_order', 'Broken AC', $u);
            $svc->flushCache();
            $mid = $this->avail($f['type'])['2030-05-10']['sellable'];
            $this->hk()->setStatus($this->roomRec('102'), 'dirty', null, $u);
            $svc->flushCache();
            $after = $this->avail($f['type'])['2030-05-10']['sellable'];
            return ($mid === $before - 1 && $after === $before) ? true : 'sellable: ' . $before . ' / ' . $mid . ' / ' . $after;
        }));

        $this->t('tasks: one cleaning task per dirty room (not twice); start, then finish makes the room clean', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $hk = $this->hk();
            if ($hk->generateTasks($u) !== 1 || $hk->generateTasks($u) !== 0) {
                return 'tasks were not made exactly once for the dirty room';
            }
            $t = Record::query()->where('register', 'hk_tasks')->first();
            if (!$t || ($t->data['status'] ?? '') !== 'open') {
                return 'the task is not open';
            }
            $hk->taskStart($t->refresh());
            $m = $this->mustSay($this->caught(fn () => $hk->taskStart($t->refresh())), 'open task');
            if ($m !== true) {
                return $m;
            }
            $hk->taskDone($t->refresh(), $u);
            if (($this->roomRec('102')->data['status'] ?? '') !== 'clean') {
                return 'the room is not clean after the task';
            }
            $m = $this->mustSay($this->caught(fn () => $hk->taskCancel($t->refresh())), 'cannot be cancelled');
            return $m;
        }));

        $this->t('a task made by hand starts open; a cancelled task does not clean the room', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $t = $this->mk('hk_tasks', ['room' => $this->roomId('102'), 'task_type' => 'cleaning', 'priority' => 'normal', 'assigned_to' => 'Mary'], $u);
            if (($t->refresh()->data['status'] ?? '') !== 'open') {
                return 'a new task is not open';
            }
            $this->hk()->taskCancel($t);
            return ($this->roomRec('102')->data['status'] ?? '') === 'dirty' ? true : 'a cancelled task cleaned the room';
        }));

        $this->t('inspection: only a clean room; a pass marks it inspected; a fail needs notes, makes it dirty and opens a high-priority task', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $m = $this->mustSay($this->caught(fn () => $this->mk('inspections', ['room' => $this->roomId('102'), 'date' => '2030-05-10', 'result' => 'pass'], $u)), 'Clean the room first');
            if ($m !== true) {
                return $m;
            }
            $this->mk('inspections', ['room' => $this->roomId('101'), 'date' => '2030-05-10', 'result' => 'pass', 'cleanliness' => '5'], $u);
            if (($this->roomRec('101')->data['status'] ?? '') !== 'inspected') {
                return 'the room is not inspected after a pass';
            }
            $m = $this->mustSay($this->caught(fn () => $this->mk('inspections', ['room' => $this->roomId('101'), 'date' => '2030-05-10', 'result' => 'fail'], $u)), 'notes');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->mk('inspections', ['room' => $this->roomId('101'), 'date' => '2030-05-10', 'result' => 'pass', 'cleanliness' => '9'], $u)), 'between');
            if ($m !== true) {
                return $m;
            }
            $this->mk('inspections', ['room' => $this->roomId('101'), 'date' => '2030-05-10', 'result' => 'fail', 'notes' => 'Hair in the bath'], $u);
            $task = Record::query()->where('register', 'hk_tasks')->where('data->room', $this->roomId('101'))->first();
            if (($this->roomRec('101')->data['status'] ?? '') !== 'dirty' || !$task || ($task->data['priority'] ?? '') !== 'high') {
                return 'a failed inspection did not make the room dirty with a high-priority task';
            }
            return true;
        }));

        $this->t('lost and found: "claimed" needs who and when; a stored item needs neither', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $base = ['item' => 'Black umbrella', 'found_on' => '2030-05-10', 'status' => 'stored'];
            $this->mk('lost_found', $base, $u);
            $m = $this->mustSay($this->caught(fn () => $this->mk('lost_found', ['status' => 'claimed'] + $base, $u)), 'who took');
            if ($m !== true) {
                return $m;
            }
            $this->mk('lost_found', ['status' => 'claimed', 'claimed_by' => 'Mr Ali', 'claimed_on' => '2030-05-11'] + $base, $u);
            return true;
        }));

        $this->t('minibar: charged to the folio of the guest in the room (window A); an empty room and quantity 0 are refused; the log keeps it', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f);
            $item = $this->mk('minibar_items', ['name' => 'Cola', 'price' => '3.50', 'active' => '1'], $u);
            $hk = $this->hk();
            $m = $this->mustSay($this->caught(fn () => $hk->postMinibar($this->roomRec('102'), $item, 1, $u)), 'No guest');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $hk->postMinibar($this->roomRec('101'), $item, 0, $u)), 'between 1 and 50');
            if ($m !== true) {
                return $m;
            }
            $hk->postMinibar($this->roomRec('101'), $item, 2, $u);
            $cs = $this->bill()->charges($folio->refresh());
            if (count($cs) !== 1 || (int) $cs[0]->data['amount'] !== $this->cents('7.00') || ($cs[0]->data['category'] ?? '') !== 'minibar' || ($cs[0]->data['window'] ?? 'A') !== 'A') {
                return 'charges: ' . json_encode(array_map(fn ($c) => $c->data, $cs));
            }
            return Record::query()->where('register', 'minibar_log')->count() === 1 ? true : 'the minibar log has no entry';
        }));

        $this->t('minibar: an item name is unique (any letter case)', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $this->mk('minibar_items', ['name' => 'Water', 'price' => '1.00', 'active' => '1'], $u);
            return $this->caught(fn () => $this->mk('minibar_items', ['name' => 'water', 'price' => '1.00', 'active' => '1'], $u)) === null ? 'a duplicate item name was accepted' : true;
        }));

        $this->t('laundry: a guest order needs a room; a house order is never charged; the order moves one step at a time', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $base = ['date' => '2030-05-10', 'description' => '2 shirts', 'pieces' => '2'];
            $m = $this->mustSay($this->caught(fn () => $this->mk('laundry_orders', ['kind' => 'guest'] + $base, $u)), 'room');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->mk('laundry_orders', ['kind' => 'house', 'amount' => '5.00'] + $base, $u)), 'not charged');
            if ($m !== true) {
                return $m;
            }
            $o = $this->mk('laundry_orders', ['kind' => 'house'] + $base, $u);
            if (($o->refresh()->data['status'] ?? '') !== 'received') {
                return 'a new order is not "received"';
            }
            foreach (['in_process', 'ready', 'delivered'] as $want) {
                $this->hk()->laundryAdvance($o->refresh(), $u);
                if (($o->refresh()->data['status'] ?? '') !== $want) {
                    return 'expected ' . $want;
                }
            }
            return $this->mustSay($this->caught(fn () => $this->hk()->laundryAdvance($o->refresh(), $u)), 'already delivered');
        }));

        $this->t('laundry: a delivered guest order is charged to the folio once', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f);
            $o = $this->mk('laundry_orders', ['kind' => 'guest', 'room' => $this->roomId('101'), 'date' => '2030-05-10', 'description' => 'Suit', 'pieces' => '1', 'amount' => '12.00'], $u);
            for ($i = 0; $i < 3; $i++) {
                $this->hk()->laundryAdvance($o->refresh(), $u);
            }
            $cs = $this->bill()->charges($folio->refresh());
            if (count($cs) !== 1 || (int) $cs[0]->data['amount'] !== $this->cents('12.00') || ($cs[0]->data['category'] ?? '') !== 'laundry' || empty($o->refresh()->data['charged'])) {
                return 'charges: ' . json_encode(array_map(fn ($c) => $c->data, $cs));
            }
            return true;
        }));

        $this->t('linen stock: numbers cannot be negative, the item is unique, and items below par are counted', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $m = $this->caught(fn () => $this->mk('linen_stock', ['item' => 'Towels', 'par_level' => '50', 'in_stock' => '-1'], $u));
            if ($m === null) {
                return 'a negative stock was accepted';
            }
            $this->mk('linen_stock', ['item' => 'Towels', 'par_level' => '50', 'in_stock' => '20'], $u);
            $this->mk('linen_stock', ['item' => 'Sheets', 'par_level' => '30', 'in_stock' => '40'], $u);
            if ($this->caught(fn () => $this->mk('linen_stock', ['item' => 'towels', 'par_level' => '5', 'in_stock' => '5'], $u)) === null) {
                return 'a duplicate item was accepted';
            }
            return $this->hk()->belowPar() === 1 ? true : 'below par: ' . $this->hk()->belowPar();
        }));

        $this->t('permissions: the housekeeper may view, add and edit but not approve; the general manager approves', function () {
            PermissionService::flush();
            $perm = app(PermissionService::class);
            $hk = $this->user('isb.housekeeper');
            foreach (['view', 'add', 'edit'] as $a) {
                if ($perm->level($hk, 'mod_housekeeping', $a) === 'none') {
                    return 'the housekeeper lacks ' . $a;
                }
            }
            if ($perm->level($hk, 'mod_housekeeping', 'approve') !== 'none') {
                return 'the housekeeper must not approve';
            }
            return $perm->level($this->user('isb.gm'), 'mod_housekeeping', 'approve') !== 'none' ? true : 'the general manager must approve';
        });
    }

    private function stk(): \App\Services\StockService
    {
        return app(\App\Services\StockService::class);
    }

    /** Two stores (Main, Kitchen) and two items: Rice (no batches, reorder at 10) and Milk (batches, reorder at 5). */
    private function stockFixture(User $u): array
    {
        $main = $this->mk('inv_stores', ['name' => 'Main store', 'kind' => 'main', 'active' => '1'], $u);
        $kit = $this->mk('inv_stores', ['name' => 'Kitchen', 'kind' => 'kitchen', 'active' => '1'], $u);
        $rice = $this->mk('inv_items', ['code' => 'R1', 'name' => 'Rice', 'unit' => 'kg', 'reorder_level' => '10', 'reorder_qty' => '50', 'cost' => '2.00', 'active' => '1'], $u);
        $milk = $this->mk('inv_items', ['code' => 'M1', 'name' => 'Milk', 'unit' => 'l', 'reorder_level' => '5', 'track_batches' => '1', 'active' => '1'], $u);
        return [$main->refresh(), $kit->refresh(), $rice->refresh(), $milk->refresh()];
    }

    private function day(User $u, int $plus): string
    {
        return date('Y-m-d', strtotime($this->fd()->today($u) . ' ' . ($plus >= 0 ? '+' : '') . $plus . ' day'));
    }

    private function groupInventory(): void
    {
        $this->group('34. Inventory & Stores: items, stores, balances, receive, issue, transfer, adjustments, stock count, batches and alerts (sub-phase 3.2)');

        $this->t('the ten Inventory features have real screens; the ledger is hidden and the count list refuses form input', function () {
            foreach (['items', 'stores', 'stock_balance', 'receive', 'issue', 'transfer', 'stock_count', 'adjustments', 'batches_expiry', 'reorder_alerts'] as $k) {
                if (!isset(Modules::BUILT['inventory.' . $k])) {
                    return 'inventory.' . $k . ' is not wired';
                }
            }
            if (empty(Registers::all()['stock_moves']['internal'])) {
                return 'stock_moves must be internal';
            }
            $m = $this->caught(fn () => app(RecordService::class)->validate(Registers::get('stock_counts'), [], true));
            return $m === null ? 'stock_counts accepted a typed record' : true;
        });

        $this->t('receive: the stock grows, the cost becomes the last cost, quantity 0 and a huge quantity are refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, $kit, $rice] = $this->stockFixture($u);
            $s = $this->stk();
            $s->receive($rice, $main, 40, $this->cents('2.50'), null, null, 'Delivery 7', $u);
            if ($s->onHand($rice->refresh()) !== 40 || (int) ($rice->refresh()->data['cost'] ?? 0) !== $this->cents('2.50')) {
                return 'stock ' . $s->onHand($rice) . ', cost ' . ($rice->data['cost'] ?? '?');
            }
            $m = $this->mustSay($this->caught(fn () => $s->receive($rice, $main, 0, 0, null, null, null, $u)), 'whole number');
            if ($m !== true) {
                return $m;
            }
            return $this->mustSay($this->caught(fn () => $s->receive($rice, $main, 1000001, 0, null, null, null, $u)), 'whole number');
        }));

        $this->t('receive: an item with batches needs a batch and an expiry date after today', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, , , $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $m = $this->mustSay($this->caught(fn () => $s->receive($milk, $main, 10, 0, '', null, null, $u)), 'tracks batches');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->receive($milk, $main, 10, 0, 'B1', $this->day($u, 0), null, $u)), 'after today');
            if ($m !== true) {
                return $m;
            }
            $s->receive($milk, $main, 10, 0, 'B1', $this->day($u, 20), null, $u);
            return $s->onHand($milk) === 10 ? true : 'stock is ' . $s->onHand($milk);
        }));

        $this->t('issue: a reason is needed, stock cannot go below zero, the store stock goes down', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, $kit, $rice] = $this->stockFixture($u);
            $s = $this->stk();
            $s->receive($rice, $main, 5, 0, null, null, null, $u);
            $m = $this->mustSay($this->caught(fn () => $s->issue($rice, $main, 1, '', $u)), 'who or what');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->issue($rice, $main, 6, 'Kitchen', $u)), 'Only 5');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->issue($rice, $kit, 1, 'Kitchen', $u)), 'Only 0');
            if ($m !== true) {
                return $m;
            }
            $s->issue($rice, $main, 2, 'Kitchen lunch', $u);
            return $s->onHand($rice, $main) === 3 ? true : 'stock is ' . $s->onHand($rice, $main);
        }));

        $this->t('first expiry, first out: an issue empties the batch that expires first and leaves the rest', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, , , $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $s->receive($milk, $main, 10, 0, 'LATE', $this->day($u, 60), null, $u);
            $s->receive($milk, $main, 6, 0, 'EARLY', $this->day($u, 10), null, $u);
            $s->issue($milk, $main, 8, 'Breakfast', $u);
            $left = [];
            foreach ($s->batches($milk, $main) as $b) {
                $left[$b['batch']] = $b['qty'];
            }
            return $left === ['LATE' => 8] ? true : 'batches left: ' . json_encode($left);
        }));

        $this->t('expired stock cannot be issued or transferred; an adjustment writes it off', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, $kit, , $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $s->adjust($milk, $main, 4, 'Found old milk', 'OLD', $this->day($u, -3), $u);
            $m = $this->mustSay($this->caught(fn () => $s->issue($milk, $main, 1, 'Bar', $u)), 'expired');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->transfer($milk, $main, $kit, 1, null, $u)), 'expired');
            if ($m !== true) {
                return $m;
            }
            $s->adjust($milk, $main, -4, 'Expired: thrown away', null, null, $u);
            return $s->onHand($milk) === 0 ? true : 'the expired stock is still there: ' . $s->onHand($milk);
        }));

        $this->t('transfer: the total stays the same, two different stores are needed, the batch travels with the goods', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, $kit, $rice, $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $s->receive($rice, $main, 20, 0, null, null, null, $u);
            $s->receive($milk, $main, 9, 0, 'B7', $this->day($u, 15), null, $u);
            $m = $this->mustSay($this->caught(fn () => $s->transfer($rice, $main, $main, 1, null, $u)), 'different stores');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->transfer($rice, $main, $kit, 21, null, $u)), 'Only 20');
            if ($m !== true) {
                return $m;
            }
            $s->transfer($rice, $main, $kit, 5, 'Kitchen needs it', $u);
            $s->transfer($milk, $main, $kit, 4, null, $u);
            $b = $s->batches($milk, $kit);
            if ($s->onHand($rice, $main) !== 15 || $s->onHand($rice, $kit) !== 5 || $s->onHand($rice) !== 20) {
                return 'rice: ' . $s->onHand($rice, $main) . ' / ' . $s->onHand($rice, $kit);
            }
            return (count($b) === 1 && $b[0]['batch'] === 'B7' && $b[0]['qty'] === 4 && $s->onHand($milk) === 9) ? true : 'milk batches in the kitchen: ' . json_encode($b);
        }));

        $this->t('adjustment: a reason is needed, 0 is refused, a minus cannot go below zero, a plus on a batch item needs a batch', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, , $rice, $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $m = $this->mustSay($this->caught(fn () => $s->adjust($rice, $main, 3, '', null, null, $u)), 'reason');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->adjust($rice, $main, 0, 'x', null, null, $u)), 'other than 0');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->adjust($rice, $main, -1, 'Spilled', null, null, $u)), 'Only 0');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->adjust($milk, $main, 2, 'Found', null, null, $u)), 'tracks batches');
            if ($m !== true) {
                return $m;
            }
            $s->adjust($rice, $main, 7, 'Opening stock', null, null, $u);
            return $s->onHand($rice) === 7 ? true : 'stock is ' . $s->onHand($rice);
        }));

        $this->t('stock count: only counted items are compared, differences become movements, a count record is kept, bad numbers are refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, , $rice, $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $s->receive($rice, $main, 30, 0, null, null, null, $u);
            $s->receive($milk, $main, 10, 0, 'C1', $this->day($u, 30), null, $u);
            $m = $this->mustSay($this->caught(fn () => $s->postCount($main, [], null, $u)), 'at least one');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $s->postCount($main, [(string) $rice->id => '-2'], null, $u)), 'whole number');
            if ($m !== true) {
                return $m;
            }
            $res = $s->postCount($main, [(string) $rice->id => '27', (string) $milk->id => '10'], 'Month end', $u);
            if ($res['lines'] !== 2 || $res['variances'] !== 1 || $res['net'] !== -3 || $s->onHand($rice) !== 27 || $s->onHand($milk) !== 10) {
                return 'result ' . json_encode([$res['lines'], $res['variances'], $res['net']]) . ', rice ' . $s->onHand($rice);
            }
            $s->postCount($main, [(string) $milk->id => '12'], null, $u);
            $b = $s->batches($milk, $main);
            return (Record::query()->where('register', 'stock_counts')->count() === 2 && $s->onHand($milk) === 12 && count($b) === 2) ? true : 'milk ' . $s->onHand($milk) . ', batches ' . json_encode($b);
        }));

        $this->t('reorder alerts: an item at or below its level is listed with a suggested order; a level of 0 is not watched', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, , $rice, $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $s->receive($rice, $main, 10, 0, null, null, null, $u);
            $s->receive($milk, $main, 6, 0, 'A', $this->day($u, 40), null, $u);
            $this->mk('inv_items', ['code' => 'X1', 'name' => 'Unwatched', 'unit' => 'pcs', 'reorder_level' => '0', 'active' => '1'], $u);
            $a = collect($s->alerts());
            $r = $a->first(fn ($x) => $x['item']->id === $rice->id);
            if ($a->count() !== 1 || !$r || $r['suggest'] !== 50 || $r['on_hand'] !== 10) {
                return 'alerts: ' . json_encode($a->map(fn ($x) => [$x['item']->title, $x['on_hand'], $x['suggest']])->all());
            }
            $s->issue($milk, $main, 2, 'Bar', $u);
            return collect($s->alerts())->count() === 2 ? true : 'the milk at 4 (level 5) is not listed';
        }));

        $this->t('expiry list: batches that are expired or expire within 30 days', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, , , $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $s->receive($milk, $main, 3, 0, 'SOON', $this->day($u, 10), null, $u);
            $s->receive($milk, $main, 3, 0, 'FAR', $this->day($u, 90), null, $u);
            $e = $s->expiring(30, $u);
            return (count($e) === 1 && $e[0]['batch'] === 'SOON') ? true : 'expiring: ' . json_encode($e);
        }));

        $this->t('an item code and a store name are unique; the item and the store must belong to the same hotel', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->stockFixture($u);
            if ($this->caught(fn () => $this->mk('inv_items', ['code' => 'r1', 'name' => 'Other', 'unit' => 'kg', 'active' => '1'], $u)) === null) {
                return 'a duplicate item code was accepted';
            }
            if ($this->caught(fn () => $this->mk('inv_stores', ['name' => 'main store', 'kind' => 'main', 'active' => '1'], $u)) === null) {
                return 'a duplicate store name was accepted';
            }
            return true;
        }));

        $this->t('isolation: another hotel sees none of the items, stores, movements or counts of this hotel', fn () => $this->rolled(function () {
            $count = function () {
                $this->ctx()->reset();
                $this->actAs('palminn.owner');
                app(RecordService::class)->flushCache();
                return Record::query()->whereIn('register', ['inv_items', 'inv_stores', 'stock_moves', 'stock_counts'])->count();
            };
            $before = $count();
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, , $rice] = $this->stockFixture($u);
            $this->stk()->receive($rice, $main, 5, 0, null, null, null, $u);
            $after = $count();
            return $after === $before ? true : 'the other hotel saw ' . $before . ' records before and ' . $after . ' after';
        }));

        $this->t('permissions: the storekeeper may view, add and edit but not approve; the housekeeper has no access; the general manager approves', function () {
            foreach (['view', 'add', 'edit'] as $a) {
                if (!\App\Support\PermissionDefaults::allows('storekeeper', 'mod_inventory', $a)) {
                    return 'the storekeeper lacks ' . $a;
                }
            }
            if (\App\Support\PermissionDefaults::allows('storekeeper', 'mod_inventory', 'approve')) {
                return 'the storekeeper must not approve';
            }
            PermissionService::flush();
            $perm = app(PermissionService::class);
            if ($perm->level($this->user('isb.housekeeper'), 'mod_inventory', 'view') !== 'none') {
                return 'the housekeeper can see inventory';
            }
            return $perm->level($this->user('isb.gm'), 'mod_inventory', 'approve') !== 'none' ? true : 'the general manager must approve';
        });
    }

    private function pur(): \App\Services\PurchasingService
    {
        return app(\App\Services\PurchasingService::class);
    }

    /** Fixture: Fresh Foods (14 days terms), stores Main and Kitchen, items Rice (cost 2.00) and Milk (batches). */
    private function buyFixture(User $u): array
    {
        [$main, $kit, $rice, $milk] = $this->stockFixture($u);
        $sup = $this->mk('suppliers', ['name' => 'Fresh Foods', 'payment_terms_days' => '14', 'active' => '1'], $u);
        return [$sup->refresh(), $main, $kit, $rice, $milk];
    }

    /** An approved order for Fresh Foods with 100 Rice at 2.50 (and 20 Milk at 1.00 when $withMilk). */
    private function approvedOrder(User $u, Record $sup, Record $main, Record $rice, ?Record $milk = null): Record
    {
        $po = $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 0), 'expected_date' => $this->day($u, 5)], $u)->refresh();
        $p = $this->pur();
        $p->addLine($po, $rice, 100, $this->cents('2.50'), $u);
        if ($milk) {
            $p->addLine($po->refresh(), $milk, 20, $this->cents('1.00'), $u);
        }
        $p->submit($po->refresh());
        $p->approve($po->refresh(), $u);
        return $po->refresh();
    }

    private function lineOf(Record $po, Record $item): Record
    {
        foreach ($this->pur()->lines($po) as $l) {
            if ((string) $l->data['item'] === (string) $item->id) {
                return $l;
            }
        }
        throw new \RuntimeException('no line for ' . $item->title);
    }

    private function groupPurchasing(): void
    {
        $this->group('36. Purchasing & Suppliers: suppliers, requests, orders, approvals, goods receipt into stock, bills, payments and the supplier portal (sub-phase 3.3)');

        $this->t('the eight Purchasing features have real screens; order lines, receipts and payments refuse form input', function () {
            foreach (['suppliers', 'purchase_requests', 'purchase_orders', 'approvals', 'goods_receipt', 'supplier_bills', 'supplier_payments', 'supplier_portal'] as $k) {
                if (!isset(Modules::BUILT['purchasing.' . $k])) {
                    return 'purchasing.' . $k . ' is not wired';
                }
            }
            if (empty(Registers::all()['po_lines']['internal'])) {
                return 'po_lines must be internal';
            }
            foreach (['po_lines', 'goods_receipts', 'supplier_payments'] as $reg) {
                if ($this->caught(fn () => app(RecordService::class)->validate(Registers::get($reg), [], true)) === null) {
                    return $reg . ' accepted a typed record';
                }
            }
            return true;
        });

        $this->t('supplier: the name is unique and the payment terms are 0 to 365 days', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->mk('suppliers', ['name' => 'Fresh Foods', 'payment_terms_days' => '14', 'active' => '1'], $u);
            if ($this->caught(fn () => $this->mk('suppliers', ['name' => 'fresh foods', 'active' => '1'], $u)) === null) {
                return 'a duplicate supplier name was accepted';
            }
            return $this->caught(fn () => $this->mk('suppliers', ['name' => 'Slow Pay', 'payment_terms_days' => '400', 'active' => '1'], $u)) === null ? 'terms of 400 days were accepted' : true;
        }));

        $this->t('request: numbered, open, decided once (a rejection needs a reason), then a draft order is made from an approved one', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $p = $this->pur();
            $pr = $this->mk('purchase_requests', ['item' => $rice->id, 'quantity' => '30', 'store' => $main->id, 'reason' => 'Low stock'], $u)->refresh();
            if (($pr->data['number'] ?? '') !== 'PR000001' || ($pr->data['status'] ?? '') !== 'open' || empty($pr->data['requested_by'])) {
                return 'request: ' . json_encode($pr->data);
            }
            $m = $this->mustSay($this->caught(fn () => $p->decideRequest($pr, false, '', $u)), 'reason');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $p->requestToOrder($pr, $sup, $u)), 'approved request');
            if ($m !== true) {
                return $m;
            }
            $p->decideRequest($pr->refresh(), true, null, $u);
            $m = $this->mustSay($this->caught(fn () => $p->decideRequest($pr->refresh(), true, null, $u)), 'open request');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $p->checkRequest(['item' => $rice->id], $pr->refresh())), 'open request');
            if ($m !== true) {
                return $m;
            }
            $po = $p->requestToOrder($pr->refresh(), $sup, $u);
            $lines = $p->lines($po);
            if (($pr->refresh()->data['status'] ?? '') !== 'ordered' || ($po->data['status'] ?? '') !== 'draft' || count($lines) !== 1 || (int) $lines[0]->data['quantity'] !== 30 || (int) $po->refresh()->data['total'] !== 30 * (int) $rice->data['cost']) {
                return 'order from request: ' . json_encode([$pr->data['status'] ?? '', $po->data, count($lines)]);
            }
            $p->cancel($po->refresh());
            return (($pr->refresh()->data['status'] ?? '') === 'approved' && empty($pr->data['po'])) ? true : 'cancelling the order did not reopen the request';
        }));

        $this->t('order: numbered draft; lines add up; no duplicate item or empty quantity; submit needs lines; a submitted order is fixed', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice, $milk] = $this->buyFixture($u);
            $p = $this->pur();
            $po = $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u)->refresh();
            if (($po->data['number'] ?? '') !== 'PO000001' || ($po->data['status'] ?? '') !== 'draft') {
                return 'order: ' . json_encode($po->data);
            }
            $m = $this->mustSay($this->caught(fn () => $p->submit($po)), 'at least one line');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $p->addLine($po, $rice, 0, 100, $u)), 'whole number');
            if ($m !== true) {
                return $m;
            }
            $p->addLine($po, $rice, 10, $this->cents('2.50'), $u);
            $p->addLine($po->refresh(), $milk, 4, $this->cents('1.25'), $u);
            $m = $this->mustSay($this->caught(fn () => $p->addLine($po->refresh(), $rice, 1, 100, $u)), 'already on this order');
            if ($m !== true) {
                return $m;
            }
            if ((int) $po->refresh()->data['total'] !== $this->cents('30.00')) {
                return 'total is ' . $po->data['total'];
            }
            $p->submit($po->refresh());
            $m = $this->mustSay($this->caught(fn () => $p->addLine($po->refresh(), $rice, 1, 100, $u)), 'draft');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $p->checkOrder(['supplier' => $sup->id, 'store' => $main->id], $po->refresh())), 'Only a draft');
            if ($m !== true) {
                return $m;
            }
            $p->sendBack($po->refresh());
            $p->removeLine($this->lineOf($po->refresh(), $rice));
            return (($po->refresh()->data['status'] ?? '') === 'draft' && (int) $po->data['total'] === $this->cents('5.00')) ? true : 'after send back and remove: ' . json_encode($po->data);
        }));

        $this->t('order: an inactive supplier and a delivery date before the order date are refused; only a submitted order is approved', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $off = $this->mk('suppliers', ['name' => 'Closed Ltd', 'active' => '0'], $u);
            $m = $this->caught(fn () => $this->mk('purchase_orders', ['supplier' => $off->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u));
            if ($m === null) {
                return 'an inactive supplier was accepted';
            }
            if ($this->caught(fn () => $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 5), 'expected_date' => $this->day($u, 1)], $u)) === null) {
                return 'an expected date before the order date was accepted';
            }
            $po = $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u)->refresh();
            return $this->mustSay($this->caught(fn () => $this->pur()->approve($po, $u)), 'submitted order');
        }));

        $this->t('goods receipt: only on an approved order; no more than ordered; the stock grows at the order price; partial then complete', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $p = $this->pur();
            $draft = $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u)->refresh();
            $m = $this->mustSay($this->caught(fn () => $p->receive($draft, [], [], null, $u)), 'approved order');
            if ($m !== true) {
                return $m;
            }
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $line = $this->lineOf($po, $rice);
            $m = $this->mustSay($this->caught(fn () => $p->receive($po, [(string) $line->id => '101'], [], null, $u)), 'Only 100');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $p->receive($po, [(string) $line->id => '0'], [], null, $u)), 'at least one');
            if ($m !== true) {
                return $m;
            }
            $g = $p->receive($po, [(string) $line->id => '60'], [], 'DN-1', $u);
            if (($po->refresh()->data['status'] ?? '') !== 'partial' || $this->stk()->onHand($rice) !== 60 || ($g->data['number'] ?? '') !== 'GR000001' || (int) $rice->refresh()->data['cost'] !== $this->cents('2.50')) {
                return 'after the first receipt: ' . ($po->data['status'] ?? '') . ', stock ' . $this->stk()->onHand($rice) . ', cost ' . ($rice->data['cost'] ?? '');
            }
            $p->receive($po->refresh(), [(string) $line->id => '40'], [], null, $u);
            if (($po->refresh()->data['status'] ?? '') !== 'received' || $this->stk()->onHand($rice) !== 100 || (int) $p->receivedValue($po) !== $this->cents('250.00')) {
                return 'after the second receipt: ' . ($po->data['status'] ?? '') . ', stock ' . $this->stk()->onHand($rice);
            }
            $m = $this->mustSay($this->caught(fn () => $p->receive($po->refresh(), [(string) $line->id => '1'], [], null, $u)), 'approved order');
            if ($m !== true) {
                return $m;
            }
            return Record::query()->where('register', 'goods_receipts')->count() === 2 ? true : 'two receipts were expected';
        }));

        $this->t('goods receipt: a batch item needs batch and expiry, and a refusal on one line leaves the other lines unreceived', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice, $milk] = $this->buyFixture($u);
            $p = $this->pur();
            $po = $this->approvedOrder($u, $sup, $main, $rice, $milk);
            $lr = $this->lineOf($po, $rice);
            $lm = $this->lineOf($po, $milk);
            $q = [(string) $lr->id => '10', (string) $lm->id => '5'];
            $m = $this->mustSay($this->caught(fn () => $p->receive($po, $q, [], null, $u)), 'tracks batches');
            if ($m !== true) {
                return $m;
            }
            if ($this->stk()->onHand($rice) !== 0 || (int) ($this->lineOf($po, $rice)->data['received'] ?? 0) !== 0) {
                return 'the rice was received although the milk line was refused';
            }
            $p->receive($po, $q, [(string) $lm->id => ['batch' => 'MK1', 'expiry' => $this->day($u, 12)]], null, $u);
            $b = $this->stk()->batches($milk, $main);
            return ($this->stk()->onHand($rice) === 10 && count($b) === 1 && $b[0]['batch'] === 'MK1' && $b[0]['qty'] === 5) ? true : 'stock rice ' . $this->stk()->onHand($rice) . ', batches ' . json_encode($b);
        }));

        $this->t('supplier bill: three-way match against the goods received, no duplicate bill number, due date from the terms', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $p = $this->pur();
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $line = $this->lineOf($po, $rice);
            $base = ['supplier' => $sup->id, 'po' => $po->id, 'bill_date' => $this->day($u, 0)];
            $m = $this->mustSay($this->caught(fn () => $this->mk('supplier_bills', $base + ['bill_number' => 'INV-1', 'amount' => '10.00'], $u)), 'Three-way match');
            if ($m !== true) {
                return $m;
            }
            $p->receive($po, [(string) $line->id => '40'], [], null, $u);
            $m = $this->mustSay($this->caught(fn () => $this->mk('supplier_bills', $base + ['bill_number' => 'INV-1', 'amount' => '100.01'], $u)), 'at most');
            if ($m !== true) {
                return $m;
            }
            if ($this->caught(fn () => $this->mk('supplier_bills', $base + ['bill_number' => 'INV-0', 'amount' => '0'], $u)) === null) {
                return 'a bill of 0 was accepted';
            }
            $b = $this->mk('supplier_bills', $base + ['bill_number' => 'INV-1', 'amount' => '60.00'], $u)->refresh();
            if (($b->data['status'] ?? '') !== 'unpaid' || (int) ($b->data['paid'] ?? -1) !== 0 || ($b->data['due_date'] ?? '') !== $this->day($u, 14)) {
                return 'bill: ' . json_encode($b->data);
            }
            $m = $this->mustSay($this->caught(fn () => $this->mk('supplier_bills', ['bill_number' => 'inv-1'] + $base + ['amount' => '10.00'], $u)), 'already entered');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->mk('supplier_bills', $base + ['bill_number' => 'INV-2', 'amount' => '40.01'], $u)), 'at most');
            if ($m !== true) {
                return $m;
            }
            $other = $this->mk('suppliers', ['name' => 'Other Co', 'active' => '1'], $u);
            return $this->mustSay($this->caught(fn () => $this->mk('supplier_bills', ['supplier' => $other->id, 'bill_number' => 'X-1', 'amount' => '5.00'] + $base, $u)), 'does not belong');
        }));

        $this->t('payment: not more than owed, a valid method, part paid then paid; the payables totals follow', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup] = $this->buyFixture($u);
            $p = $this->pur();
            $b = $this->mk('supplier_bills', ['supplier' => $sup->id, 'bill_number' => 'A-1', 'bill_date' => $this->day($u, -40), 'amount' => '100.00'], $u)->refresh();
            $z = $p->payables($u);
            if ($z['owed'] !== $this->cents('100.00') || $z['overdue'] !== 1) {
                return 'payables: ' . json_encode($z);
            }
            $m = $this->mustSay($this->caught(fn () => $p->pay($b, $this->cents('100.01'), 'bank', null, $u)), 'still owed');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $p->pay($b, 0, 'bank', null, $u)), 'more than zero');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $p->pay($b, 100, 'barter', null, $u)), 'how it was paid');
            if ($m !== true) {
                return $m;
            }
            $p->pay($b, $this->cents('40.00'), 'bank', 'TX1', $u);
            if (($b->refresh()->data['status'] ?? '') !== 'partial' || $p->outstanding($b) !== $this->cents('60.00')) {
                return 'after 40.00: ' . json_encode($b->data);
            }
            if ($this->caught(fn () => $p->checkBill(['supplier' => $sup->id, 'bill_number' => 'A-1', 'amount' => '30.00'], $b)) === null) {
                return 'a bill was lowered below what is already paid';
            }
            $p->pay($b->refresh(), $this->cents('60.00'), 'cash', null, $u);
            $z = $p->payables($u);
            return (($b->refresh()->data['status'] ?? '') === 'paid' && $z['owed'] === 0 && $z['overdue'] === 0 && Record::query()->where('register', 'supplier_payments')->count() === 2) ? true : 'after 100.00: ' . json_encode([$b->data, $z]);
        }));

        $this->t('supplier portal: the private link shows only that supplier\'s approved orders and its bills; a wrong, old or switched-off link shows nothing', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $other = $this->mk('suppliers', ['name' => 'Other Co', 'active' => '1'], $u)->refresh();
            $p = $this->pur();
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u);     // a draft: not shown
            $theirs = $this->mk('purchase_orders', ['supplier' => $other->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u)->refresh();
            $p->addLine($theirs, $rice, 1, 100, $u);
            $p->submit($theirs->refresh());
            $p->approve($theirs->refresh(), $u);
            $t1 = $p->portalOn($sup->refresh());
            if (strlen($t1) !== 40) {
                return 'the link code is not 40 characters';
            }
            $this->ctx()->reset();
            $d = $p->portalFor($t1);
            if (!$d || count($d['orders']) !== 1 || $d['orders'][0]['order']->id !== $po->id || $d['supplier']->id !== $sup->id) {
                return 'portal data: ' . json_encode($d ? count($d['orders']) : null);
            }
            if ($p->portalFor('short') !== null || $p->portalFor(str_repeat('a', 40)) !== null) {
                return 'a wrong link code was accepted';
            }
            $this->actAs('chainA.owner');
            $t2 = $p->portalOn($sup->refresh());
            $this->ctx()->reset();
            if ($p->portalFor($t1) !== null || $p->portalFor($t2) === null) {
                return 'the old link still works or the new one does not';
            }
            $this->actAs('chainA.owner');
            $p->portalOff($sup->refresh());
            $this->ctx()->reset();
            return $p->portalFor($t2) === null ? true : 'the link works after it was turned off';
        }));

        $this->t('supplier portal: the supplier confirms its own approved order only', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $other = $this->mk('suppliers', ['name' => 'Other Co', 'active' => '1'], $u)->refresh();
            $p = $this->pur();
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $draft = $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u)->refresh();
            $t = $p->portalOn($sup->refresh());
            $tOther = $p->portalOn($other);
            $this->ctx()->reset();
            if ($p->portalAcknowledge($t, (string) $draft->id, 'x') || $p->portalAcknowledge($tOther, (string) $po->id, 'x')) {
                return 'an order that is a draft or belongs to another supplier was confirmed';
            }
            if (!$p->portalAcknowledge($t, (string) $po->id, 'Delivery Monday')) {
                return 'the supplier could not confirm its approved order';
            }
            $this->actAs('chainA.owner');
            $po->refresh();
            return (!empty($po->data['ack_on']) && ($po->data['ack_note'] ?? '') === 'Delivery Monday') ? true : 'the confirmation was not stored';
        }));

        $this->t('isolation: another hotel sees none of the suppliers, requests, orders, bills or payments of this hotel', fn () => $this->rolled(function () {
            $regs = ['suppliers', 'purchase_requests', 'purchase_orders', 'po_lines', 'goods_receipts', 'supplier_bills', 'supplier_payments'];
            $count = function () use ($regs) {
                $this->ctx()->reset();
                $this->actAs('palminn.owner');
                app(RecordService::class)->flushCache();
                return Record::query()->whereIn('register', $regs)->count();
            };
            $before = $count();
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $this->mk('supplier_bills', ['supplier' => $sup->id, 'bill_number' => 'ISO-1', 'amount' => '5.00', 'bill_date' => $this->day($u, 0)], $u);
            $after = $count();
            return $after === $before ? true : 'the other hotel saw ' . $before . ' records before and ' . $after . ' after';
        }));

        $this->t('permissions: the purchasing officer approves; the chef adds but cannot approve; the chief accountant only reads; the housekeeper has no access', function () {
            $d = \App\Support\PermissionDefaults::class;
            if (!$d::allows('purchasing_officer', 'mod_purchasing', 'approve') || !$d::allows('purchasing_officer', 'mod_purchasing', 'add')) {
                return 'the purchasing officer lacks add or approve';
            }
            if (!$d::allows('chef_fb_manager', 'mod_purchasing', 'add') || $d::allows('chef_fb_manager', 'mod_purchasing', 'approve')) {
                return 'the chef must add but not approve';
            }
            if (!$d::allows('chief_accountant', 'mod_purchasing', 'view') || $d::allows('chief_accountant', 'mod_purchasing', 'add')) {
                return 'the chief accountant must only read';
            }
            PermissionService::flush();
            return app(PermissionService::class)->level($this->user('isb.housekeeper'), 'mod_purchasing', 'view') === 'none' ? true : 'the housekeeper can see purchasing';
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

    private function groupHttpHousekeeping(): void
    {
        $this->group('33. Pages of sub-phase 3.1 (real requests, nothing is kept)');

        foreach (['hk_tasks' => 'Task Assignment', 'inspections' => 'Inspections', 'lost_found' => 'Lost &amp; Found', 'minibar_items' => 'Minibar Items', 'laundry_orders' => 'Laundry', 'linen_stock' => 'Linen Stock'] as $reg => $label) {
            $this->page($label . ' list opens for the housekeeper', '/r/' . $reg, 'isb.housekeeper', [200], [$label]);
        }
        $this->page('the hidden minibar log is not a page', '/r/minibar_log', 'chainA.owner', [404, 405]);
        $this->page('Room status board opens', '/housekeeping/board', 'isb.housekeeper', [200], ['Room status board']);
        $this->page('Minibar page opens', '/housekeeping/minibar', 'isb.housekeeper', [200], ['Minibar']);
        $this->page('Room Status Board tile entry goes to the board', '/m/housekeeping/room_status_board', 'chainA.owner', [302], [], [], '/housekeeping/board');
        $this->page('Minibar tile entry goes to its page', '/m/housekeeping/minibar', 'chainA.owner', [302], [], [], '/housekeeping/minibar');
        $this->page('Housekeeping dashboard shows real counts', '/m/housekeeping', 'chainA.owner', [200], ['Dirty rooms', 'Open tasks']);

        $this->t('the board, a task page and a laundry page show the buttons that fit; the housekeeper cannot choose "inspected"', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $this->hk()->generateTasks($u);
            $t = Record::query()->where('register', 'hk_tasks')->first();
            $o = $this->mk('laundry_orders', ['kind' => 'house', 'date' => '2030-05-10', 'description' => 'Sheets', 'pieces' => '10'], $u);
            $checks = [
                ['isb.housekeeper', '/housekeeping/board', 200, ['Make cleaning tasks for dirty rooms', '102']],
                ['isb.housekeeper', '/r/hk_tasks/' . $t->id, 200, ['Start', 'Finished']],
                ['isb.housekeeper', '/r/laundry_orders/' . $o->id, 200, ['Start the wash']],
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
            [, $b1] = $this->http('/housekeeping/board', 'isb.housekeeper');
            [, $b2] = $this->http('/housekeeping/board', 'isb.gm');
            if (strpos($b1, 'value="inspected"') !== false) {
                return 'the housekeeper is offered "inspected"';
            }
            return strpos($b2, 'value="inspected"') !== false ? true : 'the general manager is not offered "inspected"';
        }));
    }

    private function groupHttpInventory(): void
    {
        $this->group('35. Pages of sub-phase 3.2 (real requests, nothing is kept)');

        foreach (['inv_items' => 'Items', 'inv_stores' => 'Stores', 'stock_counts' => 'Stock Counts'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200], [$label]);
        }
        $this->page('the hidden ledger is not a page', '/r/stock_moves', 'chainA.owner', [404, 405]);
        foreach (['balance' => 'Stock balance', 'receive' => 'Receive goods', 'issue' => 'Issue goods', 'transfer' => 'Transfer between stores', 'adjust' => 'Stock adjustment', 'count' => 'Stock count', 'batches' => 'Batches and expiry', 'alerts' => 'Reorder alerts'] as $uri => $label) {
            $this->page($label . ' page opens', '/inventory/' . $uri, 'isb.gm', [200], [$label]);
        }
        $this->page('the housekeeper has no access to the stock balance', '/inventory/balance', 'isb.housekeeper', [403]);
        $this->page('Items tile entry goes to the real screen', '/m/inventory/items', 'chainA.owner', [302], [], [], '/r/inv_items');
        $this->page('Receive tile entry goes to its page', '/m/inventory/receive', 'chainA.owner', [302], [], [], '/inventory/receive');
        $this->page('Inventory dashboard shows real counts', '/m/inventory', 'chainA.owner', [200], ['Items to reorder', 'Stores']);

        $this->t('balance, batches, alerts and the count sheet show the stock that was received', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$main, , $rice, $milk] = $this->stockFixture($u);
            $s = $this->stk();
            $s->receive($rice, $main, 4, 0, null, null, null, $u);
            $s->receive($milk, $main, 7, 0, 'PAGE-B', $this->day($u, 5), null, $u);
            $checks = [
                ['isb.gm', '/inventory/balance', ['R1 - Rice', 'M1 - Milk', 'Main store', '(reorder)']],
                ['isb.gm', '/inventory/batches', ['PAGE-B', 'Expires soon']],
                ['isb.gm', '/inventory/alerts', ['R1 - Rice', '50 kg']],
                ['isb.gm', '/inventory/count?store=' . $main->id, ['R1 - Rice', 'Post the count']],
                ['isb.gm', '/inventory/receive', ['M1 - Milk', 'Main store', 'Receive']],
            ];
            foreach ($checks as [$who, $uri, $needles]) {
                [$st, $body, , $e] = $this->http($uri, $who);
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($e ? ': ' . $e : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function groupHttpPurchasing(): void
    {
        $this->group('37. Pages of sub-phase 3.3 (real requests, nothing is kept)');

        foreach (['suppliers' => 'Suppliers', 'purchase_requests' => 'Purchase Requests', 'purchase_orders' => 'Purchase Orders', 'goods_receipts' => 'Goods Receipts', 'supplier_bills' => 'Supplier Bills', 'supplier_payments' => 'Supplier Payments'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200], [$label]);
        }
        $this->page('the hidden order lines are not a page', '/r/po_lines', 'chainA.owner', [404, 405]);
        foreach (['approvals' => 'Approvals', 'receipt' => 'Goods receipt', 'portal' => 'Supplier portal'] as $uri => $label) {
            $this->page($label . ' page opens', '/purchasing/' . $uri, 'isb.gm', [200], [$label]);
        }
        $this->page('the housekeeper has no access to approvals', '/purchasing/approvals', 'isb.housekeeper', [403]);
        $this->page('Suppliers tile entry goes to the real screen', '/m/purchasing/suppliers', 'chainA.owner', [302], [], [], '/r/suppliers');
        $this->page('Approvals tile entry goes to its page', '/m/purchasing/approvals', 'chainA.owner', [302], [], [], '/purchasing/approvals');
        $this->page('Purchasing dashboard shows real counts', '/m/purchasing', 'chainA.owner', [200], ['Waiting for approval', 'Owed to suppliers']);

        $this->t('an order page, a bill page, the approvals list and the portal list show the buttons and data that fit', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $p = $this->pur();
            $draft = $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u)->refresh();
            $p->addLine($draft, $rice, 5, $this->cents('2.00'), $u);
            $sub = $this->mk('purchase_orders', ['supplier' => $sup->id, 'store' => $main->id, 'order_date' => $this->day($u, 0)], $u)->refresh();
            $p->addLine($sub, $rice, 2, $this->cents('2.00'), $u);
            $p->submit($sub->refresh());
            $bill = $this->mk('supplier_bills', ['supplier' => $sup->id, 'bill_number' => 'PG-1', 'bill_date' => $this->day($u, 0), 'amount' => '80.00'], $u)->refresh();
            $this->mk('purchase_requests', ['item' => $rice->id, 'quantity' => '9', 'store' => $main->id], $u);
            $p->portalOn($sup->refresh());
            $checks = [
                ['isb.gm', '/r/purchase_orders/' . $draft->id, ['Add line', 'Send for approval', 'R1 - Rice']],
                ['isb.gm', '/r/purchase_orders/' . $sub->id, ['Waiting for approval', 'Send back to draft']],
                ['isb.gm', '/r/supplier_bills/' . $bill->id, ['Record the payment', 'still owed']],
                ['isb.gm', '/purchasing/approvals', ['PR000001', 'Fresh Foods']],
                ['isb.gm', '/purchasing/portal', ['Fresh Foods', 'Turn off']],
                ['isb.gm', '/purchasing/receipt', ['Order to receive']],
            ];
            foreach ($checks as [$who, $uri, $needles]) {
                [$st, $body, , $e] = $this->http($uri, $who);
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($e ? ': ' . $e : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));

        $this->t('the public supplier page opens with the private link (no sign-in) and shows the orders; a wrong link is 404', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $token = $this->pur()->portalOn($sup->refresh());
            [$st, $body, $loc, $e] = $this->http('/supplier/' . $token, null);
            if ($st !== 200) {
                return 'the portal answered ' . $st . ($loc ? ' to ' . $loc : '') . ($e ? ': ' . $e : '');
            }
            foreach (['Fresh Foods', $po->data['number'], 'I confirm this order', 'R1 - Rice'] as $n) {
                if (strpos($body, $n) === false) {
                    return 'the portal does not contain "' . $n . '"';
                }
            }
            if (strpos($body, 'Palminn') !== false) {
                return 'the portal shows another hotel';
            }
            [$st2] = $this->http('/supplier/' . str_repeat('z', 40), null);
            return $st2 === 404 ? true : 'a wrong link answered ' . $st2;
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
        $this->groupHttpHousekeeping();
        $this->groupHttpInventory();
        $this->groupHttpPurchasing();
        $this->groupHttpKitchen();
        $this->groupHttpWrapUp();
        $this->groupHttpBanquets();
        $this->groupHttpAccounting();
        $this->groupHttpFinance();
        $this->groupHttpBooks();
        $this->groupHttpHr();
        $this->groupHttpHrPeople();
        $this->groupHttpTransport();
        $this->groupHttpMaintenance();
        $this->groupHttpSecurity();
        $this->groupHttpMarketing();
        $this->groupHttpMessages();
        $this->groupHttpNetwork();
        $this->groupHttpSubscription();
        $this->groupHttpChannel();
        $this->groupHttpRevenue();
        $this->groupHttpStandardsSpa();
        $this->groupHttpReports();
        $this->groupHttpChain();
        $this->groupHttpMobile();
    }

    /* ------------------------------------------------------------------ */
    /* 38. Kitchen & Restaurant (sub-phase 3.4)                             */
    /* ------------------------------------------------------------------ */

    private function kit(): \App\Services\KitchenService
    {
        return app(\App\Services\KitchenService::class);
    }

    /** Stock fixture + table T1 + Pilau (price 10.00, 2 kg rice per portion, taken from Kitchen) + Tea (no recipe, 3.00). Rice: 40 kg in Kitchen. */
    private function kitchenFixture(User $u): array
    {
        [$main, $kit, $rice] = $this->stockFixture($u);
        $this->stk()->receive($rice, $kit, 40, $this->cents('2.00'), null, null, 'K', $u);
        $table = $this->mk('rest_tables', ['name' => 'T1', 'section' => 'restaurant', 'seats' => '4', 'active' => '1'], $u);
        $pilau = $this->mk('menu_items', ['name' => 'Pilau', 'category' => 'main', 'price' => '10.00', 'station' => 'kitchen', 'available' => '1'], $u);
        $tea = $this->mk('menu_items', ['name' => 'Tea', 'category' => 'beverage', 'price' => '3.00', 'station' => 'bar', 'available' => '1'], $u);
        $recipe = $this->mk('recipes', ['menu_item' => $pilau->id, 'store' => $kit->id], $u);
        $this->kit()->addRecipeLine($recipe->refresh(), $rice->refresh(), 2);
        return ['main' => $main, 'kit' => $kit, 'rice' => $rice->refresh(), 'table' => $table->refresh(), 'pilau' => $pilau->refresh(), 'tea' => $tea->refresh(), 'recipe' => $recipe->refresh()];
    }

    /** An order on T1 with one Pilau, sent. */
    private function sentOrder(User $u, array $k, int $qty = 1, ?Record $table = null): array
    {
        $o = $this->kit()->openOrder('dine_in', ['table' => ($table ?? $k['table'])->id, 'covers' => 2], $u);
        $l = $this->kit()->addLine($o->refresh(), $k['pilau'], $qty, null, $u);
        $this->kit()->send($o->refresh());
        return [$o->refresh(), $l->refresh()];
    }

    private function groupKitchen(): void
    {
        $this->group('38. Kitchen & Restaurant: tables, menu, recipes, POS orders, kitchen display, room service, take-away, waste and food cost (sub-phase 3.4)');

        $this->t('the nine Kitchen features have real screens; order lines and recipe lines are hidden; typed orders and waste are refused', function () {
            foreach (['pos', 'tables', 'menu', 'recipes_costing', 'kitchen_display', 'room_service', 'take_away_delivery', 'waste', 'food_cost_report'] as $k) {
                if (!isset(Modules::BUILT['kitchen.' . $k])) {
                    return 'kitchen.' . $k . ' is not wired';
                }
            }
            foreach (['recipe_lines', 'rest_order_lines'] as $k) {
                if (empty(Registers::all()[$k]['internal'])) {
                    return $k . ' must be internal';
                }
            }
            foreach (['rest_orders', 'waste_log'] as $k) {
                if ($this->caught(fn () => app(RecordService::class)->validate(Registers::get($k), [], true)) === null) {
                    return $k . ' accepted a typed record';
                }
            }
            return true;
        });

        $this->t('table names, dish names and recipes are unique; seats are whole numbers', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            foreach ([['rest_tables', ['name' => 'T1', 'seats' => '2']], ['menu_items', ['name' => 'Pilau', 'price' => '5.00']], ['recipes', ['menu_item' => $k['pilau']->id, 'store' => $k['kit']->id]]] as [$reg, $in]) {
                if ($this->caught(fn () => $this->mk($reg, $in, $u)) === null) {
                    return $reg . ' accepted a duplicate';
                }
            }
            return $this->caught(fn () => $this->mk('rest_tables', ['name' => 'T9', 'seats' => '2.5'], $u)) === null ? 'seats 2.5 accepted' : true;
        }));

        $this->t('recipe lines: whole quantity, no duplicate ingredient; the portion cost follows the ingredient cost', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            $m = $this->mustSay($this->caught(fn () => $this->kit()->addRecipeLine($k['recipe'], $k['rice'], 3)), 'already in this recipe');
            if ($m !== true) {
                return $m;
            }
            $milk = $this->mk('inv_items', ['code' => 'X9', 'name' => 'Salt', 'unit' => 'pcs', 'cost' => '0.50', 'active' => '1'], $u);
            $m = $this->mustSay($this->caught(fn () => $this->kit()->addRecipeLine($k['recipe'], $milk, 0)), 'whole number');
            if ($m !== true) {
                return $m;
            }
            $this->kit()->addRecipeLine($k['recipe'], $milk, 4);
            $c = $this->kit()->portionCost($k['pilau']);
            return $c === $this->cents('4.00') + $this->cents('2.00') ? true : 'portion cost ' . $c;
        }));

        $this->t('order rules: the table must be free; room service needs a guest; delivery needs phone and address; take-away needs a name', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            $this->kit()->openOrder('dine_in', ['table' => $k['table']->id], $u);
            $m = $this->mustSay($this->caught(fn () => $this->kit()->openOrder('dine_in', ['table' => $k['table']->id], $u)), 'already has an open order');
            if ($m !== true) {
                return $m;
            }
            $f = $this->roomsFixture($u);
            $m = $this->mustSay($this->caught(fn () => $this->kit()->openOrder('room_service', ['room' => $this->roomId('101')], $u)), 'needs a guest');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->kit()->openOrder('delivery', ['customer' => 'Ali', 'phone' => '0300'], $u)), 'phone number and the address');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->kit()->openOrder('take_away', ['customer' => ' '], $u)), 'name of the customer');
            if ($m !== true) {
                return $m;
            }
            $o = $this->kit()->openOrder('take_away', ['customer' => 'Sana'], $u);
            return str_starts_with((string) $o->data['number'], 'RO') ? true : 'bad number ' . ($o->data['number'] ?? '');
        }));

        $this->t('line rules: quantity 1 to 99, an unavailable dish and a dish without price are refused; the price is a snapshot', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            $o = $this->kit()->openOrder('dine_in', ['table' => $k['table']->id], $u)->refresh();
            foreach ([0, 100] as $q) {
                if ($this->mustSay($this->caught(fn () => $this->kit()->addLine($o, $k['pilau'], $q, null, $u)), 'from 1 to 99') !== true) {
                    return 'quantity ' . $q . ' was accepted';
                }
            }
            $off = $this->mk('menu_items', ['name' => 'Soup', 'price' => '4.00', 'station' => 'kitchen', 'available' => '0'], $u);
            $m = $this->mustSay($this->caught(fn () => $this->kit()->addLine($o, $off->refresh(), 1, null, $u)), 'not available');
            if ($m !== true) {
                return $m;
            }
            $l = $this->kit()->addLine($o, $k['pilau'], 2, 'no chili', $u)->refresh();
            $k['pilau']->fill(['data' => array_merge((array) $k['pilau']->data, ['price' => $this->cents('99.00')])])->save();
            return ($l->data['unit_price'] ?? 0) === $this->cents('10.00') && $this->kit()->total($o->refresh()) === $this->cents('20.00') ? true : 'total ' . $this->kit()->total($o);
        }));

        $this->t('the flow: draft, sent, preparing, ready, served; the steps cannot be skipped; nothing to send is refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            $o = $this->kit()->openOrder('dine_in', ['table' => $k['table']->id], $u)->refresh();
            $m = $this->mustSay($this->caught(fn () => $this->kit()->send($o)), 'nothing new to send');
            if ($m !== true) {
                return $m;
            }
            $l = $this->kit()->addLine($o, $k['pilau'], 1, null, $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $this->kit()->serve($l)), 'ready') !== true) {
                return 'a draft dish could be served';
            }
            $this->kit()->send($o->refresh());
            $l->refresh();
            if (($l->data['status'] ?? '') !== 'new') {
                return 'after send: ' . ($l->data['status'] ?? '?');
            }
            if ($this->mustSay($this->caught(fn () => $this->kit()->removeLine($l)), 'was not sent') !== true) {
                return 'a sent dish could be removed';
            }
            $this->kit()->start($l);
            $this->kit()->ready($l->refresh(), $u);
            $this->kit()->serve($l->refresh());
            return ($l->refresh()->data['status'] ?? '') === 'served' ? true : 'end status ' . ($l->data['status'] ?? '?');
        }));

        $this->t('ready takes the recipe ingredients out of the recipe store; a shortage is noted and does not stop the kitchen', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            [, $l] = $this->sentOrder($u, $k, 3);
            $short = $this->kit()->ready($l, $u);
            $left = $this->stk()->onHand($k['rice']->refresh(), $k['kit']);
            if ($short !== [] || $left !== 34) {
                return 'shortages ' . json_encode($short) . ', rice left ' . $left . ' (wanted 34)';
            }
            $t2 = $this->mk('rest_tables', ['name' => 'T2', 'section' => 'restaurant', 'seats' => '4', 'active' => '1'], $u)->refresh();
            [, $l2] = $this->sentOrder($u, $k, 20, $t2);
            $short = $this->kit()->ready($l2, $u);
            if (count($short) !== 1 || ($l2->refresh()->data['status'] ?? '') !== 'ready') {
                return 'shortage not noted: ' . json_encode($short);
            }
            return $this->stk()->onHand($k['rice']->refresh(), $k['kit']) === 34 ? true : 'stock changed despite shortage';
        }));

        $this->t('cancel: allowed before ready, then not; an order with made dishes cannot be cancelled', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            [$o, $l] = $this->sentOrder($u, $k);
            $this->kit()->cancelLine($l);
            if (($l->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'the line was not cancelled';
            }
            $l2 = $this->kit()->addLine($o->refresh(), $k['pilau'], 1, null, $u)->refresh();
            $this->kit()->send($o->refresh());
            $this->kit()->ready($l2->refresh(), $u);
            $m = $this->mustSay($this->caught(fn () => $this->kit()->cancelLine($l2->refresh())), 'ready or served');
            if ($m !== true) {
                return $m;
            }
            $m = $this->mustSay($this->caught(fn () => $this->kit()->cancelOrder($o->refresh())), 'cannot be cancelled');
            if ($m !== true) {
                return $m;
            }
            $o2 = $this->kit()->openOrder('take_away', ['customer' => 'Z'], $u)->refresh();
            $this->kit()->cancelOrder($o2);
            return ($o2->refresh()->data['status'] ?? '') === 'cancelled' ? true : 'order not cancelled';
        }));

        $this->t('settle: needs every dish served; cash and card close the order; a closed order cannot change; room is for room service only', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            [$o, $l] = $this->sentOrder($u, $k, 2);
            $m = $this->mustSay($this->caught(fn () => $this->kit()->settle($o, 'cash', $u)), 'not served yet');
            if ($m !== true) {
                return $m;
            }
            $this->kit()->ready($l, $u);
            $this->kit()->serve($l->refresh());
            $m = $this->mustSay($this->caught(fn () => $this->kit()->settle($o->refresh(), 'room', $u)), 'room service');
            if ($m !== true) {
                return $m;
            }
            $o = $this->kit()->settle($o->refresh(), 'card', $u);
            if (($o->data['status'] ?? '') !== 'paid' || (int) $o->data['total'] !== $this->cents('20.00') || ($o->data['method'] ?? '') !== 'card') {
                return 'order after settle: ' . json_encode($o->data);
            }
            $m = $this->mustSay($this->caught(fn () => $this->kit()->addLine($o, $k['tea'], 1, null, $u)), 'cannot be changed');
            if ($m !== true) {
                return $m;
            }
            // the table is free again
            $o2 = $this->kit()->openOrder('dine_in', ['table' => $k['table']->id], $u);
            return $o2 ? true : 'table not free';
        }));

        $this->t('room service charged to the room: one folio charge in window A, category food, for the order total', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f);
            $o = $this->kit()->openOrder('room_service', ['room' => $this->roomId('101')], $u)->refresh();
            $l = $this->kit()->addLine($o, $k['tea'], 2, null, $u)->refresh();
            $this->kit()->send($o->refresh());
            $this->kit()->ready($l->refresh(), $u);
            $this->kit()->serve($l->refresh());
            $before = count($this->bill()->charges($folio));
            $o = $this->kit()->settle($o->refresh(), 'room', $u);
            $ch = $this->bill()->charges($folio);
            if (count($ch) !== $before + 1) {
                return 'folio charges ' . $before . ' -> ' . count($ch);
            }
            $c = end($ch);
            if (($c->data['window'] ?? '') !== 'A' || ($c->data['category'] ?? '') !== 'food' || (int) $c->data['amount'] !== $this->cents('6.00') || strpos((string) $c->data['description'], (string) $o->data['number']) === false) {
                return 'charge: ' . json_encode($c->data);
            }
            return $this->mustSay($this->caught(fn () => $this->kit()->settle($o, 'cash', $u)), 'cannot be changed');
        }));

        $this->t('waste: an ingredient leaves the stock and is costed; a dish is costed at the recipe cost with no stock movement; bad input is refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            $w = $this->kit()->recordWaste('ingredient', $k['rice'], null, $k['kit'], 5, 'spoiled', null, $u);
            if ($this->stk()->onHand($k['rice']->refresh(), $k['kit']) !== 35 || (int) $w->data['cost'] !== $this->cents('10.00')) {
                return 'rice ' . $this->stk()->onHand($k['rice'], $k['kit']) . ', cost ' . ($w->data['cost'] ?? '?');
            }
            $d = $this->kit()->recordWaste('dish', null, $k['pilau'], null, 3, 'burnt', null, $u);
            if ((int) $d->data['cost'] !== $this->cents('12.00') || $this->stk()->onHand($k['rice']->refresh(), $k['kit']) !== 35) {
                return 'dish waste cost ' . ($d->data['cost'] ?? '?');
            }
            $m = $this->mustSay($this->caught(fn () => $this->kit()->recordWaste('ingredient', $k['rice'], null, $k['kit'], 500, 'spoiled', null, $u)), '');
            if ($m !== true) {
                return 'wasting more than the stock was accepted';
            }
            if ($this->caught(fn () => $this->kit()->recordWaste('dish', null, $k['pilau'], null, 1, 'whim', null, $u)) === null) {
                return 'a bad reason was accepted';
            }
            return $this->caught(fn () => $this->kit()->recordWaste('dish', null, $k['pilau'], null, 0, 'burnt', null, $u)) === null ? 'quantity 0 accepted' : true;
        }));

        $this->t('food cost report: sold, revenue, cost, percent, waste and shortages for orders paid in the period', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            [$o, $l] = $this->sentOrder($u, $k, 2);
            $this->kit()->ready($l, $u);
            $this->kit()->serve($l->refresh());
            $this->kit()->settle($o->refresh(), 'cash', $u);
            $this->kit()->recordWaste('dish', null, $k['pilau'], null, 1, 'dropped', null, $u);
            $today = $this->day($u, 0);
            $rep = $this->kit()->foodCost($today, $today);
            $row = $rep['rows'][0] ?? null;
            if (!$row || $row['name'] !== 'Pilau' || $row['sold'] !== 2 || $row['revenue'] !== $this->cents('20.00') || $row['cost'] !== $this->cents('8.00') || (float) $row['pct'] !== 40.0) {
                return 'row ' . json_encode($row);
            }
            if ($rep['waste'] !== $this->cents('4.00') || $rep['total']['sold'] !== 2) {
                return 'waste ' . $rep['waste'] . ', total ' . json_encode($rep['total']);
            }
            $none = $this->kit()->foodCost($this->day($u, 5), $this->day($u, 6));
            return $none['rows'] === [] && $none['total']['pct'] === null ? true : 'a later period is not empty';
        }));

        $this->t('the other hotel sees none of these tables, dishes, orders or waste', fn () => $this->rolled(function () {
            $regs = ['rest_tables', 'menu_items', 'rest_orders', 'rest_order_lines', 'waste_log', 'recipes'];
            $this->actAs('palminn.owner');
            $before = Record::query()->whereIn('register', $regs)->count();
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            $this->sentOrder($u, $k);
            $this->kit()->recordWaste('dish', null, $k['pilau'], null, 1, 'burnt', null, $u);
            $this->actAs('palminn.owner');
            $after = Record::query()->whereIn('register', $regs)->count();
            return $before === $after ? true : 'the other hotel sees ' . ($after - $before) . ' more records';
        }));

        $this->t('role defaults: kitchen staff and waiters work but cannot approve; the F&B manager approves; housekeeping has no access', function () {
            foreach ([['waiter', 'add', true], ['cook', 'edit', true], ['waiter', 'approve', false], ['chef_fb_manager', 'approve', true]] as [$role, $act, $want]) {
                if (PermissionDefaults::allows($role, 'mod_kitchen', $act) !== $want) {
                    return $role . ' ' . $act . ' should be ' . ($want ? 'allowed' : 'refused');
                }
            }
            return \App\Support\PermissionDefaults::allows('housekeeper', 'mod_kitchen', 'view') ? 'the housekeeper can view the kitchen' : true;
        });
    }

    private function groupHttpKitchen(): void
    {
        $this->group('39. Pages of sub-phase 3.4 (real requests, nothing is kept)');

        foreach (['rest_tables' => 'Tables', 'menu_items' => 'Menu', 'recipes' => 'Recipes', 'rest_orders' => 'Orders', 'waste_log' => 'Waste'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        foreach (['rest_order_lines', 'recipe_lines'] as $reg) {
            $this->page('the hidden register ' . $reg . ' is not a page', '/r/' . $reg, 'chainA.owner', [404, 405]);
        }
        foreach (['pos' => 'POS', 'tables' => 'Table board', 'display' => 'Kitchen display', 'room-service' => 'Room service', 'take-away' => 'Take-away', 'waste' => 'Waste', 'food-cost' => 'Food cost report'] as $uri => $label) {
            $this->page($label . ' page opens', '/kitchen/' . $uri, 'isb.gm', [200], [$label]);
        }
        $this->page('the housekeeper has no access to the POS', '/kitchen/pos', 'isb.housekeeper', [403]);
        $this->page('POS tile entry goes to its page', '/m/kitchen/pos', 'chainA.owner', [302], [], [], '/kitchen/pos');
        $this->page('Menu tile entry goes to the real screen', '/m/kitchen/menu', 'chainA.owner', [302], [], [], '/r/menu_items');
        $this->page('Kitchen dashboard shows real counts', '/m/kitchen', 'chainA.owner', [200], ['Open orders']);

        $this->t('an order page, the kitchen display, a recipe page and the table board show the data and buttons that fit', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            [$o, $l] = $this->sentOrder($u, $k, 2);
            $draft = $this->kit()->openOrder('take_away', ['customer' => 'Sana'], $u)->refresh();
            $checks = [
                ['isb.gm', '/kitchen/orders/' . $o->id, ['Pilau', 'Settle the order', 'Cancel the order', 'Sent']],
                ['isb.gm', '/kitchen/orders/' . $draft->id, ['Add the dish', 'Send to the kitchen']],
                ['isb.gm', '/kitchen/display', ['Pilau', 'Start', 'Ready']],
                ['isb.gm', '/kitchen/tables', ['T1', 'Occupied']],
                ['isb.gm', '/r/recipes/' . $k['recipe']->id, ['Ingredients for one portion', 'Rice', 'Add ingredient', 'Food cost']],
                ['isb.gm', '/kitchen/pos', [(string) $o->data['number']]],
            ];
            foreach ($checks as [$who, $uri, $needles]) {
                [$st, $body, , $e] = $this->http($uri, $who);
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($e ? ': ' . $e : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    /* ------------------------------------------------------------------ */
    /* 40. Phase 3 wrap-up (sub-phase 3.5): returns, tips, overview         */
    /* ------------------------------------------------------------------ */

    private function groupWrapUp(): void
    {
        $this->group('40. Phase 3 wrap-up: returns to suppliers, restaurant tips, operations overview (sub-phase 3.5)');

        $this->t('returns register exists, is program-made, and the order/bill/kitchen pages link to the new screens', function () {
            $r = Registers::all()['supplier_returns'] ?? null;
            if (!$r || ($r['feature'] ?? '') !== 'goods_receipt') {
                return 'supplier_returns is missing or on the wrong feature';
            }
            if ($this->caught(fn () => app(RecordService::class)->validate(Registers::get('supplier_returns'), [], true)) === null) {
                return 'a return could be typed in the form';
            }
            return true;
        });

        $this->t('return to supplier: reason, quantity and order state are checked; stock leaves the store; the value of goods kept goes down', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $p = $this->pur();
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $line = $this->lineOf($po, $rice);
            $m = $this->mustSay($this->caught(fn () => $p->returnGoods($line, 1, 'damaged', null, $u)), 'received goods');
            if ($m !== true) {
                return $m;
            }
            $p->receive($po->refresh(), [(string) $line->id => 100], [], null, $u);
            $line->refresh();
            if ($this->caught(fn () => $p->returnGoods($line, 1, 'whim', null, $u)) === null) {
                return 'a bad reason was accepted';
            }
            foreach ([0, 101] as $q) {
                if ($this->mustSay($this->caught(fn () => $p->returnGoods($line, $q, 'damaged', null, $u)), 'from 1 to 100') !== true) {
                    return 'quantity ' . $q . ' was accepted';
                }
            }
            $r = $p->returnGoods($line, 10, 'damaged', 'torn bags', $u);
            if (!str_starts_with((string) $r->data['number'], 'SR') || (int) $r->data['value'] !== $this->cents('25.00')) {
                return 'return record ' . json_encode($r->data);
            }
            if ($this->stk()->onHand($rice->refresh(), $main) !== 90 || (int) ($line->refresh()->data['returned'] ?? 0) !== 10) {
                return 'stock ' . $this->stk()->onHand($rice, $main) . ', returned ' . ($line->data['returned'] ?? '?');
            }
            if ($p->receivedValue($po->refresh()) !== $this->cents('225.00')) {
                return 'received value ' . $p->receivedValue($po);
            }
            return $this->mustSay($this->caught(fn () => $p->returnGoods($line, 91, 'other', null, $u)), 'from 1 to 90');
        }));

        $this->t('return is refused when the stock is gone, or when bills already entered would be more than the goods kept', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $p = $this->pur();
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $line = $this->lineOf($po, $rice);
            $p->receive($po->refresh(), [(string) $line->id => 100], [], null, $u);
            $this->mk('supplier_bills', ['supplier' => $sup->id, 'po' => $po->id, 'bill_date' => $this->day($u, 0), 'bill_number' => 'INV-9', 'amount' => '200.00'], $u);
            $m = $this->mustSay($this->caught(fn () => $p->returnGoods($line->refresh(), 30, 'damaged', null, $u)), 'already entered');
            if ($m !== true) {
                return $m;
            }
            $p->returnGoods($line->refresh(), 20, 'damaged', null, $u);
            $this->stk()->issue($rice->refresh(), $main, 80, 'used', $u);
            $po2 = $this->approvedOrder($u, $sup, $main, $rice);
            $l2 = $this->lineOf($po2, $rice);
            $p->receive($po2, [(string) $l2->id => 5], [], null, $u);
            $this->stk()->issue($rice->refresh(), $main, 5, 'used', $u);
            return $this->mustSay($this->caught(fn () => $p->returnGoods($l2->refresh(), 5, 'wrong_item', null, $u)), 'not enough');
        }));

        $this->t('tips: stored with the order, never negative or above the bill, added to a room charge, shown in the food cost report', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            [$o, $l] = $this->sentOrder($u, $k, 2);
            $this->kit()->ready($l, $u);
            $this->kit()->serve($l->refresh());
            foreach ([[-1, 'negative'], [$this->cents('20.01'), 'more than the bill']] as [$tip, $word]) {
                if ($this->mustSay($this->caught(fn () => $this->kit()->settle($o->refresh(), 'cash', $u, $tip)), 'tip') !== true) {
                    return 'a tip that is ' . $word . ' was accepted';
                }
            }
            $o = $this->kit()->settle($o->refresh(), 'card', $u, $this->cents('2.00'));
            if ((int) ($o->data['tip'] ?? -1) !== $this->cents('2.00') || (int) $o->data['total'] !== $this->cents('20.00')) {
                return 'order ' . json_encode($o->data);
            }
            $today = $this->day($u, 0);
            $rep = $this->kit()->foodCost($today, $today);
            if ($rep['tips'] !== $this->cents('2.00') || $rep['total']['revenue'] !== $this->cents('20.00')) {
                return 'report tips ' . $rep['tips'] . ', revenue ' . $rep['total']['revenue'];
            }
            $f = $this->roomsFixture($u);
            [$r, $folio] = $this->inHouse($u, $f);
            $o2 = $this->kit()->openOrder('room_service', ['room' => $this->roomId('101')], $u)->refresh();
            $l2 = $this->kit()->addLine($o2, $k['tea'], 2, null, $u)->refresh();
            $this->kit()->send($o2->refresh());
            $this->kit()->ready($l2->refresh(), $u);
            $this->kit()->serve($l2->refresh());
            $this->kit()->settle($o2->refresh(), 'room', $u, $this->cents('1.00'));
            $ch = $this->bill()->charges($folio);
            $c = end($ch);
            return ((int) $c->data['amount'] === $this->cents('7.00') && strpos((string) $c->data['description'], 'incl. tip') !== false) ? true : 'charge ' . json_encode($c->data);
        }));

        $this->t('operations overview: stock value, reorder and expiry counts, money owed, kitchen sales, cost, waste and tips; each part only for who may view it', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $k = $this->kitchenFixture($u);
            [$sup] = [$this->mk('suppliers', ['name' => 'Fresh Foods', 'payment_terms_days' => '14', 'active' => '1'], $u)->refresh()];
            $po = $this->approvedOrder($u, $sup, $k['main'], $k['rice']);
            $line = $this->lineOf($po, $k['rice']);
            $this->pur()->receive($po->refresh(), [(string) $line->id => 100], [], null, $u);
            $this->mk('supplier_bills', ['supplier' => $sup->id, 'po' => $po->id, 'bill_date' => $this->day($u, 0), 'bill_number' => 'INV-5', 'amount' => '100.00'], $u);
            [$o, $l] = $this->sentOrder($u, $k, 2);
            $this->kit()->ready($l, $u);
            $this->kit()->serve($l->refresh());
            $this->kit()->settle($o->refresh(), 'cash', $u, $this->cents('3.00'));
            $this->kit()->recordWaste('dish', null, $k['pilau'], null, 1, 'dropped', null, $u);
            $d = app(\App\Services\OperationsService::class)->overview($u);
            // the goods receipt made the last cost of Rice 2.50, so a portion (2 kg) costs 5.00 now
            $rice = (int) $k['rice']->refresh()->data['cost'];
            $want = $this->stk()->onHand($k['rice']) * $rice;
            if ($d['inventory']['value'] !== $want) {
                return 'stock value ' . $d['inventory']['value'] . ' (wanted ' . $want . ')';
            }
            if ($d['purchasing']['owed'] !== $this->cents('100.00')) {
                return 'owed ' . $d['purchasing']['owed'];
            }
            $kt = $d['kitchen'];
            $portion = 2 * $rice;
            if ($kt['sales'] !== $this->cents('20.00') || $kt['cost'] !== 2 * $portion || (float) $kt['pct'] !== round(2 * $portion * 100 / 2000, 1) || $kt['waste'] !== $portion || $kt['tips'] !== $this->cents('3.00')) {
                return 'kitchen ' . json_encode($kt);
            }
            $fd = app(\App\Services\OperationsService::class)->allowed($this->user('isb.frontdesk'));
            $hk = app(\App\Services\OperationsService::class)->allowed($this->user('isb.housekeeper'));
            if ($fd['purchasing'] || $hk['kitchen']) {
                return 'front desk sees purchasing: ' . json_encode($fd['purchasing']) . ', housekeeper sees kitchen: ' . json_encode($hk['kitchen']);
            }
            return true;
        }));
    }

    private function groupHttpWrapUp(): void
    {
        $this->group('41. Pages of sub-phase 3.5 (real requests, nothing is kept)');
        $this->page('Operations overview opens for the general manager', '/operations', 'isb.gm', [200], ['Operations overview', 'Stock value', 'Owed to suppliers', 'Food cost %']);
        $this->page('Operations overview opens for the chain owner', '/operations', 'chainA.owner', [200], ['Tips collected']);
        $this->page('Returns list opens', '/r/supplier_returns', 'isb.gm', [200]);
        $this->page('The Returns link goes to the list', '/purchasing/returns', 'isb.gm', [302], [], [], '/r/supplier_returns');
        $this->page('the front desk has no access to returns', '/purchasing/returns', 'isb.frontdesk', [403]);
        $this->t('an order page shows the Returned column and a Return button after goods were received', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $line = $this->lineOf($po, $rice);
            $this->pur()->receive($po->refresh(), [(string) $line->id => 10], [], null, $u);
            [$st, $body, , $e] = $this->http('/r/purchase_orders/' . $po->id, 'isb.gm');
            if ($st !== 200) {
                return 'status ' . $st . ($e ? ': ' . $e : '');
            }
            foreach (['Returned', 'Quantity to return', 'Receive goods'] as $n) {
                if (strpos($body, $n) === false) {
                    return 'the order page does not contain "' . $n . '"';
                }
            }
            return true;
        }));
    }

    /* ------------------------------------------------------------------ */
    /* 42. Banquets & Events (sub-phase 3.6)                                */
    /* ------------------------------------------------------------------ */

    private function ban(): \App\Services\BanquetService
    {
        return app(\App\Services\BanquetService::class);
    }

    /** Grand Hall (200 guests, rent 500.00), Garden (50 guests, rent 100.00), package Wedding (25.00 a guest, from 50 guests). */
    private function banquetFixture(User $u): array
    {
        $grand = $this->mk('halls', ['name' => 'Grand Hall', 'capacity' => '200', 'rent' => '500.00', 'active' => '1'], $u);
        $garden = $this->mk('halls', ['name' => 'Garden', 'capacity' => '50', 'rent' => '100.00', 'active' => '1'], $u);
        $pkg = $this->mk('event_packages', ['name' => 'Wedding', 'price_per_head' => '25.00', 'min_guests' => '50', 'active' => '1'], $u);
        return ['grand' => $grand->refresh(), 'garden' => $garden->refresh(), 'pkg' => $pkg->refresh()];
    }

    private function eventIn(User $u, array $f, array $over = []): Record
    {
        return $this->mk('event_bookings', $over + [
            'name' => 'Khan wedding', 'client' => 'Mr Khan', 'phone' => '0300', 'hall' => $f['grand']->id, 'date' => $this->day($u, 10),
            'start' => '18:00', 'end' => '23:00', 'guests' => '60', 'package' => $f['pkg']->id,
        ], $u)->refresh();
    }

    private function groupBanquets(): void
    {
        $this->group('42. Banquets & Events: halls, packages, enquiries, event bookings, event orders and event billing (sub-phase 3.6)');

        $this->t('the six Banquets features have real screens; event lines are hidden; typed lines and payments are refused', function () {
            foreach (['enquiries', 'event_bookings', 'halls', 'packages', 'event_orders', 'event_billing'] as $k) {
                if (!isset(Modules::BUILT['banquets.' . $k])) {
                    return 'banquets.' . $k . ' is not wired';
                }
            }
            if (empty(Registers::all()['event_lines']['internal'])) {
                return 'event_lines must be internal';
            }
            foreach (['event_lines', 'event_payments'] as $k) {
                if ($this->caught(fn () => app(RecordService::class)->validate(Registers::get($k), [], true)) === null) {
                    return $k . ' accepted a typed record';
                }
            }
            return true;
        });

        $this->t('hall and package names are unique; capacity is a whole number of 1 or more', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            foreach ([['halls', ['name' => 'Grand Hall', 'capacity' => '10']], ['event_packages', ['name' => 'Wedding', 'price_per_head' => '5.00']], ['halls', ['name' => 'Tiny', 'capacity' => '0']], ['halls', ['name' => 'Odd', 'capacity' => '12.5']]] as [$reg, $in]) {
                if ($this->caught(fn () => $this->mk($reg, $in, $u)) === null) {
                    return $reg . ' accepted ' . json_encode($in);
                }
            }
            return true;
        }));

        $this->t('booking rules: time as HH:MM, end after start, guests within the hall, no past date, active hall, package minimum', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $off = $this->mk('halls', ['name' => 'Closed', 'capacity' => '30', 'active' => '0'], $u)->refresh();
            $cases = [
                [['start' => '6pm'], 'HH:MM'], [['end' => '17:00'], 'after it starts'], [['guests' => '201'], 'holds 200'], [['guests' => '0'], 'guests'],
                [['date' => $this->day($u, -1)], 'in the past'], [['hall' => $off->id, 'package' => '', 'guests' => '10'], 'active hall'], [['guests' => '40'], 'at least 50'],
            ];
            foreach ($cases as [$over, $needle]) {
                $m = $this->mustSay($this->caught(fn () => $this->eventIn($u, $f, $over)), $needle);
                if ($m !== true) {
                    return json_encode($over) . ': ' . $m;
                }
            }
            $b = $this->eventIn($u, $f);
            if (!str_starts_with((string) $b->data['number'], 'EV') || ($b->data['status'] ?? '') !== 'tentative' || (int) $b->data['rent'] !== $this->cents('500.00') || (int) $b->data['head_price'] !== $this->cents('25.00')) {
                return 'booking ' . json_encode($b->data);
            }
            return $this->ban()->total($b) === $this->cents('500.00') + 60 * $this->cents('25.00') ? true : 'total ' . $this->ban()->total($b);
        }));

        $this->t('a hall cannot be double booked; back-to-back and another hall are fine; a cancelled event frees the slot', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $b = $this->eventIn($u, $f);
            $m = $this->mustSay($this->caught(fn () => $this->eventIn($u, $f, ['name' => 'Clash', 'start' => '22:00', 'end' => '23:30', 'package' => '', 'guests' => '20'])), 'already booked');
            if ($m !== true) {
                return $m;
            }
            $this->eventIn($u, $f, ['name' => 'Late', 'start' => '23:00', 'end' => '23:59', 'package' => '', 'guests' => '20']);
            $this->eventIn($u, $f, ['name' => 'Other hall', 'hall' => $f['garden']->id, 'package' => '', 'guests' => '20']);
            $this->ban()->cancel($b->refresh());
            $this->eventIn($u, $f, ['name' => 'Again', 'package' => '', 'guests' => '20']);
            return true;
        }));

        $this->t('prices are copied into the booking: a later hall or package price change does not change the event', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $b = $this->eventIn($u, $f);
            $f['grand']->fill(['data' => array_merge((array) $f['grand']->data, ['rent' => $this->cents('900.00')])])->save();
            $f['pkg']->fill(['data' => array_merge((array) $f['pkg']->data, ['price_per_head' => $this->cents('40.00')])])->save();
            return $this->ban()->total($b->refresh()) === $this->cents('2000.00') ? true : 'total ' . $this->ban()->total($b);
        }));

        $this->t('event order lines: dish or extra, quantity and price checked, removable, added to the total', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $b = $this->eventIn($u, $f);
            $dish = $this->mk('menu_items', ['name' => 'Biryani', 'price' => '8.00', 'station' => 'kitchen', 'available' => '1'], $u)->refresh();
            $s = $this->ban();
            $l = $s->addLine($b, '', 60, 0, $dish, $u);
            $x = $s->addLine($b->refresh(), 'Stage decoration', 1, $this->cents('150.00'), null, $u);
            if ((int) $l->data['unit_price'] !== $this->cents('8.00') || $l->data['description'] !== 'Biryani') {
                return 'dish line ' . json_encode($l->data);
            }
            if ($s->total($b->refresh()) !== $this->cents('2000.00') + 480_00 + $this->cents('150.00')) {
                return 'total ' . $s->total($b);
            }
            foreach ([[$b, '', 1, 100, 'Write what is ordered'], [$b, 'X', 0, 100, 'from 1 to 99999'], [$b, 'X', 1, 0, 'more than zero']] as [$bk, $d, $q, $p, $needle]) {
                if ($this->mustSay($this->caught(fn () => $s->addLine($bk, $d, $q, $p, null, $u)), $needle) !== true) {
                    return 'line "' . $d . '" ' . $q . ' ' . $p . ' was accepted';
                }
            }
            $s->removeLine($x->refresh());
            return $s->total($b->refresh()) === $this->cents('2000.00') + 480_00 ? true : 'total after remove ' . $s->total($b);
        }));

        $this->t('payments: a method, more than zero, never more than the balance; part paid then paid; a cancelled event takes none', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $b = $this->eventIn($u, $f);
            $s = $this->ban();
            foreach ([[0, 'cash', 'more than zero'], [100, 'gold', 'how it was paid'], [$this->cents('2000.01'), 'cash', 'still to pay']] as [$a, $m, $needle]) {
                if ($this->mustSay($this->caught(fn () => $s->pay($b, $a, $m, null, $u)), $needle) !== true) {
                    return 'payment ' . $a . ' ' . $m . ' was accepted';
                }
            }
            $p = $s->pay($b, $this->cents('500.00'), 'card', 'dep', $u);
            if ($s->paid($b->refresh()) !== $this->cents('500.00') || $s->balance($b) !== $this->cents('1500.00') || (string) $p->data['booking'] !== (string) $b->id) {
                return 'paid ' . $s->paid($b) . ', balance ' . $s->balance($b);
            }
            $s->pay($b, $this->cents('1500.00'), 'bank', null, $u);
            if ($s->balance($b->refresh()) !== 0) {
                return 'balance not zero';
            }
            $b2 = $this->eventIn($u, $f, ['name' => 'Second', 'hall' => $f['garden']->id, 'package' => '', 'guests' => '20']);
            $s->cancel($b2);
            return $this->mustSay($this->caught(fn () => $s->pay($b2->refresh(), 100, 'cash', null, $u)), 'cancelled');
        }));

        $this->t('status: confirm only a tentative event; complete needs the day, nothing owed and a confirmed event; a finished event is fixed', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $s = $this->ban();
            $b = $this->eventIn($u, $f, ['date' => $this->day($u, 0), 'package' => '', 'guests' => '20']);
            if ($this->mustSay($this->caught(fn () => $s->complete($b, $u)), 'confirmed event') !== true) {
                return 'a tentative event could be completed';
            }
            $s->confirm($b->refresh());
            if ($this->mustSay($this->caught(fn () => $s->confirm($b->refresh())), 'tentative') !== true) {
                return 'a confirmed event could be confirmed again';
            }
            $m = $this->mustSay($this->caught(fn () => $s->complete($b->refresh(), $u)), 'unpaid');
            if ($m !== true) {
                return $m;
            }
            $s->pay($b->refresh(), $s->balance($b), 'cash', null, $u);
            $s->complete($b->refresh(), $u);
            if (($b->refresh()->data['status'] ?? '') !== 'completed') {
                return 'not completed';
            }
            if ($this->mustSay($this->caught(fn () => $s->addLine($b, 'More', 1, 100, null, $u)), 'cannot be changed') !== true) {
                return 'a completed event took a line';
            }
            if ($this->mustSay($this->caught(fn () => $s->cancel($b)), 'cannot be changed') !== true) {
                return 'a completed event was cancelled';
            }
            $later = $this->eventIn($u, $f, ['name' => 'Later', 'hall' => $f['garden']->id, 'package' => '', 'guests' => '20']);
            $s->confirm($later);
            return $this->mustSay($this->caught(fn () => $s->complete($later->refresh(), $u)), 'has not come');
        }));

        $this->t('enquiry to booking: needs date and guests, makes a tentative booking once, closes the enquiry as won, and refuses a clash', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $s = $this->ban();
            $e0 = $this->mk('enquiries', ['name' => 'Ms Ali', 'event_type' => 'birthday', 'status' => 'new'], $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $s->convertEnquiry($e0, $f['grand'], '18:00', '22:00', null, $u)), 'wanted date') !== true) {
                return 'an enquiry without date and guests was converted';
            }
            $e = $this->mk('enquiries', ['name' => 'Ms Ali', 'event_type' => 'birthday', 'date' => $this->day($u, 7), 'guests' => '40', 'status' => 'new'], $u)->refresh();
            $b = $s->convertEnquiry($e, $f['grand'], '18:00', '22:00', null, $u);
            if (($b->data['status'] ?? '') !== 'tentative' || (int) $b->data['guests'] !== 40 || ($e->refresh()->data['status'] ?? '') !== 'won' || (string) ($e->data['booking'] ?? '') !== (string) $b->id) {
                return 'booking ' . json_encode($b->data) . ', enquiry ' . json_encode($e->data);
            }
            if ($this->mustSay($this->caught(fn () => $s->convertEnquiry($e, $f['grand'], '18:00', '22:00', null, $u)), 'already closed') !== true) {
                return 'an enquiry was converted twice';
            }
            $e2 = $this->mk('enquiries', ['name' => 'Mr Zia', 'event_type' => 'corporate', 'date' => $this->day($u, 7), 'guests' => '30', 'status' => 'new'], $u)->refresh();
            return $this->mustSay($this->caught(fn () => $s->convertEnquiry($e2, $f['grand'], '20:00', '23:00', null, $u)), 'already booked');
        }));

        $this->t('the other hotel sees none of these halls, enquiries, events or payments', fn () => $this->rolled(function () {
            $regs = ['halls', 'event_packages', 'enquiries', 'event_bookings', 'event_lines', 'event_payments'];
            $this->actAs('palminn.owner');
            $before = Record::query()->whereIn('register', $regs)->count();
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $b = $this->eventIn($u, $f);
            $this->ban()->pay($b, 100, 'cash', null, $u);
            $this->actAs('palminn.owner');
            $after = Record::query()->whereIn('register', $regs)->count();
            return $before === $after ? true : 'the other hotel sees ' . ($after - $before) . ' more records';
        }));

        $this->t('role defaults: the chef / F&B manager manages Banquets; the front desk agent has no access; the dashboard facts count events and enquiries', fn () => $this->rolled(function () {
            if (!\App\Support\PermissionDefaults::allows('chef_fb_manager', 'mod_banquets', 'approve') || \App\Support\PermissionDefaults::allows('front_desk_agent', 'mod_banquets', 'view')) {
                return 'role defaults are wrong';
            }
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $this->eventIn($u, $f);
            $this->mk('enquiries', ['name' => 'Q', 'status' => 'new'], $u);
            $fx = $this->ban()->facts($u);
            return ($fx['upcoming'] === 1 && $fx['enquiries'] === 1 && $fx['halls'] === 2) ? true : 'facts ' . json_encode($fx);
        }));
    }

    private function groupHttpBanquets(): void
    {
        $this->group('43. Pages of sub-phase 3.6 (real requests, nothing is kept)');
        foreach (['halls' => 'Halls', 'event_packages' => 'Packages', 'enquiries' => 'Enquiries', 'event_bookings' => 'Event bookings', 'event_payments' => 'Event payments'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the hidden event lines are not a page', '/r/event_lines', 'chainA.owner', [404, 405]);
        $this->page('Event orders page opens', '/banquets/orders', 'isb.gm', [200], ['Event orders']);
        $this->page('Event billing page opens', '/banquets/billing', 'isb.gm', [200], ['Event billing']);
        $this->page('the front desk agent has no access to Banquets', '/banquets/orders', 'isb.frontdesk', [403]);
        $this->page('Halls tile entry goes to the real screen', '/m/banquets/halls', 'chainA.owner', [302], [], [], '/r/halls');
        $this->page('Event orders tile entry goes to its page', '/m/banquets/event_orders', 'chainA.owner', [302], [], [], '/banquets/orders');
        $this->page('Banquets dashboard shows real counts', '/m/banquets', 'chainA.owner', [200], ['Coming events']);

        $this->t('an event page, an enquiry page, the orders list and the billing list show the data and buttons that fit', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->banquetFixture($u);
            $b = $this->eventIn($u, $f);
            $this->ban()->addLine($b, 'Stage decoration', 1, $this->cents('150.00'), null, $u);
            $e = $this->mk('enquiries', ['name' => 'Ms Ali', 'event_type' => 'birthday', 'date' => $this->day($u, 7), 'guests' => '40', 'status' => 'new'], $u)->refresh();
            $checks = [
                ['isb.gm', '/r/event_bookings/' . $b->id, ['Hall rent', 'Stage decoration', 'Take the payment', 'Confirm the event', 'Cancel the event']],
                ['isb.gm', '/r/enquiries/' . $e->id, ['Turn this enquiry into a booking', 'Make the booking']],
                ['isb.gm', '/banquets/orders', ['Khan wedding', 'Grand Hall']],
                ['isb.gm', '/banquets/billing', ['Khan wedding']],
                ['isb.gm', '/banquets/billing?open=1', ['Khan wedding']],
            ];
            foreach ($checks as [$who, $uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, $who);
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    /* ------------------------------------------------------------------ */
    /* 44. Accounting & Finance core (sub-phase 4.1)                        */
    /* ------------------------------------------------------------------ */

    private function acc(): \App\Services\AccountingService
    {
        return app(\App\Services\AccountingService::class);
    }

    /** Loads the standard chart and returns the accounts by code. */
    private function chartFixture(): array
    {
        $this->acc()->seedChart();
        $out = [];
        foreach (\App\Services\AccountingService::STANDARD_CHART as [$code]) {
            $out[$code] = $this->acc()->accountByCode($code);
        }
        return $out;
    }

    private function groupAccounting(): void
    {
        $this->group('44. Accounting & Finance: chart of accounts, vouchers, receipts, payments, expenses, ledger, bank book, trial balance, period closing (sub-phase 4.1)');

        $this->t('the nine Accounting features have real screens; voucher lines and closings are hidden; typed vouchers are refused', function () {
            foreach (['chart_of_accounts', 'ledger', 'journal_vouchers', 'receipts', 'payments', 'expenses', 'bank_cash_book', 'trial_balance', 'period_closing'] as $k) {
                if (!isset(Modules::BUILT['accounting.' . $k])) {
                    return 'accounting.' . $k . ' is not wired';
                }
            }
            foreach (['voucher_lines', 'period_locks'] as $k) {
                if (empty(Registers::all()[$k]['internal'])) {
                    return $k . ' must be internal';
                }
            }
            foreach (['vouchers', 'voucher_lines'] as $k) {
                if ($this->caught(fn () => app(RecordService::class)->validate(Registers::get($k), [], true)) === null) {
                    return $k . ' accepted a typed record';
                }
            }
            return true;
        });

        $this->t('chart: the standard chart loads once; codes are unique and well formed; the type is fixed once an account has entries', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $n = $this->acc()->seedChart();
            if ($n !== count(\App\Services\AccountingService::STANDARD_CHART) || $this->acc()->seedChart() !== 0) {
                return 'seed added ' . $n;
            }
            if ($this->caught(fn () => $this->mk('accounts', ['code' => '1000', 'name' => 'Again', 'type' => 'asset'], $u)) === null) {
                return 'a duplicate code was accepted';
            }
            if ($this->caught(fn () => $this->mk('accounts', ['code' => 'bad code!', 'name' => 'X', 'type' => 'asset'], $u)) === null) {
                return 'a bad code was accepted';
            }
            $c = $this->chartFixture();
            $this->acc()->post('journal', $this->day($u, 0), 'Opening', [['account' => (string) $c['1000']->id, 'debit' => 100], ['account' => (string) $c['3900']->id, 'credit' => 100]], null, $u);
            $reg = app(RecordService::class);
            return $this->caught(function () use ($reg, $c, $u) { $r = Registers::get('accounts'); $acct = $c['1000']->refresh(); return $reg->save($r, $acct, $reg->validate($r, ['code' => '1000', 'name' => 'Cash in Hand', 'type' => 'expense', 'bank' => '1', 'active' => '1'], false, $acct), $u); }) === null ? 'the type of an account with entries was changed' : true;
        }));

        $this->t('voucher rules: two lines, debit or credit (not both), equal totals, active accounts, no future date, a narration', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $c['1010']->fill(['data' => array_merge((array) $c['1010']->data, ['active' => false])])->save();
            $a = (string) $c['1000']->id;
            $b = (string) $c['4000']->id;
            $off = (string) $c['1010']->id;
            $today = $this->day($u, 0);
            $cases = [
                [$today, 'X', [['account' => $a, 'debit' => 100]], 'at least two'],
                [$today, 'X', [['account' => $a, 'debit' => 100, 'credit' => 100], ['account' => $b, 'credit' => 100]], 'not both'],
                [$today, 'X', [['account' => $a], ['account' => $b, 'credit' => 100]], 'not both'],
                [$today, 'X', [['account' => $a, 'debit' => 100], ['account' => $b, 'credit' => 90]], 'not equal'],
                [$today, 'X', [['account' => $off, 'debit' => 100], ['account' => $b, 'credit' => 100]], 'active account'],
                [$this->day($u, 1), 'X', [['account' => $a, 'debit' => 100], ['account' => $b, 'credit' => 100]], 'future'],
                [$today, ' ', [['account' => $a, 'debit' => 100], ['account' => $b, 'credit' => 100]], 'narration'],
            ];
            foreach ($cases as [$d, $n, $lines, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->acc()->post('journal', $d, $n, $lines, null, $u)), $needle) !== true) {
                    return 'accepted or wrong message for "' . $needle . '"';
                }
            }
            return true;
        }));

        $this->t('posting: a numbered voucher with its lines; balances follow the account type; the trial balance balances', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $v = $this->acc()->post('journal', $this->day($u, 0), 'Opening cash', [['account' => (string) $c['1000']->id, 'debit' => $this->cents('1000.00')], ['account' => (string) $c['3900']->id, 'credit' => $this->cents('1000.00')]], 'OB-1', $u);
            if (!str_starts_with((string) $v->data['number'], 'JV') || (int) $v->data['total'] !== $this->cents('1000.00') || count($this->acc()->lines($v)) !== 2) {
                return 'voucher ' . json_encode($v->data);
            }
            $this->acc()->post('journal', $this->day($u, 0), 'Second', [['account' => (string) $c['1000']->id, 'debit' => 500], ['account' => (string) $c['3900']->id, 'credit' => 500]], null, $u);
            if ($this->acc()->balance($c['1000']->refresh()) !== $this->cents('1000.00') + 500 || $this->acc()->balance($c['3900']->refresh()) !== $this->cents('1000.00') + 500) {
                return 'balances ' . $this->acc()->balance($c['1000']) . ' / ' . $this->acc()->balance($c['3900']);
            }
            $tb = $this->acc()->trialBalance($this->day($u, 0));
            return ($tb['debit'] === $tb['credit'] && $tb['debit'] === $this->cents('1000.00') + 500 && count($tb['rows']) === 2) ? true : 'trial balance ' . $tb['debit'] . ' / ' . $tb['credit'] . ' rows ' . count($tb['rows']);
        }));

        $this->t('receipt, payment and expense: right debit and credit; cash or bank only; an expense goes to an expense account; amount above zero', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $d = $this->day($u, 0);
            $s = $this->acc();
            $r = $s->cashVoucher('receipt', $d, $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', 'R-1', $u);
            $p = $s->cashVoucher('payment', $d, $c['1000'], $c['2000'], $this->cents('50.00'), 'Paid supplier', null, $u);
            $e = $s->cashVoucher('expense', $d, $c['1000'], $c['5200'], $this->cents('20.00'), 'Electricity', null, $u);
            if (!str_starts_with((string) $r->data['number'], 'RC') || !str_starts_with((string) $p->data['number'], 'PY') || !str_starts_with((string) $e->data['number'], 'EX')) {
                return 'numbers ' . $r->data['number'] . ' ' . $p->data['number'] . ' ' . $e->data['number'];
            }
            if ($s->balance($c['1000']->refresh()) !== $this->cents('230.00') || $s->balance($c['4000']->refresh()) !== $this->cents('300.00') || $s->balance($c['2000']->refresh()) !== -$this->cents('50.00') || $s->balance($c['5200']->refresh()) !== $this->cents('20.00')) {
                return 'balances cash ' . $s->balance($c['1000']) . ', revenue ' . $s->balance($c['4000']) . ', payable ' . $s->balance($c['2000']) . ', expense ' . $s->balance($c['5200']);
            }
            foreach ([
                [fn () => $s->cashVoucher('receipt', $d, $c['1100'], $c['4000'], 100, 'x', null, $u), 'cash or bank'],
                [fn () => $s->cashVoucher('expense', $d, $c['1000'], $c['1100'], 100, 'x', null, $u), 'expense account'],
                [fn () => $s->cashVoucher('payment', $d, $c['1000'], $c['1000'], 100, 'x', null, $u), 'different'],
                [fn () => $s->cashVoucher('payment', $d, $c['1000'], $c['2000'], 0, 'x', null, $u), 'more than zero'],
            ] as [$fn, $needle]) {
                if ($this->mustSay($this->caught($fn), $needle) !== true) {
                    return 'accepted or wrong message for "' . $needle . '"';
                }
            }
            return true;
        }));

        $this->t('reversal: swaps debit and credit in a new voucher, marks both, cannot be done twice or on a reversal', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $s = $this->acc();
            $v = $s->cashVoucher('receipt', $this->day($u, 0), $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', null, $u);
            $rev = $s->reverse($v->refresh(), $u);
            if ($s->balance($c['1000']->refresh()) !== 0 || $s->balance($c['4000']->refresh()) !== 0) {
                return 'balances not back to zero';
            }
            if (($v->refresh()->data['status'] ?? '') !== 'reversed' || ($rev->data['status'] ?? '') !== 'reversal' || (string) ($v->data['reversed_by'] ?? '') !== (string) $rev->id || (string) ($rev->data['reversal_of'] ?? '') !== (string) $v->id) {
                return 'statuses ' . json_encode([$v->data['status'] ?? '', $rev->data['status'] ?? '']);
            }
            foreach ([$v, $rev] as $x) {
                if ($this->mustSay($this->caught(fn () => $s->reverse($x->refresh(), $u)), 'posted voucher') !== true) {
                    return 'a ' . ($x->data['status'] ?? '') . ' voucher was reversed';
                }
            }
            return true;
        }));

        $this->t('ledger: opening balance, the entries of the period in order with a running balance, and the closing balance', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $s = $this->acc();
            $s->cashVoucher('receipt', $this->day($u, -5), $c['1000'], $c['4000'], $this->cents('100.00'), 'Old', null, $u);
            $s->cashVoucher('receipt', $this->day($u, -2), $c['1000'], $c['4000'], $this->cents('40.00'), 'Mid', null, $u);
            $s->cashVoucher('payment', $this->day($u, -1), $c['1000'], $c['2000'], $this->cents('15.00'), 'Out', null, $u);
            $led = $s->ledger($c['1000']->refresh(), $this->day($u, -3), $this->day($u, 0));
            if ($led['opening'] !== $this->cents('100.00') || count($led['rows']) !== 2 || $led['rows'][0]['debit'] !== $this->cents('40.00') || $led['rows'][1]['credit'] !== $this->cents('15.00')) {
                return 'ledger ' . json_encode(['o' => $led['opening'], 'n' => count($led['rows'])]);
            }
            return ($led['rows'][1]['running'] === $this->cents('125.00') && $led['closing'] === $this->cents('125.00')) ? true : 'running ' . $led['rows'][1]['running'] . ', closing ' . $led['closing'];
        }));

        $this->t('period closing: no voucher on or before the closing date; closing only forward and not beyond today; reopening lifts the last closing', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $s = $this->acc();
            $s->cashVoucher('receipt', $this->day($u, -5), $c['1000'], $c['4000'], 100, 'Before', null, $u);
            $s->closePeriod($this->day($u, -3), 'March', $u);
            if ($s->closedThrough() !== $this->day($u, -3)) {
                return 'closed through ' . $s->closedThrough();
            }
            foreach ([-5, -3] as $back) {
                if ($this->mustSay($this->caught(fn () => $s->cashVoucher('receipt', $this->day($u, $back), $c['1000'], $c['4000'], 100, 'Late', null, $u)), 'closed through') !== true) {
                    return 'a voucher dated ' . $back . ' days ago was accepted in a closed period';
                }
            }
            $s->cashVoucher('receipt', $this->day($u, -2), $c['1000'], $c['4000'], 100, 'Open', null, $u);
            if ($this->mustSay($this->caught(fn () => $s->closePeriod($this->day($u, -4), null, $u)), 'already closed') !== true) {
                return 'an earlier closing was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $s->closePeriod($this->day($u, 1), null, $u)), 'beyond today') !== true) {
                return 'a closing in the future was accepted';
            }
            $s->closePeriod($this->day($u, -1), null, $u);
            if ($s->reopen($u) !== $this->day($u, -1) || $s->closedThrough() !== $this->day($u, -3)) {
                return 'reopen gave ' . $s->closedThrough();
            }
            $s->reopen($u);
            return $this->mustSay($this->caught(fn () => $s->reopen($u)), 'Nothing is closed');
        }));

        $this->t('bank & cash book and dashboard facts: balances of cash and bank accounts only; counts of accounts and vouchers', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $s = $this->acc();
            $s->cashVoucher('receipt', $this->day($u, 0), $c['1000'], $c['4000'], $this->cents('70.00'), 'Cash in', null, $u);
            $s->cashVoucher('receipt', $this->day($u, 0), $c['1010'], $c['4100'], $this->cents('30.00'), 'Bank in', null, $u);
            $book = $s->bankBook();
            $codes = array_map(fn ($b) => $b['account']->data['code'], $book);
            if ($codes !== ['1000', '1010']) {
                return 'bank accounts ' . json_encode($codes);
            }
            $fx = $s->facts($u);
            return ($fx['cash'] === $this->cents('100.00') && $fx['accounts'] === count(\App\Services\AccountingService::STANDARD_CHART) && $fx['vouchers'] === 2 && $fx['closed'] === null) ? true : 'facts ' . json_encode($fx);
        }));

        $this->t('the other hotel sees none of these accounts or vouchers', fn () => $this->rolled(function () {
            $regs = ['accounts', 'vouchers', 'voucher_lines', 'period_locks'];
            $this->actAs('palminn.owner');
            $before = Record::query()->whereIn('register', $regs)->count();
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $this->acc()->cashVoucher('receipt', $this->day($u, 0), $c['1000'], $c['4000'], 100, 'X', null, $u);
            $this->acc()->closePeriod($this->day($u, -1), null, $u);
            $this->actAs('palminn.owner');
            $after = Record::query()->whereIn('register', $regs)->count();
            return $before === $after ? true : 'the other hotel sees ' . ($after - $before) . ' more records';
        }));

        $this->t('role defaults: the chief accountant manages (reverses, closes); the accountant posts but cannot approve; the front desk has no access', function () {
            foreach ([['chief_accountant', 'approve', true], ['accountant', 'add', true], ['accountant', 'approve', false], ['front_desk_agent', 'view', false]] as [$role, $act, $want]) {
                if (\App\Support\PermissionDefaults::allows($role, 'mod_accounting', $act) !== $want) {
                    return $role . ' ' . $act . ' should be ' . ($want ? 'allowed' : 'refused');
                }
            }
            return true;
        });
    }

    private function groupHttpAccounting(): void
    {
        $this->group('45. Pages of sub-phase 4.1 (real requests, nothing is kept)');
        foreach (['accounts' => 'Chart of accounts', 'vouchers' => 'Journal vouchers'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        foreach (['voucher_lines', 'period_locks'] as $reg) {
            $this->page('the hidden register ' . $reg . ' is not a page', '/r/' . $reg, 'chainA.owner', [404, 405]);
        }
        foreach (['chart' => 'Chart of accounts', 'ledger' => 'Ledger', 'bank-book' => 'Bank &amp; Cash Book', 'trial-balance' => 'Trial balance', 'journal' => 'New journal voucher', 'receipts' => 'Receipts', 'payments' => 'Payments', 'expenses' => 'Expenses', 'period' => 'Period closing'] as $uri => $label) {
            $this->page($label . ' page opens', '/accounting/' . $uri, 'isb.gm', [200], [$label]);
        }
        $this->page('the front desk agent has no access to the ledger', '/accounting/ledger', 'isb.frontdesk', [403]);
        $this->page('Ledger tile entry goes to its page', '/m/accounting/ledger', 'chainA.owner', [302], [], [], '/accounting/ledger');
        $this->page('Chart of Accounts tile entry goes to the real screen', '/m/accounting/chart_of_accounts', 'chainA.owner', [302], [], [], '/r/accounts');
        $this->page('Accounting dashboard shows real counts', '/m/accounting', 'chainA.owner', [200], ['Vouchers this month']);

        $this->t('a voucher page, the ledger, the bank book and the trial balance show the data and buttons that fit', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $v = $this->acc()->cashVoucher('receipt', $this->day($u, 0), $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', 'R-1', $u);
            $checks = [
                ['isb.gm', '/r/vouchers/' . $v->id, ['Room Revenue', 'Cash in Hand', 'Reverse this voucher']],
                ['isb.gm', '/accounting/ledger?account=' . $c['1000']->id, [(string) $v->data['number'], 'Closing balance']],
                ['isb.gm', '/accounting/bank-book', ['Cash in Hand', 'Bank Account', 'Open the book']],
                ['isb.gm', '/accounting/trial-balance', ['Room Revenue', 'The books balance.']],
                ['isb.gm', '/accounting/receipts', [(string) $v->data['number'], 'Received into']],
                ['isb.gm', '/accounting/period', ['Nothing is closed yet']],
            ];
            foreach ($checks as [$who, $uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, $who);
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function fin(): \App\Services\FinanceReportService
    {
        return app(\App\Services\FinanceReportService::class);
    }

    private function groupFinance(): void
    {
        $this->group('46. Financial reports: Profit & Loss, Income & Expenditure, Balance Sheet, Tax, Budgets, Cash Flow 1-year and 3-year (sub-phase 4.2)');

        $this->t('the seven report features have real screens; Tax Rates and Budgets are registers you can type into', function () {
            foreach (['profit_loss', 'income_expenditure', 'balance_sheet', 'tax', 'budgets', 'cash_flow_1_year', 'cash_flow_3_year'] as $k) {
                if (!isset(Modules::BUILT['accounting.' . $k])) {
                    return 'accounting.' . $k . ' is not wired';
                }
            }
            foreach (['tax_rates', 'budgets'] as $k) {
                if (!isset(Registers::all()[$k]) || !empty(Registers::all()[$k]['internal'])) {
                    return $k . ' must be a normal register';
                }
            }
            return true;
        });

        $this->t('Profit & Loss: income minus expenses for the period, with the period before it; journal entries count too', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $s = $this->acc();
            $s->cashVoucher('receipt', $this->day($u, 0), $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', null, $u);
            $s->cashVoucher('expense', $this->day($u, 0), $c['1000'], $c['5200'], $this->cents('20.00'), 'Electricity', null, $u);
            $s->cashVoucher('receipt', $this->day($u, -1), $c['1000'], $c['4000'], $this->cents('100.00'), 'Yesterday', null, $u);
            $s->post('journal', $this->day($u, 0), 'Room on account', [['account' => (string) $c['1100']->id, 'debit' => $this->cents('70.00')], ['account' => (string) $c['4000']->id, 'credit' => $this->cents('70.00')]], null, $u);
            $pl = $this->fin()->profitLoss($this->day($u, 0), $this->day($u, 0));
            if ($pl['income_total'] !== $this->cents('370.00') || $pl['expense_total'] !== $this->cents('20.00') || $pl['net'] !== $this->cents('350.00')) {
                return 'today ' . $pl['income_total'] . ' / ' . $pl['expense_total'] . ' / ' . $pl['net'];
            }
            if ($pl['prev_to'] !== $this->day($u, -1) || $pl['prev_income_total'] !== $this->cents('100.00') || $pl['prev_net'] !== $this->cents('100.00')) {
                return 'before ' . $pl['prev_from'] . '..' . $pl['prev_to'] . ' ' . $pl['prev_income_total'];
            }
            return (count($pl['income']) === 1 && count($pl['expense']) === 1) ? true : 'rows ' . count($pl['income']) . '/' . count($pl['expense']);
        }));

        $this->t('Income & Expenditure: cash basis, only receipts, payments and expenses; a journal entry is left out', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $s = $this->acc();
            $d = $this->day($u, 0);
            $s->cashVoucher('receipt', $d, $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', null, $u);
            $s->cashVoucher('payment', $d, $c['1000'], $c['2000'], $this->cents('50.00'), 'Paid supplier', null, $u);
            $s->cashVoucher('expense', $d, $c['1000'], $c['5200'], $this->cents('20.00'), 'Electricity', null, $u);
            $s->post('journal', $d, 'Room on account', [['account' => (string) $c['1100']->id, 'debit' => $this->cents('70.00')], ['account' => (string) $c['4000']->id, 'credit' => $this->cents('70.00')]], null, $u);
            $ie = $this->fin()->incomeExpenditure($d, $d);
            if ($ie['income_total'] !== $this->cents('300.00') || $ie['expenditure_total'] !== $this->cents('70.00') || $ie['surplus'] !== $this->cents('230.00')) {
                return $ie['income_total'] . ' / ' . $ie['expenditure_total'] . ' / ' . $ie['surplus'];
            }
            return (count($ie['income']) === 1 && count($ie['expenditure']) === 2) ? true : 'rows ' . count($ie['income']) . '/' . count($ie['expenditure']);
        }));

        $this->t('Balance Sheet: assets equal liabilities plus equity plus profit to date; an earlier date leaves out later entries', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $s = $this->acc();
            $d = $this->day($u, 0);
            $s->post('journal', $d, 'Opening cash', [['account' => (string) $c['1000']->id, 'debit' => $this->cents('1000.00')], ['account' => (string) $c['3900']->id, 'credit' => $this->cents('1000.00')]], null, $u);
            $s->cashVoucher('receipt', $d, $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', null, $u);
            $s->cashVoucher('expense', $d, $c['1000'], $c['5200'], $this->cents('20.00'), 'Electricity', null, $u);
            $bs = $this->fin()->balanceSheet($d);
            if ($bs['assets_total'] !== $this->cents('1280.00') || $bs['liabilities_total'] !== 0 || $bs['profit'] !== $this->cents('280.00') || $bs['equity_total'] !== $this->cents('1280.00') || !$bs['balanced']) {
                return 'today ' . $bs['assets_total'] . ' / ' . $bs['liabilities_total'] . ' / ' . $bs['profit'] . ' / ' . $bs['equity_total'];
            }
            $old = $this->fin()->balanceSheet($this->day($u, -1));
            return ($old['assets_total'] === 0 && $old['balanced'] && $old['equity_total'] === 0) ? true : 'yesterday ' . $old['assets_total'];
        }));

        $this->t('Tax: rates are checked; the report follows the movement of the tax accounts (collected, paid, payable)', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $in = $this->mk('accounts', ['code' => '1400', 'name' => 'Input Tax', 'type' => 'asset', 'active' => '1'], $u);
            $bad = [
                [['name' => 'X', 'rate' => 'abc', 'kind' => 'output', 'account' => (string) $c['2100']->id, 'active' => '1'], 'percentage'],
                [['name' => 'X', 'rate' => '120', 'kind' => 'output', 'account' => (string) $c['2100']->id, 'active' => '1'], 'percentage'],
                [['name' => 'X', 'rate' => '16', 'kind' => 'output', 'account' => (string) $c['1000']->id, 'active' => '1'], 'liability'],
                [['name' => 'X', 'rate' => '5', 'kind' => 'input', 'account' => (string) $c['2100']->id, 'active' => '1'], 'asset'],
            ];
            foreach ($bad as [$in2, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('tax_rates', $in2, $u)), $needle) !== true) {
                    return 'accepted or wrong message for "' . $needle . '"';
                }
            }
            $this->mk('tax_rates', ['name' => 'Sales tax', 'rate' => '16', 'kind' => 'output', 'account' => (string) $c['2100']->id, 'active' => '1'], $u);
            $this->mk('tax_rates', ['name' => 'Input tax', 'rate' => '5', 'kind' => 'input', 'account' => (string) $in->id, 'active' => '1'], $u);
            $d = $this->day($u, 0);
            $this->acc()->post('journal', $d, 'Sale with tax', [['account' => (string) $c['1000']->id, 'debit' => $this->cents('116.00')], ['account' => (string) $c['4000']->id, 'credit' => $this->cents('100.00')], ['account' => (string) $c['2100']->id, 'credit' => $this->cents('16.00')]], null, $u);
            $this->acc()->post('journal', $d, 'Purchase with tax', [['account' => (string) $in->id, 'debit' => $this->cents('5.00')], ['account' => (string) $c['1000']->id, 'credit' => $this->cents('5.00')]], null, $u);
            $tx = $this->fin()->taxReport($d, $d);
            if ($tx['output'] !== $this->cents('16.00') || $tx['input'] !== $this->cents('5.00') || $tx['payable'] !== $this->cents('11.00') || count($tx['rows']) !== 2) {
                return $tx['output'] . ' / ' . $tx['input'] . ' / ' . $tx['payable'] . ' rows ' . count($tx['rows']);
            }
            $none = $this->fin()->taxReport($this->day($u, -3), $this->day($u, -2));
            return $none['payable'] === 0 ? true : 'an empty period shows ' . $none['payable'];
        }));

        $this->t('Budgets: one per account and year; only income or expense accounts; budget against actual by year and by month', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $d = $this->day($u, 0);
            $year = substr($d, 0, 4);
            $month = (int) substr($d, 5, 2);
            $months = fn (string $amount) => array_reduce(range(1, 12), function ($a, $i) use ($amount, $month) { $a['m' . str_pad((string) $i, 2, '0', STR_PAD_LEFT)] = $i === $month ? $amount : '0.00'; return $a; }, []);
            $b = $this->mk('budgets', array_merge(['year' => $year, 'account' => (string) $c['4000']->id], $months('1000.00')), $u);
            if (strpos((string) $b->title, 'Room Revenue') === false || strpos((string) $b->title, $year) === false) {
                return 'budget title "' . $b->title . '"';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('budgets', array_merge(['year' => $year, 'account' => (string) $c['4000']->id], $months('5.00')), $u)), 'already a budget') !== true) {
                return 'a second budget for the same account and year was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('budgets', array_merge(['year' => $year, 'account' => (string) $c['1000']->id], $months('5.00')), $u)), 'income or expense') !== true) {
                return 'a budget for a cash account was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('budgets', array_merge(['year' => '99', 'account' => (string) $c['4100']->id], $months('5.00')), $u)), 'four digits') !== true) {
                return 'a bad year was accepted';
            }
            $this->acc()->cashVoucher('receipt', $d, $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', null, $u);
            foreach ([null, $month] as $m) {
                $r = $this->fin()->budgetVsActual((int) $year, $m);
                $row = $r['rows'][0] ?? null;
                if (!$row || count($r['rows']) !== 1 || $row['budget'] !== $this->cents('1000.00') || $row['actual'] !== $this->cents('300.00') || $row['variance'] !== -$this->cents('700.00') || $row['used'] !== 30.0) {
                    return 'month ' . var_export($m, true) . ': ' . json_encode($row ? [$row['budget'], $row['actual'], $row['variance'], $row['used']] : null);
                }
            }
            $other = $this->fin()->budgetVsActual((int) $year, $month === 1 ? 2 : 1);
            return ($other['rows'][0]['budget'] === 0 && $other['rows'][0]['actual'] === 0) ? true : 'another month shows ' . json_encode($other['rows'][0]['budget']);
        }));

        $this->t('Cash Flow: past periods use what moved in cash and bank, future periods use the budgets; each opening is the last closing', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $d = $this->day($u, 0);
            $year = (int) substr($d, 0, 4);
            $next = (string) ($year + 1);
            $c0 = ['m01' => '500.00'];
            $zero = array_fill_keys(['m02', 'm03', 'm04', 'm05', 'm06', 'm07', 'm08', 'm09', 'm10', 'm11', 'm12'], '0.00');
            $this->mk('budgets', array_merge(['year' => $next, 'account' => (string) $c['4000']->id], $c0, $zero), $u);
            $this->mk('budgets', array_merge(['year' => $next, 'account' => (string) $c['5200']->id], ['m01' => '200.00'], $zero), $u);
            $this->acc()->cashVoucher('receipt', $d, $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', null, $u);
            $this->acc()->cashVoucher('expense', $d, $c['1000'], $c['5200'], $this->cents('20.00'), 'Electricity', null, $u);
            $one = $this->fin()->cashFlow($year, 1, 'month', $u);
            if (count($one['periods']) !== 12) {
                return 'a one-year flow has ' . count($one['periods']) . ' periods';
            }
            $cur = $one['periods'][(int) substr($d, 5, 2) - 1];
            if ($cur['in'] !== $this->cents('300.00') || $cur['out'] !== $this->cents('20.00') || $cur['closing'] - $cur['opening'] !== $this->cents('280.00')) {
                return 'this month ' . json_encode($cur);
            }
            $three = $this->fin()->cashFlow($year, 3, 'quarter', $u);
            if (count($three['periods']) !== 12) {
                return 'a three-year flow has ' . count($three['periods']) . ' periods';
            }
            $prev = null;
            $byLabel = [];
            foreach ($three['periods'] as $p) {
                if ($prev !== null && $p['opening'] !== $prev['closing']) {
                    return 'opening of ' . $p['label'] . ' is not the closing before it';
                }
                if ($p['closing'] !== $p['opening'] + $p['in'] - $p['out']) {
                    return 'closing of ' . $p['label'] . ' does not add up';
                }
                $byLabel[$p['label']] = $p;
                $prev = $p;
            }
            $q1 = $byLabel['Q1 ' . $next] ?? null;
            $q2 = $byLabel['Q2 ' . $next] ?? null;
            if (!$q1 || $q1['source'] !== 'budget' || $q1['in'] !== $this->cents('500.00') || $q1['out'] !== $this->cents('200.00')) {
                return 'Q1 of next year ' . json_encode($q1);
            }
            return ($q2 && $q2['source'] === 'no budget' && $q2['in'] === 0 && $q2['out'] === 0 && $q2['closing'] === $q2['opening']) ? true : 'Q2 of next year ' . json_encode($q2);
        }));
    }

    private function groupHttpFinance(): void
    {
        $this->group('47. Pages of sub-phase 4.2 (real requests, nothing is kept)');
        foreach (['profit-loss' => 'Profit &amp; Loss', 'income-expenditure' => 'Income &amp; Expenditure', 'balance-sheet' => 'Balance Sheet', 'tax' => 'Tax', 'budget-report' => 'Budget against actual', 'cash-flow-1-year' => 'Cash flow, 1 year', 'cash-flow-3-year' => 'Cash flow, 3 years'] as $uri => $label) {
            $this->page($label . ' page opens', '/accounting/' . $uri, 'isb.gm', [200], [$label]);
        }
        foreach (['tax_rates' => 'Tax rates', 'budgets' => 'Budgets'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the front desk agent has no access to the Balance Sheet', '/accounting/balance-sheet', 'isb.frontdesk', [403]);
        $this->page('Profit & Loss tile entry goes to its page', '/m/accounting/profit_loss', 'chainA.owner', [302], [], [], '/accounting/profit-loss');
        $this->page('Budgets tile entry goes to the real screen', '/m/accounting/budgets', 'chainA.owner', [302], [], [], '/r/budgets');

        $this->t('the reports show real figures, and the front desk agent is refused every one of them', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $d = $this->day($u, 0);
            $this->acc()->cashVoucher('receipt', $d, $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', null, $u);
            $this->acc()->cashVoucher('expense', $d, $c['1000'], $c['5200'], $this->cents('20.00'), 'Electricity', null, $u);
            $q = '?from=' . $d . '&to=' . $d;
            $checks = [
                ['isb.gm', '/accounting/profit-loss' . $q, ['Room Revenue', 'Utilities', 'Net profit']],
                ['isb.gm', '/accounting/income-expenditure' . $q, ['Room Revenue', 'Total received', 'Surplus']],
                ['isb.gm', '/accounting/balance-sheet?as_of=' . $d, ['Cash in Hand', 'Total assets', 'The balance sheet balances.']],
                ['isb.gm', '/accounting/tax' . $q, ['Tax payable']],
                ['isb.gm', '/accounting/budget-report', ['Profit']],
                ['isb.gm', '/accounting/cash-flow-1-year', ['Opening', 'Cash in']],
                ['isb.gm', '/accounting/cash-flow-3-year?year=' . substr($d, 0, 4), ['Q1 ' . substr($d, 0, 4), 'Total']],
            ];
            foreach ($checks as [$who, $uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, $who);
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
                if ($this->http($uri, 'isb.frontdesk')[0] !== 403) {
                    return $uri . ' is open to the front desk agent';
                }
            }
            return true;
        }));
    }

    private function bridge(): \App\Services\BookPostingService
    {
        return app(\App\Services\BookPostingService::class);
    }

    private function assetSvc(): \App\Services\FixedAssetService
    {
        return app(\App\Services\FixedAssetService::class);
    }

    private function voucherOf(Record $posting): Record
    {
        return Record::query()->where('register', 'vouchers')->findOrFail($posting->data['voucher']);
    }

    /** A checked-out guest whose folio is closed: window A has a room night (100) and food (20), paid 100 cash and 20 card. @return array{0:Record,1:Record,2:array} */
    private function closedStay(User $u, bool $company = false): array
    {
        $f = $this->roomsFixture($u);
        [$r, $folio] = $this->inHouse($u, $f);
        $b = $this->bill();
        $corp = null;
        if ($company) {
            $corp = $this->mk('corporate_accounts', ['code' => 'ACME', 'name' => 'Acme Ltd', 'credit_limit' => '1000.00', 'active' => '1'], $u);
            $r->fill(['data' => array_merge((array) $r->data, ['corporate' => (string) $corp->id])])->save();
        }
        $b->postCharge($folio, 'A', 'Room night', 'room', $this->cents('100.00'), null, $u);
        $b->postCharge($folio, 'A', 'Dinner', 'food', $this->cents('20.00'), null, $u);
        $b->pay($folio, 'A', 'payment', 'cash', $this->cents('100.00'), '', null, $u);
        $b->pay($folio, 'A', 'payment', 'card', $this->cents('20.00'), '', null, $u);
        if ($company) {
            $b->postCharge($folio, 'B', 'Company dinner', 'food', $this->cents('40.00'), null, $u);
            $b->pay($folio, 'B', 'payment', 'other', $this->cents('40.00'), '', null, $u);
        }
        $this->fd()->checkOut($r->refresh(), $u);
        $inv = $b->closeFolio($folio->refresh(), $u);
        return [$corp, $folio->refresh(), $inv];
    }

    private function groupBooks(): void
    {
        $this->group('48. Invoices, Credit Notes, Supplier Bills, City Ledger, Fixed Assets and Consolidation (sub-phase 4.3)');

        $this->t('the six features have real screens; Postings are program-made, Fixed Assets can be typed', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            foreach (['invoices', 'credit_notes', 'supplier_bills', 'city_ledger', 'fixed_assets', 'consolidation'] as $k) {
                if (!isset(Modules::BUILT['accounting.' . $k])) {
                    return 'accounting.' . $k . ' is not wired';
                }
            }
            if (empty(Registers::all()['postings']['internal']) || !empty(Registers::all()['fixed_assets']['internal'])) {
                return 'postings must be internal and fixed_assets a normal register';
            }
            $typed = $this->caught(fn () => $this->mk('postings', ['kind' => 'invoice', 'source' => 'invoices', 'source_id' => '1', 'voucher' => '1', 'date' => $this->day($u, 0), 'amount' => '1.00', 'party' => '', 'receivable' => ''], $u));
            return $typed === null ? 'a typed posting was accepted' : true;
        }));

        $this->t('Invoice: posted with what was paid (cash, card), revenue by category; once only; a reversed voucher lets it be posted again', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            [, , $inv] = $this->closedStay($u);
            $inv = $inv[0];
            $b = $this->bridge();
            $p = $b->postInvoice($inv, $u);
            $a = $this->acc();
            $got = [$a->balance($c['1000']), $a->balance($c['1010']), $a->balance($c['4000']), $a->balance($c['4100']), $a->balance($c['1100'])];
            if ($got !== [$this->cents('100.00'), $this->cents('20.00'), $this->cents('100.00'), $this->cents('20.00'), 0]) {
                return 'balances ' . json_encode($got);
            }
            if ($this->mustSay($this->caught(fn () => $b->postInvoice($inv->refresh(), $u)), 'already posted') !== true) {
                return 'posted twice';
            }
            $a->reverse($this->voucherOf($p), $u);
            if (isset($b->postedMap('invoice')[(string) $inv->id])) {
                return 'still counted as posted after the voucher was reversed';
            }
            $b->postInvoice($inv->refresh(), $u);
            return $a->balance($c['4000']) === $this->cents('100.00') ? true : 'revenue after posting again ' . $a->balance($c['4000']);
        }));

        $this->t('Credit note: the invoice must be posted first; then debit Other Revenue, credit the receivable', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            [, , $inv] = $this->closedStay($u);
            $inv = $inv[0];
            $note = $this->bill()->creditNote($inv->refresh(), $this->cents('40.00'), 'Noisy room', $u);
            $b = $this->bridge();
            if ($this->mustSay($this->caught(fn () => $b->postCreditNote($note, $u)), 'Post the invoice') !== true) {
                return 'a credit note was posted before its invoice';
            }
            $b->postInvoice($inv->refresh(), $u);
            $b->postCreditNote($note->refresh(), $u);
            if ($this->mustSay($this->caught(fn () => $b->postCreditNote($note->refresh(), $u)), 'already posted') !== true) {
                return 'credit note posted twice';
            }
            $a = $this->acc();
            return ($a->balance($c['4300']) === -$this->cents('40.00') && $a->balance($c['1100']) === -$this->cents('40.00')) ? true : '4300 ' . $a->balance($c['4300']) . ', 1100 ' . $a->balance($c['1100']);
        }));

        $this->t('City ledger: a company window paid "Other" is owed by the company; receipts and credit notes reduce it; nobody pays more than owed', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            [$corp, , $invs] = $this->closedStay($u, true);
            $b = $this->bridge();
            $invB = null;
            foreach ($invs as $i) {
                $i->data['window'] === 'B' ? $invB = $i : $b->postInvoice($i, $u);
            }
            if (!$invB) {
                return 'there is no invoice for window B';
            }
            $b->postInvoice($invB, $u);
            $cl = $b->cityLedger();
            if (count($cl['rows']) !== 1 || $cl['rows'][0]['billed'] !== $this->cents('40.00') || $cl['balance'] !== $this->cents('40.00') || $cl['book'] !== $this->cents('40.00')) {
                return 'after the invoice ' . json_encode([count($cl['rows']), $cl['balance'], $cl['book']]);
            }
            $b->cityReceipt($corp, $this->day($u, 0), $this->cents('15.00'), 'bank', 'TT-1', $u);
            if ($this->mustSay($this->caught(fn () => $b->cityReceipt($corp, $this->day($u, 0), $this->cents('30.00'), 'bank', null, $u)), 'At most') !== true) {
                return 'a receipt above what is owed was accepted';
            }
            $note = $this->bill()->creditNote($invB->refresh(), $this->cents('5.00'), 'Late dessert', $u);
            $b->postCreditNote($note, $u);
            $cl = $b->cityLedger();
            $row = $cl['rows'][0] ?? null;
            if (!$row || $row['received'] !== $this->cents('15.00') || $row['credited'] !== $this->cents('5.00') || $row['balance'] !== $this->cents('20.00') || $cl['book'] !== $this->cents('20.00')) {
                return 'final ' . json_encode($row ? [$row['received'], $row['credited'], $row['balance']] : null) . ' book ' . $cl['book'];
            }
            // the bank also holds the 20.00 card payment of window A (posted with its invoice) besides the 15.00 receipt
            return $this->acc()->balance($c['1010']) === $this->cents('35.00') ? true : 'bank ' . $this->acc()->balance($c['1010']);
        }));

        $this->t('Supplier bill and payments: the bill goes to stores and payables, a payment only after its bill; "post all" does the rest', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            [$sup, $main, , $rice] = $this->buyFixture($u);
            $po = $this->approvedOrder($u, $sup, $main, $rice);
            $this->pur()->receive($po, [(string) $this->lineOf($po, $rice)->id => '40'], [], null, $u);
            $bill = $this->mk('supplier_bills', ['supplier' => $sup->id, 'po' => $po->id, 'bill_date' => $this->day($u, 0), 'bill_number' => 'INV-1', 'amount' => '60.00'], $u)->refresh();
            $pay1 = $this->pur()->pay($bill->refresh(), $this->cents('25.00'), 'cash', 'R-1', $u);
            $b = $this->bridge();
            if ($this->mustSay($this->caught(fn () => $b->postSupplierPayment($pay1, $u)), 'Post the supplier bill') !== true) {
                return 'a payment was posted before its bill';
            }
            $b->postBill($bill->refresh(), $u);
            $b->postSupplierPayment($pay1->refresh(), $u);
            $a = $this->acc();
            if ($a->balance($c['1200']) !== $this->cents('60.00') || $a->balance($c['2000']) !== $this->cents('35.00') || $a->balance($c['1000']) !== -$this->cents('25.00')) {
                return 'balances ' . json_encode([$a->balance($c['1200']), $a->balance($c['2000']), $a->balance($c['1000'])]);
            }
            $this->pur()->pay($bill->refresh(), $this->cents('10.00'), 'bank', 'R-2', $u);
            $r = $b->postAll(['supplier_bills', 'supplier_payments'], $u);
            if ($r['posted'] !== 1 || $r['failed'] !== []) {
                return 'post all: ' . json_encode($r);
            }
            return ($a->balance($c['2000']) === $this->cents('25.00') && $a->balance($c['1010']) === -$this->cents('10.00')) ? true : 'after post all ' . $a->balance($c['2000']) . ' / ' . $a->balance($c['1010']);
        }));

        $this->t('Fixed Assets: form rules, purchase, monthly depreciation that ends exactly at cost less residual, disposal with loss or gain', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            $today = $this->day($u, 0);
            $d = $this->day($u, -70);
            $base = ['code' => 'FA-1', 'name' => 'Generator', 'category' => 'equipment', 'purchase_date' => $d, 'cost' => '1200.00', 'residual' => '0.00', 'life_months' => '12'];
            foreach ([['cost' => '0.00'], ['residual' => '2000.00'], ['life_months' => 'abc'], ['life_months' => '0'], ['category' => 'spaceship']] as $over) {
                if ($this->caught(fn () => $this->mk('fixed_assets', array_merge($base, ['code' => 'FA-X'], $over), $u)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            $a = $this->mk('fixed_assets', $base, $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $this->mk('fixed_assets', $base, $u)), 'already used') !== true) {
                return 'a duplicate code was accepted';
            }
            $s = $this->assetSvc();
            if ($this->mustSay($this->caught(fn () => $s->depreciate($a, null, $u)), 'Post the purchase') !== true) {
                return 'depreciation before the purchase';
            }
            $bank = $this->acc()->accountByCode('1010');
            $s->purchase($a->refresh(), (string) $bank->id, $d, $u);
            if ($this->mustSay($this->caught(fn () => $s->purchase($a->refresh(), (string) $bank->id, $d, $u)), 'already posted') !== true) {
                return 'purchase posted twice';
            }
            $acc = $this->acc();
            if ($acc->balance($c['1500']) !== $this->cents('1200.00') || $acc->balance($bank) !== -$this->cents('1200.00')) {
                return 'purchase balances ' . $acc->balance($c['1500']) . ' / ' . $acc->balance($bank);
            }
            $end = \App\Services\FixedAssetService::lastMonthEnd($today);
            $n = $s->monthsDue($a->refresh(), $end);
            $due = $s->cumulative($a, $n);
            if ($n < 2 || $due !== $n * $this->cents('100.00')) {
                return 'months ' . $n . ' amount ' . $due;
            }
            if ($this->mustSay($this->caught(fn () => $s->depreciate($a->refresh(), substr($end, 0, 8) . '15', $u)), 'month-end') !== true) {
                return 'a mid-month depreciation date was accepted';
            }
            $future = \App\Services\FixedAssetService::monthEnd(date('Y-m-d', strtotime($today . ' +40 days')));
            if ($this->mustSay($this->caught(fn () => $s->depreciate($a->refresh(), $future, $u)), 'not come yet') !== true) {
                return 'a future month-end was accepted';
            }
            $v = $s->depreciate($a->refresh(), null, $u);
            $dep5800 = $this->acc()->accountByCode('5800');
            $dep1590 = $this->acc()->accountByCode('1590');
            if (!$v || $acc->balance($dep5800) !== $due || $acc->balance($dep1590) !== -$due || (int) $a->refresh()->data['depreciated'] !== $due) {
                return 'depreciation voucher or balances wrong';
            }
            if ($s->depreciate($a->refresh(), null, $u) !== null) {
                return 'depreciated twice for the same months';
            }
            $m = $this->mustSay($this->caught(fn () => $s->dispose($a->refresh(), $today, $this->cents('500.00'), '', $u)), 'cash or to the bank');
            if ($m !== true) {
                return $m;
            }
            $s->dispose($a->refresh(), $today, $this->cents('500.00'), 'cash', $u);
            $loss = $this->cents('1200.00') - $due - $this->cents('500.00');
            if ($acc->balance($c['1500']) !== 0 || $acc->balance($dep1590) !== 0 || $acc->balance($c['1000']) !== $this->cents('500.00') || $acc->balance($c['5900']) !== $loss || ($a->refresh()->data['status'] ?? '') !== 'disposed') {
                return 'disposal: 1500 ' . $acc->balance($c['1500']) . ', 1590 ' . $acc->balance($dep1590) . ', cash ' . $acc->balance($c['1000']) . ', loss ' . $acc->balance($c['5900']) . ' expected ' . $loss;
            }
            if ($this->mustSay($this->caught(fn () => $s->dispose($a->refresh(), $today, 0, '', $u)), 'already disposed') !== true) {
                return 'disposed twice';
            }
            // a small asset that is fully depreciated and sold at a gain
            $g = $this->mk('fixed_assets', ['code' => 'FA-2', 'name' => 'Safe', 'category' => 'furniture', 'purchase_date' => $d, 'cost' => '100.00', 'residual' => '20.00', 'life_months' => '1'], $u)->refresh();
            $s->purchase($g, (string) $bank->id, $d, $u);
            $s->depreciate($g->refresh(), null, $u);
            if ($s->netBook($g->refresh()) !== $this->cents('20.00')) {
                return 'the safe is worth ' . $s->netBook($g) . ' after its only month';
            }
            $s->dispose($g->refresh(), $today, $this->cents('50.00'), 'bank', $u);
            if ($acc->balance($c['4300']) !== $this->cents('30.00')) {
                return 'gain on disposal ' . $acc->balance($c['4300']);
            }
            // the last asset: not depreciated yet, so it cannot be disposed of; "depreciate all" catches it up
            $h = $this->mk('fixed_assets', ['code' => 'FA-3', 'name' => 'Sofa set', 'category' => 'furniture', 'purchase_date' => $d, 'cost' => '600.00', 'residual' => '0.00', 'life_months' => '24'], $u)->refresh();
            $s->purchase($h, 'payable', $d, $u);
            if ($this->mustSay($this->caught(fn () => $s->dispose($h->refresh(), $today, 0, '', $u)), 'Run depreciation') !== true) {
                return 'disposal with depreciation pending';
            }
            $r = $s->depreciateAll(null, $u);
            if ($r['posted'] !== 1 || $r['failed'] !== [] || $acc->balance($c['2000']) !== $this->cents('600.00')) {
                return 'depreciate all ' . json_encode($r) . ', payable ' . $acc->balance($c['2000']);
            }
            return app(\App\Services\FinanceReportService::class)->balanceSheet($today)['balanced'] ? true : 'the balance sheet does not balance';
        }));

        $this->t('Consolidation: every property side by side, the group is their sum, whichever property is chosen', fn () => $this->rolled(function () {
            // accounts made while no property is chosen are shared by every property of the hotel account
            $u = $this->user('chainA.owner');
            $this->ctx()->initForUser($u, null, null);
            app(RecordService::class)->flushCache();
            $c = $this->chartFixture();
            $u = $this->atProperty('chainA.owner', 'isb');
            $d = $this->day($u, 0);
            $this->acc()->cashVoucher('receipt', $d, $c['1000'], $c['4000'], $this->cents('300.00'), 'Room cash', null, $u);
            $u2 = $this->atProperty('chainA.owner', 'lhr');
            $this->acc()->cashVoucher('receipt', $d, $c['1000'], $c['4000'], $this->cents('120.00'), 'Room cash', null, $u2);
            $co = app(\App\Services\FinanceReportService::class)->consolidation($d, $d);
            $isb = $co['totals'][$this->id('isb')] ?? null;
            $lhr = $co['totals'][$this->id('lhr')] ?? null;
            if (!$isb || !$lhr || $isb['income'] !== $this->cents('300.00') || $lhr['income'] !== $this->cents('120.00')) {
                return 'properties ' . json_encode(array_keys($co['totals'])) . ' isb ' . json_encode($isb['income'] ?? null) . ' lhr ' . json_encode($lhr['income'] ?? null);
            }
            if ($co['group']['income'] !== $this->cents('420.00') || $co['group']['assets'] !== $this->cents('420.00') || !$co['group']['balanced'] || !$isb['balanced'] || !$lhr['balanced']) {
                return 'group ' . json_encode($co['group']);
            }
            $row = reset($co['income']);
            return ($row && $row['total'] === $this->cents('420.00')) ? true : 'income row ' . json_encode($row ? $row['total'] : null);
        }));
    }

    private function groupHttpBooks(): void
    {
        $this->group('49. Pages of sub-phase 4.3 (real requests, nothing is kept)');
        foreach (['invoices' => 'Invoices', 'credit-notes' => 'Credit Notes', 'supplier-bills' => 'Supplier Bills', 'city-ledger' => 'City Ledger', 'assets' => 'Fixed Assets', 'consolidation' => 'Consolidation'] as $uri => $label) {
            $this->page($label . ' page opens', '/accounting/' . $uri, 'isb.gm', [200], [$label]);
            $this->page('the front desk agent has no access to ' . $label, '/accounting/' . $uri, 'isb.frontdesk', [403]);
        }
        $this->page('the Fixed Assets register opens', '/r/fixed_assets', 'isb.gm', [200]);
        foreach (['invoices' => 'invoices', 'city_ledger' => 'city-ledger', 'fixed_assets' => 'assets', 'consolidation' => 'consolidation'] as $feature => $uri) {
            $this->page('the ' . $feature . ' tile entry goes to its page', '/m/accounting/' . $feature, 'chainA.owner', [302], [], [], '/accounting/' . $uri);
        }

        $this->t('the pages show real documents, the city ledger, assets and the group figures', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->chartFixture();
            [$corp, , $invs] = $this->closedStay($u, true);
            $b = $this->bridge();
            $number = '';
            foreach ($invs as $i) {
                $b->postInvoice($i, $u);
                $number = $number ?: (string) $i->data['number'];
            }
            $d = $this->day($u, -70);
            $a = $this->mk('fixed_assets', ['code' => 'FA-9', 'name' => 'Lobby clock', 'category' => 'furniture', 'purchase_date' => $d, 'cost' => '120.00', 'residual' => '0.00', 'life_months' => '12'], $u)->refresh();
            $checks = [
                ['/accounting/invoices', [$number, 'Posted']],
                ['/accounting/city-ledger', ['Acme Ltd', 'Receive a payment from a company']],
                ['/accounting/assets', ['FA-9', 'Net book value', 'Not posted yet']],
                ['/r/fixed_assets/' . $a->id, ['Post the purchase', 'Lobby clock']],
                ['/accounting/consolidation?from=' . $this->day($u, 0) . '&to=' . $this->day($u, 0), ['Group', 'The group balance sheet balances.']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function hr(): \App\Services\HrService
    {
        return app(\App\Services\HrService::class);
    }

    private function hrAd(User $u, array $over = []): Record
    {
        return $this->mk('job_ads', array_merge(['title' => 'Front desk agent', 'department' => 'front_office', 'positions' => '2', 'employment' => 'permanent', 'salary_min' => '300.00', 'salary_max' => '400.00', 'closing_date' => $this->day($u, 30)], $over), $u)->refresh();
    }

    private function hrOpenAd(User $u): Record
    {
        $ad = $this->hrAd($u);
        $this->hr()->adMove($ad, 'open', $u);
        return $ad->refresh();
    }

    private function hrApp(User $u, Record $ad, string $name = 'Ayesha Khan', string $phone = '0300-1111111', array $over = []): Record
    {
        return $this->mk('applications', array_merge(['ad' => (string) $ad->id, 'name' => $name, 'phone' => $phone, 'source' => 'online'], $over), $u)->refresh();
    }

    private function hrOffer(User $u, Record $app, array $over = []): Record
    {
        return $this->mk('offers', array_merge(['application' => (string) $app->id, 'position' => 'Front desk agent', 'employment' => 'permanent', 'salary' => '350.00', 'start_date' => $this->day($u, 20), 'valid_until' => $this->day($u, 10)], $over), $u)->refresh();
    }

    /** A hired person on the staff register. @return array{0:Record,1:Record,2:Record,3:Record} ad, application, offer, staff */
    private function hrStaff(User $u, string $name = 'Ayesha Khan', string $phone = '0300-1111111'): array
    {
        $ad = $this->hrOpenAd($u);
        $app = $this->hrApp($u, $ad, $name, $phone);
        $this->hr()->applicationMove($app, 'shortlisted', null, $u);
        $offer = $this->hrOffer($u, $app->refresh());
        $this->hr()->offerSend($offer, $u);
        $this->hr()->offerAccept($offer->refresh(), $u);
        $staff = $this->hr()->addToStaff($app->refresh(), $u);
        return [$ad, $app->refresh(), $offer->refresh(), $staff->refresh()];
    }

    private function groupHr(): void
    {
        $this->group('50. HR & Recruitment: advertisements, applications, interviews, offers, appointment letters, staff register, contracts (sub-phase 5.1)');

        $this->t('the seven features have real screens; appointment letters are made by the program', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            foreach (['job_advertisements', 'applications', 'interviews_online_physical', 'offers', 'appointment_letters', 'staff_register', 'contracts'] as $k) {
                if (!isset(Modules::BUILT['hr.' . $k])) {
                    return 'hr.' . $k . ' is not wired';
                }
            }
            foreach (['job_ads', 'applications', 'interviews', 'offers', 'appointment_letters', 'staff_members', 'contracts'] as $r) {
                if (!isset(Registers::all()[$r]) || !empty(Registers::all()[$r]['internal'])) {
                    return $r . ' must be a normal register';
                }
            }
            $typed = $this->caught(fn () => $this->mk('appointment_letters', ['name' => 'X', 'date' => $this->day($u, 0), 'subject' => 'x', 'body' => 'x'], $u));
            return $typed === null ? 'a typed appointment letter was accepted' : true;
        }));

        $this->t('Job advertisement: rules, numbering, and the road draft -> open -> closed or filled', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            foreach ([['positions' => '0'], ['salary_min' => '500.00', 'salary_max' => '400.00'], ['department' => 'moon']] as $over) {
                if ($this->caught(fn () => $this->hrAd($u, $over)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            $ad = $this->hrAd($u);
            if (($ad->data['status'] ?? '') !== 'draft' || !preg_match('/^JA\d{6}$/', (string) $ad->data['number'])) {
                return 'new ad: ' . json_encode([$ad->data['status'] ?? null, $ad->data['number'] ?? null]);
            }
            if ($this->mustSay($this->caught(fn () => $this->hr()->adMove($ad, 'closed', $u)), 'cannot become') !== true) {
                return 'a draft was closed';
            }
            $this->hr()->adMove($ad, 'open', $u);
            if ($this->mustSay($this->caught(fn () => $this->hr()->adMove($ad->refresh(), 'open', $u)), 'cannot become') !== true) {
                return 'an open ad was opened again';
            }
            $this->hr()->adMove($ad->refresh(), 'closed', $u);
            $this->hr()->adMove($ad->refresh(), 'open', $u);
            $this->hr()->adMove($ad->refresh(), 'filled', $u);
            if ($this->mustSay($this->caught(fn () => $this->hr()->adMove($ad->refresh(), 'open', $u)), 'cannot become') !== true) {
                return 'a filled ad was reopened';
            }
            $old = $this->hrAd($u, ['closing_date' => $this->day($u, -1)]);
            $m = $this->mustSay($this->caught(fn () => $this->hr()->adMove($old, 'open', $u)), 'closing date');
            $second = $this->hrAd($u, ['title' => 'Cook']);
            return ($m === true && $second->data['number'] !== $ad->data['number']) ? true : ($m === true ? 'two ads got the same number' : $m);
        }));

        $this->t('Application: only for an open ad, no double applications, reachable contact, and the allowed moves with a reason for rejection', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $draft = $this->hrAd($u);
            if ($this->mustSay($this->caught(fn () => $this->hrApp($u, $draft)), 'not open') !== true) {
                return 'an application for a draft ad was accepted';
            }
            $ad = $this->hrOpenAd($u);
            $app = $this->hrApp($u, $ad);
            if (($app->data['status'] ?? '') !== 'new' || !preg_match('/^AP\d{6}$/', (string) $app->data['number']) || ($app->data['received'] ?? '') !== $this->day($u, 0)) {
                return 'new application: ' . json_encode([$app->data['status'] ?? null, $app->data['number'] ?? null, $app->data['received'] ?? null]);
            }
            if ($this->mustSay($this->caught(fn () => $this->hrApp($u, $ad, 'Ayesha K.', '0300-1111111')), 'already applied') !== true) {
                return 'the same phone applied twice';
            }
            if ($this->mustSay($this->caught(fn () => $this->hrApp($u, $ad, 'No Contact', '')), 'phone number or an email') !== true) {
                return 'an application without any contact was accepted';
            }
            if ($this->caught(fn () => $this->hrApp($u, $ad, 'Bad Mail', '', ['email' => 'not-an-email'])) === null) {
                return 'a bad email was accepted';
            }
            $h = $this->hr();
            if ($this->mustSay($this->caught(fn () => $h->applicationMove($app, 'interviewing', null, $u)), 'cannot become') !== true) {
                return 'new -> interviewing was allowed';
            }
            if ($this->mustSay($this->caught(fn () => $h->applicationMove($app, 'rejected', '  ', $u)), 'reason') !== true) {
                return 'a rejection without a reason was accepted';
            }
            $h->applicationMove($app, 'shortlisted', null, $u);
            $h->applicationMove($app->refresh(), 'interviewing', null, $u);
            $h->applicationMove($app->refresh(), 'rejected', 'Not enough experience', $u);
            if (($app->refresh()->data['reject_reason'] ?? '') !== 'Not enough experience') {
                return 'the reason was not kept';
            }
            return $this->mustSay($this->caught(fn () => $h->applicationMove($app->refresh(), 'shortlisted', null, $u)), 'cannot become');
        }));

        $this->t('Interview: time and link rules, no past dates, no clash, closing needs a result, only once', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $ad = $this->hrOpenAd($u);
            $app = $this->hrApp($u, $ad);
            $this->hr()->applicationMove($app, 'shortlisted', null, $u);
            $base = ['application' => (string) $app->id, 'kind' => 'physical', 'date' => $this->day($u, 3), 'time' => '14:30', 'place' => 'Manager office', 'panel' => 'GM and HR'];
            $bad = [[['kind' => 'online', 'place' => 'Zoom'], 'meeting link'], [['time' => '25:00'], 'like 14:30'], [['date' => $this->day($u, -1)], 'past']];
            foreach ($bad as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('interviews', array_merge($base, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $online = $this->mk('interviews', array_merge($base, ['kind' => 'online', 'place' => 'https://meet.example.com/abc', 'time' => '10:00']), $u)->refresh();
            $iv = $this->mk('interviews', $base, $u)->refresh();
            if (($iv->data['status'] ?? '') !== 'scheduled' || ($iv->data['result'] ?? '') !== 'pending' || !preg_match('/^IN\d{6}$/', (string) $iv->data['number'])) {
                return 'new interview: ' . json_encode($iv->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('interviews', $base, $u)), 'already has an interview') !== true) {
                return 'a clash was accepted';
            }
            $h = $this->hr();
            if ($this->mustSay($this->caught(fn () => $h->interviewClose($iv, 'done', 'pass', '8', null, $u)), 'cannot be finished before') !== true) {
                return 'an interview of the future was finished';
            }
            $today = $this->mk('interviews', array_merge($base, ['date' => $this->day($u, 0), 'time' => '09:00']), $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $h->interviewClose($today, 'done', null, null, null, $u)), 'Choose the result') !== true) {
                return 'finished without a result';
            }
            if ($this->mustSay($this->caught(fn () => $h->interviewClose($today, 'done', 'pass', '11', null, $u)), 'from 1 to 10') !== true) {
                return 'a score of 11 was accepted';
            }
            $h->interviewClose($today, 'done', 'pass', '8', 'Good manners', $u);
            $t = $today->refresh();
            if (($t->data['status'] ?? '') !== 'done' || ($t->data['result'] ?? '') !== 'pass' || ($t->data['score'] ?? '') !== '8') {
                return 'closed interview: ' . json_encode($t->data);
            }
            if ($this->mustSay($this->caught(fn () => $h->interviewClose($t, 'cancelled', null, null, null, $u)), 'already done') !== true) {
                return 'a finished interview was cancelled';
            }
            $h->interviewClose($online, 'cancelled', null, null, null, $u);
            return ($online->refresh()->data['status'] ?? '') === 'cancelled' ? true : 'cancel did not work';
        }));

        $this->t('Offer: only for a shortlisted candidate, one open offer, send -> offered, accept -> hired, decline, withdraw, expiry', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $ad = $this->hrOpenAd($u);
            $app = $this->hrApp($u, $ad);
            if ($this->mustSay($this->caught(fn () => $this->hrOffer($u, $app)), 'shortlisted or interviewed') !== true) {
                return 'an offer for a new application was accepted';
            }
            $h = $this->hr();
            $h->applicationMove($app, 'shortlisted', null, $u);
            $app->refresh();
            foreach ([[['salary' => '0.00'], 'more than zero'], [['start_date' => $this->day($u, -2)], 'past'], [['valid_until' => $this->day($u, 25)], 'until the start date']] as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->hrOffer($u, $app, $over)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $offer = $this->hrOffer($u, $app);
            if (($offer->data['status'] ?? '') !== 'draft' || !preg_match('/^OF\d{6}$/', (string) $offer->data['number'])) {
                return 'new offer: ' . json_encode($offer->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->hrOffer($u, $app, ['position' => 'Another'])), 'open offer') !== true) {
                return 'two open offers were accepted';
            }
            if ($this->mustSay($this->caught(fn () => $h->offerAccept($offer, $u)), 'sent offer') !== true) {
                return 'a draft was accepted';
            }
            $h->offerSend($offer, $u);
            if (($app->refresh()->data['status'] ?? '') !== 'offered') {
                return 'the application is ' . ($app->data['status'] ?? '') . ' after sending';
            }
            if ($this->mustSay($this->caught(fn () => $h->applicationMove($app, 'rejected', 'x', $u)), 'Withdraw the offer') !== true) {
                return 'an application with an offer was moved by hand';
            }
            $h->offerWithdraw($offer->refresh(), $u);
            if (($app->refresh()->data['status'] ?? '') !== 'shortlisted') {
                return 'after withdrawing the application is ' . ($app->data['status'] ?? '');
            }
            $o2 = $this->hrOffer($u, $app);
            $h->offerSend($o2, $u);
            $h->offerAccept($o2->refresh(), $u);
            if (($app->refresh()->data['status'] ?? '') !== 'hired' || ($o2->refresh()->data['status'] ?? '') !== 'accepted') {
                return 'after accepting: ' . ($app->data['status'] ?? '') . ' / ' . ($o2->data['status'] ?? '');
            }
            if ($this->mustSay($this->caught(fn () => $h->offerAccept($o2, $u)), 'sent offer') !== true) {
                return 'accepted twice';
            }
            // a candidate who declines
            $app2 = $this->hrApp($u, $ad, 'Bilal Raza', '0300-2222222');
            $h->applicationMove($app2, 'shortlisted', null, $u);
            $o3 = $this->hrOffer($u, $app2->refresh());
            $h->offerSend($o3, $u);
            $h->offerDecline($o3->refresh(), $u);
            return (($app2->refresh()->data['status'] ?? '') === 'withdrawn' && ($o3->refresh()->data['status'] ?? '') === 'declined') ? true : 'decline: ' . ($app2->data['status'] ?? '') . ' / ' . ($o3->data['status'] ?? '');
        }));

        $this->t('Appointment letter: only from an accepted offer, once, with the person, post and salary; cancelling allows a new one', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $ad = $this->hrOpenAd($u);
            $app = $this->hrApp($u, $ad);
            $h = $this->hr();
            $h->applicationMove($app, 'shortlisted', null, $u);
            $offer = $this->hrOffer($u, $app->refresh());
            if ($this->mustSay($this->caught(fn () => $h->issueLetter($offer, $u)), 'accepted offer') !== true) {
                return 'a letter was made from a draft offer';
            }
            $h->offerSend($offer, $u);
            $h->offerAccept($offer->refresh(), $u);
            $l = $h->issueLetter($offer->refresh(), $u);
            $body = (string) ($l->data['body'] ?? '');
            foreach (['Ayesha Khan', 'Front desk agent', 'Monthly salary', $this->day($u, 20)] as $n) {
                if (strpos($body, $n) === false) {
                    return 'the letter does not contain "' . $n . '"';
                }
            }
            if (($l->data['status'] ?? '') !== 'issued' || !preg_match('/^AL\d{6}$/', (string) $l->data['number'])) {
                return 'letter: ' . json_encode([$l->data['status'] ?? null, $l->data['number'] ?? null]);
            }
            if ($this->mustSay($this->caught(fn () => $h->issueLetter($offer->refresh(), $u)), 'already issued') !== true) {
                return 'two letters for one offer';
            }
            $h->letterCancel($l, $u);
            $l2 = $h->issueLetter($offer->refresh(), $u);
            return $l2->id !== $l->id && ($l2->data['number'] ?? '') !== ($l->data['number'] ?? '') ? true : 'the second letter has the number of the first';
        }));

        $this->t('Staff register: only a hired candidate is added, once, filled from the offer; typed records are checked', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $ad = $this->hrOpenAd($u);
            $app = $this->hrApp($u, $ad);
            if ($this->mustSay($this->caught(fn () => $this->hr()->addToStaff($app, $u)), 'Only a hired candidate') !== true) {
                return 'a new application was added to the staff register';
            }
            [, $a2, $offer, $staff] = $this->hrStaff($u, 'Zain Ali', '0300-3333333');
            $d = $staff->data;
            if (!preg_match('/^ST\d{6}$/', (string) $d['code']) || $d['name'] !== 'Zain Ali' || $d['designation'] !== 'Front desk agent' || $d['department'] !== 'front_office' || (int) $d['salary'] !== $this->cents('350.00') || $d['join_date'] !== $this->day($u, 20) || $d['status'] !== 'active') {
                return 'staff: ' . json_encode($d);
            }
            if ($this->mustSay($this->caught(fn () => $this->hr()->addToStaff($a2->refresh(), $u)), 'already on the staff register') !== true) {
                return 'added to the register twice';
            }
            $typed = ['code' => 'ST-9', 'name' => 'Typed Person', 'department' => 'kitchen', 'designation' => 'Cook', 'join_date' => $this->day($u, 0), 'salary' => '250.00'];
            $this->mk('staff_members', $typed, $u);
            if ($this->mustSay($this->caught(fn () => $this->mk('staff_members', $typed, $u)), 'already used') !== true) {
                return 'a duplicate staff code was accepted';
            }
            return $this->caught(fn () => $this->mk('staff_members', array_merge($typed, ['code' => 'ST-10', 'department' => 'moon']), $u)) !== null ? true : 'a wrong department was accepted';
        }));

        $this->t('Contract: rules, one active contract per person, activating sets the salary, ending, no changes once active, printable text', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [, , , $staff] = $this->hrStaff($u);
            $base = ['staff' => (string) $staff->id, 'kind' => 'permanent', 'start_date' => $this->day($u, 0), 'salary' => '360.00', 'probation_months' => '3', 'hours_per_week' => '48'];
            $bad = [[['kind' => 'fixed_term'], 'needs an end date'], [['kind' => 'fixed_term', 'end_date' => $this->day($u, 0)], 'after the start'], [['salary' => '0.00'], 'more than zero'], [['hours_per_week' => '120'], 'from 1 to 84']];
            foreach ($bad as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('contracts', array_merge($base, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $h = $this->hr();
            $c1 = $this->mk('contracts', $base, $u)->refresh();
            if (($c1->data['status'] ?? '') !== 'draft' || !preg_match('/^CT\d{6}$/', (string) $c1->data['number'])) {
                return 'new contract: ' . json_encode($c1->data);
            }
            $h->contractActivate($c1, $u);
            if ((int) ($staff->refresh()->data['salary'] ?? 0) !== $this->cents('360.00') || ($c1->refresh()->data['status'] ?? '') !== 'active') {
                return 'activation: salary ' . ($staff->data['salary'] ?? '') . ' status ' . ($c1->data['status'] ?? '');
            }
            $c2 = $this->mk('contracts', array_merge($base, ['kind' => 'fixed_term', 'end_date' => $this->day($u, 200), 'salary' => '400.00']), $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $h->contractActivate($c2, $u)), 'already has an active contract') !== true) {
                return 'two active contracts';
            }
            if ($this->mustSay($this->caught(fn () => $h->checkContract(array_merge((array) $c1->data, ['salary' => $this->cents('999.00')]), $c1)), 'cannot be changed') !== true) {
                return 'an active contract could be changed';
            }
            if ($this->mustSay($this->caught(fn () => $h->contractEnd($c1, $this->day($u, -400), $u)), 'not before the start') !== true) {
                return 'ended before it started';
            }
            $h->contractEnd($c1, null, $u);
            if (($c1->refresh()->data['status'] ?? '') !== 'ended' || ($c1->data['ended_on'] ?? '') !== $this->day($u, 0)) {
                return 'end: ' . json_encode([$c1->data['status'] ?? null, $c1->data['ended_on'] ?? null]);
            }
            $h->contractActivate($c2, $u);
            $text = $h->contractText($c2->refresh(), $u);
            foreach (['CONTRACT OF EMPLOYMENT', $staff->data['name'], 'fixed term', 'Employee signature'] as $n) {
                if (strpos($text, $n) === false) {
                    return 'the contract text lacks "' . $n . '"';
                }
            }
            $f = $h->facts($u);
            return ($f['staff'] >= 1 && $f['open_ads'] >= 1) ? true : 'facts ' . json_encode($f);
        }));
    }

    private function groupHttpHr(): void
    {
        $this->group('51. Pages of sub-phase 5.1 (real requests, nothing is kept)');
        foreach (['job_ads' => 'Job Advertisements', 'applications' => 'Applications', 'interviews' => 'Interviews', 'offers' => 'Offers', 'appointment_letters' => 'Appointment Letters', 'staff_members' => 'Staff Register', 'contracts' => 'Contracts'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the front desk agent has no access to the Staff Register', '/r/staff_members', 'isb.frontdesk', [403]);
        $this->page('the Job Advertisements tile goes to its list', '/m/hr/job_advertisements', 'chainA.owner', [302], [], [], '/r/job_ads');
        $this->page('the Staff Register tile goes to its list', '/m/hr/staff_register', 'chainA.owner', [302], [], [], '/r/staff_members');
        $this->page('HR dashboard shows real counts', '/m/hr', 'chainA.owner', [200], ['Open advertisements']);

        $this->t('the pages show the road of a hire, and the letter and contract print', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            [$ad, $app, $offer, $staff] = $this->hrStaff($u, 'Hina Malik', '0300-4444444');
            $letter = $this->hr()->issueLetter($offer->refresh(), $u);
            $c = $this->mk('contracts', ['staff' => (string) $staff->id, 'kind' => 'permanent', 'start_date' => $this->day($u, 0), 'salary' => '360.00'], $u)->refresh();
            $checks = [
                ['/r/job_ads/' . $ad->id, ['is open', 'Applications so far']],
                ['/r/applications/' . $app->id, ['Where this application stands: hired', 'Hina Malik', 'staff register']],
                ['/r/offers/' . $offer->id, ['Offer accepted', 'Appointment letter']],
                ['/r/appointment_letters/' . $letter->id, ['Print the letter']],
                ['/hr/letters/' . $letter->id . '/print', ['Letter of appointment', 'Hina Malik', 'Monthly salary']],
                ['/r/staff_members/' . $staff->id, ['Contracts', 'Hina Malik']],
                ['/r/contracts/' . $c->id, ['Contract draft', 'Activate the contract']],
                ['/hr/contracts/' . $c->id . '/print', ['CONTRACT OF EMPLOYMENT', 'Hina Malik']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return $this->http('/hr/letters/' . $letter->id . '/print', 'isb.frontdesk')[0] === 403 ? true : 'the front desk agent can print letters';
        }));
    }

    private function hp(): \App\Services\HrPeopleService
    {
        return app(\App\Services\HrPeopleService::class);
    }

    private function hpStaff(User $u, string $code = 'ST-A', string $name = 'Sara Noor', string $salary = '300.00', ?string $join = null): Record
    {
        return $this->mk('staff_members', ['code' => $code, 'name' => $name, 'department' => 'front_office', 'designation' => 'Receptionist', 'join_date' => $join ?? $this->day($u, -400), 'salary' => $salary], $u)->refresh();
    }

    /** Changes a record through the same road as the form (validation and save). */
    private function hpUpd(string $register, Record $rec, array $input, User $u): Record
    {
        $svc = app(RecordService::class);
        $reg = Registers::get($register);
        $r = $svc->save($reg, $rec, $svc->validate($reg, $input, false, $rec), $u);
        $svc->flushCache();
        return $r->refresh();
    }

    private function hpMonth(User $u, int $back = 1): string
    {
        return date('Y-m', strtotime(substr($this->day($u, 0), 0, 7) . '-01 ' . ($back >= 0 ? '-' : '+') . abs($back) . ' month'));
    }

    private function groupHrPeople(): void
    {
        $this->group('52. HR part two: attendance, rosters, leave, payroll, training, appraisal, disciplinary, exit (sub-phase 5.2)');

        $this->t('the seven features have real screens; payslips are made by the program', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            foreach (['attendance_rosters' => 'attendance', 'leave' => 'leaves', 'payroll' => 'payroll_runs', 'training' => 'trainings', 'appraisal' => 'appraisals', 'disciplinary' => 'disciplinary', 'exit' => 'exits'] as $k => $r) {
                if ((Modules::BUILT['hr.' . $k] ?? '') !== 'reg.' . $r . '.index') {
                    return 'hr.' . $k . ' is not wired to reg.' . $r . '.index';
                }
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            $typed = $this->caught(fn () => $this->mk('payslips', ['name' => 'X'], $u));
            return $typed === null ? 'a typed payslip was accepted' : true;
        }));

        $this->t('Attendance: times and statuses are checked, one record per person per day, the month summary counts them', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->hpStaff($u);
            $b = $this->hpStaff($u, 'ST-B', 'Omar Dar');
            $today = $this->day($u, 0);
            $base = ['staff' => (string) $a->id, 'date' => $today, 'status' => 'present', 'check_in' => '09:00', 'check_out' => '17:30'];
            $bad = [[['check_in' => ''], 'check-in'], [['check_out' => '08:00'], 'after the check-in'], [['status' => 'absent'], 'no check-in'], [['date' => $this->day($u, 3)], 'not come yet']];
            foreach ($bad as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('attendance', array_merge($base, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $r = $this->mk('attendance', $base, $u)->refresh();
            if ((int) ($r->data['minutes'] ?? 0) !== 510 || ($r->data['name'] ?? '') !== 'Sara Noor') {
                return 'attendance: ' . json_encode($r->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('attendance', $base, $u)), 'already recorded') !== true) {
                return 'the same day was recorded twice';
            }
            $this->mk('attendance', ['staff' => (string) $b->id, 'date' => $today, 'status' => 'absent'], $u);
            $m = $this->hp()->attendanceMonth(substr($today, 0, 7));
            $rows = [];
            foreach ($m['rows'] as $row) {
                $rows[$row['staff']->data['name']] = $row;
            }
            if (($rows['Sara Noor']['present'] ?? 0) !== 1 || ($rows['Sara Noor']['minutes'] ?? 0) !== 510 || ($rows['Omar Dar']['absent'] ?? 0) !== 1) {
                return 'month summary: ' . json_encode(array_map(fn ($x) => [$x['present'], $x['absent'], $x['minutes']], $rows));
            }
            return true;
        }));

        $this->t('Roster: the shift fills the times, a day off has none, no past days, one roster per person per day', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->hpStaff($u);
            $d = $this->day($u, 2);
            $r = $this->mk('rosters', ['staff' => (string) $a->id, 'date' => $d, 'shift' => 'morning'], $u)->refresh();
            if (($r->data['start'] ?? '') !== '06:00' || ($r->data['end'] ?? '') !== '14:00') {
                return 'morning shift: ' . json_encode($r->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('rosters', ['staff' => (string) $a->id, 'date' => $d, 'shift' => 'night'], $u)), 'already has a roster') !== true) {
                return 'two rosters for one day';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('rosters', ['staff' => (string) $a->id, 'date' => $this->day($u, 3), 'shift' => 'off', 'start' => '08:00'], $u)), 'no start or end') !== true) {
                return 'a day off with a time was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('rosters', ['staff' => (string) $a->id, 'date' => $this->day($u, -1), 'shift' => 'morning'], $u)), 'passed') !== true) {
                return 'a roster for the past was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('rosters', ['staff' => (string) $a->id, 'date' => $this->day($u, 4), 'shift' => 'general', 'start' => '9am'], $u)), 'like 06:00') !== true) {
                return 'a bad time was accepted';
            }
            $n = $this->mk('rosters', ['staff' => (string) $a->id, 'date' => $this->day($u, 5), 'shift' => 'night'], $u)->refresh();
            return (($n->data['start'] ?? '') === '22:00' && ($n->data['end'] ?? '') === '06:00') ? true : 'night shift: ' . json_encode($n->data);
        }));

        $this->t('Leave: yearly limits, no overlap, no crossing the new year, approve, reject with a reason, cancel, balances', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->hpStaff($u);
            $h = $this->hp();
            $y = substr($this->day($u, 0), 0, 4);
            $base = ['staff' => (string) $a->id, 'kind' => 'annual', 'from_date' => $y . '-03-10', 'to_date' => $y . '-03-12', 'reason' => 'Family'];
            $l1 = $this->mk('leaves', $base, $u)->refresh();
            if (($l1->data['status'] ?? '') !== 'pending' || (int) ($l1->data['days'] ?? 0) !== 3 || !preg_match('/^LV\d{6}$/', (string) $l1->data['number'])) {
                return 'new leave: ' . json_encode($l1->data);
            }
            $bad = [
                [['from_date' => $y . '-03-12', 'to_date' => $y . '-03-13'], 'already has leave'],
                [['from_date' => $y . '-06-01', 'to_date' => $y . '-06-12'], 'Only 11 day(s)'],
                [['from_date' => $y . '-04-05', 'to_date' => $y . '-04-01'], 'before the first day'],
                [['from_date' => $y . '-12-30', 'to_date' => ((int) $y + 1) . '-01-02'], 'new year'],
            ];
            foreach ($bad as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('leaves', array_merge($base, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $h->leaveDecide($l1, 'approved', null, $u);
            if ($this->mustSay($this->caught(fn () => $h->leaveDecide($l1->refresh(), 'approved', null, $u)), 'already approved') !== true) {
                return 'approved twice';
            }
            $bal = $h->leaveBalance($a, $y);
            if ($bal['annual']['used'] !== 3 || $bal['annual']['left'] !== 11) {
                return 'balance: ' . json_encode($bal['annual']);
            }
            $l2 = $this->mk('leaves', array_merge($base, ['from_date' => $y . '-05-04', 'to_date' => $y . '-05-05']), $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $h->leaveDecide($l2, 'rejected', ' ', $u)), 'reason') !== true) {
                return 'rejected without a reason';
            }
            $h->leaveDecide($l2, 'rejected', 'Busy season', $u);
            if (($l2->refresh()->data['status'] ?? '') !== 'rejected' || ($l2->data['decision'] ?? '') !== 'Busy season') {
                return 'rejection: ' . json_encode($l2->data);
            }
            if ($this->hpUpd('leaves', $this->mk('leaves', array_merge($base, ['from_date' => $y . '-07-01', 'to_date' => $y . '-07-02']), $u)->refresh(), array_merge($base, ['from_date' => $y . '-07-01', 'to_date' => $y . '-07-03']), $u)->data['days'] !== 3) {
                return 'a pending leave could not be changed';
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('leaves', $l1->refresh(), array_merge($base, ['reason' => 'x']), $u)), 'Only a pending') !== true) {
                return 'an approved leave could be changed';
            }
            $unpaid = $this->mk('leaves', ['staff' => (string) $a->id, 'kind' => 'unpaid', 'from_date' => $y . '-08-01', 'to_date' => $y . '-09-09', 'reason' => 'Study'], $u)->refresh();
            if ((int) $unpaid->data['days'] !== 40) {
                return 'unpaid leave of 40 days has ' . $unpaid->data['days'] . ' days';
            }
            $today = $this->day($u, 0);
            $b = $this->hpStaff($u, 'ST-B', 'Omar Dar');
            $c = $this->mk('leaves', ['staff' => (string) $b->id, 'kind' => 'casual', 'from_date' => $today, 'to_date' => $today], $u)->refresh();
            $h->leaveDecide($c, 'approved', null, $u);
            if ($this->mustSay($this->caught(fn () => $h->leaveCancel($c->refresh(), $u)), 'already started') !== true) {
                return 'leave that started was cancelled';
            }
            $h->leaveCancel($unpaid, $u);
            return ($unpaid->refresh()->data['status'] ?? '') === 'cancelled' ? true : 'a pending leave was not cancelled';
        }));

        $this->t('Payroll: payslips from the salary, unpaid leave and absences; bonus kept on recalculation; approve posts the cost, pay posts the payment', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $M = $this->hpMonth($u);
            $dim = (int) date('t', strtotime($M . '-01'));
            $a = $this->hpStaff($u, 'ST-A', 'Sara Noor', '300.00');
            $b = $this->hpStaff($u, 'ST-B', 'Omar Dar', '600.00', $M . '-16');
            $h = $this->hp();
            $lv = $this->mk('leaves', ['staff' => (string) $a->id, 'kind' => 'unpaid', 'from_date' => $M . '-05', 'to_date' => $M . '-07', 'reason' => 'Family'], $u)->refresh();
            $h->leaveDecide($lv, 'approved', null, $u);
            foreach (['10', '11'] as $d) {
                $this->mk('attendance', ['staff' => (string) $a->id, 'date' => $M . '-' . $d, 'status' => 'absent'], $u);
            }
            foreach ([[['month' => 'October'], 'like 2026-10'], [['month' => $this->hpMonth($u, -1)], 'not come yet']] as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('payroll_runs', $over, $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $run = $this->mk('payroll_runs', ['month' => $M], $u)->refresh();
            if (($run->data['status'] ?? '') !== 'draft' || !preg_match('/^PR\d{6}$/', (string) $run->data['number'])) {
                return 'new run: ' . json_encode($run->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('payroll_runs', ['month' => $M], $u)), 'already a payroll') !== true) {
                return 'two payrolls for one month';
            }
            if ($h->runCalculate($run, $u) < 2) {
                return 'fewer than two payslips';
            }
            $slips = [];
            foreach ($h->payslipsOf($run->refresh()) as $p) {
                $slips[$p->data['name']] = $p;
            }
            $sa = $this->cents('300.00');
            $pa = $slips['Sara Noor'];
            $perDay = intdiv($sa, 30);
            $expA = $sa - 3 * $perDay - 2 * $perDay;
            if ((int) $pa->data['basic'] !== $sa || (int) $pa->data['unpaid_days'] !== 3 || (int) $pa->data['absent_days'] !== 2 || (int) $pa->data['net'] !== $expA) {
                return 'payslip of Sara: ' . json_encode($pa->data) . ' expected net ' . $expA;
            }
            $sb = $this->cents('600.00');
            $expB = intdiv($sb * ($dim - 15), $dim);
            if ((int) $slips['Omar Dar']->data['net'] !== $expB) {
                return 'payslip of Omar: net ' . $slips['Omar Dar']->data['net'] . ' expected ' . $expB;
            }
            if ($this->mustSay($this->caught(fn () => $h->payslipAdjust($pa, 'abc', '', '', $u)), 'amounts') !== true) {
                return 'a bad amount was accepted';
            }
            $h->payslipAdjust($pa, '50.00', '5.00', 'Eid bonus', $u);
            $expA2 = $expA + $this->cents('50.00') - $this->cents('5.00');
            if ((int) $pa->refresh()->data['net'] !== $expA2) {
                return 'after the bonus: net ' . $pa->data['net'] . ' expected ' . $expA2;
            }
            $h->runCalculate($run->refresh(), $u);
            foreach ($h->payslipsOf($run->refresh()) as $p) {
                if ($p->data['name'] === 'Sara Noor') {
                    $pa = $p;
                }
                if ($p->data['name'] === 'Sara Noor' && ((int) $p->data['bonus'] !== $this->cents('50.00') || (int) $p->data['net'] !== $expA2)) {
                    return 'the bonus was lost when calculating again: ' . json_encode($p->data);
                }
            }
            $total = 0;
            foreach ($h->payslipsOf($run->refresh()) as $p) {
                $total += (int) $p->data['net'];
            }
            if ((int) $run->refresh()->data['total'] !== $total) {
                return 'the run total ' . $run->data['total'] . ' is not the sum of the payslips ' . $total;
            }
            $c = $this->chartFixture();
            $h->runApprove($run->refresh(), $u);
            if (($run->refresh()->data['status'] ?? '') !== 'approved' || empty($run->data['voucher'])) {
                return 'approve: ' . json_encode($run->data);
            }
            if ($this->acc()->balance($c['5100']) !== $total || $this->acc()->balance($c['2300']) !== $total) {
                return 'books after approving: 5100 ' . $this->acc()->balance($c['5100']) . ', 2300 ' . $this->acc()->balance($c['2300']) . ', expected ' . $total;
            }
            if ($this->mustSay($this->caught(fn () => $h->runApprove($run, $u)), 'Only a calculated') !== true) {
                return 'approved twice';
            }
            if ($this->mustSay($this->caught(fn () => $h->payslipAdjust($pa, '1.00', '', '', $u)), 'only while') !== true) {
                return 'a payslip changed after approval';
            }
            if ($this->mustSay($this->caught(fn () => $h->runCalculate($run, $u)), 'cannot be calculated') !== true) {
                return 'calculated after approval';
            }
            if ($this->mustSay($this->caught(fn () => $h->runPay($run, (string) $c['5100']->id, null, $u)), 'cash or bank') !== true) {
                return 'paid from an expense account';
            }
            $h->runPay($run, (string) $c['1010']->id, null, $u);
            if (($run->refresh()->data['status'] ?? '') !== 'paid' || $this->acc()->balance($c['2300']) !== 0 || $this->acc()->balance($c['1010']) !== -$total) {
                return 'after paying: status ' . ($run->data['status'] ?? '') . ', 2300 ' . $this->acc()->balance($c['2300']) . ', bank ' . $this->acc()->balance($c['1010']);
            }
            if ($this->mustSay($this->caught(fn () => $h->runPay($run, (string) $c['1010']->id, null, $u)), 'Only an approved') !== true) {
                return 'paid twice';
            }
            return strpos($h->payslipText($pa->refresh(), $u), 'Net pay') !== false ? true : 'the payslip text has no net pay';
        }));

        $this->t('Payroll cannot be approved before the standard chart of accounts is loaded', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->hpStaff($u);
            $run = $this->mk('payroll_runs', ['month' => $this->hpMonth($u)], $u)->refresh();
            $this->hp()->runCalculate($run, $u);
            $m = $this->mustSay($this->caught(fn () => $this->hp()->runApprove($run->refresh(), $u)), 'standard chart');
            return $m === true && ($run->refresh()->data['status'] ?? '') === 'calculated' ? true : ($m === true ? 'the status changed although posting failed' : $m);
        }));

        $this->t('Training: planned, enrolment, results after it is done, finishing and cancelling', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->hpStaff($u);
            $h = $this->hp();
            $t0 = ['title' => 'Fire safety', 'kind' => 'safety', 'trainer' => 'Fire officer', 'date' => $this->day($u, 0), 'hours' => '3'];
            foreach ([[['hours' => '0'], 'from 1 to 200'], [['date' => $this->day($u, -2)], 'passed']] as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('trainings', array_merge($t0, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $t = $this->mk('trainings', $t0, $u)->refresh();
            if (($t->data['status'] ?? '') !== 'planned' || !preg_match('/^TR\d{6}$/', (string) $t->data['number'])) {
                return 'new training: ' . json_encode($t->data);
            }
            $enrol = ['staff' => (string) $a->id, 'training' => (string) $t->id, 'result' => 'enrolled'];
            $p = $this->mk('training_records', $enrol, $u)->refresh();
            if (($p->data['training_title'] ?? '') !== 'Fire safety') {
                return 'participant: ' . json_encode($p->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('training_records', $enrol, $u)), 'already enrolled') !== true) {
                return 'enrolled twice';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('training_records', array_merge($enrol, ['staff' => (string) $this->hpStaff($u, 'ST-B', 'Omar Dar')->id, 'result' => 'completed']), $u)), 'starts as "enrolled"') !== true) {
                return 'a new enrolment started as completed';
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('training_records', $p, array_merge($enrol, ['result' => 'completed']), $u)), 'after the training is done') !== true) {
                return 'a result before the training was done';
            }
            $h->trainingFinish($t, $u);
            if ($this->mustSay($this->caught(fn () => $h->trainingFinish($t->refresh(), $u)), 'already done') !== true) {
                return 'finished twice';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('training_records', array_merge($enrol, ['staff' => (string) $this->hpStaff($u, 'ST-C', 'Zoya Ali')->id]), $u)), 'planned training') !== true) {
                return 'enrolled after the training was done';
            }
            $p2 = $this->hpUpd('training_records', $p, array_merge($enrol, ['result' => 'completed', 'score' => '85']), $u);
            if (($p2->data['result'] ?? '') !== 'completed' || (string) ($p2->data['score'] ?? '') !== '85') {
                return 'result: ' . json_encode($p2->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('training_records', $p2, array_merge($enrol, ['result' => 'completed', 'score' => '101']), $u)), 'from 0 to 100') !== true) {
                return 'a score of 101 was accepted';
            }
            $future = $this->mk('trainings', array_merge($t0, ['title' => 'Wine service', 'date' => $this->day($u, 6)]), $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $h->trainingFinish($future, $u)), 'on that day or after') !== true) {
                return 'a training of the future was finished';
            }
            $h->trainingCancel($future, $u);
            return (($future->refresh()->data['status'] ?? '') === 'cancelled' && count($h->participantsOf($t)) === 1) ? true : 'cancel or participants wrong';
        }));

        $this->t('Appraisal: scores 1 to 5, average and rating, one per period, draft -> submitted -> final, locked once submitted', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->hpStaff($u);
            $h = $this->hp();
            $base = ['staff' => (string) $a->id, 'period' => '2026-H1', 'date' => $this->day($u, 0), 'quality' => '4', 'punctuality' => '4', 'teamwork' => '4', 'service' => '4'];
            foreach ([[['quality' => '6'], 'from 1 to 5'], [['teamwork' => '0'], 'from 1 to 5'], [['period' => '#'], 'like 2026-H1']] as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('appraisals', array_merge($base, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $ap = $this->mk('appraisals', $base, $u)->refresh();
            if (($ap->data['overall'] ?? '') !== '4.0' || ($ap->data['rating'] ?? '') !== 'good' || ($ap->data['status'] ?? '') !== 'draft' || !preg_match('/^AR\d{6}$/', (string) $ap->data['number'])) {
                return 'appraisal: ' . json_encode($ap->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('appraisals', $base, $u)), 'already has an appraisal') !== true) {
                return 'two appraisals for one period';
            }
            $top = $this->mk('appraisals', array_merge($base, ['period' => '2026-H2', 'quality' => '5', 'punctuality' => '5', 'teamwork' => '4', 'service' => '5']), $u)->refresh();
            $low = $this->mk('appraisals', array_merge($base, ['period' => '2027-H1', 'quality' => '1', 'punctuality' => '2', 'teamwork' => '2', 'service' => '3']), $u)->refresh();
            if (($top->data['overall'] ?? '') !== '4.8' || ($top->data['rating'] ?? '') !== 'excellent' || ($low->data['rating'] ?? '') !== 'poor') {
                return 'ratings: ' . json_encode([$top->data['overall'] ?? null, $top->data['rating'] ?? null, $low->data['rating'] ?? null]);
            }
            if ($this->mustSay($this->caught(fn () => $h->appraisalMove($ap, 'final', $u)), 'cannot become') !== true) {
                return 'draft -> final was allowed';
            }
            $h->appraisalMove($ap, 'submitted', $u);
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('appraisals', $ap->refresh(), array_merge($base, ['quality' => '5']), $u)), 'Only a draft') !== true) {
                return 'a submitted appraisal could be edited';
            }
            $h->appraisalMove($ap->refresh(), 'draft', $u);
            $h->appraisalMove($ap->refresh(), 'submitted', $u);
            $h->appraisalMove($ap->refresh(), 'final', $u);
            return $this->mustSay($this->caught(fn () => $h->appraisalMove($ap->refresh(), 'draft', $u)), 'cannot become');
        }));

        $this->t('Disciplinary: a final warning needs a written one, suspension needs days, close and withdraw need a note', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->hpStaff($u);
            $h = $this->hp();
            $base = ['staff' => (string) $a->id, 'date' => $this->day($u, 0), 'kind' => 'verbal', 'reason' => 'Late three times'];
            foreach ([[['kind' => 'final'], 'earlier written warning'], [['kind' => 'suspension'], 'number of days'], [['days' => '2'], 'only for a suspension'], [['date' => $this->day($u, 2)], 'future']] as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('disciplinary', array_merge($base, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $v = $this->mk('disciplinary', $base, $u)->refresh();
            if (($v->data['status'] ?? '') !== 'open' || !preg_match('/^DC\d{6}$/', (string) $v->data['number'])) {
                return 'new case: ' . json_encode($v->data);
            }
            $w = $this->mk('disciplinary', array_merge($base, ['kind' => 'written']), $u)->refresh();
            $f = $this->mk('disciplinary', array_merge($base, ['kind' => 'final']), $u)->refresh();
            $s = $this->mk('disciplinary', array_merge($base, ['kind' => 'suspension', 'days' => '3']), $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $h->disciplineClose($v, 'closed', ' ', $u)), 'outcome') !== true) {
                return 'closed without an outcome';
            }
            $h->disciplineClose($v, 'closed', 'Warned and understood', $u);
            if ($this->mustSay($this->caught(fn () => $h->disciplineClose($v->refresh(), 'closed', 'again', $u)), 'already closed') !== true) {
                return 'closed twice';
            }
            if ($this->mustSay($this->caught(fn () => $h->disciplineClose($w, 'withdrawn', '', $u)), 'why') !== true) {
                return 'withdrawn without a reason';
            }
            $h->disciplineClose($w, 'withdrawn', 'Mistaken identity', $u);
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('disciplinary', $v->refresh(), $base, $u)), 'Only an open case') !== true) {
                return 'a closed case could be edited';
            }
            return count($h->casesOf($f)) === 3 && ($s->data['status'] ?? '') === 'open' ? true : 'earlier cases: ' . count($h->casesOf($f));
        }));

        $this->t('Exit: approval, three clearances, last day, then the person is marked as left and the active contract ends', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->hpStaff($u);
            $h = $this->hp();
            $c = $this->mk('contracts', ['staff' => (string) $a->id, 'kind' => 'permanent', 'start_date' => $this->day($u, -300), 'salary' => '360.00'], $u)->refresh();
            app(\App\Services\HrService::class)->contractActivate($c, $u);
            $base = ['staff' => (string) $a->id, 'kind' => 'resignation', 'notice_date' => $this->day($u, -10), 'last_day' => $this->day($u, 5), 'reason' => 'New job'];
            foreach ([[['last_day' => $this->day($u, -20)], 'before the notice date'], [['notice_date' => $this->day($u, 2), 'last_day' => $this->day($u, 9)], 'future']] as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('exits', array_merge($base, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $e = $this->mk('exits', $base, $u)->refresh();
            if (($e->data['status'] ?? '') !== 'pending' || !preg_match('/^EXT\d{6}$/', (string) $e->data['number'])) {
                return 'new exit: ' . json_encode($e->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('exits', $base, $u)), 'in progress') !== true) {
                return 'two exits in progress';
            }
            if ($this->mustSay($this->caught(fn () => $h->exitComplete($e, $u)), 'Only an approved') !== true) {
                return 'completed before the approval';
            }
            $h->exitApprove($e, $u);
            if ($this->mustSay($this->caught(fn () => $h->exitComplete($e->refresh(), $u)), 'clearance') !== true) {
                return 'completed without the clearances';
            }
            $e = $this->hpUpd('exits', $e->refresh(), array_merge($base, ['clr_assets' => '1', 'clr_keys' => '1', 'clr_accounts' => '1']), $u);
            if ($this->mustSay($this->caught(fn () => $h->exitComplete($e, $u)), 'on that day or after') !== true) {
                return 'completed before the last working day';
            }
            $h->exitCancel($e->refresh(), $u);
            $today = $this->day($u, 0);
            $e2 = $this->mk('exits', array_merge($base, ['last_day' => $today, 'clr_assets' => '1', 'clr_keys' => '1', 'clr_accounts' => '1']), $u)->refresh();
            $h->exitApprove($e2, $u);
            $h->exitComplete($e2->refresh(), $u);
            $a->refresh();
            $c->refresh();
            $pay = $h->finalPay($this->cents('360.00'), $today);
            if (($a->data['status'] ?? '') !== 'exited' || ($a->data['exit_date'] ?? '') !== $today || ($c->data['status'] ?? '') !== 'ended' || (int) ($e2->refresh()->data['final_pay'] ?? -1) !== $pay || ($e2->data['status'] ?? '') !== 'completed') {
                return 'after the exit: staff ' . ($a->data['status'] ?? '') . ', contract ' . ($c->data['status'] ?? '') . ', pay ' . ($e2->data['final_pay'] ?? '') . ' expected ' . $pay;
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('exits', $e2, $base, $u)), 'finished exit') !== true) {
                return 'a finished exit could be changed';
            }
            if ($this->mustSay($this->caught(fn () => $this->mk('attendance', ['staff' => (string) $a->id, 'date' => $today, 'status' => 'absent'], $u)), 'has left') !== true) {
                return 'attendance for a person who left';
            }
            $f = $h->facts($u);
            return isset($f['pending_leave'], $f['exits']) ? true : 'facts ' . json_encode($f);
        }));
    }

    private function groupHttpHrPeople(): void
    {
        $this->group('53. Pages of sub-phase 5.2 (real requests, nothing is kept)');
        foreach (['attendance' => 'Attendance', 'rosters' => 'Rosters', 'leaves' => 'Leave', 'payroll_runs' => 'Payroll', 'payslips' => 'Payslips', 'trainings' => 'Training', 'training_records' => 'Training participants', 'appraisals' => 'Appraisal', 'disciplinary' => 'Disciplinary', 'exits' => 'Exit'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the front desk agent has no access to Payroll', '/r/payroll_runs', 'isb.frontdesk', [403]);
        $this->page('the Payroll tile goes to its list', '/m/hr/payroll', 'chainA.owner', [302], [], [], '/r/payroll_runs');
        $this->page('the Leave tile goes to its list', '/m/hr/leave', 'chainA.owner', [302], [], [], '/r/leaves');
        $this->page('HR dashboard shows the new counts', '/m/hr', 'chainA.owner', [200], ['Leave to decide']);
        $this->page('Monthly attendance opens', '/hr/attendance/month', 'isb.gm', [200], ['Monthly attendance']);
        $this->page('the front desk agent cannot open Monthly attendance', '/hr/attendance/month', 'isb.frontdesk', [403]);

        $this->t('the pages of a leave, a payroll, a payslip, a training, an exit show their buttons; the payslip prints', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->hpStaff($u, 'ST-A', 'Hina Malik');
            $y = substr($this->day($u, 0), 0, 4);
            $lv = $this->mk('leaves', ['staff' => (string) $a->id, 'kind' => 'annual', 'from_date' => $y . '-03-10', 'to_date' => $y . '-03-12'], $u)->refresh();
            $run = $this->mk('payroll_runs', ['month' => $this->hpMonth($u)], $u)->refresh();
            $this->hp()->runCalculate($run, $u);
            $slip = null;
            foreach ($this->hp()->payslipsOf($run->refresh()) as $p) {
                if ($p->data['name'] === 'Hina Malik') {
                    $slip = $p;
                }
            }
            if (!$slip) {
                return 'no payslip for Hina Malik';
            }
            $t = $this->mk('trainings', ['title' => 'Fire safety', 'kind' => 'safety', 'date' => $this->day($u, 1), 'hours' => '2'], $u)->refresh();
            $e = $this->mk('exits', ['staff' => (string) $a->id, 'kind' => 'resignation', 'notice_date' => $this->day($u, 0), 'last_day' => $this->day($u, 20)], $u)->refresh();
            $ap = $this->mk('appraisals', ['staff' => (string) $a->id, 'period' => '2026-H1', 'date' => $this->day($u, 0), 'quality' => '4', 'punctuality' => '4', 'teamwork' => '4', 'service' => '4'], $u)->refresh();
            $dc = $this->mk('disciplinary', ['staff' => (string) $a->id, 'date' => $this->day($u, 0), 'kind' => 'verbal', 'reason' => 'Late'], $u)->refresh();
            $checks = [
                ['/r/leaves/' . $lv->id, ['This leave is pending', 'Yearly limit', 'Approve']],
                ['/r/payroll_runs/' . $run->id, ['is calculated', 'Approve and post the cost', 'Calculate again']],
                ['/r/payslips/' . $slip->id, ['Print the payslip', 'Save the amounts']],
                ['/hr/payslips/' . $slip->id . '/print', ['Payslip', 'Net pay', 'Hina Malik', 'dp-orient', 'class="lh-name"', 'size: A4 portrait']],
                ['/r/trainings/' . $t->id, ['This training is planned', 'Participants']],
                ['/r/exits/' . $e->id, ['This exit is pending', 'Approve the exit']],
                ['/r/appraisals/' . $ap->id, ['Appraisal draft', 'Submit for approval']],
                ['/r/disciplinary/' . $dc->id, ['This case is open', 'Close the case']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (strpos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return $this->http('/hr/payslips/' . $slip->id . '/print', 'isb.frontdesk')[0] === 403 ? true : 'the front desk agent can print payslips';
        }));
    }

    private function tp(): \App\Services\TransportService
    {
        return app(\App\Services\TransportService::class);
    }

    private function tpVehicle(User $u, array $over = []): Record
    {
        return $this->mk('vehicles', array_merge(['plate' => 'ABC-123', 'name' => 'Toyota Corolla', 'kind' => 'sedan', 'seats' => '4', 'status' => 'available', 'insurance_expiry' => $this->day($u, 200), 'fitness_expiry' => $this->day($u, 200)], $over), $u)->refresh();
    }

    private function tpDriver(User $u, array $over = []): Record
    {
        return $this->mk('drivers', array_merge(['name' => 'Imran Shah', 'phone' => '0300-5555555', 'license_no' => 'LIC-1', 'license_expiry' => $this->day($u, 300), 'status' => 'active'], $over), $u)->refresh();
    }

    private function tpRate(User $u, array $over = []): Record
    {
        return $this->mk('transport_rates', array_merge(['name' => 'Airport sedan', 'service' => 'airport_pickup', 'vehicle_kind' => 'sedan', 'base' => '20.00', 'per_km' => '0.50', 'active' => '1'], $over), $u)->refresh();
    }

    private function tpTrip(User $u, array $over = []): Record
    {
        return $this->mk('trips', array_merge(['kind' => 'airport_pickup', 'date' => $this->day($u, 3), 'time' => '14:00', 'passenger' => 'Mr Ali', 'pax' => '2', 'pickup' => 'Airport', 'dropoff' => 'Hotel'], $over), $u)->refresh();
    }

    private function groupTransport(): void
    {
        $this->group('54. Transport: vehicles, drivers, price lists, trips, airport pickups, folio charge (sub-phase 5.3)');

        $this->t('the five Transport features have real screens', fn () => $this->rolled(function () {
            foreach (['vehicles' => 'vehicles', 'drivers' => 'drivers', 'trips' => 'trips', 'airport_pickups' => 'airport_pickups', 'pricing' => 'transport_rates'] as $k => $r) {
                if ((Modules::BUILT['transport.' . $k] ?? '') !== 'reg.' . $r . '.index') {
                    return 'transport.' . $k . ' is not wired to reg.' . $r . '.index';
                }
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            return true;
        }));

        $this->t('Vehicles, drivers and price lists: rules and duplicates', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->tpVehicle($u, ['seats' => '0'])), 'from 1 to 60') !== true) {
                return 'a vehicle with no seats was accepted';
            }
            $this->tpVehicle($u);
            if ($this->mustSay($this->caught(fn () => $this->tpVehicle($u)), 'already used') !== true) {
                return 'a duplicate plate was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->tpDriver($u, ['license_expiry' => $this->day($u, -5)])), 'valid licence') !== true) {
                return 'an active driver with an expired licence was accepted';
            }
            $this->tpDriver($u);
            if ($this->mustSay($this->caught(fn () => $this->tpDriver($u, ['name' => 'Other'])), 'already used') !== true) {
                return 'a duplicate licence number was accepted';
            }
            $old = $this->tpDriver($u, ['name' => 'Old Driver', 'license_no' => 'LIC-2', 'license_expiry' => $this->day($u, -5), 'status' => 'inactive']);
            if (($old->data['status'] ?? '') !== 'inactive') {
                return 'an inactive driver with an old licence was not kept';
            }
            if ($this->mustSay($this->caught(fn () => $this->tpRate($u, ['base' => '0.00', 'per_km' => '0.00'])), 'not both zero') !== true) {
                return 'a price list of zero was accepted';
            }
            $this->tpRate($u);
            if ($this->mustSay($this->caught(fn () => $this->tpRate($u)), 'already used') !== true) {
                return 'a duplicate price list name was accepted';
            }
            $w = $this->tp()->expiring(30);
            return $w === [] || is_array($w) ? true : 'expiring() did not return a list';
        }));

        $this->t('Trip: needs both vehicle and driver or neither, seats, papers, clashes of 2 hours, price list rules', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $v = $this->tpVehicle($u);
            $v2 = $this->tpVehicle($u, ['plate' => 'XYZ-999', 'name' => 'Honda City']);
            $d = $this->tpDriver($u);
            $d2 = $this->tpDriver($u, ['name' => 'Bilal Raza', 'license_no' => 'LIC-3']);
            $t0 = $this->tpTrip($u);
            if (($t0->data['status'] ?? '') !== 'requested' || !preg_match('/^TP\d{6}$/', (string) $t0->data['number'])) {
                return 'new trip: ' . json_encode($t0->data);
            }
            $bad = [
                [['vehicle' => (string) $v->id], 'both a vehicle and a driver'],
                [['date' => $this->day($u, -1)], 'passed'],
                [['time' => '2pm'], 'like 14:30'],
                [['vehicle' => (string) $v->id, 'driver' => (string) $d->id, 'pax' => '5'], 'not enough'],
            ];
            foreach ($bad as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->tpTrip($u, $over)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $a = $this->tpTrip($u, ['vehicle' => (string) $v->id, 'driver' => (string) $d->id]);
            if (($a->data['status'] ?? '') !== 'assigned') {
                return 'a trip with vehicle and driver is ' . ($a->data['status'] ?? '');
            }
            if ($this->mustSay($this->caught(fn () => $this->tpTrip($u, ['time' => '15:00', 'vehicle' => (string) $v->id, 'driver' => (string) $d2->id])), 'Vehicle ABC-123 is already on trip') !== true) {
                return 'the vehicle was on two trips within 2 hours';
            }
            if ($this->mustSay($this->caught(fn () => $this->tpTrip($u, ['time' => '15:00', 'vehicle' => (string) $v2->id, 'driver' => (string) $d->id])), 'Driver Imran Shah is already on trip') !== true) {
                return 'the driver was on two trips within 2 hours';
            }
            $this->tpTrip($u, ['time' => '16:30', 'vehicle' => (string) $v->id, 'driver' => (string) $d->id]);
            $rateDrop = $this->tpRate($u, ['name' => 'Drop sedan', 'service' => 'airport_drop']);
            if ($this->mustSay($this->caught(fn () => $this->tpTrip($u, ['time' => '20:00', 'rate' => (string) $rateDrop->id])), 'This price list is for airport drop') !== true) {
                return 'a price list of another service was accepted';
            }
            $bus = $this->tpRate($u, ['name' => 'Bus pickup', 'vehicle_kind' => 'bus']);
            if ($this->mustSay($this->caught(fn () => $this->tpTrip($u, ['time' => '21:00', 'vehicle' => (string) $v2->id, 'driver' => (string) $d2->id, 'rate' => (string) $bus->id])), 'for a bus') !== true) {
                return 'a bus price list on a sedan was accepted';
            }
            $short = $this->tpVehicle($u, ['plate' => 'OLD-111', 'insurance_expiry' => $this->day($u, 1)]);
            if ($this->mustSay($this->caught(fn () => $this->tpTrip($u, ['time' => '22:00', 'vehicle' => (string) $short->id, 'driver' => (string) $d2->id])), 'insurance') !== true) {
                return 'a vehicle with expired insurance was accepted';
            }
            $dShort = $this->tpDriver($u, ['name' => 'Short Licence', 'license_no' => 'LIC-4', 'license_expiry' => $this->day($u, 2)]);
            if ($this->mustSay($this->caught(fn () => $this->tpTrip($u, ['time' => '22:00', 'vehicle' => (string) $v2->id, 'driver' => (string) $dShort->id])), 'before the trip') !== true) {
                return 'a driver whose licence ends before the trip was accepted';
            }
            $this->hpUpd('vehicles', $v2, ['plate' => 'XYZ-999', 'name' => 'Honda City', 'kind' => 'sedan', 'seats' => '4', 'status' => 'maintenance'], $u);
            if ($this->mustSay($this->caught(fn () => $this->tpTrip($u, ['time' => '22:00', 'vehicle' => (string) $v2->id, 'driver' => (string) $d2->id])), 'not available') !== true) {
                return 'a vehicle in maintenance was accepted';
            }
            $rate = $this->tpRate($u, ['name' => 'Sedan km']);
            $p = $this->tpTrip($u, ['time' => '08:00', 'rate' => (string) $rate->id, 'distance_km' => '10']);
            $expect = $this->cents('20.00') + 10 * $this->cents('0.50');
            return (int) ($p->data['price'] ?? 0) === $expect ? true : 'price ' . ($p->data['price'] ?? '') . ' expected ' . $expect;
        }));

        $this->t('Trip road: start on the day, complete with the price list, cancel with a reason, locked once started', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $v = $this->tpVehicle($u);
            $d = $this->tpDriver($u);
            $rate = $this->tpRate($u);
            $tp = $this->tp();
            $future = $this->tpTrip($u, ['vehicle' => (string) $v->id, 'driver' => (string) $d->id]);
            if ($this->mustSay($this->caught(fn () => $tp->tripStart($future, $u)), 'on that day') !== true) {
                return 'a trip of the future was started';
            }
            $req = $this->tpTrip($u, ['time' => '20:00']);
            if ($this->mustSay($this->caught(fn () => $tp->tripStart($req, $u)), 'vehicle and a driver first') !== true) {
                return 'a trip without vehicle and driver was started';
            }
            if ($this->mustSay($this->caught(fn () => $tp->tripCancel($req, ' ', $u)), 'reason') !== true) {
                return 'cancelled without a reason';
            }
            $tp->tripCancel($req, 'Guest changed plans', $u);
            if (($req->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'cancel did not work';
            }
            $today = $this->tpTrip($u, ['date' => $this->day($u, 0), 'time' => '10:00', 'vehicle' => (string) $v->id, 'driver' => (string) $d->id, 'rate' => (string) $rate->id]);
            $tp->tripStart($today, $u);
            if (($today->refresh()->data['status'] ?? '') !== 'started') {
                return 'start did not work';
            }
            if ($this->mustSay($this->caught(fn () => $tp->tripCancel($today, 'x', $u)), 'cannot be cancelled') !== true) {
                return 'a started trip was cancelled';
            }
            $in = ['kind' => 'airport_pickup', 'date' => $this->day($u, 0), 'time' => '10:00', 'passenger' => 'Mr Ali', 'pax' => '2', 'pickup' => 'Airport', 'dropoff' => 'Hotel'];
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('trips', $today, $in, $u)), 'not started') !== true) {
                return 'a started trip could be edited';
            }
            if ($this->mustSay($this->caught(fn () => $tp->tripComplete($today, 'abc', null, $u)), 'whole number') !== true) {
                return 'a bad distance was accepted';
            }
            $tp->tripComplete($today, '12', null, $u);
            $expect = $this->cents('20.00') + 12 * $this->cents('0.50');
            $t = $today->refresh();
            if (($t->data['status'] ?? '') !== 'completed' || (int) ($t->data['price'] ?? 0) !== $expect || (string) ($t->data['distance_km'] ?? '') !== '12') {
                return 'completed trip: ' . json_encode($t->data) . ' expected price ' . $expect;
            }
            return $this->mustSay($this->caught(fn () => $tp->tripComplete($today, null, null, $u)), 'Only a started trip');
        }));

        $this->t('A completed trip is charged to the folio of a guest who is in the hotel, once', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            [$res, $folio] = $this->inHouse($u, $f);
            $v = $this->tpVehicle($u);
            $d = $this->tpDriver($u);
            $tp = $this->tp();
            $t = $this->tpTrip($u, ['date' => $this->day($u, 0), 'time' => '11:00', 'vehicle' => (string) $v->id, 'driver' => (string) $d->id, 'reservation' => (string) $res->id]);
            if ($this->mustSay($this->caught(fn () => $tp->tripCharge($t, $u)), 'Only a completed') !== true) {
                return 'charged before completing';
            }
            $tp->tripStart($t, $u);
            $tp->tripComplete($t->refresh(), '5', '30.00', $u);
            $charge = $tp->tripCharge($t->refresh(), $u);
            if (($charge->data['category'] ?? '') !== 'transport' || (int) ($charge->data['amount'] ?? 0) !== $this->cents('30.00') || (string) ($charge->data['folio'] ?? '') !== (string) $folio->id) {
                return 'charge: ' . json_encode($charge->data);
            }
            if ($this->mustSay($this->caught(fn () => $tp->tripCharge($t->refresh(), $u)), 'already charged') !== true) {
                return 'charged twice';
            }
            $solo = $this->tpTrip($u, ['date' => $this->day($u, 0), 'time' => '15:00', 'vehicle' => (string) $v->id, 'driver' => (string) $d->id]);
            $tp->tripStart($solo, $u);
            $tp->tripComplete($solo->refresh(), null, '10.00', $u);
            if ($this->mustSay($this->caught(fn () => $tp->tripCharge($solo->refresh(), $u)), 'no reservation') !== true) {
                return 'a trip without a reservation was charged';
            }
            $out = $this->fdRes($u, $f['type'], ['guest_name' => 'Not Arrived']);
            $far = $this->tpTrip($u, ['date' => $this->day($u, 0), 'time' => '18:00', 'vehicle' => (string) $v->id, 'driver' => (string) $d->id, 'reservation' => (string) $out->id]);
            $tp->tripStart($far, $u);
            $tp->tripComplete($far->refresh(), null, '10.00', $u);
            return $this->mustSay($this->caught(fn () => $tp->tripCharge($far->refresh(), $u)), 'not in the hotel');
        }));

        $this->t('Airport pickup: flight rules, trip made from it, cancel with the trip, completing the trip marks it met', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $v = $this->tpVehicle($u);
            $d = $this->tpDriver($u);
            $rate = $this->tpRate($u);
            $tp = $this->tp();
            $base = ['passenger' => 'Mrs Khan', 'pax' => '2', 'flight_no' => 'pk 301', 'airline' => 'PIA', 'terminal' => 'T1', 'arrival_date' => $this->day($u, 0), 'arrival_time' => '12:30', 'luggage' => '3'];
            foreach ([[['flight_no' => 'XX'], 'like PK 301'], [['arrival_time' => '12.30'], 'like 14:30'], [['arrival_date' => $this->day($u, -1)], 'passed']] as [$over, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->mk('airport_pickups', array_merge($base, $over), $u)), $needle) !== true) {
                    return 'rule for "' . $needle . '" did not hold';
                }
            }
            $p = $this->mk('airport_pickups', $base, $u)->refresh();
            if (($p->data['status'] ?? '') !== 'expected' || ($p->data['flight_no'] ?? '') !== 'PK 301' || !preg_match('/^PU\d{6}$/', (string) $p->data['number'])) {
                return 'new pickup: ' . json_encode($p->data);
            }
            $tp->pickupLanded($p, $u);
            if ($this->mustSay($this->caught(fn () => $tp->pickupLanded($p->refresh(), $u)), 'already landed') !== true) {
                return 'landed twice';
            }
            $trip = $tp->pickupMakeTrip($p->refresh(), (string) $rate->id, $u);
            if (($trip->data['kind'] ?? '') !== 'airport_pickup' || ($trip->data['time'] ?? '') !== '12:30' || (string) ($trip->data['pickup_ref'] ?? '') !== (string) $p->id || (string) ($p->refresh()->data['trip'] ?? '') !== (string) $trip->id) {
                return 'trip of the pickup: ' . json_encode($trip->data);
            }
            if ($this->mustSay($this->caught(fn () => $tp->pickupMakeTrip($p, null, $u)), 'already has a trip') !== true) {
                return 'two trips for one pickup';
            }
            $this->hpUpd('trips', $trip, ['kind' => 'airport_pickup', 'date' => $this->day($u, 0), 'time' => '12:30', 'passenger' => 'Mrs Khan', 'pax' => '2', 'pickup' => 'Airport', 'dropoff' => 'Hotel', 'vehicle' => (string) $v->id, 'driver' => (string) $d->id, 'rate' => (string) $rate->id], $u);
            $tp->tripStart($trip->refresh(), $u);
            $tp->tripComplete($trip->refresh(), '15', null, $u);
            if (($p->refresh()->data['status'] ?? '') !== 'met') {
                return 'the pickup is ' . ($p->data['status'] ?? '') . ' after the trip was completed';
            }
            $p2 = $this->mk('airport_pickups', array_merge($base, ['passenger' => 'Mr Shah', 'flight_no' => 'EK 612', 'arrival_time' => '20:00']), $u)->refresh();
            $t2 = $tp->pickupMakeTrip($p2, null, $u);
            $tp->pickupClose($p2->refresh(), 'cancelled', $u);
            if (($t2->refresh()->data['status'] ?? '') !== 'cancelled' || ($p2->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'cancelling the pickup did not cancel its trip: ' . ($t2->data['status'] ?? '');
            }
            return $this->mustSay($this->caught(fn () => $tp->pickupClose($p2, 'no_show', $u)), 'already cancelled');
        }));
    }

    private function groupHttpTransport(): void
    {
        $this->group('55. Pages of sub-phase 5.3 (real requests, nothing is kept)');
        foreach (['vehicles' => 'Vehicles', 'drivers' => 'Drivers', 'trips' => 'Trips', 'airport_pickups' => 'Airport Pickups', 'transport_rates' => 'Pricing'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the front desk agent has no access to Vehicles', '/r/vehicles', 'isb.frontdesk', [403]);
        $this->page('the Trips tile goes to its list', '/m/transport/trips', 'chainA.owner', [302], [], [], '/r/trips');
        $this->page('the Pricing tile goes to its list', '/m/transport/pricing', 'chainA.owner', [302], [], [], '/r/transport_rates');
        $this->page('Transport dashboard shows real counts', '/m/transport', 'chainA.owner', [200], ['Trips today']);
        $this->page('the Transport day board opens', '/transport/board', 'isb.gm', [200], ['Transport day board']);
        $this->page('the front desk agent cannot open the day board', '/transport/board', 'isb.frontdesk', [403]);

        $this->t('the pages of a trip, a pickup, a vehicle and a driver show their buttons and warnings', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $v = $this->tpVehicle($u);
            $old = $this->tpVehicle($u, ['plate' => 'OLD-1', 'insurance_expiry' => $this->day($u, -3)]);
            $d = $this->tpDriver($u);
            $t = $this->tpTrip($u, ['vehicle' => (string) $v->id, 'driver' => (string) $d->id]);
            $req = $this->tpTrip($u, ['time' => '20:00']);
            $p = $this->mk('airport_pickups', ['passenger' => 'Mrs Khan', 'pax' => '2', 'flight_no' => 'PK 301', 'arrival_date' => $this->day($u, 0), 'arrival_time' => '12:30'], $u)->refresh();
            $checks = [
                ['/r/trips/' . $t->id, ['This trip is assigned', 'Start the trip', 'Cancel the trip']],
                ['/r/trips/' . $req->id, ['This trip is requested', 'choose a vehicle and a driver']],
                ['/r/airport_pickups/' . $p->id, ['This pickup is expected', 'Make the trip', 'Flight has landed']],
                ['/r/vehicles/' . $old->id, ['Coming trips', 'Insurance ended on']],
                ['/r/vehicles/' . $v->id, ['Coming trips', 'ABC-123']],
                ['/r/drivers/' . $d->id, ['Coming trips']],
                ['/transport/board?date=' . $this->day($u, 3), ['Mr Ali', 'ABC-123', 'Insurance']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (stripos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function mt(): \App\Services\MaintenanceService
    {
        return app(\App\Services\MaintenanceService::class);
    }

    private function mtVendor(User $u, array $over = []): Record
    {
        return $this->mk('maintenance_vendors', array_merge(['name' => 'CoolAir Services', 'trade' => 'hvac', 'status' => 'active'], $over), $u)->refresh();
    }

    private function mtAsset(User $u, array $over = []): Record
    {
        return $this->mk('assets', array_merge(['code' => 'AC-01', 'name' => 'Split AC lobby', 'category' => 'hvac', 'status' => 'in_service'], $over), $u)->refresh();
    }

    private function mtOrder(User $u, array $over = []): Record
    {
        return $this->mk('work_orders', array_merge(['title' => 'Leaking tap', 'priority' => 'normal', 'category' => 'plumbing', 'location' => 'Lobby'], $over), $u)->refresh();
    }

    private function groupMaintenance(): void
    {
        $this->group('56. Maintenance: vendors, assets, work orders, preventive schedule, warranty (sub-phase 5.4)');

        $this->t('the five Maintenance features have real screens', fn () => $this->rolled(function () {
            foreach (['work_orders' => 'reg.work_orders.index', 'preventive_schedule' => 'reg.pm_schedules.index', 'assets' => 'reg.assets.index', 'vendors' => 'reg.maintenance_vendors.index', 'warranty' => 'maintenance.warranty'] as $k => $route) {
                if ((Modules::BUILT['maintenance.' . $k] ?? '') !== $route) {
                    return 'maintenance.' . $k . ' is not wired to ' . $route;
                }
            }
            foreach (['work_orders', 'pm_schedules', 'assets', 'maintenance_vendors'] as $r) {
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            return true;
        }));

        $this->t('Vendors and assets: duplicates, dates, retiring', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->mtVendor($u);
            if ($this->mustSay($this->caught(fn () => $this->mtVendor($u)), 'already used') !== true) {
                return 'a duplicate vendor name was accepted';
            }
            $a = $this->mtAsset($u, ['purchase_date' => $this->day($u, -100), 'warranty_until' => $this->day($u, 30)]);
            if ($this->mustSay($this->caught(fn () => $this->mtAsset($u)), 'already used') !== true) {
                return 'a duplicate asset code was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mtAsset($u, ['code' => 'AC-02', 'purchase_date' => $this->day($u, -10), 'warranty_until' => $this->day($u, -20)])), 'before the purchase') !== true) {
                return 'a warranty ending before the purchase was accepted';
            }
            if ($this->mt()->warrantyState($a, $this->day($u, 0)) !== 'ending') {
                return 'a warranty ending in 30 days is not "ending"';
            }
            $w = $this->mtOrder($u, ['asset' => (string) $a->id, 'title' => 'AC not cooling']);
            $a->refresh();
            $a->data = array_merge($a->data, ['status' => 'retired']);
            $in = ['code' => 'AC-01', 'name' => 'Split AC lobby', 'category' => 'hvac', 'status' => 'retired'];
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('assets', $a, $in, $u)), 'still open') !== true) {
                return 'an asset with an open work order was retired';
            }
            return true;
        }));

        $this->t('Work order: needs a place, valid dates, active vendor, number and warranty flag', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->mtOrder($u, ['location' => ''])), 'Say where') !== true) {
                return 'a work order with no place was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mtOrder($u, ['block_room' => '1'])), 'choose the room') !== true) {
                return 'blocking a room without a room was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mtOrder($u, ['reported_on' => $this->day($u, 3)])), 'not come yet') !== true) {
                return 'a future report date was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mtOrder($u, ['reported_on' => $this->day($u, -2), 'due_date' => $this->day($u, -5)])), 'before the day') !== true) {
                return 'a due date before the report was accepted';
            }
            $v = $this->mtVendor($u, ['name' => 'Old Vendor', 'status' => 'inactive']);
            if ($this->mustSay($this->caught(fn () => $this->mtOrder($u, ['vendor' => (string) $v->id])), 'active vendor') !== true) {
                return 'an inactive vendor was accepted';
            }
            $a = $this->mtAsset($u, ['warranty_until' => $this->day($u, 90)]);
            $w = $this->mtOrder($u, ['asset' => (string) $a->id]);
            if (($w->data['warranty'] ?? '') !== 'yes' || ($w->data['status'] ?? '') !== 'open' || !preg_match('/^WO\d{6}$/', (string) ($w->data['number'] ?? ''))) {
                return 'number, status or warranty flag wrong: ' . json_encode($w->data);
            }
            $w2 = $this->mtOrder($u, ['title' => 'Other']);
            if (($w2->data['warranty'] ?? 'x') !== '' || $w2->data['number'] === $w->data['number']) {
                return 'second order: warranty flag or number wrong';
            }
            return true;
        }));

        $this->t('Work order road: start blocks the room and the asset, hold, resume, complete releases both', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $room = Record::query()->where('register', 'rooms')->where('data->number', '101')->first();
            $a = $this->mtAsset($u, ['room' => (string) $room->id]);
            $w = $this->mtOrder($u, ['asset' => (string) $a->id, 'room' => (string) $room->id, 'block_room' => '1', 'title' => 'AC dead']);
            if ($this->mustSay($this->caught(fn () => $this->mt()->woComplete($w, 'x', '1.00', $u)), 'in progress') !== true) {
                return 'an open order was completed';
            }
            $this->mt()->woStart($w, $u);
            $w->refresh(); $room->refresh(); $a->refresh();
            if (($w->data['status'] ?? '') !== 'in_progress' || ($room->data['status'] ?? '') !== 'out_of_order' || ($a->data['status'] ?? '') !== 'under_repair' || ($w->data['blocked'] ?? '') !== 'yes') {
                return 'start did not block the room and the asset: ' . ($w->data['status'] ?? '') . '/' . ($room->data['status'] ?? '') . '/' . ($a->data['status'] ?? '');
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('work_orders', $w, ['title' => 'Changed', 'priority' => 'normal', 'category' => 'plumbing', 'location' => 'Lobby'], $u)), 'open or on hold') !== true) {
                return 'a work order in progress could be edited';
            }
            if ($this->mustSay($this->caught(fn () => $this->mt()->woHold($w, '', $u)), 'why') !== true && $this->mustSay($this->caught(fn () => $this->mt()->woHold($w, '', $u)), 'reason') !== true) {
                return 'hold without a reason was accepted';
            }
            $this->mt()->woHold($w, 'Waiting for a part', $u);
            $w->refresh();
            if (($w->data['status'] ?? '') !== 'on_hold') {
                return 'hold did not work';
            }
            $this->mt()->woStart($w, $u);
            if ($this->mustSay($this->caught(fn () => $this->mt()->woComplete($w->refresh(), '', '1.00', $u)), 'what was done') !== true && $this->mustSay($this->caught(fn () => $this->mt()->woComplete($w->refresh(), '', '1.00', $u)), 'done') !== true) {
                return 'completing without a resolution was accepted';
            }
            $this->mt()->woComplete($w->refresh(), 'Replaced the gas', '25.50', $u);
            $w->refresh(); $room->refresh(); $a->refresh();
            if (($w->data['status'] ?? '') !== 'completed' || (int) ($w->data['cost'] ?? 0) !== $this->cents('25.50')) {
                return 'complete: status or cost wrong: ' . json_encode($w->data);
            }
            if (($room->data['status'] ?? '') !== 'dirty') {
                return 'the room did not come back as dirty: ' . ($room->data['status'] ?? '');
            }
            if (($a->data['status'] ?? '') !== 'in_service') {
                return 'the asset is not back in service';
            }
            if (count($this->mt()->historyOf($a)) !== 1) {
                return 'the asset history does not list the work order';
            }
            return true;
        }));

        $this->t('Cancel needs a reason and releases the room', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $this->roomsFixture($u);
            $room = Record::query()->where('register', 'rooms')->where('data->number', '101')->first();
            $w = $this->mtOrder($u, ['room' => (string) $room->id, 'block_room' => '1']);
            if ($this->mustSay($this->caught(fn () => $this->mt()->woCancel($w, '', $u)), 'reason') !== true) {
                return 'cancel without a reason was accepted';
            }
            $this->mt()->woCancel($w, 'Fixed by the guest', $u);
            if (($w->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'cancel did not work';
            }
            if ($this->mustSay($this->caught(fn () => $this->mt()->woStart($w, $u)), 'cancelled') !== true && ($w->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'a cancelled order was started';
            }
            return true;
        }));

        $this->t('Preventive schedule: next due, work order made once, completing moves the next date', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->mtAsset($u);
            $s = $this->mk('pm_schedules', ['title' => 'Clean AC filters', 'asset' => (string) $a->id, 'frequency' => 'monthly', 'start_date' => $this->day($u, 0), 'checklist' => 'Remove, wash, refit', 'status' => 'active'], $u)->refresh();
            if (!preg_match('/^PM\d{6}$/', (string) ($s->data['number'] ?? '')) || ($s->data['next_due'] ?? '') !== $this->day($u, 0)) {
                return 'number or next_due wrong: ' . json_encode($s->data);
            }
            $rows = $this->mt()->dueList($this->day($u, 0), 7);
            if (count($rows) !== 1 || $rows[0]['open'] !== null) {
                return 'the due list is wrong';
            }
            $w = $this->mt()->scheduleMake($s, $u);
            if (($w->data['schedule'] ?? '') !== (string) $s->id || stripos((string) $w->data['title'], 'Routine') === false) {
                return 'the work order of the schedule is wrong: ' . json_encode($w->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mt()->scheduleMake($s, $u)), 'open work order') !== true) {
                return 'a second work order was made while one is open';
            }
            if ($this->mt()->makeAllDue($u) !== 0) {
                return 'makeAllDue made another order';
            }
            $this->mt()->woStart($w, $u);
            $this->mt()->woComplete($w->refresh(), 'Done', '0.00', $u);
            $s->refresh();
            $today = $this->day($u, 0);
            if (($s->data['last_done'] ?? '') !== $today || ($s->data['next_due'] ?? '') !== date('Y-m-d', strtotime($today . ' +1 month'))) {
                return 'the next due date did not move: ' . json_encode($s->data);
            }
            $p = $this->mk('pm_schedules', ['title' => 'Check lift', 'asset' => (string) $a->id, 'frequency' => 'weekly', 'start_date' => $this->day($u, -3), 'status' => 'active'], $u)->refresh();
            if ($this->mt()->makeAllDue($u) !== 1) {
                return 'makeAllDue should make one order for the overdue schedule';
            }
            $z = $this->mk('pm_schedules', ['title' => 'Paused job', 'asset' => (string) $a->id, 'frequency' => 'weekly', 'start_date' => $this->day($u, 0), 'status' => 'paused'], $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $this->mt()->scheduleMake($z, $u)), 'paused') !== true) {
                return 'a paused schedule made a work order';
            }
            return true;
        }));

        $this->t('Dashboard facts and the warranty list', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->mtAsset($u, ['warranty_until' => $this->day($u, 20)]);
            $this->mtAsset($u, ['code' => 'AC-09', 'name' => 'Old unit', 'warranty_until' => $this->day($u, -20)]);
            $this->mtOrder($u, ['priority' => 'urgent', 'asset' => (string) $a->id, 'reported_on' => $this->day($u, -6), 'due_date' => $this->day($u, -1)]);
            $f = $this->mt()->facts($u);
            if ($f['open'] !== 1 || $f['urgent'] !== 1 || $f['overdue'] !== 1 || $f['warranty'] !== 1) {
                return 'facts are wrong: ' . json_encode($f);
            }
            $list = $this->mt()->warrantyList($this->day($u, 0));
            if (count($list) !== 2 || $list[0]['state'] !== 'expired' || $list[1]['state'] !== 'ending') {
                return 'the warranty list is wrong';
            }
            return true;
        }));
    }

    private function groupHttpMaintenance(): void
    {
        $this->group('57. Pages of sub-phase 5.4 (real requests, nothing is kept)');
        foreach (['work_orders' => 'Work Orders', 'pm_schedules' => 'Preventive Schedule', 'assets' => 'Assets', 'maintenance_vendors' => 'Vendors'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the front desk agent has no access to Work Orders', '/r/work_orders', 'isb.frontdesk', [403]);
        $this->page('the Assets tile goes to its list', '/m/maintenance/assets', 'chainA.owner', [302], [], [], '/r/assets');
        $this->page('the Work Orders tile goes to its list', '/m/maintenance/work_orders', 'chainA.owner', [302], [], [], '/r/work_orders');
        $this->page('the Warranty tile goes to its page', '/m/maintenance/warranty', 'chainA.owner', [302], [], [], '/maintenance/warranty');
        $this->page('Maintenance dashboard shows real counts', '/m/maintenance', 'chainA.owner', [200], ['Open work orders']);
        $this->page('the Warranty page opens', '/maintenance/warranty', 'isb.gm', [200], ['Warranty']);
        $this->page('the routine jobs page opens', '/maintenance/due', 'isb.gm', [200], ['Routine jobs due']);
        $this->page('the front desk agent cannot open the warranty page', '/maintenance/warranty', 'isb.frontdesk', [403]);

        $this->t('the pages of a work order, an asset and a schedule show their buttons', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->mtAsset($u, ['warranty_until' => $this->day($u, 20)]);
            $w = $this->mtOrder($u, ['asset' => (string) $a->id]);
            $s = $this->mk('pm_schedules', ['title' => 'Clean AC filters', 'asset' => (string) $a->id, 'frequency' => 'monthly', 'start_date' => $this->day($u, 0), 'status' => 'active'], $u)->refresh();
            $checks = [
                ['/r/work_orders/' . $w->id, ['This work order is open', 'Start the work', 'under warranty']],
                ['/r/assets/' . $a->id, ['Warranty: ends soon', 'Work history']],
                ['/r/pm_schedules/' . $s->id, ['Next due', 'Make the work order now']],
                ['/maintenance/due', ['Clean AC filters']],
                ['/maintenance/warranty', ['Split AC lobby', 'ends soon']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (stripos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function sc(): \App\Services\SecurityService
    {
        return app(\App\Services\SecurityService::class);
    }

    private function scVisitor(User $u, array $over = []): Record
    {
        return $this->mk('visitors', array_merge(['name' => 'Bilal Raza', 'purpose' => 'meeting', 'host_staff' => 'Front office manager'], $over), $u)->refresh();
    }

    private function scIncident(User $u, array $over = []): Record
    {
        return $this->mk('incidents', array_merge(['title' => 'Wallet missing', 'kind' => 'theft', 'severity' => 'medium', 'occurred_on' => $this->day($u, 0), 'location' => 'Lobby'], $over), $u)->refresh();
    }

    private function scPatrol(User $u, array $over = []): Record
    {
        return $this->mk('patrols', array_merge(['title' => 'Night round', 'date' => $this->day($u, 0), 'checkpoints' => "Main gate\nParking\nRoof door"], $over), $u)->refresh();
    }

    private function scKey(User $u, array $over = []): Record
    {
        return $this->mk('key_events', array_merge(['key_ref' => 'MK-1', 'event' => 'issued', 'occurred_on' => $this->day($u, 0), 'holder' => 'Housekeeping lead'], $over), $u)->refresh();
    }

    private function groupSecurity(): void
    {
        $this->group('58. Security: visitors, incidents, patrols, key events, access log (sub-phase 5.5)');

        $this->t('the five Security features have real screens', fn () => $this->rolled(function () {
            foreach (['visitors' => 'visitors', 'incidents' => 'incidents', 'patrols' => 'patrols', 'key_events' => 'key_events', 'access_log' => 'access_log'] as $k => $r) {
                if ((Modules::BUILT['security.' . $k] ?? '') !== 'reg.' . $r . '.index') {
                    return 'security.' . $k . ' is not wired to reg.' . $r . '.index';
                }
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            return true;
        }));

        $this->t('Visitor: rules, number, check in, check out, refuse', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->scVisitor($u, ['host_staff' => ''])), 'receiving the visitor') !== true) {
                return 'a visitor with nobody to receive was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->scVisitor($u, ['purpose' => 'guest_visit'])), 'reservation') !== true) {
                return 'a guest visit without a reservation was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->scVisitor($u, ['expected_time' => '25:99'])), 'like 14:30') !== true) {
                return 'a wrong time was accepted';
            }
            $v = $this->scVisitor($u);
            if (!preg_match('/^VS\d{6}$/', (string) ($v->data['number'] ?? '')) || ($v->data['status'] ?? '') !== 'expected' || ($v->data['visit_date'] ?? '') !== $this->day($u, 0)) {
                return 'number, status or date wrong: ' . json_encode($v->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->sc()->visitorOut($v, $u)), 'inside') !== true) {
                return 'a visitor who did not come was checked out';
            }
            $this->sc()->visitorIn($v, $u);
            $v->refresh();
            if (($v->data['status'] ?? '') !== 'in' || !preg_match('/^\d\d:\d\d$/', (string) ($v->data['time_in'] ?? ''))) {
                return 'check in did not work';
            }
            if (count($this->sc()->insideNow()) !== 1) {
                return 'insideNow is wrong';
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('visitors', $v, ['name' => 'Changed', 'purpose' => 'meeting', 'host_staff' => 'X'], $u)), 'not arrived') !== true) {
                return 'a visitor who is inside could be edited';
            }
            $this->sc()->visitorOut($v->refresh(), $u);
            if (($v->refresh()->data['status'] ?? '') !== 'out') {
                return 'check out did not work';
            }
            $w = $this->scVisitor($u, ['name' => 'Second']);
            if ($this->mustSay($this->caught(fn () => $this->sc()->visitorRefuse($w, '', $u)), 'reason') !== true) {
                return 'refusing without a reason was accepted';
            }
            $this->sc()->visitorRefuse($w, 'No ID', $u);
            if (($w->refresh()->data['status'] ?? '') !== 'refused') {
                return 'refuse did not work';
            }
            $x = $this->scVisitor($u, ['name' => 'Walk in', 'arrived_now' => '1']);
            return ($x->data['status'] ?? '') === 'in' ? true : 'arrived now did not start as inside';
        }));

        $this->t('Visitor of a guest: only while the guest is checked in', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $res = $this->fdRes($u, $f['type']);
            $v = $this->scVisitor($u, ['purpose' => 'guest_visit', 'reservation' => (string) $res->id, 'host_staff' => '']);
            if ($this->mustSay($this->caught(fn () => $this->sc()->visitorIn($v, $u)), 'not checked in') !== true) {
                return 'a visitor was received for a guest who is not in the hotel';
            }
            if ($this->mustSay($this->caught(fn () => $this->scVisitor($u, ['name' => 'Now', 'purpose' => 'guest_visit', 'reservation' => (string) $res->id, 'host_staff' => '', 'arrived_now' => '1'])), 'not checked in') !== true) {
                return 'arrived now was accepted for a guest who is not in the hotel';
            }
            [$in] = $this->inHouse($u, $f);
            $v2 = $this->scVisitor($u, ['name' => 'Cousin', 'purpose' => 'guest_visit', 'reservation' => (string) $in->id, 'host_staff' => '']);
            $this->sc()->visitorIn($v2, $u);
            return ($v2->refresh()->data['status'] ?? '') === 'in' ? true : 'the visitor of an in-house guest was not checked in';
        }));

        $this->t('Incident: rules, investigate, close needs the outcome, closed cannot be edited', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->scIncident($u, ['occurred_on' => $this->day($u, 2)])), 'not come yet') !== true) {
                return 'a future incident was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->scIncident($u, ['location' => ''])), 'where') !== true) {
                return 'an incident with no place was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->scIncident($u, ['police_informed' => '1'])), 'police report') !== true) {
                return 'police informed without a reference was accepted';
            }
            $i = $this->scIncident($u);
            if (!preg_match('/^IN\d{6}$/', (string) ($i->data['number'] ?? '')) || ($i->data['status'] ?? '') !== 'open') {
                return 'number or status wrong';
            }
            $this->sc()->incidentInvestigate($i, $u);
            if ($this->mustSay($this->caught(fn () => $this->sc()->incidentInvestigate($i->refresh(), $u)), 'open incident') !== true) {
                return 'investigation started twice';
            }
            if ($this->mustSay($this->caught(fn () => $this->sc()->incidentClose($i->refresh(), '', $u)), 'outcome') !== true) {
                return 'closing without an outcome was accepted';
            }
            $this->sc()->incidentClose($i->refresh(), 'Wallet found in the lift', $u);
            $i->refresh();
            if (($i->data['status'] ?? '') !== 'closed' || ($i->data['closed_on'] ?? '') !== $this->day($u, 0)) {
                return 'close did not work';
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('incidents', $i, ['title' => 'x', 'kind' => 'theft', 'severity' => 'low', 'occurred_on' => $this->day($u, 0), 'location' => 'Lobby'], $u)), 'still open') !== true) {
                return 'a closed incident could be edited';
            }
            return true;
        }));

        $this->t('Patrol: checkpoints, ticking, completing with missed checkpoints', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->scPatrol($u, ['checkpoints' => "Gate\ngate"])), 'twice') !== true) {
                return 'a repeated checkpoint was accepted';
            }
            $p = $this->scPatrol($u);
            if (count($this->sc()->checkpointsOf($p)) !== 3) {
                return 'the checkpoints were not read';
            }
            if ($this->mustSay($this->caught(fn () => $this->sc()->patrolTick($p, 0, $u)), 'start the patrol') !== true) {
                return 'a checkpoint was ticked before the start';
            }
            $this->sc()->patrolStart($p, $u);
            $this->sc()->patrolTick($p->refresh(), 0, $u);
            $this->sc()->patrolTick($p->refresh(), 1, $u);
            if ($this->mustSay($this->caught(fn () => $this->sc()->patrolTick($p->refresh(), 1, $u)), 'already ticked') !== true) {
                return 'a checkpoint was ticked twice';
            }
            if ($this->mustSay($this->caught(fn () => $this->sc()->patrolComplete($p->refresh(), '', $u)), 'not ticked') !== true) {
                return 'completing with a missed checkpoint and no note was accepted';
            }
            $this->sc()->patrolComplete($p->refresh(), 'Roof door locked', $u);
            if (($p->refresh()->data['status'] ?? '') !== 'completed') {
                return 'complete did not work';
            }
            $q = $this->scPatrol($u, ['title' => 'Day round', 'checkpoints' => 'Gate']);
            $this->sc()->patrolStart($q, $u);
            $this->sc()->patrolTick($q->refresh(), 0, $u);
            $this->sc()->patrolComplete($q->refresh(), '', $u);
            return ($q->refresh()->data['status'] ?? '') === 'completed' ? true : 'a full patrol was not completed';
        }));

        $this->t('Key events: issued, returned, lost, and the keys out now', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->scKey($u, ['event' => 'returned'])), 'not out') !== true) {
                return 'a key that was never issued was returned';
            }
            if ($this->mustSay($this->caught(fn () => $this->scKey($u, ['holder' => ''])), 'who received') !== true) {
                return 'a key issued to nobody was accepted';
            }
            $this->scKey($u);
            if ($this->mustSay($this->caught(fn () => $this->scKey($u)), 'already out') !== true) {
                return 'a key was issued twice';
            }
            if (count($this->sc()->keysOut()) !== 1 || $this->sc()->keyState('mk-1') !== 'out') {
                return 'the key is not listed as out';
            }
            $this->scKey($u, ['event' => 'returned', 'holder' => '']);
            if ($this->sc()->keyState('MK-1') !== 'in' || count($this->sc()->keysOut()) !== 0) {
                return 'the returned key is still out';
            }
            $this->scKey($u, ['key_ref' => 'CARD-7', 'holder' => 'Guest']);
            if ($this->mustSay($this->caught(fn () => $this->scKey($u, ['key_ref' => 'CARD-7', 'event' => 'lost', 'holder' => ''])), 'how the key') !== true) {
                return 'a lost key without a reason was accepted';
            }
            $this->scKey($u, ['key_ref' => 'CARD-7', 'event' => 'lost', 'holder' => '', 'reason' => 'Guest said it fell']);
            if ($this->sc()->keyState('CARD-7') !== 'lost' || count($this->sc()->keysOut()) !== 1) {
                return 'the lost key is not listed';
            }
            return true;
        }));

        $this->t('Access log: area rules, time, mark as left, facts', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->mk('access_log', ['person' => 'Electrician', 'kind' => 'contractor', 'area' => 'other'], $u)), 'which area') !== true) {
                return 'area other without a note was accepted';
            }
            $a = $this->mk('access_log', ['person' => 'Electrician', 'kind' => 'contractor', 'area' => 'server_room', 'purpose' => 'Cable check'], $u)->refresh();
            if (!preg_match('/^AC\d{6}$/', (string) ($a->data['number'] ?? '')) || ($a->data['status'] ?? '') !== 'inside' || !preg_match('/^\d\d:\d\d$/', (string) ($a->data['time_in'] ?? ''))) {
                return 'number, status or time wrong: ' . json_encode($a->data);
            }
            $this->scIncident($u);
            $this->scVisitor($u, ['arrived_now' => '1']);
            $f = $this->sc()->facts($u);
            if ($f['inside'] !== 1 || $f['incidents_open'] !== 1 || $f['visitors_in'] !== 1) {
                return 'facts are wrong: ' . json_encode($f);
            }
            $this->sc()->accessLeft($a, $u);
            if (($a->refresh()->data['status'] ?? '') !== 'left') {
                return 'mark as left did not work';
            }
            if ($this->mustSay($this->caught(fn () => $this->sc()->accessLeft($a, $u)), 'already left') !== true) {
                return 'left twice';
            }
            return true;
        }));
    }

    private function groupHttpSecurity(): void
    {
        $this->group('59. Pages of sub-phase 5.5 (real requests, nothing is kept)');
        foreach (['visitors' => 'Visitors', 'incidents' => 'Incidents', 'patrols' => 'Patrols', 'key_events' => 'Key Events', 'access_log' => 'Access Log'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the front desk agent has no access to Incidents', '/r/incidents', 'isb.frontdesk', [403]);
        $this->page('the Patrols tile goes to its list', '/m/security/patrols', 'chainA.owner', [302], [], [], '/r/patrols');
        $this->page('the Access Log tile goes to its list', '/m/security/access_log', 'chainA.owner', [302], [], [], '/r/access_log');
        $this->page('Security dashboard shows real counts', '/m/security', 'chainA.owner', [200], ['Visitors inside']);
        $this->page('the Inside now page opens', '/security/inside', 'isb.gm', [200], ['Inside now']);
        $this->page('the Keys out now page opens', '/security/keys', 'isb.gm', [200], ['Keys out now']);
        $this->page('the front desk agent cannot open Inside now', '/security/inside', 'isb.frontdesk', [403]);

        $this->t('the pages of a visitor, an incident, a patrol and an access entry show their buttons', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $v = $this->scVisitor($u);
            $i = $this->scIncident($u);
            $p = $this->scPatrol($u);
            $a = $this->mk('access_log', ['person' => 'Electrician', 'kind' => 'contractor', 'area' => 'server_room'], $u)->refresh();
            $this->scKey($u);
            $checks = [
                ['/r/visitors/' . $v->id, ['This visitor is expected', 'Check in', 'Refuse']],
                ['/r/incidents/' . $i->id, ['This incident is open', 'Start the investigation', 'Close the incident']],
                ['/r/patrols/' . $p->id, ['This patrol is planned', 'Start the patrol', 'Parking']],
                ['/r/access_log/' . $a->id, ['This person is inside', 'Mark as left']],
                ['/security/inside', ['Electrician']],
                ['/security/keys', ['MK-1', 'Housekeeping lead']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (stripos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function mg(): \App\Services\MarketingService
    {
        return app(\App\Services\MarketingService::class);
    }

    private function mgTemplate(User $u, array $over = []): Record
    {
        return $this->mk('mk_templates', array_merge(['name' => 'Summer offer', 'channel' => 'email', 'subject' => 'Hello {guest_name}', 'body' => "Dear {guest_name}, welcome back to {hotel}. Use {promo_code}: {promo_detail}.", 'status' => 'active'], $over), $u)->refresh();
    }

    private function mgSegment(User $u, array $over = []): Record
    {
        return $this->mk('segments', array_merge(['name' => 'Everyone', 'guest_kind' => 'any', 'status' => 'active'], $over), $u)->refresh();
    }

    private function mgPromo(User $u, array $over = []): Record
    {
        return $this->mk('promotions', array_merge(['code' => 'summer10', 'name' => 'Summer 10', 'kind' => 'percent', 'percent' => '10', 'valid_from' => $this->day($u, -5), 'valid_to' => $this->day($u, 30), 'min_nights' => '2', 'status' => 'active'], $over), $u)->refresh();
    }

    private function mgCampaign(User $u, Record $t, Record $sg, array $over = []): Record
    {
        return $this->mk('campaigns', array_merge(['name' => 'Eid mail', 'template' => (string) $t->id, 'segment' => (string) $sg->id], $over), $u)->refresh();
    }

    private function mgConsent(User $u, Record $g, string $status, int $dayOffset, string $type = 'marketing_email'): void
    {
        $this->mk('consents', ['guest' => (string) $g->id, 'consent_type' => $type, 'status' => $status, 'date' => $this->day($u, $dayOffset)], $u);
    }

    private function groupMarketing(): void
    {
        $this->group('60. Marketing: templates, segments, promotions, campaigns, social posts, website widget (sub-phase 5.6)');

        $this->t('the six Marketing features have real screens', fn () => $this->rolled(function () {
            foreach (['campaigns' => 'campaigns', 'templates' => 'mk_templates', 'segments' => 'segments', 'social_posts' => 'social_posts', 'promotions' => 'promotions', 'website_widget' => 'widget_settings'] as $k => $r) {
                if ((Modules::BUILT['marketing.' . $k] ?? '') !== 'reg.' . $r . '.index') {
                    return 'marketing.' . $k . ' is not wired to reg.' . $r . '.index';
                }
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            return true;
        }));

        $this->t('Templates: subject, unknown words, SMS length, duplicates, merge', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->mgTemplate($u, ['subject' => ''])), 'needs a subject') !== true) {
                return 'an e-mail template without a subject was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mgTemplate($u, ['body' => 'Hi {nickname}'])), 'Unknown word') !== true) {
                return 'an unknown word was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mgTemplate($u, ['channel' => 'sms', 'subject' => '', 'body' => str_repeat('a', 481)])), '480') !== true) {
                return 'a long SMS was accepted';
            }
            $t = $this->mgTemplate($u);
            if ($this->mustSay($this->caught(fn () => $this->mgTemplate($u)), 'already used') !== true) {
                return 'a duplicate template name was accepted';
            }
            $g = $this->guest($u, ['full_name' => 'Ann Lee']);
            $p = $this->mgPromo($u);
            $m = $this->mg()->render($t, $g, $p);
            if ($m['subject'] !== 'Hello Ann Lee' || stripos($m['body'], 'SUMMER10') === false || stripos($m['body'], '10% off') === false || strpos($m['body'], '{') !== false) {
                return 'merge is wrong: ' . json_encode($m);
            }
            return true;
        }));

        $this->t('Promotions: rules, upper-case code, and the code check', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->mgPromo($u, ['code' => 'a b'])), '3 to 20') !== true) {
                return 'a code with a space was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mgPromo($u, ['percent' => '0'])), 'percent') !== true) {
                return 'zero percent was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mgPromo($u, ['kind' => 'amount', 'amount' => '0.00'])), 'amount') !== true) {
                return 'an amount promotion with no amount was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mgPromo($u, ['valid_to' => $this->day($u, -9)])), 'cannot end before') !== true) {
                return 'a promotion ending before it starts was accepted';
            }
            $p = $this->mgPromo($u);
            if (($p->data['code'] ?? '') !== 'SUMMER10') {
                return 'the code was not made upper case: ' . ($p->data['code'] ?? '');
            }
            if ($this->mustSay($this->caught(fn () => $this->mgPromo($u, ['code' => 'Summer10', 'name' => 'Other'])), 'already used') !== true) {
                return 'the same code in other letters was accepted';
            }
            $today = $this->day($u, 0);
            $ok = $this->mg()->promoCheck('summer10', 2, $today);
            if (!$ok['ok']) {
                return 'a good code was refused: ' . $ok['message'];
            }
            if ($this->mustSay($this->mg()->promoCheck('summer10', 1, $today)['message'], 'at least 2') !== true) {
                return 'the minimum nights were not checked';
            }
            if ($this->mustSay($this->mg()->promoCheck('nope', 2, $today)['message'], 'no promotion') !== true) {
                return 'an unknown code was accepted';
            }
            if ($this->mustSay($this->mg()->promoCheck('summer10', 2, $this->day($u, 60))['message'], 'ended') !== true) {
                return 'an ended promotion was accepted';
            }
            if ($this->mustSay($this->mg()->promoCheck('summer10', 2, $this->day($u, -20))['message'], 'starts on') !== true) {
                return 'a promotion that has not started was accepted';
            }
            $q = $this->mgPromo($u, ['code' => 'PAUSED5', 'name' => 'Paused', 'status' => 'paused']);
            if ($this->mustSay($this->mg()->promoCheck('PAUSED5', 2, $today)['message'], 'paused') !== true) {
                return 'a paused promotion was accepted';
            }
            $a = $this->mgPromo($u, ['code' => 'FLAT20', 'name' => 'Flat', 'kind' => 'amount', 'amount' => '20.00', 'percent' => '']);
            if (stripos($this->mg()->promoText($a), 'off') === false || ($a->data['percent'] ?? 1) != 0) {
                return 'an amount promotion is wrong: ' . json_encode($a->data);
            }
            return true;
        }));

        $this->t('Segments: rules and who is in them (VIP, blacklist, stays, last stay, nationality)', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->mgSegment($u, ['last_stay_from' => $this->day($u, 5), 'last_stay_to' => $this->day($u, 1)])), 'cannot be before') !== true) {
                return 'a last date before the first date was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->mgSegment($u, ['min_stays' => '101'])), 'least number') !== true) {
                return 'a text in least stays was accepted';
            }
            $a = $this->guest($u, ['full_name' => 'Ann Lee', 'email' => 'ann@example.com', 'nationality' => 'PK']);
            $b = $this->guest($u, ['full_name' => 'Bob Ray', 'email' => 'bob@example.com', 'nationality' => 'GB']);
            $c = $this->guest($u, ['full_name' => 'Cy Bad', 'email' => 'cy@example.com', 'nationality' => 'PK']);
            $gs = app(\App\Services\GuestService::class);
            $gs->setStatus($a->refresh(), 'vip', null, $u);
            $gs->setStatus($c->refresh(), 'blacklisted', 'Damage', $u);
            $all = $this->mgSegment($u);
            $ids = array_map(fn ($g) => (string) $g->id, $this->mg()->membersOf($all));
            if (!in_array((string) $a->id, $ids, true) || !in_array((string) $b->id, $ids, true) || in_array((string) $c->id, $ids, true)) {
                return 'all guests: the blacklisted guest is in, or a normal guest is missing';
            }
            $vip = $this->mgSegment($u, ['name' => 'VIPs', 'guest_kind' => 'vip']);
            $ids = array_map(fn ($g) => (string) $g->id, $this->mg()->membersOf($vip));
            if ($ids !== [(string) $a->id]) {
                return 'VIP segment is wrong: ' . json_encode($ids);
            }
            $pk = $this->mgSegment($u, ['name' => 'Pakistan', 'nationality' => 'PK']);
            $ids = array_map(fn ($g) => (string) $g->id, $this->mg()->membersOf($pk));
            if ($ids !== [(string) $a->id]) {
                return 'nationality segment is wrong (the blacklisted PK guest must stay out): ' . json_encode($ids);
            }
            $f = $this->roomsFixture($u);
            $this->inHouse($u, $f, ['guest' => (string) $b->id]);
            $two = $this->mgSegment($u, ['name' => 'Has stayed', 'min_stays' => '1']);
            $ids = array_map(fn ($g) => (string) $g->id, $this->mg()->membersOf($two));
            if ($ids !== [(string) $b->id]) {
                return 'segment with one stay is wrong: ' . json_encode($ids);
            }
            $recent = $this->mgSegment($u, ['name' => 'Recent', 'last_stay_from' => $this->day($u, 1)]);
            if (count($this->mg()->membersOf($recent)) !== 1) {
                return 'segment "last stay from tomorrow" should hold the guest who leaves in 2 days';
            }
            $old = $this->mgSegment($u, ['name' => 'Lapsed', 'last_stay_to' => $this->day($u, 0)]);
            if (count($this->mg()->membersOf($old)) !== 0) {
                return 'segment "last stay until today" should be empty';
            }
            return true;
        }));

        $this->t('Campaign: consent and contact decide who gets it; schedule, record as sent, cancel', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $t = $this->mgTemplate($u);
            $sg = $this->mgSegment($u);
            $a = $this->guest($u, ['full_name' => 'Ann Lee', 'email' => 'ann@example.com']);
            $b = $this->guest($u, ['full_name' => 'Bob Ray', 'email' => 'bob@example.com']);
            $n = $this->guest($u, ['full_name' => 'No Mail', 'email' => '']);
            $c = $this->mgCampaign($u, $t, $sg);
            if (!preg_match('/^CM\d{6}$/', (string) ($c->data['number'] ?? '')) || ($c->data['status'] ?? '') !== 'draft') {
                return 'number or status wrong: ' . json_encode($c->data);
            }
            $aud = $this->mg()->audience($c);
            if (count($aud['recipients']) !== 0 || $aud['no_consent'] < 2) {
                return 'without consent nobody should receive it: ' . json_encode([count($aud['recipients']), $aud['no_consent']]);
            }
            if ($this->mustSay($this->caught(fn () => $this->mg()->campSend($c, $u)), 'Nobody can be reached') !== true) {
                return 'a campaign with no audience was sent';
            }
            $this->mgConsent($u, $a, 'given', -10);
            $this->mgConsent($u, $b, 'given', -10);
            $this->mgConsent($u, $b, 'withdrawn', -1);
            $this->mgConsent($u, $n, 'given', -10);
            $aud = $this->mg()->audience($c);
            $ids = array_map(fn ($g) => (string) $g->id, $aud['recipients']);
            if ($ids !== [(string) $a->id]) {
                return 'audience is wrong: ' . json_encode($ids);
            }
            if ($aud['no_consent'] !== 1 || $aud['no_contact'] < 1) {
                return 'left-out counts are wrong: ' . json_encode([$aud['no_consent'], $aud['no_contact']]);
            }
            if ($this->mustSay($this->caught(fn () => $this->mg()->campSchedule($c, $u)), 'Write the day') !== true) {
                return 'a campaign with no day was scheduled';
            }
            $past = $this->mgCampaign($u, $t, $sg, ['name' => 'Past', 'scheduled_on' => $this->day($u, -2)]);
            if ($this->mustSay($this->caught(fn () => $this->mg()->campSchedule($past, $u)), 'already past') !== true) {
                return 'a past day was scheduled';
            }
            $fut = $this->mgCampaign($u, $t, $sg, ['name' => 'Future', 'scheduled_on' => $this->day($u, 3)]);
            $this->mg()->campSchedule($fut, $u);
            if (($fut->refresh()->data['status'] ?? '') !== 'scheduled') {
                return 'schedule did not work';
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('campaigns', $fut, ['name' => 'Changed', 'template' => (string) $t->id, 'segment' => (string) $sg->id], $u)), 'Only a draft') !== true) {
                return 'a scheduled campaign could be edited';
            }
            $this->mg()->campSend($fut, $u);
            $fut->refresh();
            if (($fut->data['status'] ?? '') !== 'sent' || (int) ($fut->data['recipients'] ?? 0) !== 1 || ($fut->data['sent_on'] ?? '') !== $this->day($u, 0)) {
                return 'send did not record the audience: ' . json_encode($fut->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mg()->campSend($fut, $u)), 'cannot be sent') !== true) {
                return 'a sent campaign was sent again';
            }
            if ($this->mustSay($this->caught(fn () => $this->mg()->campCancel($c, '', $u)), 'reason') !== true) {
                return 'cancel without a reason was accepted';
            }
            $this->mg()->campCancel($c, 'Changed plan', $u);
            if (($c->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'cancel did not work';
            }
            return true;
        }));

        $this->t('Campaign: an ended promotion or an inactive template blocks sending', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $t = $this->mgTemplate($u);
            $sg = $this->mgSegment($u);
            $a = $this->guest($u, ['full_name' => 'Ann Lee', 'email' => 'ann@example.com']);
            $this->mgConsent($u, $a, 'given', -3);
            $old = $this->mgPromo($u, ['code' => 'OLD1', 'name' => 'Old', 'valid_from' => $this->day($u, -20), 'valid_to' => $this->day($u, -10)]);
            $c = $this->mgCampaign($u, $t, $sg, ['promotion' => (string) $old->id]);
            if ($this->mustSay($this->caught(fn () => $this->mg()->campSend($c, $u)), 'ended') !== true) {
                return 'a campaign with an ended promotion was sent';
            }
            $in = $this->mgTemplate($u, ['name' => 'Off', 'status' => 'inactive']);
            if ($this->mustSay($this->caught(fn () => $this->mgCampaign($u, $in, $sg, ['name' => 'X'])), 'active template') !== true) {
                return 'an inactive template was accepted on a campaign';
            }
            return true;
        }));

        $this->t('Social posts: platform limit, link, schedule, posted, cancel', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $mk = fn (array $o = []) => $this->mk('social_posts', array_merge(['platform' => 'x', 'text' => 'Summer is here'], $o), $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $mk(['text' => str_repeat('a', 281)])), '280') !== true) {
                return 'a long post for X was accepted';
            }
            $mk(['platform' => 'facebook', 'text' => str_repeat('a', 281)]);
            if ($this->mustSay($this->caught(fn () => $mk(['link' => 'www.example.com'])), 'http') !== true) {
                return 'a link without http was accepted';
            }
            $p = $mk();
            if (!preg_match('/^SP\d{6}$/', (string) ($p->data['number'] ?? '')) || ($p->data['status'] ?? '') !== 'draft') {
                return 'number or status wrong: ' . json_encode($p->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->mg()->postSchedule($p, $u)), 'Write the day') !== true) {
                return 'a post with no day was scheduled';
            }
            $q = $mk(['scheduled_on' => $this->day($u, 2)]);
            $this->mg()->postSchedule($q, $u);
            $this->mg()->postPosted($q->refresh(), $u);
            $q->refresh();
            if (($q->data['status'] ?? '') !== 'posted' || ($q->data['posted_on'] ?? '') !== $this->day($u, 0)) {
                return 'posted did not work: ' . json_encode($q->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('social_posts', $q, ['platform' => 'x', 'text' => 'Changed'], $u)), 'Only a draft or scheduled') !== true) {
                return 'a posted post could be edited';
            }
            if ($this->mustSay($this->caught(fn () => $this->mg()->postCancel($p, '', $u)), 'reason') !== true) {
                return 'cancel without a reason was accepted';
            }
            $this->mg()->postCancel($p, 'Wrong text', $u);
            if (($p->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'cancel did not work';
            }
            return true;
        }));

        $this->t('Website widget: colour, one record per property, dashboard facts', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $mk = fn (array $o = []) => $this->mk('widget_settings', array_merge(['title' => 'Book direct', 'button_text' => 'Book now', 'accent' => '#1E90FF', 'enabled' => '1'], $o), $u)->refresh();
            if ($this->mustSay($this->caught(fn () => $mk(['accent' => 'blue'])), '#1E90FF') !== true) {
                return 'a colour name was accepted';
            }
            $mk();
            if ($this->mustSay($this->caught(fn () => $mk(['title' => 'Second'])), 'already has') !== true) {
                return 'a second widget record was accepted';
            }
            $this->mgPromo($u);
            $t = $this->mgTemplate($u);
            $sg = $this->mgSegment($u);
            $this->mgCampaign($u, $t, $sg);
            $f = $this->mg()->facts($u);
            if ($f['draft'] !== 1 || $f['promos'] !== 1 || $f['segments'] !== 1) {
                return 'facts are wrong: ' . json_encode($f);
            }
            return true;
        }));
    }

    private function groupHttpMarketing(): void
    {
        $this->group('61. Pages of sub-phase 5.6 (real requests, nothing is kept)');
        foreach (['campaigns' => 'Campaigns', 'mk_templates' => 'Templates', 'segments' => 'Segments', 'social_posts' => 'Social Posts', 'promotions' => 'Promotions', 'widget_settings' => 'Website Widget'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the front desk agent has no access to Campaigns', '/r/campaigns', 'isb.frontdesk', [403]);
        $this->page('the Promotions tile goes to its list', '/m/marketing/promotions', 'chainA.owner', [302], [], [], '/r/promotions');
        $this->page('the Website Widget tile goes to its list', '/m/marketing/website_widget', 'chainA.owner', [302], [], [], '/r/widget_settings');
        $this->page('Marketing dashboard shows real counts', '/m/marketing', 'chainA.owner', [200], ['Draft campaigns']);
        $this->page('the promo code page opens', '/marketing/promo', 'isb.gm', [200], ['Check a promo code']);
        $this->page('the widget preview opens', '/marketing/widget', 'isb.gm', [200], ['Website widget preview']);
        $this->page('the front desk agent cannot open the promo page', '/marketing/promo', 'isb.frontdesk', [403]);

        $this->t('the pages of a campaign, a promotion, a segment, a post and the widget show their buttons and results', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $t = $this->mgTemplate($u);
            $sg = $this->mgSegment($u);
            $a = $this->guest($u, ['full_name' => 'Ann Lee', 'email' => 'ann@example.com']);
            $this->mgConsent($u, $a, 'given', -3);
            $p = $this->mgPromo($u);
            $c = $this->mgCampaign($u, $t, $sg, ['promotion' => (string) $p->id]);
            $sp = $this->mk('social_posts', ['platform' => 'x', 'text' => 'Summer is here'], $u)->refresh();
            $this->mk('widget_settings', ['title' => 'Book direct', 'button_text' => 'Book now', 'accent' => '#1E90FF', 'promotion' => (string) $p->id, 'enabled' => '1'], $u);
            $checks = [
                ['/r/campaigns/' . $c->id, ['This campaign is draft', 'Who would receive it now: 1', 'Dear Ann Lee', 'Record as sent']],
                ['/r/promotions/' . $p->id, ['This promotion is running', '10% off']],
                ['/r/segments/' . $sg->id, ['Show the guests of this segment']],
                ['/marketing/segments/' . $sg->id, ['Ann Lee']],
                ['/r/social_posts/' . $sp->id, ['This post is draft', 'Mark as posted']],
                ['/marketing/promo?code=summer10&nights=2', ['Valid']],
                ['/marketing/promo?code=zzz&nights=2', ['Not valid']],
                ['/marketing/widget', ['Book direct', 'Book now', 'SUMMER10']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $n) {
                    if (stripos($body, $n) === false) {
                        return $uri . ' does not contain "' . $n . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function ms(): \App\Services\MessagesService
    {
        return app(\App\Services\MessagesService::class);
    }

    private function msCall(User $u, array $over = []): Record
    {
        return $this->mk('call_log', array_merge(['direction' => 'in', 'party' => 'Mr Khan', 'purpose' => 'booking_enquiry'], $over), $u)->refresh();
    }

    private function msNotice(User $u, array $over = []): Record
    {
        return $this->mk('notices', array_merge(['title' => 'Fire drill', 'body' => 'Fire drill at 3 pm today.', 'audience' => 'all', 'priority' => 'normal'], $over), $u)->refresh();
    }

    private function msDoc(User $u, array $over = []): Record
    {
        return $this->mk('doc_transfers', array_merge(['title' => 'Supplier invoice 77', 'kind' => 'invoice', 'from_dept' => 'purchasing', 'to_dept' => 'accounts'], $over), $u)->refresh();
    }

    private function msReminder(User $u, array $over = []): Record
    {
        return $this->mk('team_reminders', array_merge(['title' => 'Renew fire licence', 'due_date' => $this->day($u, 0), 'repeat' => 'none'], $over), $u)->refresh();
    }

    private function groupMessages(): void
    {
        $this->group('62. Messages & Calls: chat, call log, notices, document transfer, reminders (sub-phase 5.7)');

        $this->t('the five Messages features have real screens; chat messages are program-made', fn () => $this->rolled(function () {
            $want = ['chat' => 'messages.chat', 'call_log' => 'reg.call_log.index', 'notices_broadcasts' => 'reg.notices.index', 'document_transfer' => 'reg.doc_transfers.index', 'reminders' => 'reg.team_reminders.index'];
            foreach ($want as $k => $route) {
                if ((Modules::BUILT['messages.' . $k] ?? '') !== $route) {
                    return 'messages.' . $k . ' is not wired to ' . $route;
                }
            }
            foreach (['chat_messages', 'call_log', 'notices', 'doc_transfers', 'team_reminders'] as $r) {
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            return !empty(Registers::all()['chat_messages']['internal']) ? true : 'chat_messages must be internal';
        }));

        $this->t('Chat: rules, unread counts, reading, and nobody else sees the thread', fn () => $this->rolled(function () {
            $gm = $this->atProperty('isb.gm', 'isb');
            $fd = $this->user('isb.frontdesk');
            $hk = $this->user('isb.housekeeper');
            if ($this->mustSay($this->caught(fn () => $this->ms()->chatSend($gm, (string) $fd->id, '   ')), 'Write the message') !== true) {
                return 'an empty message was sent';
            }
            if ($this->mustSay($this->caught(fn () => $this->ms()->chatSend($gm, (string) $fd->id, str_repeat('a', 1001))), '1000') !== true) {
                return 'a long message was sent';
            }
            if ($this->mustSay($this->caught(fn () => $this->ms()->chatSend($gm, (string) $gm->id, 'Hi')), 'yourself') !== true) {
                return 'a message to yourself was sent';
            }
            $other = $this->user('palminn.owner');
            if ($this->mustSay($this->caught(fn () => $this->ms()->chatSend($gm, (string) $other->id, 'Hi')), 'not an active user') !== true) {
                return 'a message to a person of another hotel account was sent';
            }
            $this->ms()->chatSend($gm, (string) $fd->id, 'Please check room 101');
            $this->ms()->chatSend($gm, (string) $fd->id, 'Thank you');
            $fd = $this->atProperty('isb.frontdesk', 'isb');
            $row = null;
            foreach ($this->ms()->people($fd) as $p) {
                if ((string) $p['user']->id === (string) $gm->id) {
                    $row = $p;
                }
            }
            if (!$row || $row['unread'] !== 2) {
                return 'the front desk should have 2 unread from the manager: ' . json_encode($row['unread'] ?? null);
            }
            if ($this->ms()->unreadChat($fd) !== 2) {
                return 'unreadChat is wrong';
            }
            if (count($this->ms()->thread($fd, (string) $gm->id)) !== 2) {
                return 'the thread should hold 2 messages';
            }
            if ($this->ms()->chatRead($fd, (string) $gm->id) !== 2 || $this->ms()->unreadChat($fd) !== 0) {
                return 'reading did not clear the unread count';
            }
            $this->ms()->chatSend($fd, (string) $gm->id, 'Done');
            $hk = $this->atProperty('isb.housekeeper', 'isb');
            if ($this->ms()->thread($hk, (string) $gm->id) !== [] || $this->ms()->thread($hk, (string) $fd->id) !== []) {
                return 'a third person can see a private thread';
            }
            $gm = $this->atProperty('isb.gm', 'isb');
            if (count($this->ms()->thread($gm, (string) $fd->id)) !== 3) {
                return 'the manager should see all 3 messages';
            }
            return true;
        }));

        $this->t('Call log: rules, defaults, follow-up button', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->msCall($u, ['call_date' => $this->day($u, 2)])), 'not come yet') !== true) {
                return 'a future call was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->msCall($u, ['call_time' => '25:00'])), '14:30') !== true) {
                return 'a bad time was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->msCall($u, ['duration_min' => '601'])), '0 to 600') !== true) {
                return 'a 601 minute call was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->msCall($u, ['follow_up' => 'done'])), 'already') !== true) {
                return 'a new call with the follow-up already done was accepted';
            }
            $c = $this->msCall($u, ['follow_up' => 'needed']);
            if (!preg_match('/^CL\d{6}$/', (string) ($c->data['number'] ?? '')) || ($c->data['call_date'] ?? '') !== $this->day($u, 0) || !preg_match('/^\d\d:\d\d$/', (string) ($c->data['call_time'] ?? ''))) {
                return 'number or defaults wrong: ' . json_encode($c->data);
            }
            $n = $this->msCall($u, ['party' => 'Ms Ali']);
            if ($this->mustSay($this->caught(fn () => $this->ms()->callDone($n, '', $u)), 'does not need') !== true) {
                return 'a follow-up that is not needed was closed';
            }
            if ($this->ms()->facts($u)['follow_ups'] !== 1) {
                return 'facts: one follow-up is open';
            }
            $this->ms()->callDone($c, 'Called back', $u);
            $c->refresh();
            if (($c->data['follow_up'] ?? '') !== 'done' || ($c->data['followed_on'] ?? '') !== $this->day($u, 0)) {
                return 'follow-up done did not work: ' . json_encode($c->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('call_log', $c, ['direction' => 'in', 'party' => 'Mr Khan', 'purpose' => 'booking_enquiry', 'follow_up' => 'needed'], $u)), 'already done') !== true) {
                return 'a done follow-up was set back to needed';
            }
            return true;
        }));

        $this->t('Notices: draft, send to the bell of everybody or of managers, no second send', fn () => $this->rolled(function () {
            $u = $this->atProperty('isb.gm', 'isb');
            $acc = app(\App\Support\TenantContext::class)->accountId();
            $all = \App\Models\User::query()->where('hotel_account_id', $acc)->where('status', 'active')->count();
            $mgr = \App\Models\User::query()->where('hotel_account_id', $acc)->where('status', 'active')->where('rank', '>=', 50)->count();
            if ($this->caught(fn () => $this->msNotice($u, ['audience' => 'nobody'])) === null) {
                return 'a bad audience was accepted';
            }
            $n = $this->msNotice($u);
            if (!preg_match('/^NT\d{6}$/', (string) ($n->data['number'] ?? '')) || ($n->data['status'] ?? '') !== 'draft') {
                return 'number or status wrong: ' . json_encode($n->data);
            }
            $before = app(\App\Services\NotificationService::class)->unread($u);
            $sent = $this->ms()->noticeSend($n, $u);
            if ($sent !== $all || $sent < 2) {
                return 'the notice should reach every active person (' . $all . '), it reached ' . $sent;
            }
            if (app(\App\Services\NotificationService::class)->unread($u) !== $before + 1) {
                return 'the sender did not get the bell message';
            }
            $n->refresh();
            if (($n->data['status'] ?? '') !== 'sent' || (int) ($n->data['recipients'] ?? 0) !== $sent) {
                return 'send did not record: ' . json_encode($n->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->ms()->noticeSend($n, $u)), 'already sent') !== true) {
                return 'a notice was sent twice';
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('notices', $n, ['title' => 'Changed', 'body' => 'x', 'audience' => 'all', 'priority' => 'normal'], $u)), 'cannot be changed') !== true) {
                return 'a sent notice could be edited';
            }
            $m = $this->msNotice($u, ['title' => 'Managers only', 'audience' => 'managers', 'priority' => 'important']);
            if (count($this->ms()->noticeAudience($m)) !== $mgr) {
                return 'the manager audience should be ' . $mgr;
            }
            return true;
        }));

        $this->t('Document transfer: departments, send, receive, return with a reason, send again, waiting list', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->msDoc($u, ['to_dept' => 'purchasing'])), 'different department') !== true) {
                return 'the same department was accepted';
            }
            $d = $this->msDoc($u);
            if (!preg_match('/^DT\d{6}$/', (string) ($d->data['number'] ?? '')) || ($d->data['status'] ?? '') !== 'sent' || ($d->data['sent_on'] ?? '') !== $this->day($u, 0)) {
                return 'number, status or sent day wrong: ' . json_encode($d->data);
            }
            $w = $this->ms()->waiting();
            if (count($w['accounts'] ?? []) !== 1) {
                return 'the waiting list should hold the document under accounts';
            }
            if ($this->mustSay($this->caught(fn () => $this->ms()->docReturn($d, '', $u)), 'why') !== true) {
                return 'return without a reason was accepted';
            }
            $this->ms()->docReturn($d, 'Wrong amount', $u);
            if (($d->refresh()->data['status'] ?? '') !== 'returned') {
                return 'return did not work';
            }
            if ($this->mustSay($this->caught(fn () => $this->ms()->docReceive($d, $u)), 'can be received') !== true) {
                return 'a returned document was received';
            }
            $this->ms()->docResend($d, $u);
            $this->ms()->docReceive($d->refresh(), $u);
            $d->refresh();
            if (($d->data['status'] ?? '') !== 'received' || ($d->data['received_on'] ?? '') !== $this->day($u, 0) || ($d->data['return_reason'] ?? 'x') !== '') {
                return 'receive did not work: ' . json_encode($d->data);
            }
            if ($this->ms()->waiting() !== []) {
                return 'a received document is still waiting';
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('doc_transfers', $d, ['title' => 'Changed', 'kind' => 'invoice', 'from_dept' => 'purchasing', 'to_dept' => 'accounts'], $u)), 'still "sent"') !== true) {
                return 'a received transfer could be edited';
            }
            return true;
        }));

        $this->t('Reminders: rules, done, repeat, snooze, cancel, bell message once a day', fn () => $this->rolled(function () {
            $u = $this->atProperty('isb.gm', 'isb');
            if ($this->mustSay($this->caught(fn () => $this->msReminder($u, ['due_date' => $this->day($u, -1)])), 'past') !== true) {
                return 'a new reminder for a past day was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->msReminder($u, ['due_time' => '99:99'])), '14:30') !== true) {
                return 'a bad time was accepted';
            }
            $r = $this->msReminder($u);
            if (!preg_match('/^RM\d{6}$/', (string) ($r->data['number'] ?? '')) || ($r->data['status'] ?? '') !== 'open' || ($r->data['owner'] ?? '') !== (string) $u->id) {
                return 'number, status or owner wrong: ' . json_encode($r->data);
            }
            if (count($this->ms()->dueReminders($u)) !== 1) {
                return 'the reminder due today is not in the due list';
            }
            $before = app(\App\Services\NotificationService::class)->unread($u);
            if ($this->ms()->remNotify($u) !== 1 || $this->ms()->remNotify($u) !== 0) {
                return 'the bell message must be made once a day';
            }
            if (app(\App\Services\NotificationService::class)->unread($u) !== $before + 1) {
                return 'the bell message did not arrive';
            }
            $this->ms()->remDone($r, $u);
            if (($r->refresh()->data['status'] ?? '') !== 'done') {
                return 'done did not close the reminder';
            }
            if ($this->mustSay($this->caught(fn () => $this->ms()->remDone($r, $u)), 'open') !== true) {
                return 'a done reminder was done again';
            }
            $w = $this->msReminder($u, ['title' => 'Weekly check', 'repeat' => 'weekly']);
            $this->ms()->remDone($w, $u);
            $w->refresh();
            if (($w->data['status'] ?? '') !== 'open' || ($w->data['due_date'] ?? '') !== $this->day($u, 7) || ($w->data['last_done'] ?? '') !== $this->day($u, 0)) {
                return 'a repeating reminder did not move to its next day: ' . json_encode($w->data);
            }
            $s = $this->msReminder($u, ['title' => 'Snooze me']);
            $this->ms()->remSnooze($s, $u);
            if (($s->refresh()->data['due_date'] ?? '') !== $this->day($u, 1)) {
                return 'snooze did not move it to tomorrow';
            }
            $this->ms()->remCancel($s, $u);
            if (($s->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'cancel did not work';
            }
            if ($this->mustSay($this->caught(fn () => $this->hpUpd('team_reminders', $s, ['title' => 'Changed', 'due_date' => $this->day($u, 3), 'repeat' => 'none'], $u)), 'open reminder') !== true) {
                return 'a cancelled reminder could be edited';
            }
            return true;
        }));
    }

    private function groupHttpMessages(): void
    {
        $this->group('63. Pages of sub-phase 5.7 (real requests, nothing is kept)');
        foreach (['call_log' => 'Call Log', 'notices' => 'Notices & Broadcasts', 'doc_transfers' => 'Document Transfer', 'team_reminders' => 'Reminders'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the chat register is not a page', '/r/chat_messages', 'isb.gm', [404, 405]);
        $this->page('the Chat tile goes to the chat page', '/m/messages/chat', 'chainA.owner', [302], [], [], '/messages/chat');
        $this->page('the Call Log tile goes to its list', '/m/messages/call_log', 'chainA.owner', [302], [], [], '/r/call_log');
        $this->page('the Notices tile goes to its list', '/m/messages/notices_broadcasts', 'chainA.owner', [302], [], [], '/r/notices');
        $this->page('Messages dashboard shows real counts', '/m/messages', 'chainA.owner', [200], ['Unread chat messages']);
        $this->page('the chat page opens', '/messages/chat', 'isb.gm', [200], ['Private messages']);
        $this->page('the due reminders page opens', '/messages/reminders', 'isb.gm', [200], ['Due reminders']);
        $this->page('the documents waiting page opens', '/messages/transfers', 'isb.gm', [200], ['Documents waiting']);

        $this->t('the pages of a thread, a call, a notice, a transfer and a reminder show their text and buttons', fn () => $this->rolled(function () {
            $u = $this->atProperty('isb.gm', 'isb');
            $fd = $this->user('isb.frontdesk');
            $this->ms()->chatSend($u, (string) $fd->id, 'Hello from the manager');
            $c = $this->msCall($u, ['follow_up' => 'needed']);
            $n = $this->msNotice($u);
            $d = $this->msDoc($u);
            $r = $this->msReminder($u);
            $checks = [
                ['/messages/chat/' . $fd->id, ['Hello from the manager', 'Send']],
                ['/messages/chat', [(string) $fd->name]],
                ['/r/call_log/' . $c->id, ['A follow-up is needed', 'Follow-up done']],
                ['/r/notices/' . $n->id, ['This notice is a draft', 'Send the notice']],
                ['/r/doc_transfers/' . $d->id, ['This document is sent', 'Mark received']],
                ['/messages/transfers', ['Supplier invoice 77']],
                ['/r/team_reminders/' . $r->id, ['This reminder is open', 'Done']],
                ['/messages/reminders', ['Renew fire licence']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $nd) {
                    if (stripos($body, $nd) === false) {
                        return $uri . ' does not contain "' . $nd . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function nw(): \App\Services\NetworkService
    {
        return app(\App\Services\NetworkService::class);
    }

    /** 100000 minor units (1000.00) -> what the referrer and the network earn at today's percents. */
    private function nwShare(string $kind, int $minor): int
    {
        $pct = $kind === 'referral' ? $this->nw()->referralPercent() : $this->nw()->networkPercent();
        return intdiv($minor * (int) round(((float) $pct) * 100), 10000);
    }

    private function groupNetwork(): void
    {
        $this->group('64. Network & Referrals: codes, referrers, payments, wallet, payouts, tasks (sub-phase 6.2)');
        $A = $this->id('A');
        $B = $this->id('B');
        $C = $this->id('C');
        $net = $this->id('net');

        $this->t('the six Network features have real screens', fn () => $this->rolled(function () {
            $want = ['invitation_links' => 'network.links', 'tasks_points' => 'network.tasks', 'my_hotels' => 'network.hotels', 'network_earnings' => 'network.earnings', 'wallet' => 'network.wallet', 'payouts' => 'network.payouts'];
            foreach ($want as $k => $route) {
                if ((Modules::BUILT['network.' . $k] ?? '') !== $route) {
                    return 'network.' . $k . ' is not wired to ' . $route;
                }
            }
            return true;
        }));

        $this->t('new tables exist and the codes are made once and kept', fn () => $this->rolled(function () use ($A, $net) {
            foreach (['subscription_payments', 'wallet_entries', 'payout_requests', 'network_tasks', 'task_awards'] as $tb) {
                if (!\Illuminate\Support\Facades\Schema::hasTable($tb)) {
                    return 'table ' . $tb . ' is missing';
                }
            }
            $c1 = $this->nw()->referralCode($A);
            $c2 = $this->nw()->referralCode($A);
            if ($c1 !== $c2 || !preg_match('/^DH[A-Z0-9]{8}$/', $c1)) {
                return 'the referral code is not stable or not shaped DH + 8: ' . $c1 . ' / ' . $c2;
            }
            $n1 = $this->nw()->inviteCode($net);
            if ($n1 !== $this->nw()->inviteCode($net) || !preg_match('/^NW[A-Z0-9]{8}$/', $n1)) {
                return 'the network code is not stable or not shaped NW + 8: ' . $n1;
            }
            return strpos($this->nw()->link($c1), '/register?ref=' . $c1) !== false ? true : 'the link is wrong: ' . $this->nw()->link($c1);
        }));

        $this->t('referrer rules: unknown code, self, circle, blank removes, locked after a payment', fn () => $this->rolled(function () use ($A, $B) {
            $svc = $this->nw();
            if ($this->mustSay($this->caught(fn () => $svc->setReferrer($A, 'DHNOPE0000')), 'No hotel has') !== true) {
                return 'an unknown code was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $svc->setReferrer($A, $svc->referralCode($A))), 'refer itself') !== true) {
                return 'a hotel referred itself';
            }
            $svc->setReferrer($A, $svc->referralCode($B));
            if ((string) DB::table('hotel_accounts')->where('id', $A)->value('referred_by_account_id') !== $B) {
                return 'the referrer was not saved';
            }
            if ($this->mustSay($this->caught(fn () => $svc->setReferrer($B, $svc->referralCode($A))), 'circle') !== true) {
                return 'a circle was accepted';
            }
            $svc->setReferrer($A, '');
            if (DB::table('hotel_accounts')->where('id', $A)->value('referred_by_account_id') !== null) {
                return 'a blank code did not remove the referrer';
            }
            $svc->setReferrer($A, $svc->referralCode($B));
            $svc->recordPayment($A, '10.00', 'USD', date('Y-m-d'), null, null, null);
            if ($this->mustSay($this->caught(fn () => $svc->setReferrer($A, '')), 'cannot be changed') !== true) {
                return 'the referrer changed after a payment';
            }
            return $this->mustSay($this->caught(fn () => $svc->setNetwork($A, '')), 'cannot be changed');
        }));

        $this->t('a payment credits the referrer and the network once, with the right share', fn () => $this->rolled(function () use ($A, $B, $net) {
            $svc = $this->nw();
            $svc->setReferrer($A, $svc->referralCode($B));
            DB::table('hotel_accounts')->where('id', $A)->update(['partner_network_id' => $net]);
            $b0 = $svc->balance('account', $B, 'USD');
            $n0 = $svc->balance('network', $net, 'USD');
            $r = $svc->recordPayment($A, '1000.00', 'USD', date('Y-m-d'), 'T-REF-1', 'test', null);
            $wantR = $this->nwShare('referral', 100000);
            $wantN = $this->nwShare('network', 100000);
            if ($r['referral'] !== $wantR || $r['network'] !== $wantN) {
                return 'credits were ' . $r['referral'] . ' / ' . $r['network'] . ', wanted ' . $wantR . ' / ' . $wantN;
            }
            if ($svc->balance('account', $B, 'USD') - $b0 !== $wantR) {
                return 'the referrer wallet did not grow by ' . $wantR;
            }
            if ($svc->balance('network', $net, 'USD') - $n0 !== $wantN) {
                return 'the network wallet did not grow by ' . $wantN;
            }
            if ($this->mustSay($this->caught(fn () => $svc->recordPayment($A, '5.00', 'USD', date('Y-m-d'), 'T-REF-1', null, null)), 'already recorded') !== true) {
                return 'the same reference was recorded twice';
            }
            if ((int) DB::table('wallet_entries')->where('payment_id', $r['payment'])->count() !== 2) {
                return 'one payment must make exactly 2 wallet entries';
            }
            $A0 = $svc->balance('account', $A, 'USD');
            $svc->recordPayment($B, '100.00', 'USD', date('Y-m-d'), null, null, null);
            return $svc->balance('account', $A, 'USD') === $A0 ? true : 'a hotel with no referrer earned something';
        }));

        $this->t('payment checks: amount, currency, date, future, unknown hotel', fn () => $this->rolled(function () use ($A) {
            $svc = $this->nw();
            $cases = [
                [['abc', 'USD', date('Y-m-d')], 'Write the amount'],
                [['0.00', 'USD', date('Y-m-d')], 'above zero'],
                [['10.00', 'US', date('Y-m-d')], '3 letters'],
                [['10.00', 'USD', '2026-13-45'], 'year-month-day'],
                [['10.00', 'USD', date('Y-m-d', strtotime('+10 days'))], 'future'],
            ];
            foreach ($cases as [$in, $needle]) {
                if ($this->mustSay($this->caught(fn () => $svc->recordPayment($A, $in[0], $in[1], $in[2], null, null, null)), $needle) !== true) {
                    return 'not refused: ' . implode(' ', $in);
                }
            }
            return $this->mustSay($this->caught(fn () => $svc->recordPayment('no-such-id', '10.00', 'USD', date('Y-m-d'), null, null, null)), 'Choose the hotel');
        }));

        $this->t('payouts: limit, reserve, cancel, reject, pay and the balance', fn () => $this->rolled(function () use ($A, $B) {
            $svc = $this->nw();
            $svc->setReferrer($A, $svc->referralCode($B));
            $svc->recordPayment($A, '1000.00', 'EUR', date('Y-m-d'), null, null, null);
            $bal = $svc->balance('account', $B, 'EUR');
            if ($bal !== $this->nwShare('referral', 100000)) {
                return 'balance is ' . $bal;
            }
            if ($this->mustSay($this->caught(fn () => $svc->requestPayout('account', $B, '999999.00', 'EUR', 'Bank X', null)), 'at most') !== true) {
                return 'a request above the balance was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $svc->requestPayout('account', $B, '10.00', 'EUR', '  ', null)), 'Write where') !== true) {
                return 'a request without details was accepted';
            }
            $half = \App\Support\Money::fromMinor(intdiv($bal, 2), 'EUR');
            $p1 = $svc->requestPayout('account', $B, $half, 'EUR', 'Bank X 123', null);
            if ($svc->available('account', $B, 'EUR') !== $bal - intdiv($bal, 2)) {
                return 'the request did not reserve its amount';
            }
            $svc->payoutCancel($p1, 'account', $B, null);
            if ($svc->available('account', $B, 'EUR') !== $bal) {
                return 'cancel did not free the amount';
            }
            if ($this->mustSay($this->caught(fn () => $svc->payoutCancel($p1, 'account', $B, null)), 'waits') !== true) {
                return 'a cancelled request was cancelled again';
            }
            $p2 = $svc->requestPayout('account', $B, $half, 'EUR', 'Bank X 123', null);
            if ($this->mustSay($this->caught(fn () => $svc->payoutCancel($p2, 'account', $A, null)), 'not found') !== true) {
                return 'another hotel cancelled this request';
            }
            if ($this->mustSay($this->caught(fn () => $svc->payoutReject($p2, ' ', null)), 'reason') !== true) {
                return 'a rejection without a reason was accepted';
            }
            $svc->payoutReject($p2, 'Details are wrong', null);
            $p3 = $svc->requestPayout('account', $B, $half, 'EUR', 'Bank X 123', null);
            $svc->payoutPay($p3, 'Sent', null);
            if ($svc->balance('account', $B, 'EUR') !== $bal - intdiv($bal, 2)) {
                return 'paying did not debit the wallet';
            }
            if ($this->mustSay($this->caught(fn () => $svc->payoutPay($p3, null, null)), 'already paid') !== true) {
                return 'a payout was paid twice';
            }
            return $svc->reserved('account', $B, 'EUR') === 0 ? true : 'something is still reserved';
        }));

        $this->t('wallets are separate: another hotel sees nothing of this one', fn () => $this->rolled(function () use ($A, $B, $C) {
            $svc = $this->nw();
            $svc->setReferrer($A, $svc->referralCode($B));
            $svc->recordPayment($A, '500.00', 'GBP', date('Y-m-d'), null, null, null);
            if ($svc->balance('account', $C, 'GBP') !== 0 || count($svc->ledger('account', $C, 50)) !== count(DB::table('wallet_entries')->where('owner_type', 'account')->where('owner_id', $C)->get())) {
                return 'hotel C sees entries of B';
            }
            $mine = array_filter($svc->hotelsOf('account', $B), fn ($h) => $h['id'] === $A);
            return count($mine) === 1 ? true : 'B does not list the hotel it referred';
        }));

        $this->t('tasks and points: add, switch, award once, totals', fn () => $this->rolled(function () use ($A, $B) {
            $svc = $this->nw();
            if ($this->mustSay($this->caught(fn () => $svc->taskSave('x', 'T', '5', null)), '3 to 40') !== true) {
                return 'a short code was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $svc->taskSave('tour_done', 'Finish the tour', '0', null)), 'points') !== true) {
                return '0 points were accepted';
            }
            $id = $svc->taskSave('tour_done', 'Finish the tour', '25', 'Walk through the demo');
            if ($this->mustSay($this->caught(fn () => $svc->taskSave('tour_done', 'Again', '5', null)), 'exists already') !== true) {
                return 'a task code was used twice';
            }
            $p0 = $svc->points($A);
            $svc->taskAward($id, $A, 'ok', null);
            if ($svc->points($A) - $p0 !== 25) {
                return 'points did not grow by 25';
            }
            if ($this->mustSay($this->caught(fn () => $svc->taskAward($id, $A, null, null)), 'already has') !== true) {
                return 'the points were given twice';
            }
            $svc->taskToggle($id);
            if ($this->mustSay($this->caught(fn () => $svc->taskAward($id, $B, null, null)), 'switched off') !== true) {
                return 'a switched-off task was awarded';
            }
            $mine = array_values(array_filter($svc->tasksFor($A), fn ($t) => $t['title'] === 'Finish the tour'));
            return count($mine) === 0 ? true : 'a switched-off task is still listed';
        }));
    }


    private function groupHttpNetwork(): void
    {
        $this->group('65. Pages of sub-phase 6.2 (real requests, nothing is kept)');
        $names = ['links' => 'Invitation link', 'tasks' => 'Tasks', 'hotels' => 'My hotels', 'earnings' => 'Earnings', 'wallet' => 'Wallet', 'payouts' => 'Payouts'];
        foreach ($names as $k => $label) {
            $this->page('chain owner: ' . $label . ' page opens', '/network/' . $k, 'chainA.owner', [200], [$label]);
        }
        $this->page('the Invitation Links tile goes to its page', '/m/network/invitation_links', 'chainA.owner', [302], [], [], '/network/links');
        $this->page('the Network dashboard shows real counts', '/m/network', 'chainA.owner', [200], ['Wallet balance']);
        $this->page('network admin: wallet page opens', '/network/wallet', 'network.admin', [200], ['Wallet']);
        $this->page('network admin: my hotels opens', '/network/hotels', 'network.admin', [200], ['My hotels']);
        $this->page('network admin: link page shows the network code', '/network/links', 'network.admin', [200], ['NW']);
        $this->page('network pages need a sign-in', '/network/wallet', null, [302], [], [], '/login');
        $this->page('platform owner: payments page opens', '/platform/network/payments', 'platform.owner', [200], ['Record the payment']);
        $this->page('platform owner: referrers page opens', '/platform/network/referrals', 'platform.owner', [200], ['Referrer']);
        $this->page('platform owner: payouts page opens', '/platform/network/payouts', 'platform.owner', [200], ['Payouts']);
        $this->page('platform owner: tasks page opens', '/platform/network/tasks', 'platform.owner', [200], ['Add the task']);
        $this->page('the platform tabs show Network', '/platform', 'platform.owner', [200], ['Network']);
        $this->page('chain owner: platform network pages are closed', '/platform/network/payments', 'chainA.owner', [403]);
        $this->page('network admin: platform network pages are closed', '/platform/network/payouts', 'network.admin', [403]);

        $this->t('the wallet page shows a credit and the payout page shows a request', fn () => $this->rolled(function () {
            $svc = $this->nw();
            $A = $this->id('A');
            $B = $this->id('B');
            DB::table('wallet_entries')->where('owner_id', $A)->delete();
            $svc->setReferrer($B, $svc->referralCode($A));
            $svc->recordPayment($B, '300.00', 'USD', date('Y-m-d'), null, null, null);
            $svc->requestPayout('account', $A, '5.00', 'USD', 'Bank Test 77', null);
            foreach ([['/network/wallet', ['Referral reward']], ['/network/payouts', ['requested']], ['/network/hotels', ['Horizon']], ['/network/earnings', ['Referral reward']]] as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'chainA.owner');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $nd) {
                    if (stripos($body, $nd) === false) {
                        return $uri . ' does not contain "' . $nd . '"';
                    }
                }
            }
            [$st, $body] = $this->http('/platform/network/payouts', 'platform.owner');
            return ($st === 200 && stripos($body, 'Mark paid') !== false) ? true : 'the platform payouts page lacks "Mark paid" (status ' . $st . ')';
        }));
    }

    private function sb(): \App\Services\SubscriptionService
    {
        return app(\App\Services\SubscriptionService::class);
    }

    /** A test plan inside a rolled-back transaction. */
    private function sbPlan(string $period = 'monthly', int $price = 10000, ?int $users = null, ?int $props = null): string
    {
        $id = (string) \Illuminate\Support\Str::uuid();
        DB::table('plans')->insert(['id' => $id, 'code' => 'zz_' . substr($id, 0, 8), 'name' => 'ZZ Test plan', 'price_minor' => $price, 'currency_code' => 'USD', 'billing_period' => $period,
            'max_properties' => $props, 'max_users' => $users, 'is_active' => 1, 'is_public' => 0, 'sort_order' => 999, 'created_at' => now(), 'updated_at' => now()]);
        return $id;
    }

    private function groupSubscription(): void
    {
        $this->group('66. Subscription & Billing: plan invoices, payment confirmation, trial, payment methods, usage (sub-phase 6.3)');
        $A = $this->id('A');
        $B = $this->id('B');
        $C = $this->id('C');

        $this->t('the five Subscription features have real screens; the old billing names are untouched', fn () => $this->rolled(function () {
            $want = ['plan' => 'subscription.plan', 'trial' => 'subscription.trial', 'invoices' => 'subscription.invoices', 'payment_method' => 'subscription.methods', 'usage' => 'subscription.usage'];
            foreach ($want as $k => $route) {
                if ((Modules::BUILT['subscription.' . $k] ?? '') !== $route) {
                    return 'subscription.' . $k . ' is not wired to ' . $route;
                }
            }
            return (Modules::BUILT['billing.invoices'] ?? '') === 'reg.invoices.index' ? true : 'the guest invoices of Billing & Folio were changed';
        }));

        $this->t('new tables exist', fn () => $this->rolled(function () {
            foreach (['subscription_invoices', 'payment_methods'] as $tb) {
                if (!\Illuminate\Support\Facades\Schema::hasTable($tb)) {
                    return 'table ' . $tb . ' is missing';
                }
            }
            return true;
        }));

        $this->t('an invoice: price, discount, one open at a time, cancel, other hotel cannot cancel', fn () => $this->rolled(function () use ($A, $B) {
            $svc = $this->sb();
            $plan = $this->sbPlan('monthly', 20000);
            DB::table('hotel_accounts')->where('id', $A)->update(['discount_percent' => 10]);
            if ($this->mustSay($this->caught(fn () => $svc->requestInvoice($A, 'no-such-plan', null)), 'Choose one') !== true) {
                return 'an unknown plan was accepted';
            }
            $id = $svc->requestInvoice($A, $plan, null);
            $i = $svc->invoice($id);
            if ((int) $i->list_minor !== 20000 || (int) $i->amount_minor !== 18000 || (int) $i->discount_percent !== 10 || $i->status !== 'open') {
                return 'invoice is ' . $i->list_minor . '/' . $i->amount_minor . '/' . $i->discount_percent . '/' . $i->status . ' (wanted 20000/18000/10/open)';
            }
            if (!preg_match('/^SI\d{6}$/', (string) $i->number)) {
                return 'the number is ' . $i->number;
            }
            if ($this->mustSay($this->caught(fn () => $svc->requestInvoice($A, $plan, null)), 'open invoice') !== true) {
                return 'a second open invoice was made';
            }
            if ($this->mustSay($this->caught(fn () => $svc->voidInvoice($id, $B, null)), 'not found') !== true) {
                return 'another hotel cancelled this invoice';
            }
            $svc->voidInvoice($id, $A, null);
            if ($this->mustSay($this->caught(fn () => $svc->voidInvoice($id, $A, null)), 'open invoice') !== true) {
                return 'a cancelled invoice was cancelled again';
            }
            $id2 = $svc->requestInvoice($A, $plan, null);
            return $svc->invoice($id2)->number !== $i->number ? true : 'a number was used twice';
        }));

        $this->t('plan limits and a plan without a price refuse the invoice', fn () => $this->rolled(function () use ($A) {
            $svc = $this->sb();
            $users = (int) DB::table('users')->where('hotel_account_id', $A)->whereNull('deleted_at')->count();
            $small = $this->sbPlan('monthly', 5000, 0, null);
            if ($this->mustSay($this->caught(fn () => $svc->requestInvoice($A, $small, null)), 'allows 0 users') !== true) {
                return 'a plan smaller than the use was accepted (users: ' . $users . ')';
            }
            $free = $this->sbPlan('monthly', 0);
            return $this->mustSay($this->caught(fn () => $svc->requestInvoice($A, $free, null)), 'no price');
        }));

        $this->t('confirming payment: plan active, period set, payment recorded, referral credited, only once', fn () => $this->rolled(function () use ($A, $B) {
            $svc = $this->sb();
            $net = app(\App\Services\NetworkService::class);
            DB::table('hotel_accounts')->where('id', $A)->update(['discount_percent' => 0]);
            $net->setReferrer($A, $net->referralCode($B));
            $plan = $this->sbPlan('monthly', 30000);
            $id = $svc->requestInvoice($A, $plan, null);
            $b0 = $net->balance('account', $B, 'USD');
            $svc->markPaid($id, '2026-03-10', 'SB-T-1', null);
            $sub = $svc->subscription($A);
            if ($sub->status !== 'active' || (string) $sub->plan_id !== $plan) {
                return 'subscription is ' . $sub->status;
            }
            if (substr((string) $sub->current_period_start, 0, 10) !== '2026-03-10' || substr((string) $sub->current_period_end, 0, 10) !== '2026-04-10') {
                return 'period is ' . $sub->current_period_start . ' to ' . $sub->current_period_end;
            }
            if ((string) DB::table('hotel_accounts')->where('id', $A)->value('plan_id') !== $plan) {
                return 'the hotel account plan was not changed';
            }
            $inv = $svc->invoice($id);
            if ($inv->status !== 'paid' || $inv->paid_on !== '2026-03-10' || !$inv->payment_id) {
                return 'invoice is ' . $inv->status;
            }
            if ($net->balance('account', $B, 'USD') - $b0 !== $this->nwShare('referral', 30000)) {
                return 'the referrer was not credited the right share';
            }
            if ($this->mustSay($this->caught(fn () => $svc->markPaid($id, '2026-03-10', 'SB-T-2', null)), 'already paid') !== true) {
                return 'an invoice was paid twice';
            }
            if ((int) DB::table('subscription_payments')->where('hotel_account_id', $A)->where('reference', 'SB-T-1')->count() !== 1) {
                return 'the payment is not recorded exactly once';
            }
            return true;
        }));

        $this->t('yearly plan runs 12 months; an early renewal of the same plan continues the period', fn () => $this->rolled(function () use ($A) {
            $svc = $this->sb();
            $plan = $this->sbPlan('yearly', 100000);
            $svc->markPaid($svc->requestInvoice($A, $plan, null), '2026-01-15', null, null);
            if (substr((string) $svc->subscription($A)->current_period_end, 0, 10) !== '2027-01-15') {
                return 'a yearly period ends ' . $svc->subscription($A)->current_period_end;
            }
            $svc->markPaid($svc->requestInvoice($A, $plan, null), '2026-06-01', null, null);
            $s = $svc->subscription($A);
            return (substr((string) $s->current_period_start, 0, 10) === '2027-01-15' && substr((string) $s->current_period_end, 0, 10) === '2028-01-15')
                ? true : 'renewal period is ' . $s->current_period_start . ' to ' . $s->current_period_end;
        }));

        $this->t('state: trial days, trial ended, active, period ended', fn () => $this->rolled(function () use ($C) {
            $svc = $this->sb();
            $sub = $svc->subscription($C);
            DB::table('subscriptions')->where('id', $sub->id)->update(['status' => 'trial', 'trial_ends_at' => date('Y-m-d', strtotime('+10 days')) . ' 00:00:00']);
            $s = $svc->state($C);
            if ($s['state'] !== 'trial' || $s['days'] !== 10) {
                return 'trial state is ' . $s['state'] . ' / ' . var_export($s['days'], true);
            }
            DB::table('subscriptions')->where('id', $sub->id)->update(['trial_ends_at' => date('Y-m-d', strtotime('-3 days')) . ' 00:00:00']);
            if ($svc->state($C)['state'] !== 'trial_ended') {
                return 'an old trial is not shown as ended';
            }
            DB::table('subscriptions')->where('id', $sub->id)->update(['status' => 'active', 'current_period_end' => date('Y-m-d', strtotime('+5 days')) . ' 00:00:00']);
            if ($svc->state($C)['state'] !== 'active') {
                return 'a paid period is not shown as active';
            }
            DB::table('subscriptions')->where('id', $sub->id)->update(['current_period_end' => date('Y-m-d', strtotime('-1 days')) . ' 00:00:00']);
            return $svc->state($C)['state'] === 'overdue' ? true : 'an ended period is not shown as overdue';
        }));

        $this->t('extending a trial: days checked, only on a trial, counted from the later date', fn () => $this->rolled(function () use ($C) {
            $svc = $this->sb();
            $sub = $svc->subscription($C);
            DB::table('subscriptions')->where('id', $sub->id)->update(['status' => 'trial', 'trial_ends_at' => date('Y-m-d', strtotime('+10 days')) . ' 00:00:00']);
            if ($this->mustSay($this->caught(fn () => $svc->extendTrial($C, '0', null)), '1 to 365') !== true) {
                return '0 days were accepted';
            }
            $svc->extendTrial($C, '30', null);
            if (substr((string) $svc->subscription($C)->trial_ends_at, 0, 10) !== date('Y-m-d', strtotime('+40 days'))) {
                return 'the trial ends ' . $svc->subscription($C)->trial_ends_at;
            }
            DB::table('subscriptions')->where('id', $sub->id)->update(['status' => 'active']);
            return $this->mustSay($this->caught(fn () => $svc->extendTrial($C, '5', null)), 'not on a trial');
        }));

        $this->t('payment methods: no card numbers, kind, main way, delete moves the main way, other hotel cannot delete', fn () => $this->rolled(function () use ($A, $B) {
            $svc = $this->sb();
            DB::table('payment_methods')->where('hotel_account_id', $A)->delete();
            if ($this->mustSay($this->caught(fn () => $svc->methodSave($A, 'bank_transfer', 'My bank', '4111 1111 1111 1111', false, null)), 'Do not type') !== true) {
                return 'a card number was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $svc->methodSave($A, 'gold', 'X', null, false, null)), 'Choose how') !== true) {
                return 'an unknown kind was accepted';
            }
            $m1 = $svc->methodSave($A, 'bank_transfer', 'Meezan bank', 'ending 4821', false, null);
            $m2 = $svc->methodSave($A, 'cash', 'Cash at office', null, true, null);
            $rows = $svc->methodsOf($A);
            if (count($rows) !== 2 || $rows[0]->id !== $m2 || !$rows[0]->is_default || $rows[1]->is_default) {
                return 'the main way was not moved to the second one';
            }
            if ($this->mustSay($this->caught(fn () => $svc->methodDelete($m1, $B)), 'not found') !== true) {
                return 'another hotel removed this way of paying';
            }
            $svc->methodDelete($m2, $A);
            $left = $svc->methodsOf($A);
            return (count($left) === 1 && $left[0]->id === $m1 && $left[0]->is_default) ? true : 'the main way did not move to the one that is left';
        }));

        $this->t('usage rows show used and allowed', fn () => $this->rolled(function () use ($A) {
            $svc = $this->sb();
            $plan = $this->sbPlan('monthly', 1000, 500, 50);
            DB::table('hotel_accounts')->where('id', $A)->update(['plan_id' => $plan]);
            $rows = $svc->usageRows($A);
            if (count($rows) !== 3 || $rows[0]['label'] !== 'Properties' || $rows[0]['limit'] !== 50 || $rows[2]['limit'] !== 500) {
                return 'usage rows are wrong';
            }
            return ($rows[1]['limit'] === null && $rows[1]['percent'] === null) ? true : 'an unlimited line shows a limit';
        }));
    }

    private function groupHttpSubscription(): void
    {
        $this->group('67. Pages of sub-phase 6.3 (real requests, nothing is kept)');
        foreach (['plan' => 'Choose a plan', 'trial' => 'Trial', 'invoices' => 'Invoices', 'methods' => 'Payment method', 'usage' => 'Usage'] as $k => $needle) {
            $this->page('chain owner: ' . $k . ' page opens', '/subscription/' . $k, 'chainA.owner', [200], [$needle]);
        }
        $this->page('the Plan tile goes to its page', '/m/subscription/plan', 'chainA.owner', [302], [], [], '/subscription/plan');
        $this->page('the Subscription dashboard shows real figures', '/m/subscription', 'chainA.owner', [200], ['Open invoice']);
        $this->page('front desk cannot open the plan page', '/subscription/plan', 'isb.frontdesk', [403]);
        $this->page('subscription pages need a sign-in', '/subscription/plan', null, [302], [], [], '/login');
        $this->page('network admin has no hotel plan page', '/subscription/plan', 'network.admin', [403]);
        $this->page('platform owner: invoices page opens', '/platform/subscription/invoices', 'platform.owner', [200], ['Billing']);
        $this->page('platform owner: subscriptions page opens', '/platform/subscription/subscriptions', 'platform.owner', [200], ['Extend the trial']);
        $this->page('chain owner: platform billing pages are closed', '/platform/subscription/invoices', 'chainA.owner', [403]);
        $this->page('the old Billing & Folio statements page still opens', '/billing/statements', 'chainA.owner', [200]);

        $this->t('an open invoice shows on the hotel page and on the platform page', fn () => $this->rolled(function () {
            $A = $this->id('A');
            $plan = $this->sbPlan('monthly', 12300);
            $id = $this->sb()->requestInvoice($A, $plan, null);
            $no = (string) $this->sb()->invoice($id)->number;
            [$st, $body, , $err] = $this->http('/subscription/invoices', 'chainA.owner');
            if ($st !== 200 || strpos($body, $no) === false || strpos($body, 'Cancel') === false) {
                return 'hotel invoices page: status ' . $st . ($err ? ': ' . $err : '') . ' (needs ' . $no . ' and Cancel)';
            }
            [$st, $body, , $err] = $this->http('/platform/subscription/invoices', 'platform.owner');
            return ($st === 200 && strpos($body, $no) !== false && strpos($body, 'Confirm payment') !== false) ? true : 'platform invoices page: status ' . $st . ($err ? ': ' . $err : '');
        }));
    }

    private function ch(): \App\Services\ChannelService
    {
        return app(\App\Services\ChannelService::class);
    }

    private function chChannel(User $u, array $over = []): Record
    {
        return $this->mk('channels', array_merge(['code' => 'bkg', 'name' => 'Booking site', 'kind' => 'ota', 'status' => 'active', 'rate_adjust' => '10', 'commission_percent' => '15'], $over), $u);
    }

    private function chMap(User $u, Record $c, array $f, array $over = []): Record
    {
        return $this->mk('channel_maps', array_merge(['channel' => (string) $c->id, 'room_type' => $f['type'], 'external_room' => 'DBL-1', 'external_rate' => '', 'active' => '1'], $over), $u);
    }

    private function chBooking(User $u, Record $c, array $over = []): Record
    {
        return $this->mk('channel_bookings', array_merge(['channel' => (string) $c->id, 'external_ref' => 'BK-1001', 'guest_name' => 'Sara Khan', 'phone' => '+92 300 1234567', 'external_room' => 'DBL-1',
            'check_in' => '2030-07-10', 'check_out' => '2030-07-12', 'adults' => '2', 'children' => '0', 'amount' => '250.00'], $over), $u)->refresh();
    }

    private function groupChannel(): void
    {
        $this->group('68. Channel Manager: channels, mapping, push, channel bookings, sync log (sub-phase 7.1)');

        $this->t('the five Channel Manager features have real screens; the sync log is program-made', fn () => $this->rolled(function () {
            $want = ['channels' => 'reg.channels.index', 'mapping' => 'reg.channel_maps.index', 'rate_availability_push' => 'channel.push', 'channel_bookings' => 'reg.channel_bookings.index', 'sync_log' => 'channel.log'];
            foreach ($want as $k => $route) {
                if ((Modules::BUILT['channel.' . $k] ?? '') !== $route) {
                    return 'channel.' . $k . ' is not wired to ' . $route;
                }
            }
            foreach (['channels', 'channel_maps', 'channel_bookings', 'channel_log'] as $r) {
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            return !empty(Registers::all()['channel_log']['internal']) ? true : 'channel_log must be internal';
        }));

        $this->t('a channel: code, kind, status, adjustment and commission are checked; the code is made capital', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            foreach ([['code' => ' '], ['code' => 'a b'], ['rate_adjust' => '500'], ['rate_adjust' => '-95'], ['commission_percent' => '150'], ['kind' => 'x'], ['status' => 'x']] as $over) {
                if ($this->caught(fn () => $this->chChannel($u, $over)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            $c = $this->chChannel($u);
            if (($c->data['code'] ?? '') !== 'BKG') {
                return 'the code is ' . ($c->data['code'] ?? '');
            }
            return $this->caught(fn () => $this->chChannel($u, ['name' => 'Another'])) !== null ? true : 'the same code was used twice';
        }));

        $this->t('mapping: one mapping per room and plan, one channel code per mapping, codes are plain', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f);
            if ($this->mustSay($this->caught(fn () => $this->chMap($u, $c, $f, ['external_room' => 'OTHER'])), 'already mapped') !== true) {
                return 'the same room was mapped twice';
            }
            if ($this->mustSay($this->caught(fn () => $this->chMap($u, $c, $f, ['rate_plan' => $f['plan']])), 'already used') !== true) {
                return 'the same channel code was used twice';
            }
            if ($this->caught(fn () => $this->chMap($u, $c, $f, ['rate_plan' => $f['plan'], 'external_room' => 'bad<code>'])) === null) {
                return 'a code with < > was accepted';
            }
            $m2 = $this->chMap($u, $c, $f, ['rate_plan' => $f['plan'], 'external_room' => 'DBL-1', 'external_rate' => 'BB']);
            $hit = $this->ch()->mapFor((string) $c->id, 'dbl-1', 'bb');
            $blank = $this->ch()->mapFor((string) $c->id, 'DBL-1', null);
            if (!$hit || $hit->id !== $m2->id) {
                return 'the exact rate code was not preferred';
            }
            return ($blank && $blank->id !== $m2->id) ? true : 'a blank rate code did not find the plain mapping';
        }));

        $this->t('push plan: rows per day, adjusted rate, free rooms, minimum stay, stop sell', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f);
            $this->chMap($u, $c, $f, ['rate_plan' => $f['plan'], 'external_room' => 'DBL-BB']);
            $plan = $this->ch()->pushPlan($c, '2030-07-10', 3);
            if (count($plan['rows']) !== 6 || $plan['maps'] !== 2) {
                return count($plan['rows']) . ' rows, ' . $plan['maps'] . ' maps (wanted 6 and 2)';
            }
            $a = array_values(array_filter($plan['rows'], fn ($r) => $r['room_code'] === 'DBL-1'))[0];
            $b = array_values(array_filter($plan['rows'], fn ($r) => $r['room_code'] === 'DBL-BB'))[0];
            if ($a['rate_minor'] !== $this->cents('110.00')) {
                return 'plain rate is ' . $a['rate_minor'] . ' (100.00 + 10% = 110.00)';
            }
            if ($b['rate_minor'] !== $this->cents('121.00')) {
                return 'plan rate is ' . $b['rate_minor'] . ' (100.00 + 10% plan + 10% channel = 121.00)';
            }
            if ($a['min_stay'] !== 1 || $b['min_stay'] !== 2) {
                return 'minimum stay ' . $a['min_stay'] . '/' . $b['min_stay'] . ' (wanted 1/2)';
            }
            $free = app(\App\Services\InventoryService::class)->forProperty($this->id('isb'))->availability($f['type'], ['2030-07-10'])['2030-07-10']['available'];
            if ($a['available'] !== $free || $a['stop_sell'] !== ($free === 0)) {
                return 'free rooms ' . $a['available'] . ', wanted ' . $free;
            }
            foreach ([[0, 'Write the number of days'], [400, 'Write the number of days']] as [$days, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->ch()->pushPlan($c, '2030-07-10', $days)), $needle) !== true) {
                    return $days . ' days were accepted';
                }
            }
            return $this->mustSay($this->caught(fn () => $this->ch()->pushPlan($c, '2030-13-40', 3)), 'year-month-day');
        }));

        $this->t('push: prepared and logged, file has decimal rates and the same checksum, marked sent once, paused channel refused', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            if ($this->mustSay($this->caught(fn () => $this->ch()->pushPrepare($c, '2030-07-10', 3, $u)), 'no active mapping') !== true) {
                return 'a push without mapping was prepared';
            }
            $this->chMap($u, $c, $f);
            $r = $this->ch()->pushPrepare($c, '2030-07-10', 3, $u);
            $log = $r['log']->refresh();
            if (($log->data['status'] ?? '') !== 'prepared' || ($log->data['rows'] ?? 0) !== 3 || ($log->data['checksum'] ?? '') !== $r['plan']['checksum']) {
                return 'the log line is wrong: ' . json_encode($log->data);
            }
            if (strpos((string) $c->refresh()->data['last_push'], '3 days') === false) {
                return 'the channel does not show the last push';
            }
            $file = $this->ch()->pushFile($c, '2030-07-10', 3);
            if ($file['checksum'] !== $r['plan']['checksum'] || count($file['rows']) !== 3 || $file['rows'][0]['rate'] !== '110.00' || $file['rows'][0]['room_code'] !== 'DBL-1') {
                return 'the file is wrong: ' . json_encode($file['rows'][0] ?? null);
            }
            $this->ch()->markSent((string) $log->id, $u);
            if (($log->refresh()->data['status'] ?? '') !== 'sent') {
                return 'the push was not marked as sent';
            }
            if ($this->mustSay($this->caught(fn () => $this->ch()->markSent((string) $log->id, $u)), 'prepared push') !== true) {
                return 'a push was marked as sent twice';
            }
            $p = $this->mk('channels', ['code' => 'PSD', 'name' => 'Paused one', 'kind' => 'ota', 'status' => 'paused'], $u);
            return $this->mustSay($this->caught(fn () => $this->ch()->pushPrepare($p, '2030-07-10', 3, $u)), 'only an active channel');
        }));

        $this->t('a channel booking is checked: number once per channel, adults, closed channel, no change after it is booked', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f);
            $b = $this->chBooking($u, $c);
            if (($b->data['status'] ?? '') !== 'new') {
                return 'a new booking is ' . ($b->data['status'] ?? '?');
            }
            if ($this->mustSay($this->caught(fn () => $this->chBooking($u, $c)), 'already recorded') !== true) {
                return 'the same booking number was recorded twice';
            }
            if ($this->caught(fn () => $this->chBooking($u, $c, ['external_ref' => 'BK-2', 'adults' => '0'])) === null) {
                return '0 adults were accepted';
            }
            $x = $this->mk('channels', ['code' => 'CLS', 'name' => 'Closed one', 'kind' => 'ota', 'status' => 'closed'], $u);
            if ($this->mustSay($this->caught(fn () => $this->chBooking($u, $x, ['external_ref' => 'BK-3'])), 'closed') !== true) {
                return 'a booking was added to a closed channel';
            }
            $this->ch()->book($b, $u);
            $clean = ['channel' => (string) $c->id, 'external_ref' => 'BK-1001', 'guest_name' => 'Someone Else', 'external_room' => 'DBL-1', 'external_rate' => '', 'check_in' => '2030-07-10', 'check_out' => '2030-07-12', 'adults' => '2', 'children' => '0'];
            return $this->mustSay($this->caught(fn () => $this->ch()->checkBooking($clean, $b->refresh())), 'already booked');
        }));

        $this->t('booking: the reservation is made from the mapping, once, and the log says so', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f, ['rate_plan' => $f['plan'], 'external_rate' => 'BB']);
            $b = $this->chBooking($u, $c, ['external_rate' => 'BB']);
            $r = $this->ch()->book($b, $u);
            if (!$r['ok']) {
                return 'not booked: ' . $r['message'];
            }
            $res = $r['reservation']->refresh();
            $d = (array) $res->data;
            if ($d['room_type'] !== $f['type'] || ($d['rate_plan'] ?? '') !== $f['plan'] || $d['source'] !== 'online' || $d['check_in'] !== '2030-07-10' || $d['guest_name'] !== 'Sara Khan' || $d['status'] !== 'confirmed') {
                return 'the reservation is wrong: ' . json_encode($d);
            }
            if (strpos((string) ($d['notes'] ?? ''), 'BK-1001') === false) {
                return 'the reservation does not carry the channel booking number';
            }
            $b->refresh();
            if (($b->data['status'] ?? '') !== 'booked' || ($b->data['reservation'] ?? '') !== (string) $res->id) {
                return 'the channel booking does not point to the reservation';
            }
            if ($this->mustSay($this->caught(fn () => $this->ch()->book($b, $u)), 'cannot be booked again') !== true) {
                return 'a booked booking was booked again';
            }
            $lines = array_filter($this->ch()->logs(50), fn ($l) => ($l->data['status'] ?? '') === 'ok' && strpos((string) ($l->data['message'] ?? ''), 'BK-1001') !== false);
            return count($lines) === 1 ? true : 'the sync log has ' . count($lines) . ' lines for this booking';
        }));

        $this->t('a booking that cannot be made is kept as failed with the reason, and can be tried again after the fix', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $b = $this->chBooking($u, $c, ['external_room' => 'NOPE']);
            $r = $this->ch()->book($b, $u);
            if ($r['ok'] || strpos($r['message'], 'No active mapping') === false || ($b->refresh()->data['status'] ?? '') !== 'failed') {
                return 'an unmapped room was not refused cleanly: ' . $r['message'];
            }
            if (Record::query()->where('register', 'reservations')->where('data->guest_name', 'Sara Khan')->exists()) {
                return 'a reservation was made for a failed booking';
            }
            $this->chMap($u, $c, $f, ['external_room' => 'NOPE']);
            $r = $this->ch()->book($b->refresh(), $u);
            if (!$r['ok'] || ($b->refresh()->data['status'] ?? '') !== 'booked') {
                return 'trying again did not work: ' . $r['message'];
            }
            $p = $this->mk('channels', ['code' => 'PSD', 'name' => 'Paused one', 'kind' => 'ota', 'status' => 'paused'], $u);
            $b2 = $this->chBooking($u, $p, ['external_ref' => 'P-1']);
            $r2 = $this->ch()->book($b2, $u);
            return (!$r2['ok'] && strpos($r2['message'], 'paused') !== false) ? true : 'a paused channel booked: ' . $r2['message'];
        }));

        $this->t('overbooking: when the last room is taken the next channel booking fails and no reservation is made', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f);
            $free = app(\App\Services\InventoryService::class)->forProperty($this->id('isb'))->availability($f['type'], ['2030-08-01'])['2030-08-01']['available'];
            if ($free < 1 || $free > 5) {
                return 'unexpected free rooms: ' . $free;
            }
            for ($i = 1; $i <= $free; $i++) {
                $r = $this->ch()->book($this->chBooking($u, $c, ['external_ref' => 'OB-' . $i, 'guest_name' => 'Guest ' . $i, 'check_in' => '2030-08-01', 'check_out' => '2030-08-02']), $u);
                if (!$r['ok']) {
                    return 'booking ' . $i . ' of ' . $free . ' failed: ' . $r['message'];
                }
            }
            $before = Record::query()->where('register', 'reservations')->where('data->check_in', '2030-08-01')->count();
            $last = $this->chBooking($u, $c, ['external_ref' => 'OB-X', 'guest_name' => 'Guest X', 'check_in' => '2030-08-01', 'check_out' => '2030-08-02']);
            $r = $this->ch()->book($last, $u);
            if ($r['ok'] || ($last->refresh()->data['status'] ?? '') !== 'failed') {
                return 'the hotel was overbooked';
            }
            return Record::query()->where('register', 'reservations')->where('data->check_in', '2030-08-01')->count() === $before ? true : 'a reservation was made for the refused booking';
        }));

        $this->t('the channel cancels: the reservation is cancelled too, once; a waiting booking just closes', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f);
            $b = $this->chBooking($u, $c);
            $res = $this->ch()->book($b, $u)['reservation'];
            $this->ch()->cancelBooking($b->refresh(), 'Guest changed plans', $u);
            if (($res->refresh()->data['status'] ?? '') !== 'cancelled' || strpos((string) $res->data['cancel_reason'], 'Guest changed plans') === false) {
                return 'the reservation is ' . ($res->data['status'] ?? '?');
            }
            if (($b->refresh()->data['status'] ?? '') !== 'cancelled') {
                return 'the channel booking is ' . ($b->data['status'] ?? '?');
            }
            if ($this->mustSay($this->caught(fn () => $this->ch()->cancelBooking($b, null, $u)), 'already cancelled') !== true) {
                return 'a booking was cancelled twice';
            }
            $w = $this->chBooking($u, $c, ['external_ref' => 'W-1']);
            $this->ch()->cancelBooking($w, null, $u);
            return (($w->refresh()->data['status'] ?? '') === 'cancelled' && strpos((string) $w->data['message'], 'Cancelled by the channel') !== false) ? true : 'a waiting booking did not close';
        }));

        $this->t('facts count channels, mappings, waiting and failed bookings, pushes not sent', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $f0 = $this->ch()->facts($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f);
            $this->chBooking($u, $c);
            $this->ch()->book($this->chBooking($u, $c, ['external_ref' => 'F-2', 'external_room' => 'NOPE']), $u);
            $this->ch()->pushPrepare($c, '2030-07-10', 2, $u);
            $f1 = $this->ch()->facts($u);
            foreach (['active' => 1, 'maps' => 1, 'waiting' => 1, 'failed' => 1, 'prepared' => 1] as $k => $d) {
                if ($f1[$k] - $f0[$k] !== $d) {
                    return $k . ' grew by ' . ($f1[$k] - $f0[$k]) . ', wanted ' . $d;
                }
            }
            return true;
        }));
    }

    private function groupHttpChannel(): void
    {
        $this->group('69. Pages of sub-phase 7.1 (real requests, nothing is kept)');
        foreach (['channels' => 'Channels', 'channel_maps' => 'Channel Mapping', 'channel_bookings' => 'Channel Bookings'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the sync log register is not a page', '/r/channel_log', 'isb.gm', [404, 405]);
        $this->page('the Channels tile goes to its list', '/m/channel/channels', 'chainA.owner', [302], [], [], '/r/channels');
        $this->page('the Push tile goes to its page', '/m/channel/rate_availability_push', 'chainA.owner', [302], [], [], '/channel/push');
        $this->page('Channel Manager dashboard shows real counts', '/m/channel', 'chainA.owner', [200], ['Bookings waiting']);
        $this->page('the push page opens', '/channel/push', 'isb.gm', [200], ['Preview']);
        $this->page('the sync log page opens', '/channel/log', 'isb.gm', [200], ['Sync log']);
        $this->page('front desk cannot open the push page', '/channel/push', 'isb.frontdesk', [403]);
        $this->page('channel pages need a sign-in', '/channel/log', null, [302], [], [], '/login');

        $this->t('the push preview, its file, the booking page and the log show the real data', fn () => $this->rolled(function () {
            $u = $this->atProperty('isb.gm', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f);
            $b = $this->chBooking($u, $c);
            $this->ch()->book($this->chBooking($u, $c, ['external_ref' => 'H-2', 'external_room' => 'NOPE']), $u);
            $this->ch()->pushPrepare($c, '2030-07-10', 3, $u);
            $checks = [
                ['/channel/push?channel=' . $c->id . '&from=2030-07-10&days=3', ['Free rooms', 'DBL-1', 'Prepare the push', 'Mark as sent']],
                ['/channel/push/download?channel=' . $c->id . '&from=2030-07-10&days=3', ['"room_code": "DBL-1"', '"rate": "110.00"']],
                ['/r/channel_bookings/' . $b->id, ['Make the reservation', 'Channel cancelled it']],
                ['/channel/log', ['3 rows', 'No active mapping', 'prepared']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $nd) {
                    if (strpos($body, $nd) === false) {
                        return $uri . ' does not contain "' . $nd . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function rv(): \App\Services\RevenueService
    {
        return app(\App\Services\RevenueService::class);
    }

    private function rvRestrict(User $u, array $f, string $kind, string $value = '', array $over = []): Record
    {
        return $this->mk('stay_restrictions', array_merge(['room_type' => $f['type'], 'rate_plan' => '', 'start' => '2030-09-01', 'end' => '2030-09-30', 'kind' => $kind, 'value' => $value, 'active' => '1'], $over), $u);
    }

    private function groupRevenue(): void
    {
        $this->group('70. Revenue Management: rate rules, restrictions, overbooking, forecast, competitors (sub-phase 7.2)');

        $this->t('the five Revenue features have real screens and the four registers exist', fn () => $this->rolled(function () {
            $want = ['rate_strategy' => 'reg.rate_rules.index', 'restrictions' => 'reg.stay_restrictions.index', 'forecast' => 'revenue.forecast', 'competitor_rates' => 'reg.competitor_rates.index', 'overbooking_rules' => 'reg.overbooking_rules.index'];
            foreach ($want as $k => $route) {
                if ((Modules::BUILT['revenue.' . $k] ?? '') !== $route) {
                    return 'revenue.' . $k . ' is not wired to ' . $route;
                }
            }
            foreach (['rate_rules', 'stay_restrictions', 'competitor_rates', 'overbooking_rules'] as $r) {
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            return true;
        }));

        $this->t('a rate rule: occupancy range, change and priority are checked', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $ok = ['name' => 'High demand', 'start' => '2030-01-01', 'end' => '2030-12-31', 'occ_from' => '70', 'occ_to' => '100', 'adjust_percent' => '20', 'priority' => '5', 'active' => '1'];
            foreach ([['start' => '2030-01-01', 'end' => '2030-12-31', 'occ_from' => '80', 'occ_to' => '60'], ['occ_to' => '120'], ['start' => '2030-01-01', 'end' => '2030-12-31', 'occ_from' => '-5'], ['adjust_percent' => '300'], ['adjust_percent' => '-60'], ['priority' => '100'], ['name' => '']] as $over) {
                if ($this->caught(fn () => $this->mk('rate_rules', array_merge($ok, $over), $u)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            $this->mk('rate_rules', $ok, $u);
            return true;
        }));

        $this->t('a restriction: kind and number of nights are checked', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            foreach ([['kind' => 'x', 'value' => '2'], ['kind' => 'min_stay', 'value' => '0'], ['kind' => 'min_stay', 'value' => ''], ['kind' => 'max_stay', 'value' => '400'], ['kind' => 'closed_arrival', 'value' => '', 'end' => '2030-08-01']] as $over) {
                if ($this->caught(fn () => $this->rvRestrict($u, $f, $over['kind'], $over['value'], array_diff_key($over, ['kind' => 1, 'value' => 1]))) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            $this->rvRestrict($u, $f, 'closed_arrival');
            return true;
        }));

        $this->t('minimum and maximum stay refuse a new reservation that breaks them', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->rvRestrict($u, $f, 'min_stay', '3');
            if ($this->mustSay($this->caught(fn () => $this->res($u, $f['type'], ['check_in' => '2030-09-10', 'check_out' => '2030-09-12'])), 'minimum stay is 3') !== true) {
                return 'a 2 night stay was allowed';
            }
            $this->res($u, $f['type'], ['check_in' => '2030-09-10', 'check_out' => '2030-09-13']);
            $this->rvRestrict($u, $f, 'max_stay', '4');
            if ($this->mustSay($this->caught(fn () => $this->res($u, $f['type'], ['check_in' => '2030-09-20', 'check_out' => '2030-09-25'])), 'maximum stay is 4') !== true) {
                return 'a 5 night stay was allowed';
            }
            return $this->caught(fn () => $this->res($u, $f['type'], ['check_in' => '2030-09-20', 'check_out' => '2030-09-24'])) === null ? true : 'a 4 night stay was refused';
        }));

        $this->t('closed to arrival and closed to departure refuse a new reservation', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->rvRestrict($u, $f, 'closed_arrival', '', ['start' => '2030-09-14', 'end' => '2030-09-14']);
            $this->rvRestrict($u, $f, 'closed_departure', '', ['start' => '2030-09-19', 'end' => '2030-09-19']);
            if ($this->mustSay($this->caught(fn () => $this->res($u, $f['type'], ['check_in' => '2030-09-14', 'check_out' => '2030-09-16'])), 'closed to arrival') !== true) {
                return 'arrival on a closed day was allowed';
            }
            if ($this->mustSay($this->caught(fn () => $this->res($u, $f['type'], ['check_in' => '2030-09-17', 'check_out' => '2030-09-19'])), 'closed to departure') !== true) {
                return 'departure on a closed day was allowed';
            }
            return $this->caught(fn () => $this->res($u, $f['type'], ['check_in' => '2030-09-15', 'check_out' => '2030-09-17'])) === null ? true : 'a free stay was refused';
        }));

        $this->t('a switched-off restriction, or one for another room type or plan, does nothing', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->rvRestrict($u, $f, 'min_stay', '5', ['active' => '0']);
            $this->rvRestrict($u, $f, 'min_stay', '5', ['rate_plan' => $f['plan']]);
            return $this->caught(fn () => $this->res($u, $f['type'], ['check_in' => '2030-09-10', 'check_out' => '2030-09-11'])) === null ? true : 'an unrelated restriction refused the stay';
        }));

        $this->t('an existing reservation can still be changed after a restriction is added', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['check_in' => '2030-09-10', 'check_out' => '2030-09-11']);
            $this->rvRestrict($u, $f, 'min_stay', '3');
            $svc = app(RecordService::class);
            $reg = Registers::get('reservations');
            $in = array_merge((array) $r->refresh()->data, ['guest_name' => 'Changed Guest']);
            return $this->caught(fn () => $svc->validate($reg, $in, false, $r)) === null ? true : 'a change to an old reservation was refused';
        }));

        $this->t('the channel push carries minimum stay, maximum stay and the closed flags', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $c = $this->chChannel($u);
            $this->chMap($u, $c, $f);
            $this->rvRestrict($u, $f, 'min_stay', '3', ['start' => '2030-09-10', 'end' => '2030-09-10']);
            $this->rvRestrict($u, $f, 'closed_arrival', '', ['start' => '2030-09-11', 'end' => '2030-09-11']);
            $rows = $this->ch()->pushPlan($c, '2030-09-10', 3)['rows'];
            $by = [];
            foreach ($rows as $r) {
                $by[$r['date']] = $r;
            }
            if (($by['2030-09-10']['min_stay'] ?? 0) < 3) {
                return 'min stay is ' . ($by['2030-09-10']['min_stay'] ?? 'missing');
            }
            return (!empty($by['2030-09-11']['closed_arrival']) && empty($by['2030-09-12']['closed_arrival'])) ? true : 'closed_arrival is wrong';
        }));

        $this->t('overbooking: extra rooms by number or percent can be sold, and no more', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $d = ['check_in' => '2030-10-10', 'check_out' => '2030-10-12'];
            $this->res($u, $f['type'], $d);
            $this->res($u, $f['type'], $d);
            if ($this->caught(fn () => $this->res($u, $f['type'], $d)) === null) {
                return 'a third room was sold without a rule';
            }
            $rule = $this->mk('overbooking_rules', ['room_type' => $f['type'], 'start' => '2030-10-01', 'end' => '2030-10-31', 'allow_percent' => '0', 'allow_rooms' => '1', 'active' => '1'], $u);
            $av = app(InventoryService::class)->forProperty(app(ReservationService::class)->propertyFor())->availability($f['type'], ['2030-10-10'])['2030-10-10'];
            if ($av['available'] !== 1 || ($av['overbook'] ?? 0) !== 1) {
                return 'free rooms: ' . json_encode($av);
            }
            $this->res($u, $f['type'], $d);
            if ($this->caught(fn () => $this->res($u, $f['type'], $d)) === null) {
                return 'a fourth room was sold';
            }
            $svc = app(RecordService::class);
            $svc->save(Registers::get('overbooking_rules'), $rule, $svc->validate(Registers::get('overbooking_rules'), ['room_type' => $f['type'], 'start' => '2030-10-01', 'end' => '2030-10-31', 'allow_percent' => '0', 'allow_rooms' => '1', 'active' => '0'], false, $rule), $u);
            $svc->flushCache();
            return app(InventoryService::class)->forProperty(app(ReservationService::class)->propertyFor())->availability($f['type'], ['2030-10-10'])['2030-10-10']['overbook'] === 0 ? true : 'a switched-off rule still adds rooms';
        }));

        $this->t('overbooking limits: percent 0 to 30, rooms 0 to 50, at least one', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            foreach ([['allow_percent' => '40', 'allow_rooms' => '0'], ['allow_percent' => '0', 'allow_rooms' => '60'], ['allow_percent' => '0', 'allow_rooms' => '0'], ['allow_percent' => '0', 'allow_rooms' => '1.5'], ['allow_percent' => '10', 'allow_rooms' => '0', 'end' => '2030-09-01']] as $over) {
                $in = array_merge(['room_type' => $f['type'], 'start' => '2030-10-01', 'end' => '2030-10-31', 'active' => '1'], $over);
                if ($this->caught(fn () => $this->mk('overbooking_rules', $in, $u)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            return true;
        }));

        $this->t('rate suggestions follow the occupancy; the higher priority wins; nothing is written by looking', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->res($u, $f['type'], ['check_in' => '2030-11-10', 'check_out' => '2030-11-11']);
            $this->mk('rate_rules', ['name' => 'Quiet', 'start' => '2030-01-01', 'end' => '2030-12-31', 'occ_from' => '0', 'occ_to' => '100', 'adjust_percent' => '-10', 'priority' => '1', 'active' => '1'], $u);
            $this->mk('rate_rules', ['name' => 'Busy', 'room_type' => $f['type'], 'start' => '2030-01-01', 'end' => '2030-12-31', 'occ_from' => '50', 'occ_to' => '100', 'adjust_percent' => '20', 'priority' => '9', 'active' => '1'], $u);
            $before = Record::query()->where('register', 'rates')->count();
            $rows = [];
            foreach ($this->rv()->strategy($f['type'], '2030-11-09', 3)['rows'] as $r) {
                $rows[$r['date']] = $r;
            }
            if (Record::query()->where('register', 'rates')->count() !== $before) {
                return 'looking at the suggestions wrote rates';
            }
            if ($rows['2030-11-09']['rule'] !== 'Quiet' || $rows['2030-11-09']['suggested'] !== $this->cents('90.00')) {
                return 'quiet day: ' . json_encode($rows['2030-11-09']);
            }
            return ($rows['2030-11-10']['rule'] === 'Busy' && $rows['2030-11-10']['suggested'] === $this->cents('120.00') && $rows['2030-11-10']['occupancy'] >= 50) ? true : 'busy day: ' . json_encode($rows['2030-11-10']);
        }));

        $this->t('applying the suggestions writes one-day rates, and a second time updates the same ones', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->mk('rate_rules', ['name' => 'Quiet', 'start' => '2030-01-01', 'end' => '2030-12-31', 'occ_from' => '0', 'occ_to' => '100', 'adjust_percent' => '-10', 'priority' => '1', 'active' => '1'], $u);
            $n = $this->rv()->applyStrategy($f['type'], '2030-11-20', 2, $u);
            if ($n !== 2) {
                return $n . ' rates written (wanted 2)';
            }
            $rate = app(RateService::class)->forProperty(app(ReservationService::class)->propertyFor())->nightRate($f['type'], null, '2030-11-20')['amount'];
            if ($rate !== $this->cents('90.00')) {
                return 'the rate is now ' . $rate;
            }
            $count = Record::query()->where('register', 'rates')->count();
            $this->rv()->applyStrategy($f['type'], '2030-11-20', 2, $u);
            if (Record::query()->where('register', 'rates')->count() > $count) {
                return 'a second apply added more rates';
            }
            return $this->mustSay($this->caught(fn () => $this->rv()->applyStrategy('999999', '2030-11-20', 2, $u)), 'room type');
        }));

        $this->t('forecast: rooms, sold, occupancy, ADR and RevPAR come from the reservations on the books', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['check_in' => '2030-12-10', 'check_out' => '2030-12-12']);
            $per = intdiv((int) $r->refresh()->data['total'], 2);
            $data = $this->rv()->forecast('2030-12-09', 4);
            $by = [];
            foreach ($data['rows'] as $row) {
                $by[$row['date']] = $row;
            }
            if (count($data['rows']) !== 4 || $by['2030-12-09']['sold'] !== 0 || $by['2030-12-12']['sold'] !== 0) {
                return 'the empty days are wrong';
            }
            $x = $by['2030-12-10'];
            if ($x['sold'] !== 1 || $x['revenue'] !== $per || $x['adr'] !== $per) {
                return 'busy day: ' . json_encode($x);
            }
            if ($x['occupancy'] !== (int) round(100 / $x['rooms']) || $x['revpar'] !== intdiv($per, $x['rooms'])) {
                return 'occupancy or RevPAR is wrong: ' . json_encode($x);
            }
            if ($data['summary']['revenue'] !== $per * 2) {
                return 'period revenue is ' . $data['summary']['revenue'];
            }
            foreach ([['x', 3, 'year-month-day'], ['2030-12-09', 0, 'number of days'], ['2030-12-09', 500, 'number of days']] as [$from, $days, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->rv()->forecast($from, $days)), $needle) !== true) {
                    return 'accepted ' . $from . ' / ' . $days;
                }
            }
            return true;
        }));

        $this->t('a cancelled reservation is not in the forecast', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['check_in' => '2030-12-10', 'check_out' => '2030-12-12']);
            app(ReservationService::class)->cancel($r->refresh(), 'test');
            return $this->rv()->forecast('2030-12-10', 1)['rows'][0]['sold'] === 0 ? true : 'a cancelled stay is counted';
        }));

        $this->t('competitor rates: checked, compared with my rate by date', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $in = ['competitor' => 'Hotel Rival', 'day' => '2030-12-10', 'room_label' => 'Double', 'rate' => '90.00', 'source' => 'phone'];
            foreach ([['rate' => '0'], ['competitor' => 'X'], ['rate' => '-4']] as $over) {
                if ($this->caught(fn () => $this->mk('competitor_rates', array_merge($in, $over), $u)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            $this->mk('competitor_rates', $in, $u);
            $this->mk('competitor_rates', array_merge($in, ['competitor' => 'Hotel Other', 'rate' => '110.00']), $u);
            $by = [];
            foreach ($this->rv()->compare($f['type'], '2030-12-09', 3) as $r) {
                $by[$r['date']] = $r;
            }
            $x = $by['2030-12-10'];
            if ($x['count'] !== 2 || $x['min'] !== $this->cents('90.00') || $x['max'] !== $this->cents('110.00') || $x['avg'] !== $this->cents('100.00') || $x['diff'] !== 0) {
                return 'compare: ' . json_encode($x);
            }
            return ($by['2030-12-09']['count'] === 0 && $by['2030-12-09']['diff'] === null) ? true : 'a day without rates is wrong';
        }));

        $this->t('revenue facts count the active rules', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $a = $this->rv()->facts();
            $this->mk('rate_rules', ['name' => 'Quiet', 'start' => '2030-01-01', 'end' => '2030-12-31', 'occ_from' => '0', 'occ_to' => '100', 'adjust_percent' => '-10', 'priority' => '1', 'active' => '1'], $u);
            $this->rvRestrict($u, $f, 'min_stay', '2');
            $b = $this->rv()->facts();
            return ($b['rules'] === $a['rules'] + 1 && $b['restrictions'] === $a['restrictions'] + 1) ? true : 'the counts did not change: ' . json_encode($b);
        }));
    }

    private function groupHttpRevenue(): void
    {
        $this->group('71. Pages of sub-phase 7.2 (real requests, nothing is kept)');
        foreach (['rate_rules' => 'Rate Rules', 'stay_restrictions' => 'Stay Restrictions', 'competitor_rates' => 'Competitor Rates', 'overbooking_rules' => 'Overbooking Rules'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the Rate Strategy tile goes to its list', '/m/revenue/rate_strategy', 'chainA.owner', [302], [], [], '/r/rate_rules');
        $this->page('the Forecast tile goes to its page', '/m/revenue/forecast', 'chainA.owner', [302], [], [], '/revenue/forecast');
        $this->page('Revenue dashboard shows real figures', '/m/revenue', 'chainA.owner', [200], ['Occupancy today']);
        $this->page('the suggestions page opens', '/revenue/strategy', 'isb.gm', [200], ['Rate suggestions']);
        $this->page('the forecast page opens', '/revenue/forecast', 'isb.gm', [200], ['Whole period']);
        $this->page('the competitor comparison page opens', '/revenue/compare', 'isb.gm', [200], ['Compare with competitors']);
        $this->page('a wrong date is explained, not a crash', '/revenue/forecast?from=x&days=3', 'isb.gm', [200], ['year-month-day']);
        $this->page('front desk cannot open the forecast', '/revenue/forecast', 'isb.frontdesk', [403]);
        $this->page('revenue pages need a sign-in', '/revenue/forecast', null, [302], [], [], '/login');

        $this->t('suggestions, forecast and comparison show the real data', fn () => $this->rolled(function () {
            $u = $this->atProperty('isb.gm', 'isb');
            $f = $this->roomsFixture($u);
            $this->res($u, $f['type'], ['check_in' => '2030-12-10', 'check_out' => '2030-12-12']);
            $this->mk('rate_rules', ['name' => 'Quiet rule', 'start' => '2030-01-01', 'end' => '2030-12-31', 'occ_from' => '0', 'occ_to' => '100', 'adjust_percent' => '-10', 'priority' => '1', 'active' => '1'], $u);
            $this->mk('competitor_rates', ['competitor' => 'Hotel Rival', 'day' => '2030-12-10', 'room_label' => 'Double', 'rate' => '95.00', 'source' => 'phone'], $u);
            $checks = [
                ['/revenue/strategy?room_type=' . $f['type'] . '&from=2030-12-09&days=3', ['Quiet rule', 'Write the suggestions as rates']],
                ['/revenue/forecast?from=2030-12-09&days=4', ['Whole period', '2030-12-10']],
                ['/revenue/compare?room_type=' . $f['type'] . '&from=2030-12-09&days=3', ['2030-12-10', '95.00']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $nd) {
                    if (strpos($body, $nd) === false) {
                        return $uri . ' does not contain "' . $nd . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function stds(): \App\Services\StandardsService
    {
        return app(\App\Services\StandardsService::class);
    }

    private function spaSvc(): \App\Services\SpaService
    {
        return app(\App\Services\SpaService::class);
    }

    private function stStandard(User $u, array $over = []): Record
    {
        return $this->mk('service_standards', array_merge(['name' => 'Towels to a room', 'department' => 'housekeeping', 'target_minutes' => '15', 'active' => '1'], $over), $u);
    }

    private function stTimer(User $u, Record $std, array $over = []): Record
    {
        return $this->mk('service_timers', array_merge(['standard' => (string) $std->id, 'reference' => 'Room 101', 'day' => '2030-08-05', 'started' => '14:00', 'finished' => '14:10'], $over), $u)->refresh();
    }

    private function stChecklist(User $u, array $over = []): Record
    {
        return $this->mk('standard_checklists', array_merge(['name' => 'Room inspection', 'department' => 'housekeeping', 'items' => "Bed made\nBathroom clean\nMinibar full", 'active' => '1'], $over), $u);
    }

    private function spService(User $u, array $over = []): Record
    {
        return $this->mk('spa_services', array_merge(['name' => 'Hot stone massage', 'category' => 'massage', 'minutes' => '60', 'price' => '50.00', 'active' => '1'], $over), $u);
    }

    private function spTherapist(User $u, array $over = []): Record
    {
        return $this->mk('spa_therapists', array_merge(['name' => 'Ayesha', 'skills' => 'massage', 'active' => '1'], $over), $u);
    }

    private function spBooking(User $u, Record $svc, Record $thr, array $over = []): Record
    {
        return $this->mk('spa_bookings', array_merge(['guest_name' => 'Sara Khan', 'service' => (string) $svc->id, 'therapist' => (string) $thr->id, 'day' => '2030-08-05', 'start' => '10:00', 'status' => 'booked'], $over), $u)->refresh();
    }

    private function groupStandardsSpa(): void
    {
        $this->group('72. Service Standards and Spa & Leisure: standards, timers, checklists, scores, spa services, therapists, bookings, packages (sub-phase 7.3)');

        $this->t('the eight features have real screens and the seven new registers exist', fn () => $this->rolled(function () {
            $want = ['standards.standards' => 'reg.service_standards.index', 'standards.timers' => 'reg.service_timers.index', 'standards.checklists' => 'reg.standard_checklists.index', 'standards.scores' => 'standards.board',
                'spa.services' => 'reg.spa_services.index', 'spa.bookings' => 'reg.spa_bookings.index', 'spa.therapists' => 'reg.spa_therapists.index', 'spa.packages' => 'reg.spa_packages.index'];
            foreach ($want as $k => $route) {
                if ((Modules::BUILT[$k] ?? '') !== $route) {
                    return $k . ' is not wired to ' . $route;
                }
            }
            foreach (['service_standards', 'service_timers', 'standard_checklists', 'service_scores', 'spa_services', 'spa_therapists', 'spa_bookings', 'spa_packages'] as $r) {
                if (!isset(Registers::all()[$r])) {
                    return $r . ' is missing';
                }
            }
            return true;
        }));

        $this->t('a standard: name and target minutes are checked; a blank target is allowed', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            foreach ([['name' => 'ab'], ['target_minutes' => '0'], ['target_minutes' => '2000'], ['target_minutes' => 'x'], ['target_minutes' => '1.5']] as $over) {
                if ($this->caught(fn () => $this->stStandard($u, $over)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            return $this->caught(fn () => $this->stStandard($u, ['target_minutes' => ''])) === null ? true : 'a blank target was refused';
        }));

        $this->t('a timer: standard, times and order are checked; minutes, target and result are worked out', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $std = $this->stStandard($u);
            $none = $this->stStandard($u, ['name' => 'Not timed', 'target_minutes' => '']);
            foreach ([['standard' => '999999'], ['standard' => (string) $none->id], ['started' => '25:00'], ['started' => ''], ['finished' => '9'], ['started' => '14:30', 'finished' => '14:10']] as $over) {
                if ($this->caught(fn () => $this->stTimer($u, $std, $over)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            $a = $this->stTimer($u, $std);
            if ($a->data['minutes'] !== 10 || $a->data['target'] !== 15 || $a->data['result'] !== 'met') {
                return 'fast job: ' . json_encode($a->data);
            }
            $b = $this->stTimer($u, $std, ['finished' => '14:25']);
            if ($b->data['minutes'] !== 25 || $b->data['result'] !== 'missed') {
                return 'slow job: ' . json_encode($b->data);
            }
            $c = $this->stTimer($u, $std, ['started' => '9:05', 'finished' => '09:20']);
            return ($c->data['minutes'] === 15 && $c->data['result'] === 'met') ? true : 'exactly on target: ' . json_encode($c->data);
        }));

        $this->t('a checklist needs 1 to 50 lines of up to 120 letters', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            foreach ([['items' => ''], ['items' => "\n  \n"], ['items' => implode("\n", array_fill(0, 51, 'x item'))], ['items' => str_repeat('a', 121)], ['name' => 'ab']] as $over) {
                if ($this->caught(fn () => $this->stChecklist($u, $over)) === null) {
                    return 'accepted: ' . json_encode(array_map('strlen', $over));
                }
            }
            return $this->caught(fn () => $this->stChecklist($u, ['items' => implode("\n", array_fill(0, 50, 'item'))])) === null ? true : '50 lines were refused';
        }));

        $this->t('a typed score: items in order cannot be more than inspected; the percent and inspector are filled', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->stChecklist($u);
            $in = ['checklist' => (string) $c->id, 'area' => 'Room 101', 'day' => '2030-08-05', 'total' => '4', 'ok' => '3'];
            foreach ([['ok' => '5'], ['total' => '0', 'ok' => '0'], ['checklist' => '999999'], ['ok' => 'x'], ['total' => '501']] as $over) {
                if ($this->caught(fn () => $this->mk('service_scores', array_merge($in, $over), $u)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            $r = $this->mk('service_scores', $in, $u)->refresh();
            if ($r->data['percent'] !== 75) {
                return 'percent is ' . json_encode($r->data['percent']);
            }
            return trim((string) $r->data['inspector']) !== '' ? true : 'the inspector is blank';
        }));

        $this->t('an inspection saves the ticked lines, lists the failed ones and ignores wrong numbers', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->stChecklist($u);
            $r = $this->stds()->inspect((string) $c->id, ['0', '2', '99', 'x', '-1'], 'Room 101', '2030-08-05', 'ok', $u)->refresh();
            if ($r->data['total'] !== '3' && $r->data['total'] !== 3) {
                return 'total is ' . json_encode($r->data['total']);
            }
            if ((int) $r->data['ok'] !== 2 || $r->data['percent'] !== 67 || trim((string) $r->data['failed']) !== 'Bathroom clean') {
                return 'result: ' . json_encode($r->data);
            }
            if ($this->mustSay($this->caught(fn () => $this->stds()->inspect((string) $c->id, [], 'x', '2030-13-40', '', $u)), 'year-month-day') !== true) {
                return 'a wrong date was accepted';
            }
            if ($this->mustSay($this->caught(fn () => $this->stds()->inspect('999999', [], 'x', '2030-08-05', '', $u)), 'Choose the checklist') !== true) {
                return 'an unknown checklist was accepted';
            }
            $z = $this->stds()->inspect((string) $c->id, [], 'Room 102', '2030-08-05', '', $u)->refresh();
            return $z->data['percent'] === 0 ? true : 'nothing ticked is ' . json_encode($z->data['percent']);
        }));

        $this->t('the scoreboard averages inspections and timers for the days chosen only', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $c = $this->stChecklist($u);
            $std = $this->stStandard($u);
            $this->stds()->inspect((string) $c->id, ['0', '1', '2'], 'Room 101', '2030-08-05', '', $u);
            $this->stds()->inspect((string) $c->id, ['0', '1'], 'Room 102', '2030-08-06', '', $u);
            $this->stds()->inspect((string) $c->id, [], 'Room 103', '2030-09-20', '', $u);
            $this->stTimer($u, $std);
            $this->stTimer($u, $std, ['finished' => '14:20']);
            $b = $this->stds()->board('2030-08-01', 10);
            $row = array_values(array_filter($b['checklists'], fn ($x) => $x['name'] === 'Room inspection'))[0];
            if ($row['runs'] !== 2 || $row['average'] !== 84 || $row['worst'] !== 67 || $row['last'] !== 67 || $b['average'] !== 84 || $b['to'] !== '2030-08-10') {
                return 'checklists: ' . json_encode($b);
            }
            $t = array_values(array_filter($b['timers'], fn ($x) => $x['name'] === 'Towels to a room'))[0];
            if ($t['count'] !== 2 || $t['met'] !== 1 || $t['missed'] !== 1 || $t['met_percent'] !== 50 || $t['average_minutes'] !== 15) {
                return 'timers: ' . json_encode($t);
            }
            foreach ([['x', 5, 'year-month-day'], ['2030-08-01', 0, 'number of days'], ['2030-08-01', 400, 'number of days']] as [$from, $days, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->stds()->board($from, $days)), $needle) !== true) {
                    return 'accepted ' . $from . ' / ' . $days;
                }
            }
            return true;
        }));

        $this->t('spa service, therapist and package are checked', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            foreach ([['minutes' => '4'], ['minutes' => '500'], ['minutes' => 'x'], ['name' => 'ab']] as $over) {
                if ($this->caught(fn () => $this->spService($u, $over)) === null) {
                    return 'service accepted: ' . json_encode($over);
                }
            }
            if ($this->caught(fn () => $this->spTherapist($u, ['name' => 'A'])) === null) {
                return 'a one-letter therapist was accepted';
            }
            $pk = ['name' => 'Relax five', 'includes' => 'five massages', 'sessions' => '5', 'price' => '200.00', 'valid_days' => '90', 'active' => '1'];
            foreach ([['sessions' => '0'], ['sessions' => '51'], ['valid_days' => '0'], ['valid_days' => '800'], ['name' => 'ab']] as $over) {
                if ($this->caught(fn () => $this->mk('spa_packages', array_merge($pk, $over), $u)) === null) {
                    return 'package accepted: ' . json_encode($over);
                }
            }
            $this->mk('spa_packages', array_merge($pk, ['valid_days' => '']), $u);
            return true;
        }));

        $this->t('a booking takes minutes and price from the service and works out the end time', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $b = $this->spBooking($u, $this->spService($u), $this->spTherapist($u));
            if ($b->data['minutes'] !== 60 || $b->data['end'] !== '11:00' || (int) $b->data['price'] !== $this->cents('50.00')) {
                return json_encode($b->data);
            }
            return true;
        }));

        $this->t('a booking is checked: day, start time, status, switched-off service or therapist, past midnight', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $svc = $this->spService($u);
            $thr = $this->spTherapist($u);
            $off = $this->spService($u, ['name' => 'Old facial', 'active' => '0']);
            $offT = $this->spTherapist($u, ['name' => 'Left Staff', 'active' => '0']);
            foreach ([['day' => '2030-02-31'], ['start' => '25:00'], ['start' => ''], ['status' => 'x'], ['service' => (string) $off->id], ['therapist' => (string) $offT->id], ['start' => '23:30'], ['service' => '999999'], ['guest_name' => '']] as $over) {
                if ($this->caught(fn () => $this->spBooking($u, $svc, $thr, $over)) === null) {
                    return 'accepted: ' . json_encode($over);
                }
            }
            return true;
        }));

        $this->t('one therapist cannot be booked twice at the same time; touching times, other therapists and cancelled bookings are fine', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $svc = $this->spService($u);
            $thr = $this->spTherapist($u);
            $other = $this->spTherapist($u, ['name' => 'Bilal']);
            $first = $this->spBooking($u, $svc, $thr);
            foreach (['10:30', '09:30', '10:00', '10:59'] as $start) {
                if ($this->mustSay($this->caught(fn () => $this->spBooking($u, $svc, $thr, ['start' => $start])), 'already booked from 10:00 to 11:00') !== true) {
                    return $start . ' was allowed';
                }
            }
            foreach ([['start' => '11:00'], ['start' => '09:00'], ['start' => '10:30', 'therapist' => (string) $other->id], ['start' => '10:30', 'day' => '2030-08-06']] as $over) {
                if ($this->caught(fn () => $this->spBooking($u, $svc, $thr, $over)) !== null) {
                    return 'refused: ' . json_encode($over);
                }
            }
            $svcR = app(RecordService::class);
            $reg = Registers::get('spa_bookings');
            $base = ['guest_name' => 'Sara Khan', 'service' => (string) $svc->id, 'therapist' => (string) $thr->id, 'day' => '2030-08-05', 'start' => '10:00', 'status' => 'booked'];
            if ($this->caught(fn () => $svcR->validate($reg, $base, false, $first)) !== null) {
                return 'a booking clashed with itself';
            }
            $svcR->save($reg, $first, $svcR->validate($reg, array_merge($base, ['status' => 'cancelled']), false, $first), $u);
            $svcR->flushCache();
            return $this->caught(fn () => $this->spBooking($u, $svc, $thr, ['start' => '10:00', 'guest_name' => 'Other'])) === null ? true : 'a cancelled booking still blocks the therapist';
        }));

        $this->t('changing the service of a booking changes its minutes, price and end', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $svc = $this->spService($u);
            $thr = $this->spTherapist($u);
            $short = $this->spService($u, ['name' => 'Quick facial', 'minutes' => '30', 'price' => '20.00']);
            $b = $this->spBooking($u, $svc, $thr);
            $r = app(RecordService::class);
            $reg = Registers::get('spa_bookings');
            $r->save($reg, $b, $r->validate($reg, ['guest_name' => 'Sara Khan', 'service' => (string) $short->id, 'therapist' => (string) $thr->id, 'day' => '2030-08-05', 'start' => '10:00', 'status' => 'booked'], false, $b), $u);
            $r->flushCache();
            $b = $b->refresh();
            return ($b->data['minutes'] === 30 && $b->data['end'] === '10:30' && (int) $b->data['price'] === $this->cents('20.00')) ? true : json_encode($b->data);
        }));

        $this->t('the day schedule lists bookings per therapist in time order and counts only live ones', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $svc = $this->spService($u);
            $thr = $this->spTherapist($u);
            $this->spTherapist($u, ['name' => 'Bilal']);
            $this->spBooking($u, $svc, $thr, ['start' => '14:00', 'guest_name' => 'Late Guest']);
            $this->spBooking($u, $svc, $thr, ['start' => '10:00', 'status' => 'done']);
            $this->spBooking($u, $svc, $thr, ['start' => '12:00', 'status' => 'cancelled']);
            $d = $this->spaSvc()->day('2030-08-05');
            $mine = array_values(array_filter($d['rows'], fn ($r) => $r['therapist'] === 'Ayesha'))[0];
            if (array_column($mine['bookings'], 'start') !== ['10:00', '12:00', '14:00']) {
                return 'order: ' . json_encode(array_column($mine['bookings'], 'start'));
            }
            if ($d['count'] !== 2 || $d['booked_value'] !== $this->cents('100.00') || $d['done_value'] !== $this->cents('50.00')) {
                return 'totals: ' . json_encode([$d['count'], $d['booked_value'], $d['done_value']]);
            }
            if (count($d['rows']) !== 2) {
                return count($d['rows']) . ' therapists listed';
            }
            return $this->mustSay($this->caught(fn () => $this->spaSvc()->day('x')), 'year-month-day');
        }));

        $this->t('standards and spa facts count the active records', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $a = $this->stds()->facts();
            $b = $this->spaSvc()->facts('2030-08-05');
            $this->stStandard($u);
            $this->stChecklist($u);
            $svc = $this->spService($u);
            $thr = $this->spTherapist($u);
            $this->spBooking($u, $svc, $thr);
            $a2 = $this->stds()->facts();
            $b2 = $this->spaSvc()->facts('2030-08-05');
            if ($a2['standards'] !== $a['standards'] + 1 || $a2['checklists'] !== $a['checklists'] + 1) {
                return 'standards facts: ' . json_encode($a2);
            }
            return ($b2['services'] === $b['services'] + 1 && $b2['therapists'] === $b['therapists'] + 1 && $b2['today'] === $b['today'] + 1 && $b2['value'] === $b['value'] + $this->cents('50.00')) ? true : 'spa facts: ' . json_encode($b2);
        }));
    }

    private function groupHttpStandardsSpa(): void
    {
        $this->group('73. Pages of sub-phase 7.3 (real requests, nothing is kept)');
        foreach (['service_standards' => 'Service Standards', 'service_timers' => 'Timers', 'standard_checklists' => 'Checklists', 'service_scores' => 'Inspection Scores',
            'spa_services' => 'Spa Services', 'spa_therapists' => 'Therapists', 'spa_bookings' => 'Spa Bookings', 'spa_packages' => 'Spa Packages'] as $reg => $label) {
            $this->page($label . ' list opens for the general manager', '/r/' . $reg, 'isb.gm', [200]);
        }
        $this->page('the Standards tile goes to its list', '/m/standards/standards', 'chainA.owner', [302], [], [], '/r/service_standards');
        $this->page('the Scores tile goes to the scoreboard', '/m/standards/scores', 'chainA.owner', [302], [], [], '/standards/board');
        $this->page('the Spa Bookings tile goes to its list', '/m/spa/bookings', 'chainA.owner', [302], [], [], '/r/spa_bookings');
        $this->page('Service Standards dashboard shows real figures', '/m/standards', 'chainA.owner', [200], ['Average score']);
        $this->page('Spa dashboard shows real figures', '/m/spa', 'chainA.owner', [200], ['Bookings today']);
        $this->page('the scoreboard opens', '/standards/board', 'isb.gm', [200], ['Scoreboard']);
        $this->page('the inspection page opens', '/standards/inspect', 'isb.gm', [200], ['Do an inspection']);
        $this->page('the spa day schedule opens', '/spa/day', 'isb.gm', [200], ['Spa day schedule']);
        $this->page('a wrong date is explained, not a crash (scoreboard)', '/standards/board?from=x&days=3', 'isb.gm', [200], ['year-month-day']);
        $this->page('a wrong date is explained, not a crash (spa)', '/spa/day?day=x', 'isb.gm', [200], ['year-month-day']);
        $this->page('front desk cannot open the scoreboard', '/standards/board', 'isb.frontdesk', [403]);
        $this->page('front desk cannot open the spa schedule', '/spa/day', 'isb.frontdesk', [403]);
        $this->page('these pages need a sign-in', '/spa/day', null, [302], [], [], '/login');

        $this->t('the scoreboard, inspection form and spa schedule show the real data', fn () => $this->rolled(function () {
            $u = $this->atProperty('isb.gm', 'isb');
            $c = $this->stChecklist($u);
            $this->stds()->inspect((string) $c->id, ['0', '1'], 'Room 101', '2030-08-05', '', $u);
            $svc = $this->spService($u);
            $thr = $this->spTherapist($u);
            $this->spBooking($u, $svc, $thr, ['guest_name' => 'Zara Ali']);
            $checks = [
                ['/standards/board?from=2030-08-01&days=10', ['Room inspection', '67%']],
                ['/standards/inspect?checklist=' . $c->id, ['Bed made', 'Bathroom clean', 'Save the inspection']],
                ['/spa/day?day=2030-08-05', ['Zara Ali', 'Ayesha', 'Hot stone massage', '10:00']],
            ];
            foreach ($checks as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $nd) {
                    if (strpos($body, $nd) === false) {
                        return $uri . ' does not contain "' . $nd . '"';
                    }
                }
            }
            return true;
        }));
    }

    private function rep(): \App\Services\ReportsService
    {
        return app(\App\Services\ReportsService::class);
    }

    /** Rows of one report table by its first cell. */
    private function repRows(array $report, int $table): array
    {
        $out = [];
        foreach ($report['tables'][$table]['rows'] as $row) {
            $out[(string) $row[0]] = $row;
        }
        return $out;
    }

    private function groupReports(): void
    {
        $this->group('74. Reports & Analytics: occupancy, departments, flash, pace, costs, ageing, export (sub-phase 7.4)');

        $this->t('the seven Reports features have real screens', fn () => $this->rolled(function () {
            $want = ['occupancy_adr_revpar' => 'reports.occupancy', 'revenue_by_department' => 'reports.departments', 'daily_monthly_flash' => 'reports.flash', 'pickup_pace' => 'reports.pace',
                'cost_reports' => 'reports.costs', 'receivables_payables_ageing' => 'reports.ageing', 'export_centre' => 'reports.export'];
            foreach ($want as $k => $route) {
                if ((Modules::BUILT['reports.' . $k] ?? '') !== $route) {
                    return 'reports.' . $k . ' is not wired to ' . $route;
                }
            }
            return true;
        }));

        $this->t('occupancy: sold rooms, ADR, RevPAR and revenue come from sold reservations; cancelled ones are left out', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['check_in' => '2031-03-10', 'check_out' => '2031-03-12']);
            $total = (int) $r->refresh()->data['total'];
            $x = $this->res($u, $f['type'], ['check_in' => '2031-03-10', 'check_out' => '2031-03-11']);
            app(ReservationService::class)->cancel($x->refresh(), 'test');
            $rep = $this->rep()->occupancy('2031-03-09', '2031-03-13');
            $days = $this->repRows($rep, 1);
            $d10 = $days['2031-03-10'];
            if ($d10[2] !== 1 || $days['2031-03-11'][2] !== 1 || $days['2031-03-12'][2] !== 0 || $days['2031-03-09'][2] !== 0) {
                return 'sold: ' . json_encode(array_column($days, 2));
            }
            $rooms = $d10[1];
            if ($rooms < 1 || $d10[3] !== (int) round(100 / $rooms) || $d10[6] !== intdiv($total + 1, 2)) {
                return 'day row: ' . json_encode($d10);
            }
            $m = $this->repRows($rep, 0)['2031-03'];
            if ($m[2] !== 2 || $m[6] !== $total || $m[1] !== $rooms * 5) {
                return 'month row: ' . json_encode($m);
            }
            $sum = array_column($rep['summary'], 1, 0);
            if ($sum['Room nights sold'] !== 2 || $sum['Room revenue'] !== $total || $sum['ADR'] !== intdiv($total + 1, 2)) {
                return 'summary: ' . json_encode($sum);
            }
            return $sum['Room nights available'] === $rooms * 5 ? true : 'available: ' . json_encode($sum);
        }));

        $this->t('an odd total is shared over the nights without losing a cent', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['check_in' => '2031-03-20', 'check_out' => '2031-03-23']);
            $rec = app(RecordService::class);
            $d = (array) $r->refresh()->data;
            $d['total'] = 100001;
            $r->data = $d;
            $r->save();
            $rep = $this->rep()->occupancy('2031-03-20', '2031-03-22');
            $revs = array_column($this->repRows($rep, 1), 6);
            return (array_sum($revs) === 100001 && $revs === [33334, 33334, 33333]) ? true : 'nights: ' . json_encode($revs);
        }));

        $this->t('report dates are checked', fn () => $this->rolled(function () {
            foreach ([['x', '2031-03-10', 'year-month-day'], ['2031-03-10', '2031-03-01', 'must not be before'], ['2030-01-01', '2031-03-10', 'up to 366 days']] as [$a, $b, $needle]) {
                if ($this->mustSay($this->caught(fn () => $this->rep()->occupancy($a, $b)), $needle) !== true) {
                    return 'accepted ' . $a . ' / ' . $b;
                }
            }
            foreach (['departments', 'costs'] as $m) {
                if ($this->caught(fn () => $this->rep()->$m('2031-03-10', '2031-03-01')) === null) {
                    return $m . ' accepted a backwards range';
                }
            }
            foreach (['flash', 'pace', 'ageing'] as $m) {
                if ($this->mustSay($this->caught(fn () => $this->rep()->$m('2031-13-01')), 'year-month-day') !== true) {
                    return $m . ' accepted a wrong date';
                }
            }
            return $this->mustSay($this->caught(fn () => $this->rep()->run('nothing', [])), 'Choose one of the reports');
        }));

        $this->t('revenue by department adds the folio charges (voided left out), spa treatments done, and payments by method', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['check_in' => '2031-04-10', 'check_out' => '2031-04-12']);
            $folio = $this->bill()->folioFor($r->refresh());
            $b = $this->bill();
            $b->postCharge($folio, 'A', 'Night', 'room', $this->cents('70.00'), '2031-04-10', $u);
            $b->postCharge($folio, 'A', 'Dinner', 'food', $this->cents('30.00'), '2031-04-10', $u);
            $gone = $b->postCharge($folio, 'A', 'Mistake', 'food', $this->cents('999.00'), '2031-04-10', $u);
            $b->voidCharge($folio, $gone, 'typed twice');
            $b->pay($folio, 'A', 'payment', 'cash', $this->cents('50.00'), 'r1', '2031-04-10', $u);
            $b->pay($folio, 'A', 'refund', 'cash', $this->cents('10.00'), 'r2', '2031-04-10', $u);
            $rep = $this->rep()->departments('2031-04-01', '2031-04-30');
            $rows = $this->repRows($rep, 0);
            if ($rows['Rooms'][2] !== $this->cents('70.00') || $rows['Food and beverage'][2] !== $this->cents('30.00') || $rows['Rooms'][3] !== 70 || $rows['Food and beverage'][1] !== 1) {
                return 'rows: ' . json_encode($rows);
            }
            $sum = array_column($rep['summary'], 1, 0);
            if ($sum['Total revenue'] !== $this->cents('100.00') || $sum['Payments received'] !== $this->cents('40.00')) {
                return 'summary: ' . json_encode($sum);
            }
            $svc = $this->spService($u);
            $thr = $this->spTherapist($u);
            $this->spBooking($u, $svc, $thr, ['day' => '2031-04-11', 'status' => 'done']);
            $this->spBooking($u, $svc, $thr, ['day' => '2031-04-11', 'start' => '14:00', 'status' => 'booked']);
            $rep = $this->rep()->departments('2031-04-01', '2031-04-30');
            $spa = array_values(array_filter($rep['tables'][0]['rows'], fn ($x) => strpos($x[0], 'Spa') === 0))[0] ?? null;
            if (!$spa || $spa[1] !== 1 || $spa[2] !== $this->cents('50.00')) {
                return 'spa: ' . json_encode($spa);
            }
            return array_column($rep['summary'], 1, 0)['Total revenue'] === $this->cents('150.00') ? true : 'total with spa: ' . json_encode($rep['summary']);
        }));

        $this->t('the flash report shows the day and the month to date', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $this->res($u, $f['type'], ['check_in' => '2031-05-10', 'check_out' => '2031-05-12']);
            $one = $this->rep()->flash('2031-05-10');
            $two = $this->rep()->flash('2031-05-11');
            $r1 = $this->repRows($one, 0);
            $r2 = $this->repRows($two, 0);
            if ($r1['Rooms sold'][1] !== 1 || $r1['Rooms sold'][2] !== 1 || $r1['Arrivals'][1] !== 1 || $r1['Arrivals'][2] !== 1) {
                return 'day 1: ' . json_encode([$r1['Rooms sold'], $r1['Arrivals']]);
            }
            if ($r2['Rooms sold'][1] !== 1 || $r2['Rooms sold'][2] !== 2 || $r2['Arrivals'][1] !== 0 || $r2['Arrivals'][2] !== 1) {
                return 'day 2: ' . json_encode([$r2['Rooms sold'], $r2['Arrivals']]);
            }
            foreach (['Occupancy', 'ADR', 'RevPAR', 'Room revenue', 'All charges posted to folios', 'Payments received', 'Departures', 'No-shows', 'Cancellations'] as $k) {
                if (!isset($r1[$k])) {
                    return 'the row "' . $k . '" is missing';
                }
            }
            return $r1['Room revenue'][3] === 'money' && $r1['Occupancy'][3] === 'pct' ? true : 'row types are wrong';
        }));

        $this->t('pace counts the room nights on the books; pickup counts the reservations created', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $asof = now()->utc()->modify('+1 day')->format('Y-m-d');
            $in = now()->utc()->modify('+40 days')->format('Y-m-d');
            $out = now()->utc()->modify('+42 days')->format('Y-m-d');
            $a = $this->rep()->pace($asof);
            $r = $this->res($u, $f['type'], ['check_in' => $in, 'check_out' => $out]);
            $total = (int) $r->refresh()->data['total'];
            $b = $this->rep()->pace($asof);
            $month = substr($in, 0, 7);
            $nights = 0;
            for ($d = $in; $d < $out; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                if (substr($d, 0, 7) === $month) {
                    $nights++;
                }
            }
            $ra = $this->repRows($a, 0)[$month] ?? [$month, 0, 0, 0, 0, 0];
            $rb = $this->repRows($b, 0)[$month] ?? null;
            if (!$rb || $rb[1] - $ra[1] !== $nights) {
                return 'room nights: ' . json_encode([$ra, $rb]);
            }
            $sa = array_column($a['summary'], 1, 0);
            $sb = array_column($b['summary'], 1, 0);
            if ($sb['New reservations, last 30 days'] - $sa['New reservations, last 30 days'] !== 1) {
                return 'pickup did not count the new reservation';
            }
            return ($sb['Value of new reservations'] - $sa['Value of new reservations'] === $total && count($b['tables'][0]['rows']) === 12 && count($b['tables'][1]['rows']) === 30) ? true : 'pickup value or table sizes are wrong';
        }));

        $this->t('the cost report sums supplier bills by supplier and completed maintenance by trade', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $sup = $this->mk('suppliers', ['name' => 'Report Foods', 'payment_terms_days' => '14', 'active' => '1'], $u);
            $this->mk('supplier_bills', ['supplier' => $sup->id, 'bill_number' => 'R-1', 'bill_date' => '2031-06-05', 'due_date' => '2031-06-19', 'amount' => '100.00'], $u);
            $this->mk('supplier_bills', ['supplier' => $sup->id, 'bill_number' => 'R-2', 'bill_date' => '2031-06-07', 'due_date' => '2031-06-21', 'amount' => '50.00'], $u);
            $this->mk('supplier_bills', ['supplier' => $sup->id, 'bill_number' => 'R-3', 'bill_date' => '2031-08-07', 'due_date' => '2031-08-21', 'amount' => '70.00'], $u);
            $rep = $this->rep()->costs('2031-06-01', '2031-06-30');
            $row = $this->repRows($rep, 0)['Report Foods'] ?? null;
            if (!$row || $row[1] !== 2 || $row[2] !== $this->cents('150.00') || $row[3] !== 0 || $row[4] !== $this->cents('150.00')) {
                return 'supplier row: ' . json_encode($row);
            }
            $sum = array_column($rep['summary'], 1, 0);
            return ($sum['Supplier bills'] >= $this->cents('150.00') && $sum['Total of the two'] === $sum['Supplier bills'] + $sum['Maintenance work done']) ? true : 'summary: ' . json_encode($sum);
        }));

        $this->t('ageing puts unpaid supplier bills and open folios into age groups', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $sup = $this->mk('suppliers', ['name' => 'Age Foods', 'payment_terms_days' => '14', 'active' => '1'], $u);
            $before = $this->rep()->ageing('2031-06-01');
            $this->mk('supplier_bills', ['supplier' => $sup->id, 'bill_number' => 'A-1', 'bill_date' => '2030-12-01', 'due_date' => '2031-01-01', 'amount' => '100.00'], $u);
            $this->mk('supplier_bills', ['supplier' => $sup->id, 'bill_number' => 'A-2', 'bill_date' => '2031-05-01', 'due_date' => '2031-05-20', 'amount' => '40.00'], $u);
            $r = $this->res($u, $f['type'], ['check_in' => '2031-01-01', 'check_out' => '2031-01-02']);
            $folio = $this->bill()->folioFor($r->refresh());
            $this->bill()->postCharge($folio, 'A', 'Night', 'room', $this->cents('100.00'), '2031-01-01', $u);
            $this->bill()->pay($folio, 'A', 'payment', 'cash', $this->cents('40.00'), 'p1', '2031-01-02', $u);
            $after = $this->rep()->ageing('2031-06-01');
            $pb = fn ($rep) => $this->repRows($rep, 2);
            $rb = fn ($rep) => $this->repRows($rep, 0);
            $over = \App\Services\ReportsService::BUCKETS[3];
            $cur = \App\Services\ReportsService::BUCKETS[0];
            if ($pb($after)[$over][2] - $pb($before)[$over][2] !== $this->cents('100.00') || $pb($after)[$cur][2] - $pb($before)[$cur][2] !== $this->cents('40.00')) {
                return 'payables: ' . json_encode($pb($after));
            }
            if ($rb($after)[$over][2] - $rb($before)[$over][2] !== $this->cents('60.00') || $rb($after)[$over][1] - $rb($before)[$over][1] !== 1) {
                return 'receivables: ' . json_encode($rb($after));
            }
            $late = array_values(array_filter($after['tables'][3]['rows'], fn ($x) => $x[1] === 'A-1'))[0] ?? null;
            return ($late && $late[3] === 151 && $late[4] === $this->cents('100.00')) ? true : 'bill row: ' . json_encode($late);
        }));

        $this->t('the CSV rows hold plain decimals, the summary and every table', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['check_in' => '2031-04-10', 'check_out' => '2031-04-12']);
            $this->bill()->postCharge($this->bill()->folioFor($r->refresh()), 'A', 'Dinner', 'food', $this->cents('30.00'), '2031-04-10', $u);
            $rows = $this->rep()->csvRows($this->rep()->departments('2031-04-01', '2031-04-30'));
            $flat = array_map(fn ($x) => implode('|', $x), $rows);
            if ($flat[0] !== 'Revenue by department') {
                return 'first row: ' . $flat[0];
            }
            $food = array_values(array_filter($flat, fn ($x) => strpos($x, 'Food and beverage|1|') === 0))[0] ?? null;
            if ($food === null || !preg_match('/^Food and beverage\|1\|30([.,]00)?\|100%$/', $food)) {
                return 'food row: ' . json_encode($food);
            }
            $fl = $this->rep()->csvRows($this->rep()->flash('2031-04-10'));
            $line = array_values(array_filter($fl, fn ($x) => ($x[0] ?? '') === 'Occupancy' && count($x) >= 3))[0] ?? null;
            return ($line && substr((string) $line[1], -1) === '%' && substr((string) $line[2], -1) === '%') ? true : 'flash rows: ' . json_encode($line);
        }));

        $this->t('reports write nothing', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $n = Record::query()->count();
            $this->rep()->occupancy('2031-03-01', '2031-03-31');
            $this->rep()->departments('2031-03-01', '2031-03-31');
            $this->rep()->flash('2031-03-15');
            $this->rep()->pace('2031-03-15');
            $this->rep()->costs('2031-03-01', '2031-03-31');
            $this->rep()->ageing('2031-03-15');
            return Record::query()->count() === $n ? true : 'a report created records';
        }));

        $this->t('the Reports dashboard facts work', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->rep()->facts();
            return (array_key_exists('occupancy', $f) && array_key_exists('revenue', $f) && !empty($f['cur'])) ? true : json_encode($f);
        }));
    }

    private function groupHttpReports(): void
    {
        $this->group('75. Pages of sub-phase 7.4 (real requests, nothing is kept)');
        foreach ([['/reports/occupancy', 'Occupancy, ADR and RevPAR'], ['/reports/departments', 'Revenue by department'], ['/reports/flash', 'Flash report for'], ['/reports/pace', 'Pickup and pace from'],
            ['/reports/costs', 'Cost report'], ['/reports/ageing', 'Receivables and payables ageing'], ['/reports/export', 'Download CSV']] as [$uri, $word]) {
            $this->page($uri . ' opens for the general manager', $uri, 'isb.gm', [200], [$word]);
        }
        $this->page('the Occupancy tile goes to its page', '/m/reports/occupancy_adr_revpar', 'chainA.owner', [302], [], [], '/reports/occupancy');
        $this->page('the Export Centre tile goes to its page', '/m/reports/export_centre', 'chainA.owner', [302], [], [], '/reports/export');
        $this->page('the Reports dashboard shows real figures', '/m/reports', 'chainA.owner', [200], ['Occupancy today']);
        $this->page('a wrong date is explained, not a crash', '/reports/occupancy?from=x&to=y', 'isb.gm', [200], ['year-month-day']);
        $this->page('a wrong date is explained (flash)', '/reports/flash?day=nope', 'isb.gm', [200], ['year-month-day']);
        $this->page('the CSV file downloads', '/reports/csv/occupancy', 'isb.gm', [200]);
        $this->page('a wrong date in a CSV goes back to the Export Centre', '/reports/csv/occupancy?from=x&to=y', 'isb.gm', [302], [], [], '/reports/export');
        $this->page('an unknown report is not found', '/reports/csv/nothing', 'isb.gm', [404]);
        $this->page('front desk cannot open reports', '/reports/occupancy', 'isb.frontdesk', [403]);
        $this->page('front desk cannot download', '/reports/csv/occupancy', 'isb.frontdesk', [403]);
        $this->page('reports need a sign-in', '/reports/occupancy', null, [302], [], [], '/login');

        $this->t('the pages show real numbers', fn () => $this->rolled(function () {
            $u = $this->atProperty('isb.gm', 'isb');
            $f = $this->roomsFixture($u);
            $r = $this->res($u, $f['type'], ['check_in' => '2031-04-10', 'check_out' => '2031-04-12']);
            $this->bill()->postCharge($this->bill()->folioFor($r->refresh()), 'A', 'Dinner', 'food', $this->cents('30.00'), '2031-04-10', $u);
            foreach ([['/reports/occupancy?from=2031-04-09&to=2031-04-13', ['2031-04', '2031-04-10']], ['/reports/departments?from=2031-04-01&to=2031-04-30', ['Food and beverage', '30.00']],
                ['/reports/flash?day=2031-04-10', ['Rooms sold', 'Arrivals']], ['/reports/ageing?asof=2031-06-01', ['Receivables by age', 'Payables by age']]] as [$uri, $needles]) {
                [$st, $body, , $err] = $this->http($uri, 'isb.gm');
                if ($st !== 200) {
                    return $uri . ': status ' . $st . ($err ? ': ' . $err : '');
                }
                foreach ($needles as $nd) {
                    if (strpos($body, $nd) === false) {
                        return $uri . ' does not contain "' . $nd . '"';
                    }
                }
            }
            return true;
        }));
    }

    /* ------------------------------------------------------------------ */
    /* 76-77. Chain: regions, clusters, transfers, dashboard, comparison   */
    /* ------------------------------------------------------------------ */

    private function chainSvc(): \App\Services\ChainService
    {
        return app(\App\Services\ChainService::class);
    }

    private function chainRow(array $snap, string $propKey): array
    {
        foreach ($snap['rows'] as $r) {
            if ((string) $r['id'] === $this->id($propKey)) {
                return $r;
            }
        }
        return [];
    }

    private function groupChainWide(): void
    {
        $this->group('76. Chain: regions and clusters, transfers, chain dashboard and property comparison (sub-phase 7.5)');

        $this->t('every feature of the catalogue has a real screen', function () {
            foreach (Modules::all() as $mk => $m) {
                foreach (($m['features'] ?? []) as $label) {
                    $key = $mk . '.' . Modules::fkey($label);
                    if (!isset(Modules::BUILT[$key])) {
                        return $key . ' is not wired';
                    }
                }
            }
            return true;
        });

        $this->t('the four chain features are wired', function () {
            $want = ['regions_clusters' => 'reg.region_clusters.index', 'transfers_stock_staff' => 'reg.chain_transfers.index', 'chain_dashboard' => 'chain.dashboard', 'property_comparison' => 'chain.compare'];
            foreach ($want as $k => $route) {
                if ((Modules::BUILT['chain.' . $k] ?? '') !== $route) {
                    return 'chain.' . $k . ' is not wired to ' . $route;
                }
            }
            return true;
        });

        $this->t('a cluster needs a name, a kind and real property codes', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $m = $this->caught(fn () => $this->mk('region_clusters', ['name' => 'North', 'kind' => 'region', 'property_codes' => 'NOPE9', 'active' => '1'], $u));
            return $this->mustSay($m, 'NOPE9');
        }));

        $this->t('a property cannot sit in two active regions, but a cluster of the other kind is fine', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $code = array_key_first($this->chainSvc()->codes());
            $this->mk('region_clusters', ['name' => 'Reg One', 'kind' => 'region', 'property_codes' => $code, 'active' => '1'], $u);
            $m = $this->caught(fn () => $this->mk('region_clusters', ['name' => 'Reg Two', 'kind' => 'region', 'property_codes' => $code, 'active' => '1'], $u));
            $r = $this->mustSay($m, 'already in');
            if ($r !== true) {
                return $r;
            }
            $this->mk('region_clusters', ['name' => 'Cluster One', 'kind' => 'cluster', 'property_codes' => $code, 'active' => '1'], $u);
            return true;
        }));

        $this->t('an inactive region does not block, and a region can be edited without clashing with itself', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $code = array_key_first($this->chainSvc()->codes());
            $a = $this->mk('region_clusters', ['name' => 'Old Reg', 'kind' => 'region', 'property_codes' => $code, 'active' => '0'], $u);
            $this->mk('region_clusters', ['name' => 'New Reg', 'kind' => 'region', 'property_codes' => $code, 'active' => '1'], $u);
            $svc = app(RecordService::class);
            $reg = Registers::get('region_clusters');
            $b = Record::query()->where('register', 'region_clusters')->where('title', 'New Reg')->first();
            $svc->save($reg, $b, $svc->validate($reg, ['name' => 'New Reg 2', 'kind' => 'region', 'property_codes' => $code, 'active' => '1'], false, $b), $u);
            return true;
        }));

        $this->t('a transfer needs two different, real properties', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $codes = array_keys($this->chainSvc()->codes());
            $base = ['kind' => 'stock', 'what' => 'Towels', 'quantity' => '10', 'from_property' => $codes[0], 'to_property' => $codes[0], 'status' => 'requested'];
            $m = $this->caught(fn () => $this->mk('chain_transfers', $base, $u));
            if ($this->mustSay($m, 'different') !== true) {
                return 'same property: ' . ($m ?? 'nothing refused');
            }
            $m = $this->caught(fn () => $this->mk('chain_transfers', ['to_property' => 'NOPE9'] + $base, $u));
            return $this->mustSay($m, 'NOPE9');
        }));

        $this->t('stock needs a whole quantity; a staff transfer takes none or one', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $codes = array_keys($this->chainSvc()->codes());
            $base = ['kind' => 'stock', 'what' => 'Towels', 'quantity' => '0', 'from_property' => $codes[0], 'to_property' => $codes[1], 'status' => 'requested'];
            $m = $this->caught(fn () => $this->mk('chain_transfers', $base, $u));
            if ($m === null) {
                return 'a stock transfer of 0 was accepted';
            }
            $m = $this->caught(fn () => $this->mk('chain_transfers', ['kind' => 'staff', 'what' => 'A. Khan', 'quantity' => '5'] + $base, $u));
            if ($m === null) {
                return 'a staff transfer of 5 people was accepted';
            }
            $this->mk('chain_transfers', ['kind' => 'staff', 'what' => 'A. Khan', 'quantity' => ''] + $base, $u);
            return true;
        }));

        $this->t('a transfer follows requested, approved, completed and records who and when', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $codes = array_keys($this->chainSvc()->codes());
            $svc = app(RecordService::class);
            $reg = Registers::get('chain_transfers');
            $m = $this->caught(fn () => $this->mk('chain_transfers', ['kind' => 'stock', 'what' => 'Towels', 'quantity' => '10', 'from_property' => $codes[0], 'to_property' => $codes[1], 'status' => 'completed'], $u));
            if ($m === null) {
                return 'a new transfer was allowed to start as completed';
            }
            $t = $this->mk('chain_transfers', ['kind' => 'stock', 'what' => 'Towels', 'quantity' => '10', 'from_property' => $codes[0], 'to_property' => $codes[1], 'status' => 'requested'], $u);
            $in = ['kind' => 'stock', 'what' => 'Towels', 'quantity' => '10', 'from_property' => $codes[0], 'to_property' => $codes[1]];
            $m = $this->caught(fn () => $svc->validate($reg, $in + ['status' => 'completed'], false, $t));
            if ($m === null) {
                return 'requested went straight to completed';
            }
            $t = $svc->save($reg, $t, $svc->validate($reg, $in + ['status' => 'approved'], false, $t), $u);
            $d = $t->refresh()->data;
            if (empty($d['approved_by']) || empty($d['approved_on'])) {
                return 'approval did not record who and when';
            }
            $t = $svc->save($reg, $t, $svc->validate($reg, $in + ['status' => 'completed'], false, $t), $u);
            if (empty($t->refresh()->data['completed_on'])) {
                return 'completion did not record the date';
            }
            $m = $this->caught(fn () => $svc->validate($reg, $in + ['status' => 'requested'], false, $t));
            return $m === null ? 'a completed transfer was allowed to reopen' : true;
        }));

        $this->t('the comparison counts a reservation of one property and leaves cancelled ones out', fn () => $this->rolled(function () {
            $u = $this->atProperty('chainA.owner', 'isb');
            $f = $this->roomsFixture($u);
            $before = $this->chainRow($this->chainSvc()->snapshot('2031-05-09', '2031-05-13'), 'isb');
            $r = $this->res($u, $f['type'], ['check_in' => '2031-05-10', 'check_out' => '2031-05-12']);
            $total = (int) $r->refresh()->data['total'];
            $x = $this->res($u, $f['type'], ['check_in' => '2031-05-10', 'check_out' => '2031-05-11']);
            app(ReservationService::class)->cancel($x->refresh(), 'test');
            $after = $this->chainRow($this->chainSvc()->snapshot('2031-05-09', '2031-05-13'), 'isb');
            if (($after['sold'] - $before['sold']) !== 2) {
                return 'sold changed by ' . ($after['sold'] - $before['sold']) . ' (wanted 2)';
            }
            if (($after['revenue'] - $before['revenue']) !== $total) {
                return 'revenue changed by ' . ($after['revenue'] - $before['revenue']) . ' (wanted ' . $total . ')';
            }
            return true;
        }));

        $this->t('the chain total adds up the properties', fn () => $this->rolled(function () {
            $this->atProperty('chainA.owner', 'isb');
            $snap = $this->chainSvc()->snapshot('2031-05-09', '2031-05-13');
            $sold = array_sum(array_column($snap['rows'], 'sold'));
            $rev = array_sum(array_column($snap['rows'], 'revenue'));
            if ($sold !== $snap['total']['sold'] || $rev !== $snap['total']['revenue']) {
                return 'the total row does not equal the sum of the rows';
            }
            return count($snap['rows']) >= 2 ? true : 'fewer than two properties were compared';
        }));

        $this->t('the comparison explains wrong dates and long ranges', fn () => $this->rolled(function () {
            $this->atProperty('chainA.owner', 'isb');
            $a = $this->caught(fn () => $this->chainSvc()->snapshot('x', 'y'));
            $b = $this->caught(fn () => $this->chainSvc()->snapshot('2031-05-10', '2031-05-01'));
            $c = $this->caught(fn () => $this->chainSvc()->snapshot('2029-01-01', '2031-01-01'));
            foreach ([[$a, 'year-month-day'], [$b, 'must not be before'], [$c, '366']] as [$m, $n]) {
                $r = $this->mustSay($m, $n);
                if ($r !== true) {
                    return $r;
                }
            }
            return true;
        }));

        $this->t('the comparison writes nothing', fn () => $this->rolled(function () {
            $this->atProperty('chainA.owner', 'isb');
            $n = DB::table('records')->count();
            $this->chainSvc()->snapshot('2031-05-09', '2031-05-13');
            return DB::table('records')->count() === $n ? true : 'the comparison changed the records';
        }));

        $this->t('the dashboard facts work without a chosen property', fn () => $this->rolled(function () {
            $this->ctx()->reset();
            $this->ctx()->initForUser($this->user('chainA.owner'), null, null);
            $f = $this->chainSvc()->facts();
            return array_key_exists('properties', $f) && array_key_exists('occupancy', $f) && array_key_exists('inhouse', $f) ? true : 'facts lack a key';
        }));
    }

    private function groupHttpChain(): void
    {
        $this->group('77. Pages of sub-phase 7.5 (real requests, nothing is kept)');
        $this->page('Chain Dashboard opens for the chain owner', '/chain/dashboard', 'chainA.owner', [200], ['Chain Dashboard', 'Whole chain']);
        $this->page('Property Comparison opens for the chain owner', '/chain/compare', 'chainA.owner', [200], ['Property Comparison', 'Whole chain']);
        $this->page('Regions and clusters list opens', '/r/region_clusters', 'chainA.owner', [200]);
        $this->page('Transfers list opens', '/r/chain_transfers', 'chainA.owner', [200]);
        $this->page('the Regions tile goes to its list', '/m/chain/regions_clusters', 'chainA.owner', [302], [], [], '/r/region_clusters');
        $this->page('the Transfers tile goes to its list', '/m/chain/transfers_stock_staff', 'chainA.owner', [302], [], [], '/r/chain_transfers');
        $this->page('the Dashboard tile goes to its page', '/m/chain/chain_dashboard', 'chainA.owner', [302], [], [], '/chain/dashboard');
        $this->page('the Comparison tile goes to its page', '/m/chain/property_comparison', 'chainA.owner', [302], [], [], '/chain/compare');
        $this->page('a wrong date is explained, not a crash', '/chain/compare?from=x&to=y', 'chainA.owner', [200], ['year-month-day']);
        $this->page('a wrong day is explained (dashboard)', '/chain/dashboard?day=nope', 'chainA.owner', [200], ['year-month-day']);
        $this->page('front desk cannot open the chain pages', '/chain/compare', 'isb.frontdesk', [403]);
        $this->page('chain pages need a sign-in', '/chain/dashboard', null, [302], [], [], '/login');
    }

    /* ------------------------------------------------------------------ */
    /* 78-79. Mobile and installable app (sub-phase 8.1)                    */
    /* ------------------------------------------------------------------ */

    private function groupMobile(): void
    {
        $this->group('78. Mobile and installable app: style sheet, script, icons, manifest, service worker (sub-phase 8.1)');

        $this->t('the phone style sheet and script exist and contain the phone rules', function () {
            $css = (string) @file_get_contents(public_path('css/dahiinn-mobile.css'));
            $js = (string) @file_get_contents(public_path('js/dahiinn-mobile.js'));
            foreach (['.mbar', '.msheet', 'm-stack', 'safe-area-inset-bottom', 'pointer: coarse'] as $n) {
                if (strpos($css, $n) === false) {
                    return 'dahiinn-mobile.css lacks "' . $n . '"';
                }
            }
            foreach (['beforeinstallprompt', 'mbar', 'Add to Home Screen', 'data-label'] as $n) {
                if (strpos($js, $n) === false) {
                    return 'dahiinn-mobile.js lacks "' . $n . '"';
                }
            }
            return true;
        });

        $this->t('the app icons are real PNG pictures of the right size', function () {
            foreach (['dahiinn-192.png' => 192, 'dahiinn-512.png' => 512, 'dahiinn-maskable-512.png' => 512, 'apple-touch-icon.png' => 180] as $f => $px) {
                $i = @getimagesize(public_path('icons/' . $f));
                if (!$i || $i[2] !== IMAGETYPE_PNG || $i[0] !== $px || $i[1] !== $px) {
                    return 'icons/' . $f . ' is missing or not a ' . $px . ' pixel PNG';
                }
            }
            return true;
        });

        $this->t('the manifest lists the install icons, a maskable one and the start page', function () {
            $mf = json_decode((string) @file_get_contents(public_path('manifest.webmanifest')), true);
            if (!is_array($mf) || ($mf['display'] ?? '') !== 'standalone' || ($mf['start_url'] ?? '') !== '/home') {
                return 'the manifest is missing, not standalone, or has no start_url /home';
            }
            $sizes = [];
            $mask = false;
            foreach (($mf['icons'] ?? []) as $ic) {
                $sizes[] = $ic['sizes'] ?? '';
                $mask = $mask || (($ic['purpose'] ?? '') === 'maskable' && ($ic['type'] ?? '') === 'image/png');
            }
            if (!in_array('192x192', $sizes, true) || !in_array('512x512', $sizes, true)) {
                return 'the manifest needs 192x192 and 512x512 icons';
            }
            return $mask ? true : 'the manifest has no maskable PNG icon';
        });

        $this->t('the service worker keeps the phone files for offline use', function () {
            $sw = (string) @file_get_contents(public_path('sw.js'));
            foreach (['/css/dahiinn-mobile.css', '/js/dahiinn-mobile.js', '/icons/dahiinn-192.png', 'clear-caches'] as $n) {
                if (strpos($sw, $n) === false) {
                    return 'sw.js lacks ' . $n;
                }
            }
            return true;
        });

        $this->t('the page layout is set up for phones and for adding to the home screen', function () {
            $v = (string) @file_get_contents(resource_path('views/layouts/app.blade.php'));
            foreach (['viewport-fit=cover', 'dahiinn-mobile.css', 'dahiinn-mobile.js', 'apple-touch-icon', 'apple-mobile-web-app-capable', 'mobile-web-app-capable'] as $n) {
                if (strpos($v, $n) === false) {
                    return 'layouts/app.blade.php lacks ' . $n;
                }
            }
            return true;
        });
    }

    private function groupHttpMobile(): void
    {
        $this->group('79. Pages carry the phone files (real requests, nothing is kept)');
        $need = ['dahiinn-mobile.css', 'dahiinn-mobile.js', 'viewport-fit=cover', 'apple-touch-icon', 'manifest.webmanifest'];
        foreach ([['/home', 'chainA.owner'], ['/m/front_desk', 'chainA.owner'], ['/chain/compare', 'chainA.owner'], ['/r/region_clusters', 'chainA.owner'], ['/reports/occupancy', 'isb.gm'], ['/notifications', 'isb.frontdesk']] as [$uri, $user]) {
            $this->page($uri . ' loads the phone files', $uri, $user, [200], $need);
        }
    }

    /* ------------------------------------------------------------------ */
    /* 81. Demo hotel extras (sub-phase 8.3): the lists and the wiring       */
    /* ------------------------------------------------------------------ */

    private function groupDemoExtras(): void
    {
        $this->group('81. Demo hotel extras: stock, purchasing, maintenance, housekeeping tasks, payroll, registration cards (sub-phase 8.3)');
        $X = \App\Services\DemoHotelExtrasData::class;
        $D = \App\Services\DemoHotelData::class;

        $this->t('the command has the --extras option and the services have the new methods', function () {
            $cmd = \Illuminate\Support\Facades\Artisan::all()['Dahiinn:demo-hotel'] ?? null;
            if (!$cmd || !$cmd->getDefinition()->hasOption('extras')) {
                return 'Dahiinn:demo-hotel has no --extras option';
            }
            foreach ([[\App\Services\DemoHotelService::class, 'extrasOnly'], [\App\Services\DemoHotelExtras::class, 'run'], [\App\Services\DemoHotelExtras::class, 'verify']] as [$c, $m]) {
                if (!method_exists($c, $m)) {
                    return $c . '::' . $m . ' is missing';
                }
            }
            return true;
        });

        $this->t('every register the extras write to exists', function () {
            foreach (['inv_stores', 'suppliers', 'inv_items', 'purchase_orders', 'purchase_requests', 'supplier_bills', 'maintenance_vendors', 'assets', 'work_orders', 'pm_schedules', 'hk_tasks',
                'inspections', 'linen_stock', 'registration_cards', 'contracts', 'leaves', 'attendance', 'payroll_runs', 'stock_moves', 'po_lines', 'goods_receipts', 'supplier_payments'] as $r) {
                if (\App\Support\Registers::get($r) === null) {
                    return 'register ' . $r . ' is missing';
                }
            }
            return true;
        });

        $this->t('the service methods the extras call exist', function () {
            foreach ([[\App\Services\PurchasingService::class, ['addLine', 'submit', 'approve', 'receive', 'pay', 'cancel', 'decideRequest', 'requestToOrder', 'receivedValue']],
                [\App\Services\StockService::class, ['issue', 'receive', 'onHand']], [\App\Services\MaintenanceService::class, ['woStart', 'woHold', 'woComplete', 'woCancel', 'makeAllDue']],
                [\App\Services\HousekeepingService::class, ['taskStart']], [\App\Services\HrService::class, ['contractActivate']],
                [\App\Services\HrPeopleService::class, ['leaveDecide', 'runCalculate', 'runApprove', 'runPay', 'payslipAdjust', 'payslipsOf']], [\App\Services\AccountingService::class, ['seedChart', 'accountByCode', 'post']]] as [$c, $ms]) {
                foreach ($ms as $m) {
                    if (!method_exists($c, $m)) {
                        return $c . '::' . $m . ' is missing';
                    }
                }
            }
            return true;
        });

        $this->t('stores, suppliers and items: unique codes, valid kinds, units and categories, every supplier index exists, prices above zero', function () use ($X) {
            $kinds = ['main', 'kitchen', 'housekeeping', 'bar', 'maintenance', 'other'];
            foreach ($X::STORES as [$n, $k]) {
                if (!in_array($k, $kinds, true)) {
                    return 'store ' . $n . ' has an unknown kind';
                }
            }
            $names = [];
            foreach ($X::SUPPLIERS as $i => [$n, , , , , $terms, , $store]) {
                $names[$n] = true;
                if (!isset($X::STORES[$store]) || $terms < 1) {
                    return 'supplier ' . $n . ' has a wrong store or terms';
                }
            }
            if (count($names) !== count($X::SUPPLIERS) || count($X::SUPPLIERS) < 8) {
                return 'need 8 or more different suppliers';
            }
            $codes = [];
            $used = [];
            foreach ($X::ITEMS as [$code, $n, $cat, $unit, $level, $qty, $cost, $sup]) {
                if (isset($codes[$code])) {
                    return 'item code ' . $code . ' is used twice';
                }
                $codes[$code] = true;
                $used[$sup] = true;
                if (!in_array($cat, ['food', 'beverage', 'housekeeping', 'linen', 'maintenance', 'stationery', 'other'], true) || !in_array($unit, ['pcs', 'kg', 'l', 'box', 'pack', 'bottle'], true)) {
                    return 'item ' . $code . ' has a wrong category or unit';
                }
                if ((float) $cost <= 0 || $level < 1 || $qty <= $level || !isset($X::SUPPLIERS[$sup])) {
                    return 'item ' . $code . ' has a wrong cost, level, quantity or supplier';
                }
            }
            return (count($used) === count($X::SUPPLIERS) && count($codes) >= 40) ? true : 'every supplier needs items and there should be 40 or more items';
        });

        $this->t('suppliers come from many countries, not one', function () use ($X) {
            $c = [];
            foreach ($X::SUPPLIERS as $s) {
                $c[trim((string) substr(strrchr((string) $s[4], ','), 1))] = true;
            }
            return count($c) >= 7 ? true : 'suppliers come from only ' . count($c) . ' countries';
        });

        $this->t('maintenance lists: assets, vendors, work orders and schedules point to each other correctly', function () use ($X, $D) {
            $trades = \App\Services\MaintenanceService::TRADES;
            $assets = [];
            foreach ($X::ASSETS as [$code, , $cat, , , , , $vendor, , , $status]) {
                $assets[$code] = true;
                if (!isset($X::VENDORS[$vendor]) || !in_array($cat, ['hvac', 'plumbing', 'electrical', 'kitchen', 'laundry', 'furniture', 'it', 'lift', 'generator', 'other'], true) || !in_array($status, ['in_service', 'under_repair', 'retired'], true)) {
                    return 'asset ' . $code . ' is wrong';
                }
            }
            foreach ($X::VENDORS as [$n, $trade]) {
                if (!in_array($trade, $trades, true)) {
                    return 'vendor ' . $n . ' has an unknown trade';
                }
            }
            $staff = [];
            foreach ($D::STAFF as $s) {
                $staff[$s[0]] = true;
            }
            $state = [];
            foreach ($X::WORK_ORDERS as $w) {
                [$title, , $prio, $trade, $asset, , , $by, $rep, $due, $vendor, $tech, $st, , , $start, $done] = $w;
                if (!in_array($prio, \App\Services\MaintenanceService::PRIORITIES, true) || !in_array($trade, $trades, true)) {
                    return 'work order "' . $title . '" has a wrong priority or trade';
                }
                if ($asset !== '' && !isset($assets[$asset])) {
                    return 'work order "' . $title . '" points to a missing asset';
                }
                if ($vendor !== null && !isset($X::VENDORS[$vendor])) {
                    return 'work order "' . $title . '" points to a missing vendor';
                }
                foreach ([$by, $tech] as $who) {
                    if ($who !== '' && !isset($staff[$who])) {
                        return 'work order "' . $title . '" names ' . $who . ' who is not on the staff list';
                    }
                }
                if ($due < $rep || $rep > 0) {
                    return 'work order "' . $title . '" has wrong dates';
                }
                if ($st === 'completed' && ($start === null || $done === null || $done < $start || $start < $rep)) {
                    return 'work order "' . $title . '" is completed with wrong dates';
                }
                $state[$st] = ($state[$st] ?? 0) + 1;
            }
            foreach ($X::SCHEDULES as [$t, $asset, $freq, , , $vendor]) {
                if (!isset($assets[$asset]) || !isset($X::VENDORS[$vendor]) || !isset(\App\Services\MaintenanceService::FREQUENCY[$freq])) {
                    return 'schedule "' . $t . '" is wrong';
                }
            }
            foreach (['open', 'in_progress', 'on_hold', 'completed', 'cancelled'] as $st) {
                if (empty($state[$st])) {
                    return 'no work order in the state ' . $st;
                }
            }
            return true;
        });

        $this->t('housekeeping and payroll lists: attendants are staff, working hours cover every department, linen figures are sensible', function () use ($X, $D) {
            $staff = [];
            $dept = [];
            foreach ($D::STAFF as $s) {
                $staff[$s[0]] = true;
                $dept[$s[1]] = true;
            }
            foreach ($X::ATTENDANTS as $n) {
                if (!isset($staff[$n])) {
                    return $n . ' is not on the staff list';
                }
            }
            foreach (array_keys($dept) as $d) {
                if ($d !== 'other' && !isset($X::HOURS[$d])) {
                    return 'no working hours for the department ' . $d;
                }
            }
            foreach ($X::HOURS as $d => [$in, $out]) {
                if ($out <= $in) {
                    return 'working hours of ' . $d . ' end before they start';
                }
            }
            foreach ($X::LINEN as [$item, $par, $clean, $use, $laundry, $damaged]) {
                if ($par < 1 || $clean + $use + $laundry > $par * 2 || $clean < 0 || $damaged < 0) {
                    return 'linen figures of ' . $item . ' are not sensible';
                }
            }
            return true;
        });

        $this->t('a click on a link inside a list does not ask "Delete the ticked rows?" (the question belongs only to buttons and forms)', function () {
            $js = (string) @file_get_contents(public_path('js/dahiinn.js'));
            if ($js === '' || strpos($js, "querySelectorAll('[data-confirm]')") !== false) {
                return 'dahiinn.js still attaches the question to every element with data-confirm, including the whole list form';
            }
            $e = (string) @file_get_contents(public_path('js/dahiinn-engine.js'));
            if (strpos($e, "closest('[data-confirm]')") === false || strpos($e, "form[data-confirm]") === false) {
                return 'dahiinn-engine.js no longer asks the questions';
            }
            $v = (string) @file_get_contents(resource_path('views/engine/index.blade.php'));
            if (strpos($v, 'data-confirm') === false) {
                return 'the list page lost its delete questions';
            }
            return true;
        });

        $this->t('the demo hotel service runs the extras and the summary counts them', function () {
            $t = (string) @file_get_contents(app_path('Services/DemoHotelService.php'));
            foreach (['runExtras', 'DemoHotelExtras', 'extrasOnly'] as $w) {
                if (strpos($t, $w) === false) {
                    return 'DemoHotelService does not use ' . $w;
                }
            }
            $x = (string) @file_get_contents(app_path('Services/DemoHotelExtras.php'));
            foreach (['Registration cards', 'Payroll runs', 'Work orders', 'Purchase orders', 'Housekeeping tasks'] as $w) {
                if (strpos($x, $w) === false) {
                    return 'the summary has no line for ' . $w;
                }
            }
            return true;
        });
    }

    /* ------------------------------------------------------------------ */
    /* 82. Charts kit, build 1 (sub-phase 8.4)                              */
    /* ------------------------------------------------------------------ */

    private function groupCharts(): void
    {
        $this->group('82. Charts kit: themes, twelve chart types, Settings switches, overview and gallery pages (sub-phase 8.4)');

        $this->t('the chart files exist', function () {
            foreach ([public_path('css/dahiinn-charts.css'), public_path('js/dahiinn-charts.js'), app_path('Services/ChartService.php'), app_path('Http/Controllers/ChartsController.php'),
                resource_path('views/charts/overview.blade.php'), resource_path('views/charts/gallery.blade.php')] as $f) {
                if (!is_file($f)) {
                    return basename($f) . ' is missing';
                }
            }
            return true;
        });

        $this->t('the theme file has five colour themes, each in light and dark, with the seven chart colours', function () {
            $css = (string) @file_get_contents(public_path('css/dahiinn-charts.css'));
            foreach (['ocean', 'emerald', 'sunset', 'violet', 'slate'] as $p) {
                if (substr_count($css, 'html[data-palette="' . $p . '"]') < 3) {
                    return 'theme ' . $p . ' lacks its light, automatic-dark and chosen-dark rules';
                }
            }
            foreach (['--ch-1', '--ch-7', '--ch-text', '--ch-label', '--ch-grid', '--ch-track', '--dash-bg', '--dash-card', '--dash-border', 'prefers-reduced-motion', 'data-print'] as $w) {
                if (strpos($css, $w) === false) {
                    return 'the theme file has no ' . $w;
                }
            }
            return true;
        });

        $this->t('the chart script and theme file use no blur, glow, shadow or filter, and the script has no fixed colours', function () {
            $js = (string) @file_get_contents(public_path('js/dahiinn-charts.js'));
            $css = (string) @file_get_contents(public_path('css/dahiinn-charts.css'));
            $css = preg_replace('/box-shadow\s*:\s*none(\s*!important)?/i', '', $css); // switching a shadow OFF for printing is allowed
            foreach (['filter:', 'blur(', 'drop-shadow', 'box-shadow', 'text-shadow', 'feGaussianBlur'] as $w) {
                if (stripos($css, $w) !== false) {
                    return 'the theme file contains ' . $w;
                }
                if (stripos($js, $w) !== false && stripos($js, "'" . $w) === false) {
                    // allowed only inside the list of properties a "no filter" scan names; flag real use
                    if (preg_match('/style="[^"]*' . preg_quote($w, '/') . '/i', $js)) {
                        return 'the script uses ' . $w;
                    }
                }
            }
            if (preg_match('/#[0-9a-fA-F]{3,8}\b/', $js) || preg_match('/\brgba?\(/', $js)) {
                return 'the script contains a fixed colour; colours must come from the theme variables';
            }
            return true;
        });

        $this->t('the script offers every chart type and the shared functions', function () {
            $js = (string) @file_get_contents(public_path('js/dahiinn-charts.js'));
            foreach (['area', 'mirror', 'tubes', 'rings', 'hbars', 'donut', 'gauge', 'radar', 'barline', 'mountains', 'monthbars', 'wheel'] as $w) {
                if (strpos($js, $w) === false) {
                    return 'no ' . $w . ' chart';
                }
            }
            foreach (['DahCharts', 'configure', 'dashboard', 'bindPrint', 'bindPalette', 'No data yet. Add entries to see your own numbers here.', 'Try again', 'AbortController'] as $w) {
                if (strpos($js, $w) === false) {
                    return 'the script has no ' . $w;
                }
            }
            return true;
        });

        $this->t('Settings has the Charts group with every switch', function () {
            $all = \App\Support\SettingOptions::all();
            foreach (['charts_on', 'chart_palette', 'chart_export', 'chart_top_n', 'chart_max_points', 'chart_t_area', 'chart_t_mirror', 'chart_t_tubes', 'chart_t_rings', 'chart_t_hbars', 'chart_t_donut',
                'chart_t_gauge', 'chart_t_radar', 'chart_t_barline', 'chart_t_mountains', 'chart_t_monthbars', 'chart_t_tabs'] as $o) {
                if (!isset($all[$o])) {
                    return 'option ' . $o . ' is missing';
                }
            }
            $pal = $all['chart_palette']['choices'] ?? [];
            foreach (['ocean', 'emerald', 'sunset', 'violet', 'slate'] as $p) {
                if (!array_key_exists($p, $pal) && !in_array($p, $pal, true)) {
                    return 'the theme choice ' . $p . ' is missing';
                }
            }
            return true;
        });

        $this->t('the page shell carries the theme, links the theme file and shows the Charts link', function () {
            $l = (string) @file_get_contents(resource_path('views/layouts/app.blade.php'));
            foreach (['data-palette', 'dahiinn-charts.css', 'subtabs', 'pagebar-right', '$showAccount'] as $w) {
                if (strpos($l, $w) === false) {
                    return 'the layout has no ' . $w;
                }
            }
            return true;
        });

        $this->t('the gallery lists a sample for every type and the service refuses unknown dashboards', function () {
            $svc = app(\App\Services\ChartService::class);
            $types = array_unique(array_column($svc->sample(), 'type'));
            foreach (\App\Services\ChartService::TYPES as $t) {
                if (!in_array($t, $types, true)) {
                    return 'no gallery sample for ' . $t;
                }
            }
            $u = $this->actAs('isb.gm');
            return app(\App\Services\ChartService::class)->dashboard($u, 'nope') === null ? true : 'an unknown dashboard was answered';
        });

        $this->t('the overview JSON has the right shape, no colours and no failing chart', function () {
            $u = $this->actAs('isb.gm');
            $svc = app(\App\Services\ChartService::class);
            $j = $svc->dashboard($u, 'overview');
            if (!is_array($j) || !isset($j['asOf'], $j['kpis'], $j['charts'])) {
                return 'the dashboard has no asOf, kpis and charts';
            }
            $text = json_encode($j);
            if (preg_match('/#[0-9a-fA-F]{6}\b/', (string) $text)) {
                return 'the data carries a colour; colours must come from the theme';
            }
            foreach ($j['charts'] as $c) {
                foreach (['id', 'type', 'title', 'size'] as $k) {
                    if (!isset($c[$k])) {
                        return 'a chart has no ' . $k;
                    }
                }
                if (isset($c['error'])) {
                    return 'chart ' . $c['id'] . ' failed: ' . $c['error'];
                }
                if (!in_array($c['type'], \App\Services\ChartService::TYPES, true)) {
                    return 'unknown type ' . $c['type'];
                }
            }
            return count($j['charts']) >= 8 ? true : 'only ' . count($j['charts']) . ' charts came back (wanted at least 8)';
        });

        $this->page('the overview page opens with the three print buttons', '/charts/overview', 'isb.gm', [200], ['Hotel overview', 'data-dch-print="charts"', 'data-dch-print="all"', 'data-dch-print="text"', 'dahiinn-charts.js']);
        $this->page('the gallery page sends theme choices to Settings and has no theme tabs', '/charts/gallery', 'isb.gm', [200], ['Chart Gallery', 'href="' . url('/settings') . '"'], ['data-dch-palette', 'data-dch-mode']);
        $this->page('the overview numbers are served as JSON', '/charts/data/overview', 'isb.gm', [200], ['"kpis"', '"charts"']);
        $this->page('an unknown dashboard address is not served', '/charts/data/secret', 'isb.gm', [404]);
        $this->page('a signed-out visitor is sent to sign in', '/charts/overview', null, [302]);
    }

    /* ------------------------------------------------------------------ */
    /* 83. Charts at the front of each section, build 2 (sub-phase 8.5)     */
    /* ------------------------------------------------------------------ */

    private function groupChartBands(): void
    {
        $this->group('83. Charts at the front of every section and the Charts & Power BI page (sub-phase 8.5)');

        $this->t('the new files exist and the section switch is in Settings', function () {
            foreach ([app_path('Services/ModuleChartService.php'), resource_path('views/charts/hub.blade.php')] as $f) {
                if (!is_file($f)) {
                    return basename($f) . ' is missing';
                }
            }
            return isset(\App\Support\SettingOptions::all()['chart_band']) ? true : 'option chart_band is missing';
        });

        $this->t('every hotel chart named for a section exists', function () {
            $ids = app(\App\Services\ChartService::class)->overviewIds();
            foreach (\App\Services\ModuleChartService::MODULE_USE as $mod => $list) {
                foreach ($list as $id) {
                    if (!in_array($id, $ids, true)) {
                        return $mod . ' names the chart "' . $id . '", which does not exist';
                    }
                }
            }
            return true;
        });

        $this->t('the section page shows the band, the three print buttons and keeps its text printable', function () {
            $v = (string) @file_get_contents(resource_path('views/modules/show.blade.php'));
            foreach (['data-dch-print="charts"', 'data-dch-print="all"', 'data-dch-print="text"', 'class="print-text"', 'dahiinn-charts.js', 'charts.hub'] as $w) {
                if (strpos($v, $w) === false) {
                    return 'modules/show has no ' . $w;
                }
            }
            return true;
        });

        $this->t('sections without a band, unknown sections and a switched-off band are refused', function () {
            $u = $this->actAs('isb.gm');
            $m = app(\App\Services\ModuleChartService::class);
            foreach (['settings', 'access', 'no_such_section'] as $k) {
                if ($m->denial($u, $k) === null) {
                    return 'the section "' . $k . '" should have no band';
                }
            }
            return true;
        });

        $this->t('every section with a band returns a valid dashboard with no colours, no failed chart and no pay figures', function () {
            $u = $this->actAs('isb.gm');
            $svc = app(\App\Services\ChartService::class);
            $m = app(\App\Services\ModuleChartService::class);
            $n = 0;
            foreach (array_keys(\App\Support\Modules::all()) as $k) {
                if (!$m->possible($u, $k)) {
                    continue;
                }
                $j = $svc->dashboard($u, 'module-' . $k);
                if (!is_array($j) || !isset($j['asOf'], $j['kpis'], $j['charts'])) {
                    return $k . ': no dashboard came back';
                }
                if (count($j['charts']) > 6) {
                    return $k . ': more than 6 charts';
                }
                $txt = (string) json_encode($j);
                if (preg_match('/#[0-9a-fA-F]{6}\b/', $txt)) {
                    return $k . ': the data carries a colour';
                }
                if (preg_match('/salary|basic pay|gross|iban|passport/i', $txt)) {
                    return $k . ': a pay or ID word is in the chart data';
                }
                foreach ($j['charts'] as $c) {
                    if (isset($c['error'])) {
                        return $k . ': chart ' . ($c['id'] ?? '?') . ' failed: ' . $c['error'];
                    }
                    if (!in_array($c['type'] ?? '', \App\Services\ChartService::TYPES, true)) {
                        return $k . ': unknown chart type';
                    }
                }
                $n++;
            }
            return $n >= 10 ? true : 'only ' . $n . ' sections have a band (wanted at least 10)';
        });

        $this->page('the Charts & Power BI page opens and lists the chart pages', '/charts', 'isb.gm', [200], ['Charts &amp; Power BI', 'Hotel overview', 'Chart Gallery', 'Printing']);
        $this->page('the Rooms front page has the chart band', '/m/rooms', 'isb.gm', [200], ['data-dch-print="charts"', '/charts/data/module-rooms', 'dahiinn-charts.js']);
        $this->page('the Front Desk front page has the chart band', '/m/front_desk', 'isb.gm', [200], ['/charts/data/module-front_desk']);
        $this->page('a section band is served as JSON', '/charts/data/module-rooms', 'isb.gm', [200], ['"kpis"', '"charts"']);
        $this->page('a section without charts is not served', '/charts/data/module-settings', 'isb.gm', [404]);
        $this->page('a signed-out visitor cannot read a section band', '/charts/data/module-rooms', null, [302]);
    }

    /* ------------------------------------------------------------------ */
    /* 84. Sub-feature tabs, account links and the print window (8.6)      */
    /* ------------------------------------------------------------------ */

    private function groupTabsAndPrint(): void
    {
        $this->group('84. Sub-feature tabs under the top bar, account links only on Home and Settings, print window with hotel letterhead (sub-phase 8.6)');

        $this->t('the print periods are worked out correctly (today, month, year, range, wrong-way-round range, nothing)', function () {
            $P = \App\Support\PrintPeriod::class;
            $cases = [
                [$P::resolve('today', '2026-11-16'), ['2026-11-16', '2026-11-16'], 'today'],
                [$P::resolve('month', '2026-11-16'), ['2026-11-01', '2026-11-30'], 'month'],
                [$P::resolve('month', '2028-02-10'), ['2028-02-01', '2028-02-29'], 'leap-year month'],
                [$P::resolve('year', '2026-11-16'), ['2026-01-01', '2026-12-31'], 'year'],
                [$P::resolve('range', '2026-11-16', '2026-03-01', '2026-03-31'), ['2026-03-01', '2026-03-31'], 'range'],
                [$P::resolve('range', '2026-11-16', '2026-03-31', '2026-03-01'), ['2026-03-01', '2026-03-31'], 'range typed the wrong way round'],
                [$P::resolve('range', '2026-11-16', '2026-03-05', ''), ['2026-03-05', '2026-03-05'], 'range with one date'],
                [$P::resolve('range', '2026-11-16', 'abc', '2026-13-45'), null, 'range with junk dates'],
                [$P::resolve('all', '2026-11-16'), null, 'all dates'],
                [$P::resolve('nonsense', '2026-11-16'), null, 'unknown period'],
            ];
            foreach ($cases as [$got, $want, $name]) {
                if ($got !== $want) {
                    return $name . ': got ' . json_encode($got);
                }
            }
            return $P::content('x') === 'list' && $P::content('both') === 'both' ? true : 'content choice is wrong';
        });

        $this->t('the page shell shows the tabs and keeps account links only for Home and Settings', function () {
            $l = (string) @file_get_contents(resource_path('views/layouts/app.blade.php'));
            if (strpos($l, 'charts.hub') !== false) {
                return 'the Charts & Power BI link is still in the top bar';
            }
            if (!preg_match('/@if \(\$showAccount\)\s*<nav class="topright">/', $l)) {
                return 'the account links are not limited to Home and Settings';
            }
            return strpos($l, 'class="pagebar-right"') !== false ? true : 'Back and Home are not in the right-hand block';
        });

        $this->t('the section tabs are found from the address of a page', function () {
            $u = $this->actAs('isb.gm');
            $svc = app(\App\Services\SubTabService::class);
            $t = $svc->forPath($u, '/m/rooms');
            if (!$t || $t['key'] !== 'rooms' || count($t['tabs']) < 2 || !$t['tabs'][0]['active']) {
                return 'the Rooms front page has no tabs with the section tab marked';
            }
            $l = $svc->forPath($u, route('reg.rooms.index', [], false));
            if (!$l || $l['key'] !== 'rooms') {
                return 'the Rooms list page does not find its section';
            }
            $on = array_filter($l['tabs'], fn ($x) => $x['active']);
            if (count($on) !== 1 || $l['tabs'][0]['active']) {
                return 'the Rooms list page should mark exactly one sub-feature tab';
            }
            if ($svc->forPath($u, '/home') !== null || $svc->forPath($u, '/settings') !== null) {
                return 'Home or Settings got section tabs';
            }
            return true;
        });

        $this->page('a section page shows the tabs, Back and Home on the right, and no Change Password or Logout', '/m/rooms', 'isb.gm', [200], ['class="subtabs"', 'class="pagebar-right"'], ['>Logout<', '>Change Password<']);
        $this->page('Home still shows Change Password, Settings and Logout', '/home', 'chainA.owner', [200], ['>Logout<', '>Change Password<']);
        $this->page('Settings links to Charts & Power BI and keeps the account links', '/settings', 'chainA.owner', [200], ['Open Charts &amp; Power BI', '>Logout<']);

        $this->page('a list page has the print window with list, charts, both and the periods', route('reg.rooms.index', [], false), 'isb.gm', [200],
            ['data-printform', 'value="both"', 'value="today"', 'value="month"', 'value="year"', 'value="range"', 'name="from"', 'name="to"', 'A4 portrait', 'class="subtabs"']);

        $this->page('the print page has the letterhead on the left, the logo space on the right and A4 with a 20 mm margin',
            route('records.print', ['register' => 'rooms', 'content' => 'both', 'period' => 'year', 'orient' => 'landscape'], false), 'isb.gm', [200],
            ['class="lh-name"', 'class="right"', 'size: A4 landscape', 'margin: 20mm', 'Charts and list', 'This year: ', 'id="dch-root"']);

        $this->page('a list-only print has no chart area', route('records.print', ['register' => 'rooms'], false), 'isb.gm', [200], ['class="lh-name"', 'size: A4 portrait', '&middot; List &middot;'], ['id="dch-root"']);

        $this->t('one list can draw its own charts for a print', function () {
            $u = $this->actAs('isb.gm');
            $reg = \App\Support\Registers::get('rooms');
            $j = app(\App\Services\ModuleChartService::class)->forRegister($u, $reg, null);
            if (!isset($j['charts']) || !is_array($j['charts'])) {
                return 'no charts array';
            }
            foreach ($j['charts'] as $c) {
                if (isset($c['error']) || !in_array($c['type'], \App\Services\ChartService::TYPES, true)) {
                    return 'a print chart is not valid';
                }
            }
            return true;
        });

        $this->t('the letterhead gives name, address and phone, and the print page prints them on the left', function () {
            $u = $this->actAs('isb.gm');
            $h = app(\App\Services\DocumentService::class)->header($u);
            foreach (['name', 'address', 'phone', 'logo', 'monogram'] as $k) {
                if (!array_key_exists($k, $h)) {
                    return 'the header has no ' . $k;
                }
            }
            $v = (string) @file_get_contents(resource_path('views/engine/print.blade.php'));
            $a = strpos($v, "header['name']");
            $b = strpos($v, "header['address']");
            $c = strpos($v, "header['phone']");
            $d = strpos($v, "header['logo']");
            return ($a !== false && $b > $a && $c > $b && $d > $c) ? true : 'the order name, address, phone, then logo is wrong';
        });
    }

    /* ------------------------------------------------------------------ */
    /* 85. Payslips, contracts and letters: same letterhead and A4 (8.7)   */
    /* ------------------------------------------------------------------ */

    private function groupDocumentPrint(): void
    {
        $this->group('85. Payslips, contracts and guest letters share the hotel letterhead and the A4 print window (sub-phase 8.7)');

        $this->t('both document pages use the shared print page', function () {
            foreach (['hr/print', 'templates/letter'] as $v) {
                $s = (string) @file_get_contents(resource_path('views/' . $v . '.blade.php'));
                if (strpos($s, "@include('partials.docprint'") === false) {
                    return $v . ' does not use partials.docprint';
                }
            }
            return is_file(resource_path('views/partials/docprint.blade.php')) ? true : 'partials/docprint is missing';
        });

        $this->t('a letter prints name, address and phone on the left, the logo space on the right, A4 with a 20 mm margin and the print window', function () {
            $html = view('templates.letter', [
                'header' => ['name' => 'Hotel Z', 'monogram' => 'HZ', 'logo' => null, 'property' => 'Hotel Z Main', 'address' => '1 Test Road', 'phone' => '+1 555 0100', 'issued' => '2026-11-16'],
                'subject' => 'Welcome', 'body' => 'Dear guest', 'tpl' => (object) ['name' => 'T'],
            ])->render();
            $a = strpos($html, 'Hotel Z</p>');
            $b = strpos($html, '1 Test Road');
            $c = strpos($html, 'Phone: +1 555 0100');
            $d = strpos($html, 'class="right"');
            if (!($a !== false && $b > $a && $c > $b && $d > $c)) {
                return 'the order name, address, phone, logo is wrong';
            }
            foreach (['size: A4 portrait', 'margin: 20mm', 'id="dp-orient"', 'id="dp-lh"', 'HZ'] as $w) {
                if (strpos($html, $w) === false) {
                    return 'the letter page has no ' . $w;
                }
            }
            return true;
        });

        $this->t('a letter without a phone number or reference still prints, and a cancelled letter is marked', function () {
            $h = ['name' => 'H', 'monogram' => 'H', 'logo' => null, 'property' => 'H', 'address' => '', 'issued' => 'now'];
            $a = view('hr.print', ['header' => $h, 'subject' => 'S', 'body' => 'B', 'ref' => '', 'cancelled' => false])->render();
            $b = view('hr.print', ['header' => $h, 'subject' => 'S', 'body' => 'B', 'ref' => 'R-1', 'cancelled' => true])->render();
            if (strpos($a, 'Phone:') !== false || strpos($a, 'THIS LETTER IS CANCELLED') !== false) {
                return 'a plain letter shows a phone line or the cancelled mark';
            }
            return (strpos($b, 'THIS LETTER IS CANCELLED') !== false && strpos($b, 'Ref R-1') !== false) ? true : 'the cancelled letter lacks the mark or the reference';
        });
    }

    /* ------------------------------------------------------------------ */
    /* 80. Demo hotel data (sub-phase 8.2): the lists, not the build        */
    /* ------------------------------------------------------------------ */

    private function groupDemoHotel(): void
    {
        $this->group('80. Demo hotel: Meridian Grand Hotel lists and command (sub-phase 8.2)');
        $D = \App\Services\DemoHotelData::class;

        $this->t('the command exists', fn () => array_key_exists('Dahiinn:demo-hotel', \Illuminate\Support\Facades\Artisan::all()) ? true : 'Dahiinn:demo-hotel is not registered');

        $this->t('five room qualities with rising rents, 42 distinct rooms, all in USD amounts', function () use ($D) {
            $rooms = [];
            $last = 0.0;
            foreach ($D::ROOM_TYPES as $t) {
                if ((float) $t[8] <= $last) {
                    return 'rents must rise from one quality to the next (' . $t[0] . ')';
                }
                $last = (float) $t[8];
                foreach (array_keys($t[9]) as $n) {
                    $rooms[(string) $n] = true;
                }
            }
            return (count($D::ROOM_TYPES) === 5 && count($rooms) === 42) ? true : 'wrong number of types or rooms: ' . count($rooms);
        });

        $this->t('guests come from the USA, the UK, Japan, Africa and other countries, names are unique', function () use ($D) {
            $names = [];
            $cc = [];
            foreach ($D::GUESTS as [$n, $c]) {
                $names[$n] = true;
                $cc[$c] = ($cc[$c] ?? 0) + 1;
            }
            $africa = array_intersect(array_keys($cc), ['NG', 'GH', 'KE', 'ZA', 'EG', 'ET', 'SN', 'MA', 'TZ']);
            if (count($names) !== count($D::GUESTS)) {
                return 'two guests have the same name';
            }
            foreach (['US', 'GB', 'JP'] as $c) {
                if (($cc[$c] ?? 0) < 4) {
                    return 'fewer than 4 guests from ' . $c;
                }
            }
            if (count($africa) < 6) {
                return 'fewer than 6 African countries';
            }
            return (count($D::GUESTS) >= 40 && count($cc) >= 15) ? true : 'need 40 guests from 15 countries, have ' . count($D::GUESTS) . ' from ' . count($cc);
        });

        $this->t('every country used has a phone prefix, and every role key exists', function () use ($D) {
            foreach ($D::GUESTS as [, $c]) {
                if (!isset($D::PHONE[$c])) {
                    return 'no phone prefix for ' . $c;
                }
            }
            foreach ($D::STAFF as [, , , $c]) {
                if (!isset($D::PHONE[$c])) {
                    return 'no phone prefix for staff country ' . $c;
                }
            }
            $codes = [];
            foreach ($D::USERS as [$suffix, , $role]) {
                if (!isset(\App\Support\Roles::all()[$role])) {
                    return 'unknown role ' . $role;
                }
                $codes[$suffix] = true;
            }
            return count($codes) === count($D::USERS) ? true : 'two users share a code';
        });

        $this->t('the menu has breakfast, lunch, dinner and bar items with prices, and the staff and halls are listed', function () use ($D) {
            $meals = [];
            $names = [];
            foreach ($D::MENU as [$n, , $price, , $meal]) {
                if ((float) $price <= 0) {
                    return $n . ' has no price';
                }
                $meals[$meal] = true;
                $names[$n] = true;
            }
            if (count($names) !== count($D::MENU)) {
                return 'two dishes have the same name';
            }
            return (count($meals) === 4 && count($D::STAFF) >= 25 && count($D::HALLS) >= 3 && count($D::EVENTS) >= 8) ? true : 'the menu, staff, halls or events are too short';
        });

        $this->t('bars and graphs use the theme colours, not fixed ones', function () {
            foreach (['standards/board', 'revenue/forecast', 'chain/dashboard', 'transport/board', 'transport/_driver', 'transport/_vehicle', 'maintenance/_order'] as $v) {
                $t = (string) @file_get_contents(resource_path('views/' . $v . '.blade.php'));
                if ($t === '') {
                    return $v . ' is missing';
                }
                foreach (['#22d3ee', '#a3e635', '#e8a33d', 'rgba(120'] as $bad) {
                    if (strpos($t, $bad) !== false) {
                        return $v . ' still has the fixed colour ' . $bad;
                    }
                }
            }
            $b = (string) file_get_contents(resource_path('views/chain/dashboard.blade.php'));
            return strpos($b, 'var(--brand') !== false ? true : 'the chain dashboard bar does not use var(--brand)';
        });

        $this->t('the demo hotel service sets English on every demo hotel', function () {
            $t = (string) file_get_contents(app_path('Services/DemoHotelService.php'));
            return (strpos($t, "'default_language' => 'en'") !== false && strpos($t, "'locale' => 'en'") !== false) ? true : 'the English step is missing';
        });

        $this->t('events: some completed and fully paid in the past, some confirmed ahead', function () use ($D) {
            $st = array_count_values(array_column($D::EVENTS, 7));
            foreach (['completed', 'confirmed', 'tentative', 'cancelled'] as $k) {
                if (empty($st[$k])) {
                    return 'no ' . $k . ' event';
                }
            }
            foreach ($D::EVENTS as $e) {
                if ($e[7] === 'completed' && $e[6] >= 0) {
                    return $e[0] . ' is completed but not in the past';
                }
                if ($e[3] >= count($D::HALLS) || $e[4] >= count($D::EVENT_PACKAGES)) {
                    return $e[0] . ' uses a hall or package that does not exist';
                }
            }
            return true;
        });
    }

    /* ------------------------------------------------------------------ */
    /* 86. Power BI style layer (sub-phase 8.8)                             */
    /* ------------------------------------------------------------------ */

    private function groupPowerBi(): void
    {
        $this->group('86. Power BI style layer: figure cards, slicers, click filters, drill-down, full screen (sub-phase 8.8)');

        $this->t('the two Settings switches exist in the Charts group', function () {
            $all = \App\Support\SettingOptions::all();
            foreach (['chart_powerbi', 'chart_target_occupancy'] as $k) {
                if (!isset($all[$k]) || ($all[$k]['group'] ?? '') !== 'Charts') {
                    return $k . ' is missing from the Charts group';
                }
            }
            return true;
        });

        $this->t('the script has the Power BI parts and the theme file styles them without shadows or fixed colours', function () {
            $js = (string) @file_get_contents(public_path('js/dahiinn-charts.js'));
            foreach (['toggleFull', 'sparkSvg', 'slicersHtml', 'data-dch-slice', 'data-dch-clear', 'powerbi'] as $w) {
                if (strpos($js, $w) === false) {
                    return 'the script has no ' . $w;
                }
            }
            $css = (string) @file_get_contents(public_path('css/dahiinn-charts.css'));
            foreach (['.dch-slicers', '.dch-seg', '.dch-chip', '.dch-full', '.k-spark', '.k-target'] as $w) {
                if (strpos($css, $w) === false) {
                    return 'the theme file has no ' . $w;
                }
            }
            return true;
        });

        $this->t('the gallery carries sample figure cards with change, target and trend line', function () {
            $k = app(\App\Services\ChartService::class)->sampleKpis();
            if (count($k) < 3 || !isset($k[0]['spark'], $k[0]['change'], $k[0]['target'])) {
                return 'the sample figure cards lack spark, change or target';
            }
            return true;
        });

        $this->t('the overview sends slicers, ignores bad filter values and never carries a colour', function () {
            $u = $this->actAs('isb.gm');
            $svc = app(\App\Services\ChartService::class);
            if (!$svc->pbi()) {
                return true;
            }
            $req = request();
            $old = $req->query->all();
            $req->query->replace(['days' => '9999', 'cat' => 'x; DROP TABLE', 'month' => '1999-99']);
            try {
                $j = $svc->dashboard($u, 'overview');
            } finally {
                $req->query->replace($old);
            }
            if (!is_array($j) || empty($j['slicers'][0]['options'])) {
                return 'the overview has no period slicer';
            }
            if ($j['slicers'][0]['value'] !== '14') {
                return 'an invalid period was not replaced by 14 days';
            }
            if (!empty($j['filters'])) {
                return 'an invalid department or month was accepted as a filter';
            }
            if (preg_match('/#[0-9a-fA-F]{6}\b/', (string) json_encode($j))) {
                return 'the data carries a colour';
            }
            return true;
        });

        $this->t('a valid period changes the slicer and a valid month shows as a filter', function () {
            $u = $this->actAs('isb.gm');
            $svc = app(\App\Services\ChartService::class);
            if (!$svc->pbi()) {
                return true;
            }
            $req = request();
            $old = $req->query->all();
            $mo = date('Y') . '-03';
            $req->query->replace(['days' => '30', 'month' => $mo]);
            try {
                $j = $svc->dashboard($u, 'overview');
            } finally {
                $req->query->replace($old);
            }
            if (($j['slicers'][0]['value'] ?? '') !== '30') {
                return 'the 30 day period was not kept';
            }
            $m = array_column($j['filters'] ?? [], 'value', 'param');
            return (($m['month'] ?? '') === $mo) ? true : 'the month filter is not reported back';
        });

        $this->t('the server only reads filter values and builds slicers when the Power BI switch is on', function () {
            $src = (string) @file_get_contents(app_path('Services/ChartService.php'));
            foreach (['$pb = $this->pbi();', 'if ($pb) {', "'powerbi' => \$this->pbi()"] as $w) {
                if (strpos($src, $w) === false) {
                    return 'ChartService lacks: ' . $w;
                }
            }
            return strpos($src, "query('cat'") !== false && strpos($src, 'preg_match') !== false ? true : 'the filter values are not checked';
        });

        $this->page('the overview page still opens', '/charts/overview', 'isb.gm', [200], ['Hotel overview', 'dahiinn-charts.js']);
        $this->page('the overview JSON accepts a period', '/charts/data/overview?days=30', 'isb.gm', [200], ['"kpis"', '"charts"']);
        $this->page('a hostile department value is harmless', '/charts/data/overview?cat=%27%20OR%201%3D1', 'isb.gm', [200], ['"charts"']);
    }

    /* ------------------------------------------------------------------ */
    /* 87. More chart types, tables and saved views (sub-phase 8.9)         */
    /* ------------------------------------------------------------------ */

    private function groupMoreCharts(): void
    {
        $this->group('87. Funnel, waterfall, bullet, heat map, table and matrix; colour rules; saved views (sub-phase 8.9)');
        $new = ['funnel', 'waterfall', 'bullet', 'heatmap', 'table', 'matrix'];

        $this->t('the six new types are known to the service, have a Settings switch and a gallery sample', function () use ($new) {
            $all = \App\Support\SettingOptions::all();
            $svc = app(\App\Services\ChartService::class);
            $types = array_unique(array_column($svc->sample(), 'type'));
            foreach ($new as $t) {
                if (!in_array($t, \App\Services\ChartService::TYPES, true)) {
                    return $t . ' is not in the type list';
                }
                if (!isset($all['chart_t_' . $t]) || ($all['chart_t_' . $t]['group'] ?? '') !== 'Charts') {
                    return 'chart_t_' . $t . ' is missing from Settings';
                }
                if (!in_array($t, $types, true)) {
                    return 'no gallery sample for ' . $t;
                }
            }
            return isset($all['chart_saved_views']) ? true : 'chart_saved_views is missing from Settings';
        });

        $this->t('the chart script draws the new types and keeps saved views in the browser only', function () use ($new) {
            $js = (string) @file_get_contents(public_path('js/dahiinn-charts.js'));
            foreach (array_merge(array_map(fn ($t) => 'function ' . $t . '(d)', $new), ['viewsLoad', 'viewsStore', 'data-dch-vsave', 'toneOf', 'noNums', 'savedViews']) as $w) {
                if (strpos($js, $w) === false) {
                    return 'the script has no ' . $w;
                }
            }
            $css = (string) @file_get_contents(public_path('css/dahiinn-charts.css'));
            foreach (['.dch-t', 'tone-good', 'tone-bad', 'tone-warn', '.dch-views', '.dch-tblcard'] as $w) {
                if (strpos($css, $w) === false) {
                    return 'the theme file has no ' . $w;
                }
            }
            return true;
        });

        $this->t('the gallery samples of the new types have the right data shape', function () use ($new) {
            $by = [];
            foreach (app(\App\Services\ChartService::class)->sample() as $c) {
                $by[$c['type']] = $c['data'];
            }
            $need = ['funnel' => 'steps', 'waterfall' => 'items', 'bullet' => 'items', 'heatmap' => 'values', 'table' => 'rows', 'matrix' => 'rows'];
            foreach ($need as $t => $k) {
                if (empty($by[$t][$k])) {
                    return $t . ' sample has no ' . $k;
                }
            }
            return true;
        });

        $this->t('the overview sends the new charts, each of a known type, with no colour in the data', function () use ($new) {
            $u = $this->actAs('isb.gm');
            $j = app(\App\Services\ChartService::class)->dashboard($u, 'overview');
            $found = [];
            foreach ($j['charts'] ?? [] as $c) {
                if (isset($c['error'])) {
                    return 'chart ' . $c['id'] . ' failed: ' . $c['error'];
                }
                $found[$c['type']] = ($found[$c['type']] ?? 0) + 1;
            }
            $have = count(array_intersect(array_keys($found), $new));
            if ($have < 4) {
                return 'the overview has only ' . $have . ' of the six new chart types (' . implode(', ', array_keys($found)) . ')';
            }
            return preg_match('/#[0-9a-fA-F]{6}\b/', (string) json_encode($j)) ? 'the data carries a colour' : true;
        });

        $this->t('the heat map has four weeks of seven days and the matrix rows match its columns', function () {
            $u = $this->actAs('isb.gm');
            $j = app(\App\Services\ChartService::class)->dashboard($u, 'overview');
            foreach ($j['charts'] ?? [] as $c) {
                if ($c['type'] === 'heatmap') {
                    if (count($c['data']['rows']) !== 4 || count($c['data']['cols']) !== 7) {
                        return 'the heat map is not 4 x 7';
                    }
                    foreach ($c['data']['values'] as $row) {
                        if (count($row) !== 7) {
                            return 'a heat map row has ' . count($row) . ' cells';
                        }
                    }
                }
                if ($c['type'] === 'matrix') {
                    foreach ($c['data']['rows'] as $r) {
                        if (count($r['values']) !== count($c['data']['cols'])) {
                            return 'a matrix row does not match its columns';
                        }
                    }
                }
            }
            return true;
        });

        $this->t('the service tells the browser whether saved views are allowed', function () {
            $cfg = app(\App\Services\ChartService::class)->config();
            return array_key_exists('savedViews', $cfg) && isset($cfg['types']['table'], $cfg['types']['matrix']) ? true : 'the browser setting lacks savedViews or the new types';
        });

        $this->page('the gallery page opens with the new types', '/charts/gallery', 'isb.gm', [200], ['Chart Gallery']);
        $this->page('the gallery numbers include the new types', '/charts/data/gallery', 'isb.gm', [200], ['"funnel"', '"waterfall"', '"bullet"', '"heatmap"', '"table"', '"matrix"']);
        $this->page('the overview numbers include the new charts', '/charts/data/overview', 'isb.gm', [200], ['"heatmap"', '"matrix"']);
    }
}
ST_EOF, 'Self-test (8.9 adds group 87)');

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
        'Dahiinn P8.S9 ID-0003 LOCKED ' . DAH_REVISION . ' - manifest of generated files',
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
        dah_fail('The project folder ' . $dir . ' does not exist. This installer upgrades sub-phase 8.8: run Dahiinn_P8_S8_001_LOCKED.php first.');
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
    dah_head('Writing the sub-phase 8.9 files');
    dah_files_code();
    dah_files_views();
    dah_files_patched();
    dah_files_selftest();

    $manifest = dah_write_manifest($dir);
    dah_ok(count($GLOBALS['DAH']['manifest']) . ' files written. Manifest: ' . dah_rel($dir, $manifest));
    if ($GLOBALS['DAH']['backup']) {
        dah_ok(count($GLOBALS['DAH']['backup']) . ' files of sub-phase 8.8 were replaced. Copies are in ' . dah_rel($dir, (string) $GLOBALS['DAH']['backup_dir']));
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

    dah_head('Self-test (isolation, permissions, sign-in rules, settings tree, languages, engines, rooms and rates, reservations, guests, front desk, billing, housekeeping, inventory, kitchen, operations, banquets, accounting, reports, books, HR, HR people, pages)');
    $selftestCode = dah_artisan('Dahiinn:selftest');

    /* ---------------- 8. final report ---------------- */
    dah_say();
    dah_say('==============================================================');
    dah_say(' DAHIINN P8.S9 - FINAL REPORT');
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
    dah_say('  New in 8.9: six new chart types (funnel, waterfall, bars against a target, heat map, table with colour rules, matrix with totals) on the Hotel overview and in the Gallery, and saved views. Settings, group Charts, has a switch for each.');
    dah_say();
    dah_say('  Next step: open Charts, Hotel overview, scroll to the new charts, try Save view, then tell me what to change before the next build.');
    dah_say('==============================================================');

    return ($checkCode === 0 && $codeCheck === 0 && $selftestCode === 0) ? 0 : 1;
}

exit(dah_main($argv));
