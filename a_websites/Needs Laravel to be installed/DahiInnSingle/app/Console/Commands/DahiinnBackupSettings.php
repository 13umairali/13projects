<?php
// Dahiinn P11.S5 ID-0040 LOCKED R1

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

/** Shows or changes where backups go, and shows the install ID and the recovery key (sub-phase 11.4). */
class DahiinnBackupSettings extends Command
{
    protected $signature = 'Dahiinn:backup-settings
        {--dir= : the main backup folder}
        {--copy-dir= : a second folder that also gets every backup (USB stick, network folder, or a cloud-synced folder such as OneDrive)}
        {--clear-copy : stop making the second copy}
        {--keep= : how many days to keep (1 to 60, default 15)}
        {--show-key : also print the recovery key}';

    protected $description = 'Dahiinn 11.4: shows or changes the backup folders, the days kept, the install ID and the recovery key.';

    public function handle(BackupService $svc): int
    {
        if ($this->option('dir') !== null && $this->option('dir') !== '') {
            BackupService::setEnv('DAHIINN_BACKUP_DIR', rtrim((string) $this->option('dir'), '\\/'));
        }
        if ($this->option('copy-dir') !== null && $this->option('copy-dir') !== '') {
            BackupService::setEnv('DAHIINN_BACKUP_COPY_DIR', rtrim((string) $this->option('copy-dir'), '\\/'));
        }
        if ($this->option('clear-copy')) {
            BackupService::setEnv('DAHIINN_BACKUP_COPY_DIR', '');
        }
        if ($this->option('keep') !== null && $this->option('keep') !== '') {
            $k = (int) $this->option('keep');
            if ($k < 1 || $k > 60) {
                $this->error('Days kept must be from 1 to 60.');
                return self::FAILURE;
            }
            BackupService::setEnv('DAHIINN_BACKUP_KEEP', (string) $k);
        }
        $this->call('config:clear');
        $svc = app(BackupService::class);
        $this->line('Install ID     : ' . $svc->installId());
        $this->line('Backup folder  : ' . $svc->dir() . DIRECTORY_SEPARATOR . $svc->folderName());
        $this->line('Second copy    : ' . ($svc->copyDir() !== '' ? $svc->copyDir() . DIRECTORY_SEPARATOR . $svc->folderName() : '(none)'));
        $this->line('Days kept      : ' . $svc->keep());
        if ($this->option('show-key')) {
            $this->line('Recovery key   : ' . $svc->recoveryKey());
            $this->line('Write the recovery key on paper and keep it away from the computer. Without it a backup cannot be opened.');
        }
        return self::SUCCESS;
    }
}
