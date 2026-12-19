<?php
// Dahiinn P1.S2 ID-0025 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Services\LoginHistoryService;
use Illuminate\Http\Request;

/** Every sign-in and failed attempt on the platform, newest first (platform owners only). */
class SignInController extends PlatformController
{
    public function index(Request $request, LoginHistoryService $history)
    {
        $f = [
            'q' => (string) $request->query('q', ''),
            'event' => (string) $request->query('event', ''),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];
        $rows = $history->listAll($f)->paginate(40)->withQueryString();

        return view('platform.signins.index', ['rows' => $rows, 'f' => $f, 'events' => LoginHistoryService::EVENTS]);
    }
}
