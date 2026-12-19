<?php
// Dahiinn P8.S10 ID-0008 LOCKED R2

namespace App\Console\Commands;

use App\Services\DemoCloneService;
use Illuminate\Console\Command;

class DahiinnDemoPurge extends Command
{
    protected $signature = 'Dahiinn:demo-purge {--all : Remove every private copy of the demo hotel, finished or not}';

    protected $description = 'Dahiinn: removes private copies of the demo hotel whose 24 hours are over (or all of them with --all). The demo hotel itself is never touched.';

    public function handle(DemoCloneService $svc): int
    {
        if ($this->option('all')) {
            $n = $svc->purgeAll();
        } else {
            $n = 0;
            while (($k = $svc->purgeExpired(20)) > 0) {
                $n += $k;
            }
        }
        $this->info($n . ' private demo cop' . ($n === 1 ? 'y' : 'ies') . ' removed.');
        return self::SUCCESS;
    }
}
