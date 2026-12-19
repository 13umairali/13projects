<?php
// Dahiinn P8.S14 ID-0004 LOCKED R1

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * One CSV file for several properties of the same hotel group.
 * Export: one file with a Property column, only the properties the person may export.
 * Import: one file with a Property column; every line is saved in the property it names, only if the person may import there.
 * Encrypted (sensitive) fields are never exported or imported here. Same validation as the normal import.
 */
class ChainCsvService
{
    public const MAX_EXPORT = 20000;

    public function __construct(private RecordService $records, private PermissionService $perm, private AuditService $audit)
    {
    }

    /** property id => name of every property this person can reach (two or more needed for this page). */
    public function myProperties(User $u): array
    {
        $ctx = app(TenantContext::class);
        $ids = $ctx->allowedPropertyIds();
        if (!$ids) {
            return [];
        }
        return DB::table('properties')->whereIn('id', $ids)->whereNull('deleted_at')->orderBy('name')->pluck('name', 'id')->map(fn ($n) => (string) $n)->all();
    }

    public function allowed(User $u): bool
    {
        return $u->hotel_account_id !== null && count($this->myProperties($u)) > 1;
    }

    /** key => register for lists that belong to one property and that this person may export or import somewhere. */
    public function registers(User $u, string $action): array
    {
        $out = [];
        foreach (array_keys(Registers::all()) as $key) {
            $reg = Registers::get($key);
            if (!empty($reg['internal']) || empty($reg['needs_property'])) {
                continue;
            }
            if (app(FeatureService::class)->denial($u, $reg['module'], $reg['module'] . '.' . $reg['feature']) !== null) {
                continue;
            }
            if (!$this->perm->propertyIds($u, $reg['screen'], $action)) {
                continue;
            }
            $out[$key] = $reg;
        }
        return $out;
    }

    /** Plain fields only: no file, hidden or encrypted field. */
    public function fields(array $reg): array
    {
        return array_values(array_filter($reg['parsed'], fn ($f) => $f['type'] !== 'file' && empty($f['hidden']) && empty($f['sensitive'])));
    }

    /** Property ids this person may use for the action in this register, limited to the ones asked for. */
    public function usable(User $u, array $reg, string $action, ?array $asked = null): array
    {
        $ids = array_values(array_intersect($this->perm->propertyIds($u, $reg['screen'], $action), array_keys($this->myProperties($u))));
        if ($asked !== null && $asked !== []) {
            $ids = array_values(array_intersect($ids, array_map('strval', $asked)));
        }
        return $ids;
    }

    /** [columns, rows] for the export. */
    public function export(User $u, array $reg, ?array $asked = null): array
    {
        $ctx = app(TenantContext::class);
        $props = $this->myProperties($u);
        $fields = $this->fields($reg);
        $names = array_column($fields, 'name');
        $rows = [];
        $saved = $ctx->propertyId();
        $log = [];
        $total = 0;
        try {
            foreach ($this->usable($u, $reg, 'export', $asked) as $pid) {
                if (!$ctx->switchProperty($pid)) {
                    continue;
                }
                $q = $this->records->query($reg, [])->where('property_id', $pid)->limit(max(0, self::MAX_EXPORT - $total));
                foreach ($q->get() as $rec) {
                    $v = $this->records->present($reg, $rec, $u, 'export', $log, $names);
                    $rows[] = array_merge([$props[$pid] ?? $pid], array_map(fn ($n) => $v[$n] ?? '', $names));
                    $total++;
                }
            }
        } finally {
            $ctx->switchProperty($saved);
        }
        $this->audit->log('chain.csv.exported', null, ['register' => $reg['key'], 'rows' => count($rows)], (string) $u->hotel_account_id, null);
        return [array_merge(['Property'], array_column($fields, 'label')), $rows];
    }

    /** Headings of the empty import file. */
    public function template(array $reg): array
    {
        return array_merge(['Property'], array_column($this->fields($reg), 'label'));
    }

    /** property name, code or id (lower case) => id, for the properties this person may import into. */
    public function propertyMap(User $u, array $reg): array
    {
        $ids = $this->usable($u, $reg, 'import');
        $map = [];
        if ($ids) {
            foreach (DB::table('properties')->whereIn('id', $ids)->get(['id', 'name', 'code']) as $p) {
                $map[mb_strtolower(trim((string) $p->name))] = (string) $p->id;
                $map[mb_strtolower(trim((string) $p->code))] = (string) $p->id;
                $map[mb_strtolower((string) $p->id)] = (string) $p->id;
            }
        }
        return $map;
    }

    /** Returns [created, errors[], perProperty[name => created]]. */
    public function import(User $u, array $reg, array $rows): array
    {
        if (count($rows) > RecordService::MAX_IMPORT_ROWS) {
            throw new \RuntimeException('The file has ' . count($rows) . ' rows. The limit is ' . RecordService::MAX_IMPORT_ROWS . ' rows per file: split the file.');
        }
        $map = $this->propertyMap($u, $reg);
        $props = $this->myProperties($u);
        $blocked = array_column(array_filter($reg['parsed'], fn ($f) => !empty($f['sensitive'])), 'label');
        $groups = [];
        $errors = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $name = '';
            $clean = [];
            foreach ($row as $h => $v) {
                if (mb_strtolower(trim((string) $h)) === 'property') {
                    $name = trim((string) $v);
                } elseif (!in_array($h, $blocked, true)) {
                    $clean[$h] = $v;
                }
            }
            if ($name === '') {
                $errors[] = ['line' => $line, 'message' => 'The Property column is empty.'];
                continue;
            }
            $pid = $map[mb_strtolower($name)] ?? null;
            if ($pid === null) {
                $errors[] = ['line' => $line, 'message' => 'Property "' . $name . '" is unknown, or you may not import into it.'];
                continue;
            }
            $groups[$pid]['rows'][] = $clean;
            $groups[$pid]['lines'][] = $line;
        }
        $ctx = app(TenantContext::class);
        $saved = $ctx->propertyId();
        $created = 0;
        $per = [];
        try {
            foreach ($groups as $pid => $g) {
                if (!$ctx->switchProperty($pid)) {
                    foreach ($g['lines'] as $l) {
                        $errors[] = ['line' => $l, 'message' => 'You may not work in this property.'];
                    }
                    continue;
                }
                [$n, $errs] = $this->records->import($reg, $g['rows'], $u);
                $created += $n;
                $per[$props[$pid] ?? $pid] = $n;
                foreach ($errs as $e) {
                    $errors[] = ['line' => $g['lines'][$e['line'] - 2] ?? $e['line'], 'message' => $e['message']];
                }
            }
        } finally {
            $ctx->switchProperty($saved);
        }
        usort($errors, fn ($a, $b) => $a['line'] <=> $b['line']);
        $this->audit->log('chain.csv.imported', null, ['register' => $reg['key'], 'created' => $created, 'rejected' => count($errors), 'properties' => count($per)], (string) $u->hotel_account_id, null);
        return [$created, $errors, $per];
    }
}
