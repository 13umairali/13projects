<?php
// Dahiinn P11.S1 ID-0008 LOCKED R2
// Dahiinn P10.S3 ID-0009 LOCKED R2 (Dahiinn Assistant: drafts the person approves)

namespace App\Services;

use App\Models\User;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Drafts (sub-phase 10.3). The Assistant may PREPARE a record, but a draft is only text in the agent_drafts table.
 * Nothing reaches the hotel data until the person who asked presses Approve. Then the record is saved through the same
 * validation and save code the forms use, as that person, with that person's rights, after the section and the
 * permission are checked again. A draft can be approved once, only by its owner, only within 7 days, only at the property it was made for.
 *
 * Only low-risk registers are allowed (a fixed list): reminders, housekeeping tasks and work orders. No money, no people, no reservations,
 * no staff, no accounts. Only the fields named below can be filled; every other field (status, number, cost ...) is ignored.
 */
class AgentDraftService
{
    public const MAX_PENDING = 20;
    public const EXPIRES_DAYS = 7;
    public const MAX_VALUE = 1000;

    /** register => fields the Assistant may fill, and the values used when it leaves one out. */
    public const REGISTERS = [
        'team_reminders' => ['fields' => ['title', 'details', 'due_date', 'repeat'], 'defaults' => ['repeat' => 'none'], 'room' => null],
        'hk_tasks' => ['fields' => ['room', 'task_type', 'priority', 'assigned_to', 'due', 'notes'], 'defaults' => ['priority' => 'normal'], 'room' => 'room'],
        'work_orders' => ['fields' => ['title', 'description', 'priority', 'category', 'room', 'location', 'due_date'], 'defaults' => ['priority' => 'normal', 'category' => 'general'], 'room' => 'room'],
    ];

    private function accountId(): ?string
    {
        return app(TenantContext::class)->accountId();
    }

    private function propertyId(): ?string
    {
        $p = app(TenantContext::class)->propertyId();
        return is_string($p) && $p !== '' ? $p : null;
    }

    /** The register definition when it is on the list, else null. */
    private function reg(string $key): ?array
    {
        if (!isset(self::REGISTERS[$key]) || !Registers::has($key)) {
            return null;
        }
        return Registers::get($key);
    }

    /** True when the section is on for this person and they may add records to it. */
    public function mayAdd(User $u, string $key): bool
    {
        $reg = $this->reg($key);
        if (!$reg) {
            return false;
        }
        if (app(FeatureService::class)->denial($u, $reg['module'], $reg['module'] . '.' . $reg['feature']) !== null) {
            return false;
        }
        return app(PermissionService::class)->can($u, $reg['screen'], 'add');
    }

    /** register key => [label, fields] for the registers this person may prepare drafts for. */
    public function catalogue(User $u): array
    {
        $out = [];
        foreach (array_keys(self::REGISTERS) as $key) {
            if (!$this->mayAdd($u, $key)) {
                continue;
            }
            $reg = $this->reg($key);
            $fields = [];
            foreach ($reg['parsed'] as $f) {
                if (in_array($f['name'], self::REGISTERS[$key]['fields'], true) && empty($f['hidden'])) {
                    $fields[$f['name']] = ['label' => $f['label'], 'type' => $f['type'], 'required' => (bool) $f['required'], 'options' => $f['options'] ?? []];
                }
            }
            $out[$key] = ['label' => (string) $reg['label'], 'singular' => (string) $reg['singular'], 'fields' => $fields];
        }
        return $out;
    }

    /** The tool the model gets. Empty when this person may prepare nothing. */
    public function toolDefinition(User $u): ?array
    {
        $cat = $this->catalogue($u);
        if (!$cat) {
            return null;
        }
        $lines = [];
        foreach ($cat as $key => $c) {
            $names = [];
            foreach ($c['fields'] as $n => $f) {
                $opts = $f['options'] ? ' (one of: ' . implode(', ', array_keys($f['options'])) . ')' : ($f['type'] === 'date' ? ' (YYYY-MM-DD)' : '');
                $names[] = $n . ($f['required'] ? '*' : '') . $opts;
            }
            $lines[] = $key . ' = ' . $c['label'] . ' [' . implode('; ', $names) . ']';
        }
        return [
            'name' => 'propose_record',
            'description' => 'Prepare a draft record for the person to approve. This does NOT save anything: the person must press Approve. Use it only when the person asks you to add or create something. Registers and fields (* = required): ' . implode(' | ', $lines) . '. For a room give the room number as text.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'register' => ['type' => 'string', 'enum' => array_keys($cat)],
                    'fields' => ['type' => 'object', 'description' => 'Field name => text value.', 'additionalProperties' => ['type' => 'string']],
                    'summary' => ['type' => 'string', 'description' => 'One short sentence saying what the draft is.'],
                ],
                'required' => ['register', 'fields'],
            ],
        ];
    }

    private function tidy($v, int $max = self::MAX_VALUE): string
    {
        if (!is_scalar($v)) {
            return '';
        }
        $s = strip_tags((string) $v);
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s) ?? $s;
        return trim(mb_substr($s, 0, $max));
    }

    /** Turns the stored text into what the form code expects: the room number becomes the room's id, a select label becomes its key. Returns [input, error]. */
    private function resolve(array $reg, string $key, array $values): array
    {
        $input = $values;
        $roomField = self::REGISTERS[$key]['room'] ?? null;
        if ($roomField && isset($input[$roomField]) && $input[$roomField] !== '') {
            $wanted = mb_strtolower(trim((string) $input[$roomField]));
            $found = null;
            foreach (app(RecordService::class)->choices('rooms') as $id => $t) {
                if (mb_strtolower((string) $t) === $wanted) {
                    $found = (string) $id;
                    break;
                }
            }
            if ($found === null) {
                return [[], 'Room "' . mb_substr((string) $input[$roomField], 0, 30) . '" was not found at this property.'];
            }
            $input[$roomField] = $found;
        }
        foreach ($reg['parsed'] as $f) {
            if ($f['type'] === 'select' && isset($input[$f['name']]) && $input[$f['name']] !== '' && !isset($f['options'][$input[$f['name']]])) {
                foreach ($f['options'] as $k => $label) {
                    if (mb_strtolower($label) === mb_strtolower((string) $input[$f['name']])) {
                        $input[$f['name']] = (string) $k;
                    }
                }
            }
        }
        return [$input, null];
    }

    /** Checks the values exactly as the form would, without saving. Returns an error text or null. */
    private function check(array $reg, string $key, array $values): ?string
    {
        [$input, $err] = $this->resolve($reg, $key, $values);
        if ($err) {
            return $err;
        }
        try {
            app(RecordService::class)->validate($reg, $input, true);
        } catch (ValidationException $e) {
            return mb_substr(implode(' ', $e->validator->errors()->all()), 0, 300);
        }
        return null;
    }

    public function pendingCount(User $u): int
    {
        $acc = $this->accountId();
        return $acc ? (int) DB::table('agent_drafts')->where('hotel_account_id', $acc)->where('user_id', $u->id)->where('status', 'pending')->count() : 0;
    }

    /**
     * Stores a draft. Never writes a record.
     * @return array{ok:bool,error?:string,draft?:array}
     */
    public function propose(User $u, ?string $conversationId, string $register, array $fields, string $summary = ''): array
    {
        $acc = $this->accountId();
        $agent = app(AgentService::class);
        if (!$acc || !$agent->allowed($u)) {
            return ['ok' => false, 'error' => 'Your role may not use the assistant.'];
        }
        $reg = $this->reg($register);
        if (!$reg || !$this->mayAdd($u, $register)) {
            return ['ok' => false, 'error' => 'A draft cannot be prepared for "' . mb_substr($register, 0, 40) . '". Either it is not on the list of safe sections, or this person may not add records there.'];
        }
        if (!empty($reg['needs_property']) && $this->propertyId() === null) {
            return ['ok' => false, 'error' => 'Choose a property first (top bar), then ask again. This section belongs to one property.'];
        }
        if ($this->pendingCount($u) >= self::MAX_PENDING) {
            return ['ok' => false, 'error' => 'There are already ' . self::MAX_PENDING . ' drafts waiting. Approve or reject some first.'];
        }
        $spec = self::REGISTERS[$register];
        $clean = [];
        foreach ($spec['fields'] as $n) {
            $v = $this->tidy($fields[$n] ?? '');
            if ($v === '' && isset($spec['defaults'][$n])) {
                $v = (string) $spec['defaults'][$n];
            }
            if ($v !== '') {
                $clean[$n] = $v;
            }
        }
        $err = $this->check($reg, $register, $clean);
        if ($err) {
            return ['ok' => false, 'error' => $err];
        }
        $id = (string) Str::uuid();
        $now = gmdate('Y-m-d H:i:s');
        DB::table('agent_drafts')->insert([
            'id' => $id, 'hotel_account_id' => $acc, 'property_id' => $this->propertyId(), 'user_id' => $u->id,
            'conversation_id' => $conversationId, 'register' => $register, 'summary' => $this->tidy($summary, 300),
            'payload' => json_encode($clean, JSON_UNESCAPED_UNICODE), 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now,
        ]);
        app(AuditService::class)->log('agent.draft.proposed', null, ['register' => $register, 'fields' => array_keys($clean)], $acc, $this->propertyId());
        return ['ok' => true, 'draft' => $this->card($this->row($u, $id))];
    }

    private function row(User $u, string $id): ?object
    {
        $acc = $this->accountId();
        if (!$acc || !Str::isUuid($id)) {
            return null;
        }
        return DB::table('agent_drafts')->where('id', $id)->where('hotel_account_id', $acc)->where('user_id', $u->id)->first() ?: null;
    }

    /** What the page shows for one draft. */
    public function card(?object $row): array
    {
        if (!$row) {
            return [];
        }
        $reg = $this->reg((string) $row->register);
        $values = (array) json_decode((string) $row->payload, true);
        $lines = [];
        if ($reg) {
            foreach ($reg['parsed'] as $f) {
                if (isset($values[$f['name']]) && $values[$f['name']] !== '') {
                    $v = (string) $values[$f['name']];
                    $lines[] = [$f['label'], $f['type'] === 'select' ? ($f['options'][$v] ?? $v) : $v];
                }
            }
        }
        $url = null;
        try {
            $url = Route::has('reg.' . $row->register . '.index') ? route('reg.' . $row->register . '.index', [], false) : null;
        } catch (\Throwable $e) {
            $url = null;
        }
        return [
            'id' => (string) $row->id, 'register' => (string) $row->register, 'label' => $reg ? (string) $reg['label'] : (string) $row->register,
            'singular' => $reg ? (string) $reg['singular'] : 'record', 'summary' => (string) $row->summary, 'status' => (string) $row->status,
            'lines' => $lines, 'url' => $url, 'note' => (string) ($row->result_note ?? ''), 'created_at' => (string) $row->created_at,
        ];
    }

    /** The person's own drafts waiting for a decision. */
    public function pending(User $u): array
    {
        $acc = $this->accountId();
        if (!$acc) {
            return [];
        }
        $rows = DB::table('agent_drafts')->where('hotel_account_id', $acc)->where('user_id', $u->id)->where('status', 'pending')
            ->where('created_at', '>=', gmdate('Y-m-d H:i:s', time() - self::EXPIRES_DAYS * 86400))->orderBy('created_at')->limit(self::MAX_PENDING)->get()->all();
        return array_map(fn ($r) => $this->card($r), $rows);
    }

    /** The person's last 50 drafts, newest first. */
    public function history(User $u): array
    {
        $acc = $this->accountId();
        if (!$acc) {
            return [];
        }
        $rows = DB::table('agent_drafts')->where('hotel_account_id', $acc)->where('user_id', $u->id)->orderByDesc('created_at')->limit(50)->get()->all();
        return array_map(fn ($r) => $this->card($r), $rows);
    }

    /**
     * Approve or reject one of the person's own drafts.
     * @return array{ok:bool,error?:string,status?:string,card?:array}
     */
    public function decide(User $u, string $id, string $decision): array
    {
        $acc = $this->accountId();
        $agent = app(AgentService::class);
        if (!$acc || !$agent->allowed($u)) {
            return ['ok' => false, 'error' => 'Your role may not use the assistant.'];
        }
        if (in_array((string) ($agent->status($u)['code'] ?? ''), ['demo', 'off', 'plan'], true)) {
            return ['ok' => false, 'error' => 'The assistant is switched off, so drafts cannot be decided now.'];
        }
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return ['ok' => false, 'error' => 'Unknown decision.'];
        }
        $row = $this->row($u, $id);
        if (!$row) {
            return ['ok' => false, 'error' => 'That draft was not found.'];
        }
        if ($row->status !== 'pending') {
            return ['ok' => false, 'error' => 'That draft was already decided (' . $row->status . ').', 'card' => $this->card($row)];
        }
        $now = gmdate('Y-m-d H:i:s');
        if ($row->created_at < gmdate('Y-m-d H:i:s', time() - self::EXPIRES_DAYS * 86400)) {
            DB::table('agent_drafts')->where('id', $row->id)->where('status', 'pending')->update(['status' => 'expired', 'updated_at' => $now]);
            return ['ok' => false, 'error' => 'That draft is older than ' . self::EXPIRES_DAYS . ' days and has expired. Ask the assistant again.', 'card' => $this->card($this->row($u, $id))];
        }
        if ($decision === 'reject') {
            $n = DB::table('agent_drafts')->where('id', $row->id)->where('status', 'pending')->update(['status' => 'rejected', 'decided_by' => $u->id, 'decided_at' => $now, 'updated_at' => $now]);
            if (!$n) {
                return ['ok' => false, 'error' => 'That draft was already decided.'];
            }
            app(AuditService::class)->log('agent.draft.rejected', null, ['register' => $row->register], $acc, $row->property_id);
            return ['ok' => true, 'status' => 'rejected', 'card' => $this->card($this->row($u, $id))];
        }

        // Approve: every check is made again, now, for this person.
        $reg = $this->reg((string) $row->register);
        if (!$reg || !$this->mayAdd($u, (string) $row->register)) {
            return ['ok' => false, 'error' => 'You may no longer add records to this section, so the draft was not saved.'];
        }
        if (!empty($reg['needs_property']) && ($row->property_id === null || $this->propertyId() !== (string) $row->property_id)) {
            return ['ok' => false, 'error' => 'This draft was made for another property. Switch to that property (top bar) and approve it there.'];
        }
        $values = (array) json_decode((string) $row->payload, true);
        $spec = self::REGISTERS[$row->register];
        $values = array_intersect_key($values, array_flip($spec['fields']));
        [$input, $err] = $this->resolve($reg, (string) $row->register, $values);
        if ($err) {
            return ['ok' => false, 'error' => $err];
        }
        try {
            $svc = app(RecordService::class);
            $clean = $svc->validate($reg, $input, true);
            $claimed = DB::table('agent_drafts')->where('id', $row->id)->where('status', 'pending')->update(['status' => 'approving', 'updated_at' => $now]);
            if (!$claimed) {
                return ['ok' => false, 'error' => 'That draft was already decided.'];
            }
            try {
                $rec = $svc->save($reg, null, $clean, $u);
            } catch (\Throwable $e) {
                DB::table('agent_drafts')->where('id', $row->id)->update(['status' => 'pending', 'updated_at' => $now]);
                throw $e;
            }
        } catch (ValidationException $e) {
            return ['ok' => false, 'error' => mb_substr(implode(' ', $e->validator->errors()->all()), 0, 300)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'The record could not be saved. Nothing was changed. You can try again.'];
        }
        DB::table('agent_drafts')->where('id', $row->id)->update([
            'status' => 'approved', 'decided_by' => $u->id, 'decided_at' => $now, 'result_record_id' => $rec->id,
            'result_note' => mb_substr(ucfirst((string) $reg['singular']) . ' "' . $rec->title . '" was saved.', 0, 300), 'updated_at' => $now,
        ]);
        app(AuditService::class)->log('agent.draft.approved', null, ['register' => $row->register, 'record' => (string) $rec->id], $acc, $row->property_id);
        return ['ok' => true, 'status' => 'approved', 'card' => $this->card($this->row($u, $id))];
    }

    /**
     * Test mode (no AI key): a few plain phrases become drafts so the approval flow can be tried.
     *   remind me to <what> [on|by|for] [<YYYY-MM-DD>|today|tomorrow]      clean|deep clean|turndown|inspect room <number> [date]      work order: <problem> in|at <place>
     * @return array{ok:bool,text:string,draft?:array}|null  null when the text is not one of these phrases.
     */
    public function quick(User $u, ?string $conversationId, string $q): ?array
    {
        $date = function (string $s): string {
            if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $s, $m)) {
                return $m[1];
            }
            return stripos($s, 'tomorrow') !== false ? gmdate('Y-m-d', time() + 86400) : gmdate('Y-m-d');
        };
        $cat = $this->catalogue($u);
        $try = null;
        if (preg_match('/^\s*remind me (?:to|about)\s+(.+?)(?:\s+(?:(?:on|by|for)\s+)?(?:\d{4}-\d{2}-\d{2}|today|tomorrow))?\s*[.!]?\s*$/i', $q, $m)) {
            $try = ['team_reminders', ['title' => mb_substr($m[1], 0, 150), 'due_date' => $date($q)], 'Reminder: ' . mb_substr($m[1], 0, 80)];
        } elseif (preg_match('/^\s*(deep clean|clean|turndown|inspect)\w*\s+room\s+([A-Za-z0-9\-]{1,12})\b/i', $q, $m)) {
            $type = ['deep clean' => 'deep_clean', 'clean' => 'cleaning', 'turndown' => 'turndown', 'inspect' => 'inspection'][strtolower($m[1])] ?? 'other';
            $try = ['hk_tasks', ['room' => $m[2], 'task_type' => $type, 'due' => $date($q)], ucfirst(strtolower($m[1])) . ' room ' . $m[2]];
        } elseif (preg_match('/^\s*work order\s*[:\-]\s*(.{3,200}?)\s*$/i', $q, $m)) {
            $place = '';
            if (preg_match('/^(.+?)\s+(?:in|at|near)\s+(.{2,100})$/i', $m[1], $pm)) {
                $m[1] = $pm[1];
                $place = $pm[2];
            }
            $try = ['work_orders', ['title' => $m[1], 'location' => $place], 'Work order: ' . mb_substr($m[1], 0, 80)];
        }
        if (!$try) {
            return null;
        }
        if (!isset($cat[$try[0]])) {
            return ['ok' => false, 'text' => 'Test mode: I understood that, but you may not add records to that section, so no draft was prepared.'];
        }
        $r = $this->propose($u, $conversationId, $try[0], $try[1], $try[2]);
        if (!$r['ok']) {
            return ['ok' => false, 'text' => 'Test mode: I could not prepare that draft. ' . $r['error']];
        }
        return ['ok' => true, 'text' => 'Test mode: I prepared a draft. Nothing is saved yet. Press Approve to save it or Reject to throw it away.', 'draft' => $r['draft']];
    }
}
