<?php
// Dahiinn P11.S3 ID-0018 LOCKED R1
// Dahiinn P11.S3 ID-0032 LOCKED R1 (cameras and recorders report events here; the secret token is checked first)

namespace App\Http\Controllers;

use App\Services\CameraService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CameraWebhookController extends Controller
{
    public function event(string $id, Request $request, CameraService $cams)
    {
        $token = (string) ($request->header('X-Camera-Token') ?: $request->input('token', ''));
        $r = $cams->receiveEvent($id, $token, $request->only(['kind', 'note', 'snapshot_url']));
        if ($r['status'] !== 200) {
            return response()->json(['ok' => false], $r['status'])->header('Cache-Control', 'no-store');
        }
        return response()->json(['ok' => true, 'saved' => $r['saved']])->header('Cache-Control', 'no-store');
    }
}
