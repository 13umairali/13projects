<?php
// Dahiinn P11.S3 ID-0032 LOCKED R1

namespace App\Http\Controllers;

use App\Services\LicenseService;
use App\Support\Edition;
use Illuminate\Http\Request;

/** The licence page of an own-use edition: shows the days left and takes a renewal text. Open even when the licence has ended. */
class LicenseController extends Controller
{
    public function show(LicenseService $svc)
    {
        return view('license.index', [
            'st' => $svc->status(false),
            'edition' => Edition::label(),
            'sodium' => LicenseService::sodiumReady(),
            'hasKey' => $svc->publicKey() !== '',
        ]);
    }

    public function apply(Request $request, LicenseService $svc)
    {
        $d = $request->validate(['licence' => ['required', 'string', 'max:4000']]);
        [$ok, $msg] = $svc->apply($d['licence']);
        return redirect()->route('license.show')->with($ok ? 'ok' : 'err', $msg);
    }
}
