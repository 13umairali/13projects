<?php
// Dahiinn P11.S1 ID-0012 LOCKED R2
// Dahiinn P10.S4 ID-0006 LOCKED R1 (Dahiinn Assistant: chat, settings, drafts, documents)

namespace App\Http\Controllers;

use App\Models\Language;
use App\Services\AgentDocumentService;
use App\Services\AgentDraftService;
use App\Services\AgentService;
use App\Support\T;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgentController extends Controller
{
    public function index(Request $request, AgentService $svc, AgentDraftService $drafts)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        $current = $request->query('c') ? $svc->conversation($u, (string) $request->query('c')) : null;
        return view('agent.index', [
            'status' => $svc->status($u),
            'settings' => $svc->settings(),
            'chats' => $svc->conversations($u),
            'current' => $current,
            'messages' => $current ? $svc->messages($current->id) : [],
            'mayManage' => $svc->mayManage($u),
            'drafts' => $drafts->pending($u),
        ]);
    }

    public function ask(Request $request, AgentService $svc)
    {
        $u = Auth::user();
        if (!$svc->allowed($u)) {
            return response()->json(['ok' => false, 'code' => 'role', 'reason' => 'Your role may not use the assistant.'], 403);
        }
        $d = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:4000'],
            'conversation_id' => ['nullable', 'string', 'size:36'],
        ]);
        $language = (string) (Language::query()->where('code', T::locale())->value('name') ?: 'English');
        $res = $svc->ask($u, $d['conversation_id'] ?? null, $d['message'], $language);
        if (!$res['ok']) {
            $http = ['limit' => 429, 'chat' => 404, 'empty' => 422][$res['code'] ?? ''] ?? 403;
            return response()->json($res, $http);
        }
        return response()->json($res);
    }

    public function destroy(string $id, AgentService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        abort_unless($svc->deleteConversation($u, $id), 404);
        return redirect()->route('agent')->with('status', 'The chat was deleted.');
    }

    public function settings(AgentService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->mayManage($u), 403);
        return view('agent.settings', ['settings' => $svc->settings(), 'status' => $svc->status($u), 'tones' => AgentService::TONES]);
    }

    public function saveSettings(Request $request, AgentService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->mayManage($u), 403);
        $d = $request->validate([
            'agent_name' => ['nullable', 'string', 'max:40'],
            'greeting' => ['nullable', 'string', 'max:300'],
            'tone' => ['required', 'in:' . implode(',', array_keys(AgentService::TONES))],
            'monthly_limit' => ['required', 'integer', 'min:1', 'max:' . AgentService::MAX_LIMIT],
        ]);
        $d['enabled'] = $request->boolean('enabled');
        $svc->saveSettings($u, $d);
        return redirect()->route('agent.settings')->with('status', 'Assistant settings saved.');
    }

    /** The person's own drafts, newest first (waiting, approved, rejected, expired). */
    public function drafts(AgentService $svc, AgentDraftService $drafts)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        return view('agent.drafts', ['items' => $drafts->history($u), 'settings' => $svc->settings()]);
    }

    /** Approve or reject one of the person's own drafts. Answers JSON for the chat page and redirects for the list page. */
    public function decide(Request $request, string $id, string $decision, AgentService $svc, AgentDraftService $drafts)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        abort_unless(in_array($decision, ['approve', 'reject'], true), 404);
        $res = $drafts->decide($u, $id, $decision);
        if ($request->expectsJson()) {
            return response()->json($res, $res['ok'] ? 200 : 422);
        }
        if (!$res['ok']) {
            return redirect()->route('agent.drafts')->withErrors(['draft' => $res['error'] ?? 'The draft could not be decided.']);
        }
        return redirect()->route('agent.drafts')->with('status', $res['status'] === 'approved' ? 'The draft was approved and saved.' : 'The draft was rejected. Nothing was saved.');
    }

    /** The person's own documents. */
    public function documents(AgentService $svc, AgentDocumentService $docs)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        return view('agent.documents', ['items' => $docs->listFor($u), 'settings' => $svc->settings()]);
    }

    /** One document to read, edit, copy or print. Only its owner can open it. */
    public function document(string $id, AgentService $svc, AgentDocumentService $docs)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        $d = $docs->find($u, $id);
        abort_unless($d, 404);
        return view('agent.document', ['d' => $d]);
    }

    public function documentSave(Request $request, string $id, AgentService $svc, AgentDocumentService $docs)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        abort_unless($docs->find($u, $id), 404);
        $res = $docs->update($u, $id, (string) $request->input('title', ''), (string) $request->input('body', ''));
        if (!$res['ok']) {
            return redirect()->route('agent.document', $id)->withErrors(['document' => $res['error']])->withInput();
        }
        return redirect()->route('agent.document', $id)->with('status', 'The document was saved.');
    }

    public function documentDelete(string $id, AgentService $svc, AgentDocumentService $docs)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        abort_unless($docs->delete($u, $id), 404);
        return redirect()->route('agent.documents')->with('status', 'The document was deleted.');
    }

    /** The document on the hotel letterhead (A4, 20 mm margin, print window). */
    public function documentPrint(string $id, AgentService $svc, AgentDocumentService $docs, \App\Services\DocumentService $letterhead)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        $d = $docs->find($u, $id);
        abort_unless($d, 404);
        return view('agent.print', [
            'header' => $letterhead->header($u), 'docTitle' => $d['title'], 'subject' => $d['title'], 'body' => $d['body'], 'ref' => '',
            'note' => in_array($d['kind'], ['contract', 'wording'], true) ? ' Prepared by the assistant: have it checked before use.' : ' Prepared by the assistant.',
        ]);
    }
}
