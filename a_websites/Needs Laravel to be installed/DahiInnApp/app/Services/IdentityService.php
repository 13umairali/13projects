<?php
// Dahiinn P1.S2 ID-0013 LOCKED R1

namespace App\Services;

use App\Models\User;
use App\Support\PasswordPolicy;
use App\Support\Roles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Everything that creates or changes a person's identity, in one place so the screens and the self-test use the
 * same rules: create a user, edit a user, reset a password, change your own password.
 * The rank rule and the property reach are checked here (AccessPolicy), not only on the screens.
 */
class IdentityService
{
    public function __construct(
        private AuditService $audit,
        private EventService $events,
        private AccessPolicy $policy,
        private PermissionService $perm,
        private PlanLimitService $limits,
        private LoginHistoryService $history
    ) {
    }

    /**
     * Works out the home property and the property list for a role, and checks that the actor may assign them.
     * @return array{0: ?string, 1: array}  [home property id, property ids to store in user_property_access]
     */
    private function resolveProperties(User $actor, string $roleScope, array $d, string $action): array
    {
        $allowed = $this->perm->propertyIds($actor, 'users', $action);

        if ($roleScope === 'account') {
            return [null, []];
        }

        if ($roleScope === 'property') {
            $pid = (string) ($d['home_property_id'] ?? '');
            if ($pid === '' || !in_array($pid, $allowed, true)) {
                throw new AuthorizationException('Choose a property that you are allowed to give to this person.');
            }
            return [$pid, []];
        }

        // properties
        $ids = array_values(array_unique(array_map('strval', (array) ($d['property_ids'] ?? []))));
        if (!$ids) {
            throw new InvalidArgumentException('Choose at least one property for this person.');
        }
        foreach ($ids as $id) {
            if (!in_array($id, $allowed, true)) {
                throw new AuthorizationException('One of the chosen properties is outside your own reach.');
            }
        }
        return [$ids[0], $ids];
    }

    private function storeAccess(string $userId, array $propertyIds, ?string $grantedBy): void
    {
        DB::table('user_property_access')->where('user_id', $userId)->delete();
        foreach ($propertyIds as $pid) {
            DB::table('user_property_access')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $userId,
                'property_id' => $pid,
                'granted_by' => $grantedBy,
                'created_at' => gmdate('Y-m-d H:i:s'),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Creates a person in the actor's hotel account with a temporary password that must be changed at first sign-in.
     * $d: user_code, name, email?, phone?, role_key, home_property_id? (property roles), property_ids? (several-property roles)
     * @return array{0: User, 1: string}  [the new user, the temporary password (shown once)]
     */
    public function createUser(User $actor, array $d): array
    {
        $accountId = $this->perm->accountOf($actor);
        if ($accountId === null) {
            throw new AuthorizationException('Open a hotel workspace first.');
        }

        $roles = $this->policy->assignableRoles($actor, 'add');
        $roleKey = (string) ($d['role_key'] ?? '');
        if (!isset($roles[$roleKey])) {
            throw new AuthorizationException('You cannot give this role. You can only create people ranked below you, inside your own reach.');
        }
        $def = $roles[$roleKey];
        [$home, $access] = $this->resolveProperties($actor, $def['scope'], $d, 'add');

        $code = trim((string) ($d['user_code'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $code)) {
            throw new InvalidArgumentException('The User ID needs 3 to 40 letters, digits, dots, dashes or underscores.');
        }
        if (User::withTrashed()->where('user_code', $code)->exists()) {
            throw new InvalidArgumentException('This User ID is already used.');
        }

        $this->limits->assertCanAddUser($accountId);   // RuntimeException with a clear text when the plan is full

        $password = PasswordPolicy::generate();

        $user = DB::transaction(function () use ($actor, $accountId, $d, $code, $roleKey, $def, $home, $access, $password) {
            $u = User::create([
                'hotel_account_id' => $accountId,
                'home_property_id' => $home,
                'user_code' => $code,
                'name' => trim((string) $d['name']),
                'email' => ($d['email'] ?? null) ?: null,
                'phone' => ($d['phone'] ?? null) ?: null,
                'password' => $password,
                'role_key' => $roleKey,
                'rank' => $def['rank'],
                'scope' => $def['scope'],
                'status' => 'active',
                'must_change_password' => true,
                'locale' => 'en',
                'timezone' => 'UTC',
                'created_by' => (string) $actor->id,
            ]);
            $this->storeAccess((string) $u->id, $access, (string) $actor->id);

            $this->audit->log('user.created', $u, ['user_code' => $code, 'role' => $roleKey], $accountId, $home);
            $this->events->record('user.created', ['id' => (string) $u->id, 'role' => $roleKey], $accountId, $home);
            return $u;
        });

        return [$user, $password];
    }

    /** Changes name, contact data, role and properties of a person ranked below the actor. Returns the changed field names. */
    public function updateUser(User $actor, User $target, array $d): array
    {
        if (!$this->policy->canManageUser($actor, $target, 'edit')) {
            throw new AuthorizationException('You cannot change this person.');
        }

        $roleKey = (string) ($d['role_key'] ?? $target->role_key);
        $roles = $this->policy->assignableRoles($actor, 'edit');
        if ($roleKey !== (string) $target->role_key && !isset($roles[$roleKey])) {
            throw new AuthorizationException('You cannot give this role. You can only give roles ranked below you, inside your own reach.');
        }
        $def = Roles::all()[$roleKey] ?? null;
        if (!$def) {
            throw new InvalidArgumentException('Unknown role.');
        }
        [$home, $access] = $this->resolveProperties($actor, $def['scope'], $d, 'edit');

        return DB::transaction(function () use ($actor, $target, $d, $roleKey, $def, $home, $access) {
            $target->forceFill([
                'name' => trim((string) ($d['name'] ?? $target->name)),
                'email' => array_key_exists('email', $d) ? (($d['email'] ?: null)) : $target->email,
                'phone' => array_key_exists('phone', $d) ? (($d['phone'] ?: null)) : $target->phone,
                'role_key' => $roleKey,
                'rank' => $def['rank'],
                'scope' => $def['scope'],
                'home_property_id' => $home,
            ]);
            $changed = array_keys($target->getDirty());
            $target->save();
            $this->storeAccess((string) $target->id, $access, (string) $actor->id);

            $this->audit->log('user.updated', $target, ['changed' => $changed], (string) $target->hotel_account_id, $home);
            return $changed;
        });
    }

    /** Ends every open session of a person (database sessions), except the one named in $keep. */
    private function endSessions(string $userId, ?string $keep = null): void
    {
        if (!Schema::hasTable('sessions')) {
            return;
        }
        $q = DB::table('sessions')->where('user_id', $userId);
        if ($keep !== null) {
            $q->where('id', '!=', $keep);
        }
        $q->delete();
    }

    /** A manager sets a new temporary password. The person must change it at the next sign-in. Returns the password (shown once). */
    public function resetPassword(User $actor, User $target, ?Request $request = null): string
    {
        if (!$this->policy->canManageUser($actor, $target, 'edit')) {
            throw new AuthorizationException('You cannot reset the password of this person.');
        }
        return $this->forceReset($actor, $target, $request);
    }

    /** Same, without the reach check: for the platform console, where the caller has already checked the rank rule. */
    public function forceReset(User $actor, User $target, ?Request $request = null): string
    {
        if ((string) $actor->id === (string) $target->id) {
            throw new AuthorizationException('Use the Account page to change your own password.');
        }
        if ((int) $actor->rank <= (int) $target->rank) {
            throw new AuthorizationException('You can only manage people ranked below you.');
        }

        $password = PasswordPolicy::generate();
        $target->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'password_changed_at' => null,
            'failed_login_count' => 0,
            'locked_until' => null,
            'remember_token' => Str::random(60),
        ])->save();
        $this->endSessions((string) $target->id);

        $this->history->record('password_reset', $target, (string) $target->user_code, $request, 'reset by ' . $actor->user_code);
        $this->audit->log('user.password_reset', $target, ['by' => (string) $actor->user_code], $target->hotel_account_id, $target->home_property_id);
        return $password;
    }

    /**
     * Changes your own password. Needs the current password; the new one must follow the password rules and differ.
     * All your other sessions end. Throws ValidationException with plain messages.
     */
    public function changeOwnPassword(User $user, string $current, string $new, ?Request $request = null, ?string $keepSessionId = null): void
    {
        if (!Hash::check($current, (string) $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is not correct.']);
        }
        $errors = PasswordPolicy::errors($new, (string) $user->user_code);
        if ($errors) {
            throw ValidationException::withMessages(['password' => $errors]);
        }
        if (Hash::check($new, (string) $user->password)) {
            throw ValidationException::withMessages(['password' => 'The new password must be different from the current one.']);
        }

        $user->forceFill([
            'password' => $new,
            'must_change_password' => false,
            'password_changed_at' => gmdate('Y-m-d H:i:s'),
            'failed_login_count' => 0,
            'locked_until' => null,
            'remember_token' => Str::random(60),
        ])->save();
        $this->endSessions((string) $user->id, $keepSessionId);

        $this->history->record('password_changed', $user, (string) $user->user_code, $request);
        $this->audit->log('user.password_changed', $user, [], $user->hotel_account_id, $user->home_property_id);
    }
}
