<?php
// Dahiinn P11.S1 ID-0024 LOCKED R2
// Dahiinn P11.S1 ID-0051 LOCKED R1 (the address the Attendance app talks to: link, status, punch, unlink)

namespace App\Http\Controllers;

use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AttendanceApiController extends Controller
{
    private function out(array $data, int $status = 200)
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store');
    }

    private function boot(Request $request, AttendanceService $svc): array
    {
        $h = (string) $request->header('Authorization', '');
        return $svc->boot(stripos($h, 'Bearer ') === 0 ? trim(substr($h, 7)) : '');
    }

    public function pair(Request $request, AttendanceService $svc)
    {
        $r = $svc->pair((string) $request->input('code', ''), (string) $request->input('label', ''), $request->boolean('consent'));
        if ($r['status'] !== 200) {
            return $this->out(['ok' => false, 'error' => $r['error']], $r['status']);
        }
        return $this->out(['ok' => true, 'token' => $r['token'], 'staff' => $r['staff'], 'hotel' => $r['hotel']]);
    }

    public function status(Request $request, AttendanceService $svc)
    {
        $b = $this->boot($request, $svc);
        if (!$b['ok']) {
            return $this->out(['ok' => false, 'error' => $b['error']], $b['status']);
        }
        return $this->out($svc->status($b));
    }

    public function punch(Request $request, AttendanceService $svc)
    {
        $b = $this->boot($request, $svc);
        if (!$b['ok']) {
            return $this->out(['ok' => false, 'error' => $b['error']], $b['status']);
        }
        $file = $request->file('selfie');
        $r = $svc->punch($b, $request->only(['kind', 'lat', 'lng', 'accuracy', 'mock']), $file instanceof \Illuminate\Http\UploadedFile ? $file : null);
        $code = $r['status'] ?? 200;
        unset($r['status']);
        return $this->out($r, $code);
    }

    public function unpair(Request $request, AttendanceService $svc)
    {
        $b = $this->boot($request, $svc);
        if (!$b['ok']) {
            return $this->out(['ok' => false, 'error' => $b['error']], $b['status']);
        }
        $svc->unpair($b['d']);
        return $this->out(['ok' => true]);
    }

    /** The public page where staff download the app (the file itself holds no key and no hotel address). */
    public function getApp(AttendanceService $svc)
    {
        return view('attendance.get-app', ['apk' => $svc->apk()]);
    }

    public function apk(AttendanceService $svc)
    {
        $a = $svc->apk();
        abort_unless($a['path'], 404);
        return response()->download($a['path'], 'Dahiinn-Attendance.apk', ['Content-Type' => 'application/vnd.android.package-archive', 'Cache-Control' => 'no-store']);
    }
}
