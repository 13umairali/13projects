<?php
// Dahiinn P1.S1 ID-0049 LOCKED R1

namespace App\Http\Controllers\Platform;

use App\Models\HotelAccount;
use App\Models\Plan;
use App\Services\AuditService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Subscription plans: completely editable by the Platform Owner (name, price, limits, trial, highlights). */
class PlanController extends PlatformController
{
    private function rules(?string $ignoreId): array
    {
        $code = Rule::unique('plans', 'code');
        if ($ignoreId) {
            $code = $code->ignore($ignoreId);
        }

        return [
            'code' => ['required', 'alpha_dash', 'max:40', $code],
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
            'currency_code' => ['required', 'alpha', 'size:3'],
            'billing_period' => ['required', Rule::in(['monthly', 'yearly'])],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'max_properties' => ['nullable', 'integer', 'min:0'],
            'max_rooms' => ['nullable', 'integer', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:0'],
            'max_channels' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'highlights' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function fields(Request $request, array $d): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($d['highlights'] ?? '')))));
        $currency = strtoupper($d['currency_code']);

        return [
            'code' => strtolower($d['code']),
            'name' => $d['name'],
            'description' => $d['description'] ?? null,
            'price_minor' => Money::toMinor($d['price'], $currency),
            'currency_code' => $currency,
            'billing_period' => $d['billing_period'],
            'trial_days' => $d['trial_days'] ?? null,
            'max_properties' => $d['max_properties'] ?? null,
            'max_rooms' => $d['max_rooms'] ?? null,
            'max_users' => $d['max_users'] ?? null,
            'max_channels' => $d['max_channels'] ?? null,
            'sort_order' => (int) ($d['sort_order'] ?? 0),
            'features' => ['highlights' => $lines],
            'is_active' => $request->boolean('is_active'),
            'is_public' => $request->boolean('is_public'),
            'is_default_value' => false,   // once the owner saves a plan it is no longer a placeholder
        ];
    }

    public function index()
    {
        return view('platform.plans.index', ['plans' => Plan::query()->orderBy('sort_order')->get()]);
    }

    public function create()
    {
        return view('platform.plans.form', ['plan' => null]);
    }

    public function store(Request $request, AuditService $audit)
    {
        $d = $request->validate($this->rules(null));
        $plan = Plan::create($this->fields($request, $d));
        $audit->log('plan.added', $plan, ['code' => $plan->code]);
        return redirect()->route('platform.plans.index')->with('ok', 'Plan "' . $plan->name . '" was added.');
    }

    public function edit(string $id)
    {
        return view('platform.plans.form', ['plan' => Plan::query()->findOrFail($id)]);
    }

    public function update(Request $request, string $id, AuditService $audit)
    {
        $d = $request->validate($this->rules($id));
        $plan = Plan::query()->findOrFail($id);
        $plan->update($this->fields($request, $d));
        $audit->log('plan.updated', $plan, ['changed' => array_keys($plan->getChanges())]);
        return redirect()->route('platform.plans.index')->with('ok', 'Plan "' . $plan->name . '" was saved. The front page shows the new values at once.');
    }

    public function destroy(string $id, AuditService $audit)
    {
        $plan = Plan::query()->findOrFail($id);

        $inUse = $this->unrestricted(fn () => HotelAccount::query()->where('plan_id', $id)->exists());
        if ($inUse) {
            return back()->withErrors(['action' => 'Hotels still use this plan. Move them to another plan first, or untick "Active" to hide it.']);
        }

        $plan->delete();
        $audit->log('plan.removed', $plan, ['code' => $plan->code]);
        return back()->with('ok', 'Plan "' . $plan->name . '" was removed.');
    }
}
