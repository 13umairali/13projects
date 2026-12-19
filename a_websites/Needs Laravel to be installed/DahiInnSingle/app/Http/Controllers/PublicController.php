<?php
// Dahiinn P1.S1 ID-0041 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\SettingsResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Public front page (plans come from the database and are editable by the Platform Owner) and the
 * registration availability check. Creating the account from this page arrives in sub-phase 6.1.
 */
class PublicController extends Controller
{
    /** Shown until the owner edits "Key features" in the platform settings. They describe the planned product. */
    public static function defaultFeatures(): array
    {
        return [
            ['title' => 'Reservations and booking engine', 'text' => 'Take bookings from your own website and your front desk, with real availability and clear prices.'],
            ['title' => 'Front desk and night audit', 'text' => 'Arrivals, departures, room moves, folios and a day-end routine that cannot be run twice.'],
            ['title' => 'Housekeeping and laundry', 'text' => 'A live room status board, tasks, inspections and linen stock.'],
            ['title' => 'Restaurant, kitchen and room service', 'text' => 'POS, kitchen display, recipes and costing, with room charges posted to the guest folio.'],
            ['title' => 'Accounting and tax', 'text' => 'Double-entry books, automatic postings, trial balance, profit and loss, balance sheet and cash flow.'],
            ['title' => 'Purchasing, stores and suppliers', 'text' => 'Requests, approvals, orders, goods receipt and stock across stores and properties.'],
            ['title' => 'People and payroll', 'text' => 'Recruitment, contracts, rosters, attendance, leave and payroll.'],
            ['title' => 'Chains, groups and many cities', 'text' => 'One account for many properties: switch between them or see them all combined.'],
            ['title' => '30 languages, every time zone', 'text' => 'Staff and guests use their own language, including right-to-left scripts.'],
            ['title' => 'Keeps working offline', 'text' => 'Check-in, POS and billing continue when the internet drops, then sync.'],
        ];
    }

    public function home(SettingsResolver $settings)
    {
        $plans = Plan::query()->where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get();

        $features = $settings->get('site.key_features', null);
        if (!is_array($features) || $features === []) {
            $features = self::defaultFeatures();
        }

        return view('public.home', [
            'plans' => $plans,
            'features' => $features,
            'trialDays' => (int) $settings->get('trial.days', 180),
        ]);
    }

    public function registerForm(Request $request, SettingsResolver $settings)
    {
        return view('public.register', $this->registerContext($settings) + ['result' => null, 'plan' => (string) $request->query('plan', '')]);
    }

    public function registerCheck(Request $request, SettingsResolver $settings)
    {
        $data = $request->validate([
            'hotel_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'min:6', 'max:40'],
        ]);

        $name = trim((string) preg_replace('/\s+/', ' ', $data['hotel_name']));
        $slug = Str::slug($name);
        $email = mb_strtolower(trim($data['email']));
        $problems = [];

        if ($slug === '') {
            $problems['hotel_name'] = 'Please use letters or numbers in the hotel name.';
        } else {
            // Plain DB queries: nobody is signed in here, so the tenant scopes would hide every row.
            if (DB::table('hotel_accounts')->where('name', $name)->exists()) {
                $problems['hotel_name'] = 'This hotel name is already registered. Please choose another name.';
            } elseif (DB::table('hotel_accounts')->where('slug', $slug)->exists()) {
                $problems['hotel_name'] = 'A hotel with a very similar name already uses this web address. Please change the name slightly.';
            }
        }
        if (DB::table('hotel_accounts')->where('email', $email)->exists() || DB::table('users')->where('email', $email)->exists()) {
            $problems['email'] = 'This e-mail is already registered. Please use another e-mail.';
        }

        if ($problems !== []) {
            return back()->withInput()->withErrors($problems);
        }

        $ctx = $this->registerContext($settings);
        $domain = strtolower((string) $ctx['discountDomain']);
        $mailDomain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));
        $discount = ($domain !== '' && $mailDomain === $domain) ? (int) $ctx['discountPercent'] : 0;

        $pattern = (string) $settings->get('hotel.url_pattern', '{slug}.dahiinn.com');
        $local = (string) $settings->get('hotel.local_url_pattern', '/h/{slug}');

        return view('public.register', $ctx + [
            'plan' => (string) $request->input('plan', ''),
            'result' => [
                'name' => $name,
                'slug' => $slug,
                'url' => str_replace('{slug}', $slug, $pattern),
                'local_url' => str_replace('{slug}', $slug, $local),
                'email' => $email,
                'phone' => trim($data['phone']),
                'discount' => $discount,
            ],
        ]);
    }

    private function registerContext(SettingsResolver $settings): array
    {
        return [
            'trialDays' => (int) $settings->get('trial.days', 180),
            'discountDomain' => (string) $settings->get('registration.discount_domain', 'dahimail.com'),
            'discountPercent' => (int) $settings->get('registration.discount_percent', 10),
            'urlPattern' => (string) $settings->get('hotel.url_pattern', '{slug}.dahiinn.com'),
        ];
    }
}
