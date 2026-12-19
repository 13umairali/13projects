<?php
// Dahiinn P11.S5 ID-0027 LOCKED R1

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The Dark/Light and Tile/Web switches for the WHOLE platform (sub-phase 10.11).
 * Only the Super Admin (Original) and the Super Admin (Owner) - platform level, rank 90 and above - may use them; everybody else changes only their own view
 * through the normal account buttons. The check is made here on the server, never only by hiding a button.
 */
class PlatformLookController extends Controller
{
    public function theme(Request $request, AuditService $audit)
    {
        $d = $request->validate(['theme' => ['required', 'in:auto,light,dark']]);
        return $this->apply('theme', $d['theme'], 'platform.look.theme', $audit);
    }

    public function layout(Request $request, AuditService $audit)
    {
        $d = $request->validate(['layout' => ['required', 'in:tiles,sidebar']]);
        return $this->apply('layout', $d['layout'], 'platform.look.layout', $audit);
    }

    private function apply(string $column, string $value, string $action, AuditService $audit)
    {
        $user = Auth::user();
        abort_unless(\App\Support\Edition::canChangeLookForAll($user), 403);
        $n = DB::table('users')->update([$column => $value]);
        try {
            $audit->log($action, 'platform', ['column' => $column, 'value' => $value, 'users' => $n], null, null);
        } catch (\Throwable $e) {
            // the audit note must never stop the change
        }
        return back()->with('ok', 'The ' . ($column === 'theme' ? 'colour mode' : 'view') . ' was changed for the whole platform.');
    }
}
