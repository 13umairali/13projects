<?php
// Dahiinn P1.S4 ID-0023 LOCKED R2

namespace App\Http\Controllers;

use App\Models\HotelAccount;
use App\Models\Property;
use App\Services\FormatService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;

/** Two small pages: the offline page (public, served from the cache when there is no connection) and the read-only Hotel Details page. */
class ShellExtrasController extends Controller
{
    public function offline()
    {
        return response()->view('offline');
    }

    public function details(FormatService $fmt)
    {
        $ctx = app(TenantContext::class);
        $acc = $ctx->accountId() ? HotelAccount::query()->with('plan')->find($ctx->accountId()) : null;
        return view('profile.details', [
            'acc' => $acc,
            'properties' => $acc ? Property::query()->orderBy('name')->get() : collect(),
            'fmt' => $fmt,
            'user' => Auth::user(),
        ]);
    }
}
