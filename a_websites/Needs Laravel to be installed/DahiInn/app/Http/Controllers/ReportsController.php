<?php
// Dahiinn P7.S4 ID-0005 LOCKED R2

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use App\Services\ReportsService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Pages of Reports & Analytics (sub-phase 7.4): every report as a page and as a CSV file, and the Export Centre. */
class ReportsController extends Controller
{
    public function __construct(private ReportsService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'reports', 'reports.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_reports', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    /** The date boxes a report uses, from the address (blank = the report's own default). */
    private function params(Request $r, string $report): array
    {
        $p = [];
        foreach (ReportsService::REPORTS[$report][2] as $k) {
            $v = trim((string) $r->query($k, ''));
            if ($v !== '') {
                $p[$k] = $v;
            }
        }
        return $p;
    }

    private function load(Request $r, string $report): array
    {
        $p = $this->params($r, $report);
        try {
            return [$this->svc->run($report, $p), null, $p];
        } catch (\InvalidArgumentException $e) {
            return [null, $e->getMessage(), $p];
        }
    }

    public function show(Request $r, string $report)
    {
        abort_unless(isset(ReportsService::REPORTS[$report]), 404);
        $this->gate(ReportsService::REPORTS[$report][1], 'view');
        [$rep, $error, $p] = $this->load($r, $report);
        $today = now()->utc()->format('Y-m-d');
        return view('reports.show', ['report' => $report, 'label' => ReportsService::REPORTS[$report][0], 'rep' => $rep, 'error' => $error, 'uses' => ReportsService::REPORTS[$report][2],
            'p' => $p + ['from' => now()->utc()->modify('-29 days')->format('Y-m-d'), 'to' => $today, 'day' => $today, 'asof' => $today], 'cur' => app(\App\Services\RecordService::class)->currency()]);
    }

    public function csv(Request $r, string $report)
    {
        abort_unless(isset(ReportsService::REPORTS[$report]), 404);
        $this->gate('export_centre', 'view');
        [$rep, $error] = $this->load($r, $report);
        if ($rep === null) {
            return redirect()->route('reports.export')->with('warn', $error);
        }
        $rows = $this->svc->csvRows($rep);
        app(AuditService::class)->log('report.exported', null, ['report' => $report, 'rows' => count($rows)], app(TenantContext::class)->accountId(), app(TenantContext::class)->propertyId());
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, array_map([RecordController::class, 'safeCell'], $row), ',', '"', '\\');
            }
            fclose($out);
        }, 'dahiinn_' . $report . '_' . now()->utc()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(Request $r)
    {
        $this->gate('export_centre', 'view');
        $today = app(FrontDeskService::class)->today(Auth::user());
        return view('reports.export', ['list' => ReportsService::REPORTS, 'from' => (string) $r->query('from', now()->utc()->modify('-29 days')->format('Y-m-d')), 'to' => (string) $r->query('to', $today), 'day' => $today]);
    }
}
