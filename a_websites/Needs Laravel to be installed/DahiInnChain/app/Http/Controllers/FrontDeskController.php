<?php
// Dahiinn P2.S4 ID-0009 LOCKED R2

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\FrontDeskService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Services\ReservationService;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * The pages of the Front Desk: arrivals, departures, in-house, check-in, check-out, room move, walk-in, night audit and the
 * acknowledgement of a shift handover. Check-in, check-out, room move and walk-in need the "edit" permission, closing a night audit needs "add",
 * and a dirty room is given to a guest only with the "approve" permission (a manager).
 */
class FrontDeskController extends Controller
{
    public function __construct(private FrontDeskService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'front_desk', 'front_desk.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_front_desk', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function can(string $action): bool
    {
        return app(PermissionService::class)->can(Auth::user(), 'mod_front_desk', $action);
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

    private function day(Request $r): string
    {
        $today = $this->svc->today(Auth::user());
        $d = (string) $r->query('date', $today);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false ? $d : $today;
    }

    private function listView(string $kind, string $title, array $rows, ?string $day, string $today)
    {
        return view('front_desk.list', [
            'kind' => $kind, 'title' => $title, 'rows' => $rows, 'day' => $day, 'today' => $today,
            'canEdit' => $this->can('edit'), 'currency' => $this->records->currency(),
        ]);
    }

    public function arrivals(Request $r)
    {
        $this->gate('arrivals', 'view');
        $today = $this->svc->today(Auth::user());
        $day = $this->day($r);
        return $this->listView('arrivals', 'Arrivals', $this->svc->arrivals($day, $today), $day, $today);
    }

    public function departures(Request $r)
    {
        $this->gate('departures', 'view');
        $today = $this->svc->today(Auth::user());
        $day = $this->day($r);
        return $this->listView('departures', 'Departures', $this->svc->departures($day, $today), $day, $today);
    }

    public function inHouse()
    {
        $this->gate('in_house', 'view');
        $today = $this->svc->today(Auth::user());
        return $this->listView('in_house', 'In-House', $this->svc->inHouse(), null, $today);
    }

    private function finder(string $mode, string $feature, string $title, Request $r)
    {
        $this->gate($feature, 'view');
        $today = $this->svc->today(Auth::user());
        $q = trim((string) $r->query('q', ''));
        return view('front_desk.find', [
            'mode' => $mode, 'title' => $title, 'q' => $q, 'rows' => $this->svc->find($mode, $q, $today),
            'canEdit' => $this->can('edit'), 'today' => $today,
        ]);
    }

    public function checkInFind(Request $r)
    {
        return $this->finder('check_in', 'check_in', 'Check-in', $r);
    }

    public function checkOutFind(Request $r)
    {
        return $this->finder('check_out', 'check_out', 'Check-out', $r);
    }

    public function moveFind(Request $r)
    {
        return $this->finder('room_move', 'room_move', 'Room Move', $r);
    }

    /* ------------------------------ check-in ------------------------------ */

    public function checkInForm(string $id)
    {
        $this->gate('check_in', 'edit');
        $rec = $this->reservation($id);
        $d = (array) $rec->data;
        $guest = !empty($d['guest']) ? Record::query()->where('register', 'guests')->find($d['guest']) : null;
        return view('front_desk.check_in', [
            'rec' => $rec, 'd' => $d, 'rooms' => $this->svc->roomChoices((string) $rec->property_id, (string) ($d['room_type'] ?? ''), (string) $rec->id),
            'type' => $this->records->titleOf('room_types', $d['room_type'] ?? null),
            'nationality' => $guest ? (string) ($guest->data['nationality'] ?? '') : '',
            'hasStoredId' => $guest && (string) (app(RecordService::class)->decrypt($guest)['id_number'] ?? '') !== '',
            'canOverride' => $this->can('approve'),
        ]);
    }

    private function cardInput(Request $r): array
    {
        return $r->validate([
            'room' => 'required|string', 'guest_name' => 'nullable|string|max:190', 'nationality' => 'nullable|string|max:2',
            'id_type' => 'nullable|in:passport,national_id,driving_licence,other', 'id_number' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:5000', 'purpose' => 'nullable|in:leisure,business,family,medical,other',
            'companions' => 'nullable|string|max:5000', 'vehicle' => 'nullable|string|max:190', 'signed_name' => 'nullable|string|max:190',
        ]);
    }

    public function checkInSave(Request $r, string $id)
    {
        $this->gate('check_in', 'edit');
        $rec = $this->reservation($id);
        $in = $this->cardInput($r);
        $override = $r->boolean('allow_dirty') && $this->can('approve');
        try {
            $this->svc->checkIn($rec, (string) $in['room'], $in, Auth::user(), $override);
        } catch (\InvalidArgumentException $e) {
            return $this->back($rec)->with('warn', $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput($r->except(['id_number']));
        }
        return $this->back($rec->refresh())->with('ok', 'Checked in to room ' . $this->records->titleOf('rooms', $rec->data['room'] ?? null) . '. The registration card is saved.');
    }

    /* ------------------------------ check-out ------------------------------ */

    public function checkOutForm(string $id)
    {
        $this->gate('check_out', 'edit');
        $rec = $this->reservation($id);
        $d = (array) $rec->data;
        return view('front_desk.check_out', [
            'rec' => $rec, 'd' => $d, 'room' => $this->records->titleOf('rooms', $d['room'] ?? null),
            'today' => $this->svc->today(Auth::user()), 'currency' => $this->records->currency(),
        ]);
    }

    public function checkOutSave(string $id)
    {
        $this->gate('check_out', 'edit');
        $rec = $this->reservation($id);
        try {
            $res = $this->svc->checkOut($rec, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return $this->back($rec)->with('warn', $e->getMessage());
        }
        $msg = 'Checked out. The room is now dirty and waits for housekeeping.';
        if ($res['early']) {
            $msg .= ' The guest left before the planned date.';
        }
        if ($res['points'] > 0) {
            $msg .= ' Loyalty points earned: ' . $res['points'] . '.';
        }
        return $this->back($rec)->with('ok', $msg);
    }

    /* ------------------------------ room move ------------------------------ */

    public function moveForm(string $id)
    {
        $this->gate('room_move', 'edit');
        $rec = $this->reservation($id);
        $d = (array) $rec->data;
        return view('front_desk.move', [
            'rec' => $rec, 'd' => $d, 'current' => $this->records->titleOf('rooms', $d['room'] ?? null),
            'rooms' => $this->svc->roomChoices((string) $rec->property_id, null, (string) $rec->id),
            'types' => $this->records->choices('room_types', false), 'canOverride' => $this->can('approve'),
        ]);
    }

    public function moveSave(Request $r, string $id)
    {
        $this->gate('room_move', 'edit');
        $rec = $this->reservation($id);
        $in = $r->validate(['room' => 'required|string', 'reason' => 'required|string|max:190']);
        $override = $r->boolean('allow_dirty') && $this->can('approve');
        try {
            $this->svc->moveRoom($rec, (string) $in['room'], $in['reason'], Auth::user(), $override);
        } catch (\InvalidArgumentException $e) {
            return $this->back($rec)->with('warn', $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        return $this->back($rec->refresh())->with('ok', 'The guest is now in room ' . $this->records->titleOf('rooms', $rec->data['room'] ?? null) . '. The old room is dirty.');
    }

    /* ------------------------------ walk-in ------------------------------ */

    public function walkIn()
    {
        $this->gate('walk_in', 'view');
        $ready = $this->oneProperty();
        $rooms = [];
        $plans = [];
        if ($ready) {
            $pid = app(ReservationService::class)->propertyFor(null);
            $rooms = $this->svc->roomChoices($pid, null);
            $plans = $this->records->choices('rate_plans');
        }
        return view('front_desk.walk_in', [
            'ready' => $ready, 'rooms' => $rooms, 'plans' => $plans, 'types' => $this->records->choices('room_types', false),
            'canEdit' => $this->can('edit'), 'canOverride' => $this->can('approve'), 'today' => $this->svc->today(Auth::user()),
        ]);
    }

    public function walkInSave(Request $r)
    {
        $this->gate('walk_in', 'edit');
        $in = $r->validate([
            'guest_name' => 'required|string|max:190', 'phone' => 'nullable|string|max:25', 'email' => 'nullable|email|max:190',
            'room' => 'required|string', 'check_out' => 'required|date_format:Y-m-d', 'adults' => 'required|integer|min:1|max:20', 'children' => 'nullable|integer|min:0|max:20',
            'rate_plan' => 'nullable|string',
            'nationality' => 'nullable|string|max:2', 'id_type' => 'nullable|in:passport,national_id,driving_licence,other', 'id_number' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:5000', 'purpose' => 'nullable|in:leisure,business,family,medical,other',
            'companions' => 'nullable|string|max:5000', 'vehicle' => 'nullable|string|max:190', 'signed_name' => 'nullable|string|max:190',
        ]);
        $override = $r->boolean('allow_dirty') && $this->can('approve');
        try {
            [$res] = $this->svc->walkIn($in, Auth::user(), $override);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput($r->except(['id_number']))->with('warn', $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput($r->except(['id_number']));
        }
        return $this->back($res)->with('ok', 'Walk-in guest checked in to room ' . $this->records->titleOf('rooms', $res->data['room'] ?? null) . '.');
    }

    /* ------------------------------ night audit ------------------------------ */

    public function nightAudit()
    {
        $this->gate('night_audit', 'view');
        $ready = $this->oneProperty();
        $today = $this->svc->today(Auth::user());
        $day = null;
        $preview = null;
        if ($ready) {
            $pid = app(ReservationService::class)->propertyFor(null);
            $day = $this->svc->nextAuditDay($pid, $today);
            $preview = $this->svc->auditPreview($pid, $day);
        }
        return view('front_desk.night_audit', [
            'ready' => $ready, 'day' => $day, 'today' => $today, 'p' => $preview, 'audits' => $ready ? $this->svc->audits() : [],
            'canClose' => $this->can('add'), 'currency' => $this->records->currency(),
        ]);
    }

    public function nightAuditClose(Request $r)
    {
        $this->gate('night_audit', 'add');
        try {
            $rec = $this->svc->closeAudit(Auth::user(), $r->boolean('mark_no_shows'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('front_desk.night_audit')->with('warn', $e->getMessage());
        } catch (ValidationException $e) {
            return redirect()->route('front_desk.night_audit')->with('warn', collect($e->errors())->flatten()->first());
        }
        return redirect()->route('front_desk.night_audit')->with('ok', 'The business day ' . $rec->data['day'] . ' is closed.');
    }

    /* ------------------------------ shift handover ------------------------------ */

    public function acknowledge(string $id)
    {
        $this->gate('shift_handover', 'edit');
        $rec = Record::query()->where('register', 'shift_handovers')->findOrFail($id);
        try {
            $this->svc->acknowledge($rec, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'shift_handovers', 'id' => $rec->id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'shift_handovers', 'id' => $rec->id])->with('ok', 'The handover is acknowledged.');
    }
}
