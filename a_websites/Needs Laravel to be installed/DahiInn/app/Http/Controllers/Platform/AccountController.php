<?php
// Dahiinn P1.S1 ID-0048 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\HotelAccount;
use App\Models\Language;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EventService;
use App\Services\PlanLimitService;
use App\Services\SettingsResolver;
use App\Services\StatusService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Hotel accounts (independent hotels and chains): list, create, edit, status actions, remove, restore, open workspace. */
class AccountController extends PlatformController
{
    public const PRESETS = [
        'small' => 'Small hotel',
        'mid_level' => 'Mid-level full-service hotel',
        'resort' => 'Resort',
        'luxury' => 'Luxury / five-star',
        'chain' => 'Hotel chain / group',
    ];

    private function rules(?string $ignoreId): array
    {
        $name = Rule::unique('hotel_accounts', 'name');
        $email = Rule::unique('hotel_accounts', 'email');
        if ($ignoreId) {
            $name = $name->ignore($ignoreId);
            $email = $email->ignore($ignoreId);
        }

        return [
            'name' => ['required', 'string', 'min:2', 'max:120', $name],
            'email' => ['required', 'email', 'max:190', $email],
            'phone' => ['required', 'string', 'max:40'],
            'owner_name' => ['nullable', 'string', 'max:120'],
            'account_type' => ['required', Rule::in(['independent', 'chain'])],
            'plan_id' => ['required', 'exists:plans,id'],
            'country_code' => ['required', 'exists:countries,code'],
            'reporting_currency' => ['required', 'alpha', 'size:3'],
            'default_timezone' => ['required', 'timezone'],
            'default_language' => ['required', 'exists:languages,code'],
            'hotel_type_preset' => ['required', Rule::in(array_keys(self::PRESETS))],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'licence_number' => ['nullable', 'string', 'max:60'],
        ];
    }

    private function formData(): array
    {
        return [
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'countries' => Country::query()->orderBy('name')->get(['code', 'name', 'currency_code', 'default_timezone']),
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name']),
            'timezones' => \DateTimeZone::listIdentifiers(),
            'presets' => self::PRESETS,
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'hotel';
        $slug = $base;
        $i = 2;
        while (DB::table('hotel_accounts')->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function uniqueUserCode(string $wanted): string
    {
        $code = $wanted;
        $i = 2;
        while (DB::table('users')->where('user_code', $code)->exists()) {
            $code = $wanted . $i++;
        }
        return $code;
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $type = (string) $request->query('type', '');
        $trashed = $request->boolean('trashed');

        $accounts = $this->unrestricted(function () use ($q, $status, $type, $trashed) {
            $query = HotelAccount::query()->with('plan:id,name')->withCount('properties');
            if ($trashed) {
                $query->onlyTrashed();
            }
            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', '%' . $q . '%')
                        ->orWhere('email', 'like', '%' . $q . '%')
                        ->orWhere('phone', 'like', '%' . $q . '%');
                });
            }
            if (in_array($status, StatusService::STATUSES, true)) {
                $query->where('status', $status);
            }
            if (in_array($type, ['independent', 'chain'], true)) {
                $query->where('account_type', $type);
            }
            return $query->orderBy('name')->paginate(20)->withQueryString();
        });

        return view('platform.accounts.index', [
            'accounts' => $accounts,
            'q' => $q,
            'status' => $status,
            'type' => $type,
            'trashed' => $trashed,
            'statuses' => StatusService::STATUSES,
        ]);
    }

    public function create()
    {
        return view('platform.accounts.form', $this->formData() + ['account' => null]);
    }

    public function store(Request $request, SettingsResolver $settings, AuditService $audit, EventService $events)
    {
        $d = $request->validate($this->rules(null) + [
            'first_property_name' => ['nullable', 'string', 'max:120'],
            'first_property_city' => ['required', 'string', 'max:80'],
            'first_property_address' => ['required', 'string', 'max:160'],
            'declared_rooms' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        [$account, $property, $owner, $password] = $this->unrestricted(function () use ($d, $settings, $audit, $events) {
            return DB::transaction(function () use ($d, $settings, $audit, $events) {
                $email = mb_strtolower(trim($d['email']));
                $slug = $this->uniqueSlug($d['name']);
                $days = (int) $settings->get('trial.days', 180);
                $trialStart = now()->utc();
                $trialEnd = now()->utc()->addDays($days);
                $plan = Plan::query()->find($d['plan_id']);

                $account = HotelAccount::create([
                    'plan_id' => $d['plan_id'],
                    'name' => trim($d['name']),
                    'slug' => $slug,
                    'account_type' => $d['account_type'],
                    'status' => 'active',
                    'email' => $email,
                    'phone' => $d['phone'],
                    'owner_name' => $d['owner_name'] ?? null,
                    'tax_number' => $d['tax_number'] ?? null,
                    'licence_number' => $d['licence_number'] ?? null,
                    'verification_status' => 'verified',
                    'verified_at' => $trialStart,
                    'country_code' => $d['country_code'],
                    'reporting_currency' => strtoupper($d['reporting_currency']),
                    'default_timezone' => $d['default_timezone'],
                    'default_language' => $d['default_language'],
                    'hotel_type_preset' => $d['hotel_type_preset'],
                    'trial_starts_at' => $trialStart,
                    'trial_ends_at' => $trialEnd,
                    'registered_via' => 'platform_console',
                ]);

                $propName = trim((string) ($d['first_property_name'] ?? '')) ?: $account->name;
                $mono = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]/', '', $propName), 0, 2)) ?: 'H';

                $property = Property::create([
                    'hotel_account_id' => $account->id,
                    'code' => 'P01',
                    'name' => $propName,
                    'status' => 'active',
                    'country_code' => $d['country_code'],
                    'city' => $d['first_property_city'],
                    'address_line1' => $d['first_property_address'],
                    'phone' => $d['phone'],
                    'email' => $email,
                    'currency_code' => strtoupper($d['reporting_currency']),
                    'timezone' => $d['default_timezone'],
                    'language' => $d['default_language'],
                    'tax_country' => $d['country_code'],
                    'declared_rooms' => (int) ($d['declared_rooms'] ?? 0),
                    'monogram' => $mono,
                    'activated_at' => $trialStart,
                ]);

                Subscription::create([
                    'hotel_account_id' => $account->id,
                    'plan_id' => $d['plan_id'],
                    'status' => 'trial',
                    'trial_starts_at' => $trialStart,
                    'trial_ends_at' => $trialEnd,
                    'billing_period' => $plan ? $plan->billing_period : 'monthly',
                    'price_minor' => $plan ? (int) $plan->price_minor : 0,
                    'currency_code' => $plan ? $plan->currency_code : 'USD',
                ]);

                $password = Str::password(12, symbols: false);
                $emailTaken = DB::table('users')->where('email', $email)->exists();
                $owner = User::create([
                    'hotel_account_id' => $account->id,
                    'home_property_id' => $property->id,
                    'user_code' => $this->uniqueUserCode('owner.' . $slug),
                    'name' => ($d['owner_name'] ?? null) ?: ($account->name . ' owner'),
                    'email' => $emailTaken ? null : $email,
                    'phone' => null,
                    'password' => $password,
                    'role_key' => 'chain_owner',
                    'rank' => 70,
                    'scope' => 'account',
                    'status' => 'active',
                    'must_change_password' => true,
                    'locale' => $d['default_language'],
                    'timezone' => $d['default_timezone'],
                ]);

                $audit->log('hotel.registered', $account, ['via' => 'platform console', 'trial_days' => (string) $days], (string) $account->id, null);
                $audit->log('property.added', $property, ['name' => $property->name], (string) $account->id, (string) $property->id);
                $events->record('hotel.registered', ['id' => (string) $account->id, 'name' => $account->name], (string) $account->id, null);
                $events->record('property.added', ['id' => (string) $property->id, 'name' => $property->name], (string) $account->id, (string) $property->id);

                return [$account, $property, $owner, $password];
            });
        });

        // Shown once, straight from this request (not stored in the session).
        return view('platform.accounts.created', compact('account', 'property', 'owner', 'password'));
    }

    public function show(string $id)
    {
        $data = $this->unrestricted(function () use ($id) {
            $account = HotelAccount::withTrashed()->with('plan')->findOrFail($id);
            $svc = app(PlanLimitService::class);

            return [
                'account' => $account,
                'properties' => Property::withTrashed()->where('hotel_account_id', $id)->orderBy('name')->get(),
                'subscription' => Subscription::query()->where('hotel_account_id', $id)->latest()->first(),
                'usage' => $svc->usage($id),
                'limits' => $svc->limits($id),
                'users' => DB::table('users')->where('hotel_account_id', $id)->whereNull('deleted_at')->orderByDesc('rank')->orderBy('name')->limit(15)->get(['user_code', 'name', 'role_key', 'status']),
                'activity' => AuditLog::query()->where('hotel_account_id', $id)->latest('created_at')->limit(10)->get(),
                'statuses' => StatusService::STATUSES,
            ];
        });

        return view('platform.accounts.show', $data);
    }

    public function edit(string $id)
    {
        $account = $this->unrestricted(fn () => HotelAccount::withTrashed()->findOrFail($id));
        return view('platform.accounts.form', $this->formData() + ['account' => $account]);
    }

    public function update(Request $request, string $id, AuditService $audit)
    {
        $d = $request->validate($this->rules($id));

        $account = $this->unrestricted(function () use ($id, $d, $audit) {
            $account = HotelAccount::withTrashed()->findOrFail($id);
            $account->update([
                'plan_id' => $d['plan_id'],
                'name' => trim($d['name']),
                'account_type' => $d['account_type'],
                'email' => mb_strtolower(trim($d['email'])),
                'phone' => $d['phone'],
                'owner_name' => $d['owner_name'] ?? null,
                'tax_number' => $d['tax_number'] ?? null,
                'licence_number' => $d['licence_number'] ?? null,
                'country_code' => $d['country_code'],
                'reporting_currency' => strtoupper($d['reporting_currency']),
                'default_timezone' => $d['default_timezone'],
                'default_language' => $d['default_language'],
                'hotel_type_preset' => $d['hotel_type_preset'],
            ]);

            $plan = Plan::query()->find($d['plan_id']);
            $sub = Subscription::query()->where('hotel_account_id', $id)->latest()->first();
            if ($sub && $plan && (string) $sub->plan_id !== (string) $plan->id) {
                $sub->update([
                    'plan_id' => $plan->id,
                    'billing_period' => $plan->billing_period,
                    'price_minor' => (int) $plan->price_minor,
                    'currency_code' => $plan->currency_code,
                ]);
            }

            $audit->log('hotel.updated', $account, ['changed' => array_keys($account->getChanges())], (string) $account->id, null);
            return $account;
        });

        return redirect()->route('platform.accounts.show', $account->id)->with('ok', 'The hotel account was saved.');
    }

    public function status(Request $request, string $id, StatusService $status)
    {
        $d = $request->validate([
            'status' => ['required', Rule::in(StatusService::STATUSES)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $account = $this->unrestricted(function () use ($id, $d, $status) {
                $account = HotelAccount::withTrashed()->findOrFail($id);
                $status->change($account, $d['status'], $d['reason'] ?? null, Auth::user());
                return $account;
            });
        } catch (AuthorizationException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }

        return back()->with('ok', '"' . $account->name . '" is now ' . $d['status'] . '.');
    }

    /** Remove and restore of a hotel account: Platform Owner (Original) only. */
    public function destroy(string $id, StatusService $status)
    {
        abort_unless(Auth::user()->isOriginalOwner(), 403, 'Only the Platform Owner (Original) can remove a hotel account.');

        $account = $this->unrestricted(function () use ($id, $status) {
            $account = HotelAccount::findOrFail($id);
            $status->remove($account, Auth::user());
            return $account;
        });

        return redirect()->route('platform.accounts.index')->with('ok', '"' . $account->name . '" was removed. It can be restored from the removed list.');
    }

    public function restore(string $id, StatusService $status)
    {
        abort_unless(Auth::user()->isOriginalOwner(), 403, 'Only the Platform Owner (Original) can restore a hotel account.');

        $account = $this->unrestricted(function () use ($id, $status) {
            $account = HotelAccount::onlyTrashed()->findOrFail($id);
            $status->restore($account, Auth::user());
            return $account;
        });

        return back()->with('ok', '"' . $account->name . '" was restored.');
    }

    /** Opens one hotel account as a workspace: from now on the owner sees only that account, like its own users. */
    public function workspace(Request $request, string $id, AuditService $audit)
    {
        $account = $this->unrestricted(fn () => HotelAccount::findOrFail($id));

        $request->session()->put('dahiinn.workspace', (string) $account->id);
        $request->session()->put('dahiinn.property', 'all');
        $audit->log('workspace.opened', $account, [], (string) $account->id, null);

        return redirect()->route('home')->with('ok', 'Workspace of "' . $account->name . '" is open. Use "Close workspace" to return to the console.');
    }

    public function closeWorkspace(Request $request)
    {
        $request->session()->forget(['dahiinn.workspace', 'dahiinn.property']);
        return redirect()->route('platform.dashboard')->with('ok', 'Workspace closed.');
    }
}
