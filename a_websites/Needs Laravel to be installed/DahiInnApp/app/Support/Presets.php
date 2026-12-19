<?php
// Dahiinn P1.S3 ID-0009 LOCKED R8

namespace App\Support;

/**
 * The five hotel-type presets of the Settings page ("Default" button restores the preset of the hotel).
 * A preset says, per module, either '*' (every sub-feature) or a list of sub-feature labels.
 * Modules that are not listed are switched off. These are starting points: "default, owner to confirm".
 */
class Presets
{
    public const LABELS = [
        'small' => 'Small hotel',
        'mid_level' => 'Mid-level full-service hotel',
        'resort' => 'Resort',
        'luxury' => 'Luxury / five-star',
        'chain' => 'Hotel chain / group',
    ];

    public const DEFAULT = 'mid_level';

    public static function exists(string $preset): bool
    {
        return isset(self::LABELS[$preset]);
    }

    /** preset => [module => '*' | [labels]] */
    public static function spec(): array
    {
        $small = [
            'front_desk' => ['Arrivals', 'Departures', 'In-House', 'Check-in', 'Check-out', 'Room Move', 'Walk-in', 'Night Audit', 'Registration Cards'],
            'reservations' => ['Reservations', 'Online Bookings', 'Cancellations & No-shows'],
            'rooms' => ['Room Types', 'Rooms', 'Rate Plans', 'Rates', 'Seasons', 'Inventory Calendar'],
            'billing' => ['Guest Folios', 'Payments', 'Invoices', 'Credit Notes', 'Deposits'],
            'housekeeping' => ['Room Status Board', 'Task Assignment', 'Lost & Found', 'Minibar'],
            'guests' => ['Guest Register', 'Blacklist/VIP', 'Preferences', 'Consents'],
            'accounting' => ['Chart of Accounts', 'Ledger', 'Journal Vouchers', 'Receipts', 'Payments', 'Expenses', 'Bank & Cash Book', 'Tax', 'Profit & Loss', 'Trial Balance', 'Balance Sheet'],
            'inventory' => ['Items', 'Stores', 'Stock Balance', 'Receive', 'Issue', 'Stock Count'],
            'reports' => ['Occupancy/ADR/RevPAR', 'Revenue by Department', 'Daily/Monthly Flash', 'Export Centre'],
            'chain' => ['Properties', 'Chain Settings'],
            'subscription' => '*',
            'network' => '*',
        ];

        $mid = $small;
        $mid['front_desk'] = '*';
        $mid['reservations'] = ['Reservations', 'Group Blocks', 'Waitlist', 'Booking Engine Settings', 'Online Bookings', 'Cancellations & No-shows'];
        $mid['rooms'] = '*';
        $mid['billing'] = '*';
        $mid['housekeeping'] = '*';
        $mid['guests'] = ['Guest Register', 'Corporate Accounts', 'Agents', 'Blacklist/VIP', 'Preferences', 'Consents', 'Feedback & Reviews'];
        $mid['accounting'] = ['Chart of Accounts', 'Ledger', 'Journal Vouchers', 'Receipts', 'Payments', 'Invoices', 'Credit Notes', 'Expenses', 'Supplier Bills', 'Bank & Cash Book', 'City Ledger', 'Tax', 'Profit & Loss', 'Income & Expenditure', 'Trial Balance', 'Balance Sheet', 'Budgets', 'Fixed Assets', 'Period Closing'];
        $mid['inventory'] = '*';
        $mid['kitchen'] = ['POS', 'Tables', 'Menu', 'Recipes & Costing', 'Kitchen Display', 'Room Service', 'Waste', 'Food Cost Report'];
        $mid['purchasing'] = ['Suppliers', 'Purchase Requests', 'Purchase Orders', 'Approvals', 'Goods Receipt', 'Supplier Bills', 'Supplier Payments'];
        $mid['hr'] = ['Staff Register', 'Attendance & Rosters', 'Leave', 'Payroll', 'Contracts'];
        $mid['maintenance'] = '*';
        $mid['marketing'] = ['Campaigns', 'Templates', 'Promotions', 'Website Widget'];
        $mid['messages'] = '*';
        $mid['security'] = ['Visitors', 'Incidents', 'Key Events'];
        $mid['reports'] = ['Occupancy/ADR/RevPAR', 'Revenue by Department', 'Daily/Monthly Flash', 'Pickup & Pace', 'Cost Reports', 'Receivables/Payables Ageing', 'Export Centre'];
        $mid['chain'] = ['Properties', 'Chain Settings', 'Locked Settings'];

        $resort = $mid;
        $resort['banquets'] = '*';
        $resort['spa'] = '*';
        $resort['transport'] = '*';
        $resort['channel'] = '*';
        $resort['revenue'] = ['Rate Strategy', 'Restrictions', 'Forecast', 'Overbooking Rules'];
        $resort['kitchen'] = '*';
        $resort['hr'] = '*';
        $resort['guests'] = '*';
        $resort['security'] = '*';
        $resort['marketing'] = '*';
        $resort['reports'] = '*';
        $resort['accounting'] = '*';
        $resort['purchasing'] = '*';
        $resort['reservations'] = '*';

        $luxury = $resort;
        $luxury['revenue'] = '*';
        $luxury['standards'] = '*';
        $luxury['chain'] = ['Properties', 'Chain Settings', 'Locked Settings', 'Chain Dashboard'];

        $chain = $luxury;
        $chain['chain'] = '*';

        return ['small' => $small, 'mid_level' => $mid, 'resort' => $resort, 'luxury' => $luxury, 'chain' => $chain];
    }

    /** Sub-feature keys of one module that this preset switches on. */
    public static function features(string $preset, string $module): array
    {
        $spec = self::spec();
        $spec = $spec[$preset] ?? $spec[self::DEFAULT];
        if (!isset($spec[$module])) {
            return [];
        }
        if ($spec[$module] === '*') {
            return Modules::featureKeys($module);
        }
        $out = [];
        foreach ($spec[$module] as $label) {
            $out[] = $module . '.' . Modules::fkey($label);
        }
        return $out;
    }

    /** Every module => keys, for one preset. */
    public static function all(string $preset): array
    {
        $out = [];
        foreach (array_keys(Modules::tree()) as $m) {
            $out[$m] = self::features($preset, $m);
        }
        return $out;
    }
}
