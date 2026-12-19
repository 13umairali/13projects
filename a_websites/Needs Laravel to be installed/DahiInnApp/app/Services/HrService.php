<?php
// Dahiinn P5.S2 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

/**
 * HR & Recruitment, part one (sub-phase 5.1): the road from a job advertisement to a person on the staff register.
 *
 *   Job advertisement (draft -> open -> closed/filled)
 *     -> Application (new -> shortlisted -> interviewing -> offered -> hired; or rejected / withdrawn)
 *        -> Interviews (scheduled -> done / cancelled / no show, with a result and a score)
 *        -> Offer (draft -> sent -> accepted / declined / withdrawn)   [sending moves the application to "offered", accepting to "hired"]
 *           -> Appointment letter (made by the program from an accepted offer, printable)
 *           -> Staff register ("Add to staff register" from a hired application)
 *              -> Contract (draft -> active -> ended; one active contract per person)
 *
 * Forms are checked by the check* methods; the status of a record is never typed, it only moves through the buttons (the move/send/accept... methods).
 * Part two (5.2) adds Attendance & Rosters, Leave, Payroll, Training, Appraisal, Disciplinary and Exit.
 */
class HrService
{
    public const DEPARTMENTS = ['front_office', 'housekeeping', 'food_beverage', 'kitchen', 'maintenance', 'security', 'accounts', 'hr_admin', 'sales_marketing', 'management', 'other'];
    public const EMPLOYMENT = ['permanent', 'fixed_term', 'part_time', 'casual'];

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

    private function money(): string
    {
        return app(RecordService::class)->currency();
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

    /** Next number of a register: PREFIX + six digits, never reused (deleted records count too). */
    public function next(string $register, string $prefix): string
    {
        $max = 0;
        foreach (Record::query()->withTrashed()->where('register', $register)->get(['data']) as $r) {
            if (preg_match('/(\d+)$/', (string) ($r->data['number'] ?? $r->data['code'] ?? ''), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return $prefix . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    /** Hidden fields: keep what the record has, or start with the default. */
    private function keep(array $data, ?Record $rec, array $defaults): array
    {
        $old = $rec ? (array) $rec->data : [];
        foreach ($defaults as $k => $v) {
            $data[$k] = $old[$k] ?? $v;
        }
        return $data;
    }

    public function blockForm(array $clean, ?Record $existing): void
    {
        throw ValidationException::withMessages(['number' => 'This record is made by the program (with the buttons on the page it belongs to), not typed in here.']);
    }

    /* ============================== job advertisements ============================== */

    public function checkAd(array $clean, ?Record $existing): void
    {
        $n = (string) ($clean['positions'] ?? '1');
        if (!ctype_digit($n) || (int) $n < 1 || (int) $n > 500) {
            $this->bad('positions', 'The number of positions is a whole number from 1 to 500.');
        }
        $min = (int) ($clean['salary_min'] ?? 0);
        $max = (int) ($clean['salary_max'] ?? 0);
        if ($min < 0 || $max < 0 || ($max > 0 && $min > $max)) {
            $this->bad('salary_max', 'The highest salary cannot be below the lowest.');
        }
        if (!in_array($clean['department'] ?? '', self::DEPARTMENTS, true)) {
            $this->bad('department', 'Choose the department.');
        }
    }

    public function prepareAd(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'draft']);
        $data['number'] = $rec ? ($rec->data['number'] ?? $this->next('job_ads', 'JA')) : $this->next('job_ads', 'JA');
        return $data;
    }

    public function adMove(Record $ad, string $to, User $by): void
    {
        $from = (string) ($ad->data['status'] ?? 'draft');
        $allowed = ['draft' => ['open'], 'open' => ['closed', 'filled'], 'closed' => ['open'], 'filled' => []];
        if (!in_array($to, $allowed[$from] ?? [], true)) {
            $this->fail('An advertisement that is ' . $from . ' cannot become ' . $to . '.');
        }
        if ($to === 'open') {
            $closing = (string) ($ad->data['closing_date'] ?? '');
            if ($closing !== '' && $closing < $this->today($by)) {
                $this->fail('The closing date has passed. Change the closing date first.');
            }
        }
        $this->touch($ad, ['status' => $to], 'ad_' . $to);
    }

    /** @return array<int,Record> */
    public function applicationsOf(Record $ad): array
    {
        return Record::query()->where('register', 'applications')->where('data->ad', (string) $ad->id)->orderBy('created_at')->get()->all();
    }

    /* ============================== applications ============================== */

    public function checkApplication(array $clean, ?Record $existing): void
    {
        $ad = $this->find('job_ads', $clean['ad'] ?? '');
        if (!$ad) {
            $this->bad('ad', 'Choose the job advertisement.');
        }
        if (($existing === null || (string) ($existing->data['ad'] ?? '') !== (string) $ad->id) && ($ad->data['status'] ?? '') !== 'open') {
            $this->bad('ad', 'This advertisement is not open. Open it first, or choose another one.');
        }
        $email = trim((string) ($clean['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->bad('email', 'That email address does not look right.');
        }
        if (trim((string) ($clean['phone'] ?? '')) === '' && $email === '') {
            $this->bad('phone', 'Write a phone number or an email address so the candidate can be reached.');
        }
        $years = (string) ($clean['experience_years'] ?? '');
        if ($years !== '' && (!ctype_digit($years) || (int) $years > 60)) {
            $this->bad('experience_years', 'Years of experience is a whole number from 0 to 60.');
        }
        // the same person (phone or email) cannot apply twice for the same advertisement
        foreach (Record::query()->where('register', 'applications')->where('data->ad', (string) $ad->id)->get() as $o) {
            if ($existing && $o->id === $existing->id) {
                continue;
            }
            $samePhone = trim((string) ($clean['phone'] ?? '')) !== '' && trim((string) ($o->data['phone'] ?? '')) === trim((string) $clean['phone']);
            $sameMail = $email !== '' && strcasecmp(trim((string) ($o->data['email'] ?? '')), $email) === 0;
            if ($samePhone || $sameMail) {
                $this->bad('name', 'This person already applied for this advertisement (' . $o->title . ').');
            }
        }
    }

    public function prepareApplication(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'new', 'reject_reason' => '', 'staff' => '']);
        $data['number'] = $rec ? ($rec->data['number'] ?? $this->next('applications', 'AP')) : $this->next('applications', 'AP');
        if (empty($data['received'])) {
            $data['received'] = $this->today($by);
        }
        return $data;
    }

    /** Moves made by hand. "offered" and "hired" come only from the offer. */
    public function applicationMove(Record $app, string $to, ?string $reason, User $by): void
    {
        $from = (string) ($app->data['status'] ?? 'new');
        $allowed = [
            'new' => ['shortlisted', 'rejected', 'withdrawn'],
            'shortlisted' => ['interviewing', 'rejected', 'withdrawn'],
            'interviewing' => ['shortlisted', 'rejected', 'withdrawn'],
            'offered' => [], 'hired' => [], 'rejected' => [], 'withdrawn' => [],
        ];
        if (!in_array($to, $allowed[$from] ?? [], true)) {
            $this->fail($from === 'offered' ? 'This candidate has an offer. Withdraw the offer first.' : 'An application that is ' . $from . ' cannot become ' . $to . '.');
        }
        $reason = trim((string) $reason);
        if ($to === 'rejected' && $reason === '') {
            $this->fail('Write the reason for rejecting this application.');
        }
        $this->touch($app, ['status' => $to] + ($to === 'rejected' ? ['reject_reason' => $reason] : []), 'application_' . $to);
    }

    /** @return array<int,Record> */
    public function interviewsOf(Record $app): array
    {
        return Record::query()->where('register', 'interviews')->where('data->application', (string) $app->id)->orderBy('created_at')->get()->all();
    }

    public function offersOf(Record $app): array
    {
        return Record::query()->where('register', 'offers')->where('data->application', (string) $app->id)->orderBy('created_at')->get()->all();
    }

    /* ============================== interviews ============================== */

    public function checkInterview(array $clean, ?Record $existing): void
    {
        $app = $this->find('applications', $clean['application'] ?? '');
        if (!$app) {
            $this->bad('application', 'Choose the application.');
        }
        if (in_array($app->data['status'] ?? '', ['rejected', 'withdrawn', 'hired'], true) && ($existing === null || (string) ($existing->data['application'] ?? '') !== (string) $app->id)) {
            $this->bad('application', 'This application is ' . $app->data['status'] . ': no interview can be arranged.');
        }
        if (!in_array($clean['kind'] ?? '', ['physical', 'online'], true)) {
            $this->bad('kind', 'Choose physical or online.');
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim((string) ($clean['time'] ?? '')))) {
            $this->bad('time', 'Write the time like 14:30.');
        }
        $place = trim((string) ($clean['place'] ?? ''));
        if (($clean['kind'] ?? '') === 'online' && !preg_match('#^https?://\S+$#i', $place)) {
            $this->bad('place', 'An online interview needs the meeting link, starting with http:// or https://.');
        }
        if ($existing === null && (string) ($clean['date'] ?? '') < $this->today()) {
            $this->bad('date', 'The interview date cannot be in the past.');
        }
        foreach (Record::query()->where('register', 'interviews')->where('data->date', (string) $clean['date'])->where('data->time', trim((string) $clean['time']))->get() as $o) {
            if ((!$existing || $o->id !== $existing->id) && ($o->data['status'] ?? '') === 'scheduled' && (string) ($o->data['application'] ?? '') === (string) $app->id) {
                $this->bad('time', 'This candidate already has an interview at that time.');
            }
        }
    }

    public function prepareInterview(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'scheduled', 'result' => 'pending', 'score' => '']);
        $data['number'] = $rec ? ($rec->data['number'] ?? $this->next('interviews', 'IN')) : $this->next('interviews', 'IN');
        $data['time'] = trim((string) $data['time']);
        return $data;
    }

    /** @param string $to done | cancelled | no_show */
    public function interviewClose(Record $iv, string $to, ?string $result, ?string $score, ?string $notes, User $by): void
    {
        if (($iv->data['status'] ?? '') !== 'scheduled') {
            $this->fail('This interview is already ' . ($iv->data['status'] ?? '') . '.');
        }
        if (!in_array($to, ['done', 'cancelled', 'no_show'], true)) {
            $this->fail('Unknown action.');
        }
        $changes = ['status' => $to];
        if ($to === 'done') {
            if ((string) $iv->data['date'] > $this->today($by)) {
                $this->fail('This interview is on ' . $iv->data['date'] . ': it cannot be finished before that day.');
            }
            if (!in_array((string) $result, ['pass', 'hold', 'fail'], true)) {
                $this->fail('Choose the result: pass, hold or fail.');
            }
            $score = trim((string) $score);
            if ($score !== '' && (!ctype_digit($score) || (int) $score < 1 || (int) $score > 10)) {
                $this->fail('The score is a whole number from 1 to 10.');
            }
            $changes += ['result' => $result, 'score' => $score];
        }
        if (trim((string) $notes) !== '') {
            $changes['notes'] = trim((string) ($iv->data['notes'] ?? '') . "\n" . trim((string) $notes));
        }
        $this->touch($iv, $changes, 'interview_' . $to);
    }

    /* ============================== offers ============================== */

    public function checkOffer(array $clean, ?Record $existing): void
    {
        $app = $this->find('applications', $clean['application'] ?? '');
        if (!$app) {
            $this->bad('application', 'Choose the application.');
        }
        if (!in_array($app->data['status'] ?? '', ['shortlisted', 'interviewing', 'offered'], true) && ($existing === null || (string) ($existing->data['application'] ?? '') !== (string) $app->id)) {
            $this->bad('application', 'Only a shortlisted or interviewed candidate can get an offer (this one is ' . ($app->data['status'] ?? '') . ').');
        }
        if ((int) ($clean['salary'] ?? 0) <= 0) {
            $this->bad('salary', 'The salary must be more than zero.');
        }
        if (!in_array($clean['employment'] ?? '', self::EMPLOYMENT, true)) {
            $this->bad('employment', 'Choose the kind of employment.');
        }
        $start = (string) ($clean['start_date'] ?? '');
        $until = (string) ($clean['valid_until'] ?? '');
        if ($existing === null && ($start < $this->today() || $until < $this->today())) {
            $this->bad('start_date', 'The start date and the valid-until date cannot be in the past.');
        }
        if ($until > $start) {
            $this->bad('valid_until', 'The offer must be valid until the start date or earlier.');
        }
        foreach ($this->offersOf($app) as $o) {
            if ((!$existing || $o->id !== $existing->id) && in_array($o->data['status'] ?? '', ['draft', 'sent'], true)) {
                $this->bad('application', 'This candidate already has an open offer (' . $o->title . '). Withdraw it first.');
            }
        }
    }

    public function prepareOffer(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'draft', 'letter' => '']);
        $data['number'] = $rec ? ($rec->data['number'] ?? $this->next('offers', 'OF')) : $this->next('offers', 'OF');
        return $data;
    }

    private function appOf(Record $offer): Record
    {
        $app = $this->find('applications', $offer->data['application'] ?? '');
        if (!$app) {
            $this->fail('The application of this offer is missing.');
        }
        return $app;
    }

    public function offerSend(Record $offer, User $by): void
    {
        if (($offer->data['status'] ?? '') !== 'draft') {
            $this->fail('Only a draft offer can be sent (this one is ' . ($offer->data['status'] ?? '') . ').');
        }
        if ((string) $offer->data['valid_until'] < $this->today($by)) {
            $this->fail('The valid-until date has passed. Change it first.');
        }
        $app = $this->appOf($offer);
        $this->touch($offer, ['status' => 'sent', 'sent_on' => $this->today($by)], 'offer_sent');
        $this->touch($app, ['status' => 'offered'], 'application_offered');
    }

    public function offerAccept(Record $offer, User $by): void
    {
        if (($offer->data['status'] ?? '') !== 'sent') {
            $this->fail('Only a sent offer can be accepted (this one is ' . ($offer->data['status'] ?? '') . ').');
        }
        if ((string) $offer->data['valid_until'] < $this->today($by)) {
            $this->fail('This offer expired on ' . $offer->data['valid_until'] . '. Withdraw it and make a new one.');
        }
        $app = $this->appOf($offer);
        $this->touch($offer, ['status' => 'accepted', 'answered_on' => $this->today($by)], 'offer_accepted');
        $this->touch($app, ['status' => 'hired'], 'application_hired');
    }

    public function offerDecline(Record $offer, User $by): void
    {
        if (($offer->data['status'] ?? '') !== 'sent') {
            $this->fail('Only a sent offer can be declined (this one is ' . ($offer->data['status'] ?? '') . ').');
        }
        $app = $this->appOf($offer);
        $this->touch($offer, ['status' => 'declined', 'answered_on' => $this->today($by)], 'offer_declined');
        $this->touch($app, ['status' => 'withdrawn'], 'application_withdrawn');
    }

    public function offerWithdraw(Record $offer, User $by): void
    {
        if (!in_array($offer->data['status'] ?? '', ['draft', 'sent'], true)) {
            $this->fail('Only a draft or sent offer can be withdrawn (this one is ' . ($offer->data['status'] ?? '') . ').');
        }
        $app = $this->appOf($offer);
        $this->touch($offer, ['status' => 'withdrawn'], 'offer_withdrawn');
        if (($app->data['status'] ?? '') === 'offered') {
            $this->touch($app, ['status' => 'shortlisted'], 'application_shortlisted');
        }
    }

    /* ============================== appointment letters ============================== */

    private function property(?Record $rec): string
    {
        $doc = app(DocumentService::class)->header(null);
        return $doc['property'] !== '' ? $doc['property'] : $doc['name'];
    }

    public function letterText(Record $offer, User $by): string
    {
        $app = $this->appOf($offer);
        $ad = $this->find('job_ads', $app->data['ad'] ?? '');
        $head = app(DocumentService::class)->header($by);
        $dept = $ad ? ucwords(str_replace('_', ' ', (string) ($ad->data['department'] ?? ''))) : '';
        $text = 'Dear ' . $app->data['name'] . ",\n\n"
            . 'We are pleased to appoint you as ' . $offer->data['position'] . ($dept !== '' ? ' in the ' . $dept . ' department' : '') . ' at ' . ($head['property'] !== '' ? $head['property'] : $head['name'])
            . ', starting on ' . $offer->data['start_date'] . ".\n\n"
            . 'Employment: ' . str_replace('_', ' ', (string) $offer->data['employment']) . ".\n"
            . 'Monthly salary: ' . Money::format((int) $offer->data['salary'], $this->money()) . ".\n";
        if (trim((string) ($offer->data['terms'] ?? '')) !== '') {
            $text .= "\n" . trim((string) $offer->data['terms']) . "\n";
        }
        return $text . "\nPlease sign and return a copy of this letter to confirm that you accept the appointment.\n\nYours sincerely,\n" . $by->name . "\n" . $head['name'];
    }

    public function issueLetter(Record $offer, User $by): Record
    {
        if (($offer->data['status'] ?? '') !== 'accepted') {
            $this->fail('An appointment letter is made from an accepted offer.');
        }
        $old = $this->find('appointment_letters', $offer->data['letter'] ?? '');
        if ($old && ($old->data['status'] ?? '') === 'issued') {
            $this->fail('The appointment letter ' . ($old->data['number'] ?? '') . ' was already issued for this offer.');
        }
        $app = $this->appOf($offer);
        $number = $this->next('appointment_letters', 'AL');
        $letter = $this->make('appointment_letters', (string) $offer->property_id, [
            'number' => $number, 'offer' => (string) $offer->id, 'application' => (string) $app->id, 'name' => (string) $app->data['name'], 'date' => $this->today($by),
            'subject' => 'Letter of appointment - ' . $offer->data['position'], 'body' => $this->letterText($offer, $by), 'status' => 'issued',
        ], $number . ' - ' . $app->data['name']);
        $this->touch($offer, ['letter' => (string) $letter->id], 'letter_issued');
        return $letter;
    }

    public function letterCancel(Record $letter, User $by): void
    {
        if (($letter->data['status'] ?? '') !== 'issued') {
            $this->fail('This letter is already cancelled.');
        }
        $this->touch($letter, ['status' => 'cancelled'], 'letter_cancelled');
    }

    /* ============================== staff register ============================== */

    public function checkStaff(array $clean, ?Record $existing): void
    {
        if (!in_array($clean['department'] ?? '', self::DEPARTMENTS, true)) {
            $this->bad('department', 'Choose the department.');
        }
        if ((int) ($clean['salary'] ?? 0) < 0) {
            $this->bad('salary', 'The salary cannot be negative.');
        }
        $email = trim((string) ($clean['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->bad('email', 'That email address does not look right.');
        }
        if ($existing && ($existing->data['status'] ?? '') === 'exited') {
            $this->bad('name', 'This person has left. The record is kept as it is.');
        }
    }

    public function prepareStaff(array $data, ?Record $rec, User $by): array
    {
        return $this->keep($data, $rec, ['status' => 'active', 'application' => '']);
    }

    /** Puts a hired candidate on the staff register, filled in from the application, the advertisement and the accepted offer. */
    public function addToStaff(Record $app, User $by): Record
    {
        if (($app->data['status'] ?? '') !== 'hired') {
            $this->fail('Only a hired candidate can be added to the staff register (this one is ' . ($app->data['status'] ?? '') . ').');
        }
        if (!empty($app->data['staff']) && $this->find('staff_members', $app->data['staff'])) {
            $this->fail('This person is already on the staff register.');
        }
        $offer = null;
        foreach ($this->offersOf($app) as $o) {
            if (($o->data['status'] ?? '') === 'accepted') {
                $offer = $o;
            }
        }
        if (!$offer) {
            $this->fail('There is no accepted offer for this candidate.');
        }
        $ad = $this->find('job_ads', $app->data['ad'] ?? '');
        $code = $this->next('staff_members', 'ST');
        $staff = $this->make('staff_members', (string) $app->property_id, [
            'code' => $code, 'name' => (string) $app->data['name'], 'department' => (string) ($ad->data['department'] ?? 'other'), 'designation' => (string) $offer->data['position'],
            'join_date' => (string) $offer->data['start_date'], 'phone' => (string) ($app->data['phone'] ?? ''), 'email' => (string) ($app->data['email'] ?? ''),
            'salary' => (int) $offer->data['salary'], 'status' => 'active', 'application' => (string) $app->id,
        ], $code . ' - ' . $app->data['name']);
        $this->touch($app, ['staff' => (string) $staff->id], 'added_to_staff');
        return $staff;
    }

    /** @return array<int,Record> */
    public function contractsOf(Record $staff): array
    {
        return Record::query()->where('register', 'contracts')->where('data->staff', (string) $staff->id)->orderBy('created_at')->get()->all();
    }

    /* ============================== contracts ============================== */

    public function checkContract(array $clean, ?Record $existing): void
    {
        $staff = $this->find('staff_members', $clean['staff'] ?? '');
        if (!$staff) {
            $this->bad('staff', 'Choose the staff member.');
        }
        if (($staff->data['status'] ?? '') === 'exited') {
            $this->bad('staff', 'This person has left the hotel.');
        }
        if (!in_array($clean['kind'] ?? '', ['permanent', 'fixed_term', 'probation', 'casual'], true)) {
            $this->bad('kind', 'Choose the contract type.');
        }
        if ((int) ($clean['salary'] ?? 0) <= 0) {
            $this->bad('salary', 'The salary must be more than zero.');
        }
        $start = (string) ($clean['start_date'] ?? '');
        $end = (string) ($clean['end_date'] ?? '');
        if (in_array($clean['kind'] ?? '', ['fixed_term', 'probation', 'casual'], true) && $end === '') {
            $this->bad('end_date', 'A fixed-term, probation or casual contract needs an end date.');
        }
        if ($end !== '' && $end <= $start) {
            $this->bad('end_date', 'The end date must be after the start date.');
        }
        $months = (string) ($clean['probation_months'] ?? '');
        if ($months !== '' && (!ctype_digit($months) || (int) $months > 12)) {
            $this->bad('probation_months', 'Probation is a whole number of months, from 0 to 12.');
        }
        $hours = (string) ($clean['hours_per_week'] ?? '');
        if ($hours !== '' && (!ctype_digit($hours) || (int) $hours < 1 || (int) $hours > 84)) {
            $this->bad('hours_per_week', 'Hours per week is a whole number from 1 to 84.');
        }
        if ($existing && ($existing->data['status'] ?? 'draft') !== 'draft') {
            foreach (['staff', 'kind', 'start_date', 'end_date', 'salary'] as $f) {
                if ((string) ($existing->data[$f] ?? '') !== (string) ($clean[$f] ?? '')) {
                    $this->bad($f, 'An active or ended contract cannot be changed. End it and make a new one.');
                }
            }
        }
    }

    public function prepareContract(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'draft', 'ended_on' => '']);
        $data['number'] = $rec ? ($rec->data['number'] ?? $this->next('contracts', 'CT')) : $this->next('contracts', 'CT');
        return $data;
    }

    public function contractActivate(Record $c, User $by): void
    {
        if (($c->data['status'] ?? '') !== 'draft') {
            $this->fail('Only a draft contract can be activated (this one is ' . ($c->data['status'] ?? '') . ').');
        }
        $staff = $this->find('staff_members', $c->data['staff'] ?? '');
        if (!$staff || ($staff->data['status'] ?? '') === 'exited') {
            $this->fail('The staff member is missing or has left.');
        }
        foreach ($this->contractsOf($staff) as $o) {
            if ($o->id !== $c->id && ($o->data['status'] ?? '') === 'active') {
                $this->fail($staff->data['name'] . ' already has an active contract (' . ($o->data['number'] ?? '') . '). End it first.');
            }
        }
        $this->touch($c, ['status' => 'active'], 'contract_active');
        $this->touch($staff, ['salary' => (int) $c->data['salary']], 'salary_from_contract');
    }

    public function contractEnd(Record $c, ?string $date, User $by): void
    {
        if (($c->data['status'] ?? '') !== 'active') {
            $this->fail('Only an active contract can be ended (this one is ' . ($c->data['status'] ?? '') . ').');
        }
        $date = $date !== null && $date !== '' ? $date : $this->today($by);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < (string) $c->data['start_date']) {
            $this->fail('Write an end date that is not before the start date.');
        }
        $this->touch($c, ['status' => 'ended', 'ended_on' => $date], 'contract_ended');
    }

    public function contractText(Record $c, User $by): string
    {
        $staff = $this->find('staff_members', $c->data['staff'] ?? '');
        $head = app(DocumentService::class)->header($by);
        $text = 'CONTRACT OF EMPLOYMENT ' . ($c->data['number'] ?? '') . "\n\n"
            . 'Between ' . $head['name'] . ($head['property'] !== '' ? ' (' . $head['property'] . ')' : '') . ' and ' . ($staff->data['name'] ?? '') . ' (staff code ' . ($staff->data['code'] ?? '') . ").\n\n"
            . 'Position: ' . ($staff->data['designation'] ?? '') . "\n"
            . 'Type: ' . str_replace('_', ' ', (string) $c->data['kind']) . "\n"
            . 'Starts: ' . $c->data['start_date'] . (!empty($c->data['end_date']) ? '   Ends: ' . $c->data['end_date'] : '') . "\n"
            . 'Monthly salary: ' . Money::format((int) $c->data['salary'], $this->money()) . "\n";
        if (!empty($c->data['probation_months'])) {
            $text .= 'Probation: ' . $c->data['probation_months'] . " month(s)\n";
        }
        if (!empty($c->data['hours_per_week'])) {
            $text .= 'Working hours: ' . $c->data['hours_per_week'] . " per week\n";
        }
        if (trim((string) ($c->data['terms'] ?? '')) !== '') {
            $text .= "\n" . trim((string) $c->data['terms']) . "\n";
        }
        return $text . "\n\nEmployee signature: ______________________      Date: ____________\n\nFor the hotel: ______________________      Date: ____________";
    }

    /* ============================== overview ============================== */

    /** @return array{open_ads:int,new_applications:int,interviews:int,offers:int,staff:int} */
    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        return [
            'open_ads' => Record::query()->where('register', 'job_ads')->where('data->status', 'open')->count(),
            'new_applications' => Record::query()->where('register', 'applications')->where('data->status', 'new')->count(),
            'interviews' => Record::query()->where('register', 'interviews')->where('data->status', 'scheduled')->where('data->date', '>=', $today)->count(),
            'offers' => Record::query()->where('register', 'offers')->whereIn('data->status', ['draft', 'sent'])->count(),
            'staff' => Record::query()->where('register', 'staff_members')->where('data->status', 'active')->count(),
        ];
    }
}
