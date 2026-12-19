<?php
// Dahiinn P11.S1 ID-0034 LOCKED R2

namespace App\Console\Commands;

use App\Services\LicenseService;
use App\Support\Edition;
use Illuminate\Console\Command;

/** Shows the licence of this copy, or applies a renewal text (sub-phase 11.1). */
class DahiinnLicenseCmd extends Command
{
    protected $signature = 'Dahiinn:license {--apply= : a renewal text from the vendor}';

    protected $description = 'Dahiinn 11.1: shows the licence of this own-use copy (days left, install code) or applies a renewal text.';

    public function handle(LicenseService $svc): int
    {
        if ($this->option('apply')) {
            [$ok, $msg] = $svc->apply((string) $this->option('apply'));
            $ok ? $this->info($msg) : $this->error($msg);
            return $ok ? self::SUCCESS : self::FAILURE;
        }
        $st = $svc->status();
        $this->line('Edition      : ' . Edition::mode());
        $this->line('State        : ' . $st['state']);
        $this->line('Days left    : ' . $st['days_left']);
        $this->line('Valid until  : ' . substr($st['valid_until'], 0, 10));
        $this->line('Install code : ' . $st['install_id']);
        return self::SUCCESS;
    }
}
