<?php
// Dahiinn P7.S5 ID-0011 LOCKED R2

namespace App\Support;

/**
 * Catalogue of the Home tiles (modules) and their sub-features (section 8 of the master prompt).
 * The Settings tree ticks sub-features; a tile shows on Home only when at least one of its sub-features is ticked,
 * the plan allows the module and the person's role may view it.
 *
 * Feature key = module key + "." + the label turned into a safe word (see fkey()).
 * 'phase' says in which sub-phase the real screens arrive (until then the sub-feature opens an honest placeholder page).
 * 'admin' modules are not in the tree: they follow permissions only.
 */
class Modules
{
    /** Sub-features that already have a real screen: feature key => route name. */
    public const BUILT = [
        'chain.properties' => 'properties.index',
        'chain.chain_settings' => 'settings.index',
        'chain.locked_settings' => 'settings.index',
        'access.users' => 'access.users.index',
        'access.roles_permissions' => 'access.roles.index',
        'access.sign_in_history' => 'access.history.index',
        'profile.hotel_details' => 'profile.details',
        'profile.address_book' => 'reg.address_book.index',
        'profile.reminders' => 'reg.reminders.index',
        'activity.activity_log' => 'activity.index',
        'activity.sensitive_access_log' => 'sensitive.index',
        'activity.approvals' => 'approvals.index',
        'activity.document_templates' => 'templates.index',
        'rooms.room_types' => 'reg.room_types.index',
        'rooms.rooms' => 'reg.rooms.index',
        'rooms.rate_plans' => 'reg.rate_plans.index',
        'rooms.rates' => 'reg.rates.index',
        'rooms.seasons' => 'reg.seasons.index',
        'rooms.packages' => 'reg.packages.index',
        'rooms.inventory_calendar' => 'rooms.calendar',
        'guests.guest_register' => 'reg.guests.index',
        'guests.corporate_accounts' => 'reg.corporate_accounts.index',
        'guests.agents' => 'reg.agents.index',
        'guests.blacklist_vip' => 'guests.flags',
        'guests.preferences' => 'reg.guest_preferences.index',
        'guests.consents' => 'reg.consents.index',
        'guests.feedback_reviews' => 'reg.feedback.index',
        'guests.loyalty' => 'reg.loyalty.index',
        'reservations.reservations' => 'reg.reservations.index',
        'reservations.group_blocks' => 'reg.group_blocks.index',
        'reservations.waitlist' => 'reg.waitlist.index',
        'reservations.booking_engine_settings' => 'reservations.engine',
        'reservations.online_bookings' => 'reservations.online',
        'reservations.cancellations_no_shows' => 'reservations.cancellations',
        'housekeeping.room_status_board' => 'housekeeping.board',
        'housekeeping.task_assignment' => 'reg.hk_tasks.index',
        'housekeeping.inspections' => 'reg.inspections.index',
        'housekeeping.lost_found' => 'reg.lost_found.index',
        'housekeeping.minibar' => 'housekeeping.minibar',
        'housekeeping.laundry' => 'reg.laundry_orders.index',
        'housekeeping.linen_stock' => 'reg.linen_stock.index',
        'inventory.items' => 'reg.inv_items.index',
        'inventory.stores' => 'reg.inv_stores.index',
        'inventory.stock_balance' => 'inventory.balance',
        'inventory.receive' => 'inventory.receive',
        'inventory.issue' => 'inventory.issue',
        'inventory.transfer' => 'inventory.transfer',
        'inventory.stock_count' => 'inventory.count',
        'inventory.adjustments' => 'inventory.adjust',
        'inventory.batches_expiry' => 'inventory.batches',
        'inventory.reorder_alerts' => 'inventory.alerts',
        'purchasing.suppliers' => 'reg.suppliers.index',
        'purchasing.purchase_requests' => 'reg.purchase_requests.index',
        'purchasing.purchase_orders' => 'reg.purchase_orders.index',
        'purchasing.approvals' => 'purchasing.approvals',
        'purchasing.goods_receipt' => 'reg.goods_receipts.index',
        'purchasing.supplier_bills' => 'reg.supplier_bills.index',
        'purchasing.supplier_payments' => 'reg.supplier_payments.index',
        'purchasing.supplier_portal' => 'purchasing.portal',
        'accounting.chart_of_accounts' => 'reg.accounts.index',
        'accounting.ledger' => 'accounting.ledger',
        'accounting.journal_vouchers' => 'reg.vouchers.index',
        'accounting.receipts' => 'accounting.receipts',
        'accounting.payments' => 'accounting.payments',
        'accounting.expenses' => 'accounting.expenses',
        'accounting.bank_cash_book' => 'accounting.bank_book',
        'accounting.trial_balance' => 'accounting.trial_balance',
        'accounting.period_closing' => 'accounting.period',
        'accounting.profit_loss' => 'accounting.profit_loss',
        'accounting.income_expenditure' => 'accounting.income_expenditure',
        'accounting.balance_sheet' => 'accounting.balance_sheet',
        'accounting.tax' => 'accounting.tax',
        'accounting.budgets' => 'reg.budgets.index',
        'accounting.cash_flow_1_year' => 'accounting.cash_flow_1',
        'accounting.cash_flow_3_year' => 'accounting.cash_flow_3',
        'accounting.invoices' => 'accounting.invoices',
        'accounting.credit_notes' => 'accounting.credit_notes',
        'accounting.supplier_bills' => 'accounting.supplier_bills',
        'accounting.city_ledger' => 'accounting.city_ledger',
        'accounting.fixed_assets' => 'accounting.assets',
        'accounting.consolidation' => 'accounting.consolidation',
        'hr.job_advertisements' => 'reg.job_ads.index',
        'hr.applications' => 'reg.applications.index',
        'hr.interviews_online_physical' => 'reg.interviews.index',
        'hr.offers' => 'reg.offers.index',
        'hr.appointment_letters' => 'reg.appointment_letters.index',
        'hr.staff_register' => 'reg.staff_members.index',
        'hr.contracts' => 'reg.contracts.index',
        'hr.attendance_rosters' => 'reg.attendance.index',
        'hr.leave' => 'reg.leaves.index',
        'hr.payroll' => 'reg.payroll_runs.index',
        'hr.training' => 'reg.trainings.index',
        'hr.appraisal' => 'reg.appraisals.index',
        'hr.disciplinary' => 'reg.disciplinary.index',
        'hr.exit' => 'reg.exits.index',
        'transport.vehicles' => 'reg.vehicles.index',
        'transport.drivers' => 'reg.drivers.index',
        'transport.trips' => 'reg.trips.index',
        'transport.airport_pickups' => 'reg.airport_pickups.index',
        'transport.pricing' => 'reg.transport_rates.index',
        'maintenance.work_orders' => 'reg.work_orders.index',
        'maintenance.preventive_schedule' => 'reg.pm_schedules.index',
        'maintenance.assets' => 'reg.assets.index',
        'maintenance.vendors' => 'reg.maintenance_vendors.index',
        'maintenance.warranty' => 'maintenance.warranty',
        'security.visitors' => 'reg.visitors.index',
        'security.incidents' => 'reg.incidents.index',
        'security.patrols' => 'reg.patrols.index',
        'security.key_events' => 'reg.key_events.index',
        'security.access_log' => 'reg.access_log.index',
        'marketing.campaigns' => 'reg.campaigns.index',
        'marketing.templates' => 'reg.mk_templates.index',
        'marketing.segments' => 'reg.segments.index',
        'marketing.social_posts' => 'reg.social_posts.index',
        'marketing.promotions' => 'reg.promotions.index',
        'marketing.website_widget' => 'reg.widget_settings.index',
        'messages.chat' => 'messages.chat',
        'messages.call_log' => 'reg.call_log.index',
        'messages.notices_broadcasts' => 'reg.notices.index',
        'messages.document_transfer' => 'reg.doc_transfers.index',
        'messages.reminders' => 'reg.team_reminders.index',
        'network.invitation_links' => 'network.links',
        'network.tasks_points' => 'network.tasks',
        'network.my_hotels' => 'network.hotels',
        'network.network_earnings' => 'network.earnings',
        'network.wallet' => 'network.wallet',
        'network.payouts' => 'network.payouts',
        'chain.regions_clusters' => 'reg.region_clusters.index',
        'chain.transfers_stock_staff' => 'reg.chain_transfers.index',
        'chain.chain_dashboard' => 'chain.dashboard',
        'chain.property_comparison' => 'chain.compare',
        'reports.occupancy_adr_revpar' => 'reports.occupancy',
        'reports.revenue_by_department' => 'reports.departments',
        'reports.daily_monthly_flash' => 'reports.flash',
        'reports.pickup_pace' => 'reports.pace',
        'reports.cost_reports' => 'reports.costs',
        'reports.receivables_payables_ageing' => 'reports.ageing',
        'reports.export_centre' => 'reports.export',
        'standards.standards' => 'reg.service_standards.index',
        'standards.timers' => 'reg.service_timers.index',
        'standards.checklists' => 'reg.standard_checklists.index',
        'standards.scores' => 'standards.board',
        'spa.services' => 'reg.spa_services.index',
        'spa.bookings' => 'reg.spa_bookings.index',
        'spa.therapists' => 'reg.spa_therapists.index',
        'spa.packages' => 'reg.spa_packages.index',
        'revenue.rate_strategy' => 'reg.rate_rules.index',
        'revenue.restrictions' => 'reg.stay_restrictions.index',
        'revenue.forecast' => 'revenue.forecast',
        'revenue.competitor_rates' => 'reg.competitor_rates.index',
        'revenue.overbooking_rules' => 'reg.overbooking_rules.index',
        'channel.channels' => 'reg.channels.index',
        'channel.mapping' => 'reg.channel_maps.index',
        'channel.rate_availability_push' => 'channel.push',
        'channel.channel_bookings' => 'reg.channel_bookings.index',
        'channel.sync_log' => 'channel.log',
        'subscription.plan' => 'subscription.plan',
        'subscription.trial' => 'subscription.trial',
        'subscription.invoices' => 'subscription.invoices',
        'subscription.payment_method' => 'subscription.methods',
        'subscription.usage' => 'subscription.usage',
        'banquets.enquiries' => 'reg.enquiries.index',
        'banquets.event_bookings' => 'reg.event_bookings.index',
        'banquets.halls' => 'reg.halls.index',
        'banquets.packages' => 'reg.event_packages.index',
        'banquets.event_orders' => 'banquets.orders',
        'banquets.event_billing' => 'banquets.billing',
        'kitchen.pos' => 'kitchen.pos',
        'kitchen.tables' => 'kitchen.tables',
        'kitchen.menu' => 'reg.menu_items.index',
        'kitchen.recipes_costing' => 'reg.recipes.index',
        'kitchen.kitchen_display' => 'kitchen.display',
        'kitchen.room_service' => 'kitchen.room_service',
        'kitchen.take_away_delivery' => 'kitchen.take_away',
        'kitchen.drive_through' => 'drive_through',
        'kitchen.waste' => 'kitchen.waste',
        'kitchen.food_cost_report' => 'kitchen.food_cost',
        'billing.guest_folios' => 'reg.folios.index',
        'billing.split_windows' => 'billing.windows',
        'billing.payments' => 'reg.payments.index',
        'billing.invoices' => 'reg.invoices.index',
        'billing.credit_notes' => 'reg.credit_notes.index',
        'billing.deposits' => 'reg.deposits.index',
        'billing.corporate_agent_statements' => 'billing.statements',
        'front_desk.arrivals' => 'front_desk.arrivals',
        'front_desk.departures' => 'front_desk.departures',
        'front_desk.in_house' => 'front_desk.in_house',
        'front_desk.check_in' => 'front_desk.check_in',
        'front_desk.check_out' => 'front_desk.check_out',
        'front_desk.room_move' => 'front_desk.room_move',
        'front_desk.walk_in' => 'front_desk.walk_in',
        'front_desk.night_audit' => 'front_desk.night_audit',
        'front_desk.shift_handover' => 'reg.shift_handovers.index',
        'front_desk.registration_cards' => 'reg.registration_cards.index',
    ];

    public static function fkey(string $label): string
    {
        $k = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $label));
        return trim($k, '_');
    }

    public static function all(): array
    {
        return [
            'accounting' => ['label' => 'Accounting & Finance', 'phase' => '4.1', 'features' => ['Chart of Accounts', 'Ledger', 'Journal Vouchers', 'Receipts', 'Payments', 'Invoices', 'Credit Notes', 'Expenses', 'Supplier Bills', 'Bank & Cash Book', 'City Ledger', 'Tax', 'Profit & Loss', 'Income & Expenditure', 'Trial Balance', 'Balance Sheet', 'Cash Flow (1-year)', 'Cash Flow (3-year)', 'Budgets', 'Fixed Assets', 'Period Closing', 'Consolidation']],
            'banquets' => ['label' => 'Banquets & Events', 'phase' => '3.6', 'features' => ['Enquiries', 'Event Bookings', 'Halls', 'Packages', 'Event Orders', 'Event Billing']],
            'billing' => ['label' => 'Billing & Folio', 'phase' => '2.5', 'features' => ['Guest Folios', 'Split Windows', 'Payments', 'Invoices', 'Credit Notes', 'Deposits', 'Corporate/Agent Statements']],
            'channel' => ['label' => 'Channel Manager', 'phase' => '7.1', 'features' => ['Channels', 'Mapping', 'Rate & Availability Push', 'Channel Bookings', 'Sync Log']],
            'chain' => ['label' => 'Chain & Properties', 'phase' => '1.1', 'features' => ['Properties', 'Regions/Clusters', 'Chain Settings', 'Locked Settings', 'Transfers (stock/staff)', 'Chain Dashboard', 'Property Comparison']],
            'front_desk' => ['label' => 'Front Desk', 'phase' => '2.4', 'features' => ['Arrivals', 'Departures', 'In-House', 'Check-in', 'Check-out', 'Room Move', 'Walk-in', 'Night Audit', 'Shift Handover', 'Registration Cards']],
            'guests' => ['label' => 'Guests & CRM', 'phase' => '2.3', 'features' => ['Guest Register', 'Corporate Accounts', 'Agents', 'Blacklist/VIP', 'Preferences', 'Consents', 'Feedback & Reviews', 'Loyalty']],
            'housekeeping' => ['label' => 'Housekeeping & Laundry', 'phase' => '3.1', 'features' => ['Room Status Board', 'Task Assignment', 'Inspections', 'Lost & Found', 'Minibar', 'Laundry', 'Linen Stock']],
            'hr' => ['label' => 'HR & Recruitment', 'phase' => '5.1', 'features' => ['Job Advertisements', 'Applications', 'Interviews (online/physical)', 'Offers', 'Appointment Letters', 'Contracts', 'Staff Register', 'Attendance & Rosters', 'Leave', 'Payroll', 'Training', 'Appraisal', 'Disciplinary', 'Exit']],
            'inventory' => ['label' => 'Inventory & Stores', 'phase' => '3.2', 'features' => ['Items', 'Stores', 'Stock Balance', 'Receive', 'Issue', 'Transfer', 'Stock Count', 'Adjustments', 'Batches/Expiry', 'Reorder Alerts']],
            'kitchen' => ['label' => 'Kitchen & Restaurant', 'phase' => '3.4', 'features' => ['POS', 'Tables', 'Menu', 'Recipes & Costing', 'Kitchen Display', 'Room Service', 'Take-away & Delivery', 'Drive-Through', 'Waste', 'Food Cost Report']],
            'maintenance' => ['label' => 'Maintenance & Assets', 'phase' => '5.4', 'features' => ['Work Orders', 'Preventive Schedule', 'Assets', 'Vendors', 'Warranty']],
            'marketing' => ['label' => 'Marketing', 'phase' => '5.6', 'features' => ['Campaigns', 'Templates', 'Segments', 'Social Posts', 'Promotions', 'Website Widget']],
            'messages' => ['label' => 'Messages & Calls', 'phase' => '5.7', 'features' => ['Chat', 'Call Log', 'Notices & Broadcasts', 'Document Transfer', 'Reminders']],
            'network' => ['label' => 'Network & Referrals', 'phase' => '6.2', 'features' => ['Invitation Links', 'Tasks & Points', 'My Hotels', 'Network Earnings', 'Wallet', 'Payouts']],
            'purchasing' => ['label' => 'Purchasing & Suppliers', 'phase' => '3.3', 'features' => ['Suppliers', 'Purchase Requests', 'Purchase Orders', 'Approvals', 'Goods Receipt', 'Supplier Bills', 'Supplier Payments', 'Supplier Portal']],
            'reports' => ['label' => 'Reports & Analytics', 'phase' => '7.4', 'features' => ['Occupancy/ADR/RevPAR', 'Revenue by Department', 'Daily/Monthly Flash', 'Pickup & Pace', 'Cost Reports', 'Receivables/Payables Ageing', 'Export Centre']],
            'reservations' => ['label' => 'Reservations', 'phase' => '2.2', 'features' => ['Reservations', 'Group Blocks', 'Waitlist', 'Booking Engine Settings', 'Online Bookings', 'Cancellations & No-shows']],
            'revenue' => ['label' => 'Revenue Management', 'phase' => '7.2', 'features' => ['Rate Strategy', 'Restrictions', 'Forecast', 'Competitor Rates', 'Overbooking Rules']],
            'rooms' => ['label' => 'Rooms & Rates', 'phase' => '2.1', 'features' => ['Room Types', 'Rooms', 'Rate Plans', 'Rates', 'Seasons', 'Packages', 'Inventory Calendar']],
            'security' => ['label' => 'Security', 'phase' => '5.5', 'features' => ['Visitors', 'Incidents', 'Patrols', 'Key Events', 'Access Log']],
            'standards' => ['label' => 'Service Standards', 'phase' => '7.3', 'features' => ['Standards', 'Timers', 'Checklists', 'Scores']],
            'spa' => ['label' => 'Spa & Leisure', 'phase' => '7.3', 'features' => ['Services', 'Bookings', 'Therapists', 'Packages']],
            'subscription' => ['label' => 'Subscription & Billing', 'phase' => '6.3', 'features' => ['Plan', 'Trial', 'Invoices', 'Payment Method', 'Usage']],
            'transport' => ['label' => 'Transport', 'phase' => '5.3', 'features' => ['Vehicles', 'Drivers', 'Trips', 'Airport Pickups', 'Pricing']],

            // Admin-only tiles: always follow permissions, never in the tree.
            'access' => ['label' => 'Users & Access', 'phase' => '1.2', 'admin' => true, 'features' => ['Users', 'Roles & Permissions', 'Sign-in History']],
            'settings' => ['label' => 'Settings', 'phase' => '1.3', 'admin' => true, 'direct' => 'settings.index', 'features' => []],
            'profile' => ['label' => 'Hotel Profile', 'phase' => '1.4', 'admin' => true, 'features' => ['Hotel Details', 'Address Book', 'Reminders']],
            'activity' => ['label' => 'Activity', 'phase' => '1.4', 'admin' => true, 'features' => ['Activity Log', 'Sensitive Access Log', 'Approvals', 'Document Templates']],
        ];
    }

    public static function has(string $key): bool
    {
        return isset(self::all()[$key]);
    }

    public static function label(string $key): string
    {
        return self::all()[$key]['label'] ?? $key;
    }

    /** Modules that appear in the Settings tree. */
    public static function tree(): array
    {
        return array_filter(self::all(), fn ($m) => empty($m['admin']));
    }

    /** Feature keys => labels of one module, in order. */
    public static function features(string $module): array
    {
        $out = [];
        foreach ((self::all()[$module]['features'] ?? []) as $label) {
            $out[$module . '.' . self::fkey($label)] = $label;
        }
        return $out;
    }

    public static function featureKeys(string $module): array
    {
        return array_keys(self::features($module));
    }

    /** [module key, label] for a feature key, or null. */
    public static function findFeature(string $fkey): ?array
    {
        $module = explode('.', $fkey, 2)[0];
        $f = self::features($module);
        return isset($f[$fkey]) ? [$module, $f[$fkey]] : null;
    }

    /** The screen (permission) that guards a module; null means "any of the access screens". */
    public static function screenFor(string $module): ?string
    {
        return match ($module) {
            'chain' => 'properties',
            'settings' => 'settings',
            'access' => null,
            default => 'mod_' . $module,
        };
    }

    /** Modules that have their own permission screen "mod_<key>" in the permission matrix. */
    public static function permissionModules(): array
    {
        return array_filter(self::all(), fn ($m, $k) => !in_array($k, ['chain', 'settings', 'access'], true), ARRAY_FILTER_USE_BOTH);
    }

    /** Line icons (24 x 24) of the Home tiles and the side menu. Fixed text, safe to print as it is. */
    private const ICONS = [
        'accounting' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 12h2M12 12h2M8 16h2M12 16h2"/>',
        'banquets' => '<path d="M8 3h8l-1 7a3 3 0 0 1-6 0z"/><path d="M12 13v8M8 21h8"/>',
        'billing' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'channel' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 11l7.6-4M8.2 13l7.6 4"/>',
        'chain' => '<path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6M9 10h2M13 10h2"/>',
        'front_desk' => '<path d="M4 17h16"/><path d="M6 17a6 6 0 0 1 12 0"/><path d="M12 7V5M10 5h4"/>',
        'guests' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14a5 5 0 0 1 6 5"/>',
        'housekeeping' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><path d="M6.5 6.5l2 2M15.5 15.5l2 2M17.5 6.5l-2 2M8.5 15.5l-2 2"/>',
        'hr' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16a3 3 0 0 1 6 0M14 10h4M14 14h4"/>',
        'inventory' => '<path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'kitchen' => '<path d="M4 11h16v6a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3z"/><path d="M8 7c0-1.5 1-1.5 1-3M12 7c0-1.5 1-1.5 1-3M16 7c0-1.5 1-1.5 1-3"/>',
        'maintenance' => '<path d="M14.5 6.5a4 4 0 0 0 5 5L11 20a2.1 2.1 0 0 1-3-3z"/><path d="M14.5 6.5l3 3"/>',
        'marketing' => '<path d="M4 10v4h3l8 4V6L7 10z"/><path d="M18 9a4 4 0 0 1 0 6"/>',
        'messages' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'network' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'purchasing' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h3l2.5 11h10l2-8H7"/>',
        'reports' => '<path d="M4 20V4M4 20h16"/><path d="M8 16v-5M12 16V8M16 16v-8"/>',
        'reservations' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
        'revenue' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'rooms' => '<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="1.5"/>',
        'security' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'standards' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'spa' => '<path d="M12 21c-5 0-8-3-8-8 5 0 8 3 8 8z"/><path d="M12 21c5 0 8-3 8-8-5 0-8 3-8 8z"/><path d="M12 14c-2-2-2-6 0-10 2 4 2 8 0 10z"/>',
        'subscription' => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h4"/>',
        'transport' => '<path d="M5 16V11l2-5h10l2 5v5M3 16h18"/><circle cx="8" cy="17" r="1.5"/><circle cx="16" cy="17" r="1.5"/>',
        'access' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'settings' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'activity' => '<path d="M3 12h4l3-7 4 14 3-7h4"/>',
    ];

    private const HUES = [210, 265, 330, 15, 150, 190, 45, 290, 120, 0];

    public static function hasIcon(string $module): bool
    {
        return isset(self::ICONS[$module]);
    }

    /** Colour (hue 0 to 359) of a module: the same module has the same colour on its tile and in the side menu. */
    public static function hue(string $module): int
    {
        $i = array_search($module, array_keys(self::all()), true);
        return self::HUES[((int) $i) % count(self::HUES)];
    }

    public static function svg(string $module): string
    {
        return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (self::ICONS[$module] ?? '<circle cx="12" cy="12" r="8"/>') . '</svg>';
    }
}
