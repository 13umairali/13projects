<?php
// Dahiinn P1.S1 ID-0032 LOCKED R1

namespace App\Services;

use App\Models\Setting;
use RuntimeException;

/**
 * Settings inheritance: platform -> account (chain) -> region -> property.
 * A lower level may override a higher one unless the higher level is "locked by head office".
 * resolve() always says where the value came from.
 */
class SettingsResolver
{
    private function levels(?string $accountId, ?string $regionId, ?string $propertyId): array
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

    /** @return array{value:mixed, source:string, locked:bool} */
    public function resolve(string $key, ?string $accountId = null, ?string $regionId = null, ?string $propertyId = null): array
    {
        $levels = $this->levels($accountId, $regionId, $propertyId);
        $rows = Setting::query()
            ->where('setting_key', $key)
            ->whereIn('scope_ref', array_column($levels, 1))
            ->get()->keyBy('scope_ref');

        $defaults = config('dahiinn.defaults', []);
        $value = $defaults[$key] ?? null;
        $source = 'default';
        $locked = false;

        foreach ($levels as [$scope, $ref]) {
            $row = $rows->get($ref);
            if (!$row) {
                continue;
            }
            if ($locked) {
                continue; // a higher level is locked: lower overrides are ignored
            }
            $value = json_decode((string) $row->setting_value, true);
            $source = $scope;
            $locked = (bool) $row->is_locked;
        }
        return ['value' => $value, 'source' => $source, 'locked' => $locked];
    }

    public function get(string $key, $default = null, ?string $accountId = null, ?string $regionId = null, ?string $propertyId = null)
    {
        $r = $this->resolve($key, $accountId, $regionId, $propertyId);
        return $r['source'] === 'default' && $r['value'] === null ? $default : $r['value'];
    }

    /**
     * Writes a value at one scope. $ids = ['account' => uuid, 'region' => uuid, 'property' => uuid] as needed.
     * Refuses to override a value that a higher level has locked.
     */
    public function set(string $scope, array $ids, string $key, $value, bool $locked = false, ?string $note = null): Setting
    {
        $ref = $scope === 'platform' ? 'platform' : $scope . ':' . ($ids[$scope] ?? '');
        if ($scope !== 'platform' && empty($ids[$scope])) {
            throw new RuntimeException('Setting scope "' . $scope . '" needs its id.');
        }

        $upper = $this->levels($ids['account'] ?? null, $ids['region'] ?? null, $ids['property'] ?? null);
        foreach ($upper as [$s, $r]) {
            if ($r === $ref) {
                break;
            }
            $row = Setting::query()->where('scope_ref', $r)->where('setting_key', $key)->first();
            if ($row && $row->is_locked) {
                throw new RuntimeException('"' . $key . '" is locked by head office (' . $s . ' level) and cannot be changed here.');
            }
        }

        return Setting::updateOrCreate(
            ['scope_ref' => $ref, 'setting_key' => $key],
            [
                'scope' => $scope,
                'hotel_account_id' => $ids['account'] ?? null,
                'region_id' => $ids['region'] ?? null,
                'property_id' => $ids['property'] ?? null,
                'setting_value' => json_encode($value, JSON_UNESCAPED_UNICODE),
                'is_locked' => $locked,
                'last_reviewed_on' => now()->utc()->toDateString(),
                'note' => $note,
            ]
        );
    }
}
