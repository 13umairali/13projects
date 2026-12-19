<?php
// Dahiinn P11.S1 ID-0035 LOCKED R2
// Dahiinn P11.S1 ID-0035 LOCKED R1 (checks that each camera address answers; prints no address, user name or password)

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class DahiinnCameraCheck extends Command
{
    protected $signature = 'Dahiinn:camera-check';
    protected $description = 'Checks that each switched-on camera address answers from this computer. Prints no secret.';

    private int $bad = 0;

    private function dahOk(string $m): void { $this->line('  [ OK ] ' . $m); }
    private function dahWarn(string $m): void { $this->line('  [WARN] ' . $m); }
    private function dahFail(string $m): void { $this->bad++; $this->line('  [FAIL] ' . $m); }

    public function handle(): int
    {
        $this->line('');
        $this->line('== Dahiinn camera check ==');
        try {
            $rows = DB::table('cameras')->where('enabled', 1)->orderBy('name')->get()->all();
        } catch (\Throwable $e) {
            $this->dahFail('The camera tables could not be read. Run the installer first.');
            return self::FAILURE;
        }
        if (!$rows) {
            $this->dahWarn('No camera is switched on yet. Open Security > Cameras (address /security/cameras) and add one.');
        }
        foreach ($rows as $c) {
            $label = '"' . $c->name . '"';
            try {
                $url = Crypt::decryptString((string) $c->url);
            } catch (\Throwable $e) {
                $this->dahFail($label . ': the saved address cannot be read. Enter it again on the Cameras page.');
                continue;
            }
            $host = (string) parse_url($url, PHP_URL_HOST);
            if (stripos($url, 'http://') === 0) {
                $this->dahWarn($label . ': the address is http (not https). Use https or keep the cameras on the hotel network only.');
            }
            try {
                $r = Http::timeout(6)->withoutRedirecting()->get($url);
                if ($r->status() < 400) {
                    $this->dahOk($label . ' (' . $host . ') answered with status ' . $r->status() . '.');
                } elseif (in_array($r->status(), [401, 403], true)) {
                    $this->dahWarn($label . ' (' . $host . ') asked for a password (status ' . $r->status() . '). Put the user name and password in the address, or check them.');
                } else {
                    $this->dahFail($label . ' (' . $host . ') answered with status ' . $r->status() . '.');
                }
            } catch (\Throwable $e) {
                $this->dahFail($label . ' (' . $host . ') could not be reached from this computer. Your staff browsers may still reach it.');
            }
            if (empty($c->token_hash)) {
                $this->dahWarn($label . ' has no event token yet, so it cannot report events.');
            }
        }
        $this->line('');
        $this->line($this->bad === 0 ? 'No problems found.' : $this->bad . ' problem(s) found.');
        return $this->bad === 0 ? self::SUCCESS : self::FAILURE;
    }
}
