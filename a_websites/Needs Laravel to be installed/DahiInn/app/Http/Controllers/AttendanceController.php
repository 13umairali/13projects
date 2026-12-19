<?php
// Dahiinn P11.S1 ID-0025 LOCKED R2
// Dahiinn P11.S1 ID-0052 LOCKED R1 (HR: the live attendance day, the setup page, link codes, selfies)

namespace App\Http\Controllers;

use App\Services\AttendanceService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AttendanceController extends Controller
{
    private function svc(): AttendanceService
    {
        return app(AttendanceService::class);
    }

    private function prop(): ?string
    {
        $p = app(TenantContext::class)->propertyId();
        return is_string($p) && $p !== '' ? $p : null;
    }

    private function gate(): void
    {
        abort_unless($this->svc()->allowed(Auth::user()), 403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
    }

    public function live(Request $request)
    {
        $this->gate();
        $prop = $this->prop();
        $svc = $this->svc();
        $data = null;
        $date = '';
        $p = $prop ? $svc->property($prop) : null;
        if ($prop && $p) {
            [$today] = $svc->now($p);
            $date = (string) $request->query('date', $today);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > $today || $date < date('Y-m-d', strtotime($today . ' -400 days'))) {
                $date = $today;
            }
            $data = $svc->dayRows($prop, $date);
        }
        return view('attendance.live', ['prop' => $prop, 'p' => $p, 'date' => $date, 'data' => $data, 'mayManage' => $svc->mayManage(Auth::user()), 'staff' => $prop ? $svc->staff() : []]);
    }

    public function close(Request $request)
    {
        $this->gate();
        $prop = $this->prop();
        abort_unless($prop, 422);
        $r = $this->svc()->closeDay(Auth::user(), $prop, (string) $request->input('date', ''));
        $date = (string) $request->input('date', '');
        if (!$r['ok']) {
            return redirect()->route('attendance.live', ['date' => $date])->with('warn', $r['error']);
        }
        return redirect()->route('attendance.live', ['date' => $date])->with('ok', 'The day was closed: ' . $r['absent'] . ' absent, ' . $r['leave'] . ' on leave, ' . $r['off'] . ' day off recorded.');
    }

    public function correct(Request $request)
    {
        $this->gate();
        $prop = $this->prop();
        abort_unless($prop, 422);
        $r = $this->svc()->correct(Auth::user(), $prop, $request->only(['staff', 'date', 'status', 'check_in', 'check_out', 'reason']));
        $date = (string) $request->input('date', '');
        if (!$r['ok']) {
            return redirect()->route('attendance.live', ['date' => $date])->with('warn', $r['error'])->withInput();
        }
        return redirect()->route('attendance.live', ['date' => $date])->with('ok', 'The correction was saved and written to the audit log.');
    }

    public function setup()
    {
        $this->gate();
        $prop = $this->prop();
        $svc = $this->svc();
        $p = $prop ? $svc->property($prop) : null;
        $staff = [];
        $off = [];
        $set = AttendanceService::DEFAULTS;
        if ($prop && $p) {
            $set = $svc->settings($prop);
            foreach ($svc->staff() as $s) {
                if ((string) $s->property_id === $prop) {
                    $staff[] = $s;
                    $off[(string) $s->id] = $svc->offDay((string) $s->id, $set);
                }
            }
        }
        return view('attendance.setup', [
            'prop' => $prop, 'p' => $p, 'set' => $set, 'staff' => $staff, 'off' => $off, 'devices' => $prop ? $svc->devices($prop) : [], 'days' => AttendanceService::DAYS,
            'mayManage' => $svc->mayManage(Auth::user()), 'mayConfigure' => $svc->mayConfigure(Auth::user()), 'apk' => $svc->apk(),
            'code' => session('attendance_code'), 'codeName' => session('attendance_code_name'), 'codeUntil' => session('attendance_code_until'),
            'server' => rtrim((string) config('app.url'), '/'),
        ]);
    }

    public function settings(Request $request)
    {
        $this->gate();
        $prop = $this->prop();
        abort_unless($prop, 422);
        $svc = $this->svc();
        if ($request->filled('latitude') || $request->filled('longitude')) {
            $l = $svc->saveLocation(Auth::user(), $prop, $request->input('latitude'), $request->input('longitude'));
            if (!$l['ok']) {
                return redirect()->route('attendance.setup')->with('warn', $l['error'])->withInput();
            }
        }
        $r = $svc->saveSettings(Auth::user(), $prop, $request->only(['radius_m', 'accuracy_m', 'grace_min', 'early_min', 'weekly_off', 'default_start', 'default_end', 'keep_days']) + ['enabled' => $request->boolean('enabled')]);
        if (!$r['ok']) {
            return redirect()->route('attendance.setup')->with('warn', $r['error'])->withInput();
        }
        return redirect()->route('attendance.setup')->with('ok', 'The attendance rules were saved.');
    }

    public function off(Request $request)
    {
        $this->gate();
        $prop = $this->prop();
        abort_unless($prop, 422);
        $r = $this->svc()->saveOffDays(Auth::user(), $prop, (array) $request->input('off', []));
        return redirect()->route('attendance.setup')->with($r['ok'] ? 'ok' : 'warn', $r['ok'] ? 'The weekly days off were saved.' : $r['error']);
    }

    public function code(Request $request)
    {
        $this->gate();
        $prop = $this->prop();
        abort_unless($prop, 422);
        $r = $this->svc()->issueCode(Auth::user(), $prop, (string) $request->input('staff', ''));
        if (!$r['ok']) {
            return redirect()->route('attendance.setup')->with('warn', $r['error']);
        }
        return redirect()->route('attendance.setup')->with('attendance_code', $r['code'])->with('attendance_code_name', $r['name'])->with('attendance_code_until', $r['expires']);
    }

    public function revoke(string $id)
    {
        $this->gate();
        abort_unless($this->svc()->revoke(Auth::user(), $id), 404);
        return redirect()->route('attendance.setup')->with('ok', 'The phone was unlinked.');
    }

    public function selfie(Request $request, string $id)
    {
        $this->gate();
        $path = $this->svc()->selfie(Auth::user(), $id, $request->boolean('full'));
        abort_unless($path, 404);
        return response(Storage::disk('local')->get($path), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=300', 'X-Content-Type-Options' => 'nosniff']);
    }
}
