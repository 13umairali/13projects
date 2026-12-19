<?php
// Dahiinn P7.S3 ID-0007 LOCKED R2

namespace App\Http\Controllers;

use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use App\Services\SpaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The day schedule of Spa & Leisure (sub-phase 7.3). The registers are the normal register pages. */
class SpaController extends Controller
{
    public function __construct(private SpaService $svc)
    {
    }

    public function day(Request $r)
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'spa', 'spa.bookings') !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_spa', 'view')) {
            abort(403, 'You do not have permission for this action.');
        }
        $day = trim((string) $r->query('day', ''));
        if ($day === '') {
            $day = app(FrontDeskService::class)->today($user);
        }
        $data = null;
        $error = null;
        try {
            $data = $this->svc->day($day);
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
        return view('spa.day', ['day' => $day, 'data' => $data, 'error' => $error]);
    }
}
