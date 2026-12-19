<?php
// Dahiinn P1.S3 ID-0028 LOCKED R8

namespace App\Http\Controllers;

use App\Models\Language;
use App\Services\AuditService;
use App\Services\IdentityService;
use App\Services\LoginHistoryService;
use App\Support\PasswordPolicy;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * The Account page: every signed-in person manages his own profile and password here and nowhere else
 * (nobody manages himself through the people screens).
 */
class MyAccountController extends Controller
{
    public function show(LoginHistoryService $history)
    {
        $user = Auth::user();
        return view('account.show', [
            'user' => $user,
            'roleLabel' => Roles::label((string) $user->role_key),
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name', 'native_name']),
            'timezones' => \DateTimeZone::listIdentifiers(),
            'events' => $history->recentFor($user, 15),
            'eventNames' => LoginHistoryService::EVENTS,
        ]);
    }

    public function update(Request $request, AuditService $audit)
    {
        $user = Auth::user();
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40', Rule::unique('users', 'phone')->ignore($user->id)],
            'locale' => ['nullable', 'exists:languages,code'],
            'timezone' => ['nullable', 'timezone'],
            'theme' => ['nullable', 'in:auto,light,dark'],
        ]);

        $user->forceFill([
            'name' => trim($d['name']),
            'email' => ($d['email'] ?? null) ?: null,
            'phone' => ($d['phone'] ?? null) ?: null,
            'locale' => ($d['locale'] ?? null) ?: $user->locale,
            'timezone' => ($d['timezone'] ?? null) ?: $user->timezone,
            'theme' => ($d['theme'] ?? null) ?: $user->theme,
        ]);
        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed) {
            $audit->log('user.profile_updated', $user, ['changed' => $changed], $user->hotel_account_id, $user->home_property_id);
        }
        return redirect()->route('account.show')->with('ok', 'Your details were saved.');
    }

    /** The theme button in the header: saves the person's choice (light or dark) and returns to the same page. */
    public function theme(Request $request)
    {
        $d = $request->validate(['theme' => ['required', 'in:auto,light,dark']]);
        $user = Auth::user();
        $user->forceFill(['theme' => $d['theme']])->save();
        return back();
    }

    /** The look switch: "tiles" (tile view) or "sidebar" (web view with a left menu). Saved for the person, used on every page. */
    public function layout(Request $request)
    {
        $d = $request->validate(['layout' => ['required', 'in:tiles,sidebar']]);
        $user = Auth::user();
        $user->forceFill(['layout' => $d['layout']])->save();
        return back();
    }

    public function passwordForm()
    {
        $user = Auth::user();
        return view('account.password', ['forced' => (bool) $user->must_change_password, 'hint' => PasswordPolicy::hint()]);
    }

    public function passwordUpdate(Request $request, IdentityService $identity)
    {
        $d = $request->validate([
            'current_password' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:100', 'confirmed'],
        ]);

        $identity->changeOwnPassword(Auth::user(), $d['current_password'], $d['password'], $request, $request->session()->getId());

        return redirect()->route('home')->with('ok', 'Your password was changed. Your other sign-ins on other devices were ended.');
    }
}
