<?php
// Dahiinn P3.S2 ID-0005 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules of Inventory & Stores.
 *
 *  - Every change of stock is one line in the movement ledger (register "stock_moves", made by the program only).
 *    The stock of an item in a store is the SUM of its lines. Nothing is ever typed as a total.
 *  - Quantities are whole numbers. Stock never goes below zero: an issue, a transfer or a negative adjustment above the stock is refused.
 *  - Items that track batches need a batch number and an expiry date when received. Issues and transfers take the batch that expires
 *    first (first expiry, first out) and never take expired stock. Expired stock leaves only through an adjustment (write-off).
 *  - A stock count compares what was counted with the book stock and posts the differences (needs a supervisor).
 */
class StockService
{
    public const MAX_QTY = 1000000;

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function today(?User $by = null): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    /** Typing into the ledger or the count list is not allowed: the program writes them. */
    public function blockForm(array $clean, ?Record $ignore): void
    {
        throw ValidationException::withMessages(['property' => 'These records are made by the program (Receive, Issue, Transfer, Adjustments, Stock Count), not typed in here.']);
    }

    private function make(string $register, string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        $rec->property_id = $propertyId;
        $rec->save();
        app(AuditService::class)->log('record.created', $rec, ['register' => $register, 'fields' => array_keys($data)], app(TenantContext::class)->accountId(), $propertyId);
        return $rec;
    }

    private function line(Record $item, Record $store, int $qty, string $kind, string $date, array $more = []): Record
    {
        $data = array_merge([
            'item' => (string) $item->id, 'store' => (string) $store->id, 'kind' => $kind, 'qty' => $qty, 'date' => $date,
            'batch' => '', 'expiry' => null, 'unit_cost' => 0, 'reference' => '', 'doc' => '',
        ], $more);
        return $this->make('stock_moves', (string) $store->property_id, $data, $item->title . ' ' . ($qty > 0 ? '+' : '') . $qty . ' (' . $store->title . ')');
    }

    private function qty(int $q, string $what = 'quantity'): void
    {
        if ($q < 1 || $q > self::MAX_QTY) {
            $this->fail('The ' . $what . ' must be a whole number from 1 to ' . self::MAX_QTY . '.');
        }
    }

    private function checkItemStore(Record $item, Record $store): void
    {
        if (($item->data['active'] ?? true) === false) {
            $this->fail('The item ' . $item->title . ' is not active.');
        }
        if (($store->data['active'] ?? true) === false) {
            $this->fail('The store ' . $store->title . ' is not active.');
        }
        if ((string) $item->property_id !== (string) $store->property_id) {
            $this->fail('The item and the store belong to different hotels.');
        }
    }

    public function tracked(Record $item): bool
    {
        return !empty($item->data['track_batches']);
    }

    /* ------------------------------ balances ------------------------------ */

    /** @return array<string,array<string,int>> item id => store id => quantity (only non-zero) */
    public function balances(?string $storeId = null): array
    {
        $out = [];
        $q = Record::query()->where('register', 'stock_moves');
        if ($storeId) {
            $q->where('data->store', $storeId);
        }
        foreach ($q->get(['data']) as $m) {
            $d = (array) $m->data;
            $i = (string) ($d['item'] ?? '');
            $s = (string) ($d['store'] ?? '');
            $out[$i][$s] = ($out[$i][$s] ?? 0) + (int) ($d['qty'] ?? 0);
        }
        foreach ($out as $i => $stores) {
            $out[$i] = array_filter($stores, fn ($v) => $v !== 0);
        }
        return array_filter($out);
    }

    public function onHand(Record $item, ?Record $store = null): int
    {
        $q = Record::query()->where('register', 'stock_moves')->where('data->item', (string) $item->id);
        if ($store) {
            $q->where('data->store', (string) $store->id);
        }
        $sum = 0;
        foreach ($q->get(['data']) as $m) {
            $sum += (int) ($m->data['qty'] ?? 0);
        }
        return $sum;
    }

    /**
     * Batches with stock left, earliest expiry first (no expiry last).
     * @return array<int,array{batch:string,expiry:?string,store:string,qty:int,item:string}>
     */
    public function batches(?Record $item = null, ?Record $store = null): array
    {
        $q = Record::query()->where('register', 'stock_moves');
        if ($item) {
            $q->where('data->item', (string) $item->id);
        }
        if ($store) {
            $q->where('data->store', (string) $store->id);
        }
        $map = [];
        foreach ($q->get(['data']) as $m) {
            $d = (array) $m->data;
            if (($d['batch'] ?? '') === '' && empty($d['expiry'])) {
                continue;
            }
            $k = ($d['item'] ?? '') . '|' . ($d['store'] ?? '') . '|' . ($d['batch'] ?? '') . '|' . ($d['expiry'] ?? '');
            $map[$k] ??= ['item' => (string) $d['item'], 'store' => (string) $d['store'], 'batch' => (string) ($d['batch'] ?? ''), 'expiry' => $d['expiry'] ?: null, 'qty' => 0];
            $map[$k]['qty'] += (int) ($d['qty'] ?? 0);
        }
        $rows = array_values(array_filter($map, fn ($r) => $r['qty'] > 0));
        usort($rows, fn ($a, $b) => [$a['expiry'] ?? '9999-99-99', $a['batch']] <=> [$b['expiry'] ?? '9999-99-99', $b['batch']]);
        return $rows;
    }

    /* ------------------------------ receive ------------------------------ */

    public function receive(Record $item, Record $store, int $qty, int $unitCost, ?string $batch, ?string $expiry, ?string $reference, ?User $by = null): Record
    {
        $this->checkItemStore($item, $store);
        $this->qty($qty);
        if ($unitCost < 0) {
            $this->fail('The cost cannot be negative.');
        }
        $today = $this->today($by);
        $more = ['unit_cost' => $unitCost, 'reference' => mb_substr(trim((string) $reference), 0, 120)];
        if ($this->tracked($item)) {
            $batch = trim((string) $batch);
            if ($batch === '' || !$expiry) {
                $this->fail('The item ' . $item->title . ' tracks batches: write the batch number and the expiry date.');
            }
            if ($expiry <= $today) {
                $this->fail('The expiry date must be after today (' . $today . '): expired goods are not received.');
            }
            $more['batch'] = mb_substr($batch, 0, 60);
            $more['expiry'] = $expiry;
        }
        return DB::transaction(function () use ($item, $store, $qty, $unitCost, $today, $more) {
            $rec = $this->line($item, $store, $qty, 'receive', $today, $more);
            if ($unitCost > 0) {
                $item->fill(['data' => array_merge((array) $item->data, ['cost' => $unitCost])])->save();
            }
            app(RecordService::class)->flushCache();
            return $rec;
        });
    }

    /* ------------------------------ issue, transfer, adjust ------------------------------ */

    /**
     * Takes $qty out of a store. Batch items: earliest expiry first. $allowExpired is for write-offs.
     * @return array<int,array{batch:string,expiry:?string,qty:int}> what was taken
     */
    private function take(Record $item, Record $store, int $qty, bool $allowExpired, string $today): array
    {
        $have = $this->onHand($item, $store);
        if ($have < $qty) {
            $this->fail('Only ' . $have . ' of ' . $item->title . ' is in ' . $store->title . ' (wanted ' . $qty . ').');
        }
        if (!$this->tracked($item)) {
            return [['batch' => '', 'expiry' => null, 'qty' => $qty]];
        }
        $left = $qty;
        $taken = [];
        $expiredSkipped = 0;
        foreach ($this->batches($item, $store) as $b) {
            if (!$allowExpired && $b['expiry'] && $b['expiry'] < $today) {
                $expiredSkipped += $b['qty'];
                continue;
            }
            $n = min($left, $b['qty']);
            $taken[] = ['batch' => $b['batch'], 'expiry' => $b['expiry'], 'qty' => $n];
            $left -= $n;
            if ($left === 0) {
                break;
            }
        }
        if ($left > 0) {
            $this->fail('Not enough stock that is still good: ' . $expiredSkipped . ' of ' . $item->title . ' in ' . $store->title . ' is expired. Write the expired stock off with an adjustment.');
        }
        return $taken;
    }

    /** @return int quantity issued */
    public function issue(Record $item, Record $store, int $qty, string $reason, ?User $by = null): int
    {
        $this->checkItemStore($item, $store);
        $this->qty($qty);
        if (trim($reason) === '') {
            $this->fail('Write who or what the goods are for (department, room, event).');
        }
        $today = $this->today($by);
        DB::transaction(function () use ($item, $store, $qty, $reason, $today) {
            foreach ($this->take($item, $store, $qty, false, $today) as $t) {
                $this->line($item, $store, -$t['qty'], 'issue', $today, ['batch' => $t['batch'], 'expiry' => $t['expiry'], 'reference' => mb_substr(trim($reason), 0, 120)]);
            }
        });
        app(RecordService::class)->flushCache();
        return $qty;
    }

    public function transfer(Record $item, Record $from, Record $to, int $qty, ?string $note, ?User $by = null): string
    {
        $this->checkItemStore($item, $from);
        $this->checkItemStore($item, $to);
        if ((string) $from->id === (string) $to->id) {
            $this->fail('Choose two different stores.');
        }
        $this->qty($qty);
        $today = $this->today($by);
        $doc = 'T' . strtoupper(substr(str_replace('-', '', (string) \Illuminate\Support\Str::uuid()), 0, 8));
        DB::transaction(function () use ($item, $from, $to, $qty, $note, $today, $doc) {
            foreach ($this->take($item, $from, $qty, false, $today) as $t) {
                $more = ['batch' => $t['batch'], 'expiry' => $t['expiry'], 'doc' => $doc, 'reference' => mb_substr(trim((string) $note), 0, 120)];
                $this->line($item, $from, -$t['qty'], 'transfer_out', $today, $more);
                $this->line($item, $to, $t['qty'], 'transfer_in', $today, $more);
            }
        });
        app(RecordService::class)->flushCache();
        return $doc;
    }

    /** A signed change with a written reason. Negative changes may take expired stock (write-off). */
    public function adjust(Record $item, Record $store, int $delta, string $reason, ?string $batch = null, ?string $expiry = null, ?User $by = null): void
    {
        $this->checkItemStore($item, $store);
        if ($delta === 0 || abs($delta) > self::MAX_QTY) {
            $this->fail('The change must be a whole number other than 0 (at most ' . self::MAX_QTY . ').');
        }
        if (trim($reason) === '') {
            $this->fail('Write the reason for the adjustment.');
        }
        $today = $this->today($by);
        $ref = mb_substr(trim($reason), 0, 120);
        DB::transaction(function () use ($item, $store, $delta, $ref, $batch, $expiry, $today) {
            if ($delta < 0) {
                foreach ($this->take($item, $store, -$delta, true, $today) as $t) {
                    $this->line($item, $store, -$t['qty'], 'adjust', $today, ['batch' => $t['batch'], 'expiry' => $t['expiry'], 'reference' => $ref]);
                }
                return;
            }
            $more = ['reference' => $ref];
            if ($this->tracked($item)) {
                if (trim((string) $batch) === '' || !$expiry) {
                    $this->fail('The item ' . $item->title . ' tracks batches: write the batch number and the expiry date.');
                }
                $more['batch'] = mb_substr(trim((string) $batch), 0, 60);
                $more['expiry'] = $expiry;
            }
            $this->line($item, $store, $delta, 'adjust', $today, $more);
        });
        app(RecordService::class)->flushCache();
    }

    /* ------------------------------ stock count ------------------------------ */

    /** @return array<int,array{item:Record,book:int}> every active item with its book stock in the store */
    public function countSheet(Record $store): array
    {
        $bal = $this->balances((string) $store->id);
        $rows = [];
        foreach (Record::query()->where('register', 'inv_items')->where('property_id', $store->property_id)->orderBy('title')->get() as $i) {
            if (($i->data['active'] ?? true) === false && empty($bal[(string) $i->id][(string) $store->id])) {
                continue;
            }
            $rows[] = ['item' => $i, 'book' => (int) ($bal[(string) $i->id][(string) $store->id] ?? 0)];
        }
        return $rows;
    }

    /**
     * Posts the differences of a count. $counted is item id => counted quantity ('' or null = not counted).
     * @return array{lines:int,variances:int,net:int,record:Record}
     */
    public function postCount(Record $store, array $counted, ?string $note, ?User $by = null): array
    {
        $today = $this->today($by);
        $lines = 0;
        $variances = 0;
        $net = 0;
        $rec = null;
        DB::transaction(function () use ($store, $counted, $note, $by, $today, &$lines, &$variances, &$net, &$rec) {
            foreach ($this->countSheet($store) as $row) {
                $id = (string) $row['item']->id;
                $v = $counted[$id] ?? null;
                if ($v === null || $v === '') {
                    continue;
                }
                if (!is_numeric($v) || (int) $v != $v || (int) $v < 0 || (int) $v > self::MAX_QTY) {
                    $this->fail('Counted quantity of ' . $row['item']->title . ' must be a whole number, 0 or more.');
                }
                $lines++;
                $diff = (int) $v - $row['book'];
                if ($diff === 0) {
                    continue;
                }
                $variances++;
                $net += $diff;
                $ref = 'Stock count ' . $today;
                if ($diff < 0) {
                    foreach ($this->take($row['item'], $store, -$diff, true, $today) as $t) {
                        $this->line($row['item'], $store, -$t['qty'], 'count', $today, ['batch' => $t['batch'], 'expiry' => $t['expiry'], 'reference' => $ref]);
                    }
                } else {
                    $more = ['reference' => $ref];
                    if ($this->tracked($row['item'])) {
                        $more['batch'] = 'COUNT-' . $today;     // found stock has no known batch: it is kept under a count batch with no expiry
                    }
                    $this->line($row['item'], $store, $diff, 'count', $today, $more);
                }
            }
            if ($lines === 0) {
                $this->fail('Write the counted quantity of at least one item.');
            }
            $rec = $this->make('stock_counts', (string) $store->property_id, [
                'store' => (string) $store->id, 'date' => $today, 'items_counted' => $lines, 'variances' => $variances, 'net_units' => $net,
                'counted_by' => (string) ($by->name ?? $by->user_code ?? ''), 'note' => mb_substr(trim((string) $note), 0, 190),
            ], $store->title . ' - ' . $today);
        });
        app(RecordService::class)->flushCache();
        return ['lines' => $lines, 'variances' => $variances, 'net' => $net, 'record' => $rec];
    }

    /* ------------------------------ alerts and facts ------------------------------ */

    /** Items whose stock (all stores) is at or below the reorder level. */
    public function alerts(): array
    {
        $bal = $this->balances();
        $rows = [];
        foreach (Record::query()->where('register', 'inv_items')->orderBy('title')->get() as $i) {
            $level = (int) ($i->data['reorder_level'] ?? 0);
            if (($i->data['active'] ?? true) === false || $level <= 0) {
                continue;
            }
            $have = array_sum($bal[(string) $i->id] ?? []);
            if ($have > $level) {
                continue;
            }
            $qty = (int) ($i->data['reorder_qty'] ?? 0);
            $rows[] = ['item' => $i, 'on_hand' => $have, 'level' => $level, 'suggest' => $qty > 0 ? $qty : max(1, $level * 2 - $have)];
        }
        return $rows;
    }

    /** Batches that are expired or expire within $days days. */
    public function expiring(int $days = 30, ?User $by = null): array
    {
        $today = $this->today($by);
        $limit = date('Y-m-d', strtotime($today . ' +' . $days . ' day'));
        return array_values(array_filter($this->batches(), fn ($b) => $b['expiry'] && $b['expiry'] <= $limit));
    }
}
