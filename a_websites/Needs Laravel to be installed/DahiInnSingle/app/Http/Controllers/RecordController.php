<?php
// Dahiinn P8.S6 ID-0008 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Services\SensitiveLog;
use App\Support\FormSpec;
use App\Support\PrintPeriod;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * One controller for every register built on the form engine: list (search, sort, pages, select all), form, delete and restore,
 * print, PDF, Excel / CSV, import. The register decides the fields; the permission screen of the register decides who may do what.
 */
class RecordController extends Controller
{
    private const EXPORT_LIMIT = 5000;

    public function __construct(private RecordService $svc, private DocumentService $docs, private AuditService $audit)
    {
    }

    /* ----------------------------- helpers ----------------------------- */

    private function reg(string $key): array
    {
        if (!Registers::has($key) || !empty(Registers::all()[$key]['internal'])) {
            abort(404);
        }
        $reg = Registers::get($key);
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, $reg['module'], $reg['module'] . '.' . $reg['feature']) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        return $reg;
    }

    private function gate(array $reg, string $action): void
    {
        if (!app(PermissionService::class)->can(Auth::user(), $reg['screen'], $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function can(array $reg, string $action): bool
    {
        return app(PermissionService::class)->can(Auth::user(), $reg['screen'], $action);
    }

    private function filters(Request $r): array
    {
        return [
            'q' => mb_substr((string) $r->query('q', ''), 0, 100),
            'sort' => (string) $r->query('sort', 'title'),
            'dir' => $r->query('dir') === 'desc' ? 'desc' : 'asc',
            'trash' => $r->query('trash') ? 1 : 0,
            'per' => in_array((int) $r->query('per', 25), [25, 50, 100], true) ? (int) $r->query('per', 25) : 25,
        ];
    }

    private function listColumns(array $reg): array
    {
        return array_values(array_filter($reg['parsed'], fn ($f) => $f['list']));
    }

    /** The records a print or export covers: the ticked rows (ids=a,b,c) or everything the search shows. */
    private function selection(array $reg, Request $r)
    {
        $q = $this->svc->query($reg, $this->filters($r));
        $ids = array_filter(explode(',', (string) $r->query('ids', '')), fn ($x) => preg_match('/^[0-9a-fA-F\-]{36}$/', $x) === 1);
        if ($ids) {
            $q->whereIn('id', $ids);
        }
        $range = $this->printRange($reg, $r);
        if ($range) {
            $df = $this->dateField($reg);
            if ($df !== null) {
                $q->where('data->' . $df, '>=', $range[0])->where('data->' . $df, '<=', $range[1]);
            } else {
                $q->whereDate('created_at', '>=', $range[0])->whereDate('created_at', '<=', $range[1]);
            }
        }
        return $q->limit(self::EXPORT_LIMIT)->get();
    }

    /** The first date field of a list: the period of a print is applied to it (or to the day the entry was added when the list has none). */
    private function dateField(array $reg): ?string
    {
        foreach ($reg['parsed'] as $f) {
            if ($f['type'] === 'date' && empty($f['sensitive'])) {
                return $f['name'];
            }
        }
        return null;
    }

    /** [from, to] of the period chosen in the print window, or null for all dates. */
    private function printRange(array $reg, Request $r): ?array
    {
        $period = (string) $r->query('period', 'all');
        if ($period === 'all') {
            return null;
        }
        return PrintPeriod::resolve($period, app(\App\Services\FrontDeskService::class)->today(Auth::user()), (string) $r->query('from', ''), (string) $r->query('to', ''));
    }

    private function back(array $reg)
    {
        return redirect(Registers::url($reg['key']));
    }

    /* ----------------------------- list ----------------------------- */

    public function index(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'view');
        $f = $this->filters($request);
        $page = $this->svc->query($reg, $f)->paginate($f['per'])->withQueryString();

        $cols = $this->listColumns($reg);
        $names = array_column($cols, 'name');
        $log = [];
        $rows = [];
        foreach ($page as $rec) {
            $rows[] = ['rec' => $rec, 'v' => $this->svc->present($reg, $rec, Auth::user(), 'view', $log, $names)];
        }
        SensitiveLog::flush($log);

        return view('engine.index', [
            'reg' => $reg, 'cols' => $cols, 'rows' => $rows, 'page' => $page, 'f' => $f,
            'can' => [
                'add' => $this->can($reg, 'add'), 'edit' => $this->can($reg, 'edit'), 'delete' => $this->can($reg, 'delete'),
                'print' => $this->can($reg, 'print'), 'export' => $this->can($reg, 'export'), 'import' => $this->can($reg, 'import'),
            ],
            'needsApproval' => $reg['delete_approval'] && !app(PermissionService::class)->can(Auth::user(), 'approvals', 'approve'),
        ]);
    }

    /* ----------------------------- form ----------------------------- */

    public function create(string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'add');
        // ?f[field]=value fills the new form (used by links such as "Make a reservation" on the waiting list)
        $prefill = [];
        foreach ((array) request()->query('f', []) as $n => $v) {
            foreach ($reg['parsed'] as $f) {
                if ($f['name'] === $n && !$f['sensitive'] && $f['type'] !== 'file' && empty($f['hidden']) && is_scalar($v)) {
                    $prefill[$n] = mb_substr((string) $v, 0, 190);
                }
            }
        }
        return view('engine.form', ['reg' => $reg, 'rec' => null, 'values' => $prefill, 'currency' => $this->svc->currency(), 'canReveal' => RecordService::canReveal(Auth::user())]);
    }

    public function store(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'add');
        $clean = $this->svc->validate($reg, $request->all(), true);
        $rec = $this->svc->save($reg, null, $clean, Auth::user(), $request->allFiles());
        return $this->back($reg)->with('ok', ucfirst($reg['singular']) . ' "' . $rec->title . '" was saved.');
    }

    public function show(string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'view');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        $log = [];
        $values = $this->svc->present($reg, $rec, Auth::user(), 'view', $log);
        SensitiveLog::flush($log);
        return view('engine.show', ['reg' => $reg, 'rec' => $rec, 'values' => $values, 'can' => ['edit' => $this->can($reg, 'edit'), 'print' => $this->can($reg, 'print'), 'add' => $this->can($reg, 'add'), 'approve' => $this->can($reg, 'approve')]]);
    }

    public function edit(string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'edit');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        $log = [];
        $values = $this->svc->formValues($reg, $rec, Auth::user(), $log);
        SensitiveLog::flush($log);
        $masked = [];
        if (!RecordService::canReveal(Auth::user())) {
            $dummy = [];
            $shown = $this->svc->present($reg, $rec, Auth::user(), 'view', $dummy);
            foreach ($reg['parsed'] as $f) {
                if ($f['sensitive']) {
                    $masked[$f['name']] = $shown[$f['name']] ?? '';
                }
            }
        }
        return view('engine.form', ['reg' => $reg, 'rec' => $rec, 'values' => $values, 'masked' => $masked, 'currency' => $this->svc->currency(), 'canReveal' => RecordService::canReveal(Auth::user())]);
    }

    public function update(Request $request, string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'edit');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        $clean = $this->svc->validate($reg, $request->all(), false, $rec);
        $rec = $this->svc->save($reg, $rec, $clean, Auth::user(), $request->allFiles());
        return $this->back($reg)->with('ok', ucfirst($reg['singular']) . ' "' . $rec->title . '" was updated.');
    }

    /* ----------------------------- delete / restore ----------------------------- */

    /** Deletes the record, or sends a delete request when the register needs approval and the person cannot approve. Returns 'deleted' or 'requested'. */
    private function removeOrRequest(array $reg, Record $rec): string
    {
        $needs = $reg['delete_approval'] && !app(PermissionService::class)->can(Auth::user(), 'approvals', 'approve');
        if ($needs) {
            app(ApprovalService::class)->request('record.delete', 'Delete ' . $reg['singular'] . ' "' . $rec->title . '"', $rec,
                ['register' => $reg['key']], Auth::user(), $rec->property_id);
            return 'requested';
        }
        $this->svc->delete($reg, $rec);
        return 'deleted';
    }

    public function destroy(string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'delete');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        if (($block = $this->svc->deleteBlock($reg, $rec)) !== null) {
            return $this->back($reg)->with('warn', $block);
        }
        $r = $this->removeOrRequest($reg, $rec);
        return $this->back($reg)->with('ok', $r === 'deleted' ? 'Deleted. It can be restored from the trash view.' : 'A delete request was sent for approval. Nothing was deleted yet.');
    }

    public function bulkDelete(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'delete');
        $q = Record::query()->where('register', $reg['key']);
        if ($request->input('all_matching')) {
            $q = $this->svc->query($reg, ['q' => (string) $request->input('q', ''), 'trash' => 0]);
        } else {
            $ids = array_filter((array) $request->input('ids', []), fn ($x) => preg_match('/^[0-9a-fA-F\-]{36}$/', (string) $x) === 1);
            if (!$ids) {
                return $this->back($reg)->with('warn', 'Tick at least one row first.');
            }
            $q->whereIn('id', $ids);
        }
        $deleted = 0;
        $requested = 0;
        $blocked = [];
        foreach ($q->limit(self::EXPORT_LIMIT)->get() as $rec) {
            if (($block = $this->svc->deleteBlock($reg, $rec)) !== null) {
                $blocked[] = $block;
                continue;
            }
            $this->removeOrRequest($reg, $rec) === 'deleted' ? $deleted++ : $requested++;
        }
        $msg = [];
        if ($deleted) {
            $msg[] = $deleted . ' deleted (they can be restored from the trash view)';
        }
        if ($requested) {
            $msg[] = $requested . ' sent for approval';
        }
        if ($blocked) {
            $msg[] = count($blocked) . ' kept because other records still use them (first: ' . $blocked[0] . ')';
        }
        return $this->back($reg)->with('ok', $msg ? implode(', ', $msg) . '.' : 'Nothing matched.');
    }

    public function restore(string $register, string $id)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'delete');
        $rec = Record::query()->onlyTrashed()->where('register', $reg['key'])->findOrFail($id);
        $this->svc->restore($reg, $rec);
        return redirect(Registers::url($reg['key']))->with('ok', 'Restored.');
    }

    /* ----------------------------- print, PDF, Excel / CSV ----------------------------- */

    private function documentData(array $reg, Request $r, string $action, bool $allFields): array
    {
        $user = Auth::user();
        $fields = array_values(array_filter($reg['parsed'], fn ($f) => $f['type'] !== 'file' && ($allFields || $f['list'])));
        $names = array_column($fields, 'name');
        $log = [];
        $rows = [];
        $records = $this->selection($reg, $r);
        foreach ($records as $rec) {
            $v = $this->svc->present($reg, $rec, $user, $action, $log, $names);
            $rows[] = array_map(fn ($n) => $v[$n] ?? '', $names);
        }
        SensitiveLog::flush($log);
        $this->audit->log('record.' . ($action === 'print' ? 'printed' : 'exported'), null,
            ['register' => $reg['key'], 'rows' => count($rows)], app(TenantContext::class)->accountId(), app(TenantContext::class)->propertyId());
        $content = PrintPeriod::content((string) $r->query('content', 'list'));
        $range = $this->printRange($reg, $r);
        $period = (string) $r->query('period', 'all');
        $dateName = $this->dateField($reg);
        $dateLabel = '';
        foreach ($reg['parsed'] as $f) {
            if ($dateName !== null && $f['name'] === $dateName) {
                $dateLabel = $f['label'];
            }
        }
        $charts = null;
        if ($action === 'print' && $content !== 'list') {
            try {
                $charts = app(\App\Services\ModuleChartService::class)->forRegister($user, $reg, $range);
            } catch (\Throwable $e) {
                $charts = null;   // the list still prints
            }
        }
        return [
            'header' => $this->docs->header($user),
            'title' => $reg['label'],
            'columns' => array_column($fields, 'label'),
            'rows' => $rows,
            'filters' => (string) $r->query('q', ''),
            'content' => $content,
            'periodText' => PrintPeriod::label($range, $period) . ($range && $dateLabel !== '' ? ' (by ' . strtolower($dateLabel) . ')' : ($range ? ' (by date added)' : '')),
            'charts' => $charts,
            'orient' => $r->query('orient') === 'landscape' ? 'landscape' : 'portrait',
            'chartConfig' => app(\App\Services\ChartService::class)->config(),
        ];
    }

    public function print(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'print');
        $d = $this->documentData($reg, $request, 'print', false);
        return view('engine.print', $d + ['autoprint' => true, 'pdf' => false, 'notice' => (string) $request->query('notice', '')]);
    }

    public function pdf(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'print');
        if (!class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            // No PDF package here: the print page opens and the browser's "Save as PDF" does the same job.
            return redirect()->route('records.print', ['register' => $reg['key'], 'q' => $request->query('q'), 'ids' => $request->query('ids'), 'content' => $request->query('content'), 'period' => $request->query('period'), 'from' => $request->query('from'), 'to' => $request->query('to'), 'orient' => $request->query('orient'), 'notice' => 'The PDF package is not installed on this computer. Choose "Save as PDF" in the print window instead.']);
        }
        $d = $this->documentData($reg, $request, 'print', false);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('engine.print', $d + ['autoprint' => false, 'pdf' => true, 'notice' => ''])->setPaper('a4', $d['orient']);
        return $pdf->download(str_replace('_', '-', $reg['key']) . '-' . gmdate('Ymd-His') . '.pdf');
    }

    /** A cell that starts with = + - or @ would be run as a formula by Excel: a leading apostrophe makes it plain text. */
    public static function safeCell($v): string
    {
        $s = (string) $v;
        return ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) && !is_numeric($s)) ? "'" . $s : $s;
    }

    public function export(Request $request, string $register, string $format)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'export');
        $d = $this->documentData($reg, $request, 'export', true);
        $h = $d['header'];
        $top = [[$h['name']], [$h['property'] . ($h['address'] !== '' ? ' - ' . $h['address'] : '')], [$reg['label'] . ' - issued ' . $h['issued']], []];
        $name = str_replace('_', '-', $reg['key']) . '-' . gmdate('Ymd-His');

        if ($format === 'xlsx' && class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $book->getActiveSheet();
            $line = 1;
            foreach (array_merge($top, [$d['columns']], $d['rows']) as $row) {
                $col = 1;
                foreach ($row as $cell) {
                    $sheet->setCellValueExplicit([$col++, $line], self::safeCell($cell), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $line++;
            }
            return response()->streamDownload(function () use ($book) {
                (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
            }, $name . '.xlsx');
        }

        return response()->streamDownload(function () use ($top, $d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");                    // so Excel reads accents correctly
            foreach (array_merge($top, [$d['columns']], $d['rows']) as $row) {
                fputcsv($out, array_map([self::class, 'safeCell'], $row), ',', '"', '\\');
            }
            fclose($out);
        }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ----------------------------- import ----------------------------- */

    public function importForm(string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'import');
        return view('engine.import', ['reg' => $reg, 'result' => null]);
    }

    public function importTemplate(string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'import');
        $labels = FormSpec::labels($reg['parsed']);
        return response()->streamDownload(function () use ($labels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $labels, ',', '"', '\\');
            fclose($out);
        }, str_replace('_', '-', $reg['key']) . '-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importStore(Request $request, string $register)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'import');
        $request->validate(['file' => ['required', 'file', 'max:5120']]);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            return back()->withErrors(['file' => 'Upload a CSV or Excel file.']);
        }
        try {
            $rows = $this->svc->readUpload($file);
            [$created, $errors] = $this->svc->import($reg, $rows, Auth::user());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        return view('engine.import', ['reg' => $reg, 'result' => ['created' => $created, 'errors' => $errors, 'total' => count($rows)]]);
    }

    /* ----------------------------- files ----------------------------- */

    public function file(string $register, string $id, string $field)
    {
        $reg = $this->reg($register);
        $this->gate($reg, 'view');
        $rec = Record::query()->where('register', $reg['key'])->findOrFail($id);
        $isFile = array_filter($reg['parsed'], fn ($f) => $f['name'] === $field && $f['type'] === 'file');
        $info = $rec->data['_files'][$field] ?? null;
        if (!$isFile || !$info || !Storage::exists($info['path'])) {
            abort(404);
        }
        return Storage::download($info['path'], $info['name']);
    }
}
