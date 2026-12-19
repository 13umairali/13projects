<?php
// Dahiinn P1.S2 ID-0026 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Models\User;
use App\Services\IdentityService;
use App\Services\StatusService;
use App\Support\Roles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** All logins on the platform: search, filter, status actions, remove, restore. Rank rule is enforced by StatusService. */
class UserController extends PlatformController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $role = (string) $request->query('role', '');
        $trashed = $request->boolean('trashed');

        // A plain query for display: it joins hotel and property names without any tenant scope.
        $query = DB::table('users as u')
            ->leftJoin('hotel_accounts as a', 'a.id', '=', 'u.hotel_account_id')
            ->leftJoin('properties as p', 'p.id', '=', 'u.home_property_id')
            ->select('u.id', 'u.user_code', 'u.name', 'u.email', 'u.phone', 'u.role_key', 'u.rank', 'u.status', 'u.status_reason',
                'u.last_login_at', 'u.deleted_at', 'a.name as account_name', 'p.name as property_name');

        $trashed ? $query->whereNotNull('u.deleted_at') : $query->whereNull('u.deleted_at');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('u.user_code', 'like', '%' . $q . '%')
                    ->orWhere('u.name', 'like', '%' . $q . '%')
                    ->orWhere('u.email', 'like', '%' . $q . '%')
                    ->orWhere('u.phone', 'like', '%' . $q . '%')
                    ->orWhere('a.name', 'like', '%' . $q . '%');
            });
        }
        if (in_array($status, StatusService::STATUSES, true)) {
            $query->where('u.status', $status);
        }
        if ($role !== '' && isset(Roles::all()[$role])) {
            $query->where('u.role_key', $role);
        }

        $users = $query->orderByDesc('u.rank')->orderBy('u.name')->paginate(25)->withQueryString();

        return view('platform.users.index', [
            'users' => $users,
            'q' => $q,
            'status' => $status,
            'role' => $role,
            'trashed' => $trashed,
            'roles' => Roles::all(),
            'statuses' => StatusService::STATUSES,
        ]);
    }

    private function act(string $id, callable $do, string $message)
    {
        try {
            $user = User::withTrashed()->findOrFail($id);
            $do($user);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }
        return back()->with('ok', $message);
    }

    public function status(Request $request, string $id, StatusService $status)
    {
        $d = $request->validate([
            'status' => ['required', Rule::in(StatusService::STATUSES)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        return $this->act($id, fn (User $u) => $status->change($u, $d['status'], $d['reason'] ?? null, Auth::user()), 'The login is now ' . $d['status'] . '.');
    }

    /** A new temporary password for a login ranked below the signed-in owner. The person must change it at the next sign-in. */
    public function reset(Request $request, string $id, IdentityService $identity)
    {
        $user = User::query()->findOrFail($id);
        try {
            $password = $identity->forceReset(Auth::user(), $user, $request);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }

        return view('access.users.created', [
            'person' => $user,
            'password' => $password,
            'heading' => 'Password reset',
            'backUrl' => route('platform.users.index'),
            'backLabel' => 'Back to logins',
        ]);
    }

    public function destroy(string $id, StatusService $status)
    {
        return $this->act($id, fn (User $u) => $status->remove($u, Auth::user()), 'The login was removed. It can be restored from the removed list.');
    }

    public function restore(string $id, StatusService $status)
    {
        return $this->act($id, fn (User $u) => $status->restore($u, Auth::user()), 'The login was restored.');
    }
}
