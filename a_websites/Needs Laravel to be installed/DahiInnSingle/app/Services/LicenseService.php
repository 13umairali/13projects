<?php
// Dahiinn P11.S5 ID-0030 LOCKED R1

namespace App\Services;

use App\Support\Edition;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The 365-day licence of an own-use edition (sub-phase 11.1).
 *
 * First start: a 365-day period is recorded (in the database AND in storage/app/license/state.json, each with a seal).
 * Renewal: the vendor signs a licence text for this install (Ed25519); the app checks it with the public key only.
 * Turning the clock back is noticed (the last time the app ran is remembered). Honest limit: this is files on the
 * customer's own machine, so it stops honest use and casual tampering, not a determined programmer.
 */
class LicenseService
{
    public const PREFIX = 'DAHIINN-LIC1.';

    /** @var array<string,mixed> */
    private array $o;

    /** @param array<string,mixed> $options file, db(bool), pub(base64), clock(DateTimeImmutable), mode, days */
    public function __construct(array $options = [])
    {
        $this->o = $options;
    }

    public function now(): DateTimeImmutable
    {
        return $this->o['clock'] ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    private function days(): int
    {
        if (isset($this->o['days'])) {
            return (int) $this->o['days'];
        }
        $per = (array) config('edition.trial_days', []);
        return (int) ($per[$this->mode()] ?? config('edition.license_days', 365));
    }

    private function mode(): string
    {
        return (string) ($this->o['mode'] ?? Edition::mode());
    }

    private function file(): string
    {
        return (string) ($this->o['file'] ?? storage_path('app/license/state.json'));
    }

    private function useDb(): bool
    {
        if (array_key_exists('db', $this->o)) {
            return (bool) $this->o['db'];
        }
        try {
            return Schema::hasTable('dahiinn_meta');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function publicKey(): string
    {
        $b = (string) ($this->o['pub'] ?? config('edition.license_public_key', ''));
        $raw = base64_decode($b, true);
        return ($raw !== false && strlen($raw) === 32) ? $raw : '';
    }

    public static function sodiumReady(): bool
    {
        return function_exists('sodium_crypto_sign_verify_detached');
    }

    private function mac(array $s): string
    {
        $body = [];
        foreach (['install_id', 'activated_at', 'valid_until', 'last_seen', 'customer'] as $k) {
            $body[$k] = (string) ($s[$k] ?? '');
        }
        $key = hash('sha256', 'dahiinn-licence|' . $body['install_id'], true);
        return hash_hmac('sha256', json_encode($body), $key);
    }

    private function seal(array $s): array
    {
        $s['mac'] = $this->mac($s);
        return $s;
    }

    private function valid(?array $s): bool
    {
        return is_array($s) && isset($s['install_id'], $s['valid_until'], $s['last_seen'], $s['mac'])
            && hash_equals($this->mac($s), (string) $s['mac']);
    }

    /** @return array{0:?array,1:bool} [state, anythingFound] */
    private function read(): array
    {
        $found = false;
        $cands = [];
        $f = $this->file();
        if (is_file($f)) {
            $found = true;
            $j = json_decode((string) @file_get_contents($f), true);
            if ($this->valid(is_array($j) ? $j : null)) {
                $cands[] = $j;
            }
        }
        if ($this->useDb()) {
            try {
                $v = DB::table('dahiinn_meta')->where('meta_key', 'edition_license')->value('meta_value');
                if ($v !== null && $v !== '') {
                    $found = true;
                    $j = json_decode((string) $v, true);
                    if ($this->valid(is_array($j) ? $j : null)) {
                        $cands[] = $j;
                    }
                }
            } catch (\Throwable $e) {
                // the file alone is enough
            }
        }
        if (!$cands) {
            return [null, $found];
        }
        usort($cands, fn ($a, $b) => strcmp((string) $b['last_seen'], (string) $a['last_seen']));
        return [$cands[0], $found];
    }

    private function write(array $s): void
    {
        $s = $this->seal($s);
        $f = $this->file();
        if (!is_dir(dirname($f))) {
            @mkdir(dirname($f), 0775, true);
        }
        @file_put_contents($f, json_encode($s));
        if ($this->useDb()) {
            try {
                $row = ['meta_value' => json_encode($s), 'updated_at' => gmdate('Y-m-d H:i:s')];
                if (DB::table('dahiinn_meta')->where('meta_key', 'edition_license')->exists()) {
                    DB::table('dahiinn_meta')->where('meta_key', 'edition_license')->update($row);
                } else {
                    DB::table('dahiinn_meta')->insert(['meta_key' => 'edition_license'] + $row);
                }
            } catch (\Throwable $e) {
                // the file alone is enough
            }
        }
    }

    private function fmt(DateTimeImmutable $d): string
    {
        return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function parse(string $s): DateTimeImmutable
    {
        return new DateTimeImmutable($s, new DateTimeZone('UTC'));
    }

    /**
     * @return array{state:string,days_left:int,valid_until:string,install_id:string,customer:string}
     *   state: ok | expired | clock | invalid
     */
    public function status(bool $touch = true): array
    {
        $now = $this->now();
        [$s, $found] = $this->read();
        if ($s === null) {
            if ($found) {
                return ['state' => 'invalid', 'days_left' => 0, 'valid_until' => '', 'install_id' => '', 'customer' => '', 'trial' => false];
            }
            $s = [
                'install_id' => (string) Str::uuid(),
                'activated_at' => $this->fmt($now),
                'valid_until' => $this->fmt($now->modify('+' . $this->days() . ' days')),
                'last_seen' => $this->fmt($now),
                'customer' => '',
            ];
            $this->write($s);
        }
        $until = $this->parse((string) $s['valid_until']);
        $seen = $this->parse((string) $s['last_seen']);
        $left = (int) ceil(($until->getTimestamp() - $now->getTimestamp()) / 86400);

        if ($now->getTimestamp() < $seen->getTimestamp() - 86400) {
            $state = 'clock';
        } elseif ($now->getTimestamp() > $until->getTimestamp()) {
            $state = 'expired';
        } else {
            $state = 'ok';
        }
        if ($touch && $state !== 'clock' && $now->getTimestamp() > $seen->getTimestamp() + 3600) {
            $s['last_seen'] = $this->fmt($now);
            $this->write($s);
        }
        return ['state' => $state, 'days_left' => max(0, $left), 'valid_until' => (string) $s['valid_until'], 'install_id' => (string) $s['install_id'], 'customer' => (string) ($s['customer'] ?? ''), 'trial' => ((string) ($s['customer'] ?? '')) === ''];
    }

    /** @return array{0:bool,1:string} */
    public function apply(string $text): array
    {
        if (!self::sodiumReady()) {
            return [false, 'The PHP extension "sodium" is not switched on. Open php.ini, remove the ; before extension=sodium and restart the server.'];
        }
        $pub = $this->publicKey();
        if ($pub === '') {
            return [false, 'This copy has no licence public key. Ask the vendor for the licence setup.'];
        }
        $text = trim(preg_replace('/\s+/', '', $text) ?? '');
        if (strpos($text, self::PREFIX) !== 0) {
            return [false, 'This is not a Dahiinn licence text.'];
        }
        $parts = explode('.', substr($text, strlen(self::PREFIX)));
        if (count($parts) !== 2) {
            return [false, 'The licence text is incomplete. Copy all of it.'];
        }
        $payload = base64_decode(strtr($parts[0], '-_', '+/'), true);
        $sig = base64_decode(strtr($parts[1], '-_', '+/'), true);
        if ($payload === false || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return [false, 'The licence text is damaged.'];
        }
        if (!sodium_crypto_sign_verify_detached($sig, $payload, $pub)) {
            return [false, 'The licence signature is not valid.'];
        }
        $p = json_decode($payload, true);
        if (!is_array($p) || ($p['v'] ?? null) !== 1) {
            return [false, 'The licence has an unknown format.'];
        }
        $st = $this->status(false);
        if ($st['state'] === 'invalid') {
            return [false, 'The licence record of this copy is damaged. Ask the vendor.'];
        }
        if (!hash_equals($st['install_id'], (string) ($p['install_id'] ?? ''))) {
            return [false, 'This licence was made for another installation.'];
        }
        $ed = (string) ($p['edition'] ?? 'any');
        if ($ed !== 'any' && $ed !== $this->mode()) {
            return [false, 'This licence is for the edition "' . $ed . '", this copy is "' . $this->mode() . '".'];
        }
        try {
            $until = $this->parse((string) ($p['valid_until'] ?? ''));
        } catch (\Throwable $e) {
            return [false, 'The licence date is not readable.'];
        }
        if ($until->getTimestamp() <= $this->now()->getTimestamp()) {
            return [false, 'This licence has already ended.'];
        }
        [$s] = $this->read();
        if ($s === null) {
            return [false, 'The licence record of this copy is damaged. Ask the vendor.'];
        }
        $seen = $this->parse((string) $s['last_seen']);
        if ($this->now()->getTimestamp() < $seen->getTimestamp() - 86400) {
            return [false, 'The computer clock is behind the last time this program ran. Correct the date and time first.'];
        }
        $s['valid_until'] = $this->fmt($until);
        $s['customer'] = mb_substr((string) ($p['customer'] ?? ''), 0, 120);
        $s['last_seen'] = $this->fmt($this->now());
        $this->write($s);
        return [true, 'Licence accepted. This copy now runs until ' . substr($this->fmt($until), 0, 10) . '.'];
    }

    /** Used by the vendor tool and the self-test: a signed licence text. */
    public static function makeText(array $payload, string $secretKey): string
    {
        $json = json_encode($payload);
        $sig = sodium_crypto_sign_detached($json, $secretKey);
        return self::PREFIX . rtrim(strtr(base64_encode($json), '+/', '-_'), '=') . '.' . rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');
    }
}
