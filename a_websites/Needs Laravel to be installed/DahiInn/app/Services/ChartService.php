<?php
// Dahiinn P8.S9 ID-0006 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The numbers behind the charts (sub-phase 8.4). The server calculates every figure; the browser only draws.
 * What a person sees follows his permissions: a chart whose module he may not open is left out of the page and out of the JSON.
 * Colours are never part of the data: the browser takes them from the active theme.
 */
class ChartService
{
    /** Chart types and the Settings option that switches each one (tabs and the phase wheel share one switch). */
    public const TYPES = ['area', 'mirror', 'tubes', 'rings', 'hbars', 'donut', 'gauge', 'radar', 'barline', 'mountains', 'monthbars', 'tabs', 'wheel', 'funnel', 'waterfall', 'bullet', 'heatmap', 'table', 'matrix'];
    public const PALETTES = ['ocean' => 'Ocean', 'emerald' => 'Emerald', 'sunset' => 'Sunset', 'violet' => 'Violet', 'slate' => 'Slate'];

    /** The dashboards: id => [title, description, module that must be open]. More are added in the next builds. */
    public const DASHBOARDS = [
        'overview' => ['Hotel overview', 'Occupancy, money, bookings, reviews and work in one place.', 'reports'],
        'gallery' => ['Chart Gallery', 'Every chart type with sample numbers, to see the style in each colour theme.', 'reports'],
    ];

    public function __construct(private TenantContext $ctx, private OptionService $opts)
    {
    }

    /* ----------------------------------------------------------------- switches and limits ----------------------------------------------------------------- */

    public function on(): bool
    {
        return $this->opts->on('charts_on');
    }

    /** Power BI style features (KPI targets, slicers, click filters). When off the server ignores every filter parameter. */
    public function pbi(): bool
    {
        return $this->opts->on('chart_powerbi');
    }

    public function typeOn(string $type): bool
    {
        $key = $type === 'wheel' ? 'tabs' : $type;
        return in_array($type, self::TYPES, true) && $this->opts->on('chart_t_' . $key);
    }

    /** Settings the browser needs to draw (nothing secret). */
    public function config(): array
    {
        $types = [];
        foreach (self::TYPES as $t) {
            $types[$t] = $this->typeOn($t);
        }
        return [
            'types' => $types,
            'export' => $this->opts->on('chart_export'),
            'topN' => (int) $this->opts->get('chart_top_n'),
            'maxPoints' => (int) $this->opts->get('chart_max_points'),
            'powerbi' => $this->pbi(),
            'savedViews' => $this->pbi() && $this->opts->on('chart_saved_views'),
        ];
    }

    /** Why this person may not open the chart pages, or null. */
    public function denial(User $u): ?string
    {
        if ($this->ctx->accountId() === null) {
            return 'Charts belong to a hotel or chain. Open a hotel workspace first.';
        }
        if (!$this->on()) {
            return 'Charts are switched off in Settings.';
        }
        if (app(FeatureService::class)->denial($u, 'reports') !== null || !app(PermissionService::class)->can($u, 'mod_reports', 'view')) {
            return 'You do not have permission for Reports & Analytics, which holds the charts.';
        }
        return null;
    }

    /** Why this person may not open the Charts & Power BI page, or null. (Any signed-in person of a hotel may; the pages inside check their own permissions.) */
    public function hubDenial(User $u): ?string
    {
        if ($this->ctx->accountId() === null) {
            return 'Charts belong to a hotel or chain. Open a hotel workspace first.';
        }
        if (!$this->on()) {
            return 'Charts are switched off in Settings.';
        }
        return null;
    }

    public function visibleTo(User $u): bool
    {
        try {
            return $this->hubDenial($u) === null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function moduleOpen(User $u, string $module): bool
    {
        return app(FeatureService::class)->denial($u, $module) === null;
    }

    /* ----------------------------------------------------------------- dashboards ----------------------------------------------------------------- */

    /** The dashboard JSON: {asOf, currency, kpis[], charts[]}. One failing chart becomes a message, never a broken page. */
    public function dashboard(User $u, string $id): ?array
    {
        if (str_starts_with($id, 'module-')) {
            $mod = substr($id, 7);
            $m = app(ModuleChartService::class);
            return $m->denial($u, $mod) === null ? $m->build($u, $mod, $this) : null;
        }
        if (!isset(self::DASHBOARDS[$id])) {
            return null;
        }
        $today = app(FrontDeskService::class)->today($u);
        $cur = app(RecordService::class)->currency();
        $out = ['asOf' => $today, 'currency' => $cur, 'kpis' => [], 'charts' => []];

        if ($id === 'gallery') {
            $out['kpis'] = $this->sampleKpis();
            foreach ($this->sample() as $c) {
                if ($this->typeOn($c['type'])) {
                    $out['charts'][] = $c;
                }
            }
            return $out;
        }

        $ctx = new DashContext($this, $u, $today);
        $pb = $this->pbi();
        if ($pb) {
            $q = request();
            $d = (int) $q->query('days', 14);
            $ctx->days = in_array($d, [7, 14, 30, 90], true) ? $d : 14;
            $cat = (string) $q->query('cat', '');
            $ctx->cat = preg_match('/^[a-z0-9_]{1,40}$/', $cat) === 1 ? $cat : '';
            $mo = (string) $q->query('month', '');
            $ctx->month = (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mo) === 1 && substr($mo, 0, 4) === substr($today, 0, 4)) ? $mo : '';
            $out['slicers'] = [['param' => 'days', 'label' => 'Period', 'value' => (string) $ctx->days, 'options' => [['id' => '7', 'label' => '7 days'], ['id' => '14', 'label' => '14 days'], ['id' => '30', 'label' => '30 days'], ['id' => '90', 'label' => '90 days']]]];
            $out['filters'] = [];
            if ($ctx->cat !== '') {
                $out['filters'][] = ['param' => 'cat', 'label' => 'Department', 'value' => ucfirst(str_replace('_', ' ', $ctx->cat))];
            }
            if ($ctx->month !== '') {
                $out['filters'][] = ['param' => 'month', 'label' => 'Month', 'value' => $ctx->month];
            }
        }
        foreach ($this->overviewKpis() as [$module, $fn]) {
            if (!$this->moduleOpen($u, $module)) {
                continue;
            }
            try {
                $k = $this->{$fn}($ctx);
                if ($k) {
                    $out['kpis'][] = $k;
                }
            } catch (\Throwable $e) {
                // a figure that cannot be calculated is left out; the others stay
            }
        }
        foreach ($this->overviewCharts() as [$cid, $type, $title, $sub, $size, $module, $fn]) {
            if (!$this->moduleOpen($u, $module) || !$this->typeOn($type)) {
                continue;
            }
            try {
                $out['charts'][] = ['id' => $cid, 'type' => $type, 'title' => $title, 'sub' => $sub, 'size' => $size, 'data' => $this->{$fn}($ctx)];
            } catch (\Throwable $e) {
                $out['charts'][] = ['id' => $cid, 'type' => $type, 'title' => $title, 'sub' => $sub, 'size' => $size, 'error' => 'This chart could not be calculated.'];
            }
        }
        return $out;
    }

    /** The address a section's band loads its numbers from, or null when this person gets no band there. */
    public function moduleBand(User $u, string $module): ?array
    {
        $m = app(ModuleChartService::class);
        if (!$this->on() || !$m->possible($u, $module)) {
            return null;
        }
        return ['url' => route('charts.data', ['id' => 'module-' . $module]), 'config' => $this->config()];
    }

    /** Some overview charts by id, for the front page of a section. */
    public function reuse(User $u, string $today, array $ids): array
    {
        $ctx = new DashContext($this, $u, $today);
        $out = [];
        foreach ($this->overviewCharts() as [$cid, $type, $title, $sub, $size, $module, $fn]) {
            if (!in_array($cid, $ids, true) || !$this->moduleOpen($u, $module) || !$this->typeOn($type)) {
                continue;
            }
            try {
                $out[] = ['id' => $cid, 'type' => $type, 'title' => $title, 'sub' => $sub, 'size' => $size, 'data' => $this->{$fn}($ctx)];
            } catch (\Throwable $e) {
                $out[] = ['id' => $cid, 'type' => $type, 'title' => $title, 'sub' => $sub, 'size' => $size, 'error' => 'This chart could not be calculated.'];
            }
        }
        return $out;
    }

    /** The ids of the overview charts (the front-page bands may only name these). */
    public function overviewIds(): array
    {
        return array_column($this->overviewCharts(), 0);
    }

    private function overviewKpis(): array
    {
        return [['front_desk', 'kInHouse'], ['front_desk', 'kOccupancy'], ['front_desk', 'kArrivals'], ['billing', 'kCharges'], ['maintenance', 'kOpenWork'], ['purchasing', 'kBillsOwed']];
    }

    private function overviewCharts(): array
    {
        return [
            ['occupancy', 'area', 'Occupancy by day', 'Share of sellable rooms with a guest, in percent', 'l', 'front_desk', 'cOccupancy'],
            ['gauge', 'gauge', 'Occupancy today', 'Rooms with a guest now', 's', 'front_desk', 'cGauge'],
            ['money', 'mirror', 'Charges and payments by day', 'Charges up, payments down', 'l', 'billing', 'cMoney'],
            ['rooms', 'tubes', 'Room status', 'Share of all rooms, in percent', 's', 'housekeeping', 'cRoomStatus'],
            ['departments', 'hbars', 'Charges by department', 'Money posted to guest bills. Click a bar to filter the other charts', 's', 'billing', 'cDepartments'],
            ['pipeline', 'rings', 'Reservations by stage', 'Number of reservations', 's', 'reservations', 'cPipeline'],
            ['sources', 'donut', 'Where bookings come from', 'Share of bookings', 's', 'reservations', 'cSources'],
            ['reviews', 'radar', 'Guest reviews', 'Average of 1 to 5, this month and earlier', 's', 'guests', 'cReviews'],
            ['daily', 'barline', 'Daily charges with a 3-day average', 'Bars: charges. Line: 3-day average. Shows the clicked month', 'l', 'billing', 'cDaily'],
            ['movement', 'mountains', 'Arrivals and departures', 'From a week ago to a week ahead', 'l', 'front_desk', 'cMovement'],
            ['months', 'monthbars', 'Charges by month, this year', 'Click a month to see its days', 's', 'billing', 'cMonths'],
            ['work', 'tabs', 'Maintenance', 'Open work orders', 's', 'maintenance', 'cWork'],
            ['day', 'wheel', 'The day so far', 'Progress of today\'s routine', 's', 'front_desk', 'cDay'],
            ['funnel', 'funnel', 'Reservation funnel', 'Reservations at each stage, against the largest stage', 's', 'reservations', 'cPipeline'],
            ['heat', 'heatmap', 'Occupancy, last four weeks', 'One row per week, Monday to Sunday. A stronger colour is a fuller hotel', 'l', 'front_desk', 'cHeat'],
            ['target', 'bullet', 'Occupancy against the target', 'The tick is the target set in Settings', 's', 'front_desk', 'cBullet'],
            ['cashflow', 'waterfall', 'Charges, payments and the difference', 'For the period chosen above', 's', 'billing', 'cCashflow'],
            ['deptweeks', 'matrix', 'Charges by department and week', 'The largest departments over the last four weeks', 'l', 'billing', 'cDeptWeeks'],
            ['last7', 'table', 'The last seven days', 'Occupancy is coloured against the target', 'l', 'front_desk', 'cLast7'],
        ];
    }

    /* ----------------------------------------------------------------- figure tiles ----------------------------------------------------------------- */

    /** A change line for a figure card: direction, words and whether the direction is good. */
    private function delta(float $now, float $then, string $unit, string $vs, bool $upIsGood = true, bool $percent = false): ?array
    {
        if ($percent) {
            if ($then <= 0) {
                return null;
            }
            $diff = ($now - $then) / $then * 100;
            $unit = '%';
        } else {
            $diff = $now - $then;
        }
        $dir = $diff > 0.049 ? 'up' : ($diff < -0.049 ? 'down' : 'flat');
        $text = ($dir === 'flat' ? 'No change' : sprintf('%+.1f', $diff) . ($unit === '%' ? '%' : ' ' . $unit)) . ' vs ' . $vs;
        return ['text' => $text, 'dir' => $dir, 'good' => $dir === 'flat' ? null : (($dir === 'up') === $upIsGood)];
    }

    private function sparkDays(DashContext $c, callable $f, int $n = 14): array
    {
        $v = [];
        for ($i = -($n - 1); $i <= 0; $i++) {
            $v[] = round((float) $f($c->day($i)), 2);
        }
        return $v;
    }

    private function kInHouse(DashContext $c): array
    {
        $k = ['label' => 'Guests in house', 'value' => (string) count($c->inHouse()), 'hint' => 'Checked in now'];
        if ($this->pbi()) {
            $k['spark'] = $this->sparkDays($c, fn ($d) => $c->guestsOn($d));
            $k['change'] = $this->delta((float) $c->guestsOn($c->today), (float) $c->guestsOn($c->day(-1)), 'guests', 'yesterday');
        }
        return $k;
    }

    private function kOccupancy(DashContext $c): array
    {
        $now = $c->occupancyOn($c->today);
        $k = ['label' => 'Occupancy today', 'value' => $now . '%', 'hint' => 'Of sellable rooms'];
        if ($this->pbi()) {
            $target = max(1, (int) $this->opts->get('chart_target_occupancy'));
            $k['spark'] = $this->sparkDays($c, fn ($d) => $c->occupancyOn($d));
            $k['change'] = $this->delta($now, $c->occupancyOn($c->day(-7)), 'pts', '7 days ago');
            $k['target'] = ['label' => 'Target ' . $target . '%', 'pct' => round(min(100, $now / $target * 100), 1)];
        }
        return $k;
    }

    private function kArrivals(DashContext $c): array
    {
        $a = 0;
        $d = 0;
        foreach ($c->reservations() as $r) {
            if (in_array($r['status'] ?? '', ['confirmed', 'checked_in', 'tentative'], true) && ($r['check_in'] ?? '') === $c->today) {
                $a++;
            }
            if (in_array($r['status'] ?? '', ['checked_in', 'checked_out'], true) && ($r['check_out'] ?? '') === $c->today) {
                $d++;
            }
        }
        $k = ['label' => 'Arrivals today', 'value' => (string) $a, 'hint' => $d . ' departures today'];
        if ($this->pbi()) {
            $k['spark'] = $this->sparkDays($c, fn ($x) => $c->arrivalsOn($x));
            $k['change'] = $this->delta((float) $a, (float) $c->arrivalsOn($c->day(-1)), 'arrivals', 'yesterday');
        }
        return $k;
    }

    private function kCharges(DashContext $c): array
    {
        $t = $c->allChargesOn($c->today);
        $k = ['label' => 'Charges today', 'value' => $this->money($t, $c), 'hint' => 'Posted to guest bills'];
        if ($this->pbi()) {
            $k['spark'] = $this->sparkDays($c, fn ($d) => $c->allChargesOn($d) / 100);
            $prev = 0;
            for ($i = -7; $i <= -1; $i++) {
                $prev += $c->allChargesOn($c->day($i));
            }
            $k['change'] = $this->delta((float) $t, $prev / 7, '%', 'the last 7 days average', true, true);
        }
        return $k;
    }

    private function kOpenWork(DashContext $c): array
    {
        $n = Record::query()->where('register', 'work_orders')->whereIn('data->status', ['open', 'in_progress', 'on_hold'])->count();
        return ['label' => 'Open work orders', 'value' => (string) $n, 'hint' => 'Maintenance'];
    }

    private function kBillsOwed(DashContext $c): array
    {
        $owed = 0;
        foreach (Record::query()->where('register', 'supplier_bills')->get(['data']) as $b) {
            $owed += max(0, (int) ($b->data['amount'] ?? 0) - (int) ($b->data['paid'] ?? 0));
        }
        return ['label' => 'Owed to suppliers', 'value' => $this->money($owed, $c), 'hint' => 'Unpaid supplier bills'];
    }

    private function money(int $minor, DashContext $c): string
    {
        return $c->currency . ' ' . number_format($minor / 100, 2);
    }

    /* ----------------------------------------------------------------- charts of the overview ----------------------------------------------------------------- */

    private function cOccupancy(DashContext $c): array
    {
        $labels = [];
        $vals = [];
        for ($i = -($c->days - 1); $i <= 0; $i++) {
            $d = $c->day($i);
            $labels[] = substr($d, 5);
            $vals[] = $c->occupancyOn($d);
        }
        return ['labels' => $labels, 'series' => [['name' => 'Occupancy %', 'values' => $vals]]];
    }

    private function cHeat(DashContext $c): array
    {
        $rows = [];
        $vals = [];
        for ($w = 0; $w < 4; $w++) {
            $row = array_fill(0, 7, null);
            for ($i = 0; $i < 7; $i++) {
                $d = $c->day(-27 + 7 * $w + $i);
                $n = (int) (new DateTimeImmutable($d, new DateTimeZone('UTC')))->format('N') - 1;
                $row[$n] = $c->occupancyOn($d);
            }
            $rows[] = 'From ' . substr($c->day(-27 + 7 * $w), 5);
            $vals[] = $row;
        }
        return ['rows' => $rows, 'cols' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'values' => $vals, 'max' => 100];
    }

    private function cBullet(DashContext $c): array
    {
        $target = max(1, (int) $this->opts->get('chart_target_occupancy'));
        $avg = function (int $n) use ($c): float {
            $s = 0.0;
            for ($i = -($n - 1); $i <= 0; $i++) {
                $s += $c->occupancyOn($c->day($i));
            }
            return round($s / $n, 1);
        };
        return ['items' => [
            ['label' => 'Today', 'value' => $c->occupancyOn($c->today), 'target' => $target, 'max' => 100],
            ['label' => 'Last 7 days, average', 'value' => $avg(7), 'target' => $target, 'max' => 100],
            ['label' => 'Last 30 days, average', 'value' => $avg(30), 'target' => $target, 'max' => 100],
        ]];
    }

    private function cCashflow(DashContext $c): array
    {
        $ch = 0;
        $pay = 0;
        for ($i = -(min($c->days, 30) - 1); $i <= 0; $i++) {
            $d = $c->day($i);
            $ch += $c->allChargesOn($d);
            $pay += $c->paymentsOn($d);
        }
        return ['items' => [['label' => 'Charges', 'value' => round($ch / 100, 2)], ['label' => 'Payments', 'value' => -round($pay / 100, 2)]], 'total' => 'Difference'];
    }

    private function cDeptWeeks(DashContext $c): array
    {
        $start = $c->day(-27);
        $by = [];
        $tot = [];
        $s0 = new DateTimeImmutable($start, new DateTimeZone('UTC'));
        foreach ($c->charges() as $x) {
            $d = (string) ($x['date'] ?? '');
            if ($d < $start || $d > $c->today) {
                continue;
            }
            $w = intdiv((int) $s0->diff(new DateTimeImmutable($d, new DateTimeZone('UTC')))->days, 7);
            if ($w < 0 || $w > 3) {
                continue;
            }
            $k = (string) ($x['category'] ?? 'other');
            $by[$k][$w] = ($by[$k][$w] ?? 0) + (int) ($x['amount'] ?? 0);
            $tot[$k] = ($tot[$k] ?? 0) + (int) ($x['amount'] ?? 0);
        }
        arsort($tot);
        $rows = [];
        foreach (array_slice(array_keys($tot), 0, 6) as $k) {
            $v = [];
            for ($w = 0; $w < 4; $w++) {
                $v[] = round(($by[$k][$w] ?? 0) / 100, 2);
            }
            $rows[] = ['label' => ucfirst(str_replace('_', ' ', $k)), 'values' => $v];
        }
        $cols = [];
        for ($w = 0; $w < 4; $w++) {
            $cols[] = 'From ' . substr($c->day(-27 + 7 * $w), 5);
        }
        return ['rowsLabel' => 'Department', 'cols' => $cols, 'rows' => $rows, 'totals' => true];
    }

    private function cLast7(DashContext $c): array
    {
        $t = max(1, (int) $this->opts->get('chart_target_occupancy'));
        $rows = [];
        for ($i = -6; $i <= 0; $i++) {
            $d = $c->day($i);
            $rows[] = [substr($d, 5), $c->occupancyOn($d), $c->arrivalsOn($d), round($c->allChargesOn($d) / 100, 2)];
        }
        return ['columns' => [
            ['label' => 'Day'],
            ['label' => 'Occupancy %', 'align' => 'end', 'good' => $t, 'bad' => (int) round($t * 0.7)],
            ['label' => 'Arrivals', 'align' => 'end'],
            ['label' => 'Charges (' . $c->currency . ')', 'kind' => 'bar'],
        ], 'rows' => $rows];
    }

    private function cGauge(DashContext $c): array
    {
        return ['value' => $c->occupancyOn($c->today), 'max' => 100, 'label' => 'Occupancy %'];
    }

    private function cMoney(DashContext $c): array
    {
        $labels = [];
        $up = [];
        $down = [];
        for ($i = -(min($c->days, 31) - 1); $i <= 0; $i++) {
            $d = $c->day($i);
            $labels[] = substr($d, 5);
            $up[] = $c->chargesOn($d) / 100;
            $down[] = $c->paymentsOn($d) / 100;
        }
        return ['labels' => $labels, 'up' => $up, 'down' => $down];
    }

    private function cRoomStatus(DashContext $c): array
    {
        $n = max(1, count($c->rooms()));
        $by = [];
        foreach ($c->rooms() as $r) {
            $s = (string) ($r['status'] ?? 'clean');
            $by[$s] = ($by[$s] ?? 0) + 1;
        }
        $names = ['clean' => 'Clean', 'inspected' => 'Inspected', 'dirty' => 'Dirty', 'out_of_order' => 'Out of order', 'out_of_service' => 'Out of service'];
        $items = [];
        foreach ($names as $k => $label) {
            if (!empty($by[$k])) {
                $items[] = ['label' => $label, 'value' => round($by[$k] / $n * 100, 1)];
            }
        }
        return ['items' => $items];
    }

    private function cDepartments(DashContext $c): array
    {
        $from = $c->day(-($c->days - 1));
        $by = [];
        foreach ($c->charges() as $x) {
            $d = (string) ($x['date'] ?? '');
            if ($d >= $from && $d <= $c->today) {
                $k = (string) ($x['category'] ?? 'other');
                $by[$k] = ($by[$k] ?? 0) + (int) ($x['amount'] ?? 0);
            }
        }
        arsort($by);
        $items = [];
        foreach (array_slice($by, 0, max(3, (int) $this->opts->get('chart_top_n')), true) as $k => $v) {
            $items[] = ['id' => (string) $k, 'label' => ucfirst(str_replace('_', ' ', $k)), 'value' => round($v / 100, 2), 'on' => $c->cat !== '' && $c->cat === (string) $k];
        }
        return ['items' => $items, 'click' => 'cat'];
    }

    private function cPipeline(DashContext $c): array
    {
        $n = ['tentative' => 0, 'confirmed' => 0, 'checked_in' => 0, 'checked_out' => 0];
        foreach ($c->reservations() as $r) {
            $s = (string) ($r['status'] ?? '');
            if (isset($n[$s])) {
                $n[$s]++;
            }
        }
        return ['steps' => [['label' => 'Tentative', 'value' => $n['tentative']], ['label' => 'Confirmed', 'value' => $n['confirmed']], ['label' => 'In house', 'value' => $n['checked_in']], ['label' => 'Departed', 'value' => $n['checked_out']]]];
    }

    private function cSources(DashContext $c): array
    {
        $by = [];
        foreach ($c->reservations() as $r) {
            if (in_array($r['status'] ?? '', ['cancelled', 'no_show'], true)) {
                continue;
            }
            $k = (string) ($r['source'] ?? 'other');
            $by[$k] = ($by[$k] ?? 0) + 1;
        }
        $segs = [];
        foreach ($by as $k => $v) {
            $segs[] = ['label' => ucfirst(str_replace('_', ' ', $k)), 'value' => $v];
        }
        return ['segments' => $segs, 'center' => ['value' => array_sum($by), 'label' => 'bookings']];
    }

    private function cReviews(DashContext $c): array
    {
        $axes = ['cleanliness' => 'Cleanliness', 'service' => 'Service', 'location' => 'Location', 'value' => 'Value', 'rating' => 'Overall'];
        $month = substr($c->today, 0, 7);
        $now = array_fill_keys(array_keys($axes), []);
        $old = array_fill_keys(array_keys($axes), []);
        foreach (Record::query()->where('register', 'feedback')->get(['data']) as $f) {
            $d = (array) $f->data;
            $bucket = substr((string) ($d['date'] ?? ''), 0, 7) === $month ? 'now' : 'old';
            foreach ($axes as $k => $_) {
                $v = (float) ($d[$k] ?? 0);
                if ($v >= 1 && $v <= 5) {
                    ${$bucket}[$k][] = $v;
                }
            }
        }
        $avg = fn (array $a) => $a ? round(array_sum($a) / count($a), 2) : 0;
        return [
            'axes' => array_values($axes), 'max' => 5,
            'series' => [['name' => 'This month', 'values' => array_map($avg, array_values($now))], ['name' => 'Earlier', 'values' => array_map($avg, array_values($old))]],
        ];
    }

    private function cDaily(DashContext $c): array
    {
        $labels = [];
        $bars = [];
        if ($c->month !== '') {
            // drill-down: every day of the chosen month
            $first = $c->month . '-01';
            $n = (int) date('t', strtotime($first));
            for ($i = 0; $i < $n; $i++) {
                $d = date('Y-m-d', strtotime($first . ' +' . $i . ' day'));
                $labels[] = substr($d, 5);
                $bars[] = round($c->chargesOn($d) / 100, 2);
            }
            $line = [];
            foreach ($bars as $k => $v) {
                $w = array_slice($bars, max(0, $k - 2), min(3, $k + 1));
                $line[] = round(array_sum($w) / max(1, count($w)), 2);
            }
            return ['labels' => $labels, 'bars' => $bars, 'line' => $line, 'names' => ['bars' => 'Charges', 'line' => '3-day average']];
        }
        $n = min(30, max(7, $c->days)) + 2;
        for ($i = -($n - 1); $i <= 0; $i++) {
            $d = $c->day($i);
            $labels[] = substr($d, 5);
            $bars[] = round($c->chargesOn($d) / 100, 2);
        }
        $line = [];
        foreach ($bars as $k => $v) {
            $w = array_slice($bars, max(0, $k - 2), min(3, $k + 1));
            $line[] = round(array_sum($w) / max(1, count($w)), 2);
        }
        return ['labels' => array_slice($labels, 2), 'bars' => array_slice($bars, 2), 'line' => array_slice($line, 2), 'names' => ['bars' => 'Charges', 'line' => '3-day average']];
    }

    private function cMovement(DashContext $c): array
    {
        $labels = [];
        $a = [];
        $d = [];
        for ($i = -7; $i <= 6; $i++) {
            $day = $c->day($i);
            $labels[] = substr($day, 5);
            $a[] = 0;
            $d[] = 0;
        }
        foreach ($c->reservations() as $r) {
            if (in_array($r['status'] ?? '', ['cancelled', 'no_show', 'tentative'], true)) {
                continue;
            }
            $i = (int) round((strtotime((string) ($r['check_in'] ?? '')) - strtotime($c->today)) / 86400);
            $o = (int) round((strtotime((string) ($r['check_out'] ?? '')) - strtotime($c->today)) / 86400);
            if ($i >= -7 && $i <= 6) {
                $a[$i + 7]++;
            }
            if ($o >= -7 && $o <= 6) {
                $d[$o + 7]++;
            }
        }
        return ['labels' => $labels, 'series' => [['name' => 'Arrivals', 'values' => $a], ['name' => 'Departures', 'values' => $d]]];
    }

    private function cMonths(DashContext $c): array
    {
        $m = array_fill(0, 12, 0);
        $year = substr($c->today, 0, 4);
        foreach ($c->charges() as $x) {
            if ($c->cat !== '' && (string) ($x['category'] ?? 'other') !== $c->cat) {
                continue;
            }
            $d = (string) ($x['date'] ?? '');
            if (substr($d, 0, 4) === $year) {
                $m[(int) substr($d, 5, 2) - 1] += (int) ($x['amount'] ?? 0);
            }
        }
        $ids = [];
        for ($i = 1; $i <= 12; $i++) {
            $ids[] = sprintf('%s-%02d', $year, $i);
        }
        return ['values' => array_map(fn ($v) => round($v / 100, 2), $m), 'ids' => $ids, 'click' => 'month', 'sel' => $c->month !== '' ? (int) substr($c->month, 5, 2) - 1 : -1];
    }

    private function cWork(DashContext $c): array
    {
        $by = ['open' => 0, 'in_progress' => 0, 'on_hold' => 0, 'completed' => 0];
        $prio = ['urgent' => 0, 'high' => 0, 'normal' => 0, 'low' => 0];
        foreach (Record::query()->where('register', 'work_orders')->get(['data']) as $w) {
            $s = (string) ($w->data['status'] ?? '');
            if (isset($by[$s])) {
                $by[$s]++;
            }
            if (in_array($s, ['open', 'in_progress', 'on_hold'], true) && isset($prio[$w->data['priority'] ?? ''])) {
                $prio[$w->data['priority']]++;
            }
        }
        $names = ['open' => 'Open', 'in_progress' => 'In progress', 'on_hold' => 'On hold', 'completed' => 'Completed'];
        $segs = [];
        foreach ($names as $k => $l) {
            $segs[] = ['label' => $l, 'value' => $by[$k]];
        }
        $items = [];
        foreach ($prio as $k => $v) {
            $items[] = ['label' => ucfirst($k), 'value' => $v];
        }
        return ['tabs' => [['label' => 'By priority', 'chart' => 'hbars', 'data' => ['items' => $items]], ['label' => 'By status', 'chart' => 'donut', 'data' => ['segments' => $segs, 'center' => ['value' => array_sum($by), 'label' => 'orders']]]]];
    }

    private function cDay(DashContext $c): array
    {
        $arr = 0;
        $arrIn = 0;
        $dep = 0;
        $depOut = 0;
        foreach ($c->reservations() as $r) {
            $s = (string) ($r['status'] ?? '');
            if (($r['check_in'] ?? '') === $c->today && in_array($s, ['confirmed', 'checked_in', 'checked_out'], true)) {
                $arr++;
                $arrIn += $s !== 'confirmed' ? 1 : 0;
            }
            if (($r['check_out'] ?? '') === $c->today && in_array($s, ['checked_in', 'checked_out'], true)) {
                $dep++;
                $depOut += $s === 'checked_out' ? 1 : 0;
            }
        }
        $rooms = max(1, count($c->rooms()));
        $ready = 0;
        foreach ($c->rooms() as $r) {
            $ready += in_array($r['status'] ?? '', ['clean', 'inspected'], true) ? 1 : 0;
        }
        $pc = fn (int $a, int $b) => $b > 0 ? min(100, (int) round($a / $b * 100)) : 100;
        return ['phases' => [
            ['label' => 'Arrivals checked in', 'value' => $pc($arrIn, $arr)],
            ['label' => 'Departures checked out', 'value' => $pc($depOut, $dep)],
            ['label' => 'Rooms ready', 'value' => $pc($ready, $rooms)],
            ['label' => 'Work orders closed', 'value' => $pc(
                Record::query()->where('register', 'work_orders')->where('data->status', 'completed')->count(),
                max(1, Record::query()->where('register', 'work_orders')->whereNotIn('data->status', ['cancelled'])->count())
            )],
        ]];
    }

    /** The tables printed under the charts: today's arrivals and departures (names and rooms). */
    public function todayTables(User $u): array
    {
        $today = app(FrontDeskService::class)->today($u);
        $arr = [];
        $dep = [];
        if (!$this->moduleOpen($u, 'front_desk')) {
            return ['today' => $today, 'arrivals' => [], 'departures' => []];
        }
        foreach (Record::query()->where('register', 'reservations')->get(['data', 'title']) as $r) {
            $d = (array) $r->data;
            $s = (string) ($d['status'] ?? '');
            $row = ['name' => (string) ($d['guest_name'] ?? $r->title), 'from' => (string) ($d['check_in'] ?? ''), 'to' => (string) ($d['check_out'] ?? ''), 'status' => ucfirst(str_replace('_', ' ', $s)), 'adults' => (int) ($d['adults'] ?? 1)];
            if (($d['check_in'] ?? '') === $today && in_array($s, ['confirmed', 'checked_in', 'checked_out', 'tentative'], true)) {
                $arr[] = $row;
            }
            if (($d['check_out'] ?? '') === $today && in_array($s, ['checked_in', 'checked_out'], true)) {
                $dep[] = $row;
            }
        }
        return ['today' => $today, 'arrivals' => array_slice($arr, 0, 50), 'departures' => array_slice($dep, 0, 50)];
    }

    /* ----------------------------------------------------------------- sample numbers (one clearly marked block) ----------------------------------------------------------------- */

    /** Sample figure cards for the gallery (made-up numbers): target, change and trend line. */
    public function sampleKpis(): array
    {
        return [
            ['label' => 'Occupancy', 'value' => '78%', 'hint' => 'Sample figure', 'change' => ['text' => '+3.5 pts vs 7 days ago', 'dir' => 'up', 'good' => true], 'target' => ['label' => 'Target 85%', 'pct' => 91.8], 'spark' => [60, 64, 62, 70, 72, 69, 75, 78]],
            ['label' => 'Owed to suppliers', 'value' => 'USD 8,420.00', 'hint' => 'Sample figure', 'change' => ['text' => '+6.2% vs last week', 'dir' => 'up', 'good' => false], 'spark' => [5, 5.5, 6, 6.2, 7, 7.5, 8, 8.4]],
            ['label' => 'Complaints', 'value' => '3', 'hint' => 'Sample figure', 'change' => ['text' => '-2.0 complaints vs yesterday', 'dir' => 'down', 'good' => true], 'spark' => [6, 5, 7, 4, 5, 4, 5, 3]],
        ];
    }

    /** SAMPLE NUMBERS FOR THE CHART GALLERY. They are made-up figures, shown only on the gallery page. */
    public function sample(): array
    {
        $l = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14'];
        return [
            ['id' => 'g-area', 'type' => 'area', 'title' => 'Smooth area line', 'sub' => 'Hover or touch a point to see its value', 'size' => 'l', 'data' => ['labels' => $l, 'series' => [['name' => 'This year', 'values' => [55, 60, 58, 70, 75, 82, 88, 80, 76, 72, 79, 85, 90, 86]], ['name' => 'Last year', 'values' => [40, 45, 50, 52, 60, 62, 66, 64, 60, 58, 61, 66, 70, 68]]]]],
            ['id' => 'g-mirror', 'type' => 'mirror', 'title' => 'Mirrored bars', 'sub' => 'Two opposite things', 'size' => 'l', 'data' => ['labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'up' => [120, 140, 130, 160, 190, 230, 210], 'down' => [80, 90, 100, 95, 120, 150, 140]]],
            ['id' => 'g-tubes', 'type' => 'tubes', 'title' => 'Tube meters', 'sub' => 'Percent of a whole', 'size' => 's', 'data' => ['items' => [['label' => 'Clean', 'value' => 62], ['label' => 'Dirty', 'value' => 21], ['label' => 'Inspected', 'value' => 12], ['label' => 'Blocked', 'value' => 5]]]],
            ['id' => 'g-rings', 'type' => 'rings', 'title' => 'Rings growing step by step', 'sub' => 'A pipeline in stages', 'size' => 's', 'data' => ['steps' => [['label' => 'Step 1', 'value' => 12], ['label' => 'Step 2', 'value' => 40], ['label' => 'Step 3', 'value' => 24], ['label' => 'Step 4', 'value' => 141]]]],
            ['id' => 'g-hbars', 'type' => 'hbars', 'title' => 'Progress bars', 'sub' => 'Each with its own colour blend', 'size' => 's', 'data' => ['items' => [['label' => 'Rooms', 'value' => 52000], ['label' => 'Food', 'value' => 21000], ['label' => 'Bar', 'value' => 9000], ['label' => 'Laundry', 'value' => 2500]]]],
            ['id' => 'g-donut', 'type' => 'donut', 'title' => 'Ring (donut)', 'sub' => 'Shares with a number in the middle', 'size' => 's', 'data' => ['segments' => [['label' => 'Direct', 'value' => 40], ['label' => 'Online', 'value' => 30], ['label' => 'Agent', 'value' => 18], ['label' => 'Phone', 'value' => 8], ['label' => 'Walk-in', 'value' => 4]], 'center' => ['value' => 100, 'label' => 'bookings']]],
            ['id' => 'g-gauge', 'type' => 'gauge', 'title' => 'Half-circle gauge', 'sub' => 'One figure against its limit', 'size' => 's', 'data' => ['value' => 78, 'max' => 100, 'label' => 'Occupancy %']],
            ['id' => 'g-radar', 'type' => 'radar', 'title' => 'Radar', 'sub' => 'Two shapes that overlap', 'size' => 's', 'data' => ['axes' => ['Cleanliness', 'Service', 'Location', 'Value', 'Overall'], 'max' => 5, 'series' => [['name' => 'This month', 'values' => [4.6, 4.4, 4.8, 4.1, 4.5]], ['name' => 'Earlier', 'values' => [4.2, 4.0, 4.7, 3.9, 4.1]]]]],
            ['id' => 'g-barline', 'type' => 'barline', 'title' => 'Rounded bars with a smooth line', 'sub' => 'Bars and a trend', 'size' => 'l', 'data' => ['labels' => ['W1', 'W2', 'W3', 'W4', 'W5', 'W6'], 'bars' => [40, 52, 47, 60, 66, 71], 'line' => [35, 44, 50, 55, 61, 64], 'names' => ['bars' => 'Charges', 'line' => 'Payments']]],
            ['id' => 'g-mountains', 'type' => 'mountains', 'title' => 'Mountain curves', 'sub' => 'Several peaks fading out', 'size' => 'l', 'data' => ['labels' => $l, 'series' => [['name' => 'Arrivals', 'values' => [4, 6, 9, 7, 5, 8, 12, 10, 6, 5, 7, 9, 11, 8]], ['name' => 'Departures', 'values' => [3, 5, 6, 9, 7, 6, 8, 11, 9, 6, 5, 6, 8, 10]]]]],
            ['id' => 'g-months', 'type' => 'monthbars', 'title' => 'Monthly bars', 'sub' => 'January to December', 'size' => 's', 'data' => ['values' => [12, 15, 14, 18, 22, 25, 30, 28, 20, 17, 14, 19]]],
            ['id' => 'g-tabs', 'type' => 'tabs', 'title' => 'Small tabs', 'sub' => 'Tabs switch what the chart shows', 'size' => 's', 'data' => ['tabs' => [['label' => 'Bars', 'chart' => 'hbars', 'data' => ['items' => [['label' => 'Rooms', 'value' => 50], ['label' => 'Food', 'value' => 20]]]], ['label' => 'Ring', 'chart' => 'donut', 'data' => ['segments' => [['label' => 'A', 'value' => 2], ['label' => 'B', 'value' => 1]], 'center' => ['value' => 3, 'label' => 'items']]]]]],
            ['id' => 'g-funnel', 'type' => 'funnel', 'title' => 'Funnel', 'sub' => 'Each step against the largest and the step before', 'size' => 's', 'data' => ['steps' => [['label' => 'Enquiries', 'value' => 240], ['label' => 'Quotes', 'value' => 160], ['label' => 'Bookings', 'value' => 96], ['label' => 'Stays', 'value' => 81]]]],
            ['id' => 'g-waterfall', 'type' => 'waterfall', 'title' => 'Waterfall', 'sub' => 'Gains up, losses down, ending in a total', 'size' => 's', 'data' => ['items' => [['label' => 'Rooms', 'value' => 520], ['label' => 'Food', 'value' => 210], ['label' => 'Discounts', 'value' => -90], ['label' => 'Refunds', 'value' => -35]], 'total' => 'Net']],
            ['id' => 'g-bullet', 'type' => 'bullet', 'title' => 'Bars against a target', 'sub' => 'The tick is the target', 'size' => 's', 'data' => ['items' => [['label' => 'Occupancy', 'value' => 78, 'target' => 70, 'max' => 100], ['label' => 'Repeat guests', 'value' => 22, 'target' => 30, 'max' => 100], ['label' => 'Reviews 4+', 'value' => 91, 'target' => 85, 'max' => 100]]]],
            ['id' => 'g-heatmap', 'type' => 'heatmap', 'title' => 'Heat map', 'sub' => 'A stronger colour is a larger number', 'size' => 'l', 'data' => ['rows' => ['Week 1', 'Week 2', 'Week 3', 'Week 4'], 'cols' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'values' => [[52, 55, 60, 64, 80, 92, 85], [50, 58, 61, 66, 83, 95, 88], [48, 54, 59, 70, 86, 97, 90], [55, 57, 63, 68, 84, 94, 87]], 'max' => 100]],
            ['id' => 'g-table', 'type' => 'table', 'title' => 'Table with colour rules', 'sub' => 'Colour, a mark and a word go together; bars show size', 'size' => 'l', 'data' => ['columns' => [['label' => 'Day'], ['label' => 'Occupancy %', 'align' => 'end', 'good' => 70, 'bad' => 50], ['label' => 'Complaints', 'align' => 'end', 'good' => 1, 'bad' => 3, 'dir' => 'low'], ['label' => 'Charges', 'kind' => 'bar']], 'rows' => [['Mon', 62, 1, 4200], ['Tue', 74, 0, 5100], ['Wed', 48, 4, 3000], ['Thu', 81, 2, 6200]]]],
            ['id' => 'g-matrix', 'type' => 'matrix', 'title' => 'Matrix with totals', 'sub' => 'Numbers shaded by size', 'size' => 'l', 'data' => ['rowsLabel' => 'Department', 'cols' => ['Week 1', 'Week 2', 'Week 3', 'Week 4'], 'rows' => [['label' => 'Rooms', 'values' => [5200, 5400, 5100, 5900]], ['label' => 'Food', 'values' => [2100, 2000, 2300, 2500]], ['label' => 'Bar', 'values' => [900, 1100, 800, 1200]]], 'totals' => true]],
            ['id' => 'g-wheel', 'type' => 'wheel', 'title' => 'Wheel of phases', 'sub' => 'Phases or a timeline', 'size' => 's', 'data' => ['phases' => [['label' => 'Plan', 'done' => true], ['label' => 'Build', 'done' => true], ['label' => 'Test', 'done' => false], ['label' => 'Launch', 'done' => false]]]],
        ];
    }
}

/** What one dashboard request reads once (reservations, rooms, charges, payments), so many charts do not read it again. */
class DashContext
{
    public string $currency;
    public int $days = 14;
    public string $cat = '';
    public string $month = '';
    private ?array $res = null;
    private ?array $rooms = null;
    private ?array $charges = null;
    private ?array $pays = null;
    private array $chargeDay = [];
    private array $chargeDayAll = [];
    private array $payDay = [];

    public function __construct(public ChartService $svc, public User $user, public string $today)
    {
        $this->currency = app(RecordService::class)->currency();
    }

    public function day(int $offset): string
    {
        return (new DateTimeImmutable($this->today, new DateTimeZone('UTC')))->modify(($offset >= 0 ? '+' : '') . $offset . ' day')->format('Y-m-d');
    }

    public function reservations(): array
    {
        if ($this->res === null) {
            $this->res = [];
            foreach (Record::query()->where('register', 'reservations')->where('data->check_out', '>=', $this->day(-100))->get(['data']) as $r) {
                $this->res[] = (array) $r->data;
            }
        }
        return $this->res;
    }

    public function rooms(): array
    {
        if ($this->rooms === null) {
            $this->rooms = [];
            foreach (Record::query()->where('register', 'rooms')->get(['data']) as $r) {
                $this->rooms[] = (array) $r->data;
            }
        }
        return $this->rooms;
    }

    public function charges(): array
    {
        if ($this->charges === null) {
            $this->charges = [];
            foreach (Record::query()->where('register', 'folio_charges')->where('data->date', '>=', min(substr($this->today, 0, 4) . '-01-01', $this->day(-100)))->get(['data']) as $r) {
                $d = (array) $r->data;
                if (!empty($d['voided'])) {
                    continue;
                }
                $this->charges[] = $d;
                $k = (string) ($d['date'] ?? '');
                $amt = (int) ($d['amount'] ?? 0);
                $this->chargeDayAll[$k] = ($this->chargeDayAll[$k] ?? 0) + $amt;
                if ($this->cat === '' || (string) ($d['category'] ?? 'other') === $this->cat) {
                    $this->chargeDay[$k] = ($this->chargeDay[$k] ?? 0) + $amt;
                }
            }
        }
        return $this->charges;
    }

    /** Charges of a day for the charts (limited to the department chosen by a click, when one is). */
    public function chargesOn(string $d): int
    {
        $this->charges();
        return $this->chargeDay[$d] ?? 0;
    }

    /** Charges of a day, whatever filter is on (for the figure cards). */
    public function allChargesOn(string $d): int
    {
        $this->charges();
        return $this->chargeDayAll[$d] ?? 0;
    }

    /** Arrivals expected or arrived on a day. */
    public function arrivalsOn(string $d): int
    {
        $n = 0;
        foreach ($this->reservations() as $r) {
            if (($r['check_in'] ?? '') === $d && in_array($r['status'] ?? '', ['confirmed', 'checked_in', 'checked_out', 'tentative'], true)) {
                $n++;
            }
        }
        return $n;
    }

    /** Guests staying the night of a day. */
    public function guestsOn(string $d): int
    {
        $n = 0;
        foreach ($this->reservations() as $r) {
            if (in_array($r['status'] ?? '', ['checked_in', 'checked_out'], true) && ($r['check_in'] ?? '9') <= $d && ($r['check_out'] ?? '') > $d) {
                $n++;
            }
        }
        return $n;
    }

    public function paymentsOn(string $d): int
    {
        if ($this->pays === null) {
            $this->pays = [];
            foreach (Record::query()->where('register', 'payments')->where('data->date', '>=', $this->day(-40))->get(['data']) as $r) {
                $x = (array) $r->data;
                if (($x['kind'] ?? 'payment') === 'payment') {
                    $k = (string) ($x['date'] ?? '');
                    $this->payDay[$k] = ($this->payDay[$k] ?? 0) + (int) ($x['amount'] ?? 0);
                }
            }
        }
        return $this->payDay[$d] ?? 0;
    }

    public function inHouse(): array
    {
        return array_values(array_filter($this->reservations(), fn ($r) => ($r['status'] ?? '') === 'checked_in'));
    }

    /** Percent of sellable rooms with a guest on that night. */
    public function occupancyOn(string $d): float
    {
        $sellable = 0;
        foreach ($this->rooms() as $r) {
            $sellable += in_array($r['status'] ?? '', ['out_of_order', 'out_of_service'], true) ? 0 : 1;
        }
        $sellable = max(1, $sellable);
        return round(min(100, $this->guestsOn($d) / $sellable * 100), 1);
    }
}
