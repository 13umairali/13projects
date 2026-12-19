<?php
// Dahiinn P8.S5 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Services\ChartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/** Chart pages (sub-phase 8.4): the overview dashboard, the Chart Gallery, and the JSON the charts draw from. */
class ChartsController extends Controller
{
    public function __construct(private ChartService $svc)
    {
    }

    /** Server-side block: charts off in Settings, no workspace, or no permission = no page and no numbers. */
    private function gate(): void
    {
        $why = $this->svc->denial(Auth::user());
        if ($why !== null) {
            abort(403, $why);
        }
    }

    /** Charts & Power BI: the separate section that leads to every chart page. */
    public function hub()
    {
        $u = Auth::user();
        $why = $this->svc->hubDenial($u);
        if ($why !== null) {
            abort(403, $why);
        }
        $mods = [];
        $m = app(\App\Services\ModuleChartService::class);
        foreach (\App\Support\Modules::all() as $key => $meta) {
            if ($m->possible($u, $key)) {
                $mods[] = ['label' => \App\Support\T::module($key), 'url' => route('module.show', ['module' => $key])];
            }
        }
        usort($mods, fn ($a, $b) => strcasecmp($a['label'], $b['label']));
        return view('charts.hub', ['mods' => $mods, 'reports' => $this->svc->denial($u) === null]);
    }

    public function overview()
    {
        $this->gate();
        return view('charts.overview', [
            'tables' => $this->svc->todayTables(Auth::user()),
            'config' => $this->svc->config(),
            'palettes' => ChartService::PALETTES,
        ]);
    }

    public function gallery()
    {
        $this->gate();
        return view('charts.gallery', ['config' => $this->svc->config(), 'palettes' => ChartService::PALETTES]);
    }

    public function data(string $id): JsonResponse
    {
        if (str_starts_with($id, 'module-')) {
            // a section's band follows that section's own permission, not Reports
            $why = $this->svc->hubDenial(Auth::user());
            if ($why !== null) {
                abort(403, $why);
            }
        } else {
            $this->gate();
        }
        $out = $this->svc->dashboard(Auth::user(), $id);
        if ($out === null) {
            return response()->json(['error' => 'Unknown dashboard.'], 404);
        }
        return response()->json($out)->header('Cache-Control', 'no-store');
    }
}
