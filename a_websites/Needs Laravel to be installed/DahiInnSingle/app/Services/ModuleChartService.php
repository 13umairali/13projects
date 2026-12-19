<?php
// Dahiinn P8.S6 ID-0006 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Registers;

/**
 * The chart band at the front of every section (sub-phase 8.5). It is built from the section's own registers, so it needs no code per section:
 *  - a figure tile per register (how many entries),
 *  - a ring of the first status-like choice field, a bar list of the registers, a month chart of the first date field, a tube chart of a second choice field,
 *  - plus the hotel charts that belong to the section (MODULE_USE).
 * Only counts and dates are drawn. Money, pay, ID and other sensitive fields are never charted.
 */
class ModuleChartService
{
    /** Hotel charts (ids of ChartService overview charts) that belong at the front of a section. */
    public const MODULE_USE = [
        'front_desk' => ['occupancy', 'gauge', 'movement'],
        'reservations' => ['pipeline', 'sources'],
        'billing' => ['money', 'departments', 'months'],
        'housekeeping' => ['rooms'],
        'guests' => ['reviews'],
        'maintenance' => ['work'],
        'reports' => ['occupancy', 'money', 'departments'],
        'rooms' => ['rooms'],
    ];

    /** Sections that never get a band. */
    public const SKIP = ['settings', 'access', 'activity', 'subscription'];

    /** At most this many charts in one band. */
    private const MAX_CHARTS = 6;

    /** Field names that are never used even when they look harmless. */
    private const NEVER = '/salary|basic|gross|net_|iban|passport|id_number|password|secret|token|card_no|pin\b/i';

    public function __construct(private OptionService $opts)
    {
    }

    public function on(): bool
    {
        return $this->opts->on('charts_on') && $this->opts->on('chart_band');
    }

    /** The registers of a section that this person may open. */
    public function registers(User $u, string $module): array
    {
        $out = [];
        foreach (Registers::all() as $key => $spec) {
            if (($spec['module'] ?? null) !== $module || !empty($spec['internal']) || empty($spec['feature']) || empty($spec['screen'])) {
                continue;
            }
            if (app(FeatureService::class)->denial($u, $module, $module . '.' . $spec['feature']) !== null) {
                continue;
            }
            if (!app(PermissionService::class)->can($u, $spec['screen'], 'view')) {
                continue;
            }
            $out[$key] = Registers::get($key);
        }
        return $out;
    }

    /** Why this person gets no band in this section, or null. */
    public function denial(User $u, string $module): ?string
    {
        if (in_array($module, self::SKIP, true) || !\App\Support\Modules::has($module)) {
            return 'This section has no charts.';
        }
        if (!$this->on()) {
            return 'Charts at the front of each section are switched off in Settings.';
        }
        if (app(FeatureService::class)->denial($u, $module) !== null || !app(PermissionService::class)->can($u, 'mod_' . $module, 'view')) {
            return 'You do not have permission for this section.';
        }
        return null;
    }

    public function possible(User $u, string $module): bool
    {
        try {
            return $this->denial($u, $module) === null && (isset(self::MODULE_USE[$module]) || $this->registers($u, $module) !== []);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function field(array $reg, callable $match): ?array
    {
        foreach ($reg['parsed'] as $f) {
            if (!$f['sensitive'] && !preg_match(self::NEVER, $f['name']) && $match($f)) {
                return $f;
            }
        }
        return null;
    }

    /** The dashboard JSON of one section. */
    public function build(User $u, string $module, ChartService $svc): array
    {
        $today = app(FrontDeskService::class)->today($u);
        $out = ['asOf' => $today, 'currency' => app(RecordService::class)->currency(), 'kpis' => [], 'charts' => []];
        $topN = max(3, (int) $this->opts->get('chart_top_n'));

        foreach (array_slice(array_keys($regs = $this->registers($u, $module)), 0, 4) as $k) {
            try {
                $out['kpis'][] = ['label' => $regs[$k]['label'], 'value' => number_format(Record::query()->where('register', $k)->count()), 'hint' => 'Entries'];
            } catch (\Throwable $e) {
            }
        }

        $charts = isset(self::MODULE_USE[$module]) ? $svc->reuse($u, $today, self::MODULE_USE[$module]) : [];

        foreach ([
            fn () => $this->statusRing($regs, 'donut'),
            fn () => $this->registerBars($regs, $topN),
            fn () => $this->monthBars($regs, $today),
            fn () => $this->statusRing($regs, 'tubes', 1),
            fn () => $this->recentArea($regs, $today),
        ] as $make) {
            if (count($charts) >= self::MAX_CHARTS) {
                break;
            }
            try {
                $c = $make();
                if ($c && $svc->typeOn($c['type'])) {
                    $charts[] = $c;
                }
            } catch (\Throwable $e) {
                // a section chart that cannot be calculated is left out; the others stay
            }
        }
        $out['charts'] = array_slice($charts, 0, self::MAX_CHARTS);
        return $out;
    }

    /** A ring (or tube meters) of a choice field: how many entries have each choice. $skip = how many usable choice fields to pass first. */
    private function statusRing(array $regs, string $type, int $skip = 0, ?array $win = null): ?array
    {
        $found = [];
        foreach ($regs as $k => $reg) {
            $f = $this->field($reg, fn ($f) => $f['type'] === 'select' && count($f['options']) >= 2);
            if ($f) {
                $pref = $f['name'] === 'status' ? 0 : 1;
                $found[] = [$pref, $k, $reg, $f];
            }
        }
        usort($found, fn ($a, $b) => $a[0] <=> $b[0]);
        if (!isset($found[$skip])) {
            return null;
        }
        [, $k, $reg, $f] = $found[$skip];
        $segs = [];
        $total = 0;
        $df = $win ? $this->field($reg, fn ($x) => $x['type'] === 'date') : null;
        foreach ($f['options'] as $v => $label) {
            $q = Record::query()->where('register', $k)->where('data->' . $f['name'], (string) $v);
            if ($win && $df) {
                $q->where('data->' . $df['name'], '>=', $win[0])->where('data->' . $df['name'], '<=', $win[1]);   // only the chosen period
            }
            $n = $q->count();
            if ($n > 0) {
                $segs[] = ['label' => $label, 'value' => $n];
                $total += $n;
            }
        }
        $title = $reg['label'] . ' by ' . strtolower($f['label']);
        if ($type === 'tubes') {
            $items = array_map(fn ($s) => ['label' => $s['label'], 'value' => $total > 0 ? round($s['value'] / $total * 100, 1) : 0], $segs);
            return ['id' => 'm-tubes', 'type' => 'tubes', 'title' => $title, 'sub' => 'Share of entries, in percent', 'size' => 's', 'data' => ['items' => $items]];
        }
        return ['id' => 'm-ring', 'type' => 'donut', 'title' => $title, 'sub' => 'Number of entries', 'size' => 's', 'data' => ['segments' => $segs, 'center' => ['value' => $total, 'label' => 'entries']]];
    }

    private function registerBars(array $regs, int $topN): ?array
    {
        if (count($regs) < 2) {
            return null;
        }
        $by = [];
        foreach ($regs as $k => $reg) {
            $by[$reg['label']] = Record::query()->where('register', $k)->count();
        }
        arsort($by);
        $items = [];
        foreach (array_slice($by, 0, $topN, true) as $label => $n) {
            $items[] = ['label' => $label, 'value' => $n];
        }
        return ['id' => 'm-bars', 'type' => 'hbars', 'title' => 'Entries in this section', 'sub' => 'Number of entries per list', 'size' => 's', 'data' => ['items' => $items]];
    }

    /** The charts of ONE list for a print (sub-phase 8.6): its choice fields inside the chosen period, a month chart and a 14-day line. */
    public function forRegister(User $u, array $reg, ?array $range): array
    {
        $today = app(FrontDeskService::class)->today($u);
        $ref = $range ? $range[1] : $today;
        $regs = [$reg['key'] => $reg];
        $svc = app(ChartService::class);
        $charts = [];
        foreach ([
            fn () => $this->statusRing($regs, 'donut', 0, $range),
            fn () => $this->statusRing($regs, 'tubes', 1, $range),
            fn () => $this->monthBars($regs, $ref),
            fn () => $this->recentArea($regs, $ref),
        ] as $make) {
            try {
                $c = $make();
                if ($c && $svc->typeOn($c['type'])) {
                    $charts[] = $c;
                }
            } catch (\Throwable $e) {
                // a chart that cannot be calculated is left out of the print
            }
        }
        return ['asOf' => $today, 'currency' => app(RecordService::class)->currency(), 'kpis' => [], 'charts' => $charts];
    }

    /** First usable date field of the first register that has one. */
    private function dateField(array $regs): ?array
    {
        foreach ($regs as $k => $reg) {
            $f = $this->field($reg, fn ($f) => $f['type'] === 'date');
            if ($f) {
                return [$k, $reg, $f];
            }
        }
        return null;
    }

    public function monthBars(array $regs, string $today): ?array
    {
        $d = $this->dateField($regs);
        if (!$d) {
            return null;
        }
        [$k, $reg, $f] = $d;
        $year = substr($today, 0, 4);
        $m = array_fill(0, 12, 0);
        foreach (Record::query()->where('register', $k)->where('data->' . $f['name'], '>=', $year . '-01-01')->where('data->' . $f['name'], '<=', $year . '-12-31')->limit(2000)->get(['data']) as $r) {
            $v = (string) ($r->data[$f['name']] ?? '');
            if (preg_match('/^\d{4}-(\d{2})-\d{2}/', $v, $mm) && (int) $mm[1] >= 1 && (int) $mm[1] <= 12) {
                $m[(int) $mm[1] - 1]++;
            }
        }
        return ['id' => 'm-months', 'type' => 'monthbars', 'title' => $reg['label'] . ' by ' . strtolower($f['label']) . ', this year', 'sub' => 'Number of entries per month', 'size' => 's', 'data' => ['values' => $m]];
    }

    public function recentArea(array $regs, string $today): ?array
    {
        $d = $this->dateField($regs);
        if (!$d) {
            return null;
        }
        [$k, $reg, $f] = $d;
        $labels = [];
        $idx = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime($today . ' -' . $i . ' day'));
            $idx[$day] = count($labels);
            $labels[] = substr($day, 5);
        }
        $vals = array_fill(0, 14, 0);
        $from = array_key_first($idx);
        foreach (Record::query()->where('register', $k)->where('data->' . $f['name'], '>=', $from)->where('data->' . $f['name'], '<=', $today)->limit(2000)->get(['data']) as $r) {
            $v = substr((string) ($r->data[$f['name']] ?? ''), 0, 10);
            if (isset($idx[$v])) {
                $vals[$idx[$v]]++;
            }
        }
        return ['id' => 'm-recent', 'type' => 'area', 'title' => $reg['label'] . ', last 14 days', 'sub' => 'Entries by ' . strtolower($f['label']), 'size' => 'l', 'data' => ['labels' => $labels, 'series' => [['name' => 'Entries', 'values' => $vals]]]];
    }
}
