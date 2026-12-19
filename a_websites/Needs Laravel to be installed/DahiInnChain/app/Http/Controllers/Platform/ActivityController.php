<?php
// Dahiinn P1.S1 ID-0051 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Platform-wide activity (audit log) and the hash-chain check. */
class ActivityController extends PlatformController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $query = DB::table('audit_logs as l')
            ->leftJoin('hotel_accounts as a', 'a.id', '=', 'l.hotel_account_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->select('l.created_at', 'l.action', 'l.subject_type', 'l.subject_id', 'l.details', 'l.ip_address',
                'a.name as account_name', 'u.user_code');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('l.action', 'like', '%' . $q . '%')
                    ->orWhere('a.name', 'like', '%' . $q . '%')
                    ->orWhere('u.user_code', 'like', '%' . $q . '%');
            });
        }

        return view('platform.activity.index', [
            'rows' => $query->orderByDesc('l.created_at')->orderByDesc('l.id')->paginate(40)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function verify(AuditService $audit)
    {
        [$ok, $rows, $broken] = $audit->verifyChain();

        if ($ok) {
            return back()->with('ok', 'Audit chain is intact: ' . $rows . ' entries checked, none changed or removed.');
        }
        return back()->withErrors(['action' => 'The audit chain is BROKEN at entry ' . $broken . ' (' . $rows . ' entries checked). Someone changed or removed a record.']);
    }
}
