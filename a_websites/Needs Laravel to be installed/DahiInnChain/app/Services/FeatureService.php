<?php
// Dahiinn P1.S3 ID-0018 LOCKED R8

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Support\Modules;
use App\Support\Presets;
use App\Support\SettingsMerge;
use Illuminate\Support\Facades\DB;

/**
 * The Settings tree: which sub-features are switched on, per chain and per property, with presets and head-office locks.
 * Stored as settings rows  "features.<module>" (a list of sub-feature keys) and "hotel.preset".
 * Nothing is stored until somebody changes something: until then the preset of the hotel type decides.
 * A tile shows on Home only when the tree, the plan and the person's role all allow it; the same check guards the pages.
 */
class FeatureService
{
    private static array $memo = [];
    private static array $accountMemo = [];

    public static function flush(): void
    {
        self::$memo = [];
        self::$accountMemo = [];
    }

    /** The row of the hotel account that matters here: preset, plan modules, plan AI switch. */
    public function accountInfo(?string $accountId): array
    {
        if ($accountId === null) {
            return ['preset' => Presets::DEFAULT, 'plan_name' => null, 'modules' => null, 'ai' => true];
        }
        if (!isset(self::$accountMemo[$accountId])) {
            $r = DB::table('hotel_accounts as a')->leftJoin('plans as p', 'p.id', '=', 'a.plan_id')
                ->where('a.id', $accountId)->first(['a.hotel_type_preset', 'a.default_language', 'a.default_timezone', 'p.name as plan_name', 'p.features as plan_features']);
            $feat = $r && $r->plan_features ? (json_decode((string) $r->plan_features, true) ?: []) : [];
            self::$accountMemo[$accountId] = [
                'preset' => ($r && Presets::exists((string) $r->hotel_type_preset)) ? (string) $r->hotel_type_preset : Presets::DEFAULT,
                'plan_name' => $r->plan_name ?? null,
                'modules' => (isset($feat['modules']) && is_array($feat['modules'])) ? array_values($feat['modules']) : null, // null = every module
                'ai' => !array_key_exists('ai', $feat) || (bool) $feat['ai'],
                'language' => $r->default_language ?? 'en',
                'timezone' => $r->default_timezone ?? 'UTC',
            ];
        }
        return self::$accountMemo[$accountId];
    }

    /** The preset in force for these levels (a stored choice beats the hotel type column). */
    public static function presetFrom(array $levels, array $rows, string $columnPreset): string
    {
        $m = SettingsMerge::merge($levels, $rows, 'hotel.preset', $columnPreset);
        return (is_string($m['value']) && Presets::exists($m['value'])) ? $m['value'] : $columnPreset;
    }

    /**
     * Pure rule. @return array<string,array{keys:array,source:string,locked:bool,lockedBy:?string}> module => state
     */
    public static function compute(array $levels, array $rows, string $preset): array
    {
        $out = [];
        foreach (array_keys(Modules::tree()) as $m) {
            $valid = Modules::featureKeys($m);
            $default = Presets::features($preset, $m);
            $r = SettingsMerge::merge($levels, $rows, 'features.' . $m, $default);
            $keys = is_array($r['value']) ? $r['value'] : $default;
            $keys = array_values(array_filter($valid, fn ($k) => in_array($k, $keys, true))); // catalogue order, unknown keys dropped
            $out[$m] = ['keys' => $keys, 'source' => $r['source'] === 'default' ? 'preset' : $r['source'], 'locked' => $r['locked'], 'lockedBy' => $r['lockedBy']];
        }
        return $out;
    }

    /** Effective tree for a set of ids. */
    public function effective(?string $accountId, ?string $regionId, ?string $propertyId): array
    {
        $sig = ($accountId ?? '-') . '|' . ($regionId ?? '-') . '|' . ($propertyId ?? '-');
        if (!isset(self::$memo[$sig])) {
            $levels = SettingsMerge::levels($accountId, $regionId, $propertyId);
            $rows = SettingsMerge::load($levels, ['features.', 'hotel.preset']);
            $preset = self::presetFrom($levels, $rows, $this->accountInfo($accountId)['preset']);
            self::$memo[$sig] = ['preset' => $preset, 'modules' => self::compute($levels, $rows, $preset)];
        }
        return self::$memo[$sig];
    }

    /** Effective tree of what the person is looking at now. */
    public function forContext(): array
    {
        $c = SettingsMerge::contextIds();
        return $this->effective($c['account'], $c['region'], $c['property']) + ['ids' => $c];
    }

    /** Why a person cannot open a module (and sub-feature), or null when he can. */
    public function denial(User $u, string $module, ?string $featureKey = null): ?string
    {
        if (!Modules::has($module)) {
            return 'unknown';
        }
        $all = Modules::all()[$module];
        $perm = app(PermissionService::class);
        $ctx = app(\App\Support\TenantContext::class);

        if ($ctx->accountId() === null) {
            // Network admins have no hotel: only the Network tile (its screens arrive in 6.2).
            return ($module === 'network' && $u->scope === 'network') ? null : 'permission';
        }

        if (!empty($all['admin'])) {
            $ok = match ($module) {
                'access' => $perm->can($u, 'users', 'view') || $perm->can($u, 'roles', 'view') || $perm->can($u, 'login_history', 'view'),
                'settings' => $perm->can($u, 'settings', 'view'),
                default => $perm->can($u, 'mod_' . $module, 'view'),
            };
            return $ok ? null : 'permission';
        }

        $screen = Modules::screenFor($module);
        if ($screen === null || !$perm->can($u, $screen, 'view')) {
            return 'permission';
        }

        $info = $this->accountInfo($ctx->accountId());
        if ($info['modules'] !== null && !in_array($module, $info['modules'], true)) {
            return 'plan';
        }

        $state = $this->forContext()['modules'][$module] ?? null;
        if ($state === null || !$state['keys']) {
            return 'off';
        }
        if ($featureKey !== null && !in_array($featureKey, $state['keys'], true)) {
            return 'off';
        }
        return null;
    }

    /** Module keys for the Home grid (unsorted). */
    public function visibleModules(User $u): array
    {
        $out = [];
        foreach (array_keys(Modules::all()) as $m) {
            if ($this->denial($u, $m) === null) {
                $out[] = $m;
            }
        }
        return $out;
    }

    /* ---------------------------------------------------------------- saving ---------------------------------------------------------------- */

    private function ref(string $scope, array $ids): string
    {
        return $scope === 'platform' ? 'platform' : $scope . ':' . ($ids[$scope] ?? '');
    }

    /**
     * Saves the ticked tree at one scope ('account' or 'property').
     * Only differences from the level above are stored, so later changes at head office keep flowing down.
     * Modules that a higher level has locked are never touched. Returns ['changed' => [...], 'skipped' => [...]].
     */
    public function save(string $scope, array $ids, array $submitted, ?array $locks, bool $mayLock): array
    {
        $levels = SettingsMerge::levelsUpTo($scope, $ids);
        $parentLevels = array_slice($levels, 0, -1);
        $rows = SettingsMerge::load($levels, ['features.', 'hotel.preset']);
        $column = $this->accountInfo($ids['account'] ?? null)['preset'];
        $preset = self::presetFrom($levels, $rows, $column);
        $current = self::compute($levels, $rows, $preset);
        // The level above a property is the chain (with the chain's preset); the level above a chain is its own preset.
        $parent = self::compute($parentLevels, $rows, $scope === 'account' ? $preset : self::presetFrom($parentLevels, $rows, $column));
        $resolver = app(SettingsResolver::class);
        $ref = $this->ref($scope, $ids);

        $changed = [];
        $skipped = [];
        foreach (array_keys(Modules::tree()) as $m) {
            if ($current[$m]['locked'] && $current[$m]['lockedBy'] !== $scope) {
                $skipped[] = $m;
                continue;
            }
            $valid = Modules::featureKeys($m);
            $want = array_values(array_filter($valid, fn ($k) => in_array($k, (array) ($submitted[$m] ?? []), true)));
            $own = $rows[$ref]['features.' . $m] ?? null;
            $keep = $locks === null || !$mayLock;
            $wantLock = $scope === 'account' && ($keep ? (bool) ($own['locked'] ?? false) : !empty($locks[$m]));

            $same = $want === $parent[$m]['keys'];
            if ($same && !$wantLock) {
                if ($own !== null) {
                    Setting::query()->where('scope_ref', $ref)->where('setting_key', 'features.' . $m)->delete();
                    $changed[] = $m;
                }
                continue;
            }
            if ($own === null || $own['value'] !== $want || (bool) $own['locked'] !== $wantLock) {
                $resolver->set($scope, $ids, 'features.' . $m, $want, $wantLock);
                $changed[] = $m;
            }
        }
        self::flush();
        return ['changed' => $changed, 'skipped' => $skipped];
    }

    /**
     * "Default" and "Apply preset": the hotel-type preset becomes the choice of this chain or property and its tree is set to
     * the preset's feature list. Modules locked by a higher level stay as they are. Own locks are kept.
     * @return array{changed:array,skipped:array}
     */
    public function applyPreset(string $scope, array $ids, string $preset, bool $mayLock): array
    {
        if (!Presets::exists($preset)) {
            throw new \InvalidArgumentException('Unknown preset.');
        }
        app(SettingsResolver::class)->set($scope, $ids, 'hotel.preset', $preset);
        self::flush();
        return $this->save($scope, $ids, Presets::all($preset), null, $mayLock);
    }
}
