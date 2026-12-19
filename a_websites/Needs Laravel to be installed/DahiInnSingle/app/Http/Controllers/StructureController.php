<?php
// Dahiinn P1.S2 ID-0029 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Outlet;
use App\Models\Property;
use App\Models\Store;
use App\Services\AuditService;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Outlets (restaurant, spa ...), departments and stores of one property. Simple lists with add and remove. */
class StructureController extends Controller
{
    private const TYPES = [
        'outlets' => [Outlet::class, 'outlet_type', 'Outlet'],
        'departments' => [Department::class, 'department_type', 'Department'],
        'stores' => [Store::class, 'store_type', 'Store'],
    ];

    private function config(string $type): array
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        abort_unless(app(PermissionService::class)->level(Auth::user(), 'properties', 'edit') !== 'none', 403, 'You do not have permission to change the structure of a property.');
        return self::TYPES[$type];
    }

    public function store(Request $request, string $property, string $type, AuditService $audit)
    {
        [$class, $typeColumn, $label] = $this->config($type);

        // Looked up here, not by route-model binding (binding runs before the tenant context exists), and in the
        // combined view so that the property switcher does not hide the property being edited.
        $property = app(TenantContext::class)->runCombined(fn () => Property::query()->findOrFail($property));
        abort_unless(app(PermissionService::class)->allowsProperty(Auth::user(), 'properties', 'edit', (string) $property->id), 403, 'This property is outside your permission.');

        $d = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:30'],
            'name' => ['required', 'string', 'max:100'],
            'kind' => ['nullable', 'string', 'max:30'],
        ]);
        $code = strtoupper($d['code']);

        $exists = $class::query()->withoutGlobalScopes()->where('property_id', $property->id)->where('code', $code)->exists();
        if ($exists) {
            return back()->withInput()->withErrors(['code' => 'This code is already used in this property.']);
        }

        $row = $class::create([
            'hotel_account_id' => $property->hotel_account_id,
            'property_id' => $property->id,
            'code' => $code,
            'name' => $d['name'],
            $typeColumn => ($d['kind'] ?? null) ?: 'other',
            'status' => 'active',
        ]);

        $audit->log(strtolower($label) . '.added', $row, ['name' => $row->name], (string) $property->hotel_account_id, (string) $property->id);

        return back()->with('ok', $label . ' "' . $row->name . '" was added.');
    }

    public function destroy(string $type, string $id, AuditService $audit)
    {
        [$class, , $label] = $this->config($type);

        // The global scopes still decide what this user may reach; the combined view only lifts the switcher's narrowing.
        $row = app(TenantContext::class)->runCombined(fn () => $class::query()->findOrFail($id));
        abort_unless(app(PermissionService::class)->allowsProperty(Auth::user(), 'properties', 'edit', (string) $row->property_id), 403, 'This property is outside your permission.');
        $name = $row->name;
        $accountId = (string) $row->hotel_account_id;
        $propertyId = (string) $row->property_id;
        $row->delete();

        $audit->log(strtolower($label) . '.removed', $row, ['name' => $name], $accountId, $propertyId);

        return back()->with('ok', $label . ' "' . $name . '" was removed.');
    }
}
