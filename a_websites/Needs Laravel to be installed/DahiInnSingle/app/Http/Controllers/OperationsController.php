<?php
// Dahiinn P3.S5 ID-0010 LOCKED R2

namespace App\Http\Controllers;

use App\Services\OperationsService;
use App\Services\RecordService;
use Illuminate\Support\Facades\Auth;

class OperationsController extends Controller
{
    public function overview(OperationsService $svc, RecordService $records)
    {
        $data = $svc->overview(Auth::user());
        if (!in_array(true, $data['allowed'], true)) {
            abort(403, 'You do not have permission to see the operations figures.');
        }
        return view('operations.overview', ['d' => $data, 'currency' => $records->currency()]);
    }
}
