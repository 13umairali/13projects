<?php
// Dahiinn P8.S3 ID-0007 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use App\Support\Registers;
use App\Support\TenantContext;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Demo hotel extras (sub-phase 8.3): stock and purchasing, maintenance, housekeeping tasks, payroll and registration cards for "Meridian Grand Hotel".
 * The work goes through the same services as the screens (orders, receipts, bills, payments, work orders, payroll runs), so the numbers agree everywhere.
 * The services stamp "today" on what they do; the demo then moves those dates back to the day the event belongs to.
 * Every step is protected: a problem in one step is listed and the other steps still run.
 */
class DemoHotelExtras
{
    /** @var array<int,string> */
    public array $problems = [];
    /** @var array<string,int> */
    public array $counts = [];

    private $say;
    private User $owner;
    private string $pid = '';
    private string $today = '';
    private array $stores = [];      // index => Record
    private array $suppliers = [];   // index => Record
    private array $items = [];       // code => Record
    private array $itemSupplier = []; // code => supplier index
    private array $staffByName = [];  // name => Record
    private array $vendors = [];     // index => Record
    private array $assets = [];      // code => Record
    private array $rooms = [];       // number => Record
    private int $billNo = 0;

    public function __construct(private TenantContext $ctx, private RecordService $records)
    {
    }

    public function run(User $owner, string $pid, string $today, callable $say): void
    {
        $this->say = $say;
        $this->owner = $owner;
        $this->pid = $pid;
        $this->today = $today;
        $this->problems = [];
        $this->counts = [];
        mt_srand(20261116);

        $this->step('Staff and room lists', fn () => $this->load());
        $this->step('Stores, suppliers and stock items', fn () => $this->stockSetup());
        $this->step('Purchasing: orders, goods received, supplier bills and payments; daily stock use', fn () => $this->purchasingAndUse());
        $this->step('Purchase requests and orders waiting', fn () => $this->requestsAndOpenOrders());
        $this->step('Maintenance: vendors, assets, work orders and preventive schedules', fn () => $this->maintenance());
        $this->step('Housekeeping: tasks, inspections and linen', fn () => $this->housekeeping());
        $this->step('Registration cards of the guests', fn () => $this->registrationCards());
        $this->step('Payroll: contracts, leave, attendance and payroll runs', fn () => $this->payroll());
        $this->records->flushCache();
    }

    private function step(string $name, callable $fn): void
    {
        ($this->say)('  ' . $name . ' ...');
        try {
            $fn();
        } catch (\Throwable $e) {
            $this->problems[] = $name . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            ($this->say)('    PROBLEM: ' . $e->getMessage());
        }
    }

    private function count(string $k, int $n = 1): void
    {
        $this->counts[$k] = ($this->counts[$k] ?? 0) + $n;
    }

    private function mk(string $register, array $input): Record
    {
        $reg = Registers::get($register);
        $rec = $this->records->save($reg, null, $this->records->validate($reg, $input, true), $this->owner);
        $this->count($register);
        return $rec;
    }

    private function put(string $register, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        $rec->property_id = $this->pid;
        $rec->save();
        $this->count($register);
        return $rec;
    }

    /** Changes fields of a record (used to move a date back to the day the event belongs to). */
    private function patch(Record $rec, array $changes): Record
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        return $rec;
    }

    private function day(int $offset): string
    {
        return (new DateTimeImmutable($this->today, new DateTimeZone('UTC')))->modify(($offset >= 0 ? '+' : '') . $offset . ' day')->format('Y-m-d');
    }

    private function dec(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }

    private function pick(array $list)
    {
        return $list[mt_rand(0, count($list) - 1)];
    }

    private function find(string $register, string $key, string $value): ?Record
    {
        return Record::query()->where('register', $register)->where('data->' . $key, $value)->first();
    }

    private function load(): void
    {
        foreach (Record::query()->where('register', 'staff_members')->where('property_id', $this->pid)->get() as $s) {
            $this->staffByName[(string) ($s->data['name'] ?? '')] = $s;
            if (empty($s->data['status'])) {
                $this->patch($s, ['status' => 'active']);
            }
        }
        foreach (Record::query()->where('register', 'rooms')->where('property_id', $this->pid)->get() as $r) {
            $this->rooms[(string) $r->title] = $r;
        }
        if (!$this->staffByName) {
            throw new \RuntimeException('The staff register is empty: run the full demo first (php artisan Dahiinn:demo-hotel).');
        }
    }

    /* ============================== stock and purchasing ============================== */

    private function stockSetup(): void
    {
        foreach (DemoHotelExtrasData::STORES as $i => [$name, $kind, $loc]) {
            $this->stores[$i] = $this->mk('inv_stores', ['name' => $name, 'kind' => $kind, 'location' => $loc, 'active' => '1']);
        }
        foreach (DemoHotelExtrasData::SUPPLIERS as $i => [$name, $contact, $phone, $email, $address, $terms, $tax]) {
            $this->suppliers[$i] = $this->mk('suppliers', [
                'name' => $name, 'contact_person' => $contact, 'phone' => $phone, 'email' => $email, 'address' => $address,
                'payment_terms_days' => (string) $terms, 'tax_id' => $tax, 'active' => '1',
            ]);
        }
        foreach (DemoHotelExtrasData::ITEMS as [$code, $name, $cat, $unit, $level, $qty, $cost, $sup, $batches]) {
            $this->items[$code] = $this->mk('inv_items', [
                'code' => $code, 'name' => $name, 'category' => $cat, 'unit' => $unit, 'reorder_level' => (string) $level, 'reorder_qty' => (string) $qty,
                'cost' => $cost, 'track_batches' => $batches ? '1' : '', 'active' => '1',
            ]);
            $this->itemSupplier[$code] = $sup;
        }
    }

    private function itemsOf(int $supplier): array
    {
        $out = [];
        foreach (DemoHotelExtrasData::ITEMS as $row) {
            if ($row[7] === $supplier) {
                $out[] = $row;
            }
        }
        return $out;
    }

    private function storeOf(int $supplier): Record
    {
        return $this->stores[DemoHotelExtrasData::SUPPLIERS[$supplier][7]];
    }

    /** Moves the dates of the stock moves written for a reference back to the real day. */
    private function redateMoves(string $reference, string $date, ?string $itemId = null): void
    {
        foreach (Record::query()->where('register', 'stock_moves')->where('data->reference', $reference)->get() as $m) {
            if ($itemId !== null && (string) ($m->data['item'] ?? '') !== $itemId) {
                continue;
            }
            $this->patch($m, ['date' => $date]);
        }
    }

    /**
     * One order, the same steps as the screens: draft, lines, send for approval, approve, receive. Returns the order (received).
     * @param float $factor share of the reorder quantity ordered
     */
    private function orderReceived(int $supplier, int $orderDay, int $receiveDay, float $factor, bool $partial = false): Record
    {
        $svc = app(PurchasingService::class);
        $po = $this->mk('purchase_orders', [
            'supplier' => (string) $this->suppliers[$supplier]->id, 'store' => (string) $this->storeOf($supplier)->id,
            'order_date' => $this->day($orderDay), 'expected_date' => $this->day($receiveDay),
        ]);
        $po = $po->refresh();
        $qtys = [];
        $batches = [];
        $lines = [];
        foreach ($this->itemsOf($supplier) as $row) {
            $item = $this->items[$row[0]];
            $qty = max(1, (int) round($row[5] * $factor));
            $line = $svc->addLine($po, $item, $qty, Money::toMinor($row[6], 'USD'), $this->owner);
            $this->count('po_lines');
            $lines[] = $line;
            $qtys[(string) $line->id] = $partial ? max(1, intdiv($qty, 2)) : $qty;
            if ($row[8]) {
                $batches[(string) $line->id] = ['batch' => 'B' . date('md', strtotime($this->day($receiveDay))) . '-' . $row[0], 'expiry' => $this->day(mt_rand(12, 28))];
            }
        }
        $po->refresh();
        $svc->submit($po);
        $po->refresh();
        $svc->approve($po, $this->owner);
        $po->refresh();
        $this->patch($po, ['approved_on' => $this->day($orderDay + 1)]);
        $gr = $svc->receive($po->refresh(), $qtys, $batches, 'Delivery note ' . strtoupper(substr(md5($po->id . $supplier), 0, 6)), $this->owner);
        $this->count('goods_receipts');
        $this->patch($gr, ['date' => $this->day($receiveDay)]);
        $this->redateMoves('Order ' . $po->data['number'], $this->day($receiveDay));
        return $po->refresh();
    }

    /** The supplier bill of a received order and its payments. */
    private function billAndPay(Record $po, int $supplier, int $receiveDay, string $mode): void
    {
        $svc = app(PurchasingService::class);
        $value = $svc->receivedValue($po);
        if ($value <= 0) {
            return;
        }
        $initials = strtoupper(preg_replace('/[^A-Za-z]/', '', substr((string) DemoHotelExtrasData::SUPPLIERS[$supplier][0], 0, 3)));
        $bill = $this->mk('supplier_bills', [
            'supplier' => (string) $this->suppliers[$supplier]->id, 'bill_number' => $initials . '-' . sprintf('%05d', 4100 + (++$this->billNo)), 'po' => (string) $po->id,
            'bill_date' => $this->day($receiveDay), 'amount' => $this->dec($value),
        ]);
        $terms = (int) DemoHotelExtrasData::SUPPLIERS[$supplier][5];
        $methods = ['bank', 'bank', 'card', 'cheque'];
        if ($mode === 'paid' || $mode === 'partial') {
            $amount = $mode === 'paid' ? $value : (int) round($value * 0.5);
            $when = min(0, $receiveDay + max(2, intdiv($terms, 2)));
            $pay = $svc->pay($bill->refresh(), $amount, $this->pick($methods), 'PAY-' . mt_rand(100000, 999999), $this->owner);
            $this->count('supplier_payments');
            $this->patch($pay, ['date' => $this->day($when)]);
        }
    }

    private function purchasingAndUse(): void
    {
        $svc = app(PurchasingService::class);
        $stock = app(StockService::class);
        $waves = [[-16, 2.0, 'A'], [-9, 1.0, 'B'], [-3, 0.6, 'C']];
        $events = [];
        foreach ($waves as [$recv, $factor, $w]) {
            foreach (array_keys($this->suppliers) as $s) {
                if ($w === 'C' && $s % 2 === 1) {
                    continue;      // only half of the suppliers deliver in the last wave
                }
                $events[$recv][] = [$s, $factor, $w];
            }
        }
        $received = 0;
        for ($d = -16; $d <= 0; $d++) {
            foreach ($events[$d] ?? [] as [$s, $factor, $w]) {
                try {
                    $po = $this->orderReceived($s, $d - 2, $d, $factor);
                    $mode = $w === 'A' ? 'paid' : ($w === 'B' ? ['paid', 'partial', 'unpaid'][$s % 3] : 'unpaid');
                    $this->billAndPay($po, $s, $d, $mode);
                    $received++;
                } catch (\Throwable $e) {
                    $this->problems[] = 'Order from ' . DemoHotelExtrasData::SUPPLIERS[$s][0] . ' (wave ' . $w . '): ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
                }
            }
            if ($d >= -14) {
                $this->dailyUse($d, $stock);
            }
        }
        ($this->say)('    ' . $received . ' orders were received and billed.');
        $this->runLow($stock);
    }

    /** What the departments take out of the stores on one day (every item every second day). */
    private function dailyUse(int $day, StockService $stock): void
    {
        $why = [0 => 'Front office and admin', 1 => 'Kitchen production', 2 => 'Housekeeping rooms', 3 => 'Bar service', 4 => 'Maintenance jobs'];
        $i = 0;
        foreach (DemoHotelExtrasData::ITEMS as $row) {
            $i++;
            if (($i + $day) % 2 !== 0) {
                continue;
            }
            try {
                $item = $this->items[$row[0]];
                $store = $this->stores[DemoHotelExtrasData::SUPPLIERS[$row[7]][7]];
                $have = $stock->onHand($item, $store);
                $qty = (int) round($row[5] * 0.035 * (mt_rand(60, 140) / 100));
                $qty = min(max(1, $qty), (int) floor($have * 0.4));
                if ($qty < 1) {
                    continue;
                }
                $ref = $why[DemoHotelExtrasData::SUPPLIERS[$row[7]][7]] . ' ' . $this->day($day);
                $stock->issue($item, $store, $qty, $ref, $this->owner);
                $this->redateMoves($ref, $this->day($day), (string) $item->id);
                $this->count('stock_issues');
            } catch (\Throwable $e) {
                $this->problems[] = 'Stock use ' . $row[0] . ' ' . $this->day($day) . ': ' . $e->getMessage();
            }
        }
    }

    /** A few items are taken down below their reorder level, so the low-stock alerts and purchase requests have something to show. */
    private function runLow(StockService $stock): void
    {
        foreach (['FD-012', 'BV-002', 'LN-005', 'MT-005', 'HK-003'] as $code) {
            try {
                $item = $this->items[$code];
                $store = $this->stores[DemoHotelExtrasData::SUPPLIERS[$this->itemSupplier[$code]][7]];
                $have = $stock->onHand($item, $store);
                $level = (int) $item->data['reorder_level'];
                if ($have > $level - 1) {
                    $ref = 'Heavy use this week';
                    $stock->issue($item, $store, $have - ($level - 2), $ref, $this->owner);
                    $this->redateMoves($ref, $this->day(-1), (string) $item->id);
                }
            } catch (\Throwable $e) {
                $this->problems[] = 'Low stock ' . $code . ': ' . $e->getMessage();
            }
        }
    }

    private function requestsAndOpenOrders(): void
    {
        $svc = app(PurchasingService::class);
        $storeOf = fn (string $code) => $this->stores[DemoHotelExtrasData::SUPPLIERS[$this->itemSupplier[$code]][7]];
        $mkReq = function (string $code, int $qty, string $why, int $needed) use ($storeOf) {
            return $this->mk('purchase_requests', [
                'item' => (string) $this->items[$code]->id, 'quantity' => (string) $qty, 'store' => (string) $storeOf($code)->id, 'needed_by' => $this->day($needed), 'reason' => $why,
            ]);
        };
        try {
            $mkReq('FD-012', 30, 'Salmon is running low before the weekend banquet.', 3);
            $mkReq('HK-003', 50, 'Disinfectant is below the reorder level.', 5);
            $a = $mkReq('MT-005', 12, 'Spare lock cylinders for guest room doors.', 7);
            $svc->decideRequest($a->refresh(), true, null, $this->owner);
            $b = $mkReq('BV-002', 24, 'Whisky for the bar and the Saturday events.', 4);
            $svc->decideRequest($b->refresh(), true, null, $this->owner);
            $svc->requestToOrder($b->refresh(), $this->suppliers[3], $this->owner);
            $c = $mkReq('LN-005', 40, 'More bathrobes for the suites.', 14);
            $svc->decideRequest($c->refresh(), false, 'Budget: wait for the next quarter.', $this->owner);
        } catch (\Throwable $e) {
            $this->problems[] = 'Purchase requests: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
        }

        // orders in every state: approved (waiting for the delivery), submitted, draft, partly received, cancelled
        $open = [[1, 'approved'], [4, 'submitted'], [7, 'draft'], [5, 'partial'], [8, 'cancelled']];
        foreach ($open as [$s, $state]) {
            try {
                if ($state === 'partial') {
                    $po = $this->orderReceived($s, -3, -1, 0.5, true);
                    $this->patch($po, ['status' => 'partial']);
                    continue;
                }
                $po = $this->mk('purchase_orders', [
                    'supplier' => (string) $this->suppliers[$s]->id, 'store' => (string) $this->storeOf($s)->id, 'order_date' => $this->day($state === 'draft' ? 0 : -2), 'expected_date' => $this->day($state === 'approved' ? 1 : 4),
                ]);
                foreach (array_slice($this->itemsOf($s), 0, 4) as $row) {
                    $svc->addLine($po->refresh(), $this->items[$row[0]], max(1, (int) round($row[5] * 0.5)), Money::toMinor($row[6], 'USD'), $this->owner);
                    $this->count('po_lines');
                }
                if ($state !== 'draft') {
                    $svc->submit($po->refresh());
                }
                if ($state === 'approved') {
                    $svc->approve($po->refresh(), $this->owner);
                }
                if ($state === 'cancelled') {
                    $svc->cancel($po->refresh());
                }
            } catch (\Throwable $e) {
                $this->problems[] = 'Order (' . $state . ') ' . DemoHotelExtrasData::SUPPLIERS[$s][0] . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            }
        }
        $this->records->flushCache();
    }

    /* ============================== maintenance ============================== */

    private function maintenance(): void
    {
        $svc = app(MaintenanceService::class);
        foreach (DemoHotelExtrasData::VENDORS as $i => [$name, $trade, $contact, $phone, $email, $until]) {
            $this->vendors[$i] = $this->mk('maintenance_vendors', [
                'name' => $name, 'trade' => $trade, 'contact' => $contact, 'phone' => $phone, 'email' => $email, 'contract_until' => $this->day($until), 'status' => 'active',
            ]);
        }
        foreach (DemoHotelExtrasData::ASSETS as [$code, $name, $cat, $loc, $room, $make, $serial, $vendor, $bought, $warranty, $status]) {
            try {
                $input = [
                    'code' => $code, 'name' => $name, 'category' => $cat, 'location' => $loc, 'make_model' => $make, 'serial' => $serial, 'vendor' => (string) $this->vendors[$vendor]->id,
                    'purchase_date' => $this->day($bought), 'status' => $status,
                ];
                if ($warranty !== null) {
                    $input['warranty_until'] = $this->day($warranty);
                }
                if ($room !== '' && isset($this->rooms[$room])) {
                    $input['room'] = (string) $this->rooms[$room]->id;
                }
                $this->assets[$code] = $this->mk('assets', $input);
            } catch (\Throwable $e) {
                $this->problems[] = 'Asset ' . $code . ': ' . $e->getMessage();
            }
        }
        $schedules = [];
        foreach (DemoHotelExtrasData::SCHEDULES as [$title, $asset, $freq, $start, $check, $vendor]) {
            try {
                $schedules[] = $this->mk('pm_schedules', [
                    'title' => $title, 'asset' => (string) $this->assets[$asset]->id, 'frequency' => $freq, 'start_date' => $this->day($start), 'checklist' => $check,
                    'vendor' => (string) $this->vendors[$vendor]->id, 'status' => 'active',
                ]);
            } catch (\Throwable $e) {
                $this->problems[] = 'Preventive schedule ' . $title . ': ' . $e->getMessage();
            }
        }

        foreach (DemoHotelExtrasData::WORK_ORDERS as [$title, $details, $prio, $trade, $asset, $room, $place, $by, $rep, $due, $vendor, $tech, $state, $cost, $text, $startDay, $doneDay]) {
            try {
                $input = [
                    'title' => $title, 'description' => $details, 'priority' => $prio, 'category' => $trade, 'reported_by' => $by, 'reported_on' => $this->day($rep), 'due_date' => $this->day($due),
                ];
                if ($asset !== '' && isset($this->assets[$asset])) {
                    $input['asset'] = (string) $this->assets[$asset]->id;
                }
                if ($room !== '' && isset($this->rooms[$room])) {
                    $input['room'] = (string) $this->rooms[$room]->id;
                }
                if ($place !== '') {
                    $input['location'] = $place;
                }
                if ($vendor !== null) {
                    $input['vendor'] = (string) $this->vendors[$vendor]->id;
                }
                if ($tech !== '' && isset($this->staffByName[$tech])) {
                    $input['technician'] = (string) $this->staffByName[$tech]->id;
                }
                $wo = $this->mk('work_orders', $input);
                if ($state === 'open') {
                    continue;
                }
                if ($state === 'cancelled') {
                    $svc->woCancel($wo->refresh(), $text, $this->owner);
                    continue;
                }
                $svc->woStart($wo->refresh(), $this->owner);
                $this->patch($wo->refresh(), ['started_on' => $this->day($startDay)]);
                if ($state === 'on_hold') {
                    $svc->woHold($wo->refresh(), $text, $this->owner);
                } elseif ($state === 'completed') {
                    $svc->woComplete($wo->refresh(), $text, $cost, $this->owner);
                    $this->patch($wo->refresh(), ['completed_on' => $this->day($doneDay)]);
                }
            } catch (\Throwable $e) {
                $this->problems[] = 'Work order "' . $title . '": ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            }
        }
        // the schedules that are due now get their work orders, as the "make work orders" button does
        try {
            $n = $svc->makeAllDue($this->owner);
            $this->count('work_orders', $n);
            ($this->say)('    ' . $n . ' work orders made from preventive schedules that are due.');
        } catch (\Throwable $e) {
            $this->problems[] = 'Preventive work orders: ' . $e->getMessage();
        }
        $this->records->flushCache();
    }

    /* ============================== housekeeping ============================== */

    private function stamp(int $dayOffset, int $hour): string
    {
        return $this->day($dayOffset) . 'T' . sprintf('%02d:%02d', $hour, mt_rand(0, 59));
    }

    private function housekeeping(): void
    {
        $rooms = $this->rooms;
        $names = DemoHotelExtrasData::ATTENDANTS;
        $made = 0;
        // finished tasks of the last six days: a cleaning for every departure, turndown for a share of the in-house rooms
        foreach (Record::query()->where('register', 'reservations')->where('property_id', $this->pid)->whereIn('data->status', ['checked_out', 'checked_in'])->get() as $r) {
            $d = (array) $r->data;
            $room = (string) ($d['room'] ?? '');
            if ($room === '') {
                continue;
            }
            $roomRec = Record::query()->where('register', 'rooms')->find($room);
            if (!$roomRec) {
                continue;
            }
            if (($d['status'] ?? '') === 'checked_out' && (string) ($d['check_out'] ?? '') >= $this->day(-6) && (string) ($d['check_out'] ?? '') < $this->today) {
                $dayOff = (int) round((strtotime((string) $d['check_out']) - strtotime($this->today)) / 86400);
                $this->doneTask($roomRec, 'cleaning', 'normal', $this->pick($names), $dayOff, 'After departure of ' . ($d['guest_name'] ?? 'the guest'));
                $made++;
            }
            if (($d['status'] ?? '') === 'checked_in' && mt_rand(0, 100) < 40) {
                $this->doneTask($roomRec, 'turndown', 'low', $this->pick($names), -1, 'Evening turndown');
                $made++;
            }
        }
        // tasks for today: cleaning for dirty rooms, turndown for the guests in the house, deep clean, inspections
        $svc = app(HousekeepingService::class);
        foreach (Record::query()->where('register', 'rooms')->where('property_id', $this->pid)->get() as $room) {
            $st = (string) ($room->data['status'] ?? '');
            try {
                if ($st === 'dirty') {
                    $t = $this->mk('hk_tasks', ['room' => (string) $room->id, 'task_type' => 'cleaning', 'priority' => 'high', 'assigned_to' => $this->pick($names), 'due' => $this->today, 'notes' => 'Departure today']);
                    if (mt_rand(0, 100) < 40) {
                        $svc->taskStart($t->refresh());
                    }
                    $made++;
                } elseif ($st === 'clean' && mt_rand(0, 100) < 35) {
                    $this->mk('hk_tasks', ['room' => (string) $room->id, 'task_type' => 'turndown', 'priority' => 'low', 'assigned_to' => $this->pick($names), 'due' => $this->today, 'notes' => 'Turndown service at 18:00']);
                    $made++;
                } elseif ($st === 'inspected' && mt_rand(0, 100) < 8) {
                    $this->mk('hk_tasks', ['room' => (string) $room->id, 'task_type' => 'deep_clean', 'priority' => 'normal', 'assigned_to' => $this->pick($names), 'due' => $this->day(mt_rand(1, 3)), 'notes' => 'Monthly deep clean: carpets and curtains']);
                    $made++;
                }
            } catch (\Throwable $e) {
                $this->problems[] = 'Housekeeping task room ' . $room->title . ': ' . $e->getMessage();
            }
        }
        ($this->say)('    ' . $made . ' housekeeping tasks.');

        // inspections of the last days: most pass, a few fail with a note
        $keys = array_keys($rooms);
        $fails = ['Dust on the headboard and under the bed.', 'Bathroom mirror has marks.', 'Missing second pair of slippers and one towel.'];
        for ($i = 0; $i < 26; $i++) {
            try {
                $num = (string) $keys[($i * 5) % count($keys)];
                $fail = $i % 9 === 4;
                $day = -mt_rand(0, 6);
                $this->put('inspections', [
                    'room' => (string) $rooms[$num]->id, 'date' => $this->day($day), 'result' => $fail ? 'fail' : 'pass',
                    'cleanliness' => $fail ? 3 : mt_rand(4, 5), 'bathroom' => $fail ? 3 : mt_rand(4, 5), 'bedding' => mt_rand(4, 5), 'amenities' => $fail ? 4 : mt_rand(4, 5),
                    'notes' => $fail ? $fails[$i % 3] : '', 'inspector' => (string) ($this->staffByName['Maria Santos']->data['name'] ?? 'Maria Santos'),
                ], 'Room ' . $rooms[$num]->title . ' - ' . $this->day($day));
            } catch (\Throwable $e) {
                $this->problems[] = 'Inspection: ' . $e->getMessage();
            }
        }
        foreach (DemoHotelExtrasData::LINEN as [$item, $par, $clean, $use, $laundry, $damaged]) {
            try {
                $this->mk('linen_stock', ['item' => $item, 'par_level' => (string) $par, 'in_stock' => (string) $clean, 'in_use' => (string) $use, 'in_laundry' => (string) $laundry, 'damaged' => (string) $damaged]);
            } catch (\Throwable $e) {
                $this->problems[] = 'Linen ' . $item . ': ' . $e->getMessage();
            }
        }
    }

    private function doneTask(Record $room, string $type, string $prio, string $who, int $dayOffset, string $note): void
    {
        $t = $this->put('hk_tasks', [
            'room' => (string) $room->id, 'task_type' => $type, 'priority' => $prio, 'assigned_to' => $who, 'due' => $this->day($dayOffset), 'notes' => $note,
            'status' => 'done', 'completed_at' => $this->stamp($dayOffset, $type === 'turndown' ? mt_rand(18, 20) : mt_rand(11, 15)),
        ], 'Room ' . $room->title . ' - ' . $type);
        unset($t);
    }

    /* ============================== registration cards ============================== */

    private function registrationCards(): void
    {
        $reg = Registers::get('registration_cards');
        $guestNames = Record::query()->where('register', 'guests')->pluck('title')->all();
        $made = 0;
        foreach (Record::query()->where('register', 'reservations')->where('property_id', $this->pid)->whereIn('data->status', ['checked_in', 'checked_out'])->get() as $r) {
            try {
                $d = (array) $r->data;
                $exists = Record::query()->where('register', 'registration_cards')->where('data->reservation', (string) $r->id)->exists();
                if ($exists) {
                    continue;
                }
                $g = Record::query()->where('register', 'guests')->find($d['guest'] ?? '');
                $gd = $g ? (array) $g->data : [];
                $arrived = substr((string) ($d['arrived_at'] ?? $d['check_in'] ?? $this->today), 0, 10);
                $input = [
                    'guest_name' => (string) ($d['guest_name'] ?? $gd['full_name'] ?? 'Guest'), 'nationality' => (string) ($gd['nationality'] ?? 'US'),
                    'id_type' => (string) ($gd['id_type'] ?? 'passport'), 'id_number' => (string) ($gd['id_number'] ?? ('P' . mt_rand(1000000, 9999999))),
                    'address' => trim((string) ($gd['city'] ?? '')) !== '' ? (string) $gd['city'] : 'Not given', 'purpose' => $this->pick(DemoHotelExtrasData::PURPOSES),
                    'signed_name' => (string) ($d['guest_name'] ?? $gd['full_name'] ?? 'Guest'), 'signed_on' => $arrived,
                ];
                if ((int) ($d['adults'] ?? 1) > 1 && $guestNames) {
                    $input['companions'] = (string) $this->pick($guestNames);
                }
                if (mt_rand(0, 100) < 20) {
                    $input['vehicle'] = strtoupper(chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)) . chr(mt_rand(65, 90))) . '-' . mt_rand(1000, 9999);
                }
                $card = $this->records->save($reg, null, $this->records->validate($reg, $input, true), $this->owner);
                $this->patch($card, ['reservation' => (string) $r->id]);
                $this->count('registration_cards');
                $made++;
            } catch (\Throwable $e) {
                $this->problems[] = 'Registration card (' . ($r->data['guest_name'] ?? '?') . '): ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            }
        }
        ($this->say)('    ' . $made . ' registration cards for in-house and departed guests.');
    }

    /* ============================== payroll ============================== */

    private function payroll(): void
    {
        $acc = app(AccountingService::class);
        $hr = app(HrService::class);
        $people = app(HrPeopleService::class);

        // chart of accounts and an opening balance in the bank, so the payroll can be posted and paid
        $acc->seedChart();
        $bank = $acc->accountByCode('1010');
        $capital = $acc->accountByCode('3900');
        if ($bank && $capital) {
            $acc->post('journal', $this->day(-75), 'Opening balance', [
                ['account' => (string) $bank->id, 'debit' => 60000000, 'memo' => 'Opening bank balance'],
                ['account' => (string) $capital->id, 'credit' => 60000000, 'memo' => 'Opening balance equity'],
            ], 'OPEN-0001', $this->owner, [], $this->pid);
        }

        // contracts for everyone: permanent, active from the joining day
        $staff = Record::query()->where('register', 'staff_members')->where('property_id', $this->pid)->get();
        foreach ($staff as $s) {
            try {
                $join = (string) ($s->data['join_date'] ?? $this->day(-365));
                $kind = ((string) $s->data['join_date'] ?? '') > $this->day(-200) ? 'probation' : 'permanent';
                $input = [
                    'staff' => (string) $s->id, 'kind' => $kind, 'start_date' => $join, 'salary' => $this->dec((int) $s->data['salary']), 'hours_per_week' => '40',
                    'terms' => 'Standard hotel employment terms. Salary is paid monthly in arrears.',
                ];
                if ($kind === 'probation') {
                    $input['end_date'] = date('Y-m-d', strtotime($join . ' +6 month'));
                    $input['probation_months'] = '6';
                }
                $c = $this->mk('contracts', $input);
                $hr->contractActivate($c->refresh(), $this->owner);
            } catch (\Throwable $e) {
                $this->problems[] = 'Contract ' . ($s->data['name'] ?? '') . ': ' . $e->getMessage();
            }
        }

        // leave: a few approved requests in the past month (one unpaid, which the payroll takes off)
        $leaves = [['Grace Wanjiku', 'annual', -25, -22], ['Samuel Adeyemi', 'sick', -18, -17], ['Tendai Moyo', 'unpaid', -12, -10], ['Isabella Rossi', 'annual', -9, -6], ['Hannah Mueller', 'casual', -4, -4]];
        foreach ($leaves as [$name, $kind, $from, $to]) {
            try {
                if (!isset($this->staffByName[$name]) || substr($this->day($from), 0, 4) !== substr($this->day($to), 0, 4)) {
                    continue;
                }
                $l = $this->mk('leaves', ['staff' => (string) $this->staffByName[$name]->id, 'kind' => $kind, 'from_date' => $this->day($from), 'to_date' => $this->day($to), 'reason' => 'Planned time away']);
                $people->leaveDecide($l->refresh(), 'approved', 'Approved by the manager', $this->owner);
            } catch (\Throwable $e) {
                $this->problems[] = 'Leave ' . $name . ': ' . $e->getMessage();
            }
        }

        // attendance from the start of last month until yesterday (a day off in seven, a few late arrivals and absences)
        $firstOfPrev = date('Y-m-01', strtotime($this->today . ' -1 month'));
        $from = (int) round((strtotime($firstOfPrev) - strtotime($this->today)) / 86400);
        $rows = 0;
        $i = 0;
        $leaveDays = [];
        foreach (Record::query()->where('register', 'leaves')->where('data->status', 'approved')->get() as $lv) {
            $leaveDays[(string) ($lv->data['staff'] ?? '')][] = [(string) $lv->data['from_date'], (string) $lv->data['to_date']];
        }
        foreach ($staff as $s) {
            $i++;
            $dept = (string) ($s->data['department'] ?? 'other');
            [$in, $out] = DemoHotelExtrasData::HOURS[$dept] ?? ['09:00', '17:00'];
            for ($off = $from; $off < 0; $off++) {
                $date = $this->day($off);
                $join = (string) ($s->data['join_date'] ?? '');
                if ($join !== '' && $date < $join) {
                    continue;
                }
                $status = 'present';
                $cin = $in;
                $cout = $out;
                $note = '';
                $r = mt_rand(0, 100);
                if ((($off + $i) % 7 + 7) % 7 === 0) {
                    $status = 'off';
                } elseif (array_filter($leaveDays[(string) $s->id] ?? [], fn ($x) => $x[0] <= $date && $x[1] >= $date)) {
                    $status = 'leave';
                } elseif ($r < 2) {
                    $status = 'absent';
                } elseif ($r < 9) {
                    $status = 'late';
                    $cin = date('H:i', strtotime($in) + mt_rand(15, 40) * 60);
                    $note = 'Late arrival';
                }
                if (in_array($status, ['absent', 'leave', 'off'], true)) {
                    $cin = '';
                    $cout = '';
                }
                $mins = ($cin !== '' && $cout !== '') ? ((int) substr($cout, 0, 2) * 60 + (int) substr($cout, 3, 2)) - ((int) substr($cin, 0, 2) * 60 + (int) substr($cin, 3, 2)) : 0;
                $this->put('attendance', ['staff' => (string) $s->id, 'date' => $date, 'status' => $status, 'check_in' => $cin, 'check_out' => $cout, 'notes' => $note, 'name' => (string) $s->data['name'], 'minutes' => $mins], $s->data['name'] . ' - ' . $date);
                $rows++;
            }
        }
        ($this->say)('    ' . $rows . ' attendance days.');

        // payroll: two months paid, this month calculated and waiting for approval
        $bankId = $bank ? (string) $bank->id : '';
        foreach ([[-2, 'paid'], [-1, 'paid'], [0, 'calculated']] as [$m, $state]) {
            try {
                $month = date('Y-m', strtotime($firstOfPrev . ' ' . sprintf('%+d', $m + 1) . ' month'));
                if ($m === 0) {
                    $month = substr($this->today, 0, 7);
                }
                $run = $this->mk('payroll_runs', ['month' => $month]);
                $people->runCalculate($run->refresh(), $this->owner);
                if ($state === 'calculated') {
                    continue;
                }
                $slips = $people->payslipsOf($run->refresh());
                foreach (array_slice($slips, 0, 3) as $k => $p) {
                    $people->payslipAdjust($p, ['200.00', '150.00', '120.00'][$k], '', 'Performance bonus', $this->owner);
                }
                $people->runApprove($run->refresh(), $this->owner);
                $last = date('Y-m-t', strtotime($month . '-01'));
                $people->runPay($run->refresh(), $bankId, min($this->today, date('Y-m-d', strtotime($last . ' +1 day'))), $this->owner);
            } catch (\Throwable $e) {
                $this->problems[] = 'Payroll run ' . $m . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            }
        }
    }

    /* ============================== summary ============================== */

    /** What the extras added, counted from the records. */
    public function verify(): array
    {
        $c = fn (string $r) => Record::query()->where('register', $r)->count();
        $po = fn (string $s) => Record::query()->where('register', 'purchase_orders')->where('data->status', $s)->count();
        $owed = 0;
        $billed = 0;
        foreach (Record::query()->where('register', 'supplier_bills')->get(['data']) as $b) {
            $billed += (int) ($b->data['amount'] ?? 0);
            $owed += max(0, (int) ($b->data['amount'] ?? 0) - (int) ($b->data['paid'] ?? 0));
        }
        $payroll = 0;
        foreach (Record::query()->where('register', 'payroll_runs')->whereIn('data->status', ['approved', 'paid'])->get(['data']) as $p) {
            $payroll += (int) ($p->data['total'] ?? 0);
        }
        $stockValue = 0;
        $stock = app(StockService::class);
        foreach (Record::query()->where('register', 'inv_items')->get() as $it) {
            $stockValue += $stock->onHand($it) * (int) ($it->data['cost'] ?? 0);
        }
        $fmt = fn (int $m) => Money::format($m, 'USD');
        return [
            ['Stores', $c('inv_stores')], ['Stock items', $c('inv_items')], ['Stock movements', $c('stock_moves')], ['Stock on hand (USD at cost)', $fmt($stockValue)],
            ['Suppliers', $c('suppliers')], ['Purchase requests', $c('purchase_requests')], ['Purchase orders', $c('purchase_orders')],
            ['  received', $po('received')], ['  partly received', $po('partial')], ['  approved (waiting)', $po('approved')], ['  submitted', $po('submitted')], ['  draft', $po('draft')], ['  cancelled', $po('cancelled')],
            ['Goods receipts', $c('goods_receipts')], ['Supplier bills', $c('supplier_bills')], ['  billed (USD)', $fmt($billed)], ['  still owed (USD)', $fmt($owed)], ['Supplier payments', $c('supplier_payments')],
            ['Maintenance vendors', $c('maintenance_vendors')], ['Assets', $c('assets')], ['Work orders', $c('work_orders')],
            ['  open', Record::query()->where('register', 'work_orders')->where('data->status', 'open')->count()], ['  in progress', Record::query()->where('register', 'work_orders')->where('data->status', 'in_progress')->count()],
            ['  on hold', Record::query()->where('register', 'work_orders')->where('data->status', 'on_hold')->count()], ['  completed', Record::query()->where('register', 'work_orders')->where('data->status', 'completed')->count()],
            ['Preventive schedules', $c('pm_schedules')], ['Housekeeping tasks', $c('hk_tasks')], ['Room inspections', $c('inspections')], ['Linen items', $c('linen_stock')],
            ['Registration cards', $c('registration_cards')], ['Contracts', $c('contracts')], ['Leave requests', $c('leaves')], ['Attendance days', $c('attendance')],
            ['Payroll runs', $c('payroll_runs')], ['Payslips', $c('payslips')], ['Payroll approved or paid (USD)', $fmt($payroll)],
        ];
    }
}
