<?php
// Dahiinn P11.S1 ID-0026 LOCKED R2
// Dahiinn P11.S1 ID-0056 LOCKED R1 (closes finished days and removes old selfies; run it every night)

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AttendanceService;
use App\Services\RecordService;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AttendanceClose extends Command
{
    protected $signature = 'Dahiinn:attendance-close {--days=3 : How many finished days back to close}';
    protected $description = 'Records absent / leave / day off for finished days and deletes selfie photos older than each property keeps them';

    public function handle(AttendanceService $svc): int
    {
        $days = max(1, min(14, (int) $this->option('days')));
        $closed = 0;
        foreach (DB::table('attendance_devices')->whereNull('revoked_at')->whereNotNull('token_hash')->select('property_id', 'issued_by')->orderByDesc('paired_at')->get()->unique('property_id') as $row) {
            $u = User::query()->find((string) $row->issued_by);
            if (!$u || (string) $u->status !== 'active') {
                $this->dahNote('Property ' . $row->property_id . ': the linking HR login is not active, skipped.');
                continue;
            }
            app(TenantContext::class)->initForUser($u, null, (string) $row->property_id);
            app(RecordService::class)->flushCache();
            $p = $svc->property((string) $row->property_id);
            if (!$p || !$svc->settings((string) $row->property_id)['enabled']) {
                continue;
            }
            [$today, , $now] = $svc->now($p);
            for ($i = 1; $i <= $days; $i++) {
                $r = $svc->closeDay($u, (string) $row->property_id, $now->modify('-' . $i . ' day')->format('Y-m-d'));
                if ($r['ok']) {
                    $closed += $r['absent'] + $r['leave'] + $r['off'];
                }
            }
        }
        $gone = $svc->purge();
        $this->info('Closed: ' . $closed . ' record(s). Old selfie photos removed: ' . $gone . '.');
        return self::SUCCESS;
    }

    private function dahNote(string $m): void
    {
        $this->line($m);
    }
}
