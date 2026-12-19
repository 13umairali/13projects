<?php
// Dahiinn P1.S3 ID-0019 LOCKED R8

namespace App\Services;

use App\Models\Language;
use App\Models\Setting;
use App\Support\SettingOptions;
use App\Support\SettingsMerge;

/**
 * System options of the Settings page (language, time zone, theme, AI assistant, offline, print, PDF, export, import,
 * sensitive export, retention, tax mode). Same inheritance and locks as the tree.
 */
class OptionService
{
    private static array $memo = [];

    public static function flush(): void
    {
        self::$memo = [];
    }

    /** @return array<string,array{value:string,source:string,locked:bool,lockedBy:?string}> */
    public function effective(?string $accountId, ?string $regionId, ?string $propertyId): array
    {
        $sig = ($accountId ?? '-') . '|' . ($regionId ?? '-') . '|' . ($propertyId ?? '-');
        if (!isset(self::$memo[$sig])) {
            $levels = SettingsMerge::levels($accountId, $regionId, $propertyId);
            $rows = SettingsMerge::load($levels, ['opt.']);
            $info = app(FeatureService::class)->accountInfo($accountId);
            $out = [];
            foreach (SettingOptions::all() as $name => $o) {
                $default = SettingOptions::defaultOf($name);
                // The hotel account carries its own starting language and time zone (set at registration).
                if ($name === 'language' && $accountId !== null) {
                    $default = (string) ($info['language'] ?? $default);
                }
                if ($name === 'timezone' && $accountId !== null) {
                    $default = (string) ($info['timezone'] ?? $default);
                }
                $m = SettingsMerge::merge($levels, $rows, SettingOptions::key($name), $default);
                $v = SettingOptions::clean($name, $m['value']);
                $out[$name] = ['value' => $v ?? $default, 'source' => $m['source'], 'locked' => $m['locked'], 'lockedBy' => $m['lockedBy']];
            }
            self::$memo[$sig] = $out;
        }
        return self::$memo[$sig];
    }

    /** One option for what the person is looking at now. */
    public function get(string $name): string
    {
        $c = SettingsMerge::contextIds();
        return $this->effective($c['account'], $c['region'], $c['property'])[$name]['value'] ?? SettingOptions::defaultOf($name);
    }

    /** The value somebody SAVED in Settings for this option (account, region or property), or null when nothing was saved. */
    public function chosen(string $name): ?string
    {
        $c = SettingsMerge::contextIds();
        $e = $this->effective($c['account'], $c['region'], $c['property'])[$name] ?? null;
        return ($e !== null && $e['source'] !== 'default') ? (string) $e['value'] : null;
    }

    /** True when an on/off option is on. */
    public function on(string $name): bool
    {
        return $this->get($name) === 'on';
    }

    /**
     * Saves options at one scope. Only differences from the level above are stored.
     * Returns ['changed' => [names], 'skipped' => [names locked above], 'invalid' => [names]].
     */
    public function save(string $scope, array $ids, array $values, array $locks, bool $mayLock): array
    {
        $levels = SettingsMerge::levelsUpTo($scope, $ids);
        $parentLevels = array_slice($levels, 0, -1);
        $rows = SettingsMerge::load($levels, ['opt.']);
        $accountId = $ids['account'] ?? null;
        $info = app(FeatureService::class)->accountInfo($accountId);
        $current = $this->effective($accountId, $scope === 'property' ? ($ids['region'] ?? null) : null, $scope === 'property' ? ($ids['property'] ?? null) : null);
        $parent = $scope === 'property'
            ? $this->effective($accountId, $ids['region'] ?? null, null)
            : $this->effective(null, null, null);
        $ref = $scope . ':' . ($ids[$scope] ?? '');
        $resolver = app(SettingsResolver::class);

        $changed = [];
        $skipped = [];
        $invalid = [];
        foreach (SettingOptions::all() as $name => $o) {
            if (!array_key_exists($name, $values)) {
                continue;
            }
            if ($current[$name]['locked'] && $current[$name]['lockedBy'] !== $scope) {
                $skipped[] = $name;
                continue;
            }
            $v = SettingOptions::clean($name, $values[$name]);
            if ($v !== null && $name === 'language' && !Language::query()->where('code', $v)->where('is_enabled', true)->exists()) {
                $v = null;
            }
            if ($v === null) {
                $invalid[] = $name;
                continue;
            }
            $key = SettingOptions::key($name);
            $own = $rows[$ref][$key] ?? null;
            $wantLock = $scope === 'account' && ($mayLock ? !empty($locks[$name]) : (bool) ($own['locked'] ?? false));

            $pv = $parent[$name]['value'];
            if ($scope === 'account' && in_array($name, ['language', 'timezone'], true)) {
                $pv = (string) ($info[$name] ?? $pv); // a chain's own starting language and zone come from its registration
            }
            if ($v === $pv && !$wantLock) {
                if ($own !== null) {
                    Setting::query()->where('scope_ref', $ref)->where('setting_key', $key)->delete();
                    $changed[] = $name;
                }
                continue;
            }
            if ($own === null || (string) $own['value'] !== $v || (bool) $own['locked'] !== $wantLock) {
                $resolver->set($scope, $ids, $key, $v, $wantLock);
                $changed[] = $name;
            }
        }
        self::flush();
        return ['changed' => $changed, 'skipped' => $skipped, 'invalid' => $invalid];
    }
}
