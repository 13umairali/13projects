<?php
// Dahiinn P10.S2 ID-0005 LOCKED R2
// Dahiinn P10.S2 ID-0004 LOCKED R1 (Dahiinn Assistant: analysis)

namespace App\Services;

use App\Models\User;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * READ-ONLY figures for the Dahiinn Assistant (sub-phase 10.2).
 *
 * Safety by construction:
 *  - It reads only through PowerBiService, the same layer that feeds Power BI: no names, e-mail addresses, phone numbers, notes,
 *    identity numbers or encrypted fields are ever in a column.
 *  - A table is offered only if the person's plan has its module AND the person may view its screen in at least one property.
 *  - Rows are limited to the properties that person may view (never another property, never another hotel account).
 *  - It never writes: no insert, update or delete exists in this file.
 *  - It returns summaries (counts, sums, averages per group), never single records.
 */
class AgentAnalysisService
{
    public const MAX_ROWS = 20000;
    public const MAX_GROUPS = 20;
    public const DEFAULT_DAYS = 365;
    public const MAX_DAYS = 1095;

    private function pbi(): PowerBiService
    {
        return app(PowerBiService::class);
    }

    private function accountId(): ?string
    {
        return app(TenantContext::class)->accountId();
    }

    /** A stand-in for a Power BI key row: the whole account, no property limit, no table limit beyond the person's own rights. */
    private function scope(): object
    {
        return (object) ['hotel_account_id' => (string) $this->accountId(), 'property_id' => null, 'tables' => ''];
    }

    /** The tables this person may analyse right now: key => label. */
    public function tables(User $u): array
    {
        if ($this->accountId() === null) {
            return [];
        }
        $out = [];
        foreach ($this->pbi()->catalogue() as $reg => $label) {
            try {
                $def = Registers::get($reg);
                if (app(FeatureService::class)->denial($u, (string) $def['module']) !== null) {
                    continue;
                }
                if (!$this->pbi()->propertiesFor($this->scope(), $u, $reg)) {
                    continue;
                }
            } catch (\Throwable $e) {
                continue;
            }
            $out[$reg] = $label;
        }
        return $out;
    }

    /** The columns of a table that can be grouped or summed. @return array<string,array{label:string,kind:string}> */
    public function fields(string $reg): array
    {
        $out = [];
        foreach ($this->pbi()->columns($reg) as $c) {
            $out[$c['name']] = ['label' => $c['label'], 'kind' => $c['kind']];
        }
        return $out;
    }

    /**
     * Counts, and sums or averages of one money or number column, per group.
     * @param array{group_by?:string,measure?:string,days?:int} $opt
     * @return array<string,mixed>  ['error'=>text] or the summary
     */
    public function analyse(User $u, string $reg, array $opt = []): array
    {
        $tables = $this->tables($u);
        if (!isset($tables[$reg])) {
            return ['error' => 'That table is not available to this person. Available: ' . implode(', ', array_keys($tables))];
        }
        $fields = $this->fields($reg);
        $group = (string) ($opt['group_by'] ?? '');
        $measure = (string) ($opt['measure'] ?? '');
        $days = (int) ($opt['days'] ?? self::DEFAULT_DAYS);
        $days = $days < 1 ? self::DEFAULT_DAYS : min(self::MAX_DAYS, $days);

        if ($group !== '' && !in_array($group, ['month', 'property'], true)) {
            if (!isset($fields[$group]) || !in_array($fields[$group]['kind'], ['select', 'bool', 'lookup'], true)) {
                return ['error' => 'group_by must be month, property or one of: ' . implode(', ', array_keys(array_filter($fields, fn ($f) => in_array($f['kind'], ['select', 'bool', 'lookup'], true))))];
            }
        }
        if ($measure !== '' && (!isset($fields[$measure]) || !in_array($fields[$measure]['kind'], ['money', 'number'], true))) {
            return ['error' => 'measure must be one of: ' . implode(', ', array_keys(array_filter($fields, fn ($f) => in_array($f['kind'], ['money', 'number'], true))))];
        }

        $header = $this->pbi()->header($reg);
        $idx = array_flip($header);
        $groupCol = $group;
        if ($group !== '' && isset($fields[$group]) && $fields[$group]['kind'] === 'lookup' && isset($idx[$group . '_label'])) {
            $groupCol = $group . '_label';
        }
        $since = gmdate('Y-m-d', time() - $days * 86400);
        $props = [];
        $groups = [];
        $total = ['count' => 0, 'sum' => []];
        $currencyIdx = $idx['currency'] ?? null;

        $n = $this->pbi()->rows($this->scope(), $u, $reg, $since, self::MAX_ROWS, function (array $line) use ($idx, $group, $groupCol, $measure, $currencyIdx, &$groups, &$total, &$props) {
            $cur = $currencyIdx !== null ? (string) $line[$currencyIdx] : '';
            if ($group === 'month') {
                $key = substr((string) $line[$idx['created_at']], 0, 7);
            } elseif ($group === 'property') {
                $pid = (string) $line[$idx['property_id']];
                $props[$pid] = true;
                $key = $pid;
            } elseif ($group !== '') {
                $key = trim((string) $line[$idx[$groupCol]]);
                if ($key === '') {
                    $key = '(empty)';
                }
            } else {
                $key = 'All';
            }
            $gk = $key . '|' . ($measure !== '' ? $cur : '');
            if (!isset($groups[$gk])) {
                $groups[$gk] = ['group' => $key, 'count' => 0, 'sum' => 0.0, 'currency' => $measure !== '' ? $cur : ''];
            }
            $groups[$gk]['count']++;
            $total['count']++;
            if ($measure !== '') {
                $v = $line[$idx[$measure]];
                if ($v !== '' && is_numeric($v)) {
                    $groups[$gk]['sum'] += (float) $v;
                    $total['sum'][$cur] = ($total['sum'][$cur] ?? 0.0) + (float) $v;
                }
            }
        });

        if ($group === 'property' && $props) {
            $names = DB::table('properties')->whereIn('id', array_keys($props))->pluck('name', 'id')->all();
            foreach ($groups as &$g) {
                $g['group'] = (string) ($names[$g['group']] ?? 'Property');
            }
            unset($g);
        }

        $rows = array_values($groups);
        if ($group === 'month') {
            usort($rows, fn ($a, $b) => strcmp($a['group'], $b['group']));
        } else {
            usort($rows, fn ($a, $b) => ($measure !== '' ? $b['sum'] <=> $a['sum'] : $b['count'] <=> $a['count']));
        }
        $more = max(0, count($rows) - self::MAX_GROUPS);
        $rows = array_slice($rows, 0, self::MAX_GROUPS);
        $out = [];
        foreach ($rows as $r) {
            $row = ['group' => $r['group'], 'count' => $r['count']];
            if ($measure !== '') {
                $row['sum'] = round($r['sum'], 2);
                $row['average'] = $r['count'] > 0 ? round($r['sum'] / $r['count'], 2) : 0.0;
                $row['currency'] = $r['currency'];
            }
            $out[] = $row;
        }

        return [
            'table' => $reg,
            'label' => $tables[$reg],
            'records_read' => $n,
            'truncated' => $n >= self::MAX_ROWS,
            'period' => 'records changed in the last ' . $days . ' days',
            'group_by' => $group !== '' ? $group : null,
            'measure' => $measure !== '' ? $measure : null,
            'groups_not_shown' => $more,
            'total_count' => $total['count'],
            'total_sum' => $measure !== '' ? array_map(fn ($v) => round($v, 2), $total['sum']) : null,
            'rows' => $out,
        ];
    }

    /** What the model may call. */
    public function toolDefinitions(): array
    {
        return [
            [
                'name' => 'list_tables',
                'description' => 'List the tables of figures this person may analyse, with the columns that can be used to group (group_by) or to add up (measure).',
                'input_schema' => ['type' => 'object', 'properties' => new \stdClass(), 'additionalProperties' => false],
            ],
            [
                'name' => 'analyse_table',
                'description' => 'Count records, and optionally add up or average one money or number column, grouped by month, property or one column. Returns summaries only, never single records.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'table' => ['type' => 'string', 'description' => 'A table key from list_tables.'],
                        'group_by' => ['type' => 'string', 'description' => 'month, property, or a column name from list_tables. Leave out for one total.'],
                        'measure' => ['type' => 'string', 'description' => 'A money or number column to add up and average. Leave out to count only.'],
                        'days' => ['type' => 'integer', 'description' => 'Look back this many days (1 to ' . self::MAX_DAYS . '). Default ' . self::DEFAULT_DAYS . '.'],
                    ],
                    'required' => ['table'],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    /** Runs one tool call from the model. @return array{data:array,table:?array} */
    public function runTool(User $u, string $name, array $input): array
    {
        if ($name === 'list_tables') {
            $list = [];
            foreach ($this->tables($u) as $reg => $label) {
                $cols = [];
                foreach ($this->fields($reg) as $k => $f) {
                    if (in_array($f['kind'], ['select', 'bool', 'lookup', 'money', 'number'], true)) {
                        $cols[] = $k . ' (' . $f['kind'] . ')';
                    }
                }
                $list[] = ['table' => $reg, 'label' => $label, 'columns' => $cols];
            }
            return ['data' => ['tables' => $list], 'table' => null];
        }
        if ($name === 'analyse_table') {
            $res = $this->analyse($u, (string) ($input['table'] ?? ''), [
                'group_by' => (string) ($input['group_by'] ?? ''), 'measure' => (string) ($input['measure'] ?? ''), 'days' => (int) ($input['days'] ?? 0),
            ]);
            return ['data' => $res, 'table' => isset($res['error']) ? null : $this->asTable($res)];
        }
        return ['data' => ['error' => 'Unknown tool.'], 'table' => null];
    }

    /** A small table the page can draw: ['title','columns','rows'] with text cells only. */
    public function asTable(array $res): array
    {
        $hasMeasure = !empty($res['measure']);
        $cols = [$res['group_by'] ? ucfirst((string) $res['group_by']) : 'Total', 'Records'];
        if ($hasMeasure) {
            $cols[] = 'Sum (' . $res['measure'] . ')';
            $cols[] = 'Average';
        }
        $rows = [];
        foreach ($res['rows'] as $r) {
            $line = [(string) $r['group'], (string) $r['count']];
            if ($hasMeasure) {
                $cur = $r['currency'] !== '' ? ' ' . $r['currency'] : '';
                $line[] = number_format((float) $r['sum'], 2, '.', ',') . $cur;
                $line[] = number_format((float) $r['average'], 2, '.', ',') . $cur;
            }
            $rows[] = $line;
        }
        return ['title' => $res['label'] . ' - ' . $res['period'], 'columns' => $cols, 'rows' => $rows];
    }

    /** True when the question asks for figures (so the built-in test mode should analyse rather than point to a screen). */
    public static function isDataQuestion(string $q): bool
    {
        return preg_match('/\b(how many|how much|count|total|sum|average|avg|revenue|trend|per month|monthly|by month|per property|compare|most|top|highest|lowest|number of|statistics|analy[sz]e|analysis|breakdown|share|percent)\b/i', $q) === 1;
    }

    /**
     * Test mode (no AI key): a question that names a table and asks for figures is answered straight from the data.
     * @return array{text:string,table:?array}|null  null = not a figures question
     */
    public function quick(User $u, string $q): ?array
    {
        if (!self::isDataQuestion($q)) {
            return null;
        }
        $tables = $this->tables($u);
        if (!$tables) {
            return ['text' => 'There are no tables of figures that you may analyse.', 'table' => null];
        }
        $low = mb_strtolower($q);
        $best = null;
        $score = 0;
        foreach ($tables as $reg => $label) {
            $s = 0;
            foreach (array_unique(array_merge(preg_split('/[\s_]+/', mb_strtolower($label)) ?: [], preg_split('/[\s_]+/', $reg) ?: [])) as $w) {
                $w = rtrim($w, 's');
                if (mb_strlen($w) >= 4 && strpos($low, $w) !== false) {
                    $s += mb_strlen($w);
                }
            }
            if ($s > $score) {
                $score = $s;
                $best = $reg;
            }
        }
        if ($best === null) {
            return ['text' => 'I can analyse: ' . implode(', ', array_values($tables)) . '. Name one, for example "How many reservations per month?".', 'table' => null];
        }

        $fields = $this->fields($best);
        $opt = [];
        if (preg_match('/month|trend|over time|monthly/i', $q)) {
            $opt['group_by'] = 'month';
        } elseif (preg_match('/propert|hotel|branch/i', $q)) {
            $opt['group_by'] = 'property';
        } else {
            foreach ($fields as $name => $f) {
                if ($f['kind'] === 'select') {
                    $opt['group_by'] = $name;
                    break;
                }
            }
        }
        if (preg_match('/revenue|amount|total|sum|value|average|avg|cost|price|how much/i', $q)) {
            foreach ($fields as $name => $f) {
                if ($f['kind'] === 'money') {
                    $opt['measure'] = $name;
                    break;
                }
            }
        }
        $res = $this->analyse($u, $best, $opt);
        if (isset($res['error'])) {
            return ['text' => $res['error'], 'table' => null];
        }
        $text = $res['label'] . ': ' . $res['total_count'] . ' records (' . $res['period'] . ')';
        if ($res['total_sum']) {
            $parts = [];
            foreach ($res['total_sum'] as $cur => $v) {
                $parts[] = number_format((float) $v, 2, '.', ',') . ($cur !== '' ? ' ' . $cur : '') . ' in ' . $res['measure'];
            }
            $text .= ', ' . implode('; ', $parts);
        }
        $text .= '.' . ($res['truncated'] ? ' Only the first ' . self::MAX_ROWS . ' records were read.' : '') . ($res['groups_not_shown'] ? ' ' . $res['groups_not_shown'] . ' more groups are not shown.' : '');
        return ['text' => $text, 'table' => $this->asTable($res)];
    }
}
