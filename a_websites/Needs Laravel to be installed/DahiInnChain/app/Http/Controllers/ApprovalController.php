<?php
// Dahiinn P1.S4 ID-0018 LOCKED R2

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use App\Services\FormatService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Approvals inbox: requests waiting for a decision, my own requests, and decided ones. */
class ApprovalController extends Controller
{
    public function index(Request $request, FormatService $fmt)
    {
        $tab = in_array($request->query('tab'), ['pending', 'mine', 'decided'], true) ? $request->query('tab') : 'pending';
        $me = (string) Auth::id();
        $q = ApprovalRequest::query()->orderByDesc('created_at');
        if ($tab === 'pending') {
            $q->where('status', 'pending');
        } elseif ($tab === 'mine') {
            $q->where('requested_by', $me);
        } else {
            $q->where('status', '!=', 'pending');
        }
        $rows = $q->paginate(25)->withQueryString();
        $names = DB::table('users')->whereIn('id', $rows->getCollection()->pluck('requested_by')->merge($rows->getCollection()->pluck('decided_by'))->filter()->unique()->all())->pluck('name', 'id');
        $counts = [
            'pending' => ApprovalRequest::query()->where('status', 'pending')->count(),
        ];
        return view('approvals.index', [
            'rows' => $rows, 'tab' => $tab, 'names' => $names, 'me' => $me, 'fmt' => $fmt, 'counts' => $counts,
            'canDecide' => app(\App\Services\PermissionService::class)->can(Auth::user(), 'approvals', 'approve'),
        ]);
    }

    public function decide(Request $request, ApprovalService $svc, string $id)
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:250']]);
        $req = ApprovalRequest::query()->findOrFail($id);
        try {
            $svc->decide($req, Auth::user(), $data['decision'] === 'approve', $data['note'] ?? null);
        } catch (AuthorizationException | \LogicException $e) {
            return back()->with('warn', $e->getMessage());
        }
        return back()->with('ok', 'Request ' . ($data['decision'] === 'approve' ? 'approved' : 'rejected') . '.');
    }
}
