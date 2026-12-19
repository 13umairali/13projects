<?php
// Dahiinn P3.S3 ID-0007 LOCKED R1

namespace App\Http\Controllers;

use App\Services\PurchasingService;
use Illuminate\Http\Request;

/**
 * The supplier portal: a public page reached only through the private link of a supplier (no login).
 * It shows the supplier's approved orders and bills; the supplier may confirm an order. It never shows other suppliers or hotel data.
 */
class SupplierPortalController extends Controller
{
    public function show(string $token)
    {
        $data = app(PurchasingService::class)->portalFor($token);
        if ($data === null) {
            abort(404);
        }
        return response()->view('purchasing.supplier_portal', $data + ['token' => $token])->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $r, string $token)
    {
        $in = $r->validate(['order' => 'required|string|max:40', 'note' => 'nullable|string|max:190']);
        if (!app(PurchasingService::class)->portalAcknowledge($token, $in['order'], $in['note'] ?? null)) {
            abort(404);
        }
        return redirect()->route('supplier.portal', ['token' => $token])->with('ok', 'Thank you. The hotel can see that you confirmed the order.');
    }
}
