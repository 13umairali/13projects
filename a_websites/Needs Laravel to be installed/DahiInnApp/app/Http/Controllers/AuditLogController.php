<?php
// Dahiinn P1.S4 ID-0017 LOCKED R2

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\FormatService;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Activity Log: who did what and when, for the hotel or chain the person is working in. Read only.
 * The log itself is one tamper-evident chain across all hotels; each person sees only the rows of his own hotel account
 * and property reach. "Verify" re-computes the whole chain and says whether it is intact (it shows no rows of other hotels).
 */
class AuditLogController extends Controller
{
    private function filters(Request $r): array
    {
        return [
            'q' => mb_substr((string) $r->query('q', ''), 0, 80),
            'user' => mb_substr((string) $r->query('user', ''), 0, 80),
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('from', '')) === 1 ? (string) $r->query('from') : '',
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('to', '')) === 1 ? (string) $r->query('to') : '',
        ];
    }

    private function query(array $f)
    {
        $ctx = app(TenantContext::class);
        if ($ctx->accountId() === null) {
            abort(403, 'Open a hotel first: the activity log belongs to one hotel or chain.');
        }
        $ids = $ctx->scopedPropertyIds();
        $q = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.hotel_account_id', $ctx->accountId())
            ->where(function ($w) use ($ids) {
                $w->whereNull('a.property_id');
                if ($ids) {
                    $w->orWhereIn('a.property_id', $ids);
                }
            })
            ->select('a.id', 'a.created_at', 'a.action', 'a.subject_type', 'a.subject_id', 'a.details', 'a.ip_address', 'u.name as user_name', 'u.user_code');

        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $q->where(fn ($w) => $w->where('a.action', 'like', $like)->orWhere('a.subject_type', 'like', $like)->orWhere('a.subject_id', 'like', $like));
        }
        if ($f['user'] !== '') {
            $like = '%' . addcslashes($f['user'], '%_\\') . '%';
            $q->where(fn ($w) => $w->where('u.name', 'like', $like)->orWhere('u.user_code', 'like', $like));
        }
        if ($f['from'] !== '') {
            $q->where('a.created_at', '>=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $q->where('a.created_at', '<=', $f['to'] . ' 23:59:59');
        }
        return $q->orderByDesc('a.id');
    }

    private function line($r, FormatService $fmt): array
    {
        $d = (string) $r->details;
        return [
            $fmt->dateTime($r->created_at, Auth::user()),
            trim(($r->user_name ?? '-') . ($r->user_code ? ' (' . $r->user_code . ')' : '')),
            $r->action,
            trim(($r->subject_type ?? '') . ' ' . ($r->subject_id ?? '')),
            mb_substr($d === 'null' ? '' : $d, 0, 300),
        ];
    }

    public function index(Request $request, FormatService $fmt)
    {
        $f = $this->filters($request);
        $rows = $this->query($f)->paginate(30)->withQueryString();
        $perm = app(PermissionService::class);
        return view('activity.index', [
            'rows' => $rows, 'f' => $f, 'fmt' => $fmt,
            'can' => [
                'print' => $perm->can(Auth::user(), 'audit_log', 'print'),
                'export' => $perm->can(Auth::user(), 'audit_log', 'export'),
                'verify' => $perm->can(Auth::user(), 'audit_log', 'approve'),
            ],
        ]);
    }

    public function print(Request $request, FormatService $fmt, DocumentService $docs)
    {
        $rows = $this->query($this->filters($request))->limit(2000)->get();
        return view('engine.print', [
            'header' => $docs->header(Auth::user()), 'title' => 'Activity Log',
            'columns' => ['Time', 'Person', 'Action', 'Subject', 'Details'],
            'rows' => $rows->map(fn ($r) => $this->line($r, $fmt))->all(),
            'filters' => '', 'autoprint' => true, 'pdf' => false, 'notice' => '',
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
            fputcsv($out, ['Activity Log - issued ' . $h['issued']], ',', '"', '\\');
            fputcsv($out, [], ',', '"', '\\');
            fputcsv($out, ['Time', 'Person', 'Action', 'Subject', 'Details'], ',', '"', '\\');
            foreach ($rows as $r) {
                fputcsv($out, array_map([RecordController::class, 'safeCell'], $this->line($r, $fmt)), ',', '"', '\\');
            }
            fclose($out);
        }, 'activity-log-' . gmdate('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function verify(AuditService $audit)
    {
        [$ok, $n, $badId] = $audit->verifyChain();
        $audit->log($ok ? 'audit.verified' : 'audit.verify_failed', null, ['rows' => $n], app(TenantContext::class)->accountId(), app(TenantContext::class)->propertyId());
        if ($ok) {
            return back()->with('ok', 'The activity log is intact: ' . $n . ' entries were checked and none was changed.');
        }
        return back()->with('warn', 'The activity log chain is BROKEN at entry ' . $badId . ' (after checking ' . $n . '). Contact the platform owner.');
    }
}
