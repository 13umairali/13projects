<?php
// Dahiinn P11.S5 ID-0041 LOCKED R1

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

/** Puts a saved day back (sub-phase 11.4). Run on a fresh install of the same app, on this or another computer. */
class DahiinnRestore extends Command
{
    protected $signature = 'Dahiinn:restore
        {--from= : the dated backup folder, or the folder that holds the dated folders}
        {--key= : the recovery key}
        {--yes : do not ask for confirmation}';

    protected $description = 'Dahiinn 11.4: replaces ALL data of this app with a saved backup day.';

    public function handle(BackupService $svc): int
    {
        $from = (string) ($this->option('from') ?: $this->ask('Backup folder (the folder named with the date, or the folder that holds them)'));
        $found = BackupService::findBackups(trim($from, " \t\"'"));
        if (!$found) {
            $this->error('No backup was found in that folder.');
            return self::FAILURE;
        }
        $folder = $found[count($found) - 1];
        if (count($found) > 1) {
            $names = array_map(fn ($d) => basename(dirname($d)) . '  ' . basename($d), $found);
            $pick = $this->choice('Which day do you want back?', $names, count($names) - 1);
            $folder = $found[array_search($pick, $names, true)];
        }
        $key = (string) ($this->option('key') ?: $this->secret('Recovery key'));
        $this->line('Backup: ' . $folder);
        if (!$this->option('yes') && !$this->confirm('This REPLACES everything in this app with that day. Continue?', false)) {
            $this->line('Nothing was changed.');
            return self::SUCCESS;
        }
        $r = $svc->restore($folder, $key);
        $this->line($r['message']);
        return $r['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
