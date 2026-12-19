<?php
// Dahiinn P5.S7 ID-0006 LOCKED R2

namespace App\Http\Controllers;

use App\Models\Record;
use App\Models\User;
use App\Services\FeatureService;
use App\Services\MessagesService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Pages and buttons of Messages & Calls (sub-phase 5.7). The registers are the normal register pages. */
class MessagesController extends Controller
{
    public function __construct(private MessagesService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'messages', 'messages.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_messages', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    public function chat()
    {
        $this->gate('chat', 'view');
        return view('messages.chat', ['people' => $this->svc->people(Auth::user())]);
    }

    private function other(string $id): User
    {
        $acc = app(\App\Support\TenantContext::class)->accountId();
        return User::query()->where('hotel_account_id', $acc)->findOrFail($id);
    }

    public function thread(string $id)
    {
        $this->gate('chat', 'view');
        $me = Auth::user();
        $o = $this->other($id);
        $this->svc->chatRead($me, (string) $o->id);
        return view('messages.thread', ['other' => $o, 'me' => $me, 'rows' => $this->svc->thread($me, (string) $o->id)]);
    }

    public function send(Request $r, string $id)
    {
        $this->gate('chat', 'add');
        $in = $r->validate(['body' => 'nullable|string|max:2000']);
        $o = $this->other($id);
        $go = redirect()->route('messages.thread', ['id' => $o->id]);
        try {
            $this->svc->chatSend(Auth::user(), (string) $o->id, $in['body'] ?? '');
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go;
    }

    public function transfers()
    {
        $this->gate('document_transfer', 'view');
        return view('messages.transfers', ['groups' => $this->svc->waiting()]);
    }

    public function transferDo(Request $r, string $id, string $do)
    {
        $this->gate('document_transfer', 'edit');
        $in = $r->validate(['note' => 'nullable|string|max:500']);
        $d = $this->rec('doc_transfers', $id);
        $u = Auth::user();
        $go = redirect()->route('records.show', ['register' => 'doc_transfers', 'id' => $id]);
        try {
            match ($do) {
                'receive' => $this->svc->docReceive($d, $u),
                'return' => $this->svc->docReturn($d, $in['note'] ?? null, $u),
                default => $this->svc->docResend($d, $u),
            };
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', ['receive' => 'The document is received.', 'return' => 'The document is returned.', 'resend' => 'The document is sent again.'][$do]);
    }

    public function callDone(Request $r, string $id)
    {
        $this->gate('call_log', 'edit');
        $in = $r->validate(['note' => 'nullable|string|max:500']);
        $go = redirect()->route('records.show', ['register' => 'call_log', 'id' => $id]);
        try {
            $this->svc->callDone($this->rec('call_log', $id), $in['note'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', 'The follow-up is marked as done.');
    }

    public function noticeSend(string $id)
    {
        $this->gate('notices_broadcasts', 'edit');
        $go = redirect()->route('records.show', ['register' => 'notices', 'id' => $id]);
        try {
            $n = $this->svc->noticeSend($this->rec('notices', $id), Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', 'The notice was sent to ' . $n . ' person(s). They see it under the bell.');
    }

    public function reminders()
    {
        $this->gate('reminders', 'view');
        return view('messages.reminders', ['rows' => $this->svc->dueReminders(Auth::user())]);
    }

    public function remindersNotify()
    {
        $this->gate('reminders', 'view');
        $n = $this->svc->remNotify(Auth::user());
        return redirect()->route('messages.reminders')->with('ok', $n === 0 ? 'Nothing new to announce.' : $n . ' bell message(s) sent to you.');
    }

    public function reminderDo(string $id, string $do)
    {
        $this->gate('reminders', 'edit');
        $rem = $this->rec('team_reminders', $id);
        $u = Auth::user();
        $go = redirect()->route('messages.reminders');
        try {
            match ($do) {
                'done' => $this->svc->remDone($rem, $u),
                'snooze' => $this->svc->remSnooze($rem, $u),
                default => $this->svc->remCancel($rem, $u),
            };
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', ['done' => 'Marked as done.', 'snooze' => 'Moved to tomorrow.', 'cancel' => 'The reminder is cancelled.'][$do]);
    }
}
