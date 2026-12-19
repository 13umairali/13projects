<?php
// Dahiinn P1.S1 ID-0046 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Support\TenantContext;

abstract class PlatformController extends Controller
{
    /** The console always sees every account, even while the owner has a hotel workspace open. */
    protected function unrestricted(callable $fn)
    {
        return app(TenantContext::class)->runUnrestricted($fn);
    }
}
