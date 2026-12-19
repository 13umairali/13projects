<?php
// Dahiinn P11.S5 ID-0014 LOCKED R1
// Dahiinn P11.S5 ID-0016 LOCKED R1 (Twilio calls in here; the signature is checked first)

namespace App\Http\Controllers;

use App\Services\PhoneService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PhoneWebhookController extends Controller
{
    /** The address Twilio called, exactly as Twilio signed it. */
    private function signedUrl(Request $request): string
    {
        $base = rtrim((string) config('dahiinn_phone.public_url', ''), '/');
        return $base !== '' ? $base . $request->getRequestUri() : $request->fullUrl();
    }

    /** Where Twilio sends what the caller says next. */
    private function turnUrl(): string
    {
        $base = rtrim((string) config('dahiinn_phone.public_url', ''), '/');
        return $base !== '' ? $base . route('twilio.turn', [], false) : route('twilio.turn', [], true);
    }

    private function verified(Request $request, PhoneService $phone): bool
    {
        if (!$phone->twilioReady()) {
            return false;
        }
        return PhoneService::signatureOk($this->signedUrl($request), $request->post(), (string) $request->header('X-Twilio-Signature', ''), (string) config('dahiinn_phone.token'));
    }

    private function xml(string $inner, int $status = 200)
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><Response>' . $inner . '</Response>', $status, ['Content-Type' => 'text/xml; charset=utf-8']);
    }

    private function e(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** What Twilio is told to do: say it and listen, say it and hang up, or say it and put the caller through. */
    private function twiml(array $r, string $language, string $turnUrl)
    {
        $say = '<Say language="' . $this->e($language) . '">' . $this->e($r['say']) . '</Say>';
        if ($r['action'] === 'handover' && !empty($r['number'])) {
            return $this->xml($say . '<Dial>' . $this->e((string) $r['number']) . '</Dial>');
        }
        if ($r['action'] === 'hangup') {
            return $this->xml($say . '<Hangup/>');
        }
        return $this->xml('<Gather input="speech" language="' . $this->e($language) . '" speechTimeout="auto" action="' . $this->e($turnUrl) . '" method="POST">' . $say . '</Gather>'
            . '<Say language="' . $this->e($language) . '">I did not hear anything. Goodbye.</Say><Hangup/>');
    }

    /** A call arrives. */
    public function voice(Request $request, PhoneService $phone)
    {
        if (!$this->verified($request, $phone)) {
            return response('Forbidden', 403);
        }
        $line = $phone->lineByNumber((string) $request->post('To', ''));
        if (!$line) {
            return $this->xml('<Say>This number is not in service. Goodbye.</Say><Hangup/>');
        }
        $sid = substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->post('CallSid', '')) ?? '', 0, 64);
        if ($sid === '') {
            return response('Bad request', 400);
        }
        $r = $phone->begin($line, (string) $line->hotel_account_id, $line->property_id, $sid, (string) $request->post('From', ''), false);
        return $this->twiml($r, (string) $line->language, $this->turnUrl());
    }

    /** The caller said something. */
    public function turn(Request $request, PhoneService $phone)
    {
        if (!$this->verified($request, $phone)) {
            return response('Forbidden', 403);
        }
        $sid = substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->post('CallSid', '')) ?? '', 0, 64);
        $call = $sid !== '' ? $phone->callBySid($sid) : null;
        if (!$call) {
            return $this->xml('<Say>Sorry, this call could not be found. Goodbye.</Say><Hangup/>');
        }
        $line = $call->line_id ? \Illuminate\Support\Facades\DB::table('phone_lines')->where('id', $call->line_id)->first() : null;
        $lang = $line && isset(PhoneService::LANGS[$line->language]) ? (string) $line->language : 'en-US';
        $r = $phone->turn($call, (string) $request->post('SpeechResult', ''));
        return $this->twiml($r, $lang, $this->turnUrl());
    }
}
