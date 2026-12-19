<?php
// Dahiinn P1.S4 ID-0021 LOCKED R2

namespace App\Http\Controllers;

use App\Services\DocumentService;
use App\Services\FormatService;
use App\Services\PermissionService;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Sensitive-access log: who looked at, printed or exported which sensitive field, and when. Values are never stored here. */
class SensitiveLogController extends Controller
{
    private function filters(Request $r): array
    {
        return [
            'register' => Registers::has((string) $r->query('register', '')) ? (string) $r->query('register') : '',
            'user' => mb_substr((string) $r->query('user', ''), 0, 80),
            'action' => in_array($r->query('action'), ['view', 'reveal', 'print', 'export'], true) ? (string) $r->query('action') : '',
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('from', '')) === 1 ? (string) $r->query('from') : '',
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('to', '')) === 1 ? (string) $r->query('to') : '',
        ];
    }

    private function query(array $f)
    {
        $ctx = app(TenantContext::class);
        if ($ctx->accountId() === null) {
            abort(403, 'Open a hotel first: this log belongs to one hotel or chain.');
        }
        $ids = $ctx->scopedPropertyIds();
        $q = DB::table('sensitive_access_logs as s')->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->where('s.hotel_account_id', $ctx->accountId())
            ->where(function ($w) use ($ids) {
                $w->whereNull('s.property_id');
                if ($ids) {
                    $w->orWhereIn('s.property_id', $ids);
                }
            })
            ->select('s.created_at', 's.register', 's.record_id', 's.field', 's.action', 's.ip_address', 'u.name as user_name', 'u.user_code');
        if ($f['register'] !== '') {
            $q->where('s.register', $f['register']);
        }
        if ($f['action'] !== '') {
            $q->where('s.action', $f['action']);
        }
        if ($f['user'] !== '') {
            $like = '%' . addcslashes($f['user'], '%_\\') . '%';
            $q->where(fn ($w) => $w->where('u.name', 'like', $like)->orWhere('u.user_code', 'like', $like));
        }
        if ($f['from'] !== '') {
            $q->where('s.created_at', '>=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $q->where('s.created_at', '<=', $f['to'] . ' 23:59:59');
        }
        return $q->orderByDesc('s.created_at')->orderByDesc('s.id');
    }

    public function index(Request $request, FormatService $fmt)
    {
        $f = $this->filters($request);
        return view('sensitive.index', [
            'rows' => $this->query($f)->paginate(30)->withQueryString(), 'f' => $f, 'fmt' => $fmt,
            'registers' => array_map(fn ($r) => $r['label'], Registers::all()),
            'canExport' => app(PermissionService::class)->can(Auth::user(), 'sensitive_log', 'export'),
        ]);
    }

    public function export(Request $request, FormatService $fmt, DocumentService $docs)
    {
        $rows = $this->query($this->filters($request))->limit(5000)->get();
        $h = $docs->header(Auth::user());
        return response()->streamDownload(function () use ($rows, $fmt, $h) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [$h['name']], ',', '"', '\\');
            fputcsv($out, [$h['property'] . ($h['address'] !== '' ? ' - ' . $h['address'] : '')], ',', '"', '\\');
            fputcsv($out, ['Sensitive-access log - issued ' . $h['issued']], ',', '"', '\\');
            fputcsv($out, [], ',', '"', '\\');
            fputcsv($out, ['Time', 'Person', 'Register', 'Record', 'Field', 'Action', 'IP address'], ',', '"', '\\');
            foreach ($rows as $r) {
                fputcsv($out, array_map([RecordController::class, 'safeCell'], [$fmt->dateTime($r->created_at, Auth::user()), trim(($r->user_name ?? '-') . ' ' . ($r->user_code ? '(' . $r->user_code . ')' : '')), $r->register, $r->record_id, $r->field, $r->action, $r->ip_address]), ',', '"', '\\');
            }
            fclose($out);
        }, 'sensitive-access-' . gmdate('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
