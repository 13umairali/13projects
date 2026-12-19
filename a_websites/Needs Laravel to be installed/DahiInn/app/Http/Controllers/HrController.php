<?php
// Dahiinn P5.S1 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\DocumentService;
use App\Services\FeatureService;
use App\Services\HrService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Buttons and print pages of HR & Recruitment (sub-phase 5.1). The registers themselves (job advertisements, applications, interviews, offers,
 * appointment letters, staff register, contracts) are the normal register pages; this controller only moves a record along its road.
 */
class HrController extends Controller
{
    public function __construct(private HrService $svc, private DocumentService $docs)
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

    public function adMove(string $id, string $do)
    {
        $this->gate('job_advertisements', 'approve');
        $ad = $this->rec('job_ads', $id);
        $to = ['open' => 'open', 'reopen' => 'open', 'close' => 'closed', 'filled' => 'filled'][$do];
        return $this->back('job_ads', $id, 'The advertisement is now ' . $to . '.', fn () => $this->svc->adMove($ad, $to, Auth::user()));
    }

    public function applicationMove(Request $r, string $id)
    {
        $this->gate('applications', 'edit');
        $in = $r->validate(['to' => 'required|in:shortlisted,interviewing,rejected,withdrawn', 'reason' => 'nullable|string|max:500']);
        $app = $this->rec('applications', $id);
        return $this->back('applications', $id, 'The application is now ' . $in['to'] . '.', fn () => $this->svc->applicationMove($app, $in['to'], $in['reason'] ?? null, Auth::user()));
    }

    public function addToStaff(string $id)
    {
        $this->gate('staff_register', 'add');
        $app = $this->rec('applications', $id);
        $staff = null;
        $go = $this->back('applications', $id, '', function () use ($app, &$staff) {
            $staff = $this->svc->addToStaff($app, Auth::user());
        });
        return $staff ? redirect()->route('records.show', ['register' => 'staff_members', 'id' => $staff->id])->with('ok', $staff->title . ' is on the staff register.') : $go;
    }

    public function interviewClose(Request $r, string $id)
    {
        $this->gate('interviews_online_physical', 'edit');
        $in = $r->validate(['to' => 'required|in:done,cancelled,no_show', 'result' => 'nullable|in:pass,hold,fail', 'score' => 'nullable|string|max:3', 'notes' => 'nullable|string|max:1000']);
        $iv = $this->rec('interviews', $id);
        return $this->back('interviews', $id, 'The interview is saved.', fn () => $this->svc->interviewClose($iv, $in['to'], $in['result'] ?? null, $in['score'] ?? null, $in['notes'] ?? null, Auth::user()));
    }

    public function offerDo(string $id, string $do)
    {
        $this->gate('offers', $do === 'letter' ? 'add' : 'approve');
        $offer = $this->rec('offers', $id);
        $by = Auth::user();
        return match ($do) {
            'send' => $this->back('offers', $id, 'The offer is marked as sent. The application is now "offered".', fn () => $this->svc->offerSend($offer, $by)),
            'accept' => $this->back('offers', $id, 'The offer is accepted. The candidate is now hired.', fn () => $this->svc->offerAccept($offer, $by)),
            'decline' => $this->back('offers', $id, 'The offer is marked as declined.', fn () => $this->svc->offerDecline($offer, $by)),
            'withdraw' => $this->back('offers', $id, 'The offer is withdrawn.', fn () => $this->svc->offerWithdraw($offer, $by)),
            default => $this->back('offers', $id, '', fn () => 'The appointment letter ' . ($this->svc->issueLetter($offer, $by)->data['number'] ?? '') . ' is made. Open Appointment Letters to print it.'),
        };
    }

    public function letterCancel(string $id)
    {
        $this->gate('appointment_letters', 'approve');
        $letter = $this->rec('appointment_letters', $id);
        return $this->back('appointment_letters', $id, 'The letter is cancelled.', fn () => $this->svc->letterCancel($letter, Auth::user()));
    }

    public function letterPrint(string $id)
    {
        $this->gate('appointment_letters', 'view');
        $letter = $this->rec('appointment_letters', $id);
        return view('hr.print', ['header' => $this->docs->header(Auth::user()), 'subject' => (string) ($letter->data['subject'] ?? ''), 'body' => (string) ($letter->data['body'] ?? ''), 'cancelled' => ($letter->data['status'] ?? '') === 'cancelled', 'ref' => (string) ($letter->data['number'] ?? '')]);
    }

    public function contractActivate(string $id)
    {
        $this->gate('contracts', 'approve');
        $c = $this->rec('contracts', $id);
        return $this->back('contracts', $id, 'The contract is active.', fn () => $this->svc->contractActivate($c, Auth::user()));
    }

    public function contractEnd(Request $r, string $id)
    {
        $this->gate('contracts', 'approve');
        $in = $r->validate(['date' => 'nullable|date']);
        $c = $this->rec('contracts', $id);
        return $this->back('contracts', $id, 'The contract is ended.', fn () => $this->svc->contractEnd($c, $in['date'] ?? null, Auth::user()));
    }

    public function contractPrint(string $id)
    {
        $this->gate('contracts', 'view');
        $c = $this->rec('contracts', $id);
        return view('hr.print', ['header' => $this->docs->header(Auth::user()), 'subject' => 'Contract of employment ' . ($c->data['number'] ?? ''), 'body' => $this->svc->contractText($c, Auth::user()), 'cancelled' => false, 'ref' => (string) ($c->data['number'] ?? '')]);
    }
}
