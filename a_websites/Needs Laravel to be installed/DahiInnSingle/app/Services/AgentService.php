<?php
// Dahiinn P11.S5 ID-0011 LOCKED R1
// Dahiinn P10.S4 ID-0005 LOCKED R1 (Dahiinn Assistant: chat + analysis + drafts + documents)

namespace App\Services;

use App\Models\User;
use App\Support\HelpIndex;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The Dahiinn Assistant (sub-phase 10.1): a chat for the staff of one hotel account.
 *
 * What it does now : answers questions about how to use Dahiinn, remembers each person's own chats, counts requests per month,
 *                     and (10.2) reads summarised figures through AgentAnalysisService (read-only, no personal data).
 *                     (10.3) prepares drafts through AgentDraftService; a draft saves nothing until the person presses Approve.
 * What it never does: change hotel data by itself, send messages, place calls. Documents arrive in 10.4, the phone in 10.5.
 * Without an API key it runs in TEST MODE: no request leaves the server and the answer is the built-in keyword help.
 * The key is read from the project .env (ANTHROPIC_API_KEY) and is never written to a file, a log or the database.
 */
class AgentService
{
    public const MIN_RANK = 30;        // staff and above; guests and suppliers are below
    public const MANAGE_RANK = 70;     // chain / hotel owner and above may change the settings
    public const DEFAULT_LIMIT = 300;  // requests per month for one hotel account
    public const MAX_LIMIT = 10000;
    public const MAX_MESSAGE = 1500;
    public const HISTORY = 12;         // earlier messages sent along with a new question
    public const TONES = ['friendly' => 'Friendly', 'formal' => 'Formal', 'brief' => 'Short and direct'];

    /** The text with e-mail addresses, card-like and phone-like numbers removed, spaces tidied, cut to 1500 characters. */
    public static function clean(string $q): string
    {
        // Dates such as 2030-01-02 are kept (a reminder needs them); they are put aside while the numbers are removed.
        $dates = [];
        $q = preg_replace_callback('/\b\d{4}-\d{2}-\d{2}\b/', function ($m) use (&$dates) {
            $dates[] = $m[0];
            return "\x01" . (count($dates) - 1) . "\x02";
        }, $q) ?? $q;
        $q = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[e-mail removed]', $q) ?? $q;
        $q = preg_replace('/\+?\d[\d\s().\-]{4,}\d/', '[number removed]', $q) ?? $q;
        $q = preg_replace_callback('/\x01(\d+)\x02/', fn ($m) => $dates[(int) $m[1]] ?? '', $q) ?? $q;
        $q = trim(preg_replace('/[ \t]+/u', ' ', $q) ?? $q);
        return mb_substr($q, 0, self::MAX_MESSAGE);
    }

    private function accountId(): ?string
    {
        return app(TenantContext::class)->accountId();
    }

    public function allowed(User $u): bool
    {
        return $this->accountId() !== null && (int) $u->rank >= self::MIN_RANK;
    }

    public function mayManage(User $u): bool
    {
        return $this->accountId() !== null && (int) $u->rank >= self::MANAGE_RANK;
    }

    /** 'ai' when an API key is set on the server, otherwise 'test'. */
    public function mode(): string
    {
        return trim((string) config('dahiinn.anthropic.key', '')) !== '' ? 'ai' : 'test';
    }

    /** The hotel account's own settings (defaults when nothing was saved). */
    public function settings(): array
    {
        $acc = $this->accountId();
        $row = $acc ? DB::table('agent_settings')->where('hotel_account_id', $acc)->first() : null;
        return [
            'enabled' => $row ? (bool) $row->enabled : true,
            'monthly_limit' => $row ? (int) $row->monthly_limit : self::DEFAULT_LIMIT,
            'agent_name' => $row && $row->agent_name !== '' ? (string) $row->agent_name : 'Dahiinn Assistant',
            'greeting' => $row && $row->greeting !== null ? (string) $row->greeting : 'Hello! Ask me how to do something in Dahiinn.',
            'tone' => $row && isset(self::TONES[$row->tone]) ? (string) $row->tone : 'friendly',
        ];
    }

    /** Saves the settings after checking the person may. The limit is kept between 1 and MAX_LIMIT. */
    public function saveSettings(User $u, array $d): array
    {
        if (!$this->mayManage($u)) {
            throw new \DomainException('Only an owner may change the assistant settings.');
        }
        $acc = (string) $this->accountId();
        $name = trim(mb_substr(strip_tags((string) ($d['agent_name'] ?? '')), 0, 40));
        $greeting = trim(mb_substr(strip_tags((string) ($d['greeting'] ?? '')), 0, 300));
        $tone = (string) ($d['tone'] ?? 'friendly');
        $clean = [
            'enabled' => !empty($d['enabled']) ? 1 : 0,
            'monthly_limit' => max(1, min(self::MAX_LIMIT, (int) ($d['monthly_limit'] ?? self::DEFAULT_LIMIT))),
            'agent_name' => $name !== '' ? $name : 'Dahiinn Assistant',
            'greeting' => $greeting,
            'tone' => isset(self::TONES[$tone]) ? $tone : 'friendly',
            'updated_by' => $u->id,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        $exists = DB::table('agent_settings')->where('hotel_account_id', $acc)->exists();
        if ($exists) {
            DB::table('agent_settings')->where('hotel_account_id', $acc)->update($clean);
        } else {
            DB::table('agent_settings')->insert($clean + ['hotel_account_id' => $acc, 'created_at' => gmdate('Y-m-d H:i:s')]);
        }
        app(AuditService::class)->log('agent.settings', null, ['enabled' => $clean['enabled'], 'monthly_limit' => $clean['monthly_limit'], 'tone' => $clean['tone']], $acc, null);
        return $this->settings();
    }

    /** Requests this hotel account has made in the current month (UTC). */
    public function usedThisMonth(): int
    {
        $acc = $this->accountId();
        if (!$acc) {
            return 0;
        }
        return (int) DB::table('agent_messages')
            ->where('hotel_account_id', $acc)
            ->where('role', 'user')
            ->where('created_at', '>=', gmdate('Y-m-01 00:00:00'))
            ->count();
    }

    private function isDemoCopy(string $acc): bool
    {
        try {
            return DB::table('demo_sessions')->where('hotel_account_id', $acc)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return array{ok:bool,code:?string,reason:?string,used:int,limit:int,remaining:int,mode:string} */
    public function status(User $u): array
    {
        $acc = $this->accountId();
        $set = $this->settings();
        $used = $this->usedThisMonth();
        $out = ['ok' => true, 'code' => null, 'reason' => null, 'used' => $used, 'limit' => $set['monthly_limit'], 'remaining' => max(0, $set['monthly_limit'] - $used), 'mode' => $this->mode()];
        if (!$acc || !$this->allowed($u)) {
            return ['ok' => false, 'code' => 'role', 'reason' => 'Your role may not use the assistant.'] + $out;
        }
        if ($this->isDemoCopy($acc)) {
            return ['ok' => false, 'code' => 'demo', 'reason' => 'The assistant is switched off in the demo hotel.'] + $out;
        }
        if (!$set['enabled']) {
            return ['ok' => false, 'code' => 'off', 'reason' => 'The assistant is switched off for your hotel. An owner can switch it on in Assistant settings.'] + $out;
        }
        if (!app(FeatureService::class)->accountInfo($acc)['ai']) {
            return ['ok' => false, 'code' => 'plan', 'reason' => 'Your plan does not include the assistant.'] + $out;
        }
        if ($used >= $set['monthly_limit']) {
            return ['ok' => false, 'code' => 'limit', 'reason' => 'This month\'s limit of ' . $set['monthly_limit'] . ' requests is used. An owner can raise it in Assistant settings, or it starts again next month.'] + $out;
        }
        return $out;
    }

    /** The person's own chats, newest first. */
    public function conversations(User $u): array
    {
        $acc = $this->accountId();
        if (!$acc) {
            return [];
        }
        return DB::table('agent_conversations')
            ->where('hotel_account_id', $acc)->where('user_id', $u->id)
            ->orderByDesc('updated_at')->limit(30)->get(['id', 'title', 'updated_at'])->all();
    }

    /** One of the person's own chats, or null (never somebody else's, never another hotel's). */
    public function conversation(User $u, string $id): ?object
    {
        $acc = $this->accountId();
        if (!$acc || !Str::isUuid($id)) {
            return null;
        }
        return DB::table('agent_conversations')->where('id', $id)->where('hotel_account_id', $acc)->where('user_id', $u->id)->first() ?: null;
    }

    public function messages(string $conversationId): array
    {
        return DB::table('agent_messages')->where('conversation_id', $conversationId)->orderBy('id')->get(['role', 'body', 'source', 'figures', 'created_at'])->all();
    }

    public function deleteConversation(User $u, string $id): bool
    {
        $c = $this->conversation($u, $id);
        if (!$c) {
            return false;
        }
        DB::table('agent_messages')->where('conversation_id', $c->id)->delete();
        DB::table('agent_conversations')->where('id', $c->id)->delete();
        return true;
    }

    /** The rules the model gets. Contains the hotel name, the role and the names of the sections this person may use - nothing else about people or data. */
    public function systemPrompt(User $u, array $set, array $structure, string $languageName): string
    {
        $hotel = 'this hotel';
        try {
            $n = DB::table('hotel_accounts')->where('id', $this->accountId())->value('name');
            if (is_string($n) && $n !== '') {
                $hotel = $n;
            }
        } catch (\Throwable $e) {
            // keep the neutral wording
        }
        $lines = [];
        foreach ($structure as $m) {
            $names = array_map(fn ($f) => $f['label'] . ($f['built'] ? '' : ' (not available yet)'), $m['features']);
            $lines[] = '- ' . $m['label'] . ($names ? ': ' . implode('; ', $names) : '');
        }
        $hasData = (bool) app(AgentAnalysisService::class)->tables($u);
        $hasDrafts = app(AgentDraftService::class)->toolDefinition($u) !== null;
        $hasDocs = app(AgentDocumentService::class)->toolDefinition($u) !== null;
        $tone = ['friendly' => 'Be warm and friendly.', 'formal' => 'Be formal and precise.', 'brief' => 'Be short and direct.'][$set['tone']] ?? 'Be friendly.';
        return 'You are ' . $set['agent_name'] . ', the assistant inside Dahiinn, a hotel management system. You are talking to a staff member of ' . $hotel
            . ' whose role is ' . str_replace('_', ' ', (string) $u->role_key) . ".\n"
            . $tone . ' Answer in ' . $languageName . '. Use 200 words or fewer unless the person asks for more.' . "\n"
            . "You explain how to use Dahiinn, using only the sections listed below; they are the only sections this person may use. Do not invent features. If a section is marked not available yet, say so.\n"
            . "In this version you cannot see or change hotel data (guests, reservations, payments, staff, accounts), send messages, place calls or save anything. If asked, say so plainly and name the screen where the person can do it.\n"
            . ($hasDrafts
                ? "The one exception: when the person asks you to add a reminder, a housekeeping task or a work order, you may prepare a draft with the tool propose_record. A draft saves nothing: the person must press Approve. Always tell the person that a draft is waiting for their approval and never say that it was saved or done. Put no personal data in a draft. If a required detail is missing, ask for it instead of guessing. Today is " . gmdate('Y-m-d') . ".\n"
                : "")
            . ($hasDocs
                ? "You may also write the text of a letter, notice, report, contract, payslip or invoice wording, or a reply to a guest with the tool write_document. It saves the text in the person's own list My documents, where they check, edit, copy and print it. You cannot send anything: say so, and never say that a message was sent. Put every detail you do not know in [square brackets] and never invent facts, prices or legal terms. A contract or legal text is only a draft that a lawyer must check; say so. If the purpose or the person it is for is unclear, ask first.\n"
                : "")
            . ($hasData
                ? "The only way to see data is the tools list_tables and analyse_table, which return summarised figures (counts, totals, averages), never single records and never names or contact details. Every number you give must come from a tool result: never guess or estimate, and say so when a table has no data. If asked about a named person, say you cannot give personal data. Say which period and which properties the figures cover.\n"
                : "")
            . "Never ask for or repeat passwords, card numbers or identity numbers. Give no legal, tax or medical advice.\n"
            . "Sections:\n" . implode("\n", $lines);
    }

    /**
     * One question and one answer, saved in the person's chat.
     * @return array{ok:bool,code?:?string,reason?:?string,conversation_id?:string,answer?:string,links?:array,source?:string,used?:int,limit?:int,mode?:string}
     */
    public function ask(User $u, ?string $conversationId, string $message, string $languageName): array
    {
        $st = $this->status($u);
        if (!$st['ok']) {
            return ['ok' => false, 'code' => $st['code'], 'reason' => $st['reason']];
        }
        $q = self::clean($message);
        if ($q === '') {
            return ['ok' => false, 'code' => 'empty', 'reason' => 'Please write your question.'];
        }
        $acc = (string) $this->accountId();
        $now = gmdate('Y-m-d H:i:s');

        $conv = $conversationId ? $this->conversation($u, $conversationId) : null;
        if ($conversationId && !$conv) {
            return ['ok' => false, 'code' => 'chat', 'reason' => 'That chat was not found.'];
        }
        if (!$conv) {
            $id = (string) Str::uuid();
            DB::table('agent_conversations')->insert([
                'id' => $id, 'hotel_account_id' => $acc, 'user_id' => $u->id, 'property_id' => (function () { $p = app(TenantContext::class)->propertyId(); return is_string($p) ? $p : null; })(),
                'title' => mb_substr($q, 0, 60), 'created_at' => $now, 'updated_at' => $now,
            ]);
            $conv = $this->conversation($u, $id);
        }

        $history = [];
        foreach (array_slice($this->messages($conv->id), -self::HISTORY) as $m) {
            $history[] = ['role' => $m->role === 'assistant' ? 'assistant' : 'user', 'content' => (string) $m->body];
        }
        while ($history && $history[0]['role'] !== 'user') {
            array_shift($history);
        }

        DB::table('agent_messages')->insert(['conversation_id' => $conv->id, 'hotel_account_id' => $acc, 'user_id' => $u->id, 'role' => 'user', 'body' => $q, 'source' => 'user', 'created_at' => $now]);

        $assistant = app(AssistantService::class);
        $structure = $assistant->structure($u);
        $links = HelpIndex::search(mb_substr($q, 0, 300), $assistant->items($u, $structure));
        $answer = null;
        $source = 'test';
        $in = 0;
        $out = 0;
        $figures = null;
        $analysis = app(AgentAnalysisService::class);
        $draftSvc = app(AgentDraftService::class);
        $drafts = [];
        $docSvc = app(AgentDocumentService::class);
        $docs = [];

        if ($this->mode() === 'ai') {
            $source = 'help';
            try {
                $messages = $history;
                $messages[] = ['role' => 'user', 'content' => $q];
                $tools = $analysis->tables($u) ? $analysis->toolDefinitions() : [];
                $draftTool = $draftSvc->toolDefinition($u);
                if ($draftTool) {
                    $tools[] = $draftTool;
                }
                $docTool = $docSvc->toolDefinition($u);
                if ($docTool) {
                    $tools[] = $docTool;
                }
                $system = $this->systemPrompt($u, $this->settings(), $structure, $languageName);
                for ($round = 0; $round < 5; $round++) {
                    $payload = [
                        'model' => (string) config('dahiinn.anthropic.model', 'claude-sonnet-5-5'),
                        'max_tokens' => 900,
                        'system' => $system,
                        'messages' => $messages,
                    ];
                    if ($tools) {
                        $payload['tools'] = $tools;
                    }
                    $res = Http::withHeaders(['x-api-key' => (string) config('dahiinn.anthropic.key'), 'anthropic-version' => '2023-06-01'])
                        ->timeout(30)
                        ->post('https://api.anthropic.com/v1/messages', $payload);
                    if (!$res->successful()) {
                        break;
                    }
                    $in += (int) ($res->json('usage.input_tokens') ?? 0);
                    $out += (int) ($res->json('usage.output_tokens') ?? 0);
                    $content = (array) ($res->json('content') ?? []);
                    if ($tools && $res->json('stop_reason') === 'tool_use') {
                        $blocks = [];
                        $results = [];
                        foreach ($content as $b) {
                            $type = (string) ($b['type'] ?? '');
                            if ($type === 'text') {
                                $blocks[] = ['type' => 'text', 'text' => (string) ($b['text'] ?? '')];
                            } elseif ($type === 'tool_use') {
                                $input = (array) ($b['input'] ?? []);
                                $blocks[] = ['type' => 'tool_use', 'id' => (string) $b['id'], 'name' => (string) $b['name'], 'input' => $input ?: new \stdClass()];
                                if ((string) $b['name'] === 'propose_record') {
                                    $pr = $draftSvc->propose($u, (string) $conv->id, (string) ($input['register'] ?? ''), (array) ($input['fields'] ?? []), (string) ($input['summary'] ?? ''));
                                    if ($pr['ok']) {
                                        $drafts[] = $pr['draft'];
                                    }
                                    $data = $pr['ok']
                                        ? ['ok' => true, 'status' => 'waiting for approval', 'note' => 'Nothing is saved yet. The person must press Approve.']
                                        : ['ok' => false, 'error' => $pr['error']];
                                    $results[] = ['type' => 'tool_result', 'tool_use_id' => (string) $b['id'], 'content' => (string) json_encode($data)];
                                    continue;
                                }
                                if ((string) $b['name'] === 'write_document') {
                                    $dr = $docSvc->save($u, (string) $conv->id, (string) ($input['kind'] ?? ''), (string) ($input['title'] ?? ''), (string) ($input['body'] ?? ''));
                                    if ($dr['ok']) {
                                        $docs[] = $dr['document'];
                                    }
                                    $data = $dr['ok']
                                        ? ['ok' => true, 'status' => 'saved in My documents', 'note' => 'The text is saved for the person to check, edit and print. Nothing was sent to anyone.']
                                        : ['ok' => false, 'error' => $dr['error']];
                                    $results[] = ['type' => 'tool_result', 'tool_use_id' => (string) $b['id'], 'content' => (string) json_encode($data)];
                                    continue;
                                }
                                $r = $analysis->runTool($u, (string) $b['name'], $input);
                                if ($r['table']) {
                                    $figures = $r['table'];
                                }
                                $results[] = ['type' => 'tool_result', 'tool_use_id' => (string) $b['id'], 'content' => mb_substr((string) json_encode($r['data']), 0, 8000)];
                            }
                        }
                        $messages[] = ['role' => 'assistant', 'content' => $blocks];
                        $messages[] = ['role' => 'user', 'content' => $results];
                        continue;
                    }
                    $text = '';
                    foreach ($content as $b) {
                        if (($b['type'] ?? '') === 'text') {
                            $text .= (string) ($b['text'] ?? '');
                        }
                    }
                    $text = trim($text);
                    if ($text !== '') {
                        $answer = mb_substr($text, 0, 6000);
                        $source = 'ai';
                    }
                    break;
                }
            } catch (\Throwable $e) {
                // the key and the question are never written to a log; the built-in help answers below
            }
            if ($answer === null) {
                $figures = null;
            }
        } else {
            $dq = $draftSvc->quick($u, (string) $conv->id, $q);
            if ($dq !== null) {
                $answer = $dq['text'];
                if (!empty($dq['draft'])) {
                    $drafts[] = $dq['draft'];
                }
            } else {
                $xq = $docSvc->quick($u, (string) $conv->id, $q);
                if ($xq !== null) {
                    $answer = $xq['text'];
                    if (!empty($xq['document'])) {
                        $docs[] = $xq['document'];
                    }
                } else {
                    $quick = $analysis->quick($u, $q);
                    if ($quick) {
                        $answer = 'Test mode: ' . $quick['text'];
                        $figures = $quick['table'];
                    }
                }
            }
        }

        if ($answer === null && $drafts) {
            $answer = 'I prepared ' . count($drafts) . ' draft(s). Nothing is saved yet: press Approve on the card to save it, or Reject to throw it away.';
        }
        if ($answer === null && $docs) {
            $answer = 'I wrote ' . count($docs) . ' document(s). They are in My documents: check them, edit them and print them. Nothing was sent to anyone.';
        }
        if ($answer === null) {
            $lead = $links ? 'These sections may help:' : 'I could not find that in your sections. Try the Settings page, My Account or the tiles on Home.';
            $answer = $source === 'test'
                ? 'Test mode: the AI key is not connected yet, so I can only point you to the right screens. ' . $lead
                : 'The AI service did not answer just now, so this is the built-in help. ' . $lead;
        }

        DB::table('agent_messages')->insert([
            'conversation_id' => $conv->id, 'hotel_account_id' => $acc, 'user_id' => $u->id, 'role' => 'assistant', 'body' => $answer, 'source' => $source,
            'input_tokens' => $in, 'output_tokens' => $out, 'figures' => $figures ? json_encode($figures) : null, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        DB::table('agent_conversations')->where('id', $conv->id)->update(['updated_at' => gmdate('Y-m-d H:i:s')]);
        // The audit line holds counts only - never the question or the answer.
        app(AuditService::class)->log('agent.ask', null, ['source' => $source, 'tokens_in' => $in, 'tokens_out' => $out], $acc, null);

        return [
            'ok' => true, 'conversation_id' => $conv->id, 'answer' => $answer, 'links' => $links, 'source' => $source, 'figures' => $figures, 'drafts' => $drafts, 'documents' => $docs,
            'used' => $st['used'] + 1, 'limit' => $st['limit'], 'mode' => $this->mode(),
        ];
    }
}
