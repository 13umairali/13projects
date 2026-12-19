<?php
// Dahiinn P1.S2 ID-0022 LOCKED R1

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccessPolicy;
use App\Services\IdentityService;
use App\Services\PermissionService;
use App\Services\StatusService;
use App\Support\Roles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;

/**
 * Users & Access: the people of one hotel account (or of the hotel workspace a platform owner has opened).
 * Who is listed, and who may be changed, is decided by AccessPolicy (rank below yours, inside your property reach).
 */
class UserAccessController extends Controller
{
    public function __construct(
        private AccessPolicy $policy,
        private PermissionService $perm,
        private IdentityService $identity
    ) {
    }

    /** Finds one person this actor may act on. Anybody else is "not found", so nothing about other hotels leaks. */
    private function target(string $id, string $action, bool $withTrashed = false): User
    {
        $user = User::withTrashed()->find($id);
        abort_unless($user && $this->policy->canManageUser(Auth::user(), $user, $action, $withTrashed), 404);
        return $user;
    }

    private function hotelRoles(): array
    {
        $out = [];
        foreach (Roles::all() as $key => $def) {
            if (!in_array($def['scope'], ['platform', 'network'], true)) {
                $out[$key] = $def['label'];
            }
        }
        return $out;
    }

    private function formData(string $action, ?User $target = null): array
    {
        $actor = Auth::user();
        $roles = $this->policy->assignableRoles($actor, $action);
        if ($target && !isset($roles[$target->role_key]) && isset(Roles::all()[$target->role_key])) {
            $roles[$target->role_key] = Roles::all()[$target->role_key];
        }
        $scopes = [];
        foreach ($roles as $key => $def) {
            $scopes[$key] = $def['scope'];
        }

        return [
            'roles' => $roles,
            'roleScopes' => $scopes,
            'properties' => $this->policy->propertyChoices($actor, $action),
            'selectedIds' => $target ? DB::table('user_property_access')->where('user_id', $target->id)->pluck('property_id')->map(fn ($i) => (string) $i)->all() : [],
        ];
    }

    public function index(Request $request)
    {
        $actor = Auth::user();
        $trashed = $request->boolean('trashed') && $this->perm->level($actor, 'users', 'delete') !== 'none';
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $role = (string) $request->query('role', '');

        $query = $this->policy->visibleUsers($actor, 'users', 'view', $trashed)->with('homeProperty')->withCount('accessProperties as access_count');
        if ($trashed) {
            $query->whereNotNull('users.deleted_at');
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('users.user_code', 'like', '%' . $q . '%')
                    ->orWhere('users.name', 'like', '%' . $q . '%')
                    ->orWhere('users.email', 'like', '%' . $q . '%')
                    ->orWhere('users.phone', 'like', '%' . $q . '%');
            });
        }
        if (in_array($status, StatusService::STATUSES, true)) {
            $query->where('users.status', $status);
        }
        if ($role !== '' && isset(Roles::all()[$role])) {
            $query->where('users.role_key', $role);
        }

        $users = $query->orderByDesc('users.rank')->orderBy('users.name')->paginate(25)->withQueryString();

        $can = [
            'add' => $this->perm->level($actor, 'users', 'add') !== 'none',
            'edit' => $this->perm->level($actor, 'users', 'edit') !== 'none',
            'delete' => $this->perm->level($actor, 'users', 'delete') !== 'none',
        ];
        $rowCan = [];
        foreach ($users as $u) {
            $rowCan[$u->id] = [
                'edit' => $can['edit'] && !$trashed && $this->policy->canManageUser($actor, $u, 'edit'),
                'delete' => $can['delete'] && $this->policy->canManageUser($actor, $u, 'delete', $trashed),
            ];
        }

        return view('access.users.index', [
            'users' => $users,
            'q' => $q,
            'status' => $status,
            'role' => $role,
            'trashed' => $trashed,
            'roles' => $this->hotelRoles(),
            'roleDefs' => Roles::all(),
            'statuses' => StatusService::STATUSES,
            'can' => $can,
            'rowCan' => $rowCan,
        ]);
    }

    public function create()
    {
        return view('access.users.form', $this->formData('add') + ['person' => null]);
    }

    private function rules(array $roleKeys, ?string $ignoreId, bool $withCode): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($ignoreId)],
            'phone' => ['nullable', 'string', 'max:40', Rule::unique('users', 'phone')->ignore($ignoreId)],
            'role_key' => ['required', Rule::in($roleKeys)],
            'home_property_id' => ['nullable', 'string', 'max:36'],
            'property_ids' => ['nullable', 'array'],
            'property_ids.*' => ['string', 'max:36'],
        ];
        if ($withCode) {
            $rules['user_code'] = ['required', 'regex:/^[A-Za-z0-9._-]{3,40}$/', Rule::unique('users', 'user_code')];
        }
        return $rules;
    }

    public function store(Request $request)
    {
        $actor = Auth::user();
        $roles = $this->policy->assignableRoles($actor, 'add');
        $d = $request->validate($this->rules(array_keys($roles), null, true), [
            'user_code.regex' => 'The User ID needs 3 to 40 letters, digits, dots, dashes or underscores.',
        ]);

        try {
            [$user, $password] = $this->identity->createUser($actor, $d);
        } catch (AuthorizationException|InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['person' => $e->getMessage()]);
        }

        return view('access.users.created', [
            'person' => $user,
            'password' => $password,
            'heading' => 'Person created',
            'backUrl' => route('access.users.index'),
            'backLabel' => 'Back to Users & Access',
        ]);
    }

    public function edit(string $id)
    {
        $person = $this->target($id, 'edit');
        return view('access.users.form', $this->formData('edit', $person) + ['person' => $person]);
    }

    public function update(Request $request, string $id)
    {
        $actor = Auth::user();
        $person = $this->target($id, 'edit');
        $roles = $this->formData('edit', $person)['roles'];
        $d = $request->validate($this->rules(array_keys($roles), (string) $person->id, false));

        try {
            $changed = $this->identity->updateUser($actor, $person, $d);
        } catch (AuthorizationException|InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['person' => $e->getMessage()]);
        }

        return redirect()->route('access.users.index')->with('ok', $changed ? 'Saved: ' . $person->name . '.' : 'Nothing was changed.');
    }

    public function status(Request $request, string $id, StatusService $status)
    {
        $person = $this->target($id, 'edit');
        $d = $request->validate([
            'status' => ['required', Rule::in(StatusService::STATUSES)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $status->change($person, $d['status'], $d['reason'] ?? null, Auth::user());
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }
        return back()->with('ok', $person->name . ' is now ' . $d['status'] . '.');
    }

    public function resetPassword(Request $request, string $id)
    {
        $person = $this->target($id, 'edit');
        try {
            $password = $this->identity->resetPassword(Auth::user(), $person, $request);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }

        return view('access.users.created', [
            'person' => $person,
            'password' => $password,
            'heading' => 'Password reset',
            'backUrl' => route('access.users.index'),
            'backLabel' => 'Back to Users & Access',
        ]);
    }

    public function destroy(string $id, StatusService $status)
    {
        $person = $this->target($id, 'delete');
        try {
            $status->remove($person, Auth::user());
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }
        return back()->with('ok', $person->name . ' was removed. The login can be restored from the removed list.');
    }

    public function restore(string $id, StatusService $status)
    {
        $person = $this->target($id, 'delete', true);
        try {
            $status->restore($person, Auth::user());
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }
        return back()->with('ok', $person->name . ' was restored.');
    }
}
