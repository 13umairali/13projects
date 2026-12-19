<?php
// Dahiinn P2.S2 ID-0009 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\RateService;
use App\Services\RecordService;
use App\Services\ReservationService;
use App\Support\Money;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * The pages of Reservations that are not plain lists: status buttons (confirm, cancel, no-show, reinstate), Cancellations & No-shows,
 * Online Bookings, the waiting-list match and the Booking Engine Settings.
 */
class ReservationsController extends Controller
{
    public function __construct(private ReservationService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'reservations', 'reservations.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_reservations', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function oneProperty(): bool
    {
        $ctx = app(TenantContext::class);
        return $ctx->propertyId() !== null || count($ctx->scopedPropertyIds()) === 1;
    }

    private function reservation(string $id): Record
    {
        return Record::query()->where('register', 'reservations')->findOrFail($id);
    }

    private function back(Record $rec)
    {
        return redirect()->route('records.show', ['register' => 'reservations', 'id' => $rec->id]);
    }

    private function money(int $minor): string
    {
        return Money::format($minor, $this->records->currency());
    }

    public function confirm(string $id)
    {
        $this->gate('reservations', 'edit');
        $rec = $this->reservation($id);
        try {
            $this->svc->confirm($rec);
        } catch (\InvalidArgumentException $e) {
            return $this->back($rec)->with('warn', $e->getMessage());
        }
        return $this->back($rec)->with('ok', 'The reservation is confirmed.');
    }

    public function cancel(Request $r, string $id)
    {
        $this->gate('reservations', 'edit');
        $rec = $this->reservation($id);
        $in = $r->validate(['reason' => 'required|string|max:190']);
        try {
            $fee = $this->svc->cancel($rec, $in['reason']);
        } catch (\InvalidArgumentException $e) {
            return $this->back($rec)->with('warn', $e->getMessage());
        }
        return $this->back($rec)->with('ok', 'The reservation is cancelled. Cancellation fee: ' . $this->money($fee) . '.');
    }

    public function noShow(string $id)
    {
        $this->gate('reservations', 'edit');
        $rec = $this->reservation($id);
        try {
            $fee = $this->svc->noShow($rec);
        } catch (\InvalidArgumentException $e) {
            return $this->back($rec)->with('warn', $e->getMessage());
        }
        return $this->back($rec)->with('ok', 'Recorded as a no-show. Fee: ' . $this->money($fee) . '.');
    }

    public function reinstate(string $id)
    {
        $this->gate('reservations', 'edit');
        $rec = $this->reservation($id);
        try {
            $this->svc->reinstate($rec);
        } catch (\InvalidArgumentException $e) {
            return $this->back($rec)->with('warn', $e->getMessage());
        } catch (ValidationException $e) {
            return $this->back($rec)->with('warn', 'It cannot be reinstated: ' . collect($e->errors())->flatten()->first());
        }
        return $this->back($rec)->with('ok', 'The reservation is confirmed again.');
    }

    /** @return array<int,array> reservations as table rows for the two list pages */
    private function rows($query): array
    {
        $out = [];
        foreach ($query->orderByDesc('updated_at')->limit(200)->get() as $r) {
            $d = (array) $r->data;
            $out[] = [
                'id' => (string) $r->id, 'title' => (string) $r->title, 'status' => (string) ($d['status'] ?? ''),
                'in' => (string) ($d['check_in'] ?? ''), 'out' => (string) ($d['check_out'] ?? ''),
                'type' => $this->records->titleOf('room_types', $d['room_type'] ?? null),
                'total' => (int) ($d['total'] ?? 0), 'fee' => (int) ($d['cancel_fee'] ?? 0),
                'reason' => (string) ($d['cancel_reason'] ?? ''), 'on' => (string) ($d['cancelled_on'] ?? ''),
                'source' => (string) ($d['source'] ?? ''),
            ];
        }
        return $out;
    }

    public function cancellations()
    {
        $this->gate('cancellations_no_shows', 'view');
        $rows = $this->rows(Record::query()->where('register', 'reservations')->whereIn('data->status', ['cancelled', 'no_show']));
        return view('reservations.cancellations', [
            'rows' => $rows, 'currency' => $this->records->currency(),
            'fees' => array_sum(array_column($rows, 'fee')),
            'cancelled' => count(array_filter($rows, fn ($x) => $x['status'] === 'cancelled')),
            'noShows' => count(array_filter($rows, fn ($x) => $x['status'] === 'no_show')),
        ]);
    }

    public function online()
    {
        $this->gate('online_bookings', 'view');
        $rows = $this->rows(Record::query()->where('register', 'reservations')->where('data->source', 'online'));
        return view('reservations.online', ['rows' => $rows, 'currency' => $this->records->currency()]);
    }

    public function waitlistMatch()
    {
        $this->gate('waitlist', 'view');
        $ready = $this->oneProperty();
        $matches = [];
        $others = [];
        if ($ready) {
            $pid = $this->svc->propertyFor(null);
            $rates = app(RateService::class)->forProperty($pid);
            foreach (Record::query()->where('register', 'waitlist')->whereIn('data->status', ['waiting', 'offered'])->orderBy('created_at')->get() as $w) {
                $d = (array) $w->data;
                $q = $rates->quote(['room_type' => $d['room_type'] ?? '', 'check_in' => $d['check_in'] ?? '', 'check_out' => $d['check_out'] ?? '', 'adults' => (int) ($d['adults'] ?? 1), 'children' => (int) ($d['children'] ?? 0)]);
                $free = false;
                if (!$q['errors']) {
                    $dates = array_column($q['nights'], 'date');
                    $free = !array_filter($rates->inventory()->availability((string) $d['room_type'], $dates), fn ($a) => $a['available'] < 1);
                }
                $row = [
                    'id' => (string) $w->id, 'guest' => (string) ($d['guest_name'] ?? ''), 'phone' => (string) ($d['phone'] ?? ''),
                    'type' => $this->records->titleOf('room_types', $d['room_type'] ?? null), 'in' => (string) ($d['check_in'] ?? ''), 'out' => (string) ($d['check_out'] ?? ''),
                    'total' => $q['errors'] ? null : $q['total'], 'why' => $q['errors'] ? implode(' ', $q['errors']) : '',
                    'url' => route('records.create', ['register' => 'reservations', 'f' => array_filter([
                        'guest_name' => $d['guest_name'] ?? null, 'phone' => $d['phone'] ?? null, 'email' => $d['email'] ?? null,
                        'room_type' => $d['room_type'] ?? null, 'check_in' => $d['check_in'] ?? null, 'check_out' => $d['check_out'] ?? null,
                        'adults' => $d['adults'] ?? null, 'children' => $d['children'] ?? null,
                    ], fn ($v) => $v !== null && $v !== '')]),
                ];
                if ($free) {
                    $matches[] = $row;
                } else {
                    $others[] = $row;
                }
            }
        }
        return view('reservations.waitlist_match', ['ready' => $ready, 'matches' => $matches, 'others' => $others, 'currency' => $this->records->currency()]);
    }

    private function engineRecord(): ?Record
    {
        return Record::query()->where('register', 'booking_engine')->first();
    }

    public function engine()
    {
        $this->gate('booking_engine_settings', 'view');
        $ready = $this->oneProperty();
        $reg = Registers::get('booking_engine');
        $values = [];
        if ($ready && ($rec = $this->engineRecord())) {
            $log = [];
            $values = $this->records->formValues($reg, $rec, Auth::user(), $log);
        }
        return view('reservations.engine', [
            'ready' => $ready, 'reg' => $reg, 'values' => $values, 'currency' => $this->records->currency(),
            'canEdit' => app(PermissionService::class)->can(Auth::user(), 'mod_reservations', 'approve'),
        ]);
    }

    public function engineSave(Request $r)
    {
        $this->gate('booking_engine_settings', 'approve');
        if (!$this->oneProperty()) {
            return back()->with('warn', 'Choose one property in the top bar first.');
        }
        $reg = Registers::get('booking_engine');
        $rec = $this->engineRecord();
        $clean = $this->records->validate($reg, $r->all(), $rec === null, $rec);
        $this->records->save($reg, $rec, $clean, Auth::user());
        return redirect()->route('reservations.engine')->with('ok', 'The booking engine settings were saved.');
    }
}
