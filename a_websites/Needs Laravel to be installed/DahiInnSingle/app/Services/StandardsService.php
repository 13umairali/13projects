<?php
// Dahiinn P7.S3 ID-0004 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Registers;
use Illuminate\Validation\ValidationException;

/**
 * Service Standards (sub-phase 7.3).
 *  - Standards: what service level a department promises (for example "Towels to a room: 15 minutes").
 *  - Timers: a real job is timed by hand (start and finish time) and compared with the standard's target minutes.
 *  - Checklists: lists of things to inspect (one per line).
 *  - Scores: an inspection of a checklist. Each ticked line counts; the score is ticked / total in percent.
 * Nothing here is automatic: people type or tick the figures.
 */
class StandardsService
{
    public const MAX_ITEMS = 50;

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function pid(): string
    {
        return app(ReservationService::class)->propertyFor();
    }

    private function find(string $register, $id): ?Record
    {
        return $id === null || $id === '' ? null : Record::query()->where('register', $register)->find($id);
    }

    private function keep(array $data, ?Record $rec, array $defaults): array
    {
        $old = $rec ? (array) $rec->data : [];
        foreach ($defaults as $k => $v) {
            $data[$k] = $old[$k] ?? $v;
        }
        return $data;
    }

    /** "HH:MM" to minutes after midnight, or null. */
    public static function clock(string $t): ?int
    {
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($t), $m)) {
            return null;
        }
        return (int) $m[1] * 60 + (int) $m[2];
    }

    /** The lines of a checklist (blank lines dropped). */
    public static function items(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '') {
                $out[] = $line;
            }
        }
        return $out;
    }

    /* ============================== register hooks ============================== */

    public function checkStandard(array $clean, ?Record $existing): void
    {
        if (mb_strlen(trim((string) ($clean['name'] ?? ''))) < 3) {
            $this->bad('name', 'Write the standard in at least 3 letters.');
        }
        $m = trim((string) ($clean['target_minutes'] ?? ''));
        if ($m !== '' && (!ctype_digit($m) || (int) $m < 1 || (int) $m > 1440)) {
            $this->bad('target_minutes', 'Target minutes: a whole number from 1 to 1440, or leave it blank.');
        }
    }

    public function checkTimer(array $clean, ?Record $existing): void
    {
        $std = $this->find('service_standards', $clean['standard'] ?? '');
        if (!$std) {
            $this->bad('standard', 'Choose a standard of this hotel.');
        }
        if (empty($std->data['target_minutes'])) {
            $this->bad('standard', 'This standard has no target minutes. Add them to the standard first.');
        }
        $a = self::clock((string) ($clean['started'] ?? ''));
        $b = self::clock((string) ($clean['finished'] ?? ''));
        if ($a === null) {
            $this->bad('started', 'Write the start time as hours:minutes, for example 14:05.');
        }
        if ($b === null) {
            $this->bad('finished', 'Write the finish time as hours:minutes, for example 14:20.');
        }
        if ($b < $a) {
            $this->bad('finished', 'The finish time must not be before the start time.');
        }
    }

    public function prepareTimer(array $data, ?Record $rec, User $by): array
    {
        $std = $this->find('service_standards', $data['standard'] ?? '');
        $target = (int) ($std->data['target_minutes'] ?? 0);
        $minutes = (self::clock((string) $data['finished']) ?? 0) - (self::clock((string) $data['started']) ?? 0);
        $data['minutes'] = $minutes;
        $data['target'] = $target;
        $data['result'] = ($target > 0 && $minutes <= $target) ? 'met' : 'missed';
        return $data;
    }

    public function checkChecklist(array $clean, ?Record $existing): void
    {
        if (mb_strlen(trim((string) ($clean['name'] ?? ''))) < 3) {
            $this->bad('name', 'Write the checklist name in at least 3 letters.');
        }
        $items = self::items((string) ($clean['items'] ?? ''));
        if (!$items) {
            $this->bad('items', 'Write at least one line to inspect (one line per item).');
        }
        if (count($items) > self::MAX_ITEMS) {
            $this->bad('items', 'A checklist can have up to ' . self::MAX_ITEMS . ' lines.');
        }
        foreach ($items as $i) {
            if (mb_strlen($i) > 120) {
                $this->bad('items', 'Each line can have up to 120 letters.');
            }
        }
    }

    public function checkScore(array $clean, ?Record $existing): void
    {
        if (!$this->find('standard_checklists', $clean['checklist'] ?? '')) {
            $this->bad('checklist', 'Choose a checklist of this hotel.');
        }
        $t = trim((string) ($clean['total'] ?? ''));
        $o = trim((string) ($clean['ok'] ?? ''));
        if (!ctype_digit($t) || (int) $t < 1 || (int) $t > 500) {
            $this->bad('total', 'Items inspected: a whole number from 1 to 500.');
        }
        if (!ctype_digit($o) || (int) $o > (int) $t) {
            $this->bad('ok', 'Items in order: a whole number, not more than the items inspected.');
        }
    }

    public function prepareScore(array $data, ?Record $rec, User $by): array
    {
        $data['percent'] = (int) round((int) $data['ok'] * 100 / max(1, (int) $data['total']));
        if (trim((string) ($data['inspector'] ?? '')) === '') {
            $data['inspector'] = (string) ($by->name ?? '');
        }
        return $data;
    }

    /* ============================== inspection ============================== */

    /** Saves one inspection: $ticked are the 0-based numbers of the lines that are in order. Returns the new score record. */
    public function inspect(string $checklistId, array $ticked, string $area, string $day, string $notes, User $by): Record
    {
        $list = $this->find('standard_checklists', $checklistId);
        if (!$list) {
            $this->fail('Choose the checklist.');
        }
        $items = self::items((string) ($list->data['items'] ?? ''));
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $day);
        if ($x === false || $x->format('Y-m-d') !== $day) {
            $this->fail('Write the date as year-month-day.');
        }
        $ok = [];
        foreach ($ticked as $n) {
            if (is_numeric($n) && (int) $n >= 0 && (int) $n < count($items)) {
                $ok[(int) $n] = true;
            }
        }
        $failed = [];
        foreach ($items as $i => $line) {
            if (!isset($ok[$i])) {
                $failed[] = $line;
            }
        }
        $svc = app(RecordService::class);
        $reg = Registers::get('service_scores');
        $input = ['checklist' => $checklistId, 'area' => $area, 'day' => $day, 'total' => (string) count($items), 'ok' => (string) count($ok), 'failed' => implode("\n", $failed), 'inspector' => (string) ($by->name ?? ''), 'notes' => $notes];
        $rec = $svc->save($reg, null, $svc->validate($reg, $input, true), $by);
        $svc->flushCache();
        return $rec;
    }

    /* ============================== scoreboard ============================== */

    /** Last $days days: per checklist the number of inspections and the average; per standard the timers met and missed. */
    public function board(string $from, int $days): array
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $from);
        if ($x === false || $x->format('Y-m-d') !== $from) {
            $this->fail('Write the first date as year-month-day.');
        }
        if ($days < 1 || $days > 366) {
            $this->fail('Write the number of days from 1 to 366.');
        }
        $to = $x->modify('+' . ($days - 1) . ' days')->format('Y-m-d');
        $pid = $this->pid();
        $lists = [];
        foreach (Record::query()->where('register', 'standard_checklists')->where('property_id', $pid)->get() as $c) {
            $lists[(string) $c->id] = ['name' => (string) $c->data['name'], 'runs' => 0, 'sum' => 0, 'last' => null, 'worst' => 101];
        }
        $all = ['runs' => 0, 'sum' => 0];
        foreach (Record::query()->where('register', 'service_scores')->where('property_id', $pid)->whereBetween('data->day', [$from, $to])->orderBy('data->day')->get() as $s) {
            $id = (string) ($s->data['checklist'] ?? '');
            if (!isset($lists[$id])) {
                continue;
            }
            $p = (int) $s->data['percent'];
            $lists[$id]['runs']++;
            $lists[$id]['sum'] += $p;
            $lists[$id]['last'] = $p;
            $lists[$id]['worst'] = min($lists[$id]['worst'], $p);
            $all['runs']++;
            $all['sum'] += $p;
        }
        $rows = [];
        foreach ($lists as $l) {
            $rows[] = ['name' => $l['name'], 'runs' => $l['runs'], 'average' => $l['runs'] ? (int) round($l['sum'] / $l['runs']) : null, 'last' => $l['last'], 'worst' => $l['runs'] ? $l['worst'] : null];
        }
        $std = [];
        foreach (Record::query()->where('register', 'service_standards')->where('property_id', $pid)->get() as $s) {
            $std[(string) $s->id] = ['name' => (string) $s->data['name'], 'target' => (int) ($s->data['target_minutes'] ?? 0), 'met' => 0, 'missed' => 0, 'sum' => 0];
        }
        foreach (Record::query()->where('register', 'service_timers')->where('property_id', $pid)->whereBetween('data->day', [$from, $to])->get() as $t) {
            $id = (string) ($t->data['standard'] ?? '');
            if (!isset($std[$id])) {
                continue;
            }
            $std[$id][($t->data['result'] ?? '') === 'met' ? 'met' : 'missed']++;
            $std[$id]['sum'] += (int) $t->data['minutes'];
        }
        $timers = [];
        foreach ($std as $s) {
            $n = $s['met'] + $s['missed'];
            $timers[] = ['name' => $s['name'], 'target' => $s['target'], 'count' => $n, 'met' => $s['met'], 'missed' => $s['missed'], 'met_percent' => $n ? (int) round($s['met'] * 100 / $n) : null, 'average_minutes' => $n ? (int) round($s['sum'] / $n) : null];
        }
        return ['to' => $to, 'checklists' => $rows, 'timers' => $timers, 'average' => $all['runs'] ? (int) round($all['sum'] / $all['runs']) : null, 'runs' => $all['runs']];
    }

    public function facts(): array
    {
        $q = fn (string $reg) => Record::query()->where('register', $reg)->where('data->active', true)->count();
        $today = now()->utc()->format('Y-m-d');
        $from = now()->utc()->modify('-29 days')->format('Y-m-d');
        $runs = 0;
        $sum = 0;
        foreach (Record::query()->where('register', 'service_scores')->whereBetween('data->day', [$from, $today])->get(['data']) as $r) {
            $runs++;
            $sum += (int) ($r->data['percent'] ?? 0);
        }
        return ['standards' => $q('service_standards'), 'checklists' => $q('standard_checklists'), 'runs' => $runs, 'average' => $runs ? (int) round($sum / $runs) : null,
            'timers' => Record::query()->where('register', 'service_timers')->where('data->day', $today)->count()];
    }
}
