<?php
// Dahiinn P11.S1 ID-0029 LOCKED R2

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
}
