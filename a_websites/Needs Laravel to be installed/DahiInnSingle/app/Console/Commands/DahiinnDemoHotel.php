<?php
// Dahiinn P8.S3 ID-0009 LOCKED R2

namespace App\Console\Commands;

use App\Services\DemoHotelData;
use App\Services\DemoHotelService;
use Illuminate\Console\Command;

class DahiinnDemoHotel extends Command
{
    protected $signature = 'Dahiinn:demo-hotel {--rebuild : Remove the old records of the demo hotel and build everything again} {--extras : Only add stock, purchasing, maintenance, housekeeping tasks, payroll and registration cards to the demo hotel that already exists}';

    protected $description = 'Dahiinn: builds "Meridian Grand Hotel" (USD, English): room qualities and rents, guests from many countries, meals, bar, payments, banquet functions, staff, logins, stock and purchasing, maintenance, housekeeping tasks, payroll and registration cards.';

    public function handle(DemoHotelService $svc): int
    {
        $this->line('');
        $this->info('Dahiinn demo hotel: Meridian Grand Hotel (all money in USD, language English)');
        $this->line('This can take a few minutes. Please wait.');
        $this->line('');
        $started = microtime(true);
        $say = fn (string $m) => $this->line($m);
        $ok = $this->option('extras') ? $svc->extrasOnly($say) : $svc->run((bool) $this->option('rebuild'), $say);
        if (!$ok) {
            return self::FAILURE;
        }
        $this->line('');
        $this->info('What is in the hotel now:');
        try {
            foreach ($svc->verify() as [$k, $v]) {
                $this->line(sprintf('  %-40s %s', $k, $v));
            }
        } catch (\Throwable $e) {
            $this->warn('  (the summary could not be counted: ' . $e->getMessage() . ')');
        }
        $this->line('');
        if ($svc->problems) {
            $this->warn(count($svc->problems) . ' problem(s) (the rest was built):');
            foreach (array_slice($svc->problems, 0, 25) as $p) {
                $this->line('  - ' . $p);
            }
            $this->line('Copy the lines above and send them to me with the word "demo".');
        } else {
            $this->info('No problems.');
        }
        $this->line('');
        if (!$svc->logins) {
            $svc->logins = array_map(fn ($u) => [DemoHotelData::PREFIX . $u[0], $u[1], \App\Support\Roles::label($u[2]) . ' (' . $u[3] . ')'], DemoHotelData::USERS);
        }
        $this->info('Logins (the same password for every one: ' . DemoHotelData::PASSWORD . ')');
        foreach ($svc->logins as [$code, $name, $role]) {
            $this->line(sprintf('  %-14s %-24s %s', $code, $name, $role));
        }
        $this->line('');
        $this->line('Sign in as mer.owner to see the whole hotel. Time taken: ' . round(microtime(true) - $started) . ' seconds.');
        return self::SUCCESS;
    }
}
