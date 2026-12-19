<?php
// Dahiinn P11.S5 ID-0038 LOCKED R1

namespace App\Services;

use App\Support\Edition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

/**
 * Daily backup and restore of an own-use copy (sub-phase 11.4). One encrypted file per day, in a folder named with the date:
 *   <backup folder>\DahiInn-<first 8 letters of the install ID>\2026-12-11\backup.dbk
 * The file holds the database, the uploaded files, the licence state and the app key. It is encrypted with the recovery key
 * (XChaCha20-Poly1305 stream, key from Argon2id), so a copy on a USB stick or in a cloud-synced folder is safe.
 * The newest KEEP (15) dated folders are kept; older ones are deleted.
 */
class BackupService
{
    public const KEEP = 15;
    public const MAGIC = 'DAHIBK1';
    public const CHUNK = 1048576;

    // ------------------------------------------------------------------ pure helpers (tested without a database)

    public static function encryptFile(string $in, string $out, string $key): void
    {
        $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $k = sodium_crypto_pwhash(32, $key, $salt, SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($k);
        $r = fopen($in, 'rb');
        $w = fopen($out, 'wb');
        if (!$r || !$w) {
            throw new \RuntimeException('The backup file could not be opened.');
        }
        fwrite($w, self::MAGIC . $salt . $header);
        $buf = (string) fread($r, self::CHUNK);
        while (true) {
            $next = feof($r) ? '' : (string) fread($r, self::CHUNK);
            $final = ($next === '');
            $c = sodium_crypto_secretstream_xchacha20poly1305_push($state, $buf, '', $final ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
            fwrite($w, pack('N', strlen($c)) . $c);
            if ($final) {
                break;
            }
            $buf = $next;
        }
        fclose($r);
        fclose($w);
        sodium_memzero($k);
    }

    /** @return bool false when the key is wrong or the file is damaged or cut short */
    public static function decryptFile(string $in, string $out, string $key): bool
    {
        $r = fopen($in, 'rb');
        if (!$r) {
            return false;
        }
        $head = (string) fread($r, strlen(self::MAGIC) + SODIUM_CRYPTO_PWHASH_SALTBYTES + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
        if (strlen($head) < 8 || substr($head, 0, strlen(self::MAGIC)) !== self::MAGIC) {
            fclose($r);
            return false;
        }
        $salt = substr($head, strlen(self::MAGIC), SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $hdr = substr($head, strlen(self::MAGIC) + SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $k = sodium_crypto_pwhash(32, $key, $salt, SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($hdr, $k);
        $w = fopen($out, 'wb');
        $ok = false;
        while (!feof($r)) {
            $len = fread($r, 4);
            if ($len === '' || $len === false) {
                break;
            }
            if (strlen($len) !== 4) {
                $ok = false;
                break;
            }
            $n = unpack('N', $len)[1];
            $c = (string) fread($r, $n);
            if (strlen($c) !== $n) {
                $ok = false;
                break;
            }
            $res = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $c);
            if ($res === false) {
                $ok = false;
                break;
            }
            [$plain, $tag] = $res;
            fwrite($w, $plain);
            if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                $ok = true;
                break;
            }
        }
        fclose($r);
        fclose($w);
        sodium_memzero($k);
        if (!$ok) {
            @unlink($out);
        }
        return $ok;
    }

    /** Dated folders (2026-12-11) of one backup root, newest last. */
    public static function datedFolders(string $root): array
    {
        $out = [];
        foreach ((array) glob(rtrim($root, '\\/') . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) as $d) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', basename($d))) {
                $out[] = $d;
            }
        }
        sort($out);
        return $out;
    }

    /** Keeps the newest $keep dated folders and deletes the rest. Other folders are never touched. @return string[] deleted */
    public static function rotate(string $root, int $keep = self::KEEP): array
    {
        $all = self::datedFolders($root);
        $del = array_slice($all, 0, max(0, count($all) - max(1, $keep)));
        foreach ($del as $d) {
            self::rmTree($d);
        }
        return array_map('basename', $del);
    }

    public static function rmTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $f) {
            $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }

    public static function newKey(): string
    {
        $a = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $k = '';
        for ($i = 0; $i < 24; $i++) {
            $k .= $a[random_int(0, strlen($a) - 1)];
            if ($i % 6 === 5 && $i < 23) {
                $k .= '-';
            }
        }
        return $k;
    }

    // ------------------------------------------------------------------ settings

    private static function envSet(string $key, string $value): void
    {
        $path = base_path('.env');
        $text = is_file($path) ? (string) file_get_contents($path) : '';
        $line = $key . '=' . (preg_match('/[\s#"]/', $value) ? '"' . str_replace('"', '', $value) . '"' : $value);
        if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $text)) {
            $text = preg_replace('/^' . preg_quote($key, '/') . '=.*$/m', str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $text);
        } else {
            $text = rtrim($text) . "\n" . $line . "\n";
        }
        file_put_contents($path, $text);
    }

    public static function setEnv(string $k, string $v): void
    {
        self::envSet($k, $v);
    }

    public function dir(): string
    {
        $d = trim((string) env('DAHIINN_BACKUP_DIR', ''));
        if ($d === '') {
            $d = DIRECTORY_SEPARATOR === '\\' ? 'C:\\DahiInnBackups' : storage_path('app/backups');
        }
        return rtrim($d, '\\/');
    }

    public function copyDir(): string
    {
        return rtrim(trim((string) env('DAHIINN_BACKUP_COPY_DIR', '')), '\\/');
    }

    public function keep(): int
    {
        $k = (int) env('DAHIINN_BACKUP_KEEP', self::KEEP);
        return $k >= 1 && $k <= 60 ? $k : self::KEEP;
    }

    public function installId(): string
    {
        try {
            $id = (string) app(LicenseService::class)->status(false)['install_id'];
        } catch (\Throwable $e) {
            $id = '';
        }
        if ($id === '') {
            $f = storage_path('app/backup/id.txt');
            if (!is_file($f)) {
                @mkdir(dirname($f), 0775, true);
                file_put_contents($f, bin2hex(random_bytes(16)));
            }
            $id = trim((string) file_get_contents($f));
        }
        return $id;
    }

    public function folderName(): string
    {
        return 'DahiInn-' . substr(preg_replace('/[^A-Za-z0-9]/', '', $this->installId()), 0, 8);
    }

    public function recoveryKey(): string
    {
        $f = storage_path('app/backup/recovery.key');
        if (!is_file($f)) {
            @mkdir(dirname($f), 0775, true);
            file_put_contents($f, self::newKey());
        }
        return trim((string) file_get_contents($f));
    }

    // ------------------------------------------------------------------ backup

    private function bin(array $names): ?string
    {
        $dirs = [base_path('runtime/mariadb/bin')];
        foreach ($dirs as $d) {
            foreach ($names as $n) {
                if (is_file($d . DIRECTORY_SEPARATOR . $n . '.exe') || is_file($d . DIRECTORY_SEPARATOR . $n)) {
                    return $d . DIRECTORY_SEPARATOR . $n . (is_file($d . DIRECTORY_SEPARATOR . $n . '.exe') ? '.exe' : '');
                }
            }
        }
        return $names[0];
    }

    private function dbConf(): array
    {
        $c = (array) config('database.connections.' . config('database.default'));
        return ['host' => (string) ($c['host'] ?? '127.0.0.1'), 'port' => (string) ($c['port'] ?? '3306'), 'user' => (string) ($c['username'] ?? 'root'), 'pass' => (string) ($c['password'] ?? ''), 'db' => (string) ($c['database'] ?? '')];
    }

    private function run(array $cmd, ?string $stdinFile, ?string $stdoutFile, string $pass): array
    {
        $spec = [0 => $stdinFile ? ['file', $stdinFile, 'r'] : ['pipe', 'r'], 1 => $stdoutFile ? ['file', $stdoutFile, 'w'] : ['pipe', 'w'], 2 => ['pipe', 'w']];
        $env = array_merge(getenv(), ['MYSQL_PWD' => $pass]);
        $p = @proc_open($cmd, $spec, $pipes, null, $env);
        if (!is_resource($p)) {
            return [-1, 'The program could not be started.'];
        }
        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }
        $out = isset($pipes[1]) ? stream_get_contents($pipes[1]) : '';
        $err = stream_get_contents($pipes[2]);
        $code = proc_close($p);
        return [$code, trim($err . ' ' . ($stdoutFile ? '' : $out))];
    }

    public function todayDone(string $date): bool
    {
        return is_file($this->dir() . DIRECTORY_SEPARATOR . $this->folderName() . DIRECTORY_SEPARATOR . $date . DIRECTORY_SEPARATOR . 'backup.dbk');
    }

    /** @return array{ok:bool,message:string,folder?:string,warnings?:array} */
    public function make(string $date): array
    {
        if (!Edition::isOwnUse()) {
            return ['ok' => false, 'message' => 'Backups are for the Single and Chain editions only.'];
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ['ok' => false, 'message' => 'The date must look like 2026-12-11.'];
        }
        $root = $this->dir() . DIRECTORY_SEPARATOR . $this->folderName();
        $tmpDir = $root . DIRECTORY_SEPARATOR . '.working';
        self::rmTree($tmpDir);
        if (!@mkdir($tmpDir, 0775, true) && !is_dir($tmpDir)) {
            return ['ok' => false, 'message' => 'The backup folder cannot be written: ' . $root];
        }
        $key = $this->recoveryKey();
        $c = $this->dbConf();
        $sql = $tmpDir . DIRECTORY_SEPARATOR . 'database.sql';
        [$code, $err] = $this->run([$this->bin(['mariadb-dump', 'mysqldump']), '--host=' . $c['host'], '--port=' . $c['port'], '--user=' . $c['user'], '--single-transaction', '--routines', '--triggers', '--default-character-set=utf8mb4', $c['db']], null, $sql, $c['pass']);
        if ($code !== 0 || !is_file($sql) || filesize($sql) < 100) {
            self::rmTree($tmpDir);
            return ['ok' => false, 'message' => 'The database could not be saved. ' . mb_substr($err, 0, 300)];
        }
        $zipPath = $tmpDir . DIRECTORY_SEPARATOR . 'backup.zip';
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            self::rmTree($tmpDir);
            return ['ok' => false, 'message' => 'The backup archive could not be made.'];
        }
        $zip->addFile($sql, 'database.sql');
        $env = [];
        foreach ((array) @file(base_path('.env'), FILE_IGNORE_NEW_LINES) as $l) {
            if (preg_match('/^(APP_KEY|APP_NAME|DAHIINN_LICENSE_PUBKEY|DAHIINN_EDITION)=/', $l)) {
                $env[] = $l;
            }
        }
        $zip->addFromString('env.keep', implode("\n", $env) . "\n");
        $zip->addFromString('manifest.json', json_encode(['format' => 1, 'date' => $date, 'install_id' => $this->installId(), 'edition' => Edition::mode(), 'version' => (string) config('dahiinn.version', '11.4'), 'app' => (string) config('app.name'), 'made_at' => gmdate('c')]));
        $base = storage_path('app');
        $skip = ['backup', 'backups', 'OWNER_LOGIN.txt', 'private' . DIRECTORY_SEPARATOR . 'app-releases'];
        if (is_dir($base)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile() || $f->isLink()) {
                    continue;
                }
                $rel = ltrim(substr($f->getPathname(), strlen($base)), '\\/');
                $bad = false;
                foreach ($skip as $s) {
                    if ($rel === $s || strpos($rel, $s . DIRECTORY_SEPARATOR) === 0) {
                        $bad = true;
                    }
                }
                if (!$bad) {
                    $zip->addFile($f->getPathname(), 'files/' . str_replace('\\', '/', $rel));
                }
            }
        }
        $zip->close();
        $dbk = $tmpDir . DIRECTORY_SEPARATOR . 'backup.dbk';
        try {
            self::encryptFile($zipPath, $dbk, $key);
        } catch (\Throwable $e) {
            self::rmTree($tmpDir);
            return ['ok' => false, 'message' => 'The backup could not be encrypted.'];
        }
        @unlink($zipPath);
        @unlink($sql);
        $size = (int) filesize($dbk);
        file_put_contents($tmpDir . DIRECTORY_SEPARATOR . 'BACKUP_INFO.txt', "DahiInn backup\nDate        : $date\nInstall ID  : " . $this->installId() . "\nHotel / app : " . config('app.name') . "\nSize        : " . round($size / 1048576, 1) . " MB\n\nThis file is encrypted. To restore it you need the RECOVERY KEY (written in OWNER_LOGIN.txt at install).\nOn a new computer: install DahiInn, then run DahiInnApp-Restore.ps1 and choose this folder.\n");
        $final = $root . DIRECTORY_SEPARATOR . $date;
        self::rmTree($final);
        if (!@rename($tmpDir, $final)) {
            self::rmTree($tmpDir);
            return ['ok' => false, 'message' => 'The finished backup could not be put in its dated folder.'];
        }
        $deleted = self::rotate($root, $this->keep());
        $warn = [];
        $copy = $this->copyDir();
        if ($copy !== '') {
            $croot = $copy . DIRECTORY_SEPARATOR . $this->folderName();
            $cfinal = $croot . DIRECTORY_SEPARATOR . $date;
            try {
                if (!is_dir($cfinal) && !@mkdir($cfinal, 0775, true)) {
                    throw new \RuntimeException('cannot make the folder');
                }
                foreach (['backup.dbk', 'BACKUP_INFO.txt'] as $f) {
                    if (!@copy($final . DIRECTORY_SEPARATOR . $f, $cfinal . DIRECTORY_SEPARATOR . $f)) {
                        throw new \RuntimeException('cannot copy ' . $f);
                    }
                }
                self::rotate($croot, $this->keep());
            } catch (\Throwable $e) {
                $warn[] = 'The second copy in ' . $copy . ' failed (' . $e->getMessage() . '). Is the USB stick or cloud folder available?';
            }
        }
        return ['ok' => true, 'message' => 'Backup of ' . $date . ' saved (' . round($size / 1048576, 1) . ' MB). Old folders deleted: ' . count($deleted) . '.', 'folder' => $final, 'warnings' => $warn];
    }

    // ------------------------------------------------------------------ restore

    /** Folders that hold a backup: the folder itself, its dated sub-folders, or DahiInn-* folders with dated sub-folders. */
    public static function findBackups(string $path): array
    {
        $path = rtrim($path, '\\/');
        if (is_file($path . DIRECTORY_SEPARATOR . 'backup.dbk')) {
            return [$path];
        }
        $found = [];
        foreach (self::datedFolders($path) as $d) {
            if (is_file($d . DIRECTORY_SEPARATOR . 'backup.dbk')) {
                $found[] = $d;
            }
        }
        foreach ((array) glob($path . DIRECTORY_SEPARATOR . 'DahiInn-*', GLOB_ONLYDIR) as $id) {
            foreach (self::datedFolders($id) as $d) {
                if (is_file($d . DIRECTORY_SEPARATOR . 'backup.dbk')) {
                    $found[] = $d;
                }
            }
        }
        return $found;
    }

    /** @return array{ok:bool,message:string} */
    public function restore(string $folder, string $key): array
    {
        if (!Edition::isOwnUse()) {
            return ['ok' => false, 'message' => 'Restore works in the Single and Chain editions only.'];
        }
        $tmp = storage_path('app/restore-' . bin2hex(random_bytes(4)));
        @mkdir($tmp, 0775, true);
        $zipPath = $tmp . DIRECTORY_SEPARATOR . 'backup.zip';
        if (!self::decryptFile($folder . DIRECTORY_SEPARATOR . 'backup.dbk', $zipPath, trim($key))) {
            self::rmTree($tmp);
            return ['ok' => false, 'message' => 'The recovery key is wrong, or the backup file is damaged. Nothing was changed.'];
        }
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            self::rmTree($tmp);
            return ['ok' => false, 'message' => 'The backup archive cannot be opened. Nothing was changed.'];
        }
        $man = json_decode((string) $zip->getFromName('manifest.json'), true) ?: [];
        if (($man['edition'] ?? '') !== Edition::mode()) {
            $zip->close();
            self::rmTree($tmp);
            return ['ok' => false, 'message' => 'This backup is from a ' . ($man['edition'] ?? 'different') . ' edition, but this app is ' . Edition::mode() . '. Nothing was changed.'];
        }
        $zip->extractTo($tmp, 'database.sql');
        $zip->extractTo($tmp, 'env.keep');
        $sql = $tmp . DIRECTORY_SEPARATOR . 'database.sql';
        if (!is_file($sql)) {
            $zip->close();
            self::rmTree($tmp);
            return ['ok' => false, 'message' => 'The backup holds no database. Nothing was changed.'];
        }
        $c = $this->dbConf();
        try {
            $pdo = new \PDO('mysql:host=' . $c['host'] . ';port=' . $c['port'], $c['user'], $c['pass']);
            $db = str_replace('`', '', $c['db']);
            $pdo->exec('DROP DATABASE IF EXISTS `' . $db . '`');
            $pdo->exec('CREATE DATABASE `' . $db . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (\Throwable $e) {
            $zip->close();
            self::rmTree($tmp);
            return ['ok' => false, 'message' => 'The database could not be prepared: ' . $e->getMessage()];
        }
        [$code, $err] = $this->run([$this->bin(['mariadb', 'mysql']), '--host=' . $c['host'], '--port=' . $c['port'], '--user=' . $c['user'], '--default-character-set=utf8mb4', $c['db']], $sql, null, $c['pass']);
        if ($code !== 0) {
            $zip->close();
            self::rmTree($tmp);
            return ['ok' => false, 'message' => 'The database could not be loaded: ' . mb_substr($err, 0, 300) . ' The database is now empty. Run the restore again.'];
        }
        $base = storage_path('app');
        $n = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (strpos($name, 'files/') !== 0 || strpos($name, '..') !== false || substr($name, -1) === '/') {
                continue;
            }
            $dest = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, substr($name, 6));
            @mkdir(dirname($dest), 0775, true);
            $s = $zip->getStream($name);
            if ($s) {
                $w = fopen($dest, 'wb');
                stream_copy_to_stream($s, $w);
                fclose($w);
                fclose($s);
                $n++;
            }
        }
        $zip->close();
        foreach ((array) @file($tmp . DIRECTORY_SEPARATOR . 'env.keep', FILE_IGNORE_NEW_LINES) as $l) {
            if (preg_match('/^(APP_KEY|DAHIINN_LICENSE_PUBKEY)=(.*)$/', $l, $m) && $m[2] !== '') {
                self::envSet($m[1], $m[2]);
            }
        }
        self::rmTree($tmp);
        try {
            DB::purge();
            Artisan::call('config:clear');
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('view:clear');
        } catch (\Throwable $e) {
            return ['ok' => true, 'message' => 'Restored, but the final clean-up reported: ' . $e->getMessage()];
        }
        return ['ok' => true, 'message' => 'Restored the backup of ' . ($man['date'] ?? '?') . ' (' . $n . ' files). Sign in with the OLD owner login and password.'];
    }
}
