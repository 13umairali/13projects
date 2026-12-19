<?php
// Dahiinn P5.S2 ID-0007 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\DocumentService;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\HrPeopleService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Buttons and pages of HR & Recruitment, part two (sub-phase 5.2): attendance month, leave decisions, payroll, payslips,
 * training, appraisal, disciplinary and exit. The registers themselves are the normal register pages.
 */
class HrPeopleController extends Controller
{
    public function __construct(private HrPeopleService $svc, private DocumentService $docs)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'hr', 'hr.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_hr', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    private function back(string $register, string $id, string $ok, \Closure $fn)
    {
        $go = redirect()->route('records.show', ['register' => $register, 'id' => $id]);
        try {
            $msg = $fn();
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', is_string($msg) && $msg !== '' ? $msg : $ok);
    }

    public function attendanceMonth(Request $r)
    {
        $this->gate('attendance_rosters', 'view');
        $today = app(FrontDeskService::class)->today(Auth::user());
        $month = (string) $r->query('month', substr($today, 0, 7));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = substr($today, 0, 7);
        }
        return view('hr.attendance_month', ['data' => $this->svc->attendanceMonth($month)]);
    }

    public function leaveDo(Request $r, string $id, string $do)
    {
        $this->gate('leave', $do === 'cancel' ? 'edit' : 'approve');
        $in = $r->validate(['note' => 'nullable|string|max:500']);
        $l = $this->rec('leaves', $id);
        $u = Auth::user();
        return $this->back('leaves', $id, ['approve' => 'The leave is approved.', 'reject' => 'The leave is rejected.', 'cancel' => 'The leave is cancelled.'][$do], function () use ($do, $l, $in, $u) {
            return $do === 'cancel' ? $this->svc->leaveCancel($l, $u) : $this->svc->leaveDecide($l, $do === 'approve' ? 'approved' : 'rejected', $in['note'] ?? null, $u);
        });
    }

    public function runDo(Request $r, string $id, string $do)
    {
        $this->gate('payroll', $do === 'calculate' ? 'edit' : 'approve');
        $in = $r->validate(['account' => 'nullable|string|max:40', 'date' => 'nullable|date']);
        $run = $this->rec('payroll_runs', $id);
        $u = Auth::user();
        return $this->back('payroll_runs', $id, ['calculate' => 'The payslips are made.', 'approve' => 'The payroll is approved and the cost is posted to the books.', 'pay' => 'The payroll is paid and posted to the books.'][$do], function () use ($do, $run, $in, $u) {
            if ($do === 'calculate') {
                $n = $this->svc->runCalculate($run, $u);
                return $n . ' payslip(s) made.';
            }
            if ($do === 'approve') {
                $this->svc->runApprove($run, $u);
                return null;
            }
            $this->svc->runPay($run, (string) ($in['account'] ?? ''), $in['date'] ?? null, $u);
            return null;
        });
    }

    public function payslipAdjust(Request $r, string $id)
    {
        $this->gate('payroll', 'edit');
        $in = $r->validate(['bonus' => 'nullable|string|max:20', 'other' => 'nullable|string|max:20', 'note' => 'nullable|string|max:190']);
        $p = $this->rec('payslips', $id);
        return $this->back('payslips', $id, 'The payslip is updated.', fn () => $this->svc->payslipAdjust($p, (string) ($in['bonus'] ?? ''), (string) ($in['other'] ?? ''), (string) ($in['note'] ?? ''), Auth::user()));
    }

    public function payslipPrint(string $id)
    {
        $this->gate('payroll', 'view');
        $p = $this->rec('payslips', $id);
        return view('hr.print', ['header' => $this->docs->header(Auth::user()), 'subject' => 'Payslip ' . ($p->data['month'] ?? ''), 'body' => $this->svc->payslipText($p, Auth::user()), 'cancelled' => false, 'ref' => (string) ($p->data['number'] ?? '')]);
    }

    public function trainingDo(string $id, string $do)
    {
        $this->gate('training', 'edit');
        $t = $this->rec('trainings', $id);
        $u = Auth::user();
        return $this->back('trainings', $id, $do === 'finish' ? 'The training is done.' : 'The training is cancelled.', fn () => $do === 'finish' ? $this->svc->trainingFinish($t, $u) : $this->svc->trainingCancel($t, $u));
    }

    public function appraisalDo(string $id, string $do)
    {
        $this->gate('appraisal', $do === 'submit' ? 'edit' : 'approve');
        $a = $this->rec('appraisals', $id);
        $to = ['submit' => 'submitted', 'final' => 'final', 'reopen' => 'draft'][$do];
        return $this->back('appraisals', $id, 'The appraisal is now ' . $to . '.', fn () => $this->svc->appraisalMove($a, $to, Auth::user()));
    }

    public function disciplineDo(Request $r, string $id, string $do)
    {
        $this->gate('disciplinary', 'approve');
        $in = $r->validate(['note' => 'nullable|string|max:500']);
        $d = $this->rec('disciplinary', $id);
        return $this->back('disciplinary', $id, $do === 'close' ? 'The case is closed.' : 'The case is withdrawn.', fn () => $this->svc->disciplineClose($d, $do === 'close' ? 'closed' : 'withdrawn', $in['note'] ?? null, Auth::user()));
    }

    public function exitDo(string $id, string $do)
    {
        $this->gate('exit', $do === 'cancel' ? 'edit' : 'approve');
        $e = $this->rec('exits', $id);
        $u = Auth::user();
        return $this->back('exits', $id, ['approve' => 'The exit is approved.', 'complete' => 'The exit is completed: the person is marked as left.', 'cancel' => 'The exit is cancelled.'][$do], function () use ($do, $e, $u) {
            return match ($do) {
                'approve' => $this->svc->exitApprove($e, $u),
                'complete' => $this->svc->exitComplete($e, $u),
                default => $this->svc->exitCancel($e, $u),
            };
        });
    }
}
