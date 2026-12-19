<?php
// Dahiinn P3.S2 ID-0006 LOCKED R1

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Services\StockService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pages and forms of Inventory & Stores: balance, receive, issue, transfer, adjustments, stock count, batches and reorder alerts.
 * Receive, issue and transfer need "add"; adjustments and posting a stock count need "approve" (a supervisor).
 */
class StockController extends Controller
{
    private const MODES = [
        'receive' => ['feature' => 'receive', 'action' => 'add', 'title' => 'Receive goods'],
        'issue' => ['feature' => 'issue', 'action' => 'add', 'title' => 'Issue goods'],
        'transfer' => ['feature' => 'transfer', 'action' => 'add', 'title' => 'Transfer between stores'],
        'adjust' => ['feature' => 'adjustments', 'action' => 'approve', 'title' => 'Stock adjustment'],
    ];

    public function __construct(private StockService $svc, private RecordService $records)
    {
    }

    private function gate(string $feature, string $action): void
    {
        $user = Auth::user();
        if (app(FeatureService::class)->denial($user, 'inventory', 'inventory.' . $feature) !== null) {
            abort(403, 'This section is switched off in Settings, not in the plan, or not allowed for your role.');
        }
        if (!app(PermissionService::class)->can($user, 'mod_inventory', $action)) {
            abort(403, 'You do not have permission for this action.');
        }
    }

    private function can(string $action): bool
    {
        return app(PermissionService::class)->can(Auth::user(), 'mod_inventory', $action);
    }

    private function items()
    {
        return Record::query()->where('register', 'inv_items')->orderBy('title')->get()->filter(fn ($i) => ($i->data['active'] ?? true) !== false);
    }

    private function stores()
    {
        return Record::query()->where('register', 'inv_stores')->orderBy('title')->get()->filter(fn ($s) => ($s->data['active'] ?? true) !== false);
    }

    public function balance()
    {
        $this->gate('stock_balance', 'view');
        $bal = $this->svc->balances();
        $items = Record::query()->where('register', 'inv_items')->orderBy('title')->get();
        $stores = Record::query()->where('register', 'inv_stores')->orderBy('title')->get();
        $recent = Record::query()->where('register', 'stock_moves')->orderByDesc('created_at')->limit(30)->get();
        return view('inventory.balance', [
            'items' => $items, 'stores' => $stores, 'bal' => $bal, 'recent' => $recent, 'currency' => $this->records->currency(),
            'names' => ['items' => $items->pluck('title', 'id')->all(), 'stores' => $stores->pluck('title', 'id')->all()],
        ]);
    }

    public function form(string $mode)
    {
        $m = self::MODES[$mode];
        $this->gate($m['feature'], $m['action']);
        return view('inventory.move', ['mode' => $mode, 'title' => $m['title'], 'items' => $this->items(), 'stores' => $this->stores(), 'currency' => $this->records->currency()]);
    }

    public function formPost(Request $r, string $mode)
    {
        $m = self::MODES[$mode];
        $this->gate($m['feature'], $m['action']);
        $in = $r->validate([
            'item' => 'required|string', 'store' => 'required|string', 'to_store' => 'nullable|string', 'quantity' => 'required|integer',
            'cost' => 'nullable|string|max:20', 'batch' => 'nullable|string|max:60', 'expiry' => 'nullable|date', 'text' => 'nullable|string|max:120',
        ]);
        $item = Record::query()->where('register', 'inv_items')->find($in['item']);
        $store = Record::query()->where('register', 'inv_stores')->find($in['store']);
        if (!$item || !$store) {
            return back()->withInput()->with('warn', 'Choose an item and a store.');
        }
        $qty = (int) $in['quantity'];
        $by = Auth::user();
        try {
            switch ($mode) {
                case 'receive':
                    $cost = trim((string) ($in['cost'] ?? ''));
                    if ($cost !== '' && !preg_match('/^\d{1,10}(\.\d{1,3})?$/', $cost)) {
                        return back()->withInput()->with('warn', 'The cost must be a number such as 12.50.');
                    }
                    $this->svc->receive($item, $store, $qty, $cost === '' ? 0 : Money::toMinor($cost, $this->records->currency()), $in['batch'] ?? null, $in['expiry'] ?? null, $in['text'] ?? null, $by);
                    $ok = $qty . ' x ' . $item->title . ' received into ' . $store->title . '.';
                    break;
                case 'issue':
                    $this->svc->issue($item, $store, $qty, (string) ($in['text'] ?? ''), $by);
                    $ok = $qty . ' x ' . $item->title . ' issued from ' . $store->title . '.';
                    break;
                case 'transfer':
                    $to = Record::query()->where('register', 'inv_stores')->find($in['to_store'] ?? '');
                    if (!$to) {
                        return back()->withInput()->with('warn', 'Choose the store the goods go to.');
                    }
                    $doc = $this->svc->transfer($item, $store, $to, $qty, $in['text'] ?? null, $by);
                    $ok = $qty . ' x ' . $item->title . ' moved from ' . $store->title . ' to ' . $to->title . ' (' . $doc . ').';
                    break;
                default:
                    $this->svc->adjust($item, $store, $qty, (string) ($in['text'] ?? ''), $in['batch'] ?? null, $in['expiry'] ?? null, $by);
                    $ok = 'Adjusted ' . $item->title . ' in ' . $store->title . ' by ' . ($qty > 0 ? '+' : '') . $qty . '.';
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('warn', $e->getMessage());
        }
        return redirect()->route('inventory.' . $mode)->with('ok', $ok);
    }

    public function count(Request $r)
    {
        $this->gate('stock_count', 'view');
        $store = null;
        $rows = [];
        if ($r->query('store')) {
            $store = Record::query()->where('register', 'inv_stores')->find($r->query('store'));
            $rows = $store ? $this->svc->countSheet($store) : [];
        }
        return view('inventory.count', ['stores' => $this->stores(), 'store' => $store, 'rows' => $rows, 'canPost' => $this->can('approve')]);
    }

    public function countPost(Request $r)
    {
        $this->gate('stock_count', 'approve');
        $r->validate(['store' => 'required|string', 'counted' => 'nullable|array', 'note' => 'nullable|string|max:190']);
        $store = Record::query()->where('register', 'inv_stores')->find($r->input('store'));
        if (!$store) {
            return redirect()->route('inventory.count')->with('warn', 'Choose a store.');
        }
        try {
            $res = $this->svc->postCount($store, (array) $r->input('counted', []), $r->input('note'), Auth::user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('inventory.count', ['store' => $store->id])->withInput()->with('warn', $e->getMessage());
        }
        return redirect()->route('records.show', ['register' => 'stock_counts', 'id' => $res['record']->id])
            ->with('ok', $res['lines'] . ' item(s) counted, ' . $res['variances'] . ' with a difference (net ' . ($res['net'] > 0 ? '+' : '') . $res['net'] . ').');
    }

    public function batches()
    {
        $this->gate('batches_expiry', 'view');
        $today = app(\App\Services\FrontDeskService::class)->today(Auth::user());
        $rows = $this->svc->batches();
        $names = ['items' => Record::query()->where('register', 'inv_items')->pluck('title', 'id')->all(), 'stores' => Record::query()->where('register', 'inv_stores')->pluck('title', 'id')->all()];
        return view('inventory.batches', ['rows' => $rows, 'names' => $names, 'today' => $today, 'soon' => date('Y-m-d', strtotime($today . ' +30 day'))]);
    }

    public function alerts()
    {
        $this->gate('reorder_alerts', 'view');
        return view('inventory.alerts', ['rows' => $this->svc->alerts(), 'canAdd' => $this->can('add')]);
    }
}
