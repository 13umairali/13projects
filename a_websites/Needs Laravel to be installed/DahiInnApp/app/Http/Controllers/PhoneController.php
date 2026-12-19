<?php
// Dahiinn P11.S3 ID-0013 LOCKED R1
// Dahiinn P11.S3 ID-0017 LOCKED R1 (the Phone page for staff)

namespace App\Http\Controllers;

use App\Services\AgentService;
use App\Services\PhoneService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PhoneController extends Controller
{
    private function acc(): string
    {
        $a = app(TenantContext::class)->accountId();
        abort_unless($a, 403);
        return $a;
    }

    public function index(PhoneService $phone)
    {
        $u = Auth::user();
        abort_unless($phone->allowed($u), 403);
        $acc = $this->acc();
        $props = DB::table('properties')->where('hotel_account_id', $acc)->orderBy('name')->get(['id', 'name'])->all();
        $props = array_values(array_filter($props, fn ($p) => app(TenantContext::class)->canAccessProperty($p->id)));
        return view('agent.phone', [
            'lines' => $phone->lines($acc), 'calls' => $phone->calls($acc), 'new' => $phone->messages($acc, 'new'), 'done' => array_slice($phone->messages($acc, 'done'), 0, 20),
            'props' => $props, 'mayManage' => $phone->mayManage($u), 'twilio' => $phone->twilioReady(), 'mode' => $phone->mode(), 'langs' => PhoneService::LANGS,
            'settings' => app(AgentService::class)->settings(),
        ]);
    }

    public function saveLine(Request $request, PhoneService $phone)
    {
        $u = Auth::user();
        abort_unless($phone->allowed($u), 403);
        $id = $request->input('id');
        $res = $phone->saveLine($u, is_string($id) && $id !== '' ? $id : null, $request->only(['number', 'label', 'handover_number', 'greeting', 'language', 'property_id', 'monthly_call_limit', 'retention_days']) + ['enabled' => $request->boolean('enabled')]);
        if (!$res['ok']) {
            return redirect()->route('agent.phone')->withErrors(['line' => $res['error']])->withInput();
        }
        return redirect()->route('agent.phone')->with('status', 'The phone line was saved.');
    }

    public function deleteLine(string $id, PhoneService $phone)
    {
        $u = Auth::user();
        abort_unless($phone->allowed($u), 403);
        abort_unless($phone->deleteLine($u, $id), 404);
        return redirect()->route('agent.phone')->with('status', 'The phone line was deleted.');
    }

    public function done(string $id, PhoneService $phone)
    {
        $u = Auth::user();
        abort_unless($phone->allowed($u), 403);
        abort_unless($phone->markDone($u, $id), 404);
        return redirect()->route('agent.phone')->with('status', 'The message was marked as handled.');
    }

    public function call(string $id, PhoneService $phone)
    {
        $u = Auth::user();
        abort_unless($phone->allowed($u), 403);
        $d = $phone->callDetail($this->acc(), $id);
        abort_unless($d, 404);
        return view('agent.phone-call', ['d' => $d]);
    }

    /** Try the receptionist without Twilio. JSON in, JSON out. */
    public function tryCall(Request $request, PhoneService $phone)
    {
        $u = Auth::user();
        abort_unless($phone->allowed($u), 403);
        $acc = $this->acc();
        $ctx = app(TenantContext::class);
        $line = null;
        $lineId = (string) $request->input('line_id', '');
        if ($lineId !== '') {
            $line = $phone->line($acc, $lineId);
            if (!$line) {
                return response()->json(['ok' => false, 'error' => 'That phone line was not found.'], 422);
            }
        }
        $sid = (string) $request->input('call_id', '');
        if ($sid === '') {
            $r = $phone->begin($line, $acc, $ctx->propertyId(), 'TEST-' . bin2hex(random_bytes(8)), '+10000000000', true);
            return response()->json(['ok' => true, 'call_id' => $r['call']->call_sid, 'say' => $r['say'], 'action' => $r['action'], 'number' => $r['number']]);
        }
        $call = $phone->callBySid($sid);
        if (!$call || $call->hotel_account_id !== $acc || !$call->is_test) {
            return response()->json(['ok' => false, 'error' => 'That test call was not found.'], 422);
        }
        $r = $phone->turn($call, (string) $request->input('text', ''));
        return response()->json(['ok' => true, 'call_id' => $call->call_sid, 'say' => $r['say'], 'action' => $r['action'], 'number' => $r['number']]);
    }
}
