<?php
// Dahiinn P1.S1 ID-0052 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Services\AuditService;
use App\Services\SettingsResolver;
use Illuminate\Http\Request;

/**
 * Platform settings: the numbers and texts that rules read. Nothing here is hard-coded in the rules themselves.
 * Every value starts as "default, owner to confirm" until the owner saves it.
 */
class SettingsController extends PlatformController
{
    private const FIELDS = [
        'trial_days' => ['key' => 'trial.days', 'label' => 'Free trial length (days, counted from the registration date)', 'type' => 'int', 'rule' => ['required', 'integer', 'min:0', 'max:3650']],
        'referral_percent' => ['key' => 'referral.percent', 'label' => 'Referral reward (% of the referred hotel\'s paid subscription payments, paid to the referrer)', 'type' => 'num', 'rule' => ['required', 'numeric', 'min:0', 'max:100']],
        'network_earning_percent' => ['key' => 'network.earning_percent', 'label' => 'Network Admin earning (% on his network\'s hotels)', 'type' => 'num', 'rule' => ['required', 'numeric', 'min:0', 'max:100']],
        'discount_domain' => ['key' => 'registration.discount_domain', 'label' => 'E-mail domain that gets the registration discount (DahiMail)', 'type' => 'text', 'rule' => ['nullable', 'string', 'max:100']],
        'discount_percent' => ['key' => 'registration.discount_percent', 'label' => 'Registration discount for that domain (%)', 'type' => 'int', 'rule' => ['required', 'integer', 'min:0', 'max:100']],
        'grace_days' => ['key' => 'subscription.grace_days', 'label' => 'Grace period after a subscription expires (days)', 'type' => 'int', 'rule' => ['required', 'integer', 'min:0', 'max:365']],
        'url_pattern' => ['key' => 'hotel.url_pattern', 'label' => 'Hotel web address pattern ({slug} = the hotel name)', 'type' => 'text', 'rule' => ['required', 'string', 'max:120']],
        'local_url_pattern' => ['key' => 'hotel.local_url_pattern', 'label' => 'Hotel address on a laptop, before a real domain exists', 'type' => 'text', 'rule' => ['required', 'string', 'max:120']],
    ];

    public function edit(SettingsResolver $settings)
    {
        $rows = [];
        foreach (self::FIELDS as $name => $f) {
            $r = $settings->resolve($f['key']);
            $rows[] = ['name' => $name, 'label' => $f['label'], 'value' => $r['value'], 'source' => $r['source']];
        }

        $features = $settings->get('site.key_features', null);
        $lines = [];
        if (is_array($features)) {
            foreach ($features as $f) {
                $lines[] = trim(($f['title'] ?? '') . ' | ' . ($f['text'] ?? ''));
            }
        }

        return view('platform.settings.index', ['rows' => $rows, 'featureText' => implode("\n", $lines)]);
    }

    public function update(Request $request, SettingsResolver $settings, AuditService $audit)
    {
        $rules = ['key_features' => ['nullable', 'string', 'max:4000']];
        foreach (self::FIELDS as $name => $f) {
            $rules[$name] = $f['rule'];
        }
        $d = $request->validate($rules);

        $changed = [];
        foreach (self::FIELDS as $name => $f) {
            $value = $d[$name] ?? null;
            if ($f['type'] === 'int') {
                $value = (int) $value;
            } elseif ($f['type'] === 'num') {
                $value = (float) $value;
            } else {
                $value = trim((string) $value);
            }
            $settings->set('platform', [], $f['key'], $value, false, 'set by the platform owner');
            $changed[] = $f['key'];
        }

        $features = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($d['key_features'] ?? '')) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $features[] = ['title' => $parts[0], 'text' => $parts[1] ?? ''];
        }
        $settings->set('platform', [], 'site.key_features', $features, false, 'set by the platform owner');
        $changed[] = 'site.key_features';

        $audit->log('settings.updated', null, ['keys' => $changed]);

        return back()->with('ok', 'Platform settings were saved.');
    }
}
