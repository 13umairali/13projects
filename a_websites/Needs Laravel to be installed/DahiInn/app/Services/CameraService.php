<?php
// Dahiinn P11.S1 ID-0016 LOCKED R2
// Dahiinn P11.S1 ID-0030 LOCKED R1 (CCTV cameras: list, live view, events, incidents)

namespace App\Services;

use App\Models\User;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cameras. Dahiinn keeps only the camera's address (encrypted) and the events a camera reports. It never carries or stores video:
 * the staff browser plays the stream straight from the hotel's own converter or recorder.
 * Level 1 'link'  : an Open button to the camera or recorder page.
 * Level 2 'frame' : a stream page (for example from go2rtc or MediaMTX) shown in a frame; 'image' : a snapshot or MJPEG address refreshed every few seconds.
 * Level 3 events  : the camera calls a web address with a secret token; the event is listed and can become a Security incident.
 */
class CameraService
{
    public const MAX_PER_PROPERTY = 64;
    public const MAX_PER_ACCOUNT = 500;
    public const MAX_LIVE = 16;
    public const EVENTS_PER_HOUR = 120;
    public const KEEP_EVENT_DAYS = 30;
    public const MANAGE_RANK = 70;
    public const KINDS = ['link' => 'Open button only', 'frame' => 'Live page in a frame', 'image' => 'Snapshot or MJPEG picture'];
    public const EVENT_KINDS = ['motion' => 'Motion', 'line' => 'Line crossed', 'face' => 'Face', 'plate' => 'Number plate', 'tamper' => 'Tamper', 'other' => 'Other'];

    private function ctx(): TenantContext
    {
        return app(TenantContext::class);
    }

    /** Staff who may open Security and whose plan has it. */
    public function allowed(?User $u): bool
    {
        if (!$u || !$this->ctx()->accountId()) {
            return false;
        }
        if (!$this->planFeature((string) $this->ctx()->accountId(), 'cameras', true)) {
            return false;
        }
        return app(FeatureService::class)->denial($u, 'security', 'security.incidents') === null
            && app(PermissionService::class)->can($u, 'mod_security', 'view');
    }

    public function mayManage(?User $u): bool
    {
        return $this->allowed($u) && (int) $u->rank >= self::MANAGE_RANK;
    }

    private function planFeatures(string $acc): array
    {
        $plan = DB::table('hotel_accounts')->where('id', $acc)->value('plan_id');
        if (!$plan) {
            return [];
        }
        return (array) (json_decode((string) DB::table('plans')->where('id', $plan)->value('features'), true) ?: []);
    }

    private function planFeature(string $acc, string $key, $default)
    {
        $f = $this->planFeatures($acc);
        return array_key_exists($key, $f) ? $f[$key] : $default;
    }

    /** The most cameras this account may have: the plan's camera_limit when set, never above MAX_PER_ACCOUNT. */
    public function accountLimit(string $acc): int
    {
        $v = (int) $this->planFeature($acc, 'camera_limit', self::MAX_PER_ACCOUNT);
        return max(0, min(self::MAX_PER_ACCOUNT, $v));
    }

    /** A web address a browser may open: http or https only. Returns null when it is not acceptable. */
    public static function cleanUrl($v, int $max = 500): ?string
    {
        $v = trim((string) $v);
        if ($v === '' || strlen($v) > $max || preg_match('/[\x00-\x20<>"\'\\\\]/', $v)) {
            return null;
        }
        $p = parse_url($v);
        if (!$p || empty($p['scheme']) || !in_array(strtolower($p['scheme']), ['http', 'https'], true) || empty($p['host'])) {
            return null;
        }
        return $v;
    }

    private function tidy($s, int $max): string
    {
        $s = strip_tags((string) $s);
        $s = preg_replace('/[\x00-\x1F]+/', ' ', $s) ?? $s;
        $s = preg_replace('/\s+/', ' ', $s) ?? $s;
        return trim(mb_substr($s, 0, $max));
    }

    public function propertiesFor(string $acc): array
    {
        $rows = DB::table('properties')->where('hotel_account_id', $acc)->orderBy('name')->get(['id', 'name'])->all();
        return array_values(array_filter($rows, fn ($p) => $this->ctx()->canAccessProperty($p->id)));
    }

    /** Cameras of properties this person may reach. URLs are never included. */
    public function cameras(string $acc): array
    {
        $ids = array_map(fn ($p) => $p->id, $this->propertiesFor($acc));
        if (!$ids) {
            return [];
        }
        $rows = DB::table('cameras')->where('hotel_account_id', $acc)->whereIn('property_id', $ids)->orderBy('name')->get()->all();
        foreach ($rows as $r) {
            $r->host = $this->hostOf($r);
            $r->has_token = !empty($r->token_hash);
            unset($r->url, $r->token_hash);
        }
        return $rows;
    }

    private function hostOf(object $r): string
    {
        try {
            $u = $r->url ? Crypt::decryptString($r->url) : '';
        } catch (\Throwable $e) {
            return '(unreadable)';
        }
        $h = $u !== '' ? (string) parse_url($u, PHP_URL_HOST) : '';
        return $h;
    }

    public function find(string $acc, string $id): ?object
    {
        if (!Str::isUuid($id)) {
            return null;
        }
        $c = DB::table('cameras')->where('hotel_account_id', $acc)->where('id', $id)->first();
        return ($c && $this->ctx()->canAccessProperty($c->property_id)) ? $c : null;
    }

    /** @return array{ok:bool,error?:string,id?:string,token?:string} the token is returned once, for a new camera */
    public function save(User $u, ?string $id, array $in): array
    {
        $acc = (string) $this->ctx()->accountId();
        if (!$this->mayManage($u)) {
            return ['ok' => false, 'error' => 'Only an owner can change the cameras.'];
        }
        $name = $this->tidy($in['name'] ?? '', 80);
        if ($name === '') {
            return ['ok' => false, 'error' => 'Give the camera a name.'];
        }
        $prop = trim((string) ($in['property_id'] ?? ''));
        if (!(Str::isUuid($prop) && DB::table('properties')->where('id', $prop)->where('hotel_account_id', $acc)->exists() && $this->ctx()->canAccessProperty($prop))) {
            return ['ok' => false, 'error' => 'Choose a property from the list.'];
        }
        $kind = (string) ($in['kind'] ?? 'link');
        if (!isset(self::KINDS[$kind])) {
            return ['ok' => false, 'error' => 'Choose how the camera is shown.'];
        }
        $existing = $id !== null ? $this->find($acc, $id) : null;
        if ($id !== null && !$existing) {
            return ['ok' => false, 'error' => 'That camera was not found.'];
        }
        $urlIn = trim((string) ($in['url'] ?? ''));
        $url = $existing ? $existing->url : null;
        if ($urlIn !== '') {
            $clean = self::cleanUrl($urlIn);
            if ($clean === null) {
                return ['ok' => false, 'error' => 'The camera address must start with http:// or https:// and have no spaces.'];
            }
            $url = Crypt::encryptString($clean);
        }
        if ($url === null) {
            return ['ok' => false, 'error' => 'Enter the camera address.'];
        }
        $refresh = max(2, min(60, (int) ($in['refresh_seconds'] ?? 5)));
        $row = [
            'property_id' => $prop, 'name' => $name, 'location' => $this->tidy($in['location'] ?? '', 80), 'kind' => $kind, 'url' => $url,
            'refresh_seconds' => $refresh, 'enabled' => !empty($in['enabled']), 'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        if ($existing) {
            DB::table('cameras')->where('id', $existing->id)->update($row);
            app(AuditService::class)->log('camera.updated', null, ['camera' => $existing->id], $acc, $prop);
            return ['ok' => true, 'id' => $existing->id];
        }
        if (DB::table('cameras')->where('property_id', $prop)->count() >= self::MAX_PER_PROPERTY) {
            return ['ok' => false, 'error' => 'This property already has ' . self::MAX_PER_PROPERTY . ' cameras, the most allowed.'];
        }
        $limit = $this->accountLimit($acc);
        if (DB::table('cameras')->where('hotel_account_id', $acc)->count() >= $limit) {
            return ['ok' => false, 'error' => 'Your plan allows ' . $limit . ' camera(s). Ask for a bigger plan to add more.'];
        }
        $token = bin2hex(random_bytes(20));
        $newId = (string) Str::uuid();
        DB::table('cameras')->insert($row + ['id' => $newId, 'hotel_account_id' => $acc, 'token_hash' => hash('sha256', $token), 'created_at' => gmdate('Y-m-d H:i:s')]);
        app(AuditService::class)->log('camera.added', null, ['camera' => $newId], $acc, $prop);
        return ['ok' => true, 'id' => $newId, 'token' => $token];
    }

    /** A new event token (the old one stops working). Shown once. */
    public function newToken(User $u, string $id): ?string
    {
        $acc = (string) $this->ctx()->accountId();
        $c = $this->mayManage($u) ? $this->find($acc, $id) : null;
        if (!$c) {
            return null;
        }
        $token = bin2hex(random_bytes(20));
        DB::table('cameras')->where('id', $c->id)->update(['token_hash' => hash('sha256', $token), 'updated_at' => gmdate('Y-m-d H:i:s')]);
        app(AuditService::class)->log('camera.token.renewed', null, ['camera' => $c->id], $acc, $c->property_id);
        return $token;
    }

    public function delete(User $u, string $id): bool
    {
        $acc = (string) $this->ctx()->accountId();
        $c = $this->mayManage($u) ? $this->find($acc, $id) : null;
        if (!$c) {
            return false;
        }
        DB::table('camera_events')->where('camera_id', $c->id)->delete();
        DB::table('cameras')->where('id', $c->id)->delete();
        app(AuditService::class)->log('camera.deleted', null, ['camera' => $c->id], $acc, $c->property_id);
        return true;
    }

    /** Hand the address to the browser for one live view, and write who looked. @return array{ok:bool,error?:string,kind?:string,url?:string,refresh?:int} */
    public function live(User $u, string $id): array
    {
        $acc = (string) $this->ctx()->accountId();
        $c = $this->allowed($u) ? $this->find($acc, $id) : null;
        if (!$c || !$c->enabled) {
            return ['ok' => false, 'error' => 'That camera is not available.'];
        }
        try {
            $url = Crypt::decryptString((string) $c->url);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'The saved address cannot be read. Enter it again.'];
        }
        app(AuditService::class)->log('camera.viewed', null, ['camera' => $c->id, 'name' => $c->name], $acc, $c->property_id);
        return ['ok' => true, 'kind' => $c->kind, 'url' => $url, 'refresh' => (int) $c->refresh_seconds];
    }

    /** What a camera reported. Called from the webhook: no signed-in person. @return array{status:int,saved:bool} */
    public function receiveEvent(string $id, string $token, array $in): array
    {
        $c = Str::isUuid($id) ? DB::table('cameras')->where('id', $id)->first() : null;
        if (!$c || !$c->enabled || $token === '' || empty($c->token_hash) || !hash_equals((string) $c->token_hash, hash('sha256', $token))) {
            return ['status' => 403, 'saved' => false];
        }
        $now = gmdate('Y-m-d H:i:s');
        if (mt_rand(1, 20) === 1) {
            DB::table('camera_events')->where('created_at', '<', gmdate('Y-m-d H:i:s', time() - self::KEEP_EVENT_DAYS * 86400))->delete();
        }
        if (DB::table('camera_events')->where('camera_id', $c->id)->where('created_at', '>=', gmdate('Y-m-d H:i:s', time() - 3600))->count() >= self::EVENTS_PER_HOUR) {
            return ['status' => 200, 'saved' => false];
        }
        $kind = strtolower((string) ($in['kind'] ?? 'motion'));
        $kind = isset(self::EVENT_KINDS[$kind]) ? $kind : 'other';
        $snap = self::cleanUrl($in['snapshot_url'] ?? '');
        DB::table('camera_events')->insert([
            'id' => (string) Str::uuid(), 'hotel_account_id' => $c->hotel_account_id, 'property_id' => $c->property_id, 'camera_id' => $c->id,
            'kind' => $kind, 'note' => $this->tidy($in['note'] ?? '', 200), 'snapshot_url' => $snap ? Crypt::encryptString($snap) : null, 'created_at' => $now,
        ]);
        return ['status' => 200, 'saved' => true];
    }

    /** Recent events of cameras this person may reach. Snapshot addresses are not included (see snapshot()). */
    public function events(string $acc, int $limit = 40): array
    {
        $ids = array_map(fn ($p) => $p->id, $this->propertiesFor($acc));
        if (!$ids) {
            return [];
        }
        $rows = DB::table('camera_events as e')->join('cameras as c', 'c.id', '=', 'e.camera_id')
            ->where('e.hotel_account_id', $acc)->whereIn('e.property_id', $ids)->orderByDesc('e.created_at')->limit($limit)
            ->get(['e.id', 'e.kind', 'e.note', 'e.snapshot_url', 'e.incident_id', 'e.created_at', 'c.name as camera', 'c.location as location'])->all();
        foreach ($rows as $r) {
            $r->has_snapshot = !empty($r->snapshot_url);
            $r->kind_label = self::EVENT_KINDS[$r->kind] ?? 'Other';
            unset($r->snapshot_url);
        }
        return $rows;
    }

    /** The snapshot address of one event, for a person who may see it (written to the audit log). */
    public function snapshot(User $u, string $eventId): ?string
    {
        $acc = (string) $this->ctx()->accountId();
        if (!$this->allowed($u) || !Str::isUuid($eventId)) {
            return null;
        }
        $e = DB::table('camera_events')->where('hotel_account_id', $acc)->where('id', $eventId)->first();
        if (!$e || !$e->snapshot_url || !$this->ctx()->canAccessProperty($e->property_id)) {
            return null;
        }
        try {
            $url = Crypt::decryptString((string) $e->snapshot_url);
        } catch (\Throwable $ex) {
            return null;
        }
        app(AuditService::class)->log('camera.snapshot.viewed', null, ['event' => $e->id], $acc, $e->property_id);
        return $url;
    }

    /** Turn an event into a Security incident, saved as the person pressing the button. @return array{ok:bool,error?:string} */
    public function makeIncident(User $u, string $eventId): array
    {
        $acc = (string) $this->ctx()->accountId();
        if (!$this->allowed($u) || !Str::isUuid($eventId)) {
            return ['ok' => false, 'error' => 'That event was not found.'];
        }
        $e = DB::table('camera_events')->where('hotel_account_id', $acc)->where('id', $eventId)->first();
        if (!$e || !$this->ctx()->canAccessProperty($e->property_id)) {
            return ['ok' => false, 'error' => 'That event was not found.'];
        }
        if ($e->incident_id) {
            return ['ok' => false, 'error' => 'An incident was already made from this event.'];
        }
        if (!Registers::has('incidents')) {
            return ['ok' => false, 'error' => 'Incidents are not available.'];
        }
        $reg = Registers::get('incidents');
        if (app(FeatureService::class)->denial($u, $reg['module'], $reg['module'] . '.' . $reg['feature']) !== null || !app(PermissionService::class)->can($u, $reg['screen'], 'add')) {
            return ['ok' => false, 'error' => 'You may not add incidents.'];
        }
        $cur = $this->ctx()->propertyId();
        if ((string) $cur !== (string) $e->property_id) {
            return ['ok' => false, 'error' => 'This event belongs to another property. Switch to that property (top bar) and try again.'];
        }
        $cam = DB::table('cameras')->where('id', $e->camera_id)->first();
        $tz = (string) (DB::table('properties')->where('id', $e->property_id)->value('timezone') ?: 'UTC');
        if (!in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            $tz = 'UTC';
        }
        $at = new \DateTimeImmutable((string) $e->created_at . ' UTC');
        $local = $at->setTimezone(new \DateTimeZone($tz));
        $label = self::EVENT_KINDS[$e->kind] ?? 'Other';
        $base = [
            'title' => 'Camera alert: ' . ($cam ? $cam->name : 'camera') . ' (' . strtolower($label) . ')',
            'kind' => $e->kind === 'tamper' ? 'other' : 'suspicious', 'severity' => $e->kind === 'tamper' ? 'medium' : 'low',
            'occurred_time' => $local->format('H:i'), 'location' => $cam ? ($cam->location !== '' ? $cam->location : $cam->name) : '',
            'reported_by' => 'Camera system', 'description' => trim('Reported by a camera at ' . $local->format('Y-m-d H:i') . '. ' . $e->note),
        ];
        $svc = app(RecordService::class);
        $last = null;
        foreach ([$local->format('Y-m-d'), $local->modify('-1 day')->format('Y-m-d')] as $day) {
            try {
                $clean = $svc->validate($reg, $base + ['occurred_on' => $day], true);
                $rec = $svc->save($reg, null, $clean, $u);
                DB::table('camera_events')->where('id', $e->id)->update(['incident_id' => (string) $rec->id]);
                app(AuditService::class)->log('camera.incident.made', null, ['event' => $e->id, 'record' => (string) $rec->id], $acc, $e->property_id);
                return ['ok' => true];
            } catch (ValidationException $ex) {
                $last = mb_substr(implode(' ', $ex->validator->errors()->all()), 0, 300);
            } catch (\Throwable $ex) {
                return ['ok' => false, 'error' => 'The incident could not be saved. Nothing was changed.'];
            }
        }
        return ['ok' => false, 'error' => $last ?: 'The incident could not be saved.'];
    }
}
