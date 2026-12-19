<?php
// Dahiinn P5.S7 ID-0005 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Messages & Calls (sub-phase 5.7): chat, call log, notices and broadcasts, document transfer, reminders.
 *  - Chat: private messages between two people of the hotel account. It belongs to the property you work in. Every read names the two people, so nobody sees another thread.
 *  - Call log: calls in and out; a call can need a follow-up, closed with a button.
 *  - Notice: a draft is written, then sent to the bell of everybody (or of managers only). Sent notices cannot be edited.
 *  - Document transfer: tracks which paper or file goes from one department to another: sent -> received, or returned. No file is attached.
 *  - Reminder: a task with a day; done, snoozed or cancelled by buttons; a repeating one moves to its next day when done. Nothing runs by itself: "send me a bell message" is a button.
 */
class MessagesService
{
    public const DEPTS = ['front_office', 'housekeeping', 'kitchen', 'accounts', 'hr', 'maintenance', 'security', 'purchasing', 'management'];
    public const DOC_KINDS = ['invoice', 'contract', 'report', 'form', 'letter', 'other'];
    public const PURPOSES = ['booking_enquiry', 'complaint', 'room_service', 'wake_up', 'information', 'other'];
    public const REPEAT = ['none' => '', 'daily' => '+1 day', 'weekly' => '+7 day', 'monthly' => '+1 month'];

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    private function hr(): HrService
    {
        return app(HrService::class);
    }

    private function nowTime(): string
    {
        return date('H:i');
    }

    private function isTime(string $t): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
    }

    private function find(string $register, $id): ?Record
    {
        return $id === null || $id === '' ? null : Record::query()->where('register', $register)->find($id);
    }

    private function touch(Record $rec, array $changes, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => $rec->register, 'fields' => array_keys($changes), 'action' => $action], app(\App\Support\TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    private function make(string $register, ?string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        if ($propertyId !== null && $propertyId !== '') {
            $rec->property_id = $propertyId;
        }
        $rec->save();
        app(AuditService::class)->log('record.created', $rec, ['register' => $register, 'fields' => array_keys($data)], app(\App\Support\TenantContext::class)->accountId(), $propertyId);
        app(RecordService::class)->flushCache();
        return $rec;
    }

    private function keep(array $data, ?Record $rec, array $defaults): array
    {
        $old = $rec ? (array) $rec->data : [];
        foreach ($defaults as $k => $v) {
            $data[$k] = $old[$k] ?? $v;
        }
        return $data;
    }

    private function isDate(string $d): bool
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }

    private function accountId(): ?string
    {
        $a = app(\App\Support\TenantContext::class)->accountId();
        return $a === null ? null : (string) $a;
    }

    private function nameOf(User $u): string
    {
        return (string) ($u->name ?? $u->user_code ?? '');
    }

    /** Active people of this hotel account. @return \Illuminate\Support\Collection<int,User> */
    private function staff(): \Illuminate\Support\Collection
    {
        $acc = $this->accountId();
        return $acc === null ? collect() : User::query()->where('hotel_account_id', $acc)->where('status', 'active')->orderBy('name')->get();
    }

    /* ============================== chat ============================== */

    /** Everybody else, with the unread count from each and the time of the last message. @return array<int,array{user:User,unread:int,last:string}> */
    public function people(User $me): array
    {
        $unread = [];
        $last = [];
        foreach (Record::query()->where('register', 'chat_messages')->where(function ($q) use ($me) {
            $q->where('data->to', (string) $me->id)->orWhere('data->from', (string) $me->id);
        })->get() as $m) {
            $other = (string) ($m->data['from'] ?? '') === (string) $me->id ? (string) ($m->data['to'] ?? '') : (string) ($m->data['from'] ?? '');
            $at = (string) ($m->data['sent_at'] ?? '');
            if ($at > ($last[$other] ?? '')) {
                $last[$other] = $at;
            }
            if ((string) ($m->data['to'] ?? '') === (string) $me->id && (string) ($m->data['read_at'] ?? '') === '') {
                $unread[$other] = ($unread[$other] ?? 0) + 1;
            }
        }
        $out = [];
        foreach ($this->staff() as $u) {
            if ((string) $u->id === (string) $me->id) {
                continue;
            }
            $out[] = ['user' => $u, 'unread' => $unread[(string) $u->id] ?? 0, 'last' => $last[(string) $u->id] ?? ''];
        }
        usort($out, fn ($a, $b) => strcmp($b['last'], $a['last']) ?: strcmp((string) $a['user']->name, (string) $b['user']->name));
        return $out;
    }

    public function chatSend(User $from, string $toId, ?string $body): Record
    {
        $body = trim((string) $body);
        if ($body === '') {
            $this->fail('Write the message.');
        }
        if (mb_strlen($body) > 1000) {
            $this->fail('A message can have at most 1000 characters.');
        }
        if ($toId === (string) $from->id) {
            $this->fail('You cannot write to yourself.');
        }
        $to = $this->staff()->first(fn ($u) => (string) $u->id === $toId);
        if (!$to) {
            $this->fail('This person is not an active user of this hotel account.');
        }
        return $this->make('chat_messages', null, ['from' => (string) $from->id, 'to' => $toId, 'body' => $body, 'sent_at' => date('Y-m-d H:i'), 'read_at' => ''], mb_substr($body, 0, 60));
    }

    /** Messages between two people, oldest first. @return array<int,Record> */
    public function thread(User $me, string $otherId, int $limit = 100): array
    {
        $rows = Record::query()->where('register', 'chat_messages')->where(function ($q) use ($me, $otherId) {
            $q->where(fn ($a) => $a->where('data->from', (string) $me->id)->where('data->to', $otherId))
              ->orWhere(fn ($b) => $b->where('data->from', $otherId)->where('data->to', (string) $me->id));
        })->get()->sortBy(fn ($m) => (string) ($m->data['sent_at'] ?? '') . $m->created_at)->values();
        return $rows->slice(max(0, $rows->count() - $limit))->values()->all();
    }

    /** Marks what the other person wrote to me as read. Returns how many. */
    public function chatRead(User $me, string $otherId): int
    {
        $n = 0;
        foreach (Record::query()->where('register', 'chat_messages')->where('data->to', (string) $me->id)->where('data->from', $otherId)->get() as $m) {
            if ((string) ($m->data['read_at'] ?? '') === '') {
                $m->fill(['data' => array_merge((array) $m->data, ['read_at' => date('Y-m-d H:i')])])->save();
                $n++;
            }
        }
        if ($n > 0) {
            app(RecordService::class)->flushCache();
        }
        return $n;
    }

    public function unreadChat(User $me): int
    {
        return Record::query()->where('register', 'chat_messages')->where('data->to', (string) $me->id)->where('data->read_at', '')->count();
    }

    /* ============================== call log ============================== */

    public function checkCall(array $clean, ?Record $existing): void
    {
        if (!in_array($clean['direction'] ?? '', ['in', 'out'], true)) {
            $this->bad('direction', 'Choose incoming or outgoing.');
        }
        if (!in_array($clean['purpose'] ?? '', self::PURPOSES, true)) {
            $this->bad('purpose', 'Choose the purpose of the call.');
        }
        $d = trim((string) ($clean['call_date'] ?? ''));
        if ($d !== '' && !$this->isDate($d)) {
            $this->bad('call_date', 'Write the date as year-month-day.');
        }
        if ($d !== '' && $d > $this->today()) {
            $this->bad('call_date', 'A call cannot be on a day that has not come yet.');
        }
        $t = trim((string) ($clean['call_time'] ?? ''));
        if ($t !== '' && !$this->isTime($t)) {
            $this->bad('call_time', 'Write the time like 14:30.');
        }
        $m = trim((string) ($clean['duration_min'] ?? ''));
        if ($m !== '' && (!ctype_digit($m) || (int) $m > 600)) {
            $this->bad('duration_min', 'Write the minutes from 0 to 600.');
        }
        $f = (string) ($clean['follow_up'] ?? 'none');
        if (!in_array($f, ['none', 'needed', 'done'], true)) {
            $this->bad('follow_up', 'Choose the follow-up.');
        }
        if ($f === 'done' && !$existing) {
            $this->bad('follow_up', 'A new call cannot have its follow-up done already.');
        }
        if ($existing && ($existing->data['follow_up'] ?? '') === 'done' && $f !== 'done') {
            $this->bad('follow_up', 'This follow-up is already done.');
        }
        if ($f === 'done' && $existing && ($existing->data['follow_up'] ?? '') !== 'done') {
            $this->bad('follow_up', 'Use the "Follow-up done" button.');
        }
    }

    public function prepareCall(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['followed_on' => '', 'follow_note' => '']);
        if (trim((string) ($data['call_date'] ?? '')) === '') {
            $data['call_date'] = $this->today($by);
        }
        if (trim((string) ($data['call_time'] ?? '')) === '') {
            $data['call_time'] = $this->nowTime();
        }
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('call_log', 'CL');
        }
        return $data;
    }

    public function callDone(Record $c, ?string $note, User $by): void
    {
        if (($c->data['follow_up'] ?? '') !== 'needed') {
            $this->fail('This call does not need a follow-up (or it is already done).');
        }
        $this->touch($c, ['follow_up' => 'done', 'followed_on' => $this->today($by), 'follow_note' => mb_substr(trim((string) $note), 0, 190)], 'call_followup_done');
    }

    /* ============================== notices ============================== */

    public function checkNotice(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'draft') !== 'draft') {
            $this->bad('title', 'A notice that was sent cannot be changed.');
        }
        if (!in_array($clean['audience'] ?? '', ['all', 'managers'], true)) {
            $this->bad('audience', 'Choose who receives it.');
        }
        if (!in_array($clean['priority'] ?? '', ['normal', 'important'], true)) {
            $this->bad('priority', 'Choose the priority.');
        }
        if (mb_strlen(trim((string) ($clean['body'] ?? ''))) > 500) {
            $this->bad('body', 'A notice can have at most 500 characters (the bell shows 500).');
        }
    }

    public function prepareNotice(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'draft', 'sent_on' => '', 'recipients' => 0, 'sent_by' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('notices', 'NT');
        }
        return $data;
    }

    /** People who would get a notice. @return array<int,string> user ids */
    public function noticeAudience(Record $n): array
    {
        $out = [];
        foreach ($this->staff() as $u) {
            if (($n->data['audience'] ?? 'all') === 'managers' && (int) ($u->rank ?? 0) < 50) {
                continue;
            }
            $out[] = (string) $u->id;
        }
        return $out;
    }

    public function noticeSend(Record $n, User $by): int
    {
        if (($n->data['status'] ?? '') !== 'draft') {
            $this->fail('This notice was already sent.');
        }
        $ids = $this->noticeAudience($n);
        if ($ids === []) {
            $this->fail('Nobody would receive this notice.');
        }
        $sent = app(NotificationService::class)->send($ids, (string) ($n->data['title'] ?? 'Notice'), (string) ($n->data['body'] ?? ''), '/r/notices/' . $n->id, ($n->data['priority'] ?? '') === 'important' ? 'warn' : 'info', $this->accountId());
        $this->touch($n, ['status' => 'sent', 'sent_on' => $this->today($by), 'recipients' => $sent, 'sent_by' => $this->nameOf($by)], 'notice_sent');
        return $sent;
    }

    /* ============================== document transfer ============================== */

    public function checkTransfer(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'sent') !== 'sent') {
            $this->bad('title', 'Only a transfer that is still "sent" can be changed.');
        }
        foreach (['from_dept', 'to_dept'] as $f) {
            if (!in_array($clean[$f] ?? '', self::DEPTS, true)) {
                $this->bad($f, 'Choose the department.');
            }
        }
        if (($clean['from_dept'] ?? '') === ($clean['to_dept'] ?? '')) {
            $this->bad('to_dept', 'The document must go to a different department.');
        }
        if (!in_array($clean['kind'] ?? '', self::DOC_KINDS, true)) {
            $this->bad('kind', 'Choose the kind of document.');
        }
    }

    public function prepareTransfer(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'sent', 'sent_on' => '', 'sent_by' => '', 'received_on' => '', 'received_by' => '', 'return_reason' => '']);
        if (!$rec) {
            $data['sent_on'] = $this->today($by);
            $data['sent_by'] = $this->nameOf($by);
        }
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('doc_transfers', 'DT');
        }
        return $data;
    }

    public function docReceive(Record $d, User $by): void
    {
        if (($d->data['status'] ?? '') !== 'sent') {
            $this->fail('Only a document that is "sent" can be received.');
        }
        $this->touch($d, ['status' => 'received', 'received_on' => $this->today($by), 'received_by' => $this->nameOf($by)], 'doc_received');
    }

    public function docReturn(Record $d, ?string $reason, User $by): void
    {
        if (($d->data['status'] ?? '') !== 'sent') {
            $this->fail('Only a document that is "sent" can be returned.');
        }
        if (trim((string) $reason) === '') {
            $this->fail('Write why the document is returned.');
        }
        $this->touch($d, ['status' => 'returned', 'return_reason' => mb_substr(trim((string) $reason), 0, 190)], 'doc_returned');
    }

    public function docResend(Record $d, User $by): void
    {
        if (($d->data['status'] ?? '') !== 'returned') {
            $this->fail('Only a returned document can be sent again.');
        }
        $this->touch($d, ['status' => 'sent', 'sent_on' => $this->today($by), 'sent_by' => $this->nameOf($by), 'return_reason' => ''], 'doc_resent');
    }

    /** Documents that are sent and wait, by receiving department. @return array<string,array<int,Record>> */
    public function waiting(): array
    {
        $out = [];
        foreach (Record::query()->where('register', 'doc_transfers')->where('data->status', 'sent')->get() as $d) {
            $out[(string) ($d->data['to_dept'] ?? '')][] = $d;
        }
        ksort($out);
        return $out;
    }

    /* ============================== reminders ============================== */

    public function checkReminder(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'open') !== 'open') {
            $this->bad('title', 'Only an open reminder can be changed.');
        }
        $d = (string) ($clean['due_date'] ?? '');
        if (!$this->isDate($d)) {
            $this->bad('due_date', 'Write the date as year-month-day.');
        }
        if (!$existing && $d < $this->today()) {
            $this->bad('due_date', 'A new reminder cannot be for a day that is past.');
        }
        $t = trim((string) ($clean['due_time'] ?? ''));
        if ($t !== '' && !$this->isTime($t)) {
            $this->bad('due_time', 'Write the time like 14:30.');
        }
        if (!isset(self::REPEAT[$clean['repeat'] ?? ''])) {
            $this->bad('repeat', 'Choose how often it repeats.');
        }
    }

    public function prepareReminder(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'open', 'owner' => (string) $by->id, 'owner_name' => $this->nameOf($by), 'last_done' => '', 'notified_on' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('team_reminders', 'RM');
        }
        return $data;
    }

    private function nextDay(string $due, string $repeat, string $today): string
    {
        $step = self::REPEAT[$repeat] ?? '';
        $next = $due;
        $guard = 0;
        while ($next <= $today && $guard++ < 800) {
            $next = date('Y-m-d', strtotime($next . ' ' . $step));
        }
        return $next;
    }

    public function remDone(Record $r, User $by): void
    {
        if (($r->data['status'] ?? '') !== 'open') {
            $this->fail('Only an open reminder can be marked as done.');
        }
        $today = $this->today($by);
        $rep = (string) ($r->data['repeat'] ?? 'none');
        if ($rep === 'none') {
            $this->touch($r, ['status' => 'done', 'last_done' => $today], 'reminder_done');
            return;
        }
        $this->touch($r, ['due_date' => $this->nextDay((string) $r->data['due_date'], $rep, $today), 'last_done' => $today, 'notified_on' => ''], 'reminder_done');
    }

    public function remSnooze(Record $r, User $by): void
    {
        if (($r->data['status'] ?? '') !== 'open') {
            $this->fail('Only an open reminder can be moved.');
        }
        $today = $this->today($by);
        $from = max((string) $r->data['due_date'], $today);
        $this->touch($r, ['due_date' => date('Y-m-d', strtotime($from . ' +1 day')), 'notified_on' => ''], 'reminder_snoozed');
    }

    public function remCancel(Record $r, User $by): void
    {
        if (($r->data['status'] ?? '') !== 'open') {
            $this->fail('Only an open reminder can be cancelled.');
        }
        $this->touch($r, ['status' => 'cancelled'], 'reminder_cancelled');
    }

    /** Open reminders due today or earlier, oldest first. @return array<int,array{reminder:Record,overdue:bool,mine:bool}> */
    public function dueReminders(User $me, ?string $today = null): array
    {
        $today = $today ?? $this->today($me);
        $out = [];
        foreach (Record::query()->where('register', 'team_reminders')->where('data->status', 'open')->get() as $r) {
            $d = (string) ($r->data['due_date'] ?? '');
            if ($d === '' || $d > $today) {
                continue;
            }
            $out[] = ['reminder' => $r, 'overdue' => $d < $today, 'mine' => (string) ($r->data['owner'] ?? '') === (string) $me->id];
        }
        usort($out, fn ($a, $b) => strcmp((string) $a['reminder']->data['due_date'], (string) $b['reminder']->data['due_date']));
        return $out;
    }

    /** One bell message for each of MY reminders that are due and not yet announced today. Returns how many. */
    public function remNotify(User $me): int
    {
        $today = $this->today($me);
        $n = 0;
        foreach ($this->dueReminders($me, $today) as $row) {
            $r = $row['reminder'];
            if (!$row['mine'] || ($r->data['notified_on'] ?? '') === $today) {
                continue;
            }
            app(NotificationService::class)->send([(string) $me->id], 'Reminder: ' . (string) ($r->data['title'] ?? ''), (string) ($r->data['details'] ?? ''), '/messages/reminders', $row['overdue'] ? 'warn' : 'info', $this->accountId());
            $this->touch($r, ['notified_on' => $today], 'reminder_notified');
            $n++;
        }
        return $n;
    }

    /* ============================== dashboard ============================== */

    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        $calls = Record::query()->where('register', 'call_log')->get();
        return [
            'chat' => $by ? $this->unreadChat($by) : 0,
            'calls_today' => $calls->filter(fn ($c) => ($c->data['call_date'] ?? '') === $today)->count(),
            'follow_ups' => $calls->filter(fn ($c) => ($c->data['follow_up'] ?? '') === 'needed')->count(),
            'drafts' => Record::query()->where('register', 'notices')->where('data->status', 'draft')->count(),
            'docs' => Record::query()->where('register', 'doc_transfers')->where('data->status', 'sent')->count(),
            'reminders' => $by ? count($this->dueReminders($by, $today)) : 0,
        ];
    }
}
