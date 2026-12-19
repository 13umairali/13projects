<?php
// Dahiinn P8.S14 ID-0005 LOCKED R1

namespace App\Http\Controllers;

use App\Services\ChainCsvService;
use App\Services\RecordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** One CSV for all properties: export with a Property column, import that puts every line in its property. */
class ChainCsvController extends Controller
{
    public function index(ChainCsvService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        return view('chaincsv.index', [
            'props' => $svc->myProperties($u),
            'exportable' => array_map(fn ($r) => $r['label'], $svc->registers($u, 'export')),
            'importable' => array_map(fn ($r) => $r['label'], $svc->registers($u, 'import')),
            'result' => session('chaincsv_result'),
        ]);
    }

    private function reg(ChainCsvService $svc, string $action, string $key): array
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        $all = $svc->registers($u, $action);
        abort_unless(isset($all[$key]), 404);
        return $all[$key];
    }

    public function export(Request $r, ChainCsvService $svc)
    {
        $reg = $this->reg($svc, 'export', (string) $r->query('register', ''));
        $asked = array_values(array_filter((array) $r->query('p', []), 'is_string'));
        [$cols, $rows] = $svc->export(Auth::user(), $reg, $asked);
        $name = 'all-properties-' . str_replace('_', '-', $reg['key']) . '-' . gmdate('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($cols, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach (array_merge([$cols], $rows) as $row) {
                fputcsv($out, array_map([RecordController::class, 'safeCell'], $row), ',', '"', '\\');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(Request $r, ChainCsvService $svc)
    {
        $reg = $this->reg($svc, 'import', (string) $r->query('register', ''));
        $cols = $svc->template($reg);
        return response()->streamDownload(function () use ($cols) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $cols, ',', '"', '\\');
            fclose($out);
        }, 'all-properties-' . str_replace('_', '-', $reg['key']) . '-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $r, ChainCsvService $svc, RecordService $records)
    {
        $d = $r->validate(['register' => ['required', 'string', 'max:60'], 'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt']]);
        $reg = $this->reg($svc, 'import', $d['register']);
        try {
            $rows = $records->readUpload($r->file('file'));
            [$created, $errors, $per] = $svc->import(Auth::user(), $reg, $rows);
        } catch (\RuntimeException $e) {
            return redirect()->route('chaincsv')->with('warn', $e->getMessage());
        }
        return redirect()->route('chaincsv')->with('chaincsv_result', ['register' => $reg['label'], 'created' => $created, 'errors' => array_slice($errors, 0, 100), 'more' => max(0, count($errors) - 100), 'per' => $per]);
    }
}
