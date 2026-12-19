<?php
// Dahiinn P1.S1 ID-0077 LOCKED R1

namespace App\Services;

use App\Models\Plan;
use App\Support\SeedData;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

/**
 * Loads languages, countries, time zones and the four plans. Safe to run again:
 * rows that exist are never changed (owner edits to plans survive a re-run).
 */
class ReferenceSeeder
{
    /** @return array<string,int> how many NEW rows were added per table */
    public function run(): array
    {
        $now = now()->utc()->format('Y-m-d H:i:s');
        $added = ['languages' => 0, 'countries' => 0, 'timezones' => 0, 'plans' => 0];

        foreach (SeedData::languages() as $i => [$code, $name, $native, $dir]) {
            $added['languages'] += DB::table('languages')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'native_name' => $native, 'direction' => $dir,
                'is_enabled' => true, 'needs_review' => true, 'sort_order' => $i + 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (SeedData::countries() as $c) {
            $added['countries'] += DB::table('countries')->insertOrIgnore([
                'code' => $c['code'],
                'name' => $c['name'],
                'currency_code' => $c['currency_code'],
                'default_timezone' => $c['default_timezone'],
                'timezones' => json_encode($c['timezones']),
                'languages' => json_encode($c['languages']),
                'phone_prefix' => $c['phone_prefix'],
                'date_format' => $c['date_format'],
                'week_start' => $c['week_start'],
                'tax_defaults' => json_encode($c['tax_defaults']),
                'emergency_numbers' => json_encode($c['emergency_numbers']),
                'payment_defaults' => json_encode($c['payment_defaults']),
                'einvoice_status' => $c['einvoice_status'],
                'einvoice_note' => $c['einvoice_note'],
                'verify_required' => true,
                'last_reviewed_on' => null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $rows = [];
        foreach (DateTimeZone::listIdentifiers() as $name) {
            $region = strpos($name, '/') !== false ? substr($name, 0, strpos($name, '/')) : 'Other';
            $rows[] = ['name' => $name, 'region' => $region, 'label' => str_replace('_', ' ', $name)];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            $added['timezones'] += DB::table('timezones')->insertOrIgnore($chunk);
        }

        foreach (SeedData::plans() as $p) {
            if (Plan::withTrashed()->where('code', $p['code'])->exists()) {
                continue;
            }
            Plan::create([
                'code' => $p['code'],
                'name' => $p['name'],
                'description' => $p['description'],
                'price_minor' => $p['price_minor'],
                'currency_code' => 'USD',
                'billing_period' => 'monthly',
                'trial_days' => null,
                'max_properties' => $p['max_properties'],
                'max_rooms' => $p['max_rooms'],
                'max_users' => $p['max_users'],
                'max_channels' => $p['max_channels'],
                'features' => ['highlights' => $p['highlights']],
                'sort_order' => $p['sort_order'],
                'is_active' => true,
                'is_public' => true,
                'is_default_value' => true,
            ]);
            $added['plans']++;
        }

        return $added;
    }
}
