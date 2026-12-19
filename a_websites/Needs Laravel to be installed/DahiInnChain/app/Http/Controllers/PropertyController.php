<?php
// Dahiinn P1.S2 ID-0028 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Language;
use App\Models\Property;
use App\Models\Region;
use App\Services\AuditService;
use App\Services\EventService;
use App\Services\PermissionService;
use App\Services\PlanLimitService;
use App\Services\StatusService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Chain and Properties: add, edit, activate, deactivate, suspend, block, remove and restore a property. Guarded by the permissions (screen "properties"). */
class PropertyController extends Controller
{
    /**
     * Permission check for the Chain & Properties screen: the person needs the action "properties.<action>", inside the
     * property reach of that permission. Adding a property needs the widest reach (a new property belongs to the whole chain).
     * A platform owner needs a hotel workspace first.
     */
    private function authorizeManage(string $action = 'view', ?string $propertyId = null): TenantContext
    {
        $user = Auth::user();
        $ctx = app(TenantContext::class);
        abort_unless($user, 403);
        abort_if($ctx->accountId() === null, 403, 'Open a hotel workspace first.');

        $perm = app(PermissionService::class);
        $level = $perm->level($user, 'properties', $action);
        abort_if($level === 'none', 403, 'You do not have permission for this.');
        if ($action === 'add') {
            abort_unless($level === 'all', 403, 'Adding a property needs permission for all properties of the chain.');
        }
        if ($propertyId !== null) {
            abort_unless($perm->allowsProperty($user, 'properties', $action, $propertyId), 403, 'This property is outside your permission.');
        }
        return $ctx;
    }

    /** What the screen may show as buttons. The server checks again on every request. */
    private function abilities(): array
    {
        $perm = app(PermissionService::class);
        $user = Auth::user();
        return [
            'add' => $perm->level($user, 'properties', 'add') === 'all',
            'edit' => $perm->level($user, 'properties', 'edit') !== 'none',
            'approve' => $perm->level($user, 'properties', 'approve') !== 'none',
            'delete' => $perm->level($user, 'properties', 'delete') !== 'none',
        ];
    }

    private function rules(string $accountId, ?string $ignoreId): array
    {
        return [
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('properties', 'code')->where('hotel_account_id', $accountId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:80'],
            'country_code' => ['required', 'exists:countries,code'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address_line1' => ['required', 'string', 'max:160'],
            'address_line2' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'currency_code' => ['required', 'alpha', 'size:3'],
            'timezone' => ['required', 'timezone'],
            'language' => ['required', 'exists:languages,code'],
            'tax_country' => ['nullable', 'exists:countries,code'],
            'star_rating' => ['nullable', 'integer', 'between:1,5'],
            'declared_rooms' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'monogram' => ['nullable', 'string', 'max:4'],
        ];
    }

    private function formData(): array
    {
        return [
            'countries' => Country::query()->orderBy('name')->get(['code', 'name', 'currency_code', 'default_timezone']),
            'languages' => Language::query()->where('is_enabled', true)->orderBy('sort_order')->get(['code', 'name']),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ];
    }

    private function regionId(string $accountId, ?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $code = Str::limit(Str::slug($name), 30, '');
        $region = Region::query()->firstOrCreate(
            ['hotel_account_id' => $accountId, 'code' => $code],
            ['name' => $name]
        );
        return (string) $region->id;
    }

    /**
     * Finds one property of this account for a management screen. Done here, not by route-model binding:
     * binding runs before the tenant context exists (it would find nothing), and the property switcher must
     * not hide the other properties of the chain from the Chain & Properties screen.
     */
    private function managed(string $id): Property
    {
        $ctx = app(TenantContext::class);
        return $ctx->runCombined(fn () => Property::query()->findOrFail($id));
    }

    public function index()
    {
        $ctx = $this->authorizeManage('view');
        $perm = app(PermissionService::class);
        $visible = $perm->propertyIds(Auth::user(), 'properties', 'view');

        $properties = $ctx->runCombined(fn () => Property::query()->with('region')->whereIn('id', $visible)->orderBy('name')->get());
        $removed = $perm->level(Auth::user(), 'properties', 'delete') === 'all'
            ? Property::withoutGlobalScopes()->onlyTrashed()->where('hotel_account_id', $ctx->accountId())->orderBy('name')->get()
            : collect();

        $svc = app(PlanLimitService::class);
        $usage = $svc->usage((string) $ctx->accountId());
        $limits = $svc->limits((string) $ctx->accountId());

        return view('properties.index', [
            'properties' => $properties,
            'removed' => $removed,
            'usage' => $usage,
            'limits' => $limits,
            'statuses' => StatusService::STATUSES,
            'can' => $this->abilities(),
        ]);
    }

    public function create()
    {
        $this->authorizeManage('add');
        return view('properties.form', $this->formData() + ['property' => null, 'regionName' => '']);
    }

    public function store(Request $request, PlanLimitService $limits, AuditService $audit, EventService $events)
    {
        $ctx = $this->authorizeManage('add');
        $accountId = (string) $ctx->accountId();
        $d = $request->validate($this->rules($accountId, null));

        try {
            $limits->assertCanAddProperty($accountId);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['plan' => $e->getMessage()]);
        }

        $property = Property::create([
            'hotel_account_id' => $accountId,
            'region_id' => $this->regionId($accountId, $d['region'] ?? null),
            'code' => strtoupper($d['code']),
            'name' => $d['name'],
            'status' => 'active',
            'country_code' => $d['country_code'],
            'city' => $d['city'],
            'state' => $d['state'] ?? null,
            'postal_code' => $d['postal_code'] ?? null,
            'address_line1' => $d['address_line1'],
            'address_line2' => $d['address_line2'] ?? null,
            'phone' => $d['phone'] ?? null,
            'email' => $d['email'] ?? null,
            'currency_code' => strtoupper($d['currency_code']),
            'timezone' => $d['timezone'],
            'language' => $d['language'],
            'tax_country' => $d['tax_country'] ?? $d['country_code'],
            'star_rating' => $d['star_rating'] ?? null,
            'declared_rooms' => (int) ($d['declared_rooms'] ?? 0),
            'monogram' => ($d['monogram'] ?? null) ?: null,
            'activated_at' => now()->utc(),
        ]);

        $audit->log('property.added', $property, ['name' => $property->name], $accountId, (string) $property->id);
        $events->record('property.added', ['id' => (string) $property->id, 'name' => $property->name], $accountId, (string) $property->id);

        return redirect()->route('properties.index')->with('ok', 'Property "' . $property->name . '" was added. It appears in the property switcher from your next click.');
    }

    public function edit(string $property)
    {
        $ctx = $this->authorizeManage('edit', $property);
        $property = $this->managed($property);

        // Outlets, departments and stores are property-scoped too: read them in the combined view.
        $extra = $ctx->runCombined(fn () => [
            'regionName' => $property->region ? $property->region->name : '',
            'outlets' => $property->outlets()->orderBy('name')->get(),
            'departments' => $property->departments()->orderBy('name')->get(),
            'stores' => $property->stores()->orderBy('name')->get(),
        ]);

        return view('properties.form', $this->formData() + ['property' => $property] + $extra);
    }

    public function update(Request $request, string $property, AuditService $audit)
    {
        $ctx = $this->authorizeManage('edit', $property);
        $accountId = (string) $ctx->accountId();
        $d = $request->validate($this->rules($accountId, $property));   // $property is the id here
        $property = $this->managed($property);

        $property->update([
            'region_id' => $this->regionId($accountId, $d['region'] ?? null),
            'code' => strtoupper($d['code']),
            'name' => $d['name'],
            'country_code' => $d['country_code'],
            'city' => $d['city'],
            'state' => $d['state'] ?? null,
            'postal_code' => $d['postal_code'] ?? null,
            'address_line1' => $d['address_line1'],
            'address_line2' => $d['address_line2'] ?? null,
            'phone' => $d['phone'] ?? null,
            'email' => $d['email'] ?? null,
            'currency_code' => strtoupper($d['currency_code']),
            'timezone' => $d['timezone'],
            'language' => $d['language'],
            'tax_country' => $d['tax_country'] ?? $d['country_code'],
            'star_rating' => $d['star_rating'] ?? null,
            'declared_rooms' => (int) ($d['declared_rooms'] ?? 0),
            'monogram' => ($d['monogram'] ?? null) ?: null,
        ]);

        $audit->log('property.updated', $property, ['changed' => array_keys($property->getChanges())], $accountId, (string) $property->id);

        return redirect()->route('properties.index')->with('ok', 'Property "' . $property->name . '" was saved.');
    }

    public function status(Request $request, string $property, StatusService $status)
    {
        $this->authorizeManage('approve', $property);
        $d = $request->validate([
            'status' => ['required', Rule::in(StatusService::STATUSES)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);
        $property = $this->managed($property);

        $status->change($property, $d['status'], $d['reason'] ?? null, Auth::user());

        return back()->with('ok', '"' . $property->name . '" is now ' . $d['status'] . '.');
    }

    public function destroy(string $property, StatusService $status)
    {
        $this->authorizeManage('delete', $property);
        $property = $this->managed($property);
        $status->remove($property, Auth::user());
        return back()->with('ok', '"' . $property->name . '" was removed. You can restore it from the list of removed properties.');
    }

    public function restore(string $id, StatusService $status)
    {
        $ctx = $this->authorizeManage('delete');
        abort_unless(app(PermissionService::class)->level(Auth::user(), 'properties', 'delete') === 'all', 403, 'Restoring needs permission for all properties.');
        $property = Property::withoutGlobalScopes()->onlyTrashed()
            ->where('hotel_account_id', $ctx->accountId())->findOrFail($id);
        $status->restore($property, Auth::user());
        return back()->with('ok', '"' . $property->name . '" was restored.');
    }
}
