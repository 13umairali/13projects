<?php

namespace App\Http\Middleware;

use App\Support\LandingPage;
use Closure;
use Illuminate\Http\Request;

/**
 * Route middleware: RememberInboxArea::class.':friends' or ':inbox'.
 * Remembers the last inbox-area page the person opened so the next login
 * can open the same section.
 */
class RememberInboxArea
{
    public function handle(Request $request, Closure $next, string $area = 'inbox')
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $request->user() && ! $request->ajax() && $response->isSuccessful()) {
            LandingPage::remember((int) $request->user()->id, $area);
        }

        return $response;
    }
}
