<?php
// Dahiinn P8.S5 ID-0007 LOCKED R1

namespace App\Http\Controllers;

use App\Models\HotelAccount;
use App\Models\Property;
use App\Models\Record;
use App\Services\FeatureService;
use App\Services\FormatService;
use App\Support\Modules;
use App\Support\T;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;

/**
 * The dashboard page of every Home tile and a page for every sub-feature. Access is checked by the dahiinn.module middleware.
 * Until the real screens of a module arrive (the sub-phase is named on the page) its sub-features open an honest placeholder:
 * nothing on these pages is invented data.
 */
class ModuleController extends Controller
{
    /** Where a sub-feature that is not built yet is planned, when that differs from its module. */
    private const PHASE_OVERRIDE = [];

    public function show(string $module)
    {
        $meta = Modules::all()[$module];
        if (isset($meta['direct'])) {
            return redirect()->route($meta['direct']);
        }

        $user = Auth::user();
        $ctx = app(TenantContext::class);
        $state = app(FeatureService::class)->forContext()['modules'][$module] ?? null;
        $keys = !empty($meta['admin']) ? Modules::featureKeys($module) : ($state['keys'] ?? []);
        $labels = Modules::features($module);

        $features = [];
        foreach ($keys as $k) {
            $slug = substr($k, strlen($module) + 1);
            $features[] = [
                'label' => $labels[$k],
                'url' => isset(Modules::BUILT[$k]) ? route(Modules::BUILT[$k]) : route('module.feature', ['module' => $module, 'feature' => $slug]),
                'built' => isset(Modules::BUILT[$k]),
                'phase' => self::PHASE_OVERRIDE[$k] ?? $meta['phase'],
            ];
        }

        // The only real numbers on a dashboard in 1.3 are the ones that already exist.
        $facts = [];
        if ($module === 'chain') {
            $facts['Properties you can see'] = (string) Property::query()->count();
            $cf = app(\App\Services\ChainService::class)->facts();
            $facts['Occupancy today, all properties'] = $cf['occupancy'] === null ? '-' : $cf['occupancy'] . '%';
            $facts['Guests in house, all properties'] = $cf['inhouse'] === null ? '-' : (string) $cf['inhouse'];
        }
        if ($module === 'rooms') {
            $count = fn (string $reg) => Record::query()->where('register', $reg)->count();
            $facts['Room types'] = (string) $count('room_types');
            $facts['Rooms'] = (string) $count('rooms');
            $facts['Rooms out of order or service'] = (string) Record::query()->where('register', 'rooms')->whereIn('data->status', ['out_of_order', 'out_of_service'])->count();
            $facts['Rate plans'] = (string) $count('rate_plans');
        }
        if ($module === 'guests') {
            $g = fn () => Record::query()->where('register', 'guests');
            $facts['Guests'] = (string) $g()->count();
            $facts['VIP guests'] = (string) $g()->where('data->guest_status', 'vip')->count();
            $facts['Blacklisted guests'] = (string) $g()->where('data->guest_status', 'blacklisted')->count();
            $facts['Corporate accounts'] = (string) Record::query()->where('register', 'corporate_accounts')->count();
            $ratings = Record::query()->where('register', 'feedback')->get(['data'])->map(fn ($r) => (float) ($r->data['rating'] ?? 0))->filter(fn ($x) => $x > 0);
            $facts['Average rating'] = $ratings->count() ? number_format($ratings->avg(), 1) . ' / 5 (' . $ratings->count() . ' reviews)' : '-';
        }
        if ($module === 'reservations') {
            $res = fn () => Record::query()->where('register', 'reservations');
            $today = now()->utc()->format('Y-m-d');
            $facts['Active reservations'] = (string) $res()->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_out', '>', $today)->count();
            $facts['Arriving today'] = (string) $res()->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_in', $today)->count();
            $facts['Tentative bookings'] = (string) $res()->where('data->status', 'tentative')->count();
            $facts['Waiting list'] = (string) Record::query()->where('register', 'waitlist')->where('data->status', 'waiting')->count();
        }
        if ($module === 'kitchen') {
            $kf = app(\App\Services\KitchenService::class)->facts();
            $facts['Open orders'] = (string) $kf['open'];
            $facts['Dishes in the kitchen'] = (string) $kf['kitchen'];
            $facts['Dishes on the menu'] = (string) Record::query()->where('register', 'menu_items')->count();
            $facts['Tables'] = (string) Record::query()->where('register', 'rest_tables')->count();
        }
        if ($module === 'accounting') {
            $af = app(\App\Services\AccountingService::class)->facts(auth()->user());
            $facts['Accounts'] = (string) $af['accounts'];
            $facts['Vouchers this month'] = (string) $af['vouchers'];
            $facts['Cash and bank'] = \App\Support\Money::format($af['cash'], app(\App\Services\RecordService::class)->currency());
            $facts['Books closed through'] = $af['closed'] ?? 'not closed';
        }
        if ($module === 'hr') {
            $hf = app(\App\Services\HrService::class)->facts(auth()->user());
            $facts['Open advertisements'] = (string) $hf['open_ads'];
            $facts['New applications'] = (string) $hf['new_applications'];
            $facts['Interviews coming'] = (string) $hf['interviews'];
            $facts['Offers open'] = (string) $hf['offers'];
            $facts['Active staff'] = (string) $hf['staff'];
            $pf = app(\App\Services\HrPeopleService::class)->facts(auth()->user());
            $facts['Leave to decide'] = (string) $pf['pending_leave'];
            $facts['Absent today'] = (string) $pf['absent_today'];
            $facts['Trainings planned'] = (string) $pf['planned_training'];
            $facts['Open disciplinary cases'] = (string) $pf['open_cases'];
            $facts['Exits in progress'] = (string) $pf['exits'];
        }
        if ($module === 'security') {
            $sf = app(\App\Services\SecurityService::class)->facts(auth()->user());
            $facts['Visitors inside'] = (string) $sf['visitors_in'];
            $facts['Visitors expected today'] = (string) $sf['visitors_expected'];
            $facts['Open incidents'] = (string) $sf['incidents_open'];
            $facts['High severity open'] = (string) $sf['incidents_high'];
            $facts['Patrols today'] = (string) $sf['patrols_today'];
            $facts['Keys out or lost'] = (string) $sf['keys_out'];
            $facts['Inside restricted areas'] = (string) $sf['inside'];
        }
        if ($module === 'marketing') {
            $kf = app(\App\Services\MarketingService::class)->facts(auth()->user());
            $facts['Draft campaigns'] = (string) $kf['draft'];
            $facts['Scheduled campaigns'] = (string) $kf['scheduled'];
            $facts['Campaigns sent'] = (string) $kf['sent'];
            $facts['Promotions running'] = (string) $kf['promos'];
            $facts['Posts scheduled'] = (string) $kf['posts'];
            $facts['Active segments'] = (string) $kf['segments'];
        }
        if ($module === 'messages') {
            $xf = app(\App\Services\MessagesService::class)->facts(auth()->user());
            $facts['Unread chat messages'] = (string) $xf['chat'];
            $facts['Calls today'] = (string) $xf['calls_today'];
            $facts['Follow-ups needed'] = (string) $xf['follow_ups'];
            $facts['Draft notices'] = (string) $xf['drafts'];
            $facts['Documents waiting'] = (string) $xf['docs'];
            $facts['Reminders due'] = (string) $xf['reminders'];
        }
        if ($module === 'network') {
            $nu = auth()->user();
            $nacc = app(\App\Support\TenantContext::class)->accountId();
            $nown = $nacc !== null ? ['account', (string) $nacc] : ((($nu->scope ?? '') === 'network' && !empty($nu->partner_network_id)) ? ['network', (string) $nu->partner_network_id] : null);
            if ($nown !== null) {
                $nf = app(\App\Services\NetworkService::class)->facts($nown[0], $nown[1]);
                $facts['Hotels brought in'] = (string) $nf['hotels'];
                $facts['Wallet balance'] = (string) $nf['balance'];
                $facts['Payout requests waiting'] = (string) $nf['pending'];
                if ($nown[0] === 'account') {
                    $facts['Points'] = (string) $nf['points'];
                }
            }
        }
        if ($module === 'reports') {
            $rf = app(\App\Services\ReportsService::class)->facts();
            $facts['Occupancy today'] = $rf['occupancy'] === null ? '-' : $rf['occupancy'] . '%';
            $facts['Room revenue today'] = $rf['revenue'] === null ? '-' : \App\Support\Money::format($rf['revenue'], $rf['cur']);
            $facts['Reports'] = '6 and the Export Centre';
        }
        if ($module === 'standards') {
            $sf = app(\App\Services\StandardsService::class)->facts();
            $facts['Standards on'] = (string) $sf['standards'];
            $facts['Checklists on'] = (string) $sf['checklists'];
            $facts['Inspections, last 30 days'] = (string) $sf['runs'];
            $facts['Average score'] = $sf['average'] === null ? '-' : $sf['average'] . '%';
            $facts['Jobs timed today'] = (string) $sf['timers'];
        }
        if ($module === 'spa') {
            $pf = app(\App\Services\SpaService::class)->facts(app(\App\Services\FrontDeskService::class)->today(auth()->user()));
            $facts['Services on'] = (string) $pf['services'];
            $facts['Therapists on'] = (string) $pf['therapists'];
            $facts['Bookings today'] = (string) $pf['today'];
            $facts['Booked value today'] = \App\Support\Money::format($pf['value'], app(\App\Services\RecordService::class)->currency());
        }
        if ($module === 'revenue') {
            $rf = app(\App\Services\RevenueService::class)->facts();
            $facts['Occupancy today'] = $rf['occupancy'] . '%';
            $facts['Rate rules on'] = (string) $rf['rules'];
            $facts['Restrictions on'] = (string) $rf['restrictions'];
            $facts['Overbooking rules on'] = (string) $rf['overbooking'];
            $facts['Competitor rates ahead'] = (string) $rf['competitor'];
        }
        if ($module === 'channel') {
            $cf = app(\App\Services\ChannelService::class)->facts(auth()->user());
            $facts['Active channels'] = (string) $cf['active'];
            $facts['Paused channels'] = (string) $cf['paused'];
            $facts['Room mappings'] = (string) $cf['maps'];
            $facts['Bookings waiting'] = (string) $cf['waiting'];
            $facts['Bookings that failed'] = (string) $cf['failed'];
            $facts['Pushes not sent yet'] = (string) $cf['prepared'];
        }
        if ($module === 'subscription') {
            $sacc = app(\App\Support\TenantContext::class)->accountId();
            if ($sacc !== null) {
                $sf = app(\App\Services\SubscriptionService::class)->facts((string) $sacc);
                $facts['Plan'] = (string) $sf['plan'];
                $facts['Status'] = (string) $sf['state'];
                $facts['Days left'] = (string) $sf['days'];
                $facts['Open invoice'] = (string) $sf['open'];
                $facts['Ways of paying'] = (string) $sf['methods'];
            }
        }
        if ($module === 'maintenance') {
            $mf = app(\App\Services\MaintenanceService::class)->facts(auth()->user());
            $facts['Open work orders'] = (string) $mf['open'];
            $facts['Urgent'] = (string) $mf['urgent'];
            $facts['Overdue'] = (string) $mf['overdue'];
            $facts['Routine jobs due'] = (string) $mf['due_pm'];
            $facts['Warranties ending (60 days)'] = (string) $mf['warranty'];
            $facts['Assets under repair'] = (string) $mf['under_repair'];
        }
        if ($module === 'transport') {
            $tf = app(\App\Services\TransportService::class)->facts(auth()->user());
            $facts['Trips today'] = (string) $tf['trips_today'];
            $facts['Trips not finished'] = (string) $tf['trips_open'];
            $facts['Vehicles available'] = (string) $tf['vehicles'];
            $facts['Airport pickups today'] = (string) $tf['pickups_today'];
            $facts['Papers ending in 30 days'] = (string) $tf['expiring'];
        }
        if ($module === 'banquets') {
            $bf = app(\App\Services\BanquetService::class)->facts(auth()->user());
            $facts['Coming events'] = (string) $bf['upcoming'];
            $facts['Open enquiries'] = (string) $bf['enquiries'];
            $facts['Halls'] = (string) $bf['halls'];
        }
        if ($module === 'purchasing') {
            $pu = app(\App\Services\PurchasingService::class);
            $pay = $pu->payables(auth()->user());
            $facts['Suppliers'] = (string) Record::query()->where('register', 'suppliers')->count();
            $facts['Waiting for approval'] = (string) (Record::query()->where('register', 'purchase_requests')->where('data->status', 'open')->count()
                + Record::query()->where('register', 'purchase_orders')->where('data->status', 'submitted')->count());
            $facts['Orders to receive'] = (string) Record::query()->where('register', 'purchase_orders')->whereIn('data->status', ['approved', 'partial'])->count();
            $facts['Owed to suppliers'] = \App\Support\Money::format($pay['owed'], app(\App\Services\RecordService::class)->currency());
            $facts['Bills past due'] = (string) $pay['overdue'];
        }
        if ($module === 'inventory') {
            $sv = app(\App\Services\StockService::class);
            $facts['Items'] = (string) Record::query()->where('register', 'inv_items')->count();
            $facts['Stores'] = (string) Record::query()->where('register', 'inv_stores')->count();
            $facts['Items to reorder'] = (string) count($sv->alerts());
            $facts['Batches expired or expiring in 30 days'] = (string) count($sv->expiring(30));
        }
        if ($module === 'housekeeping') {
            $hk = app(\App\Services\HousekeepingService::class);
            $c = $hk->board()['counts'];
            $facts['Dirty rooms'] = (string) $c['dirty'];
            $facts['Clean or inspected'] = (string) ($c['clean'] + $c['inspected']);
            $facts['Out of order or service'] = (string) ($c['out_of_order'] + $c['out_of_service']);
            $facts['Open tasks'] = (string) Record::query()->where('register', 'hk_tasks')->whereIn('data->status', ['open', 'in_progress'])->count();
            $facts['Linen items below par'] = (string) $hk->belowPar();
        }
        if ($module === 'billing') {
            $bill = app(\App\Services\BillingService::class);
            $open = Record::query()->where('register', 'folios')->where('data->status', 'open')->limit(300)->get();
            $facts['Open folios'] = (string) $open->count();
            $facts['Owed on open folios'] = $bill->money((int) $open->sum(fn ($f) => $bill->totals($f)['due']));
            $facts['Deposits held'] = (string) Record::query()->where('register', 'deposits')->where('data->status', 'held')->count();
            $facts['Invoices'] = (string) Record::query()->where('register', 'invoices')->count();
        }
        if ($module === 'front_desk') {
            $res = fn () => Record::query()->where('register', 'reservations');
            $today = app(\App\Services\FrontDeskService::class)->today($user);
            $facts['Arriving today'] = (string) $res()->whereIn('data->status', ['tentative', 'confirmed'])->where('data->check_in', '<=', $today)->count();
            $facts['Leaving today'] = (string) $res()->where('data->status', 'checked_in')->where('data->check_out', '<=', $today)->count();
            $facts['Guests in-house (rooms)'] = (string) $res()->where('data->status', 'checked_in')->count();
            $facts['Last night audit'] = (string) (Record::query()->where('register', 'night_audits')->max('data->day') ?: '-');
        }
        if ($module === 'profile' && $ctx->accountId()) {
            $a = HotelAccount::query()->with('plan')->find($ctx->accountId());
            if ($a) {
                $fmt = app(FormatService::class);
                $facts['Hotel or chain'] = (string) $a->name;
                $facts['Type'] = $a->account_type === 'chain' ? 'Chain / group' : 'Independent hotel';
                $facts['Plan'] = $a->plan ? (string) $a->plan->name : '-';
                $facts['Trial ends'] = $a->trial_ends_at ? $fmt->date($a->trial_ends_at, $user) : '-';
                $facts['Web address'] = (string) ($a->slug ?? '-');
            }
        }

        $band = null;
        try {
            $band = app(\App\Services\ChartService::class)->moduleBand($user, $module);
        } catch (\Throwable $e) {
            $band = null;   // a chart problem never stops the section page
        }

        return view('modules.show', [
            'band' => $band,
            'module' => $module,
            'title' => T::module($module),
            'phase' => $meta['phase'],
            'features' => $features,
            'facts' => $facts,
        ]);
    }

    public function feature(string $module, string $feature)
    {
        $fkey = $module . '.' . $feature;
        if (isset(Modules::BUILT[$fkey])) {
            return redirect()->route(Modules::BUILT[$fkey]);
        }
        $meta = Modules::all()[$module];

        return view('modules.feature', [
            'module' => $module,
            'moduleTitle' => T::module($module),
            'label' => Modules::features($module)[$fkey],
            'phase' => self::PHASE_OVERRIDE[$fkey] ?? $meta['phase'],
        ]);
    }
}
