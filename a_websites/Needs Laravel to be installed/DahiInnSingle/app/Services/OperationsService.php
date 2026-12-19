<?php
// Dahiinn P3.S5 ID-0007 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;

/**
 * Operations overview (sub-phase 3.5): one read-only page that brings together the figures of Inventory, Purchasing and Kitchen.
 * It only reads; every section is shown only to a user who may view that module.
 */
class OperationsService
{
    public const SECTIONS = ['inventory' => 'mod_inventory', 'purchasing' => 'mod_purchasing', 'kitchen' => 'mod_kitchen'];

    /** @return array<string,bool> which sections this user may see */
    public function allowed(User $user): array
    {
        $out = [];
        foreach (self::SECTIONS as $key => $screen) {
            $out[$key] = app(PermissionService::class)->can($user, $screen, 'view');
        }
        return $out;
    }

    /** Stock value = quantity on hand x last cost of each item, all stores of the hotel. */
    public function stockValue(): int
    {
        $costs = [];
        foreach (Record::query()->where('register', 'inv_items')->get(['id', 'data']) as $i) {
            $costs[(string) $i->id] = (int) ($i->data['cost'] ?? 0);
        }
        $sum = 0;
        foreach (app(StockService::class)->balances() as $item => $stores) {
            $sum += array_sum($stores) * ($costs[(string) $item] ?? 0);
        }
        return $sum;
    }

    /** @return array<string,mixed> */
    public function overview(User $user): array
    {
        $today = app(FrontDeskService::class)->today($user);
        $from = substr($today, 0, 8) . '01';
        $allowed = $this->allowed($user);
        $out = ['from' => $from, 'to' => $today, 'allowed' => $allowed];
        if ($allowed['inventory']) {
            $stock = app(StockService::class);
            $out['inventory'] = [
                'value' => $this->stockValue(),
                'low' => count($stock->alerts()),
                'expiring' => count($stock->expiring(30, $user)),
                'items' => Record::query()->where('register', 'inv_items')->count(),
            ];
        }
        if ($allowed['purchasing']) {
            $svc = app(PurchasingService::class);
            $pay = $svc->payables($user);
            $out['purchasing'] = [
                'owed' => $pay['owed'],
                'overdue' => $pay['overdue'],
                'waiting' => Record::query()->where('register', 'purchase_orders')->where('data->status', 'submitted')->count()
                    + Record::query()->where('register', 'purchase_requests')->where('data->status', 'open')->count(),
                'returns' => $svc->returnsValue($from, $today),
            ];
        }
        if ($allowed['kitchen']) {
            $k = app(KitchenService::class);
            $rep = $k->foodCost($from, $today);
            $out['kitchen'] = [
                'sales' => $rep['total']['revenue'],
                'cost' => $rep['total']['cost'],
                'pct' => $rep['total']['pct'],
                'waste' => $rep['waste'],
                'tips' => $rep['tips'],
                'open' => $k->facts()['open'] ?? 0,
            ];
        }
        return $out;
    }
}
