<?php
// Dahiinn P1.S2 ID-0010 LOCKED R1

namespace App\Services;

use App\Models\User;
use App\Support\Roles;
use App\Support\ScopeLevel;
use Illuminate\Support\Facades\DB;

/**
 * The rank rule and the property reach for people:
 *  - you may manage only people ranked below you, never yourself (your own data: Account page);
 *  - only people of your own hotel account (a platform owner: of the hotel workspace he has opened);
 *  - only people whose properties are all inside your reach for that screen and action.
 * One query builds the answer, so the list screens and the single-person checks can never disagree.
 */
class AccessPolicy
{
    public function __construct(private PermissionService $perm)
    {
    }

    /**
     * The people this actor may see (or act on) for a screen and an action.
     * Returns an Eloquent query that can be filtered, counted and paginated.
     */
    public function visibleUsers(User $actor, string $screen = 'users', string $action = 'view', bool $withTrashed = false)
    {
        $q = $withTrashed ? User::withTrashed() : User::query();
        $accountId = $this->perm->accountOf($actor);
        $level = $this->perm->level($actor, $screen, $action);

        if ($accountId === null || $level === 'none') {
            return $q->whereRaw('1 = 0');
        }

        $q->where('users.hotel_account_id', $accountId)
            ->where('users.rank', '<', (int) $actor->rank)
            ->whereNotIn('users.scope', ['platform', 'network']);

        // Chain-level people (and platform owners inside a workspace) with the widest reach see the whole account.
        if ($level === 'all' && in_array($actor->scope, ['platform', 'account'], true)) {
            return $q;
        }

        $ids = $this->perm->propertyIds($actor, $screen, $action);
        if (!$ids) {
            return $q->whereRaw('1 = 0');
        }

        return $q->where(function ($w) use ($ids) {
            // People of one property: that property must be inside the reach.
            $w->where(function ($a) use ($ids) {
                $a->where('users.scope', 'property')->whereIn('users.home_property_id', $ids);
            })
            // People of several properties: every one of their properties must be inside the reach.
            ->orWhere(function ($b) use ($ids) {
                $b->where('users.scope', 'properties')
                    ->where(function ($h) use ($ids) {
                        $h->whereNull('users.home_property_id')->orWhereIn('users.home_property_id', $ids);
                    })
                    ->whereExists(function ($s) {
                        $s->select(DB::raw(1))->from('user_property_access')->whereColumn('user_property_access.user_id', 'users.id');
                    })
                    ->whereNotExists(function ($s) use ($ids) {
                        $s->select(DB::raw(1))->from('user_property_access')
                            ->whereColumn('user_property_access.user_id', 'users.id')
                            ->whereNotIn('user_property_access.property_id', $ids);
                    });
            });
        });
    }

    /** May this actor do this ("view", "edit", "add", "delete") to this person? Never to himself. */
    public function canManageUser(User $actor, User $target, string $action = 'edit', bool $withTrashed = false): bool
    {
        if ((string) $actor->id === (string) $target->id) {
            return false;
        }
        return $this->visibleUsers($actor, 'users', $action, $withTrashed)->whereKey($target->id)->exists();
    }

    /**
     * Roles this actor may give: ranked below him, hotel roles only, and not reaching wider than his own permission.
     * Guests are created by the booking process, not here.
     */
    public function assignableRoles(User $actor, string $action = 'add'): array
    {
        $level = $this->perm->level($actor, 'users', $action);
        if ($level === 'none') {
            return [];
        }
        $out = [];
        foreach (Roles::all() as $key => $def) {
            if (in_array($def['scope'], ['platform', 'network'], true) || $key === 'guest') {
                continue;
            }
            if ((int) $def['rank'] >= (int) $actor->rank) {
                continue;
            }
            if (ScopeLevel::rank(ScopeLevel::forScope($def['scope'])) > ScopeLevel::rank($level)) {
                continue;
            }
            $out[$key] = $def;
        }
        return $out;
    }

    /** Roles whose permissions this actor may edit: hotel roles ranked below him (only with "all properties" reach). */
    public function editableRoles(User $actor): array
    {
        $out = [];
        foreach (Roles::all() as $key => $def) {
            if (in_array($def['scope'], ['platform', 'network'], true)) {
                continue;
            }
            if ((int) $def['rank'] < (int) $actor->rank) {
                $out[$key] = $def;
            }
        }
        return $out;
    }

    public function canEditRole(User $actor, string $roleKey): bool
    {
        return isset($this->editableRoles($actor)[$roleKey]) && $this->perm->level($actor, 'roles', 'edit') === 'all';
    }

    /** Properties this actor may assign to people (id, name, city, status). */
    public function propertyChoices(User $actor, string $action = 'add'): array
    {
        $ids = $this->perm->propertyIds($actor, 'users', $action);
        if (!$ids) {
            return [];
        }
        return DB::table('properties')->whereIn('id', $ids)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'city', 'status'])->all();
    }
}
