<?php
// Dahiinn P3.S6 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\BanquetService;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pages and buttons of Banquets & Events: event orders, event billing, order lines, payments, status buttons, enquiry to booking.
 * The register screens (Halls, Packages, Enquiries, Event Bookings) are the normal register pages.
 */
class BanquetController extends Controller
{
    public function __construct(private BanquetService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'banquets', 'banquets.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_banquets', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    private function back(string $register, string $id, string $ok, \Closure $fn)
    {
        $go = redirect()->route('records.show', ['register' => $register, 'id' => $id]);
        try {
            $msg = $fn();
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', is_string($msg) && $msg !== '' ? $msg : $ok);
    }

    /** One money text such as 125.50 -> minor units, or null when it is not a number. */
    private function minor(string $text): ?int
    {
        try {
            return Money::toMinor(trim($text), $this->records->currency());
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /* ------------------------------ lists ------------------------------ */

    private function names(array $bookings): array
    {
        return Record::query()->where('register', 'halls')->pluck('title', 'id')->all();
    }

    public function orders()
    {
        $this->gate('event_orders', 'view');
        $today = app(\App\Services\FrontDeskService::class)->today(Auth::user());
        $rows = Record::query()->where('register', 'event_bookings')->whereIn('data->status', ['tentative', 'confirmed'])->where('data->date', '>=', $today)->get()
            ->sortBy(fn ($b) => ($b->data['date'] ?? '') . ' ' . ($b->data['start'] ?? ''))->values()->all();
        $extra = [];
        foreach ($rows as $b) {
            $extra[(string) $b->id] = $this->svc->linesTotal($b);
        }
        return view('banquets.orders', ['rows' => $rows, 'extra' => $extra, 'halls' => $this->names($rows), 'currency' => $this->records->currency()]);
    }

    public function billing(Request $r)
    {
        $this->gate('event_billing', 'view');
        $open = (bool) $r->query('open');
        $rows = [];
        foreach (Record::query()->where('register', 'event_bookings')->whereIn('data->status', ['tentative', 'confirmed', 'completed'])->get()->sortByDesc(fn ($b) => $b->data['date'] ?? '') as $b) {
            $total = $this->svc->total($b);
            $paid = $this->svc->paid($b);
            if ($open && $total - $paid <= 0) {
                continue;
            }
            $rows[] = ['b' => $b, 'total' => $total, 'paid' => $paid, 'balance' => $total - $paid];
        }
        return view('banquets.billing', ['rows' => $rows, 'open' => $open, 'currency' => $this->records->currency()]);
    }

    /* ------------------------------ buttons ------------------------------ */

    public function lineAdd(Request $r, string $id)
    {
        $this->gate('event_orders', 'add');
        $in = $r->validate(['description' => 'nullable|string|max:120', 'menu_item' => 'nullable|string', 'quantity' => 'required|integer|min:1|max:99999', 'price' => 'nullable|string|max:20']);
        $b = $this->rec('event_bookings', $id);
        $menu = !empty($in['menu_item']) ? Record::query()->where('register', 'menu_items')->find($in['menu_item']) : null;
        $price = 0;
        if (trim((string) ($in['price'] ?? '')) !== '') {
            $price = $this->minor((string) $in['price']);
            if ($price === null) {
                return redirect()->route('records.show', ['register' => 'event_bookings', 'id' => $id])->with('warn', 'The price must be a number such as 12.50.');
            }
        }
        return $this->back('event_bookings', $id, 'The line is added to the event.', fn () => $this->svc->addLine($b, (string) ($in['description'] ?? ''), (int) $in['quantity'], $price, $menu, Auth::user()));
    }

    public function lineRemove(string $id)
    {
        $this->gate('event_orders', 'edit');
        $line = $this->rec('event_lines', $id);
        $bid = (string) $line->data['booking'];
        return $this->back('event_bookings', $bid, 'The line is removed.', fn () => $this->svc->removeLine($line));
    }

    public function pay(Request $r, string $id)
    {
        $this->gate('event_billing', 'add');
        $in = $r->validate(['amount' => 'required|string|max:20', 'method' => 'required|string', 'reference' => 'nullable|string|max:120']);
        $b = $this->rec('event_bookings', $id);
        $amount = $this->minor((string) $in['amount']);
        if ($amount === null) {
            return redirect()->route('records.show', ['register' => 'event_bookings', 'id' => $id])->with('warn', 'The amount must be a number such as 500.00.');
        }
        return $this->back('event_bookings', $id, 'The payment is recorded.', fn () => $this->svc->pay($b, $amount, (string) $in['method'], $in['reference'] ?? null, Auth::user()));
    }

    public function confirm(string $id)
    {
        $this->gate('event_bookings', 'edit');
        $b = $this->rec('event_bookings', $id);
        return $this->back('event_bookings', $id, 'The event is confirmed.', fn () => $this->svc->confirm($b));
    }

    public function cancel(string $id)
    {
        $this->gate('event_bookings', 'edit');
        $b = $this->rec('event_bookings', $id);
        return $this->back('event_bookings', $id, 'The event is cancelled. Payments already taken are kept.', fn () => $this->svc->cancel($b));
    }

    public function complete(string $id)
    {
        $this->gate('event_billing', 'approve');
        $b = $this->rec('event_bookings', $id);
        return $this->back('event_bookings', $id, 'The event is completed.', fn () => $this->svc->complete($b, Auth::user()));
    }

    public function convert(Request $r, string $id)
    {
        $this->gate('event_bookings', 'add');
        $in = $r->validate(['hall' => 'required|string', 'start' => 'required|string|max:5', 'end' => 'required|string|max:5', 'package' => 'nullable|string']);
        $enq = $this->rec('enquiries', $id);
        $hall = Record::query()->where('register', 'halls')->find($in['hall']);
        if (!$hall) {
            return redirect()->route('records.show', ['register' => 'enquiries', 'id' => $id])->with('warn', 'Choose a hall.');
        }
        $pkg = !empty($in['package']) ? Record::query()->where('register', 'event_packages')->find($in['package']) : null;
        try {
            $b = $this->svc->convertEnquiry($enq, $hall, trim($in['start']), trim($in['end']), $pkg, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('records.show', ['register' => 'enquiries', 'id' => $id])->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'event_bookings', 'id' => $b->id])->with('ok', 'The booking ' . ($b->data['number'] ?? '') . ' is made (tentative).');
    }
}
