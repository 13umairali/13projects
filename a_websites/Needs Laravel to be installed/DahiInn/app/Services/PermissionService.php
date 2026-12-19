<?php
// Dahiinn P1.S2 ID-0009 LOCKED R1

namespace App\Services;

use App\Models\User;
use App\Support\PermissionDefaults;
use App\Support\Roles;
use App\Support\ScopeLevel;
use App\Support\Screens;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Who may do what, where.
 *
 * Order of decision for a person, a screen and an action:
 *   1. the person's own grant (stored)          - set by a manager ranked above him
 *   2. the grant of his role in his hotel account (stored)
 *   3. the built-in default of the role (PermissionDefaults)
 * The result is a reach (none, this, selected, all) that can never be wider than the person's own scope
 * (a front desk agent of one property can never reach another property, whatever a grant says).
 * Platform owners (rank 90 and 100) may do everything inside the hotel workspace they have opened.
 */
class PermissionService
{
    /** accountId => ["type|subject|screen|action" => ['allowed' => bool, 'scope' => string]] */
    private static array $grants = [];

    /** Forget the loaded grants (after every change, and between tests). */
    public static function flush(): void
    {
        self::$grants = [];
    }

    private function grantsFor(string $accountId): array
    {
        if (!isset(self::$grants[$accountId])) {
            $map = [];
            foreach (DB::table('permission_grants')->where('hotel_account_id', $accountId)->get() as $r) {
                $map[$r->subject_type . '|' . $r->subject . '|' . $r->screen . '|' . $r->action] = [
                    'allowed' => (bool) $r->allowed,
                    'scope' => (string) $r->scope,
                ];
            }
            self::$grants[$accountId] = $map;
        }
        return self::$grants[$accountId];
    }

    /** The hotel account whose grants apply: the person's own, or the open workspace of a platform owner. */
    public function accountOf(User $u): ?string
    {
        if ($u->scope === 'platform') {
            return app(TenantContext::class)->accountId();
        }
        return !empty($u->hotel_account_id) ? (string) $u->hotel_account_id : null;
    }

    /** The widest reach this person can ever have. */
    public function userMax(User $u): string
    {
        return ScopeLevel::forScope((string) $u->scope);
    }

    /**
     * One cell of the matrix: ['allowed' => bool, 'scope' => string, 'source' => 'user'|'role'|'default'].
     * With $user = null only the role level is looked at.
     */
    public function cell(string $roleKey, ?User $user, string $screen, string $action, ?string $accountId): array
    {
        if ($accountId !== null) {
            $g = $this->grantsFor($accountId);
            if ($user !== null) {
                $k = 'user|' . $user->id . '|' . $screen . '|' . $action;
                if (isset($g[$k])) {
                    return $g[$k] + ['source' => 'user'];
                }
            }
            $k = 'role|' . $roleKey . '|' . $screen . '|' . $action;
            if (isset($g[$k])) {
                return $g[$k] + ['source' => 'role'];
            }
        }
        return [
            'allowed' => PermissionDefaults::allows($roleKey, $screen, $action),
            'scope' => ScopeLevel::forScope(Roles::scopeOf($roleKey)),
            'source' => 'default',
        ];
    }

    /** The reach of this person for one screen and action: none, this, selected or all. */
    public function level(User $u, string $screen, string $action): string
    {
        if (!Screens::has($screen, $action)) {
            return 'none';
        }
        if ($u->scope === 'platform') {
            return (int) $u->rank >= 90 ? 'all' : 'none';
        }
        if ($u->scope === 'network' || empty($u->hotel_account_id)) {
            return 'none';
        }

        $cell = $this->cell((string) $u->role_key, $u, $screen, $action, (string) $u->hotel_account_id);
        if (!$cell['allowed'] || !ScopeLevel::valid($cell['scope'])) {
            return 'none';
        }
        return ScopeLevel::min($cell['scope'], $this->userMax($u));
    }

    public function can(?User $u, string $screen, string $action = 'view'): bool
    {
        return $u !== null && $this->level($u, $screen, $action) !== 'none';
    }

    /** Ids of the properties this permission reaches (live properties of the person's hotel account only). */
    public function propertyIds(User $u, string $screen, string $action): array
    {
        $level = $this->level($u, $screen, $action);
        $accountId = $this->accountOf($u);
        if ($level === 'none' || $accountId === null) {
            return [];
        }

        $valid = DB::table('properties')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->pluck('id')->map(fn ($i) => (string) $i)->all();

        if ($level === 'all' && in_array($u->scope, ['platform', 'account'], true)) {
            return $valid;
        }

        $ids = [];
        if (!empty($u->home_property_id)) {
            $ids[] = (string) $u->home_property_id;
        }
        if ($level !== 'this') {
            foreach (DB::table('user_property_access')->where('user_id', $u->id)->pluck('property_id') as $pid) {
                $ids[] = (string) $pid;
            }
        }
        return array_values(array_intersect(array_unique($ids), $valid));
    }

    public function allowsProperty(User $u, string $screen, string $action, ?string $propertyId): bool
    {
        return $propertyId !== null && in_array((string) $propertyId, $this->propertyIds($u, $screen, $action), true);
    }

    /* ------------------------------------------------------------------ */
    /* Changing grants                                                      */
    /* ------------------------------------------------------------------ */

    /**
     * Saves the matrix of one role or one person.
     * $matrix = [screen => ['scope' => this|selected|all, 'actions' => [action, ...]]]
     *
     * Rules, enforced here and not only on the screen:
     *  - a role may be changed only by someone who ranks above it and has "Roles & Permissions: edit" for all properties;
     *  - a person may be changed only by someone who may manage him (rank, scope, never himself);
     *  - the actor can only change a cell he holds himself, and never gives a wider reach than his own;
     *  - a cell that equals the default is stored as "no grant", so resetting is always clean.
     * Returns the number of grants that were added, changed or removed.
     */
    public function saveMatrix(User $actor, string $accountId, string $subjectType, string $subject, array $matrix): int
    {
        [$roleKey, $target, $naturalMax] = $this->subjectInfo($actor, $accountId, $subjectType, $subject);
        $changed = 0;

        foreach (Screens::all() as $screen => $def) {
            $row = $matrix[$screen] ?? [];
            $postedScope = (string) ($row['scope'] ?? 'all');
            $postedActions = array_map('strval', (array) ($row['actions'] ?? []));

            foreach ($def['actions'] as $action) {
                $mine = $this->level($actor, $screen, $action);
                if ($mine === 'none') {
                    continue;
                }
                $cur = $this->cell($roleKey, $target, $screen, $action, $accountId);
                $curScope = ScopeLevel::min(ScopeLevel::valid($cur['scope']) ? $cur['scope'] : 'none', $naturalMax);
                if ($cur['allowed'] && ScopeLevel::rank($curScope) > ScopeLevel::rank($mine)) {
                    continue; // reaches further than the actor himself: not his to change
                }

                $want = in_array($action, $postedActions, true);
                $scope = ScopeLevel::valid($postedScope) ? $postedScope : 'all';
                $scope = ScopeLevel::min(ScopeLevel::min($scope, $mine), $naturalMax);
                if ($want && $scope === 'none') {
                    continue;
                }

                $base = $subjectType === 'user'
                    ? $this->cell($roleKey, null, $screen, $action, $accountId)
                    : ['allowed' => PermissionDefaults::allows($roleKey, $screen, $action), 'scope' => $naturalMax];
                $baseScope = ScopeLevel::min(ScopeLevel::valid($base['scope']) ? $base['scope'] : 'none', $naturalMax);

                $same = ($want === (bool) $base['allowed']) && (!$want || $scope === $baseScope);
                $key = [
                    'hotel_account_id' => $accountId,
                    'subject_type' => $subjectType,
                    'subject' => $subject,
                    'screen' => $screen,
                    'action' => $action,
                ];

                if ($same) {
                    if (DB::table('permission_grants')->where($key)->delete() > 0) {
                        $changed++;
                    }
                    continue;
                }

                $values = ['allowed' => $want ? 1 : 0, 'scope' => $want ? $scope : 'all', 'granted_by' => (string) $actor->id];
                $existing = DB::table('permission_grants')->where($key)->first();
                if ($existing) {
                    if ((int) $existing->allowed !== $values['allowed'] || $existing->scope !== $values['scope']) {
                        DB::table('permission_grants')->where($key)->update($values + ['updated_at' => gmdate('Y-m-d H:i:s')]);
                        $changed++;
                    }
                } else {
                    DB::table('permission_grants')->insert($key + $values + [
                        'id' => (string) Str::uuid(),
                        'created_at' => gmdate('Y-m-d H:i:s'),
                        'updated_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                    $changed++;
                }
            }
        }

        self::flush();
        return $changed;
    }

    /** Removes the stored grants of one role or person (only the cells the actor may change). Returns the number removed. */
    public function resetSubject(User $actor, string $accountId, string $subjectType, string $subject): int
    {
        $this->subjectInfo($actor, $accountId, $subjectType, $subject);
        $removed = 0;
        foreach (Screens::all() as $screen => $def) {
            foreach ($def['actions'] as $action) {
                if ($this->level($actor, $screen, $action) === 'none') {
                    continue;
                }
                $removed += DB::table('permission_grants')->where([
                    'hotel_account_id' => $accountId,
                    'subject_type' => $subjectType,
                    'subject' => $subject,
                    'screen' => $screen,
                    'action' => $action,
                ])->delete();
            }
        }
        self::flush();
        return $removed;
    }

    /** Checks who may change this subject. Returns [role key, target user or null, the subject's widest reach]. */
    private function subjectInfo(User $actor, string $accountId, string $subjectType, string $subject): array
    {
        if ($this->accountOf($actor) !== $accountId) {
            throw new AuthorizationException('That hotel account is not yours.');
        }

        if ($subjectType === 'role') {
            $def = Roles::all()[$subject] ?? null;
            if (!$def || in_array($def['scope'], ['platform', 'network'], true)) {
                throw new AuthorizationException('That role cannot be changed here.');
            }
            if ((int) $def['rank'] >= (int) $actor->rank) {
                throw new AuthorizationException('You can only change roles ranked below you.');
            }
            if ($this->level($actor, 'roles', 'edit') !== 'all') {
                throw new AuthorizationException('Changing a role needs permission for all properties.');
            }
            return [$subject, null, ScopeLevel::forScope($def['scope'])];
        }

        if ($subjectType === 'user') {
            $target = User::query()->find($subject);
            if (!$target || !app(AccessPolicy::class)->canManageUser($actor, $target, 'edit')) {
                throw new AuthorizationException('You cannot change the permissions of this person.');
            }
            return [(string) $target->role_key, $target, $this->userMax($target)];
        }

        throw new AuthorizationException('Unknown subject type.');
    }
}
