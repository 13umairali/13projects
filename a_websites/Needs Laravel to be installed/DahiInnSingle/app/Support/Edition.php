<?php
// Dahiinn P11.S5 ID-0029 LOCKED R1

namespace App\Support;

/** Which edition this folder runs as. Only 'single' and 'chain' are own-use editions. */
class Edition
{
    public const MODES = ['platform', 'single', 'chain'];

    public static function mode(): string
    {
        $m = strtolower((string) config('edition.mode', 'platform'));
        return in_array($m, self::MODES, true) ? $m : 'platform';
    }

    public static function isOwnUse(): bool
    {
        return self::mode() !== 'platform';
    }

    public static function label(): string
    {
        return ['platform' => 'Dahiinn', 'single' => 'DahiInnSingle', 'chain' => 'DahiInnChain'][self::mode()];
    }

    /**
     * Who may change the Dark/Light and Tile/Web view for EVERYBODY: on the platform the two Super Admins (platform level, rank 90+);
     * in an own-use edition (single, chain) the owner of that hotel or chain (rank 70+), because his copy is his own whole site.
     */
    public static function canChangeLookForAll($user): bool
    {
        if (!$user) {
            return false;
        }
        if (method_exists($user, 'isPlatformOwner') && $user->isPlatformOwner()) {
            return true;
        }
        return self::isOwnUse() && (int) ($user->rank ?? 0) >= 70;
    }
}
