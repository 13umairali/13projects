<?php
// Dahiinn P8.S11 ID-0006 LOCKED R2

namespace App\Http\Controllers;

use App\Services\DemoImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * "Demo data": an owner or manager copies the demo hotel's setup, customers, staff and logins into their own hotel.
 */
class DemoImportController extends Controller
{
    public function index(DemoImportService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        return view('demo.import', $this->pageData($svc));
    }

    public function run(Request $request, DemoImportService $svc)
    {
        $u = Auth::user();
        abort_unless($svc->allowed($u), 403);
        $d = $request->validate([
            'packages' => ['nullable', 'array'],
            'packages.*' => ['string', 'max:20'],
            'logins' => ['nullable', 'boolean'],
            'again' => ['nullable', 'boolean'],
            'property_id' => ['required', 'string', 'max:36'],
        ]);
        try {
            $result = $svc->import($u, (array) ($d['packages'] ?? []), !empty($d['logins']), (string) $d['property_id'], !empty($d['again']));
        } catch (RuntimeException $e) {
            return redirect()->route('demo.import')->withInput()->with('warn', $e->getMessage());
        }
        return response()->view('demo.imported', ['result' => $result])->header('Cache-Control', 'no-store, private');
    }

    private function pageData(DemoImportService $svc): array
    {
        $u = Auth::user();
        return [
            'built' => $svc->built(),
            'packages' => DemoImportService::PACKAGES,
            'counts' => $svc->preview(),
            'logins' => $svc->loginCandidates($u),
            'properties' => $svc->propertyChoices($u),
            'history' => $svc->history((string) $u->hotel_account_id),
            'currentProperty' => (string) (app(\App\Support\TenantContext::class)->propertyId() ?? ''),
        ];
    }
}
