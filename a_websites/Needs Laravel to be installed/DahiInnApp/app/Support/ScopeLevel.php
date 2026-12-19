<?php
// Dahiinn P1.S2 ID-0006 LOCKED R1

namespace App\Support;

/**
 * The property reach of a permission: none < this < selected < all.
 *   this     = the home property only
 *   selected = the properties assigned to the person (plus the home property)
 *   all      = every property the person's own scope allows (the whole chain for chain-level people)
 */
class ScopeLevel
{
    public const LEVELS = ['none' => 0, 'this' => 1, 'selected' => 2, 'all' => 3];

    public const LABELS = [
        'this' => 'This property',
        'selected' => 'Selected properties',
        'all' => 'All properties of the chain',
    ];

    public static function rank(string $level): int
    {
        return self::LEVELS[$level] ?? 0;
    }

    public static function min(string $a, string $b): string
    {
        return self::rank($a) <= self::rank($b) ? $a : $b;
    }

    public static function valid(?string $level): bool
    {
        return $level !== null && $level !== 'none' && isset(self::LEVELS[$level]);
    }

    /** The widest reach a person (or a role) with this scope can ever have. */
    public static function forScope(string $scope): string
    {
        return match ($scope) {
            'platform', 'account' => 'all',
            'properties' => 'selected',
            'property' => 'this',
            default => 'none',
        };
    }
}
