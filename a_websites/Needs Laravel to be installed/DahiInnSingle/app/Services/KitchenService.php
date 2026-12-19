<?php
// Dahiinn P3.S5 ID-0006 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Kitchen & Restaurant.
 *
 *  - Order types: dine_in (a free table), room_service (a room with a guest), take_away (customer name), delivery (name, phone, address).
 *  - A dish line goes draft -> new (sent to the kitchen) -> preparing -> ready -> served. A line can be cancelled until it is ready.
 *  - When a dish becomes READY the ingredients of its recipe are taken out of the recipe's store (Inventory & Stores). Stock is never made
 *    negative: an ingredient that is not in stock is NOT taken out and is written on the line as a shortage (shown in the food cost report).
 *  - Recipe quantities are whole numbers in the stock unit of the ingredient (so use grams or pieces for small amounts).
 *  - An order is settled only when every dish is served: cash, card or (room service only) charged to the room folio, window A, category food.
 *  - Waste: an ingredient is written off the stock (an adjustment); a dish is written off at its recipe cost (its ingredients are already out).
 */
class KitchenService
{
    public const TYPES = ['dine_in', 'room_service', 'take_away', 'delivery'];
    public const REASONS = ['spoiled', 'expired', 'burnt', 'dropped', 'returned', 'other'];

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    private function name(?User $by): string
    {
        return (string) ($by->name ?? $by->user_code ?? '');
    }

    public function blockForm(array $clean, ?Record $ignore): void
    {
        throw ValidationException::withMessages(['property' => 'These records are made by the program (POS orders, recipe lines, waste), not typed in here.']);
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
        foreach (Record::query()->withTrashed()->where('register', 'rest_orders')->get(['data']) as $r) {
            if (preg_match('/(\d+)$/', (string) ($r->data['number'] ?? ''), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return 'RO' . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    /* ============================== recipes ============================== */

    public function checkRecipe(array $clean, ?Record $existing): void
    {
        $store = Record::query()->where('register', 'inv_stores')->find($clean['store'] ?? '');
        if (!$store || ($store->data['active'] ?? true) === false) {
            throw ValidationException::withMessages(['store' => 'Choose the active store the ingredients are taken from.']);
        }
    }

    /** @return array<int,Record> */
    public function recipeLines(Record $recipe): array
    {
        return Record::query()->where('register', 'recipe_lines')->where('data->recipe', (string) $recipe->id)->get()->all();
    }

    public function addRecipeLine(Record $recipe, Record $item, int $qty): Record
    {
        if ($qty < 1 || $qty > 1000000) {
            $this->fail('The quantity must be a whole number from 1 to 1000000 (in the stock unit of the item: use grams or pieces).');
        }
        if (($item->data['active'] ?? true) === false) {
            $this->fail('The item ' . $item->title . ' is not active.');
        }
        if ((string) $item->property_id !== (string) $recipe->property_id) {
            $this->fail('The item belongs to another hotel than this recipe.');
        }
        foreach ($this->recipeLines($recipe) as $l) {
            if ((string) $l->data['item'] === (string) $item->id) {
                $this->fail($item->title . ' is already in this recipe: remove the line first to change it.');
            }
        }
        return $this->make('recipe_lines', (string) $recipe->property_id, ['recipe' => (string) $recipe->id, 'item' => (string) $item->id, 'quantity' => $qty], $recipe->title . ' - ' . $item->title);
    }

    public function removeRecipeLine(Record $line): void
    {
        $line->delete();
        app(RecordService::class)->flushCache();
    }

    public function recipeOf(Record $menuItem): ?Record
    {
        return Record::query()->where('register', 'recipes')->where('data->menu_item', (string) $menuItem->id)->first();
    }

    /** Cost of one portion (minor units), from the last cost of the ingredients. */
    public function portionCost(Record $menuItem): int
    {
        $recipe = $this->recipeOf($menuItem);
        if (!$recipe) {
            return 0;
        }
        $sum = 0;
        foreach ($this->recipeLines($recipe) as $l) {
            $item = Record::query()->where('register', 'inv_items')->find($l->data['item']);
            $sum += (int) $l->data['quantity'] * (int) ($item->data['cost'] ?? 0);
        }
        return $sum;
    }

    /* ============================== orders ============================== */

    private function propertyOf(?Record $anchor): string
    {
        return $anchor ? (string) $anchor->property_id : app(ReservationService::class)->propertyFor(null);
    }

    public function openOrder(string $type, array $in, User $by): Record
    {
        if (!in_array($type, self::TYPES, true)) {
            $this->fail('Choose the kind of order.');
        }
        $data = ['type' => $type, 'status' => 'open', 'total' => 0, 'opened_by' => $this->name($by), 'opened_on' => $this->today($by),
            'covers' => max(0, min(99, (int) ($in['covers'] ?? 0))), 'note' => mb_substr(trim((string) ($in['note'] ?? '')), 0, 190)];
        $anchor = null;
        $label = '';
        if ($type === 'dine_in') {
            $anchor = Record::query()->where('register', 'rest_tables')->find($in['table'] ?? '');
            if (!$anchor || ($anchor->data['active'] ?? true) === false) {
                $this->fail('Choose an active table.');
            }
            if (Record::query()->where('register', 'rest_orders')->where('data->status', 'open')->where('data->table', (string) $anchor->id)->exists()) {
                $this->fail('Table ' . $anchor->title . ' already has an open order.');
            }
            $data['table'] = (string) $anchor->id;
            $label = 'Table ' . $anchor->title;
        } elseif ($type === 'room_service') {
            $anchor = Record::query()->where('register', 'rooms')->find($in['room'] ?? '');
            if (!$anchor) {
                $this->fail('Choose the room.');
            }
            $res = app(HousekeepingService::class)->occupant((string) $anchor->id);
            if (!$res) {
                $this->fail('No guest is in room ' . $anchor->title . ': room service needs a guest in the room.');
            }
            $data['room'] = (string) $anchor->id;
            $data['customer'] = (string) ($res->data['guest_name'] ?? '');
            $label = 'Room ' . $anchor->title;
        } else {
            $name = trim((string) ($in['customer'] ?? ''));
            if ($name === '') {
                $this->fail('Write the name of the customer.');
            }
            $data['customer'] = mb_substr($name, 0, 120);
            $data['phone'] = mb_substr(trim((string) ($in['phone'] ?? '')), 0, 40);
            if ($type === 'delivery') {
                $addr = trim((string) ($in['address'] ?? ''));
                if ($data['phone'] === '' || $addr === '') {
                    $this->fail('A delivery needs the phone number and the address.');
                }
                $data['address'] = mb_substr($addr, 0, 190);
            }
            $label = ($type === 'delivery' ? 'Delivery ' : 'Take-away ') . $data['customer'];
        }
        $data['number'] = $this->nextNumber();
        return $this->make('rest_orders', $this->propertyOf($anchor), $data, $data['number'] . ' - ' . $label);
    }

    /** @return array<int,Record> */
    public function lines(Record $order, bool $withCancelled = true): array
    {
        $q = Record::query()->where('register', 'rest_order_lines')->where('data->order', (string) $order->id);
        if (!$withCancelled) {
            $q->where('data->status', '!=', 'cancelled');
        }
        return $q->orderBy('created_at')->get()->all();
    }

    public function total(Record $order): int
    {
        $sum = 0;
        foreach ($this->lines($order, false) as $l) {
            $sum += (int) $l->data['quantity'] * (int) $l->data['unit_price'];
        }
        return $sum;
    }

    private function mustBeOpen(Record $order): void
    {
        if (($order->data['status'] ?? '') !== 'open') {
            $this->fail('This order is ' . ($order->data['status'] ?? 'closed') . ': it cannot be changed.');
        }
    }

    public function addLine(Record $order, Record $menuItem, int $qty, ?string $note, ?User $by = null): Record
    {
        $this->mustBeOpen($order);
        if ($qty < 1 || $qty > 99) {
            $this->fail('The quantity must be from 1 to 99.');
        }
        if (($menuItem->data['available'] ?? true) === false) {
            $this->fail($menuItem->title . ' is not available now.');
        }
        if ((string) $menuItem->property_id !== (string) $order->property_id) {
            $this->fail('The dish belongs to another hotel than this order.');
        }
        $price = (int) ($menuItem->data['price'] ?? 0);
        if ($price <= 0) {
            $this->fail($menuItem->title . ' has no price: set it in Menu first.');
        }
        $line = $this->make('rest_order_lines', (string) $order->property_id, [
            'order' => (string) $order->id, 'menu_item' => (string) $menuItem->id, 'name' => $menuItem->title, 'quantity' => $qty, 'unit_price' => $price,
            'station' => (string) ($menuItem->data['station'] ?? 'kitchen'), 'status' => 'draft', 'note' => mb_substr(trim((string) $note), 0, 120), 'short' => [],
        ], $order->data['number'] . ' - ' . $menuItem->title);
        $this->touch($order, ['total' => $this->total($order)], 'rest_orders', 'total');
        return $line;
    }

    private function orderOf(Record $line): Record
    {
        return Record::query()->where('register', 'rest_orders')->findOrFail($line->data['order']);
    }

    public function removeLine(Record $line): void
    {
        if (($line->data['status'] ?? '') !== 'draft') {
            $this->fail('Only a line that was not sent to the kitchen can be removed. Cancel it instead.');
        }
        $order = $this->orderOf($line);
        $this->mustBeOpen($order);
        $line->delete();
        $this->touch($order, ['total' => $this->total($order)], 'rest_orders', 'total');
    }

    public function send(Record $order): int
    {
        $this->mustBeOpen($order);
        $n = 0;
        foreach ($this->lines($order, false) as $l) {
            if (($l->data['status'] ?? '') === 'draft') {
                $this->touch($l, ['status' => 'new', 'sent_at' => date('H:i')], 'rest_order_lines', 'sent');
                $n++;
            }
        }
        if ($n === 0) {
            $this->fail('There is nothing new to send to the kitchen.');
        }
        return $n;
    }

    public function start(Record $line): void
    {
        if (($line->data['status'] ?? '') !== 'new') {
            $this->fail('Only a new dish can be started.');
        }
        $this->touch($line, ['status' => 'preparing'], 'rest_order_lines', 'preparing');
    }

    /** The dish is ready: its ingredients leave the stock. @return array<int,string> ingredients that were not in stock */
    public function ready(Record $line, ?User $by = null): array
    {
        if (!in_array($line->data['status'] ?? '', ['new', 'preparing'], true)) {
            $this->fail('Only a dish that is being prepared can be marked ready.');
        }
        $short = [];
        $menu = Record::query()->where('register', 'menu_items')->find($line->data['menu_item']);
        $recipe = $menu ? $this->recipeOf($menu) : null;
        if ($recipe) {
            $store = Record::query()->where('register', 'inv_stores')->find($recipe->data['store'] ?? '');
            $stock = app(StockService::class);
            foreach ($this->recipeLines($recipe) as $rl) {
                $item = Record::query()->where('register', 'inv_items')->find($rl->data['item']);
                if (!$item || !$store) {
                    $short[] = $item->title ?? 'unknown item';
                    continue;
                }
                $need = (int) $rl->data['quantity'] * (int) $line->data['quantity'];
                try {
                    $stock->issue($item, $store, $need, 'Kitchen: ' . $line->data['name'] . ' (' . $this->orderOf($line)->data['number'] . ')', $by);
                } catch (\InvalidArgumentException) {
                    $short[] = $item->title . ' x ' . $need;
                }
            }
        }
        $this->touch($line, ['status' => 'ready', 'ready_at' => date('H:i'), 'short' => $short], 'rest_order_lines', 'ready');
        return $short;
    }

    public function serve(Record $line): void
    {
        if (($line->data['status'] ?? '') !== 'ready') {
            $this->fail('Only a dish that is ready can be served.');
        }
        $this->touch($line, ['status' => 'served'], 'rest_order_lines', 'served');
    }

    public function cancelLine(Record $line): void
    {
        if (!in_array($line->data['status'] ?? '', ['draft', 'new', 'preparing'], true)) {
            $this->fail('A dish that is ready or served cannot be cancelled: record it in Waste.');
        }
        $order = $this->orderOf($line);
        $this->mustBeOpen($order);
        $this->touch($line, ['status' => 'cancelled'], 'rest_order_lines', 'cancelled');
        $this->touch($order, ['total' => $this->total($order)], 'rest_orders', 'total');
    }

    public function cancelOrder(Record $order): void
    {
        $this->mustBeOpen($order);
        foreach ($this->lines($order, false) as $l) {
            if (in_array($l->data['status'] ?? '', ['ready', 'served'], true)) {
                $this->fail('Dishes were already made for this order: it cannot be cancelled. Record the food in Waste.');
            }
        }
        DB::transaction(function () use ($order) {
            foreach ($this->lines($order, false) as $l) {
                $this->touch($l, ['status' => 'cancelled'], 'rest_order_lines', 'cancelled');
            }
            $this->touch($order, ['status' => 'cancelled', 'total' => 0], 'rest_orders', 'cancelled');
        });
    }

    public function settle(Record $order, string $method, ?User $by = null, int $tip = 0): Record
    {
        $this->mustBeOpen($order);
        if ($tip < 0) {
            $this->fail('The tip cannot be negative.');
        }
        if (!in_array($method, ['cash', 'card', 'room'], true)) {
            $this->fail('Choose how the order is paid.');
        }
        $lines = $this->lines($order, false);
        if (!$lines) {
            $this->fail('The order has no dishes.');
        }
        $open = 0;
        foreach ($lines as $l) {
            if (($l->data['status'] ?? '') !== 'served') {
                $open++;
            }
        }
        if ($open > 0) {
            $this->fail($open . ' dish(es) are not served yet: serve or cancel them first.');
        }
        $total = $this->total($order);
        if ($tip > $total) {
            $this->fail('The tip cannot be more than the bill (' . Money::format($total, app(RecordService::class)->currency()) . ').');
        }
        $changes = ['status' => 'paid', 'total' => $total, 'tip' => $tip, 'method' => $method, 'paid_on' => $this->today($by), 'paid_by' => $this->name($by)];
        DB::transaction(function () use ($order, $method, $total, $tip, $by, &$changes) {
            if ($method === 'room') {
                if (($order->data['type'] ?? '') !== 'room_service') {
                    $this->fail('Only a room service order can be charged to a room.');
                }
                $room = Record::query()->where('register', 'rooms')->findOrFail($order->data['room']);
                $res = app(HousekeepingService::class)->occupant((string) $room->id);
                if (!$res) {
                    $this->fail('No guest is in room ' . $room->title . ' any more: choose cash or card.');
                }
                $bill = app(BillingService::class);
                $charge = $bill->postCharge($bill->folioFor($res), 'A', 'Room service ' . $order->data['number'] . ' (room ' . $room->title . ')' . ($tip > 0 ? ' incl. tip' : ''), 'food', $total + $tip, null, $by);
                $changes['charge'] = (string) $charge->id;
            }
            $this->touch($order, $changes, 'rest_orders', 'paid');
        });
        return $order->refresh();
    }

    /** Tables with the open order on them. */
    public function tableBoard(): array
    {
        $open = [];
        foreach (Record::query()->where('register', 'rest_orders')->where('data->status', 'open')->where('data->type', 'dine_in')->get() as $o) {
            $open[(string) ($o->data['table'] ?? '')] = $o;
        }
        $rows = [];
        foreach (Record::query()->where('register', 'rest_tables')->orderBy('title')->get() as $t) {
            $rows[] = ['table' => $t, 'order' => $open[(string) $t->id] ?? null];
        }
        return $rows;
    }

    /** Dishes waiting in the kitchen, oldest first. @return array<int,Record> */
    public function display(?string $station = null): array
    {
        $q = Record::query()->where('register', 'rest_order_lines')->whereIn('data->status', ['new', 'preparing', 'ready'])->orderBy('created_at');
        if ($station) {
            $q->where('data->station', $station);
        }
        return $q->get()->all();
    }

    /* ============================== waste ============================== */

    public function recordWaste(string $kind, ?Record $item, ?Record $menuItem, ?Record $store, int $qty, string $reason, ?string $notes, User $by): Record
    {
        if (!in_array($kind, ['ingredient', 'dish'], true)) {
            $this->fail('Choose what was wasted: an ingredient or a dish.');
        }
        if (!in_array($reason, self::REASONS, true)) {
            $this->fail('Choose the reason.');
        }
        if ($qty < 1 || $qty > 999999) {
            $this->fail('The quantity must be a whole number from 1 to 999999.');
        }
        $today = $this->today($by);
        $data = ['kind' => $kind, 'quantity' => $qty, 'reason' => $reason, 'date' => $today, 'by' => $this->name($by), 'notes' => mb_substr(trim((string) $notes), 0, 190)];
        if ($kind === 'ingredient') {
            if (!$item || !$store) {
                $this->fail('Choose the ingredient and the store it was in.');
            }
            return DB::transaction(function () use ($item, $store, $qty, $reason, $data, $by) {
                app(StockService::class)->adjust($item, $store, -$qty, 'Waste: ' . $reason, null, null, $by);
                return $this->make('waste_log', (string) $store->property_id, $data + ['item' => (string) $item->id, 'store' => (string) $store->id, 'cost' => $qty * (int) ($item->data['cost'] ?? 0)], $item->title . ' x ' . $qty . ' (' . $reason . ')');
            });
        }
        if (!$menuItem) {
            $this->fail('Choose the dish.');
        }
        return $this->make('waste_log', (string) $menuItem->property_id, $data + ['menu_item' => (string) $menuItem->id, 'cost' => $qty * $this->portionCost($menuItem)], $menuItem->title . ' x ' . $qty . ' (' . $reason . ')');
    }

    /* ============================== food cost report ============================== */

    /** Per dish: portions served and paid in the period, revenue, cost at the current recipe cost, food cost percent; plus waste. */
    public function foodCost(string $from, string $to): array
    {
        $orders = Record::query()->where('register', 'rest_orders')->where('data->status', 'paid')->where('data->paid_on', '>=', $from)->where('data->paid_on', '<=', $to)->pluck('id')->all();
        $by = [];
        $shortages = 0;
        if ($orders) {
            foreach (Record::query()->where('register', 'rest_order_lines')->where('data->status', 'served')->whereIn('data->order', array_map('strval', $orders))->get() as $l) {
                $id = (string) $l->data['menu_item'];
                $by[$id]['name'] = (string) $l->data['name'];
                $by[$id]['sold'] = ($by[$id]['sold'] ?? 0) + (int) $l->data['quantity'];
                $by[$id]['revenue'] = ($by[$id]['revenue'] ?? 0) + (int) $l->data['quantity'] * (int) $l->data['unit_price'];
                if (!empty($l->data['short'])) {
                    $shortages++;
                }
            }
        }
        $rows = [];
        $tot = ['sold' => 0, 'revenue' => 0, 'cost' => 0];
        foreach ($by as $id => $r) {
            $menu = Record::query()->where('register', 'menu_items')->find($id);
            $unit = $menu ? $this->portionCost($menu) : 0;
            $cost = $unit * $r['sold'];
            $rows[] = ['name' => $r['name'], 'sold' => $r['sold'], 'revenue' => $r['revenue'], 'unit_cost' => $unit, 'cost' => $cost, 'pct' => $r['revenue'] > 0 ? round($cost * 100 / $r['revenue'], 1) : null, 'recipe' => $menu ? (bool) $this->recipeOf($menu) : false];
            $tot['sold'] += $r['sold'];
            $tot['revenue'] += $r['revenue'];
            $tot['cost'] += $cost;
        }
        usort($rows, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);
        $tips = 0;
        foreach (Record::query()->where('register', 'rest_orders')->where('data->status', 'paid')->where('data->paid_on', '>=', $from)->where('data->paid_on', '<=', $to)->get(['data']) as $po) {
            $tips += (int) ($po->data['tip'] ?? 0);
        }
        $waste = 0;
        foreach (Record::query()->where('register', 'waste_log')->where('data->date', '>=', $from)->where('data->date', '<=', $to)->get(['data']) as $w) {
            $waste += (int) ($w->data['cost'] ?? 0);
        }
        $tot['pct'] = $tot['revenue'] > 0 ? round($tot['cost'] * 100 / $tot['revenue'], 1) : null;
        return ['rows' => $rows, 'total' => $tot, 'waste' => $waste, 'shortages' => $shortages, 'tips' => $tips];
    }

    /** Facts for the dashboard. */
    public function facts(): array
    {
        return [
            'open' => Record::query()->where('register', 'rest_orders')->where('data->status', 'open')->count(),
            'kitchen' => Record::query()->where('register', 'rest_order_lines')->whereIn('data->status', ['new', 'preparing'])->count(),
        ];
    }
}
