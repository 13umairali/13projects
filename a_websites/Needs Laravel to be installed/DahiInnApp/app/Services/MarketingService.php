<?php
// Dahiinn P5.S6 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Marketing (sub-phase 5.6): templates, segments, promotions, campaigns, social posts and the website widget settings.
 *  - Template: the message with words like {guest_name}; e-mail needs a subject; SMS and WhatsApp at most 480 characters.
 *  - Segment: rules over the Guest Register and stays (VIP, stays, last stay, nationality, city). Blacklisted guests are never in one.
 *  - Promotion: a code with percent or amount off, dates and minimum nights. The program can say whether a code is valid; it is not applied to bills by itself.
 *  - Campaign: draft -> scheduled -> sent, or cancelled. "Sent" records the audience: members with a contact for the channel AND a given marketing consent.
 *    No e-mail or SMS provider is connected, so nothing leaves the system.
 *  - Social post: draft -> scheduled -> posted by hand, or cancelled; the text limit follows the platform.
 *  - Website widget: the look and promo of the booking box (one record per property); a preview page only.
 */
class MarketingService
{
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

    public const CHANNELS = ['email', 'sms', 'whatsapp'];
    public const PLACEHOLDERS = ['guest_name', 'hotel', 'promo_code', 'promo_detail'];
    public const PLATFORMS = ['facebook' => 2000, 'instagram' => 2200, 'x' => 280, 'linkedin' => 3000];

    private function money(int $minor): string
    {
        return \App\Support\Money::format($minor, app(RecordService::class)->currency());
    }

    /* ============================== templates ============================== */

    public function checkTemplate(array $clean, ?Record $existing): void
    {
        $ch = (string) ($clean['channel'] ?? '');
        if (!in_array($ch, self::CHANNELS, true)) {
            $this->bad('channel', 'Choose e-mail, SMS or WhatsApp.');
        }
        if (!in_array($clean['status'] ?? '', ['active', 'inactive'], true)) {
            $this->bad('status', 'Choose active or inactive.');
        }
        if ($ch === 'email' && trim((string) ($clean['subject'] ?? '')) === '') {
            $this->bad('subject', 'An e-mail template needs a subject.');
        }
        $body = trim((string) ($clean['body'] ?? ''));
        if ($body === '') {
            $this->bad('body', 'Write the message.');
        }
        if ($ch !== 'email' && mb_strlen($body) > 480) {
            $this->bad('body', 'An SMS or WhatsApp message can have at most 480 characters.');
        }
        foreach ([(string) ($clean['subject'] ?? ''), $body] as $text) {
            if (preg_match_all('/\{([a-z_]+)\}/', $text, $m)) {
                foreach ($m[1] as $p) {
                    if (!in_array($p, self::PLACEHOLDERS, true)) {
                        $this->bad('body', 'Unknown word {' . $p . '}. You can use: {' . implode('}, {', self::PLACEHOLDERS) . '}.');
                    }
                }
            }
        }
    }

    /** The message of a template for one guest. */
    public function render(Record $template, Record $guest, ?Record $promo = null): array
    {
        $h = app(DocumentService::class)->header(auth()->user());
        $hotel = (string) (($h['property'] ?? '') !== '' ? $h['property'] : ($h['name'] ?? 'our hotel'));
        $map = [
            '{guest_name}' => (string) ($guest->data['full_name'] ?? $guest->title),
            '{hotel}' => $hotel,
            '{promo_code}' => $promo ? (string) ($promo->data['code'] ?? '') : '',
            '{promo_detail}' => $promo ? $this->promoText($promo) : '',
        ];
        return [
            'subject' => strtr((string) ($template->data['subject'] ?? ''), $map),
            'body' => strtr((string) ($template->data['body'] ?? ''), $map),
        ];
    }

    /* ============================== segments ============================== */

    public function checkSegment(array $clean, ?Record $existing): void
    {
        if (!in_array($clean['guest_kind'] ?? '', ['any', 'vip', 'normal'], true)) {
            $this->bad('guest_kind', 'Choose any, VIP or normal guests.');
        }
        if (!in_array($clean['status'] ?? '', ['active', 'inactive'], true)) {
            $this->bad('status', 'Choose active or inactive.');
        }
        $min = trim((string) ($clean['min_stays'] ?? ''));
        if ($min !== '' && (!ctype_digit($min) || (int) $min > 100)) {
            $this->bad('min_stays', 'Write the least number of stays from 0 to 100.');
        }
        $from = trim((string) ($clean['last_stay_from'] ?? ''));
        $to = trim((string) ($clean['last_stay_to'] ?? ''));
        foreach (['last_stay_from' => $from, 'last_stay_to' => $to] as $f => $v) {
            if ($v !== '' && !$this->isDate($v)) {
                $this->bad($f, 'Write the date as year-month-day.');
            }
        }
        if ($from !== '' && $to !== '' && $to < $from) {
            $this->bad('last_stay_to', 'The last date cannot be before the first date.');
        }
    }

    /** @return array<string,array{count:int,last:string}> stays (checked in or out) of each guest id at this property */
    private function stays(): array
    {
        $out = [];
        foreach (Record::query()->where('register', 'reservations')->whereIn('data->status', ['checked_in', 'checked_out'])->get() as $r) {
            $g = (string) ($r->data['guest'] ?? '');
            if ($g === '') {
                continue;
            }
            $out[$g] = $out[$g] ?? ['count' => 0, 'last' => ''];
            $out[$g]['count']++;
            $d = (string) ($r->data['check_out'] ?? '');
            if ($d > $out[$g]['last']) {
                $out[$g]['last'] = $d;
            }
        }
        return $out;
    }

    /** Guests who match a segment (blacklisted guests never). @return array<int,Record> */
    public function membersOf(Record $seg): array
    {
        $d = (array) $seg->data;
        $stays = $this->stays();
        $min = (int) ($d['min_stays'] ?? 0);
        $from = (string) ($d['last_stay_from'] ?? '');
        $to = (string) ($d['last_stay_to'] ?? '');
        $nat = strtoupper(trim((string) ($d['nationality'] ?? '')));
        $city = mb_strtolower(trim((string) ($d['city'] ?? '')));
        $out = [];
        foreach (Record::query()->where('register', 'guests')->get() as $g) {
            $gd = (array) $g->data;
            $kind = (string) ($gd['guest_status'] ?? 'normal');
            if ($kind === 'blacklisted') {
                continue;
            }
            if (($d['guest_kind'] ?? 'any') !== 'any' && $kind !== $d['guest_kind']) {
                continue;
            }
            if ($nat !== '' && strtoupper((string) ($gd['nationality'] ?? '')) !== $nat) {
                continue;
            }
            if ($city !== '' && mb_strtolower(trim((string) ($gd['city'] ?? ''))) !== $city) {
                continue;
            }
            $s = $stays[(string) $g->id] ?? ['count' => 0, 'last' => ''];
            if ($s['count'] < $min) {
                continue;
            }
            if (($from !== '' || $to !== '') && $s['count'] === 0) {
                continue;
            }
            if ($from !== '' && $s['last'] < $from) {
                continue;
            }
            if ($to !== '' && $s['last'] > $to) {
                continue;
            }
            $out[] = $g;
        }
        return $out;
    }

    /** True when the latest consent of this kind of the guest is "given". */
    private function consented(array $consents, string $guestId, string $type): bool
    {
        return ($consents[$guestId][$type] ?? '') === 'given';
    }

    /** @return array<string,array<string,string>> guest id => consent type => latest decision */
    private function consentMap(): array
    {
        $rows = Record::query()->where('register', 'consents')->get()->sortBy(fn ($c) => (string) ($c->data['date'] ?? '') . sprintf('%012d', (int) crc32((string) $c->id)))->values();
        $map = [];
        foreach ($rows as $c) {
            $map[(string) ($c->data['guest'] ?? '')][(string) ($c->data['consent_type'] ?? '')] = (string) ($c->data['status'] ?? '');
        }
        return $map;
    }

    /**
     * Who would receive a campaign: members of the segment with a contact for the channel and a given marketing consent.
     * @return array{recipients:array<int,Record>,no_contact:int,no_consent:int}
     */
    public function audience(Record $campaign): array
    {
        $tpl = $this->find('mk_templates', $campaign->data['template'] ?? '');
        $seg = $this->find('segments', $campaign->data['segment'] ?? '');
        $res = ['recipients' => [], 'no_contact' => 0, 'no_consent' => 0];
        if (!$tpl || !$seg) {
            return $res;
        }
        $ch = (string) ($tpl->data['channel'] ?? 'email');
        $type = $ch === 'email' ? 'marketing_email' : 'marketing_sms';
        $field = $ch === 'email' ? 'email' : 'phone';
        $map = $this->consentMap();
        foreach ($this->membersOf($seg) as $g) {
            if (trim((string) ($g->data[$field] ?? '')) === '') {
                $res['no_contact']++;
            } elseif (!$this->consented($map, (string) $g->id, $type)) {
                $res['no_consent']++;
            } else {
                $res['recipients'][] = $g;
            }
        }
        return $res;
    }

    /* ============================== promotions ============================== */

    public function checkPromotion(array $clean, ?Record $existing): void
    {
        $code = trim((string) ($clean['code'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_-]{3,20}$/', $code)) {
            $this->bad('code', 'The code has 3 to 20 letters, digits, - or _ (no spaces).');
        }
        foreach (Record::query()->where('register', 'promotions')->get() as $p) {
            if ((!$existing || $p->id !== $existing->id) && strcasecmp((string) ($p->data['code'] ?? ''), $code) === 0) {
                $this->bad('code', 'This code is already used by another promotion.');
            }
        }
        $kind = (string) ($clean['kind'] ?? '');
        if (!in_array($kind, ['percent', 'amount'], true)) {
            $this->bad('kind', 'Choose percent off or amount off.');
        }
        $pct = (float) ($clean['percent'] ?? 0);
        $amt = (int) ($clean['amount'] ?? 0);
        if ($kind === 'percent' && ($pct <= 0 || $pct > 100)) {
            $this->bad('percent', 'Write the percent from 1 to 100.');
        }
        if ($kind === 'amount' && $amt <= 0) {
            $this->bad('amount', 'Write the amount to take off (above zero).');
        }
        $from = (string) ($clean['valid_from'] ?? '');
        $to = (string) ($clean['valid_to'] ?? '');
        foreach (['valid_from' => $from, 'valid_to' => $to] as $f => $v) {
            if (!$this->isDate($v)) {
                $this->bad($f, 'Write the date as year-month-day.');
            }
        }
        if ($to < $from) {
            $this->bad('valid_to', 'The promotion cannot end before it starts.');
        }
        $n = trim((string) ($clean['min_nights'] ?? ''));
        if ($n !== '' && (!ctype_digit($n) || (int) $n > 365)) {
            $this->bad('min_nights', 'Write the least number of nights from 0 to 365.');
        }
        if (!in_array($clean['status'] ?? '', ['active', 'paused'], true)) {
            $this->bad('status', 'Choose active or paused.');
        }
    }

    public function preparePromotion(array $data, ?Record $rec, User $by): array
    {
        $data['code'] = strtoupper(trim((string) ($data['code'] ?? '')));
        if (($data['kind'] ?? '') === 'percent') {
            $data['amount'] = 0;
        } else {
            $data['percent'] = 0;
        }
        return $data;
    }

    public function promoText(Record $p): string
    {
        $d = (array) $p->data;
        return ($d['kind'] ?? '') === 'percent' ? rtrim(rtrim(number_format((float) ($d['percent'] ?? 0), 2, '.', ''), '0'), '.') . '% off' : $this->money((int) ($d['amount'] ?? 0)) . ' off';
    }

    /** 'paused', 'coming', 'running' or 'ended' on a day. */
    public function promoState(Record $p, string $on): string
    {
        if (($p->data['status'] ?? '') === 'paused') {
            return 'paused';
        }
        if ($on < (string) ($p->data['valid_from'] ?? '')) {
            return 'coming';
        }
        return $on > (string) ($p->data['valid_to'] ?? '') ? 'ended' : 'running';
    }

    /** Can this code be used for a stay? Nothing is booked or charged: it only answers. @return array{ok:bool,message:string,promo:?Record} */
    public function promoCheck(string $code, int $nights, string $date): array
    {
        $code = trim($code);
        $p = null;
        foreach (Record::query()->where('register', 'promotions')->get() as $x) {
            if (strcasecmp((string) ($x->data['code'] ?? ''), $code) === 0) {
                $p = $x;
            }
        }
        if (!$p) {
            return ['ok' => false, 'message' => 'There is no promotion with this code.', 'promo' => null];
        }
        $st = $this->promoState($p, $date);
        if ($st === 'paused') {
            return ['ok' => false, 'message' => 'This promotion is paused.', 'promo' => $p];
        }
        if ($st === 'coming') {
            return ['ok' => false, 'message' => 'This promotion starts on ' . $p->data['valid_from'] . '.', 'promo' => $p];
        }
        if ($st === 'ended') {
            return ['ok' => false, 'message' => 'This promotion ended on ' . $p->data['valid_to'] . '.', 'promo' => $p];
        }
        $min = (int) ($p->data['min_nights'] ?? 0);
        if ($nights < $min) {
            return ['ok' => false, 'message' => 'This promotion needs at least ' . $min . ' night(s).', 'promo' => $p];
        }
        return ['ok' => true, 'message' => 'The code is valid: ' . $this->promoText($p) . '.', 'promo' => $p];
    }

    /* ============================== campaigns ============================== */

    public function checkCampaign(array $clean, ?Record $existing): void
    {
        if ($existing && ($existing->data['status'] ?? 'draft') !== 'draft') {
            $this->bad('name', 'Only a draft campaign can be changed.');
        }
        $t = $this->find('mk_templates', $clean['template'] ?? '');
        if (!$t || ($t->data['status'] ?? '') !== 'active') {
            $this->bad('template', 'Choose an active template.');
        }
        $s = $this->find('segments', $clean['segment'] ?? '');
        if (!$s || ($s->data['status'] ?? '') !== 'active') {
            $this->bad('segment', 'Choose an active segment.');
        }
        $p = (string) ($clean['promotion'] ?? '');
        if ($p !== '' && !$this->find('promotions', $p)) {
            $this->bad('promotion', 'Choose a promotion from the list.');
        }
        $d = trim((string) ($clean['scheduled_on'] ?? ''));
        if ($d !== '' && !$this->isDate($d)) {
            $this->bad('scheduled_on', 'Write the date as year-month-day.');
        }
    }

    public function prepareCampaign(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'draft', 'recipients' => 0, 'skipped_contact' => 0, 'skipped_consent' => 0, 'sent_on' => '', 'cancel_reason' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('campaigns', 'CM');
        }
        return $data;
    }

    public function campSchedule(Record $c, User $by): void
    {
        if (($c->data['status'] ?? '') !== 'draft') {
            $this->fail('Only a draft campaign can be scheduled.');
        }
        $d = trim((string) ($c->data['scheduled_on'] ?? ''));
        if ($d === '') {
            $this->fail('Write the day to send (edit the campaign first).');
        }
        if ($d < $this->today($by)) {
            $this->fail('The day to send is already past.');
        }
        $this->touch($c, ['status' => 'scheduled'], 'campaign_scheduled');
    }

    /** Records that the campaign went out. Nothing leaves the system: no mail or SMS provider is connected yet. */
    public function campSend(Record $c, User $by): void
    {
        if (!in_array($c->data['status'] ?? '', ['draft', 'scheduled'], true)) {
            $this->fail('A campaign that is ' . (string) ($c->data['status'] ?? '') . ' cannot be sent.');
        }
        $t = $this->find('mk_templates', $c->data['template'] ?? '');
        $s = $this->find('segments', $c->data['segment'] ?? '');
        if (!$t || ($t->data['status'] ?? '') !== 'active') {
            $this->fail('The template is missing or inactive.');
        }
        if (!$s || ($s->data['status'] ?? '') !== 'active') {
            $this->fail('The segment is missing or inactive.');
        }
        $p = $this->find('promotions', $c->data['promotion'] ?? '');
        if ($p && in_array($this->promoState($p, $this->today($by)), ['ended', 'paused'], true)) {
            $this->fail('The promotion of this campaign is ' . $this->promoState($p, $this->today($by)) . ': choose another or remove it.');
        }
        $a = $this->audience($c);
        if (count($a['recipients']) === 0) {
            $this->fail('Nobody can be reached: ' . $a['no_contact'] . ' without a contact for this channel, ' . $a['no_consent'] . ' without marketing consent.');
        }
        $this->touch($c, ['status' => 'sent', 'sent_on' => $this->today($by), 'recipients' => count($a['recipients']), 'skipped_contact' => $a['no_contact'], 'skipped_consent' => $a['no_consent']], 'campaign_sent');
    }

    public function campCancel(Record $c, ?string $reason, User $by): void
    {
        if (!in_array($c->data['status'] ?? '', ['draft', 'scheduled'], true)) {
            $this->fail('Only a draft or scheduled campaign can be cancelled.');
        }
        if (trim((string) $reason) === '') {
            $this->fail('Write the reason for cancelling.');
        }
        $this->touch($c, ['status' => 'cancelled', 'cancel_reason' => mb_substr(trim((string) $reason), 0, 190)], 'campaign_cancelled');
    }

    /* ============================== social posts ============================== */

    public function checkPost(array $clean, ?Record $existing): void
    {
        if ($existing && !in_array($existing->data['status'] ?? 'draft', ['draft', 'scheduled'], true)) {
            $this->bad('text', 'Only a draft or scheduled post can be changed.');
        }
        $pf = (string) ($clean['platform'] ?? '');
        if (!isset(self::PLATFORMS[$pf])) {
            $this->bad('platform', 'Choose the platform.');
        }
        $text = trim((string) ($clean['text'] ?? ''));
        if ($text === '') {
            $this->bad('text', 'Write the post.');
        }
        if (mb_strlen($text) > self::PLATFORMS[$pf]) {
            $this->bad('text', 'This platform allows at most ' . self::PLATFORMS[$pf] . ' characters (the post has ' . mb_strlen($text) . ').');
        }
        $link = trim((string) ($clean['link'] ?? ''));
        if ($link !== '' && !preg_match('#^https?://#i', $link)) {
            $this->bad('link', 'The link must start with http:// or https://.');
        }
        $c = (string) ($clean['campaign'] ?? '');
        if ($c !== '' && !$this->find('campaigns', $c)) {
            $this->bad('campaign', 'Choose a campaign from the list.');
        }
        $d = trim((string) ($clean['scheduled_on'] ?? ''));
        if ($d !== '' && !$this->isDate($d)) {
            $this->bad('scheduled_on', 'Write the date as year-month-day.');
        }
    }

    public function preparePost(array $data, ?Record $rec, User $by): array
    {
        $data = $this->keep($data, $rec, ['status' => 'draft', 'posted_on' => '', 'cancel_reason' => '']);
        if (empty($data['number'])) {
            $data['number'] = $rec ? (string) ($rec->data['number'] ?? '') : $this->hr()->next('social_posts', 'SP');
        }
        return $data;
    }

    public function postSchedule(Record $p, User $by): void
    {
        if (($p->data['status'] ?? '') !== 'draft') {
            $this->fail('Only a draft post can be scheduled.');
        }
        $d = trim((string) ($p->data['scheduled_on'] ?? ''));
        if ($d === '') {
            $this->fail('Write the day to post (edit the post first).');
        }
        if ($d < $this->today($by)) {
            $this->fail('The day to post is already past.');
        }
        $this->touch($p, ['status' => 'scheduled'], 'post_scheduled');
    }

    /** Records that the post was published by hand on the platform. */
    public function postPosted(Record $p, User $by): void
    {
        if (!in_array($p->data['status'] ?? '', ['draft', 'scheduled'], true)) {
            $this->fail('A post that is ' . (string) ($p->data['status'] ?? '') . ' cannot be marked as posted.');
        }
        $this->touch($p, ['status' => 'posted', 'posted_on' => $this->today($by)], 'post_posted');
    }

    public function postCancel(Record $p, ?string $reason, User $by): void
    {
        if (!in_array($p->data['status'] ?? '', ['draft', 'scheduled'], true)) {
            $this->fail('Only a draft or scheduled post can be cancelled.');
        }
        if (trim((string) $reason) === '') {
            $this->fail('Write the reason for cancelling.');
        }
        $this->touch($p, ['status' => 'cancelled', 'cancel_reason' => mb_substr(trim((string) $reason), 0, 190)], 'post_cancelled');
    }

    /* ============================== website widget ============================== */

    public function checkWidget(array $clean, ?Record $existing): void
    {
        foreach (Record::query()->where('register', 'widget_settings')->get() as $w) {
            if (!$existing || $w->id !== $existing->id) {
                $this->bad('title', 'This property already has its widget settings: change that record.');
            }
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', trim((string) ($clean['accent'] ?? '')))) {
            $this->bad('accent', 'Write the colour like #1E90FF.');
        }
        $p = (string) ($clean['promotion'] ?? '');
        if ($p !== '' && !$this->find('promotions', $p)) {
            $this->bad('promotion', 'Choose a promotion from the list.');
        }
    }

    /* ============================== dashboard ============================== */

    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        $c = Record::query()->where('register', 'campaigns')->get();
        $running = 0;
        foreach (Record::query()->where('register', 'promotions')->get() as $p) {
            if ($this->promoState($p, $today) === 'running') {
                $running++;
            }
        }
        return [
            'draft' => $c->filter(fn ($x) => ($x->data['status'] ?? '') === 'draft')->count(),
            'scheduled' => $c->filter(fn ($x) => ($x->data['status'] ?? '') === 'scheduled')->count(),
            'sent' => $c->filter(fn ($x) => ($x->data['status'] ?? '') === 'sent')->count(),
            'promos' => $running,
            'posts' => Record::query()->where('register', 'social_posts')->where('data->status', 'scheduled')->count(),
            'segments' => Record::query()->where('register', 'segments')->where('data->status', 'active')->count(),
        ];
    }
}
