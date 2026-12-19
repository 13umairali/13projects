<?php
// Dahiinn P2.S1 ID-0009 LOCKED R2

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\InventoryService;
use App\Services\PermissionService;
use App\Services\RateService;
use App\Services\RecordService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** The two pages of Rooms & Rates that are not plain lists: the inventory calendar and the price check. */
class RoomsController extends Controller
{
    public function __construct(private InventoryService $inventory, private RateService $rates)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'rooms', 'rooms.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_rooms', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    /** True when the calendar can be used: one property is selected, or the person can see exactly one. */
    private function oneProperty(): bool
    {
        $ctx = app(TenantContext::class);
        return $ctx->propertyId() !== null || count($ctx->scopedPropertyIds()) === 1;
    }

    private function options(string $register): array
    {
        return app(RecordService::class)->choices($register);
    }

    public function calendar(Request $r)
    {
        $this->gate('inventory_calendar', 'view');
        $from = (string) $r->query('from', now()->utc()->format('Y-m-d'));
        if (\DateTimeImmutable::createFromFormat('!Y-m-d', $from) === false) {
            $from = now()->utc()->format('Y-m-d');
        }
        $days = (int) $r->query('days', 14);
        $days = in_array($days, [7, 14, 30, 60], true) ? $days : 14;
        $plan = (string) $r->query('plan', '');
        $ready = $this->oneProperty();
        $grid = $ready ? $this->inventory->grid($from, $days, $plan !== '' ? $plan : null, $this->rates) : ['dates' => [], 'rows' => []];

        return view('rooms.calendar', [
            'ready' => $ready,
            'grid' => $grid,
            'from' => $from,
            'days' => $days,
            'plan' => $plan,
            'plans' => $this->options('rate_plans'),
            'types' => $this->options('room_types'),
            'currency' => app(RecordService::class)->currency(),
            'canEdit' => app(PermissionService::class)->can(Auth::user(), 'mod_rooms', 'edit'),
            'prev' => (new \DateTimeImmutable($from))->modify('-' . $days . ' day')->format('Y-m-d'),
            'next' => (new \DateTimeImmutable($from))->modify('+' . $days . ' day')->format('Y-m-d'),
        ]);
    }

    public function calendarSave(Request $r)
    {
        $this->gate('inventory_calendar', 'edit');
        if (!$this->oneProperty()) {
            return back()->with('warn', 'Choose one property in the top bar first.');
        }
        $in = $r->validate([
            'room_type' => 'required|string',
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d',
            'mode' => 'required|in:stop,open,limit',
            'limit' => 'nullable|integer|min:0|max:9999',
        ]);
        try {
            if (!Record::query()->where('register', 'room_types')->whereKey($in['room_type'])->exists()) {
                throw new \InvalidArgumentException('Choose a room type.');
            }
            $n = $this->inventory->apply($in['room_type'], $in['from'], $in['to'], $in['mode'], isset($in['limit']) ? (int) $in['limit'] : null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('warn', $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withInput()->with('warn', (string) collect($e->errors())->flatten()->first());
        }
        return redirect()->route('rooms.calendar', ['from' => $in['from'], 'days' => $r->input('days', 14), 'plan' => $r->input('plan')])
            ->with('ok', $n . ' day(s) changed.');
    }

    public function quote(Request $r)
    {
        $this->gate('rates', 'view');
        $input = $r->only(['room_type', 'rate_plan', 'check_in', 'check_out', 'adults', 'children', 'package']);
        $result = $r->query('check_in') ? $this->rates->quote($input + ['adults' => 1, 'children' => 0]) : null;

        return view('rooms.quote', [
            'in' => $input + ['adults' => 2, 'children' => 0],
            'result' => $result,
            'types' => $this->options('room_types'),
            'plans' => $this->options('rate_plans'),
            'packages' => $this->options('packages'),
            'currency' => app(RecordService::class)->currency(),
        ]);
    }
}
