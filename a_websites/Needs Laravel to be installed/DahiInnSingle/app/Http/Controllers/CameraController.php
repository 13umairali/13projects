<?php
// Dahiinn P11.S5 ID-0017 LOCKED R1
// Dahiinn P11.S5 ID-0031 LOCKED R1 (the Cameras page for staff)

namespace App\Http\Controllers;

use App\Services\CameraService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class CameraController extends Controller
{
    private function acc(): string
    {
        $a = app(TenantContext::class)->accountId();
        abort_unless($a, 403);
        return $a;
    }

    public function index(CameraService $cams)
    {
        $u = Auth::user();
        abort_unless($cams->allowed($u), 403);
        $acc = $this->acc();
        return view('security.cameras', [
            'cameras' => $cams->cameras($acc), 'events' => $cams->events($acc), 'props' => $cams->propertiesFor($acc),
            'mayManage' => $cams->mayManage($u), 'kinds' => CameraService::KINDS, 'maxLive' => CameraService::MAX_LIVE,
            'limit' => $cams->accountLimit($acc), 'eventBase' => rtrim((string) config('app.url'), '/'),
            'token' => session('camera_token'), 'tokenCamera' => session('camera_token_id'),
        ]);
    }

    public function save(Request $request, CameraService $cams)
    {
        $u = Auth::user();
        abort_unless($cams->allowed($u), 403);
        $id = $request->input('id');
        $res = $cams->save($u, is_string($id) && $id !== '' ? $id : null, $request->only(['name', 'location', 'property_id', 'kind', 'url', 'refresh_seconds']) + ['enabled' => $request->boolean('enabled')]);
        if (!$res['ok']) {
            return redirect()->route('cameras')->withErrors(['camera' => $res['error']])->withInput($request->except('url'));
        }
        $back = redirect()->route('cameras')->with('status', 'The camera was saved.');
        return isset($res['token']) ? $back->with('camera_token', $res['token'])->with('camera_token_id', $res['id']) : $back;
    }

    public function delete(string $id, CameraService $cams)
    {
        abort_unless($cams->allowed(Auth::user()), 403);
        abort_unless($cams->delete(Auth::user(), $id), 404);
        return redirect()->route('cameras')->with('status', 'The camera was deleted.');
    }

    public function token(string $id, CameraService $cams)
    {
        abort_unless($cams->allowed(Auth::user()), 403);
        $t = $cams->newToken(Auth::user(), $id);
        abort_unless($t !== null, 404);
        return redirect()->route('cameras')->with('status', 'A new event token was made. Copy it now; it is shown once.')->with('camera_token', $t)->with('camera_token_id', $id);
    }

    /** The browser asks for one camera's address; the view is written to the audit log. */
    public function live(string $id, CameraService $cams)
    {
        $r = $cams->live(Auth::user(), $id);
        return response()->json($r, $r['ok'] ? 200 : 404)->header('Cache-Control', 'no-store');
    }

    public function snapshot(string $id, CameraService $cams)
    {
        $u = Auth::user();
        abort_unless($cams->allowed($u), 403);
        $url = $cams->snapshot($u, $id);
        abort_unless($url !== null, 404);
        return redirect()->away($url);
    }

    public function incident(string $id, CameraService $cams)
    {
        $u = Auth::user();
        abort_unless($cams->allowed($u), 403);
        $r = $cams->makeIncident($u, $id);
        return $r['ok'] ? redirect()->route('cameras')->with('status', 'The incident was made. You can find it under Security > Incidents.')
            : redirect()->route('cameras')->withErrors(['camera' => $r['error']]);
    }
}
