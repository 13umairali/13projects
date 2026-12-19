<?php
// Dahiinn P11.S5 ID-0039 LOCKED R1

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

/** Makes the daily backup (sub-phase 11.4). The Desktop app and a Windows scheduled task call it; it can also be run by hand. */
class DahiinnBackup extends Command
{
    protected $signature = 'Dahiinn:backup
        {--date= : the day name of the folder, like 2026-12-11 (default: today)}
        {--if-missing : do nothing when that day already has a backup}
        {--list : only list the saved days}';

    protected $description = 'Dahiinn 11.4: saves an encrypted backup into a folder named with the date and keeps the newest 15 days.';

    public function handle(BackupService $svc): int
    {
        $date = (string) ($this->option('date') ?: date('Y-m-d'));
        if ($this->option('list')) {
            $root = $svc->dir() . DIRECTORY_SEPARATOR . $svc->folderName();
            $this->line('Backup folder: ' . $root);
            foreach (BackupService::datedFolders($root) as $d) {
                $this->line('  ' . basename($d) . '  ' . (is_file($d . DIRECTORY_SEPARATOR . 'backup.dbk') ? round(filesize($d . DIRECTORY_SEPARATOR . 'backup.dbk') / 1048576, 1) . ' MB' : '(incomplete)'));
            }
            return self::SUCCESS;
        }
        if ($this->option('if-missing') && $svc->todayDone($date)) {
            $this->line('Today (' . $date . ') is already saved.');
            return self::SUCCESS;
        }
        $r = $svc->make($date);
        $this->line($r['message']);
        foreach (($r['warnings'] ?? []) as $w) {
            $this->warn($w);
        }
        return $r['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
