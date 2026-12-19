<?php
// Dahiinn P1.S3 ID-0026 LOCKED R8

namespace App\Http\Controllers;

use App\Models\Language;
use App\Models\Property;
use App\Services\AuditService;
use App\Services\FeatureService;
use App\Services\OptionService;
use App\Services\PermissionService;
use App\Support\Modules;
use App\Support\Presets;
use App\Support\SettingOptions;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * The Settings page of a hotel or chain: the feature tree (module -> sub-features), presets, system options,
 * inheritance chain -> property and head-office locks. (The platform's own settings are in the platform console.)
 * Who may look (view), change (edit) and lock (approve) is decided by the "settings" permission and its reach.
 */
class HotelSettingsController extends Controller
{
    /** The scopes this person may look at or change: 'account' (the whole chain) and/or single properties. */
    private function choices(bool $forEdit): array
    {
        $user = Auth::user();
        $perm = app(PermissionService::class);
        $ctx = app(TenantContext::class);
        $action = $forEdit ? 'edit' : 'view';
        $out = [];

        $props = $ctx->runCombined(fn () => Property::query()->orderBy('name')->get(['id', 'name', 'city', 'region_id'])->all());
        $allowedIds = $perm->propertyIds($user, 'settings', $action);

        $level = $perm->level($user, 'settings', $action);
        if ($level === 'all' && in_array($user->scope, ['platform', 'account'], true)) {
            $out['account'] = ['label' => 'The whole chain (every property inherits this)', 'region' => null, 'property' => null];
        }
        foreach ($props as $p) {
            if (in_array((string) $p->id, $allowedIds, true)) {
                $out[(string) $p->id] = ['label' => 'Property: ' . $p->name . ($p->city ? ' - ' . $p->city : ''), 'region' => $p->region_id ? (string) $p->region_id : null, 'property' => (string) $p->id];
            }
        }
        return $out;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $perm = app(PermissionService::class);
        $ctx = app(TenantContext::class);
        $accountId = $perm->accountOf($user);
        abort_if($accountId === null, 403, 'Settings belong to a hotel or chain. Open a hotel workspace first.');

        $canEdit = $perm->can($user, 'settings', 'edit');
        $choices = $this->choices($canEdit);
        if (!$choices && $canEdit) {
            $canEdit = false;
            $choices = $this->choices(false);
        }
        abort_if(!$choices, 403, 'No property is assigned to you.');

        $scopeValue = (string) $request->query('scope', '');
        if (!isset($choices[$scopeValue])) {
            $pid = $ctx->propertyId();
            $scopeValue = ($pid !== null && isset($choices[$pid]) && !isset($choices['account'])) ? $pid : (string) array_key_first($choices);
        }
        $c = $choices[$scopeValue];
        $isAccount = $scopeValue === 'account';

        $features = app(FeatureService::class)->effective($accountId, $c['region'], $c['property']);
        $options = app(OptionService::class)->effective($accountId, $c['region'], $c['property']);
        $info = app(FeatureService::class)->accountInfo($accountId);
        $mayLock = $canEdit && $isAccount && $perm->can($user, 'settings', 'approve') && in_array($user->scope, ['platform', 'account'], true);

        $grouped = [];
        foreach (SettingOptions::all() as $name => $o) {
            $grouped[$o['group']][$name] = $o;
        }

        return view('settings.index', [
            'choices' => $choices,
            'scopeValue' => $scopeValue,
            'isAccount' => $isAccount,
            'canEdit' => $canEdit,
            'mayLock' => $mayLock,
            'tree' => Modules::tree(),
            'state' => $features['modules'],
            'preset' => $features['preset'],
            'presets' => Presets::LABELS,
            'groups' => $grouped,
            'options' => $options,
            'info' => $info,
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name', 'native_name']),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(Request $request, AuditService $audit)
    {
        $user = Auth::user();
        $perm = app(PermissionService::class);
        $accountId = $perm->accountOf($user);
        abort_if($accountId === null, 403);

        $choices = $this->choices(true);
        $scopeValue = (string) $request->input('scope', '');
        abort_unless(isset($choices[$scopeValue]), 403, 'You may not change the settings of that place.');

        $c = $choices[$scopeValue];
        $scope = $scopeValue === 'account' ? 'account' : 'property';
        $ids = ['account' => $accountId, 'region' => $c['region'], 'property' => $c['property']];
        $mayLock = $scope === 'account' && $perm->can($user, 'settings', 'approve') && in_array($user->scope, ['platform', 'account'], true);

        $features = app(FeatureService::class);
        $options = app(OptionService::class);
        $action = (string) $request->input('action', 'save');
        $log = ['scope' => $scope];
        $message = 'Settings were saved.';
        $skipped = [];

        try {
            if ($action === 'default' || $action === 'preset') {
                $preset = $action === 'preset' ? (string) $request->input('preset', '') : $features->effective($accountId, $c['region'], $scope === 'property' ? $c['property'] : null)['preset'];
                if (!Presets::exists($preset)) {
                    return back()->withErrors(['preset' => 'Choose one of the hotel types.'])->withInput();
                }
                $r = $features->applyPreset($scope, $ids, $preset, $mayLock);
                $skipped = $r['skipped'];
                $log += ['preset' => $preset, 'modules_changed' => $r['changed']];
                $message = 'The feature tree now follows "' . Presets::LABELS[$preset] . '".';
            } else {
                $f = $features->save($scope, $ids, (array) $request->input('f', []), (array) $request->input('lock', []), $mayLock);
                $o = $options->save($scope, $ids, (array) $request->input('o', []), (array) $request->input('olock', []), $mayLock);
                $skipped = $f['skipped'];
                $log += ['modules_changed' => $f['changed'], 'options_changed' => $o['changed']];
                if ($o['invalid']) {
                    $message .= ' These options were not valid and were left as they were: ' . implode(', ', array_map(fn ($n) => SettingOptions::all()[$n]['label'], $o['invalid'])) . '.';
                }
                if ($o['skipped']) {
                    $skipped = array_merge($skipped, array_map(fn ($n) => 'option ' . $n, $o['skipped']));
                }
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['settings' => $e->getMessage()]);
        }

        FeatureService::flush();
        OptionService::flush();
        if ($log['scope'] && (!empty($log['modules_changed']) || !empty($log['options_changed']) || isset($log['preset']))) {
            $audit->log('settings.updated', null, $log, $accountId, $c['property']);
        }

        $redirect = redirect()->route('settings.index', ['scope' => $scopeValue])->with('ok', $message);
        if ($skipped) {
            $redirect->with('warn', 'Some items are locked by head office and were not changed.');
        }
        return $redirect;
    }
}
