<?php
// Dahiinn P1.S2 ID-0020 LOCKED R1

namespace App\Http\Controllers;

use App\Services\LoginHistoryService;
use App\Services\LoginService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sign in and sign out. The decision (password, throttle, temporary lock, account status) is in LoginService.
 * Every outcome is written to the sign-in history. Two-factor sign-in arrives in Phase 7.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return view('auth.login');
    }

    public function login(Request $request, LoginService $login)
    {
        $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $result = $login->attempt($request, (string) $request->input('login'), (string) $request->input('password'));
        if (!$result['ok']) {
            return back()->withInput($request->only('login'))->withErrors(['login' => $result['message']]);
        }

        $user = $result['user'];
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('dahiinn.last_activity', time());
        $request->session()->put('dahiinn.remembered', $request->boolean('remember'));

        // A person with a temporary password goes straight to the page where he chooses his own.
        if ($user->must_change_password) {
            return redirect()->route('account.password')->with('warn', 'Please choose your own password before you continue.');
        }
        return redirect()->intended($user->isPlatformOwner() ? route('platform.dashboard') : route('home'));
    }

    public function logout(Request $request, LoginHistoryService $history)
    {
        $user = Auth::user();
        if ($user) {
            $history->record('logout', $user, (string) $user->user_code, $request);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('public.home');
    }
}
