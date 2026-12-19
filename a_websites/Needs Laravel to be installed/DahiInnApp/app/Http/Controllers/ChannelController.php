<?php
// Dahiinn P7.S1 ID-0005 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\ChannelService;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Pages and buttons of the Channel Manager (sub-phase 7.1). The registers are the normal register pages. */
class ChannelController extends Controller
{
    public function __construct(private ChannelService $svc)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'channel', 'channel.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_channel', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    private function days(Request $r): int
    {
        $d = trim((string) $r->input('days', '30'));
        return ctype_digit($d) ? (int) $d : 0;
    }

    public function push(Request $r)
    {
        $this->gate('rate_availability_push', 'view');
        $today = app(FrontDeskService::class)->today(Auth::user());
        $channels = Record::query()->where('register', 'channels')->where('data->status', 'active')->orderBy('title')->get();
        $from = trim((string) $r->query('from', '')) !== '' ? (string) $r->query('from') : $today;
        $days = $r->query('days') !== null ? $this->days($r) : 30;
        $preview = null;
        $error = null;
        $ch = null;
        if ($r->query('channel')) {
            $ch = $channels->firstWhere('id', (string) $r->query('channel'));
            if ($ch) {
                try {
                    $preview = $this->svc->pushPlan($ch, $from, $days);
                } catch (\InvalidArgumentException $e) {
                    $error = $e->getMessage();
                }
            } else {
                $error = 'Choose one of the active channels.';
            }
        }
        $recent = array_values(array_filter($this->svc->logs(60), fn ($l) => ($l->data['kind'] ?? '') === 'rates and availability'));
        return view('channel.push', ['channels' => $channels, 'ch' => $ch, 'from' => $from, 'days' => $days, 'preview' => $preview, 'error' => $error, 'recent' => array_slice($recent, 0, 10), 'today' => $today]);
    }

    public function pushPrepare(Request $r)
    {
        $this->gate('rate_availability_push', 'edit');
        $in = $r->validate(['channel' => 'required|string|max:40', 'from' => 'required|string|max:10', 'days' => 'required|string|max:4']);
        $back = redirect()->route('channel.push', ['channel' => $in['channel'], 'from' => $in['from'], 'days' => $in['days']]);
        try {
            $this->svc->pushPrepare($this->rec('channels', $in['channel']), $in['from'], ctype_digit($in['days']) ? (int) $in['days'] : 0, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $back->with('warn', $e->getMessage());
        }
        return $back->with('ok', 'The push is prepared and written to the sync log. Download the file below and upload it to the channel, then mark it as sent.');
    }

    public function pushDownload(Request $r)
    {
        $this->gate('rate_availability_push', 'view');
        $in = $r->validate(['channel' => 'required|string|max:40', 'from' => 'required|string|max:10', 'days' => 'required|string|max:4']);
        $ch = $this->rec('channels', $in['channel']);
        try {
            $file = $this->svc->pushFile($ch, $in['from'], ctype_digit($in['days']) ? (int) $in['days'] : 0);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('channel.push')->with('warn', $e->getMessage());
        }
        $name = 'channel_' . strtolower((string) ($ch->data['code'] ?? 'push')) . '_' . $in['from'] . '.json';
        return response(json_encode($file, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, ['Content-Type' => 'application/json', 'Content-Disposition' => 'attachment; filename="' . $name . '"']);
    }

    public function sent(string $id)
    {
        $this->gate('rate_availability_push', 'edit');
        try {
            $this->svc->markSent($id, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('channel.push')->with('warn', $e->getMessage());
        }
        return redirect()->route('channel.push')->with('ok', 'Marked as sent.');
    }

    public function log()
    {
        $this->gate('sync_log', 'view');
        $names = Record::query()->where('register', 'channels')->pluck('title', 'id')->all();
        return view('channel.log', ['rows' => $this->svc->logs(200), 'names' => $names]);
    }

    public function bookingDo(Request $r, string $id, string $do)
    {
        $this->gate('channel_bookings', 'edit');
        $in = $r->validate(['note' => 'nullable|string|max:190']);
        $b = $this->rec('channel_bookings', $id);
        $go = redirect()->route('records.show', ['register' => 'channel_bookings', 'id' => $id]);
        try {
            if ($do === 'book') {
                $res = $this->svc->book($b, Auth::user());
                return $go->with($res['ok'] ? 'ok' : 'warn', $res['message']);
            }
            $this->svc->cancelBooking($b, $in['note'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', 'The booking is cancelled.');
    }
}
