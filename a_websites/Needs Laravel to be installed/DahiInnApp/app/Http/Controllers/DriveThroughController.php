<?php
// Dahiinn P11.S3 ID-0021 LOCKED R1
// Dahiinn P11.S3 ID-0041 LOCKED R1 (Kitchen: the Drive-Through page, the Order-ready board and the window buttons)

namespace App\Http\Controllers;

use App\Services\DriveThroughService;
use App\Services\RecordService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class DriveThroughController extends Controller
{
    private function svc(): DriveThroughService
    {
        return app(DriveThroughService::class);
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

    public function index(Request $request)
    {
        $this->gate();
        $u = Auth::user();
        $prop = $this->prop();
        $svc = $this->svc();
        $days = in_array((int) $request->query('days', 1), [1, 7, 30], true) ? (int) $request->query('days', 1) : 1;
        return view('kitchen.drive-through', [
            'prop' => $prop, 'board' => $prop ? $svc->board($prop) : [], 'settings' => $prop ? $svc->settings($prop) : ['lanes' => 1, 'target_seconds' => DriveThroughService::DEFAULT_TARGET],
            'report' => $prop ? $svc->report($prop, $days) : null, 'days' => $days, 'mayWork' => $svc->mayWork($u), 'mayManage' => $svc->mayManage($u),
            'currency' => app(RecordService::class)->currency(),
        ]);
    }

    public function open(Request $request)
    {
        $this->gate();
        $in = $request->validate(['lane' => 'required|integer|min:1|max:3', 'car' => 'nullable|string|max:60', 'plate' => 'nullable|string|max:20', 'customer' => 'nullable|string|max:60']);
        $r = $this->svc()->openTicket(Auth::user(), $in['lane'], $in['car'] ?? '', $in['plate'] ?? '', $in['customer'] ?? '');
        if (!$r['ok']) {
            return redirect()->route('drive_through')->with('warn', $r['error'])->withInput();
        }
        return redirect()->route('kitchen.order', ['id' => $r['order_id']])->with('ok', 'Ticket ' . $r['ticket'] . ' opened. Add the dishes, then press Send to the kitchen.');
    }

    public function hand(Request $request, string $id)
    {
        $this->gate();
        $r = $this->svc()->handOver(Auth::user(), $id, (string) $request->input('method', ''));
        return redirect()->route('drive_through')->with($r['ok'] ? 'ok' : 'warn', $r['ok'] ? 'Handed over and paid.' : $r['error']);
    }

    public function left(string $id)
    {
        $this->gate();
        $r = $this->svc()->carLeft(Auth::user(), $id);
        return redirect()->route('drive_through')->with($r['ok'] ? 'ok' : 'warn', $r['ok'] ? 'The car was closed as left.' : $r['error']);
    }

    public function settings(Request $request)
    {
        $this->gate();
        $r = $this->svc()->saveSettings(Auth::user(), $request->input('lanes'), $request->input('target_seconds'));
        return redirect()->route('drive_through')->with($r['ok'] ? 'ok' : 'warn', $r['ok'] ? 'The lane settings were saved.' : $r['error']);
    }

    public function board()
    {
        $this->gate();
        return view('kitchen.drive-through-board', ['prop' => $this->prop()]);
    }

    public function boardJson()
    {
        $this->gate();
        $prop = $this->prop();
        $rows = $prop ? $this->svc()->board($prop) : [];
        $out = array_map(fn ($r) => ['ticket' => $r['ticket'], 'lane' => $r['lane'], 'stage' => $r['stage'], 'wait' => $r['wait'], 'over' => $r['over']], $rows);
        return response()->json(['ok' => true, 'rows' => $out])->header('Cache-Control', 'no-store');
    }
}
