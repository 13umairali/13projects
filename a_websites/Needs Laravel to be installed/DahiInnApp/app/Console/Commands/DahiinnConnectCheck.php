<?php
// Dahiinn P11.S3 ID-0039 LOCKED R1
// Dahiinn P11.S3 ID-0020 LOCKED R2 (checks the Claude key, the Twilio keys and the public address; prints no secret)

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class DahiinnConnectCheck extends Command
{
    protected $signature = 'Dahiinn:connect-check';
    protected $description = 'Checks the Anthropic key, the Twilio keys and the public address for the phone receptionist. Prints no secret.';

    private int $bad = 0;

    private function dahOk(string $m): void { $this->line('  [ OK ] ' . $m); }
    private function dahWarn(string $m): void { $this->line('  [WARN] ' . $m); }
    private function dahFail(string $m): void { $this->bad++; $this->line('  [FAIL] ' . $m); }

    public function handle(): int
    {
        $this->line('');
        $this->line('== Dahiinn connection check ==');

        // 1. Claude (Anthropic)
        $key = trim((string) config('dahiinn.anthropic.key', ''));
        if ($key === '') {
            $this->dahWarn('ANTHROPIC_API_KEY is not set in .env. The Assistant and the receptionist use their test mode.');
        } else {
            try {
                $r = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])->timeout(20)
                    ->post('https://api.anthropic.com/v1/messages', [
                        'model' => config('dahiinn.anthropic.model', 'claude-sonnet-5-5'),
                        'max_tokens' => 16,
                        'messages' => [['role' => 'user', 'content' => 'Reply with the word OK.']],
                    ]);
                if ($r->successful()) {
                    $this->dahOk('Claude answered. The Anthropic key works.');
                } elseif (in_array($r->status(), [401, 403], true)) {
                    $this->dahFail('Anthropic refused the key (status ' . $r->status() . '). Check ANTHROPIC_API_KEY in .env, then run: php artisan config:clear');
                } else {
                    $this->dahFail('Anthropic answered with status ' . $r->status() . '. ' . substr(strip_tags((string) $r->body()), 0, 160));
                }
            } catch (\Throwable $e) {
                $this->dahFail('Could not reach Anthropic: ' . substr($e->getMessage(), 0, 160));
            }
        }

        // 2. Twilio keys
        $sid = trim((string) config('dahiinn_phone.sid', ''));
        $tok = trim((string) config('dahiinn_phone.token', ''));
        if ($sid === '' || $tok === '') {
            $this->dahWarn('TWILIO_ACCOUNT_SID and TWILIO_AUTH_TOKEN are not both set in .env. Real calls are refused until they are.');
        } else {
            try {
                $r = Http::withBasicAuth($sid, $tok)->timeout(20)->get('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '.json');
                if ($r->successful()) {
                    $this->dahOk('Twilio accepted the keys (account status: ' . (string) ($r->json('status') ?? 'unknown') . ').');
                } elseif (in_array($r->status(), [401, 403], true)) {
                    $this->dahFail('Twilio refused the keys (status ' . $r->status() . '). Check TWILIO_ACCOUNT_SID and TWILIO_AUTH_TOKEN.');
                } else {
                    $this->dahFail('Twilio answered with status ' . $r->status() . '.');
                }
            } catch (\Throwable $e) {
                $this->dahFail('Could not reach Twilio: ' . substr($e->getMessage(), 0, 160));
            }
        }

        // 3. Public address
        $base = rtrim(trim((string) config('dahiinn_phone.public_url', '')), '/');
        if ($base === '') {
            $this->dahWarn('TWILIO_WEBHOOK_BASE is not set. It must be the public https address that reaches this site, for example https://abc123.ngrok-free.app');
        } elseif (stripos($base, 'https://') !== 0) {
            $this->dahFail('TWILIO_WEBHOOK_BASE must start with https:// (it is: ' . $base . ').');
        } else {
            $this->dahOk('In the Twilio console set the number\'s voice webhook (HTTP POST) to:  ' . $base . '/twilio/voice');
            try {
                $r = Http::timeout(15)->withoutRedirecting()->asForm()->post($base . '/twilio/voice', ['CallSid' => 'CHECK', 'To' => '+10000000000']);
                if ($r->status() === 403) {
                    $this->dahOk('The public address reaches Dahiinn, and an unsigned call is refused (that is correct).');
                } else {
                    $this->dahFail('The public address answered with status ' . $r->status() . ' (expected 403 for an unsigned call). Is the tunnel running and pointing to this site?');
                }
            } catch (\Throwable $e) {
                $this->dahFail('Could not reach ' . $base . ': ' . substr($e->getMessage(), 0, 160));
            }
        }

        // 4. Lines
        try {
            $n = DB::table('phone_lines')->where('enabled', 1)->count();
            if ($n === 0) {
                $this->dahWarn('No phone line is switched on yet. Open Assistant > Phone and add the Twilio number.');
            } else {
                $this->dahOk($n . ' phone line(s) switched on. The number on the line must match the Twilio number exactly (like +15551234567).');
            }
        } catch (\Throwable $e) {
            $this->dahFail('The phone tables could not be read.');
        }

        $this->line('');
        $this->line($this->bad === 0 ? 'No problems found.' : $this->bad . ' problem(s) found. Fix them and run this check again.');
        return $this->bad === 0 ? self::SUCCESS : self::FAILURE;
    }
}
