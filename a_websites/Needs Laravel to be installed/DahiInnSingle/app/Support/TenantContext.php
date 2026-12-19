<?php
// Dahiinn P1.S1 ID-0009 LOCKED R1

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Request-scoped answer to: "which hotel account and which properties may this request see?"
 *
 *  - not active + console  : unrestricted (installer, seeders, artisan)
 *  - not active + web      : fail closed (scopes return nothing)
 *  - platform owner        : unrestricted, unless "open workspace" is used (then limited to that account)
 *  - network admin         : no tenant data at all (only hotel_accounts of his network, by the model scope)
 *  - chain scope           : every property of the account
 *  - properties scope      : assigned properties only
 *  - property scope        : the home property only
 */
class TenantContext
{
    private bool $active = false;
    private bool $platform = false;
    private bool $workspace = false;
    private int $bypass = 0;
    private ?string $userId = null;
    private ?string $accountId = null;
    private ?string $networkId = null;
    private ?string $propertyId = null;   // null = combined view (all allowed properties)
    private array $allowed = [];

    public function reset(): void
    {
        $this->active = false;
        $this->platform = false;
        $this->workspace = false;
        $this->userId = null;
        $this->accountId = null;
        $this->networkId = null;
        $this->propertyId = null;
        $this->allowed = [];
    }

    public function initForUser(User $user, ?string $workspaceAccountId = null, ?string $selectedPropertyId = null): void
    {
        $this->reset();
        $this->active = true;
        $this->userId = (string) $user->id;

        if ($user->scope === 'platform') {
            if ($workspaceAccountId !== null && $user->rank >= 90) {
                $this->workspace = true;
                $this->accountId = $workspaceAccountId;
                $this->allowed = $this->allPropertyIds($workspaceAccountId);
            } else {
                $this->platform = true;
            }
        } elseif ($user->scope === 'network') {
            $this->networkId = $user->partner_network_id;
        } elseif (!empty($user->hotel_account_id)) {
            $this->accountId = (string) $user->hotel_account_id;
            if ($user->scope === 'account') {
                $this->allowed = $this->allPropertyIds($this->accountId);
            } else {
                $ids = [];
                if ($user->scope === 'properties') {
                    $ids = DB::table('user_property_access')->where('user_id', $user->id)->pluck('property_id')->all();
                }
                if (!empty($user->home_property_id)) {
                    $ids[] = $user->home_property_id;
                }
                $this->allowed = $this->validPropertyIds($this->accountId, array_values(array_unique($ids)));
            }
        }

        $this->propertyId = null;
        if ($selectedPropertyId !== null && in_array($selectedPropertyId, $this->allowed, true)) {
            $this->propertyId = $selectedPropertyId;
        } elseif (count($this->allowed) === 1) {
            $this->propertyId = $this->allowed[0];
        }
    }

    private function allPropertyIds(string $accountId): array
    {
        return DB::table('properties')
            ->where('hotel_account_id', $accountId)
            ->whereNull('deleted_at')
            ->pluck('id')->all();
    }

    private function validPropertyIds(string $accountId, array $ids): array
    {
        if (!$ids) {
            return [];
        }
        return DB::table('properties')
            ->where('hotel_account_id', $accountId)
            ->whereNull('deleted_at')
            ->whereIn('id', $ids)
            ->pluck('id')->all();
    }

    /** Property switcher. Returns false when the property is not allowed (nothing changes). */
    public function switchProperty(?string $propertyId): bool
    {
        if ($propertyId === null || $propertyId === '' || $propertyId === 'all') {
            if (count($this->allowed) === 1) {
                $this->propertyId = $this->allowed[0];
                return true;
            }
            $this->propertyId = null;
            return true;
        }
        if (!in_array($propertyId, $this->allowed, true)) {
            return false;
        }
        $this->propertyId = $propertyId;
        return true;
    }

    /** Run code with the scopes switched off (system jobs only). Always restores the state. */
    public function runUnrestricted(callable $fn)
    {
        $this->bypass++;
        try {
            return $fn();
        } finally {
            $this->bypass--;
        }
    }

    /**
     * Run code with the combined view (every property this user may see), whatever the property switcher shows.
     * Used by management screens (Chain & Properties) and by the switcher list itself. Never widens access:
     * the allowed list is unchanged. Always restores the chosen property.
     */
    public function runCombined(callable $fn)
    {
        $saved = $this->propertyId;
        $this->propertyId = null;
        try {
            return $fn();
        } finally {
            $this->propertyId = $saved;
        }
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function isPlatform(): bool
    {
        return $this->platform;
    }

    public function isWorkspace(): bool
    {
        return $this->workspace;
    }

    public function userId(): ?string
    {
        return $this->userId;
    }

    public function accountId(): ?string
    {
        return $this->accountId;
    }

    public function networkId(): ?string
    {
        return $this->networkId;
    }

    /** The selected property, or null in the combined ("All properties") view. */
    public function propertyId(): ?string
    {
        return $this->propertyId;
    }

    public function isCombined(): bool
    {
        return $this->propertyId === null;
    }

    public function allowedPropertyIds(): array
    {
        return $this->allowed;
    }

    /** Property ids a query may touch right now (selected one, or all allowed in the combined view). */
    public function scopedPropertyIds(): array
    {
        return $this->propertyId !== null ? [$this->propertyId] : $this->allowed;
    }

    public function isUnrestricted(): bool
    {
        if ($this->bypass > 0) {
            return true;
        }
        if (!$this->active) {
            return app()->runningInConsole();
        }
        return $this->platform;
    }

    public function canAccessProperty(?string $propertyId): bool
    {
        if ($this->isUnrestricted()) {
            return true;
        }
        return $propertyId !== null && in_array($propertyId, $this->allowed, true);
    }

    public function describe(): array
    {
        return [
            'active' => $this->active,
            'platform' => $this->platform,
            'workspace' => $this->workspace,
            'account' => $this->accountId,
            'network' => $this->networkId,
            'property' => $this->propertyId,
            'allowed' => $this->allowed,
        ];
    }
}
