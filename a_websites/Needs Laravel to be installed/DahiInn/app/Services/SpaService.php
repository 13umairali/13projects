<?php
// Dahiinn P7.S3 ID-0005 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Spa & Leisure (sub-phase 7.3).
 *  - Services: what is sold (minutes and price). Therapists: who gives it. Packages: several sessions sold together.
 *  - Bookings: guest, service, therapist, day and start time. The end time and the price come from the service.
 *    A therapist cannot be booked twice at the same time (cancelled bookings do not count).
 *  - The day schedule page shows the bookings of one day per therapist.
 * Not here: charging the guest's room folio (the price is only recorded), online booking by the guest.
 */
class SpaService
{
    public const STATUSES = ['booked', 'done', 'cancelled', 'no_show'];

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function pid(): string
    {
        return app(ReservationService::class)->propertyFor();
    }

    private function find(string $register, $id): ?Record
    {
        return $id === null || $id === '' ? null : Record::query()->where('register', $register)->find($id);
    }

    private function isDate(string $d): bool
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }

    public static function hhmm(int $m): string
    {
        return sprintf('%02d:%02d', intdiv($m, 60) % 24, $m % 60);
    }

    /* ============================== register hooks ============================== */

    public function checkService(array $clean, ?Record $existing): void
    {
        if (mb_strlen(trim((string) ($clean['name'] ?? ''))) < 3) {
            $this->bad('name', 'Write the service name in at least 3 letters.');
        }
        $m = trim((string) ($clean['minutes'] ?? ''));
        if (!ctype_digit($m) || (int) $m < 5 || (int) $m > 480) {
            $this->bad('minutes', 'Minutes: a whole number from 5 to 480.');
        }
    }

    public function checkTherapist(array $clean, ?Record $existing): void
    {
        if (mb_strlen(trim((string) ($clean['name'] ?? ''))) < 2) {
            $this->bad('name', 'Write the therapist name.');
        }
    }

    public function checkPackage(array $clean, ?Record $existing): void
    {
        if (mb_strlen(trim((string) ($clean['name'] ?? ''))) < 3) {
            $this->bad('name', 'Write the package name in at least 3 letters.');
        }
        $s = trim((string) ($clean['sessions'] ?? ''));
        if (!ctype_digit($s) || (int) $s < 1 || (int) $s > 50) {
            $this->bad('sessions', 'Sessions: a whole number from 1 to 50.');
        }
        $v = trim((string) ($clean['valid_days'] ?? ''));
        if ($v !== '' && (!ctype_digit($v) || (int) $v < 1 || (int) $v > 730)) {
            $this->bad('valid_days', 'Valid days: a whole number from 1 to 730, or leave it blank.');
        }
    }

    public function checkBooking(array $clean, ?Record $existing): void
    {
        $svc = $this->find('spa_services', $clean['service'] ?? '');
        if (!$svc) {
            $this->bad('service', 'Choose a spa service of this hotel.');
        }
        $thr = $this->find('spa_therapists', $clean['therapist'] ?? '');
        if (!$thr) {
            $this->bad('therapist', 'Choose a therapist of this hotel.');
        }
        $changed = !$existing || (string) ($existing->data['service'] ?? '') !== (string) $clean['service'] || (string) ($existing->data['therapist'] ?? '') !== (string) $clean['therapist'];
        if ($changed && empty($svc->data['active'])) {
            $this->bad('service', 'This service is switched off.');
        }
        if ($changed && empty($thr->data['active'])) {
            $this->bad('therapist', 'This therapist is switched off.');
        }
        $day = trim((string) ($clean['day'] ?? ''));
        if (!$this->isDate($day)) {
            $this->bad('day', 'Write the day as year-month-day.');
        }
        $start = StandardsService::clock((string) ($clean['start'] ?? ''));
        if ($start === null) {
            $this->bad('start', 'Write the start time as hours:minutes, for example 15:30.');
        }
        $len = (int) ($svc->data['minutes'] ?? 0);
        if ($start + $len > 1440) {
            $this->bad('start', 'The treatment would end after midnight. Choose an earlier start.');
        }
        $status = (string) ($clean['status'] ?? 'booked');
        if (!in_array($status, self::STATUSES, true)) {
            $this->bad('status', 'Choose the status from the list.');
        }
        if (in_array($status, ['cancelled', 'no_show'], true)) {
            return;
        }
        $clash = $this->clash($this->pid(), (string) $clean['therapist'], $day, $start, $start + $len, $existing ? (string) $existing->id : null);
        if ($clash !== null) {
            $this->bad('start', 'This therapist is already booked from ' . $clash . '.');
        }
    }

    /** "HH:MM to HH:MM" of the first booking that overlaps, or null. */
    public function clash(string $pid, string $therapist, string $day, int $from, int $to, ?string $ignoreId): ?string
    {
        foreach (Record::query()->where('register', 'spa_bookings')->where('property_id', $pid)->where('data->therapist', $therapist)->where('data->day', $day)->get() as $b) {
            if ($ignoreId !== null && (string) $b->id === $ignoreId) {
                continue;
            }
            if (in_array($b->data['status'] ?? '', ['cancelled', 'no_show'], true)) {
                continue;
            }
            $a = StandardsService::clock((string) $b->data['start']);
            $z = $a + (int) ($b->data['minutes'] ?? 0);
            if ($a !== null && $from < $z && $a < $to) {
                return self::hhmm($a) . ' to ' . self::hhmm($z);
            }
        }
        return null;
    }

    public function prepareBooking(array $data, ?Record $rec, User $by): array
    {
        $old = $rec ? (array) $rec->data : [];
        $svc = $this->find('spa_services', $data['service'] ?? '');
        $same = $rec && (string) ($old['service'] ?? '') === (string) $data['service'];
        $data['minutes'] = $same ? (int) $old['minutes'] : (int) ($svc->data['minutes'] ?? 0);
        $data['price'] = $same ? (int) $old['price'] : (int) ($svc->data['price'] ?? 0);
        $s = StandardsService::clock((string) $data['start']) ?? 0;
        $data['end'] = self::hhmm($s + (int) $data['minutes']);
        $data['status'] = in_array($data['status'] ?? '', self::STATUSES, true) ? $data['status'] : 'booked';
        return $data;
    }

    /* ============================== day schedule ============================== */

    /** One day: per therapist the bookings in time order, and the totals (cancelled and no-shows are listed but not counted). */
    public function day(string $day): array
    {
        if (!$this->isDate($day)) {
            $this->fail('Write the date as year-month-day.');
        }
        $pid = $this->pid();
        $names = [];
        foreach (Record::query()->where('register', 'spa_therapists')->where('property_id', $pid)->orderBy('title')->get() as $t) {
            $names[(string) $t->id] = (string) $t->data['name'];
        }
        $svc = [];
        foreach (Record::query()->where('register', 'spa_services')->where('property_id', $pid)->get() as $s) {
            $svc[(string) $s->id] = (string) $s->data['name'];
        }
        $by = [];
        $count = 0;
        $minor = 0;
        $done = 0;
        foreach (Record::query()->where('register', 'spa_bookings')->where('property_id', $pid)->where('data->day', $day)->get() as $b) {
            $d = (array) $b->data;
            $live = !in_array($d['status'] ?? '', ['cancelled', 'no_show'], true);
            $by[(string) ($d['therapist'] ?? '')][] = ['id' => (string) $b->id, 'start' => (string) $d['start'], 'end' => (string) $d['end'], 'guest' => (string) $d['guest_name'], 'room' => (string) ($d['room'] ?? ''),
                'service' => $svc[(string) ($d['service'] ?? '')] ?? '?', 'status' => (string) $d['status'], 'price' => (int) ($d['price'] ?? 0)];
            if ($live) {
                $count++;
                $minor += (int) ($d['price'] ?? 0);
            }
            if (($d['status'] ?? '') === 'done') {
                $done += (int) ($d['price'] ?? 0);
            }
        }
        $rows = [];
        foreach ($names as $id => $name) {
            $list = $by[$id] ?? [];
            usort($list, fn ($a, $b) => strcmp($a['start'], $b['start']));
            $rows[] = ['therapist' => $name, 'bookings' => $list];
        }
        return ['day' => $day, 'rows' => $rows, 'count' => $count, 'booked_value' => $minor, 'done_value' => $done];
    }

    public function facts(string $today): array
    {
        $count = 0;
        $value = 0;
        foreach (Record::query()->where('register', 'spa_bookings')->where('data->day', $today)->get(['data']) as $b) {
            if (!in_array($b->data['status'] ?? '', ['cancelled', 'no_show'], true)) {
                $count++;
                $value += (int) ($b->data['price'] ?? 0);
            }
        }
        return ['services' => Record::query()->where('register', 'spa_services')->where('data->active', true)->count(),
            'therapists' => Record::query()->where('register', 'spa_therapists')->where('data->active', true)->count(),
            'today' => $count, 'value' => $value];
    }
}
