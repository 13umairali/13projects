<?php
// Dahiinn P5.S5 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\SecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Buttons and pages of Security (sub-phase 5.5). The registers are the normal register pages. */
class SecurityController extends Controller
{
    public function __construct(private SecurityService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'security', 'security.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_security', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    public function inside()
    {
        $this->gate('visitors', 'view');
        $in = Record::query()->where('register', 'access_log')->where('data->status', 'inside')->get();
        return view('security.inside', ['visitors' => $this->svc->insideNow(), 'entries' => $in]);
    }

    public function keys()
    {
        $this->gate('key_events', 'view');
        return view('security.keys', ['keys' => $this->svc->keysOut()]);
    }

    public function act(Request $r, string $register, string $id, string $do)
    {
        $this->gate($register, 'edit');
        $in = $r->validate(['note' => 'nullable|string|max:500', 'index' => 'nullable|integer|min:0|max:100']);
        $rec = Record::query()->where('register', $register)->findOrFail($id);
        $u = Auth::user();
        $note = $in['note'] ?? null;
        $go = redirect()->route('records.show', ['register' => $register, 'id' => $id]);
        $say = null;
        try {
            switch ($register . '.' . $do) {
                case 'visitors.in':
                    $this->svc->visitorIn($rec, $u);
                    $say = 'The visitor is checked in.';
                    break;
                case 'visitors.out':
                    $this->svc->visitorOut($rec, $u);
                    $say = 'The visitor is checked out.';
                    break;
                case 'visitors.refuse':
                    $this->svc->visitorRefuse($rec, $note, $u);
                    $say = 'The visitor is refused.';
                    break;
                case 'incidents.investigate':
                    $this->svc->incidentInvestigate($rec, $u);
                    $say = 'The incident is under investigation.';
                    break;
                case 'incidents.close':
                    $this->svc->incidentClose($rec, $note, $u);
                    $say = 'The incident is closed.';
                    break;
                case 'patrols.start':
                    $this->svc->patrolStart($rec, $u);
                    $say = 'The patrol has started.';
                    break;
                case 'patrols.tick':
                    $this->svc->patrolTick($rec, (int) ($in['index'] ?? -1), $u);
                    $say = 'Checkpoint ticked.';
                    break;
                case 'patrols.complete':
                    $this->svc->patrolComplete($rec, $note, $u);
                    $say = 'The patrol is completed.';
                    break;
                case 'access_log.left':
                    $this->svc->accessLeft($rec, $u);
                    $say = 'The person is marked as left.';
                    break;
                default:
                    abort(404);
            }
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', $say);
    }
}
