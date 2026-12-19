<?php
// Dahiinn P8.S4 ID-0009 LOCKED R3

namespace App\Http\Middleware;

use App\Services\FeatureService;
use App\Services\OptionService;
use App\Support\T;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

/**
 * Sets the language of the screens (person -> language saved in Settings -> English), the writing direction (right-to-left for
 * Arabic, Urdu, Persian, Pashto and Shahmukhi), the theme and the help assistant switch for every signed-in page.
 */
class ApplyLocale
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user) {
            $ctx = app(TenantContext::class);
            $opts = app(OptionService::class);
            $hasAccount = $ctx->accountId() !== null;

            // English is the default. Only the person's own choice (My Account), or a language that head office or the
            // hotel has saved in Settings, changes it. The address book language of a property never switches the screens.
            $chain = [$user->locale, $hasAccount ? $opts->chosen('language') : null, 'en'];
            T::setChain($chain);

            $theme = (string) ($user->theme ?: ($hasAccount ? $opts->get('theme') : 'auto'));
            if (!in_array($theme, ['auto', 'light', 'dark'], true)) {
                $theme = 'auto';
            }

            $ai = $hasAccount && $opts->on('ai_assistant') && app(FeatureService::class)->accountInfo($ctx->accountId())['ai'];

            // Colour theme: the one saved in Settings (Look), else Ocean. It is controlled from Settings only.
            $palette = (string) ($hasAccount ? $opts->get('chart_palette') : 'ocean');
            if (!in_array($palette, ['ocean', 'emerald', 'sunset', 'violet', 'slate'], true)) {
                $palette = 'ocean';
            }

            View::share('ui', [
                'palette' => $palette,
                'locale' => T::locale(),
                'dir' => T::direction(),
                'theme' => $theme,
                'layout' => in_array((string) $user->layout, ['tiles', 'sidebar'], true) ? (string) $user->layout : 'tiles',
                'ai' => $ai,
            ]);
        }
        return $next($request);
    }
}
