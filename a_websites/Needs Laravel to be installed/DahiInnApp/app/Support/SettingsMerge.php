<?php
// Dahiinn P1.S3 ID-0011 LOCKED R8

namespace App\Support;

use App\Models\Setting;

/**
 * The inheritance rule of the settings table in one place, for many keys at once (one query per page, not one per key).
 * Levels run from the top: platform -> account (chain) -> region -> property.
 * A lower level may override a higher one unless the higher level has locked the key ("locked by head office").
 */
class SettingsMerge
{
    /** [[scope, ref], ...] from the top down. */
    public static function levels(?string $accountId, ?string $regionId, ?string $propertyId): array
    {
        $l = [['platform', 'platform']];
        if ($accountId) {
            $l[] = ['account', 'account:' . $accountId];
        }
        if ($regionId) {
            $l[] = ['region', 'region:' . $regionId];
        }
        if ($propertyId) {
            $l[] = ['property', 'property:' . $propertyId];
        }
        return $l;
    }

    /** Levels for an editing scope: the same list, cut after the scope that is being edited. */
    public static function levelsUpTo(string $scope, array $ids): array
    {
        $account = $ids['account'] ?? null;
        $region = $scope === 'property' ? ($ids['region'] ?? null) : null;
        $property = $scope === 'property' ? ($ids['property'] ?? null) : null;
        return self::levels($scope === 'platform' ? null : $account, $region, $property);
    }

    /** Loads every row of these levels whose key starts with one of the prefixes. @return array<string,array<string,array{value:mixed,locked:bool}>> ref => key => row */
    public static function load(array $levels, array $prefixes): array
    {
        $refs = array_column($levels, 1);
        $q = Setting::query()->whereIn('scope_ref', $refs)->where(function ($w) use ($prefixes) {
            foreach ($prefixes as $p) {
                $w->orWhere('setting_key', 'like', $p . '%');
            }
        });
        $out = [];
        foreach ($q->get() as $row) {
            $out[$row->scope_ref][$row->setting_key] = [
                'value' => json_decode((string) $row->setting_value, true),
                'locked' => (bool) $row->is_locked,
            ];
        }
        return $out;
    }

    /**
     * Pure rule. @return array{value:mixed, source:string, locked:bool, lockedBy:?string}
     * source: the level the value comes from ('default' when no level has a row); locked: the final value is locked;
     * lockedBy: the level that locked it (rows below a lock are ignored).
     */
    public static function merge(array $levels, array $rows, string $key, $default): array
    {
        $value = $default;
        $source = 'default';
        $locked = false;
        $lockedBy = null;
        foreach ($levels as [$scope, $ref]) {
            if ($locked) {
                break;
            }
            $row = $rows[$ref][$key] ?? null;
            if ($row === null) {
                continue;
            }
            $value = $row['value'];
            $source = $scope;
            if ($row['locked']) {
                $locked = true;
                $lockedBy = $scope;
            }
        }
        return ['value' => $value, 'source' => $source, 'locked' => $locked, 'lockedBy' => $lockedBy];
    }

    /** Account, region and property ids of what the person is looking at now (the switcher decides the property). */
    public static function contextIds(): array
    {
        $ctx = app(TenantContext::class);
        $account = $ctx->accountId();
        $property = $ctx->propertyId();
        $region = null;
        if ($property !== null) {
            $region = \Illuminate\Support\Facades\DB::table('properties')->where('id', $property)->value('region_id');
        }
        return ['account' => $account, 'region' => $region ? (string) $region : null, 'property' => $property];
    }
}
