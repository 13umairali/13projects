<?php
// Dahiinn P1.S2 ID-0023 LOCKED R1

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccessPolicy;
use App\Services\AuditService;
use App\Services\PermissionService;
use App\Support\Roles;
use App\Support\ScopeLevel;
use App\Support\Screens;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Roles & Permissions: the matrix of screens and actions with a property reach, per role and per person.
 * A person can only tick what he holds himself, and only for people and roles ranked below him.
 */
class PermissionController extends Controller
{
    public function __construct(private AccessPolicy $policy, private PermissionService $perm)
    {
    }

    private function accountId(): string
    {
        $id = $this->perm->accountOf(Auth::user());
        abort_if($id === null, 403, 'Open a hotel workspace first.');
        return $id;
    }

    /** The rows of the matrix screen: for every screen, every action with its state and whether this actor may change it. */
    private function matrix(string $roleKey, ?User $target, string $naturalMax, bool $editable): array
    {
        $actor = Auth::user();
        $accountId = $this->accountId();
        $rows = [];

        foreach (Screens::all() as $screen => $def) {
            $cells = [];
            $shown = null;
            $widestMine = 'none';

            foreach ($def['actions'] as $action) {
                $cell = $this->perm->cell($roleKey, $target, $screen, $action, $accountId);
                $mine = $this->perm->level($actor, $screen, $action);
                $cur = ScopeLevel::min(ScopeLevel::valid($cell['scope']) ? $cell['scope'] : 'none', $naturalMax);

                $cells[$action] = [
                    'allowed' => (bool) $cell['allowed'],
                    'source' => $cell['source'],
                    'editable' => $editable && $mine !== 'none' && !($cell['allowed'] && ScopeLevel::rank($cur) > ScopeLevel::rank($mine)),
                ];
                if ($cell['allowed'] && ($shown === null || ScopeLevel::rank($cur) > ScopeLevel::rank($shown))) {
                    $shown = $cur;
                }
                if (ScopeLevel::rank($mine) > ScopeLevel::rank($widestMine)) {
                    $widestMine = $mine;
                }
            }

            $choices = [];
            foreach (ScopeLevel::LABELS as $level => $label) {
                if (ScopeLevel::rank($level) <= ScopeLevel::rank($naturalMax) && ScopeLevel::rank($level) <= ScopeLevel::rank($widestMine)) {
                    $choices[$level] = $label;
                }
            }

            $rows[$screen] = [
                'label' => $def['label'],
                'note' => $def['note'],
                'actions' => $def['actions'],
                'cells' => $cells,
                'scope' => ($shown !== null && $shown !== 'none') ? $shown : ($choices ? array_key_last($choices) : $naturalMax),
                'choices' => $choices,
            ];
        }
        return $rows;
    }

    /* ---------------- roles ---------------- */

    public function roles()
    {
        $actor = Auth::user();
        $accountId = $this->accountId();

        $counts = DB::table('users')->where('hotel_account_id', $accountId)->whereNull('deleted_at')
            ->selectRaw('role_key, count(*) as n')->groupBy('role_key')->pluck('n', 'role_key')->all();

        $roles = $this->policy->editableRoles($actor);
        uasort($roles, fn ($a, $b) => [$b['rank'], $a['label']] <=> [$a['rank'], $b['label']]);

        return view('access.roles.index', [
            'roles' => $roles,
            'counts' => $counts,
            'canEdit' => $this->perm->level($actor, 'roles', 'edit') === 'all',
            'overrides' => DB::table('permission_grants')->where('hotel_account_id', $accountId)->where('subject_type', 'role')
                ->selectRaw('subject, count(*) as n')->groupBy('subject')->pluck('n', 'subject')->all(),
        ]);
    }

    public function role(string $role)
    {
        $actor = Auth::user();
        abort_unless(isset($this->policy->editableRoles($actor)[$role]), 404);
        $def = Roles::all()[$role];
        $canEdit = $this->policy->canEditRole($actor, $role);

        return view('access.roles.matrix', [
            'title' => $def['label'],
            'subtitle' => 'Everybody with this role in your hotel account gets these permissions.',
            'rows' => $this->matrix($role, null, ScopeLevel::forScope($def['scope']), $canEdit),
            'canEdit' => $canEdit,
            'formAction' => route('access.roles.update', $role),
            'resetAction' => route('access.roles.reset', $role),
            'backUrl' => route('access.roles.index'),
            'backLabel' => 'All roles',
        ]);
    }

    public function updateRole(Request $request, string $role, AuditService $audit)
    {
        $actor = Auth::user();
        abort_unless($this->policy->canEditRole($actor, $role), 403, 'You cannot change this role.');
        $accountId = $this->accountId();

        try {
            $n = $this->perm->saveMatrix($actor, $accountId, 'role', $role, (array) $request->input('perm', []));
        } catch (AuthorizationException $e) {
            return back()->withErrors(['perm' => $e->getMessage()]);
        }
        $audit->log('permission.role_changed', null, ['role' => $role, 'changed' => $n], $accountId, null);
        return redirect()->route('access.roles.show', $role)->with('ok', $n . ' permission setting(s) changed for this role.');
    }

    public function resetRole(string $role, AuditService $audit)
    {
        $actor = Auth::user();
        abort_unless($this->policy->canEditRole($actor, $role), 403, 'You cannot change this role.');
        $accountId = $this->accountId();

        try {
            $n = $this->perm->resetSubject($actor, $accountId, 'role', $role);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['perm' => $e->getMessage()]);
        }
        $audit->log('permission.role_reset', null, ['role' => $role, 'removed' => $n], $accountId, null);
        return redirect()->route('access.roles.show', $role)->with('ok', 'The role is back to its standard permissions.');
    }

    /* ---------------- one person ---------------- */

    private function person(string $id): User
    {
        $person = User::query()->find($id);
        abort_unless($person && $this->policy->canManageUser(Auth::user(), $person, 'edit'), 404);
        return $person;
    }

    public function user(string $id)
    {
        $person = $this->person($id);

        return view('access.roles.matrix', [
            'title' => 'Personal permissions: ' . $person->name,
            'subtitle' => 'Role: ' . Roles::label((string) $person->role_key) . '. Ticks here are added to, or taken away from, what the role gives. "from role" means nothing was changed for this person.',
            'rows' => $this->matrix((string) $person->role_key, $person, $this->perm->userMax($person), true),
            'canEdit' => true,
            'formAction' => route('access.users.permissions.update', $person->id),
            'resetAction' => route('access.users.permissions.reset', $person->id),
            'backUrl' => route('access.users.index'),
            'backLabel' => 'Back to Users & Access',
        ]);
    }

    public function updateUser(Request $request, string $id, AuditService $audit)
    {
        $person = $this->person($id);
        $accountId = $this->accountId();

        try {
            $n = $this->perm->saveMatrix(Auth::user(), $accountId, 'user', (string) $person->id, (array) $request->input('perm', []));
        } catch (AuthorizationException $e) {
            return back()->withErrors(['perm' => $e->getMessage()]);
        }
        $audit->log('permission.user_changed', $person, ['changed' => $n], $accountId, $person->home_property_id);
        return redirect()->route('access.users.permissions', $person->id)->with('ok', $n . ' permission setting(s) changed for ' . $person->name . '.');
    }

    public function resetUser(string $id, AuditService $audit)
    {
        $person = $this->person($id);
        $accountId = $this->accountId();

        try {
            $n = $this->perm->resetSubject(Auth::user(), $accountId, 'user', (string) $person->id);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['perm' => $e->getMessage()]);
        }
        $audit->log('permission.user_reset', $person, ['removed' => $n], $accountId, $person->home_property_id);
        return redirect()->route('access.users.permissions', $person->id)->with('ok', $person->name . ' now has exactly the permissions of the role.');
    }
}
