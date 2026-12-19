<?php
// Dahiinn P3.S6 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Banquets & Events.
 *
 *  - An event booking has a hall, a date and a time (HH:MM to HH:MM, the end after the start), and a number of guests (not more than the hall holds).
 *  - A hall cannot be booked twice at overlapping times on the same day (tentative and confirmed events count; cancelled and completed do not).
 *  - Price of an event = hall rent + package price per guest x guests + the event order lines. Rent and package price are copied into the
 *    booking when it is made (or when its hall or package changes), so a later price change does not change old events.
 *  - Status: tentative -> confirmed -> completed, or cancelled (not after completed). Completed needs the event day reached and nothing owed.
 *  - Payments (deposit and others) are made against the event; never more than the balance. A cancelled event keeps its payments (no refund
 *    is made by the program).
 *  - An enquiry can be turned into a tentative booking once; the enquiry then becomes "won".
 */
class BanquetService
{
    public const METHODS = ['cash', 'card', 'bank', 'cheque'];

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    private function name(?User $by): string
    {
        return (string) ($by->name ?? $by->user_code ?? '');
    }

    private function money(): string
    {
        return app(RecordService::class)->currency();
    }

    public function blockForm(array $clean, ?Record $ignore): void
    {
        throw ValidationException::withMessages(['property' => 'These records are made by the program (event lines, payments), not typed in here.']);
    }

    private function make(string $register, string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        $rec->property_id = $propertyId;
        $rec->save();
        app(AuditService::class)->log('record.created', $rec, ['register' => $register, 'fields' => array_keys($data)], app(TenantContext::class)->accountId(), $propertyId);
        app(RecordService::class)->flushCache();
        return $rec;
    }

    private function touch(Record $rec, array $changes, string $register, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => $register, 'fields' => array_keys($changes), 'action' => $action], app(TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    private function nextNumber(): string
    {
        $max = 0;
        foreach (Record::query()->withTrashed()->where('register', 'event_bookings')->get(['data']) as $r) {
            if (preg_match('/(\d+)$/', (string) ($r->data['number'] ?? ''), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return 'EV' . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    /* ============================== halls, packages, bookings ============================== */

    /** Form check of an event booking (also used when an enquiry is turned into a booking). */
    public function checkBooking(array $clean, ?Record $existing): void
    {
        if ($existing && in_array($existing->data['status'] ?? '', ['completed', 'cancelled'], true)) {
            $this->bad('name', 'A completed or cancelled event cannot be changed.');
        }
        $hall = Record::query()->where('register', 'halls')->find($clean['hall'] ?? '');
        if (!$hall || ($hall->data['active'] ?? true) === false) {
            $this->bad('hall', 'Choose an active hall.');
        }
        $date = (string) ($clean['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->bad('date', 'Write the event date.');
        }
        if ((!$existing || ($existing->data['date'] ?? '') !== $date) && $date < $this->today(auth()->user())) {
            $this->bad('date', 'The event date cannot be in the past.');
        }
        $start = trim((string) ($clean['start'] ?? ''));
        $end = trim((string) ($clean['end'] ?? ''));
        foreach (['start' => $start, 'end' => $end] as $f => $v) {
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) {
                $this->bad($f, 'Write the time as HH:MM, for example 18:30.');
            }
        }
        if ($end <= $start) {
            $this->bad('end', 'The event must end after it starts.');
        }
        $guests = $clean['guests'] ?? '';
        if (!is_numeric($guests) || (int) $guests != $guests || (int) $guests < 1) {
            $this->bad('guests', 'The number of guests must be a whole number, 1 or more.');
        }
        $guests = (int) $guests;
        if ($guests > (int) ($hall->data['capacity'] ?? 0)) {
            $this->bad('guests', $hall->title . ' holds ' . (int) ($hall->data['capacity'] ?? 0) . ' guests at most.');
        }
        if (!empty($clean['package'])) {
            $pkg = Record::query()->where('register', 'event_packages')->find($clean['package']);
            if (!$pkg || ($pkg->data['active'] ?? true) === false) {
                $this->bad('package', 'Choose an active package.');
            }
            if ($guests < (int) ($pkg->data['min_guests'] ?? 0)) {
                $this->bad('guests', 'The package ' . $pkg->title . ' needs at least ' . (int) $pkg->data['min_guests'] . ' guests.');
            }
        }
        foreach (Record::query()->where('register', 'event_bookings')->where('data->hall', (string) $hall->id)->where('data->date', $date)->whereIn('data->status', ['tentative', 'confirmed'])->get() as $o) {
            if ($existing && $o->id === $existing->id) {
                continue;
            }
            if ($start < (string) $o->data['end'] && (string) $o->data['start'] < $end) {
                $this->bad('start', $hall->title . ' is already booked on ' . $date . ' from ' . $o->data['start'] . ' to ' . $o->data['end'] . ' (' . ($o->data['number'] ?? '') . ').');
            }
        }
    }

    /** Copies the hall rent and the package price into the booking data. */
    private function snapshot(array $data): array
    {
        $hall = Record::query()->where('register', 'halls')->find($data['hall'] ?? '');
        $data['rent'] = (int) ($hall->data['rent'] ?? 0);
        $pkg = !empty($data['package']) ? Record::query()->where('register', 'event_packages')->find($data['package']) : null;
        $data['head_price'] = $pkg ? (int) ($pkg->data['price_per_head'] ?? 0) : 0;
        return $data;
    }

    public function prepareBooking(array $data, ?Record $rec, User $by): array
    {
        if ($rec === null) {
            $data['number'] = $this->nextNumber();
            $data['status'] = 'tentative';
            return $this->snapshot($data);
        }
        if ((string) ($data['hall'] ?? '') !== (string) ($rec->data['hall'] ?? '') || (string) ($data['package'] ?? '') !== (string) ($rec->data['package'] ?? '')) {
            $data = $this->snapshot($data);
        }
        return $data;
    }

    /* ============================== totals ============================== */

    /** @return array<int,Record> */
    public function lines(Record $b): array
    {
        return Record::query()->where('register', 'event_lines')->where('data->booking', (string) $b->id)->orderBy('created_at')->get()->all();
    }

    public function linesTotal(Record $b): int
    {
        $sum = 0;
        foreach ($this->lines($b) as $l) {
            $sum += (int) $l->data['quantity'] * (int) $l->data['unit_price'];
        }
        return $sum;
    }

    public function total(Record $b): int
    {
        return (int) ($b->data['rent'] ?? 0) + (int) ($b->data['head_price'] ?? 0) * (int) ($b->data['guests'] ?? 0) + $this->linesTotal($b);
    }

    /** @return array<int,Record> */
    public function payments(Record $b): array
    {
        return Record::query()->where('register', 'event_payments')->where('data->booking', (string) $b->id)->orderBy('created_at')->get()->all();
    }

    public function paid(Record $b): int
    {
        $sum = 0;
        foreach ($this->payments($b) as $p) {
            $sum += (int) ($p->data['amount'] ?? 0);
        }
        return $sum;
    }

    public function balance(Record $b): int
    {
        return $this->total($b) - $this->paid($b);
    }

    /* ============================== event order lines ============================== */

    private function mustBeLive(Record $b): void
    {
        if (!in_array($b->data['status'] ?? '', ['tentative', 'confirmed'], true)) {
            $this->fail('This event is ' . ($b->data['status'] ?? '') . ': it cannot be changed.');
        }
    }

    public function addLine(Record $b, string $description, int $qty, int $unitPrice, ?Record $menuItem = null, ?User $by = null): Record
    {
        $this->mustBeLive($b);
        if ($menuItem) {
            $description = $description !== '' ? $description : $menuItem->title;
            $unitPrice = $unitPrice > 0 ? $unitPrice : (int) ($menuItem->data['price'] ?? 0);
        }
        $description = trim($description);
        if ($description === '' || mb_strlen($description) > 120) {
            $this->fail('Write what is ordered (up to 120 characters) or choose a dish.');
        }
        if ($qty < 1 || $qty > 99999) {
            $this->fail('The quantity must be a whole number from 1 to 99999.');
        }
        if ($unitPrice <= 0) {
            $this->fail('The price must be more than zero.');
        }
        return $this->make('event_lines', (string) $b->property_id, [
            'booking' => (string) $b->id, 'description' => $description, 'quantity' => $qty, 'unit_price' => $unitPrice, 'menu_item' => $menuItem ? (string) $menuItem->id : null,
        ], $description . ' x ' . $qty);
    }

    public function removeLine(Record $line): void
    {
        $b = Record::query()->where('register', 'event_bookings')->findOrFail($line->data['booking']);
        $this->mustBeLive($b);
        $line->delete();
        app(RecordService::class)->flushCache();
    }

    /* ============================== payments and status ============================== */

    public function pay(Record $b, int $amount, string $method, ?string $reference, User $by): Record
    {
        if (($b->data['status'] ?? '') === 'cancelled') {
            $this->fail('This event is cancelled: no payment can be taken.');
        }
        if (!in_array($method, self::METHODS, true)) {
            $this->fail('Choose how it was paid.');
        }
        if ($amount <= 0) {
            $this->fail('The payment must be more than zero.');
        }
        $left = $this->balance($b);
        if ($amount > $left) {
            $this->fail('Only ' . Money::format(max(0, $left), $this->money()) . ' is still to pay on this event.');
        }
        return $this->make('event_payments', (string) $b->property_id, [
            'booking' => (string) $b->id, 'date' => $this->today($by), 'amount' => $amount, 'method' => $method,
            'reference' => mb_substr(trim((string) $reference), 0, 120), 'by' => $this->name($by),
        ], ($b->data['number'] ?? '') . ' - ' . Money::format($amount, $this->money()));
    }

    public function confirm(Record $b): void
    {
        if (($b->data['status'] ?? '') !== 'tentative') {
            $this->fail('Only a tentative event can be confirmed.');
        }
        $this->touch($b, ['status' => 'confirmed'], 'event_bookings', 'confirmed');
    }

    public function cancel(Record $b): void
    {
        $this->mustBeLive($b);
        $this->touch($b, ['status' => 'cancelled'], 'event_bookings', 'cancelled');
    }

    public function complete(Record $b, ?User $by = null): void
    {
        if (($b->data['status'] ?? '') !== 'confirmed') {
            $this->fail('Only a confirmed event can be completed.');
        }
        if ((string) ($b->data['date'] ?? '') > $this->today($by)) {
            $this->fail('The event day has not come yet.');
        }
        $left = $this->balance($b);
        if ($left > 0) {
            $this->fail(Money::format($left, $this->money()) . ' is still unpaid: take the payment first.');
        }
        $this->touch($b, ['status' => 'completed'], 'event_bookings', 'completed');
    }

    /* ============================== enquiries ============================== */

    public function convertEnquiry(Record $enq, Record $hall, string $start, string $end, ?Record $package, User $by): Record
    {
        if (in_array($enq->data['status'] ?? '', ['won', 'lost'], true) || !empty($enq->data['booking'])) {
            $this->fail('This enquiry is already closed.');
        }
        $clean = [
            'hall' => (string) $hall->id, 'date' => (string) ($enq->data['date'] ?? ''), 'start' => $start, 'end' => $end,
            'guests' => $enq->data['guests'] ?? '', 'package' => $package ? (string) $package->id : '',
        ];
        if ($clean['date'] === '' || $clean['guests'] === '' || $clean['guests'] === null) {
            $this->fail('Fill in the wanted date and the number of guests on the enquiry first.');
        }
        try {
            $this->checkBooking($clean, null);
        } catch (ValidationException $e) {
            $this->fail((string) collect($e->errors())->flatten()->first());
        }
        return DB::transaction(function () use ($enq, $hall, $start, $end, $package, $by, $clean) {
            $data = $this->snapshot([
                'number' => $this->nextNumber(), 'name' => ucfirst((string) ($enq->data['event_type'] ?? 'event')) . ' - ' . $enq->title, 'client' => (string) $enq->title,
                'phone' => (string) ($enq->data['phone'] ?? ''), 'hall' => (string) $hall->id, 'date' => $clean['date'], 'start' => $start, 'end' => $end,
                'guests' => (int) $clean['guests'], 'package' => $package ? (string) $package->id : null, 'enquiry' => (string) $enq->id, 'status' => 'tentative',
            ]);
            $b = $this->make('event_bookings', (string) $hall->property_id, $data, $data['number'] . ' - ' . $data['name']);
            $this->touch($enq, ['status' => 'won', 'booking' => (string) $b->id], 'enquiries', 'converted');
            return $b;
        });
    }

    /* ============================== facts ============================== */

    public function facts(?User $by = null): array
    {
        $today = $this->today($by);
        return [
            'upcoming' => Record::query()->where('register', 'event_bookings')->whereIn('data->status', ['tentative', 'confirmed'])->where('data->date', '>=', $today)->count(),
            'enquiries' => Record::query()->where('register', 'enquiries')->whereIn('data->status', ['new', 'contacted', 'quoted'])->count(),
            'halls' => Record::query()->where('register', 'halls')->count(),
        ];
    }
}
