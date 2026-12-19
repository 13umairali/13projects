<?php
// Dahiinn P3.S5 ID-0009 LOCKED R2

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\KitchenService;
use App\Services\PermissionService;
use App\Services\RecordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pages and buttons of Kitchen & Restaurant: POS, table board, kitchen display, room service, take-away and delivery, waste, food cost.
 * Waiters and cooks (staff level) can do all of it; the report and the recipes' costs are for everyone with access.
 */
class KitchenController extends Controller
{
    public function __construct(private KitchenService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'kitchen', 'kitchen.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_kitchen', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function can(string $action): bool
    {
        return app(PermissionService::class)->can(Auth::user(), 'mod_kitchen', $action);
    }

    private function rec(string $register, string $id): Record
    {
        return Record::query()->where('register', $register)->findOrFail($id);
    }

    private function backToOrder(string $orderId, string $ok, \Closure $fn)
    {
        $go = redirect()->route('kitchen.order', ['id' => $orderId]);
        try {
            $msg = $fn();
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', is_string($msg) && $msg !== '' ? $msg : $ok);
    }

    /* ------------------------------ POS, orders ------------------------------ */

    private function ordersView(string $view, array $types, array $extra = [])
    {
        $orders = Record::query()->where('register', 'rest_orders')->where('data->status', 'open')->whereIn('data->type', $types)->orderBy('created_at')->get();
        $currency = $this->records->currency();
        return view($view, $extra + ['orders' => $orders, 'currency' => $currency, 'canAdd' => $this->can('add')]);
    }

    public function pos()
    {
        $this->gate('pos', 'view');
        $board = $this->svc->tableBoard();
        return $this->ordersView('kitchen.pos', KitchenService::TYPES, ['free' => array_values(array_filter($board, fn ($r) => !$r['order'] && ($r['table']->data['active'] ?? true) !== false))]);
    }

    public function tables()
    {
        $this->gate('tables', 'view');
        return view('kitchen.tables', ['board' => $this->svc->tableBoard(), 'canAdd' => $this->can('add')]);
    }

    public function roomService()
    {
        $this->gate('room_service', 'view');
        $rooms = [];
        foreach (Record::query()->where('register', 'reservations')->where('data->status', 'checked_in')->get(['data']) as $res) {
            if (!empty($res->data['room'])) {
                $rooms[(string) $res->data['room']] = $this->records->titleOf('rooms', $res->data['room']) . ' - ' . ($res->data['guest_name'] ?? '');
            }
        }
        asort($rooms);
        return $this->ordersView('kitchen.service', ['room_service'], ['mode' => 'room_service', 'title' => 'Room service', 'rooms' => $rooms]);
    }

    public function takeAway()
    {
        $this->gate('take_away_delivery', 'view');
        return $this->ordersView('kitchen.service', ['take_away', 'delivery'], ['mode' => 'take_away', 'title' => 'Take-away & delivery', 'rooms' => []]);
    }

    public function openOrder(Request $r)
    {
        $type = (string) $r->input('type', '');
        $feature = ['dine_in' => 'pos', 'room_service' => 'room_service', 'take_away' => 'take_away_delivery', 'delivery' => 'take_away_delivery'][$type] ?? 'pos';
        $this->gate($feature, 'add');
        $in = $r->validate(['type' => 'required|string', 'table' => 'nullable|string', 'room' => 'nullable|string', 'customer' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:190', 'covers' => 'nullable|integer|min:0|max:99', 'note' => 'nullable|string|max:190']);
        try {
            $o = $this->svc->openOrder($type, $in, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('warn', $e->getMessage());
        }
        return redirect()->route('kitchen.order', ['id' => $o->id])->with('ok', 'Order ' . $o->data['number'] . ' opened. Add the dishes.');
    }

    public function order(string $id)
    {
        $this->gate('pos', 'view');
        $o = $this->rec('rest_orders', $id);
        return view('kitchen.order', [
            'o' => $o, 'lines' => $this->svc->lines($o), 'total' => $this->svc->total($o), 'currency' => $this->records->currency(),
            'menu' => Record::query()->where('register', 'menu_items')->where('property_id', $o->property_id)->orderBy('title')->get()->filter(fn ($m) => ($m->data['available'] ?? true) !== false),
            'names' => ['tables' => Record::query()->where('register', 'rest_tables')->pluck('title', 'id')->all(), 'rooms' => Record::query()->where('register', 'rooms')->pluck('title', 'id')->all()],
            'canEdit' => $this->can('edit'), 'canAdd' => $this->can('add'),
        ]);
    }

    public function lineAdd(Request $r, string $id)
    {
        $this->gate('pos', 'add');
        $in = $r->validate(['menu_item' => 'required|string', 'quantity' => 'required|integer|min:1|max:99', 'note' => 'nullable|string|max:120']);
        $o = $this->rec('rest_orders', $id);
        $m = Record::query()->where('register', 'menu_items')->find($in['menu_item']);
        if (!$m) {
            return redirect()->route('kitchen.order', ['id' => $id])->with('warn', 'Choose a dish.');
        }
        return $this->backToOrder($id, $m->title . ' added.', function () use ($o, $m, $in) {
            $this->svc->addLine($o, $m, (int) $in['quantity'], $in['note'] ?? null, Auth::user());
        });
    }

    public function send(string $id)
    {
        $this->gate('pos', 'edit');
        $o = $this->rec('rest_orders', $id);
        return $this->backToOrder($id, '', fn () => $this->svc->send($o) . ' dish line(s) sent to the kitchen.');
    }

    public function settle(Request $r, string $id)
    {
        $this->gate('pos', 'edit');
        $o = $this->rec('rest_orders', $id);
        $method = (string) $r->input('method', '');
        $r->validate(['tip' => 'nullable|string|max:20']);
        $tipText = trim((string) $r->input('tip', ''));
        try {
            $tip = $tipText === '' ? 0 : \App\Support\Money::toMinor($tipText, $this->records->currency());
        } catch (\InvalidArgumentException) {
            return redirect()->route('kitchen.order', ['id' => $id])->with('warn', 'The tip must be a number such as 5.00.');
        }
        return $this->backToOrder($id, 'The order is paid.', function () use ($o, $method, $tip) {
            $this->svc->settle($o, $method, Auth::user(), $tip);
        });
    }

    public function orderCancel(string $id)
    {
        $this->gate('pos', 'edit');
        $o = $this->rec('rest_orders', $id);
        return $this->backToOrder($id, 'The order is cancelled.', function () use ($o) {
            $this->svc->cancelOrder($o);
        });
    }

    private function line(string $id): Record
    {
        return $this->rec('rest_order_lines', $id);
    }

    public function lineRemove(string $id)
    {
        $this->gate('pos', 'edit');
        $l = $this->line($id);
        return $this->backToOrder((string) $l->data['order'], 'Line removed.', function () use ($l) {
            $this->svc->removeLine($l);
        });
    }

    public function lineCancel(string $id)
    {
        $this->gate('pos', 'edit');
        $l = $this->line($id);
        return $this->backToOrder((string) $l->data['order'], 'Dish cancelled.', function () use ($l) {
            $this->svc->cancelLine($l);
        });
    }

    public function lineServe(string $id)
    {
        $this->gate('pos', 'edit');
        $l = $this->line($id);
        return $this->backToOrder((string) $l->data['order'], 'Served.', function () use ($l) {
            $this->svc->serve($l);
        });
    }

    /* ------------------------------ kitchen display ------------------------------ */

    public function display(Request $r)
    {
        $this->gate('kitchen_display', 'view');
        $station = in_array($r->query('station'), ['kitchen', 'bar', 'pastry'], true) ? (string) $r->query('station') : null;
        $lines = $this->svc->display($station);
        $orders = Record::query()->where('register', 'rest_orders')->whereIn('id', array_unique(array_map(fn ($l) => (string) $l->data['order'], $lines)))->get()->keyBy('id');
        return view('kitchen.display', ['lines' => $lines, 'orders' => $orders, 'station' => $station, 'canEdit' => $this->can('edit')]);
    }

    public function lineStart(string $id)
    {
        $this->gate('kitchen_display', 'edit');
        $l = $this->line($id);
        try {
            $this->svc->start($l);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('kitchen.display')->with('warn', $e->getMessage());
        }
        return redirect()->route('kitchen.display')->with('ok', $l->data['name'] . ' is being prepared.');
    }

    public function lineReady(string $id)
    {
        $this->gate('kitchen_display', 'edit');
        $l = $this->line($id);
        try {
            $short = $this->svc->ready($l, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('kitchen.display')->with('warn', $e->getMessage());
        }
        $r = redirect()->route('kitchen.display');
        return $short
            ? $r->with('warn', $l->data['name'] . ' is ready, but these ingredients were not in stock and were not taken out: ' . implode(', ', $short) . '.')
            : $r->with('ok', $l->data['name'] . ' is ready. The ingredients were taken out of the stock.');
    }

    /* ------------------------------ waste ------------------------------ */

    public function waste()
    {
        $this->gate('waste', 'view');
        return view('kitchen.waste', [
            'items' => Record::query()->where('register', 'inv_items')->orderBy('title')->get()->filter(fn ($i) => ($i->data['active'] ?? true) !== false),
            'stores' => Record::query()->where('register', 'inv_stores')->orderBy('title')->get()->filter(fn ($s) => ($s->data['active'] ?? true) !== false),
            'menu' => Record::query()->where('register', 'menu_items')->orderBy('title')->get(),
            'log' => Record::query()->where('register', 'waste_log')->orderByDesc('created_at')->limit(20)->get(),
            'currency' => $this->records->currency(), 'canAdd' => $this->can('add'),
            'names' => ['items' => Record::query()->where('register', 'inv_items')->pluck('title', 'id')->all(), 'menu' => Record::query()->where('register', 'menu_items')->pluck('title', 'id')->all()],
        ]);
    }

    public function wastePost(Request $r)
    {
        $this->gate('waste', 'add');
        $in = $r->validate(['kind' => 'required|string', 'item' => 'nullable|string', 'menu_item' => 'nullable|string', 'store' => 'nullable|string',
            'quantity' => 'required|integer|min:1', 'reason' => 'required|string', 'notes' => 'nullable|string|max:190']);
        $item = !empty($in['item']) ? Record::query()->where('register', 'inv_items')->find($in['item']) : null;
        $menu = !empty($in['menu_item']) ? Record::query()->where('register', 'menu_items')->find($in['menu_item']) : null;
        $store = !empty($in['store']) ? Record::query()->where('register', 'inv_stores')->find($in['store']) : null;
        try {
            $this->svc->recordWaste($in['kind'], $item, $menu, $store, (int) $in['quantity'], $in['reason'], $in['notes'] ?? null, Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('kitchen.waste')->withInput()->with('warn', $e->getMessage());
        }
        return redirect()->route('kitchen.waste')->with('ok', 'Waste recorded' . ($in['kind'] === 'ingredient' ? ' and taken out of the stock.' : '.'));
    }

    /* ------------------------------ food cost, recipes ------------------------------ */

    public function foodCost(Request $r)
    {
        $this->gate('food_cost_report', 'view');
        $today = app(\App\Services\FrontDeskService::class)->today(Auth::user());
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('from')) ? (string) $r->query('from') : date('Y-m-d', strtotime($today . ' -30 day'));
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query('to')) ? (string) $r->query('to') : $today;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        return view('kitchen.food_cost', ['from' => $from, 'to' => $to, 'rep' => $this->svc->foodCost($from, $to), 'currency' => $this->records->currency()]);
    }

    public function recipeLineAdd(Request $r, string $id)
    {
        $this->gate('recipes_costing', 'edit');
        $in = $r->validate(['item' => 'required|string', 'quantity' => 'required|integer|min:1']);
        $recipe = $this->rec('recipes', $id);
        $item = Record::query()->where('register', 'inv_items')->find($in['item']);
        $go = redirect()->route('records.show', ['register' => 'recipes', 'id' => $id]);
        if (!$item) {
            return $go->with('warn', 'Choose an ingredient.');
        }
        try {
            $this->svc->addRecipeLine($recipe, $item, (int) $in['quantity']);
        } catch (\InvalidArgumentException $e) {
            return $go->with('warn', $e->getMessage());
        }
        return $go->with('ok', 'Ingredient added.');
    }

    public function recipeLineRemove(string $id)
    {
        $this->gate('recipes_costing', 'edit');
        $line = $this->rec('recipe_lines', $id);
        $recipe = (string) $line->data['recipe'];
        $this->svc->removeRecipeLine($line);
        return redirect()->route('records.show', ['register' => 'recipes', 'id' => $recipe])->with('ok', 'Ingredient removed.');
    }
}
