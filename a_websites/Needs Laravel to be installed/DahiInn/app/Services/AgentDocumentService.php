<?php
// Dahiinn P11.S1 ID-0009 LOCKED R2
// Dahiinn P10.S4 ID-0011 LOCKED R1 (Dahiinn Assistant: documents)

namespace App\Services;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Documents (sub-phase 10.4). The Assistant writes the TEXT of a letter, notice, report, contract, payslip/invoice wording
 * or a reply to a guest. The text is saved in the person's own list (agent_documents), where the person checks it, edits it,
 * copies it or prints it on the hotel letterhead. This code never sends anything (no e-mail, no message, no web call)
 * and never touches hotel records. Only the person who asked can see or change a document.
 */
class AgentDocumentService
{
    public const MAX_BODY = 8000;
    public const MAX_TITLE = 200;
    public const MAX_DOCS = 200;

    public const KINDS = [
        'letter' => 'Letter',
        'guest_reply' => 'Reply to a guest (text only, never sent)',
        'notice' => 'Notice',
        'report' => 'Report',
        'contract' => 'Contract or agreement (draft)',
        'wording' => 'Payslip or invoice wording',
    ];

    /** Kinds only a person who manages the account (owner level) may ask for. */
    public const MANAGER_KINDS = ['contract'];

    private function accountId(): ?string
    {
        return app(TenantContext::class)->accountId();
    }

    private function propertyId(): ?string
    {
        $p = app(TenantContext::class)->propertyId();
        return is_string($p) && $p !== '' ? $p : null;
    }

    public function mayWrite(User $u, string $kind): bool
    {
        $agent = app(AgentService::class);
        if (!isset(self::KINDS[$kind]) || !$agent->allowed($u)) {
            return false;
        }
        return !in_array($kind, self::MANAGER_KINDS, true) || $agent->mayManage($u);
    }

    /** The kinds this person may ask for. */
    public function kinds(User $u): array
    {
        $out = [];
        foreach (self::KINDS as $k => $label) {
            if ($this->mayWrite($u, $k)) {
                $out[$k] = $label;
            }
        }
        return $out;
    }

    public function toolDefinition(User $u): ?array
    {
        $kinds = $this->kinds($u);
        if (!$kinds) {
            return null;
        }
        return [
            'name' => 'write_document',
            'description' => 'Write the text of a document and save it in the person\'s own list "My documents", where they check, edit and print it. This sends NOTHING. Kinds: ' . implode('; ', array_map(fn ($k, $l) => $k . ' = ' . $l, array_keys($kinds), $kinds)) . '. Write plain text with short paragraphs separated by a blank line. Put every detail you do not know (names, dates, amounts, room numbers) in [square brackets]. Never invent facts, prices or legal terms. No markdown symbols.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'kind' => ['type' => 'string', 'enum' => array_keys($kinds)],
                    'title' => ['type' => 'string', 'description' => 'Short title or subject line.'],
                    'body' => ['type' => 'string', 'description' => 'The full text of the document.'],
                ],
                'required' => ['kind', 'title', 'body'],
            ],
        ];
    }

    private function tidy(string $s, int $max, bool $multiline): string
    {
        $s = strip_tags($s);
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s) ?? $s;
        $s = str_replace(["\r\n", "\r"], "\n", $s);
        if (!$multiline) {
            $s = preg_replace('/\s+/', ' ', $s) ?? $s;
        } else {
            $s = preg_replace("/\n{3,}/", "\n\n", $s) ?? $s;
        }
        return trim(mb_substr($s, 0, $max));
    }

    public function countOf(User $u): int
    {
        $acc = $this->accountId();
        return $acc ? (int) DB::table('agent_documents')->where('hotel_account_id', $acc)->where('user_id', $u->id)->count() : 0;
    }

    /** @return array{ok:bool,error?:string,document?:array} */
    public function save(User $u, ?string $conversationId, string $kind, string $title, string $body): array
    {
        $acc = $this->accountId();
        if (!$acc || !app(AgentService::class)->allowed($u)) {
            return ['ok' => false, 'error' => 'Your role may not use the assistant.'];
        }
        if (!isset(self::KINDS[$kind])) {
            return ['ok' => false, 'error' => 'Unknown kind of document.'];
        }
        if (!$this->mayWrite($u, $kind)) {
            return ['ok' => false, 'error' => 'Only an owner of the account may ask for this kind of document.'];
        }
        $title = $this->tidy($title, self::MAX_TITLE, false);
        if (mb_strlen($body) > self::MAX_BODY) {
            return ['ok' => false, 'error' => 'The text is longer than ' . self::MAX_BODY . ' characters. Ask for a shorter document or for it in parts.'];
        }
        $body = $this->tidy($body, self::MAX_BODY, true);
        if ($title === '' || $body === '') {
            return ['ok' => false, 'error' => 'A document needs a title and some text.'];
        }
        if ($this->countOf($u) >= self::MAX_DOCS) {
            return ['ok' => false, 'error' => 'You already have ' . self::MAX_DOCS . ' documents. Delete some in My documents first.'];
        }
        $id = (string) Str::uuid();
        $now = gmdate('Y-m-d H:i:s');
        DB::table('agent_documents')->insert([
            'id' => $id, 'hotel_account_id' => $acc, 'property_id' => $this->propertyId(), 'user_id' => $u->id,
            'conversation_id' => $conversationId, 'kind' => $kind, 'title' => $title, 'body' => $body, 'created_at' => $now, 'updated_at' => $now,
        ]);
        app(AuditService::class)->log('agent.document.created', null, ['kind' => $kind, 'characters' => mb_strlen($body)], $acc, $this->propertyId());
        return ['ok' => true, 'document' => $this->card($this->row($u, $id))];
    }

    private function row(User $u, string $id): ?object
    {
        $acc = $this->accountId();
        if (!$acc || !Str::isUuid($id)) {
            return null;
        }
        return DB::table('agent_documents')->where('id', $id)->where('hotel_account_id', $acc)->where('user_id', $u->id)->first() ?: null;
    }

    /** One of the person's own documents as an array, or null. */
    public function find(User $u, string $id): ?array
    {
        $r = $this->row($u, $id);
        return $r ? $this->card($r, true) : null;
    }

    public function card(?object $r, bool $full = false): array
    {
        if (!$r) {
            return [];
        }
        $body = (string) $r->body;
        $edit = $print = null;
        try {
            $edit = route('agent.document', [$r->id], false);
            $print = route('agent.document.print', [$r->id], false);
        } catch (\Throwable $e) {
        }
        return [
            'id' => (string) $r->id, 'kind' => (string) $r->kind, 'kind_label' => self::KINDS[$r->kind] ?? (string) $r->kind,
            'title' => (string) $r->title, 'body' => $full ? $body : mb_substr($body, 0, 300) . (mb_strlen($body) > 300 ? '...' : ''),
            'created_at' => (string) $r->created_at, 'updated_at' => (string) $r->updated_at, 'url' => $edit, 'print_url' => $print,
        ];
    }

    public function listFor(User $u): array
    {
        $acc = $this->accountId();
        if (!$acc) {
            return [];
        }
        $rows = DB::table('agent_documents')->where('hotel_account_id', $acc)->where('user_id', $u->id)->orderByDesc('created_at')->limit(100)->get()->all();
        return array_map(fn ($r) => $this->card($r), $rows);
    }

    /** @return array{ok:bool,error?:string} */
    public function update(User $u, string $id, string $title, string $body): array
    {
        $r = $this->row($u, $id);
        if (!$r || !app(AgentService::class)->allowed($u)) {
            return ['ok' => false, 'error' => 'That document was not found.'];
        }
        if (mb_strlen($body) > self::MAX_BODY) {
            return ['ok' => false, 'error' => 'The text is longer than ' . self::MAX_BODY . ' characters.'];
        }
        $title = $this->tidy($title, self::MAX_TITLE, false);
        $body = $this->tidy($body, self::MAX_BODY, true);
        if ($title === '' || $body === '') {
            return ['ok' => false, 'error' => 'A document needs a title and some text.'];
        }
        DB::table('agent_documents')->where('id', $r->id)->update(['title' => $title, 'body' => $body, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        app(AuditService::class)->log('agent.document.edited', null, ['kind' => $r->kind], $this->accountId(), $this->propertyId());
        return ['ok' => true];
    }

    public function delete(User $u, string $id): bool
    {
        $r = $this->row($u, $id);
        if (!$r) {
            return false;
        }
        DB::table('agent_documents')->where('id', $r->id)->delete();
        app(AuditService::class)->log('agent.document.deleted', null, ['kind' => $r->kind], $this->accountId(), $this->propertyId());
        return true;
    }

    /**
     * Test mode (no AI key): a few phrases make a document from a fixed template with [brackets] to fill in.
     *   write a letter: <subject>      write a letter to <name>: <subject>      reply to guest: <what they asked>
     *   write a notice: <subject>      write a report: <subject>      write a contract: <subject>
     * @return array{ok:bool,text:string,document?:array}|null  null when the text is not one of these phrases.
     */
    public function quick(User $u, ?string $conversationId, string $q): ?array
    {
        $hotel = (string) (app(DocumentService::class)->header($u)['name'] ?? 'the hotel');
        $kind = $title = $body = null;
        if (preg_match('/^\s*reply to (?:a |the )?guest\s*[:\-]\s*(.{3,300}?)\s*$/i', $q, $m)) {
            $kind = 'guest_reply';
            $title = 'Reply to guest: ' . mb_substr($m[1], 0, 80);
            $body = "Dear [Guest name],\n\nThank you for contacting " . $hotel . ' about ' . $m[1] . ".\n\n[Write the answer here.]\n\nPlease let us know if we can help with anything else.\n\nKind regards,\n[Your name]\n[Position]\n" . $hotel;
        } elseif (preg_match('/^\s*write (?:a |an )?letter(?: to ([^:\-]{2,60}?))?\s*[:\-]\s*(.{3,300}?)\s*$/i', $q, $m)) {
            $kind = 'letter';
            $title = mb_substr($m[2], 0, 120);
            $body = 'Dear ' . (trim((string) ($m[1] ?? '')) !== '' ? trim($m[1]) : '[Name]') . ",\n\nRe: " . $m[2] . "\n\n[Write the letter here.]\n\nYours sincerely,\n[Your name]\n[Position]\n" . $hotel;
        } elseif (preg_match('/^\s*write (?:a |an )?(notice|report|contract)\s*[:\-]\s*(.{3,300}?)\s*$/i', $q, $m)) {
            $kind = strtolower($m[1]);
            $title = ucfirst($kind) . ': ' . mb_substr($m[2], 0, 120);
            $bodies = [
                'notice' => "NOTICE\n\n" . $m[2] . "\n\nDate: [date]\nApplies to: [who]\n\n[Write the details here.]\n\nIssued by: [Your name], [Position]",
                'report' => "REPORT\n\nSubject: " . $m[2] . "\nPeriod: [dates]\nPrepared by: [Your name]\n\n1. Summary\n[Write here.]\n\n2. Findings\n[Write here.]\n\n3. Actions\n[Write here.]",
                'contract' => "AGREEMENT (DRAFT)\n\nSubject: " . $m[2] . "\n\nBetween: " . $hotel . " and [Other party]\nStart date: [date]\n\n1. Scope\n[Write here.]\n\n2. Payment\n[Write here.]\n\n3. Term and ending\n[Write here.]\n\nThis draft must be checked by a lawyer before use.\n\nSigned: [Name], [Position]    Date: [date]",
            ];
            $body = $bodies[$kind];
        }
        if ($kind === null) {
            return null;
        }
        $r = $this->save($u, $conversationId, $kind, (string) $title, (string) $body);
        if (!$r['ok']) {
            return ['ok' => false, 'text' => 'Test mode: I could not prepare that document. ' . $r['error']];
        }
        return ['ok' => true, 'text' => 'Test mode: I prepared a document from a template. It is in My documents: check it, fill in the [brackets], then print or copy it. Nothing was sent to anyone.', 'document' => $r['document']];
    }
}
