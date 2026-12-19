<?php
// Dahiinn P8.S10 ID-0007 LOCKED R2

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DemoCloneService;
use App\Services\SettingsResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * The Demo tab of the Login page: a visitor enters a private copy of the demo hotel as one of its staff. No password is typed;
 * the copy has no usable password, so the normal Sign in form cannot open it. The Platform Owner switches the demo on and off,
 * sets how many copies may exist and when they reset, and can remove copies (Platform > Demo).
 */
class DemoController extends Controller
{
    public function index(Request $request, DemoCloneService $svc)
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        $enabled = $svc->enabled();
        $mine = $enabled ? $svc->forToken($request->cookie(DemoCloneService::COOKIE)) : null;
        return view('auth.demo', [
            'enabled' => $enabled,
            'ready' => $enabled && $svc->templateAccountId() !== null,
            'people' => $enabled ? $svc->templateUsers() : [],
            'mine' => $mine && !$svc->isExpired($mine) ? $mine : null,
            'hours' => $svc->resetHours(),
        ]);
    }

    public function enter(Request $request, DemoCloneService $svc)
    {
        $request->validate(['who' => ['required', 'string', 'max:40']]);
        if (!$svc->enabled()) {
            return redirect()->route('demo')->with('warn', 'The demo hotel is switched off at the moment.');
        }
        $who = (string) $request->input('who');
        if (!in_array($who, array_column($svc->templateUsers(), 'id'), true)) {
            return redirect()->route('demo')->with('warn', 'Please choose one of the people listed.');
        }

        $row = $svc->forToken($request->cookie(DemoCloneService::COOKIE));
        $restored = 0;
        if ($row && $svc->isExpired($row)) {
            $restored = (int) $row->restored_count + 1;
            $svc->purgeAccount((string) $row->hotel_account_id);
            $row = null;
        }
        $token = null;
        if (!$row) {
            try {
                [$row, $token] = $svc->create((string) $request->ip(), $restored);
            } catch (RuntimeException $e) {
                return redirect()->route('demo')->with('warn', $e->getMessage());
            } catch (Throwable $e) {
                report($e);
                return redirect()->route('demo')->with('warn', 'The demo copy could not be prepared. Please try again; if it happens again tell the site owner.');
            }
        }
        return $this->signIn($request, $svc, $row, $who, $token, $restored > 0 ? 'The demo hotel was restored to its default.' : null);
    }

    /** Signed-in person presses "Restore now". */
    public function restore(Request $request, DemoCloneService $svc)
    {
        return $this->fresh($request, $svc, false);
    }

    /** The guard sends a person here when the 24 hours are over. */
    public function expired(Request $request, DemoCloneService $svc)
    {
        return $this->fresh($request, $svc, true);
    }

    private function fresh(Request $request, DemoCloneService $svc, bool $onlyIfExpired)
    {
        $user = Auth::user();
        $row = $user ? $svc->forAccount((string) $user->hotel_account_id) : null;
        if (!$row) {
            return redirect()->route('home');
        }
        if ($onlyIfExpired && !$svc->isExpired($row)) {
            return redirect()->route('home');
        }
        $template = $svc->mapId((string) $user->id, (string) $row->salt);   // the same salt turns a copy's id back into the original's
        $restored = (int) $row->restored_count + 1;
        $svc->purgeAccount((string) $row->hotel_account_id);
        Auth::logout();
        try {
            [$new, $token] = $svc->create((string) $request->ip(), $restored);
        } catch (Throwable $e) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('demo')->with('warn', $e instanceof RuntimeException ? $e->getMessage() : 'The demo copy could not be prepared. Please try again.');
        }
        return $this->signIn($request, $svc, $new, $template, $token, 'The demo hotel was restored to its default.');
    }

    private function signIn(Request $request, DemoCloneService $svc, object $row, string $templateUserId, ?string $token, ?string $message)
    {
        $uid = $svc->mapId($templateUserId, (string) $row->salt);
        $user = User::withoutGlobalScopes()->where('id', $uid)->where('hotel_account_id', $row->hotel_account_id)->first();
        if (!$user) {
            return redirect()->route('demo')->with('warn', 'That person is not in your demo copy. Please try again.');
        }
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('dahiinn.last_activity', time());
        $request->session()->put('dahiinn.remembered', false);
        $svc->touch((string) $row->id);

        $response = redirect()->route('home');
        if ($message) {
            $response->with('ok', $message);
        }
        if ($token) {
            $response->withCookie(cookie(DemoCloneService::COOKIE, $token, 60 * 24 * 14, '/', null, null, true, false, 'lax'));
        }
        return $response;
    }

    /* ------------------------------------------------------------------ Platform > Demo */

    public function platformIndex(DemoCloneService $svc)
    {
        $rows = DB::table('demo_sessions')
            ->leftJoin('hotel_accounts', 'hotel_accounts.id', '=', 'demo_sessions.hotel_account_id')
            ->orderByDesc('demo_sessions.created_at')->limit(200)
            ->get(['demo_sessions.*', 'hotel_accounts.name as hotel_name'])->all();
        return view('platform.demo', [
            'enabled' => $svc->enabled() ? 'on' : 'off',
            'max' => $svc->maxCopies(),
            'hours' => $svc->resetHours(),
            'built' => $svc->templateAccountId() !== null,
            'rows' => $rows,
        ]);
    }

    public function platformSave(Request $request, SettingsResolver $settings)
    {
        $data = $request->validate([
            'enabled' => ['required', 'in:on,off'],
            'max_copies' => ['required', 'integer', 'min:1', 'max:200'],
            'reset_hours' => ['required', 'integer', 'min:1', 'max:168'],
        ]);
        $settings->set('platform', [], 'demo.enabled', $data['enabled']);
        $settings->set('platform', [], 'demo.max_copies', (int) $data['max_copies']);
        $settings->set('platform', [], 'demo.reset_hours', (int) $data['reset_hours']);
        return redirect()->route('platform.demo')->with('ok', 'Demo settings saved.');
    }

    public function platformPurge(Request $request, DemoCloneService $svc)
    {
        $what = (string) $request->input('what', 'expired');
        if ($what === 'all') {
            $n = $svc->purgeAll();
        } elseif ($what === 'one') {
            $n = $svc->purgeAccount((string) $request->input('account')) ? 1 : 0;
        } else {
            $n = 0;
            while (($k = $svc->purgeExpired(20)) > 0) {
                $n += $k;
            }
        }
        return redirect()->route('platform.demo')->with('ok', $n . ' private demo cop' . ($n === 1 ? 'y' : 'ies') . ' removed.');
    }
}
