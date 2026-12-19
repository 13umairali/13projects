<?php
// Dahiinn P11.S3 ID-0023 LOCKED R1
// Dahiinn P11.S3 ID-0050 LOCKED R1 (selfie attendance: pairing, the place check, punches, the HR day view, closing the day)

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * An employee installs the Dahiinn Attendance app on a phone or tablet. HR links the app to the person with a one-time code.
 * To check in or out the person takes a live selfie inside the hotel's circle (500 m by default). The SERVER checks the place, the shift and the clock;
 * nothing the phone says about time is trusted. The result is written into the ordinary Attendance register, so Payroll and Monthly attendance see it.
 */
class AttendanceService
{
    public const MANAGE_RANK = 70;
    public const CODE_HOURS = 24;
    public const MAX_DEVICES = 2;
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
    public const DEFAULTS = ['enabled' => 1, 'radius_m' => 500, 'accuracy_m' => 100, 'grace_min' => 10, 'early_min' => 60, 'weekly_off' => 7, 'default_start' => '09:00', 'default_end' => '17:00', 'keep_days' => 90];
    public const APK_REL = 'app-releases/dahiinn-attendance.apk';

    /** Only the self-test sets this, to test shifts at a fixed time. The app can never set it. */
    public ?\DateTimeImmutable $clock = null;

    private function ctx(): TenantContext
    {
        return app(TenantContext::class);
    }

    /* ============================== who may ============================== */

    public function allowed(?User $u): bool
    {
        if (!$u || !$this->ctx()->accountId()) {
            return false;
        }
        return app(FeatureService::class)->denial($u, 'hr', 'hr.attendance_rosters') === null && app(PermissionService::class)->can($u, 'mod_hr', 'view');
    }

    /** HR staff who may link phones, correct a day and close it. */
    public function mayManage(?User $u): bool
    {
        return $this->allowed($u) && app(PermissionService::class)->can($u, 'mod_hr', 'add');
    }

    /** Only senior staff may move the hotel's point or change the radius. */
    public function mayConfigure(?User $u): bool
    {
        return $this->mayManage($u) && (int) $u->rank >= self::MANAGE_RANK;
    }

    /* ============================== property, clock, settings ============================== */

    public function property(string $prop): ?object
    {
        return DB::table('properties')->where('id', $prop)->whereNull('deleted_at')->first(['id', 'hotel_account_id', 'name', 'latitude', 'longitude', 'timezone']);
    }

    /** @return array{0:string,1:string,2:\DateTimeImmutable} local date, local HH:MM and the moment (property time zone) */
    public function now(?object $p, ?\DateTimeImmutable $at = null): array
    {
        $tz = $p && in_array((string) $p->timezone, \DateTimeZone::listIdentifiers(), true) ? (string) $p->timezone : 'UTC';
        $n = ($at ?: $this->clock ?: new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($tz));
        return [$n->format('Y-m-d'), $n->format('H:i'), $n];
    }

    public function settings(string $prop): array
    {
        $r = DB::table('attendance_settings')->where('property_id', $prop)->first();
        if (!$r) {
            return self::DEFAULTS;
        }
        $out = [];
        foreach (self::DEFAULTS as $k => $d) {
            $out[$k] = is_int($d) ? (int) $r->{$k} : (string) $r->{$k};
        }
        return $out;
    }

    public function saveSettings(User $u, string $prop, array $in): array
    {
        if (!$this->mayConfigure($u) || !$this->ctx()->canAccessProperty($prop)) {
            return ['ok' => false, 'error' => 'Only a manager of this property may change these rules.'];
        }
        $p = $this->property($prop);
        if (!$p) {
            return ['ok' => false, 'error' => 'That property was not found.'];
        }
        $int = fn ($k, $lo, $hi) => isset($in[$k]) && is_numeric($in[$k]) && (int) $in[$k] >= $lo && (int) $in[$k] <= $hi ? (int) $in[$k] : null;
        $row = [
            'enabled' => !empty($in['enabled']) ? 1 : 0, 'radius_m' => $int('radius_m', 50, 2000), 'accuracy_m' => $int('accuracy_m', 20, 300),
            'grace_min' => $int('grace_min', 0, 60), 'early_min' => $int('early_min', 0, 180), 'weekly_off' => $int('weekly_off', 1, 7), 'keep_days' => $int('keep_days', 7, 365),
            'default_start' => trim((string) ($in['default_start'] ?? '')), 'default_end' => trim((string) ($in['default_end'] ?? '')),
        ];
        foreach (['radius_m' => 'The radius must be between 50 and 2000 metres.', 'accuracy_m' => 'The GPS accuracy limit must be between 20 and 300 metres.', 'grace_min' => 'The grace time must be between 0 and 60 minutes.', 'early_min' => 'The early check-in window must be between 0 and 180 minutes.', 'weekly_off' => 'Choose the weekly day off.', 'keep_days' => 'Keep selfies between 7 and 365 days.'] as $k => $msg) {
            if ($row[$k] === null) {
                return ['ok' => false, 'error' => $msg];
            }
        }
        foreach (['default_start', 'default_end'] as $k) {
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $row[$k])) {
                return ['ok' => false, 'error' => 'Write the standard shift times like 09:00.'];
            }
        }
        $old = $this->settings($prop);
        $now = now();
        $exists = DB::table('attendance_settings')->where('property_id', $prop)->exists();
        if ($exists) {
            DB::table('attendance_settings')->where('property_id', $prop)->update($row + ['updated_at' => $now]);
        } else {
            DB::table('attendance_settings')->insert($row + ['property_id' => $prop, 'hotel_account_id' => (string) $p->hotel_account_id, 'created_at' => $now, 'updated_at' => $now]);
        }
        app(AuditService::class)->log('attendance.settings.saved', null, ['before' => $old, 'after' => $row], (string) $p->hotel_account_id, $prop);
        return ['ok' => true];
    }

    public function saveLocation(User $u, string $prop, $lat, $lng): array
    {
        if (!$this->mayConfigure($u) || !$this->ctx()->canAccessProperty($prop)) {
            return ['ok' => false, 'error' => 'Only a manager of this property may set the hotel location.'];
        }
        if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180 || ((float) $lat == 0.0 && (float) $lng == 0.0)) {
            return ['ok' => false, 'error' => 'Write the latitude (between -90 and 90) and the longitude (between -180 and 180) of the hotel.'];
        }
        $p = $this->property($prop);
        if (!$p) {
            return ['ok' => false, 'error' => 'That property was not found.'];
        }
        DB::table('properties')->where('id', $prop)->update(['latitude' => round((float) $lat, 7), 'longitude' => round((float) $lng, 7), 'updated_at' => now()]);
        app(AuditService::class)->log('attendance.location.saved', null, ['lat' => round((float) $lat, 7), 'lng' => round((float) $lng, 7)], (string) $p->hotel_account_id, $prop);
        return ['ok' => true];
    }

    /* ============================== staff and weekly day off ============================== */

    /** Active staff of the selected property(ies), by name. @return array<int,Record> */
    public function staff(): array
    {
        return Record::query()->where('register', 'staff_members')->get()
            ->filter(fn ($s) => ($s->data['status'] ?? '') !== 'exited')
            ->sortBy(fn ($s) => mb_strtolower((string) ($s->data['name'] ?? '')))->values()->all();
    }

    private function staffOne(string $id): ?Record
    {
        $s = $id === '' ? null : Record::query()->where('register', 'staff_members')->find($id);
        return $s && ($s->data['status'] ?? '') !== 'exited' ? $s : null;
    }

    public function offDay(string $staffId, array $settings): int
    {
        $d = DB::table('attendance_staff_off')->where('staff_id', $staffId)->value('off_day');
        return $d ? (int) $d : (int) $settings['weekly_off'];
    }

    public function saveOffDays(User $u, string $prop, array $days): array
    {
        if (!$this->mayManage($u) || !$this->ctx()->canAccessProperty($prop)) {
            return ['ok' => false, 'error' => 'You may not change weekly days off.'];
        }
        $p = $this->property($prop);
        $set = $this->settings($prop);
        $n = 0;
        foreach ($this->staff() as $s) {
            $v = $days[(string) $s->id] ?? null;
            if ($v === null || !is_numeric($v) || (int) $v < 1 || (int) $v > 7) {
                continue;
            }
            if ($p && (string) $s->property_id !== $prop) {
                continue;
            }
            if ((int) $v === (int) $set['weekly_off']) {
                DB::table('attendance_staff_off')->where('staff_id', (string) $s->id)->delete();
            } else {
                $row = ['hotel_account_id' => (string) $p->hotel_account_id, 'property_id' => $prop, 'off_day' => (int) $v, 'updated_at' => now()];
                DB::table('attendance_staff_off')->updateOrInsert(['staff_id' => (string) $s->id], $row + ['created_at' => now()]);
            }
            $n++;
        }
        app(AuditService::class)->log('attendance.offdays.saved', null, ['people' => $n], $p ? (string) $p->hotel_account_id : null, $prop);
        return ['ok' => true];
    }

    /* ============================== link codes and phones ============================== */

    private static function normCode(string $c): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $c));
    }

    public function issueCode(User $u, string $prop, string $staffId): array
    {
        if (!$this->mayManage($u) || !$this->ctx()->canAccessProperty($prop)) {
            return ['ok' => false, 'error' => 'You may not link phones.'];
        }
        $s = $this->staffOne($staffId);
        $p = $this->property($prop);
        if (!$s || !$p || (string) $s->property_id !== $prop) {
            return ['ok' => false, 'error' => 'Choose a staff member of this property.'];
        }
        $acc = (string) $p->hotel_account_id;
        $paired = DB::table('attendance_devices')->where('staff_id', (string) $s->id)->whereNotNull('token_hash')->whereNull('revoked_at')->count();
        if ($paired >= self::MAX_DEVICES) {
            return ['ok' => false, 'error' => 'This person already has ' . self::MAX_DEVICES . ' linked phones. Unlink one first.'];
        }
        DB::table('attendance_devices')->where('staff_id', (string) $s->id)->whereNull('token_hash')->whereNull('revoked_at')->update(['revoked_at' => now(), 'code_hash' => null]);
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $expires = now()->addHours(self::CODE_HOURS);
        DB::table('attendance_devices')->insert([
            'id' => (string) Str::uuid(), 'hotel_account_id' => $acc, 'property_id' => $prop, 'staff_id' => (string) $s->id, 'staff_name' => mb_substr((string) ($s->data['name'] ?? ''), 0, 120),
            'issued_by' => (string) $u->id, 'code_hash' => hash('sha256', $code), 'code_expires_at' => $expires, 'created_at' => now(), 'updated_at' => now(),
        ]);
        app(AuditService::class)->log('attendance.code.issued', null, ['staff' => (string) $s->id], $acc, $prop);
        return ['ok' => true, 'code' => substr($code, 0, 4) . '-' . substr($code, 4), 'expires' => $expires->format('Y-m-d H:i') . ' UTC', 'name' => (string) ($s->data['name'] ?? '')];
    }

    public function devices(string $prop): array
    {
        return DB::table('attendance_devices')->where('property_id', $prop)->whereNull('revoked_at')->orderBy('staff_name')->orderBy('created_at')->get()->all();
    }

    public function revoke(User $u, string $id): bool
    {
        if (!$this->mayManage($u) || !Str::isUuid($id)) {
            return false;
        }
        $d = DB::table('attendance_devices')->where('id', $id)->where('hotel_account_id', (string) $this->ctx()->accountId())->first();
        if (!$d || !$this->ctx()->canAccessProperty((string) $d->property_id)) {
            return false;
        }
        DB::table('attendance_devices')->where('id', $id)->update(['revoked_at' => now(), 'token_hash' => null, 'code_hash' => null, 'updated_at' => now()]);
        app(AuditService::class)->log('attendance.device.revoked', null, ['staff' => $d->staff_id], (string) $d->hotel_account_id, (string) $d->property_id);
        return true;
    }

    /** The app trades its one-time code for a long secret key. The key is kept only as a hash here. */
    public function pair(string $code, string $label, bool $consent): array
    {
        $c = self::normCode($code);
        if (strlen($c) !== 8 || !$consent) {
            return ['status' => 422, 'error' => 'Enter the 8-character code from HR and accept the privacy notice.'];
        }
        $d = DB::table('attendance_devices')->where('code_hash', hash('sha256', $c))->whereNull('token_hash')->whereNull('revoked_at')->where('code_expires_at', '>', now())->first();
        if (!$d) {
            return ['status' => 404, 'error' => 'This code is not valid or has expired. Ask HR for a new one.'];
        }
        $token = bin2hex(random_bytes(32));
        $n = DB::table('attendance_devices')->where('id', $d->id)->whereNull('token_hash')->update([
            'token_hash' => hash('sha256', $token), 'code_hash' => null, 'code_expires_at' => null, 'label' => mb_substr(trim(strip_tags($label)), 0, 80),
            'paired_at' => now(), 'consented_at' => now(), 'last_seen_at' => now(), 'updated_at' => now(),
        ]);
        if ($n !== 1) {
            return ['status' => 404, 'error' => 'This code is not valid or has expired. Ask HR for a new one.'];
        }
        $p = $this->property((string) $d->property_id);
        $acc = DB::table('hotel_accounts')->where('id', $d->hotel_account_id)->value('name');
        app(AuditService::class)->log('attendance.device.paired', null, ['staff' => $d->staff_id, 'label' => mb_substr($label, 0, 80)], (string) $d->hotel_account_id, (string) $d->property_id);
        return ['status' => 200, 'token' => $token, 'staff' => (string) $d->staff_name, 'hotel' => (string) ($p->name ?? $acc ?? '')];
    }

    /** Opens the world of the person who linked this phone, so the ordinary HR code can read and write. @return array{ok:bool,status:int,error:string,d:?object,u:?User,p:?object,staff:?Record} */
    public function boot(?string $bearer): array
    {
        $bad = fn (int $s, string $m) => ['ok' => false, 'status' => $s, 'error' => $m, 'd' => null, 'u' => null, 'p' => null, 'staff' => null];
        $t = (string) $bearer;
        if (!preg_match('/^[a-f0-9]{64}$/', $t)) {
            return $bad(401, 'This phone is not linked. Open the app and link it again.');
        }
        $d = DB::table('attendance_devices')->where('token_hash', hash('sha256', $t))->whereNull('revoked_at')->first();
        if (!$d) {
            return $bad(401, 'This phone is not linked any more. Ask HR for a new code.');
        }
        $u = User::query()->find((string) $d->issued_by);
        if (!$u || (string) $u->status !== 'active' || (string) $u->hotel_account_id !== (string) $d->hotel_account_id) {
            return $bad(403, 'The HR login that linked this phone is not active. Ask HR to link it again.');
        }
        $this->ctx()->initForUser($u, null, (string) $d->property_id);
        app(RecordService::class)->flushCache();
        if ((string) $this->ctx()->propertyId() !== (string) $d->property_id) {
            return $bad(403, 'This phone no longer has access to the hotel. Ask HR to link it again.');
        }
        $p = $this->property((string) $d->property_id);
        $s = $this->staffOne((string) $d->staff_id);
        if (!$p || !$s) {
            return $bad(403, 'You are not on the active staff list. Ask HR.');
        }
        if (!(bool) $this->settings((string) $d->property_id)['enabled']) {
            return $bad(403, 'Selfie attendance is switched off for this hotel.');
        }
        DB::table('attendance_devices')->where('id', $d->id)->update(['last_seen_at' => now()]);
        return ['ok' => true, 'status' => 200, 'error' => '', 'd' => $d, 'u' => $u, 'p' => $p, 'staff' => $s];
    }

    public function unpair(object $d): void
    {
        DB::table('attendance_devices')->where('id', $d->id)->update(['revoked_at' => now(), 'token_hash' => null, 'updated_at' => now()]);
        app(AuditService::class)->log('attendance.device.unpaired', null, ['staff' => $d->staff_id], (string) $d->hotel_account_id, (string) $d->property_id);
    }

    /* ============================== the plan for a day ============================== */

    /** What this person is expected to do on a date. @return array{type:string,label:string,start:string,end:string,roster:bool,overnight:bool} */
    public function plan(string $staffId, string $date, array $set): array
    {
        $leave = Record::query()->where('register', 'leaves')->where('data->staff', $staffId)->where('data->status', 'approved')
            ->where('data->from_date', '<=', $date)->where('data->to_date', '>=', $date)->first();
        if ($leave) {
            return ['type' => 'leave', 'label' => 'On approved leave', 'start' => '', 'end' => '', 'roster' => false, 'overnight' => false];
        }
        $r = Record::query()->where('register', 'rosters')->where('data->staff', $staffId)->where('data->date', $date)->first();
        if ($r) {
            $shift = (string) ($r->data['shift'] ?? '');
            if ($shift === 'off') {
                return ['type' => 'off', 'label' => 'Day off (roster)', 'start' => '', 'end' => '', 'roster' => true, 'overnight' => false];
            }
            $def = HrPeopleService::SHIFTS[$shift] ?? [$set['default_start'], $set['default_end']];
            $st = trim((string) ($r->data['start'] ?? '')) !== '' ? trim((string) $r->data['start']) : $def[0];
            $en = trim((string) ($r->data['end'] ?? '')) !== '' ? trim((string) $r->data['end']) : $def[1];
            return ['type' => 'work', 'label' => ucfirst($shift) . ' shift ' . $st . '-' . $en, 'start' => $st, 'end' => $en, 'roster' => true, 'overnight' => $en <= $st];
        }
        $dow = (int) (new \DateTimeImmutable($date))->format('N');
        if ($dow === $this->offDay($staffId, $set)) {
            return ['type' => 'off', 'label' => 'Weekly day off', 'start' => '', 'end' => '', 'roster' => false, 'overnight' => false];
        }
        return ['type' => 'work', 'label' => 'Standard shift ' . $set['default_start'] . '-' . $set['default_end'], 'start' => $set['default_start'], 'end' => $set['default_end'], 'roster' => false, 'overnight' => $set['default_end'] <= $set['default_start']];
    }

    private static function mins(string $t): int
    {
        return ((int) substr($t, 0, 2)) * 60 + (int) substr($t, 3, 2);
    }

    public function attendanceFor(string $staffId, string $date): ?Record
    {
        return Record::query()->where('register', 'attendance')->where('data->staff', $staffId)->where('data->date', $date)->first();
    }

    /* ============================== what the phone shows ============================== */

    public function status(array $b): array
    {
        $prop = (string) $b['d']->property_id;
        $set = $this->settings($prop);
        [$date, $time] = $this->now($b['p']);
        $sid = (string) $b['staff']->id;
        $plan = $this->plan($sid, $date, $set);
        $rec = $this->attendanceFor($sid, $date);
        $open = null;
        if (!$rec || (string) ($rec->data['check_in'] ?? '') === '') {
            $y = (new \DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
            $yr = $this->attendanceFor($sid, $y);
            if ($yr && (string) ($yr->data['check_in'] ?? '') !== '' && (string) ($yr->data['check_out'] ?? '') === '') {
                $open = $yr;
            }
        }
        $in = $rec ? (string) ($rec->data['check_in'] ?? '') : '';
        $out = $rec ? (string) ($rec->data['check_out'] ?? '') : '';
        $next = null;
        $msg = '';
        if ($open) {
            $next = 'out';
            $msg = 'You checked in yesterday at ' . $open->data['check_in'] . ' and have not checked out.';
        } elseif ($in !== '' && $out === '') {
            $next = 'out';
            $msg = 'Checked in at ' . $in . '. Take a selfie to check out when your shift ends.';
        } elseif ($in !== '' && $out !== '') {
            $msg = 'Done for today: in ' . $in . ', out ' . $out . '.';
        } elseif ($plan['type'] === 'leave') {
            $msg = 'You are on approved leave today.';
        } elseif ($plan['type'] === 'off') {
            $msg = 'Today is your day off.';
        } else {
            $next = 'in';
            $msg = 'Take a selfie inside the hotel to check in.';
        }
        return [
            'ok' => true, 'name' => (string) ($b['staff']->data['name'] ?? ''), 'hotel' => (string) $b['p']->name, 'date' => $date, 'time' => $time,
            'plan' => $plan['label'], 'day_type' => $plan['type'], 'state' => $in === '' ? ($open ? 'in' : 'none') : ($out === '' ? 'in' : 'done'),
            'next' => $next, 'message' => $msg, 'status' => $rec ? (string) ($rec->data['status'] ?? '') : '', 'check_in' => $in, 'check_out' => $out,
            'radius_m' => (int) $set['radius_m'], 'accuracy_m' => (int) $set['accuracy_m'],
            'has_place' => $b['p']->latitude !== null && $b['p']->longitude !== null,
        ];
    }

    /* ============================== a punch ============================== */

    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000.0;
        $a = deg2rad($lat2 - $lat1);
        $b = deg2rad($lng2 - $lng1);
        $h = sin($a / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($b / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($h)));
    }

    private function reject(array $b, string $kind, string $reason, array $extra = []): array
    {
        $d = $b['d'];
        [$date, $time, $now] = $this->now($b['p']);
        $today = DB::table('attendance_punches')->where('staff_id', (string) $d->staff_id)->where('business_date', $date)->where('result', 'rejected')->count();
        if ($today < 30) {
            DB::table('attendance_punches')->insert([
                'id' => (string) Str::uuid(), 'hotel_account_id' => (string) $d->hotel_account_id, 'property_id' => (string) $d->property_id, 'staff_id' => (string) $d->staff_id,
                'device_id' => (string) $d->id, 'business_date' => $date, 'kind' => $kind, 'result' => 'rejected', 'reason' => mb_substr($reason, 0, 160),
                'punched_at' => now(), 'local_time' => $time, 'created_at' => now(), 'updated_at' => now(),
            ] + $extra);
        }
        return ['ok' => false, 'status' => 422, 'error' => $reason];
    }

    /** @param array<string,mixed> $in kind, lat, lng, accuracy, mock */
    public function punch(array $b, array $in, ?UploadedFile $selfie): array
    {
        $d = $b['d'];
        $prop = (string) $d->property_id;
        $acc = (string) $d->hotel_account_id;
        $kind = (string) ($in['kind'] ?? '');
        if (!in_array($kind, ['in', 'out'], true)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Choose check in or check out.'];
        }
        $set = $this->settings($prop);
        $p = $b['p'];
        if ($p->latitude === null || $p->longitude === null) {
            return ['ok' => false, 'status' => 422, 'error' => 'HR has not set the hotel location yet, so attendance cannot be checked.'];
        }
        $lat = $in['lat'] ?? null;
        $lng = $in['lng'] ?? null;
        $acr = $in['accuracy'] ?? null;
        if (!is_numeric($lat) || !is_numeric($lng) || !is_numeric($acr) || abs((float) $lat) > 90 || abs((float) $lng) > 180 || (float) $acr < 0 || (float) $acr > 100000) {
            return ['ok' => false, 'status' => 422, 'error' => 'Your location was not received. Switch on Location and try again.'];
        }
        $lat = (float) $lat;
        $lng = (float) $lng;
        $acr = (int) round((float) $acr);
        $mock = filter_var($in['mock'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $dist = (int) round(self::distance($lat, $lng, (float) $p->latitude, (float) $p->longitude));
        $geo = ['lat' => round($lat, 7), 'lng' => round($lng, 7), 'accuracy_m' => $acr, 'distance_m' => $dist, 'mock' => $mock ? 1 : 0];
        if ($mock) {
            return $this->reject($b, $kind, 'A fake (mock) location was detected, so this was not accepted.', $geo + ['flags' => 'mock']);
        }
        if ($acr > (int) $set['accuracy_m']) {
            return $this->reject($b, $kind, 'Your GPS is not accurate enough (about ' . $acr . ' m). Go near a window or outside and try again.', $geo);
        }
        if ($dist > (int) $set['radius_m']) {
            return $this->reject($b, $kind, 'You are about ' . $dist . ' m from the hotel. You must be within ' . $set['radius_m'] . ' m to check ' . ($kind === 'in' ? 'in' : 'out') . '.', $geo);
        }
        [$date, $time, $moment] = $this->now($p);
        $sid = (string) $d->staff_id;
        $plan = $this->plan($sid, $date, $set);
        $rec = $this->attendanceFor($sid, $date);
        $in0 = $rec ? (string) ($rec->data['check_in'] ?? '') : '';
        $out0 = $rec ? (string) ($rec->data['check_out'] ?? '') : '';
        $target = null;
        $status = 'present';
        $day = $date;
        if ($kind === 'in') {
            if ($in0 !== '') {
                return $this->reject($b, 'in', 'You already checked in today at ' . $in0 . '.', $geo);
            }
            if ($plan['type'] === 'leave') {
                return $this->reject($b, 'in', 'You are on approved leave today. Ask HR if you are working.', $geo);
            }
            if ($plan['type'] === 'off') {
                return $this->reject($b, 'in', 'Today is your day off. Ask HR to put you on the roster if you are working.', $geo);
            }
            $startM = self::mins($plan['start']);
            $nowM = self::mins($time);
            if ($nowM < $startM - (int) $set['early_min']) {
                $open = sprintf('%02d:%02d', intdiv(max(0, $startM - (int) $set['early_min']), 60), max(0, $startM - (int) $set['early_min']) % 60);
                return $this->reject($b, 'in', 'Check-in opens at ' . $open . ' for your shift (' . $plan['start'] . ').', $geo);
            }
            if (!$plan['overnight'] && $nowM >= self::mins($plan['end'])) {
                return $this->reject($b, 'in', 'Your shift ended at ' . $plan['end'] . '. Ask HR to record today.', $geo);
            }
            if ($nowM > $startM + (int) $set['grace_min']) {
                $status = 'late';
            }
        } else {
            if ($rec && $in0 !== '' && $out0 === '') {
                $target = $rec;
            } else {
                $y = (new \DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
                $yr = $this->attendanceFor($sid, $y);
                if ($yr && (string) ($yr->data['check_in'] ?? '') !== '' && (string) ($yr->data['check_out'] ?? '') === '') {
                    $target = $yr;
                    $day = $y;
                }
            }
            if (!$target) {
                return $this->reject($b, 'out', $out0 !== '' ? 'You already checked out today at ' . $out0 . '.' : 'There is no check-in to close. Check in first.', $geo);
            }
        }

        $stored = $this->storeSelfie($selfie, $acc, $prop);
        if (!$stored) {
            return $this->reject($b, $kind, 'The selfie was not received or is not a photo. Take a new selfie and try again.', $geo);
        }
        $flags = [];
        $repeat = DB::table('attendance_punches')->where('staff_id', $sid)->where('selfie_hash', $stored['hash'])->where('result', 'ok')->exists();
        if ($repeat) {
            $flags[] = 'repeat-selfie';
        }
        $slot = $sid . '|' . $day . '|' . $kind;
        $pid = (string) Str::uuid();
        try {
            DB::table('attendance_punches')->insert([
                'id' => $pid, 'hotel_account_id' => $acc, 'property_id' => $prop, 'staff_id' => $sid, 'device_id' => (string) $d->id, 'business_date' => $day, 'kind' => $kind, 'result' => 'ok',
                'punched_at' => now(), 'local_time' => $time, 'selfie_path' => $stored['path'], 'selfie_hash' => $stored['hash'], 'flags' => implode(',', $flags), 'slot' => $slot,
                'created_at' => now(), 'updated_at' => now(),
            ] + $geo);
        } catch (\Illuminate\Database\QueryException $e) {
            Storage::disk('local')->delete($stored['path']);
            return ['ok' => false, 'status' => 422, 'error' => 'This was already recorded.'];
        }

        try {
            if ($kind === 'in') {
                $this->writeRecord($b['u'], null, $sid, $date, $status, $time, '', 'Selfie check-in, ' . $dist . ' m from the hotel.');
                $msg = $status === 'late' ? 'Checked in at ' . $time . '. You are marked LATE.' : 'Checked in at ' . $time . '. You are marked PRESENT.';
            } else {
                $inT = (string) $target->data['check_in'];
                if ($day === $date && self::mins($time) <= self::mins($inT)) {
                    throw new \RuntimeException('Wait a minute and try again.');
                }
                $this->writeRecord($b['u'], $target, $sid, $day, (string) $target->data['status'], $inT, $time, trim((string) ($target->data['notes'] ?? '') . ' Selfie check-out, ' . $dist . ' m from the hotel.'));
                $msg = 'Checked out at ' . $time . '. Thank you.';
            }
        } catch (\Throwable $e) {
            DB::table('attendance_punches')->where('id', $pid)->delete();
            Storage::disk('local')->delete($stored['path']);
            $m = $e instanceof ValidationException ? collect($e->errors())->flatten()->first() : $e->getMessage();
            return ['ok' => false, 'status' => 422, 'error' => 'The attendance could not be saved: ' . $m];
        }
        return ['ok' => true, 'status' => 200, 'message' => $msg, 'time' => $time, 'date' => $date, 'distance_m' => $dist, 'status_now' => $status] + $this->status($b);
    }

    /** Writes the ordinary Attendance record (new, or the open one gets its check-out). */
    private function writeRecord(User $by, ?Record $rec, string $staffId, string $date, string $status, string $in, string $out, string $notes): Record
    {
        $reg = Registers::get('attendance');
        $svc = app(RecordService::class);
        $input = ['staff' => $staffId, 'date' => $date, 'status' => $status, 'check_in' => $in, 'check_out' => $out, 'notes' => $notes];
        $overnight = $rec !== null && $out !== '' && self::mins($out) <= self::mins($in);
        if ($overnight) {
            $input['check_out'] = '';                 // the true check-out and minutes are set below
        }
        // The values here are made by this service (an active person, a real date, a fixed status, times from the server clock), so the form's own checks are not repeated.
        $saved = $svc->save($reg, $rec, $input, $by);
        if ($overnight) {
            $minutes = (1440 - self::mins($in)) + self::mins($out);
            $saved->fill(['data' => array_merge((array) $saved->data, ['check_out' => $out, 'minutes' => $minutes])])->save();
        }
        return $saved;
    }

    /** Re-encodes the photo as a small JPEG (this also removes hidden camera data) and keeps it in private storage. @return array{path:string,hash:string}|null */
    private function storeSelfie(?UploadedFile $f, string $acc, string $prop): ?array
    {
        if (!$f || !$f->isValid() || $f->getSize() > 8 * 1024 * 1024 || !function_exists('imagecreatefromstring')) {
            return null;
        }
        $info = @getimagesize($f->getRealPath());
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) || $info[0] < 120 || $info[1] < 120 || $info[0] > 9000 || $info[1] > 9000) {
            return null;
        }
        $img = @imagecreatefromstring((string) file_get_contents($f->getRealPath()));
        if (!$img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $max = 720;
        if (max($w, $h) > $max) {
            $r = $max / max($w, $h);
            $n = imagecreatetruecolor((int) round($w * $r), (int) round($h * $r));
            imagecopyresampled($n, $img, 0, 0, 0, 0, imagesx($n), imagesy($n), $w, $h);
            imagedestroy($img);
            $img = $n;
        }
        ob_start();
        imagejpeg($img, null, 78);
        $jpg = (string) ob_get_clean();
        imagedestroy($img);
        if ($jpg === '') {
            return null;
        }
        $path = 'attendance/' . $acc . '/' . gmdate('Ym') . '/' . Str::uuid() . '.jpg';
        Storage::disk('local')->put($path, $jpg);
        return ['path' => $path, 'hash' => sha1($jpg)];
    }

    /* ============================== HR: the day ============================== */

    /** One row per active person of the selected property for a date. */
    public function dayRows(string $prop, string $date): array
    {
        $set = $this->settings($prop);
        $p = $this->property($prop);
        [$today] = $this->now($p);
        $punches = DB::table('attendance_punches')->where('property_id', $prop)->where('business_date', $date)->orderBy('punched_at')->get()->groupBy('staff_id');
        $rows = [];
        $count = ['present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'off' => 0, 'waiting' => 0, 'flags' => 0];
        foreach ($this->staff() as $s) {
            if ((string) $s->property_id !== $prop) {
                continue;
            }
            $sid = (string) $s->id;
            $rec = $this->attendanceFor($sid, $date);
            $plan = $this->plan($sid, $date, $set);
            $mine = $punches->get($sid, collect());
            $ok = $mine->where('result', 'ok');
            $in = $ok->firstWhere('kind', 'in');
            $out = $ok->firstWhere('kind', 'out');
            $rej = $mine->where('result', 'rejected');
            if ($rec) {
                $state = (string) ($rec->data['status'] ?? '');
                $derived = false;
            } elseif ($plan['type'] === 'leave') {
                $state = 'leave';
                $derived = true;
            } elseif ($plan['type'] === 'off') {
                $state = 'off';
                $derived = true;
            } else {
                $state = $date < $today ? 'absent' : 'waiting';
                $derived = true;
            }
            $flags = [];
            foreach ([$in, $out] as $x) {
                if ($x && $x->flags) {
                    $flags[] = $x->flags;
                }
            }
            if ($rec && (string) ($rec->data['check_in'] ?? '') !== '' && (string) ($rec->data['check_out'] ?? '') === '' && $date < $today) {
                $flags[] = 'no-check-out';
            }
            if ($rec && $in === null && (string) ($rec->data['check_in'] ?? '') !== '') {
                $flags[] = 'typed-by-hr';
            }
            $count[$state] = ($count[$state] ?? 0) + 1;
            $count['flags'] += $flags ? 1 : 0;
            $rows[] = ['id' => $sid, 'name' => (string) ($s->data['name'] ?? ''), 'code' => (string) ($s->data['code'] ?? ''), 'department' => (string) ($s->data['department'] ?? ''), 'plan' => $plan, 'record' => $rec,
                'state' => $state, 'derived' => $derived, 'in' => $in, 'out' => $out, 'rejected' => $rej->count(), 'last_reject' => $rej->last(), 'flags' => $flags];
        }
        return ['rows' => $rows, 'count' => $count, 'today' => $today];
    }

    /** Writes absent / leave / day-off records for people with nothing recorded on a PAST day, so Payroll and the monthly page see them. */
    public function closeDay(User $u, string $prop, string $date): array
    {
        if (!$this->mayManage($u) || !$this->ctx()->canAccessProperty($prop)) {
            return ['ok' => false, 'error' => 'You may not close a day.'];
        }
        $p = $this->property($prop);
        [$today] = $this->now($p);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date >= $today) {
            return ['ok' => false, 'error' => 'Only a day that has finished can be closed.'];
        }
        $set = $this->settings($prop);
        $reg = Registers::get('attendance');
        $svc = app(RecordService::class);
        $made = ['absent' => 0, 'leave' => 0, 'off' => 0];
        foreach ($this->staff() as $s) {
            if ((string) $s->property_id !== $prop) {
                continue;
            }
            $join = (string) ($s->data['join_date'] ?? '');
            if ($join !== '' && $join > $date) {
                continue;
            }
            $sid = (string) $s->id;
            if ($this->attendanceFor($sid, $date)) {
                continue;
            }
            $plan = $this->plan($sid, $date, $set);
            $status = $plan['type'] === 'leave' ? 'leave' : ($plan['type'] === 'off' ? 'off' : 'absent');
            try {
                $clean = $svc->validate($reg, ['staff' => $sid, 'date' => $date, 'status' => $status, 'check_in' => '', 'check_out' => '', 'notes' => 'Closed automatically: no check-in was recorded.'], true);
                $svc->save($reg, null, $clean, $u);
                $made[$status]++;
            } catch (\Throwable $e) {
                // one person that fails does not stop the rest
            }
        }
        app(AuditService::class)->log('attendance.day.closed', null, ['date' => $date] + $made, (string) $p->hotel_account_id, $prop);
        return ['ok' => true] + $made;
    }

    /** HR types a correction. A reason is required and the old values go to the audit log. */
    public function correct(User $u, string $prop, array $in): array
    {
        if (!$this->mayManage($u) || !$this->ctx()->canAccessProperty($prop)) {
            return ['ok' => false, 'error' => 'You may not correct attendance.'];
        }
        $reason = trim((string) ($in['reason'] ?? ''));
        if (mb_strlen($reason) < 4) {
            return ['ok' => false, 'error' => 'Write the reason for the correction.'];
        }
        $sid = (string) ($in['staff'] ?? '');
        $s = $this->staffOne($sid);
        if (!$s || (string) $s->property_id !== $prop) {
            return ['ok' => false, 'error' => 'Choose a staff member of this property.'];
        }
        $date = (string) ($in['date'] ?? '');
        $status = (string) ($in['status'] ?? '');
        $inT = in_array($status, ['present', 'late'], true) ? trim((string) ($in['check_in'] ?? '')) : '';
        $outT = in_array($status, ['present', 'late'], true) ? trim((string) ($in['check_out'] ?? '')) : '';
        $rec = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $this->attendanceFor($sid, $date) : null;
        $old = $rec ? ['status' => $rec->data['status'] ?? '', 'check_in' => $rec->data['check_in'] ?? '', 'check_out' => $rec->data['check_out'] ?? ''] : null;
        $reg = Registers::get('attendance');
        $svc = app(RecordService::class);
        $note = trim((string) ($rec->data['notes'] ?? '')) . ' Corrected by ' . ($u->name ?? $u->user_code) . ': ' . mb_substr($reason, 0, 120);
        try {
            $clean = $svc->validate($reg, ['staff' => $sid, 'date' => $date, 'status' => $status, 'check_in' => $inT, 'check_out' => $outT, 'notes' => trim($note)], $rec === null, $rec);
            $svc->save($reg, $rec, $clean, $u);
        } catch (ValidationException $e) {
            return ['ok' => false, 'error' => (string) collect($e->errors())->flatten()->first()];
        }
        $p = $this->property($prop);
        app(AuditService::class)->log('attendance.corrected', null, ['staff' => $sid, 'date' => $date, 'before' => $old, 'after' => ['status' => $status, 'check_in' => $inT, 'check_out' => $outT], 'reason' => mb_substr($reason, 0, 200)], (string) $p->hotel_account_id, $prop);
        return ['ok' => true];
    }

    /** The private selfie file of a punch, for HR only. */
    public function selfie(User $u, string $id, bool $audit = false): ?string
    {
        if (!$this->allowed($u) || !Str::isUuid($id)) {
            return null;
        }
        $r = DB::table('attendance_punches')->where('id', $id)->where('hotel_account_id', (string) $this->ctx()->accountId())->first();
        if (!$r || !$r->selfie_path || !$this->ctx()->canAccessProperty((string) $r->property_id) || !Storage::disk('local')->exists($r->selfie_path)) {
            return null;
        }
        if ($audit) {
            app(AuditService::class)->log('attendance.selfie.viewed', null, ['punch' => $id, 'staff' => $r->staff_id], (string) $r->hotel_account_id, (string) $r->property_id);
        }
        return $r->selfie_path;
    }

    /** Deletes selfie photos older than each property's keep time (the punch row, time and place stay). @return int photos removed */
    public function purge(): int
    {
        $n = 0;
        foreach (DB::table('attendance_punches')->whereNotNull('selfie_path')->select('property_id')->distinct()->pluck('property_id') as $prop) {
            $keep = $this->settings((string) $prop)['keep_days'];
            $old = DB::table('attendance_punches')->where('property_id', $prop)->whereNotNull('selfie_path')->where('punched_at', '<', now()->subDays($keep))->limit(2000)->get(['id', 'selfie_path']);
            foreach ($old as $o) {
                Storage::disk('local')->delete($o->selfie_path);
                DB::table('attendance_punches')->where('id', $o->id)->update(['selfie_path' => null]);
                $n++;
            }
        }
        return $n;
    }

    public function apk(): array
    {
        $path = storage_path('app/private/' . self::APK_REL);
        if (!is_file($path)) {
            $path = storage_path('app/' . self::APK_REL);
        }
        return is_file($path) ? ['path' => $path, 'size' => (int) filesize($path), 'date' => gmdate('Y-m-d', (int) filemtime($path))] : ['path' => null, 'size' => 0, 'date' => ''];
    }
}
