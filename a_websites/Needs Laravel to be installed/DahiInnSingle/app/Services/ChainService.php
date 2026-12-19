<?php
// Dahiinn P7.S5 ID-0004 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Chain & Properties, sub-phase 7.5: Regions/Clusters, Transfers, Chain Dashboard, Property Comparison.
 *  - Regions/Clusters: named groups of the chain's properties (typed as property codes). One property can be in only one region and only one cluster.
 *    They group the comparison. They do NOT limit what a regional manager can see (that is set with the property list of the user).
 *  - Transfers: a record of stock or staff moving from one property to another, with a simple approval path.
 *    It does NOT move stock or change a person's property by itself: that is still done in the stock and HR screens.
 *  - Chain Dashboard and Property Comparison read the properties the person may see, side by side. They write nothing.
 */
class ChainService
{
    public const KINDS = ['region', 'cluster'];
    public const TRANSFER_KINDS = ['stock', 'staff'];
    public const STATUS_NEXT = ['requested' => ['requested', 'approved', 'rejected', 'cancelled'], 'approved' => ['approved', 'completed', 'cancelled'], 'completed' => ['completed'], 'rejected' => ['rejected'], 'cancelled' => ['cancelled']];
    public const SOLD = ['confirmed', 'checked_in', 'checked_out'];
    public const MAX_DAYS = 366;

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function account(): ?string
    {
        $a = app(TenantContext::class)->accountId();
        return $a === null ? null : (string) $a;
    }

    /** code (upper case) => name of every property of this hotel account that is not deleted. */
    public function codes(): array
    {
        $acc = $this->account();
        if ($acc === null) {
            return [];
        }
        $out = [];
        foreach (DB::table('properties')->where('hotel_account_id', $acc)->whereNull('deleted_at')->orderBy('name')->get(['code', 'name']) as $p) {
            $out[strtoupper((string) $p->code)] = (string) $p->name;
        }
        return $out;
    }

    /** "isb, LHR;khi" to ['ISB', 'LHR', 'KHI'] (upper case, no repeats). */
    public static function parseCodes(string $text): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', strtoupper(trim($text))) ?: [] as $c) {
            if ($c !== '' && !in_array($c, $out, true)) {
                $out[] = $c;
            }
        }
        return $out;
    }

    /* ============================== register hooks ============================== */

    public function checkCluster(array $clean, ?Record $existing): void
    {
        if (mb_strlen(trim((string) ($clean['name'] ?? ''))) < 2) {
            $this->bad('name', 'Write the name in at least 2 letters.');
        }
        $kind = (string) ($clean['kind'] ?? '');
        if (!in_array($kind, self::KINDS, true)) {
            $this->bad('kind', 'Choose region or cluster.');
        }
        $codes = self::parseCodes((string) ($clean['property_codes'] ?? ''));
        if (!$codes) {
            $this->bad('property_codes', 'Write at least one property code, separated by commas.');
        }
        $known = $this->codes();
        foreach ($codes as $c) {
            if (!isset($known[$c])) {
                $this->bad('property_codes', 'There is no property with the code "' . $c . '". Codes are in Chain & Properties > Properties.');
            }
        }
        if (empty($clean['active'])) {
            return;
        }
        foreach (Record::query()->where('register', 'region_clusters')->where('data->kind', $kind)->where('data->active', true)->get() as $o) {
            if ($existing && (string) $o->id === (string) $existing->id) {
                continue;
            }
            $shared = array_intersect($codes, self::parseCodes((string) ($o->data['property_codes'] ?? '')));
            if ($shared) {
                $this->bad('property_codes', 'Property ' . reset($shared) . ' is already in the ' . $kind . ' "' . $o->data['name'] . '". A property can be in one ' . $kind . ' only.');
            }
        }
    }

    public function prepareCluster(array $data, ?Record $rec, User $by): array
    {
        $data['property_codes'] = implode(', ', self::parseCodes((string) $data['property_codes']));
        return $data;
    }

    public function checkTransfer(array $clean, ?Record $existing): void
    {
        $kind = (string) ($clean['kind'] ?? '');
        if (!in_array($kind, self::TRANSFER_KINDS, true)) {
            $this->bad('kind', 'Choose stock or staff.');
        }
        $known = $this->codes();
        $from = strtoupper(trim((string) ($clean['from_property'] ?? '')));
        $to = strtoupper(trim((string) ($clean['to_property'] ?? '')));
        foreach (['from_property' => $from, 'to_property' => $to] as $f => $c) {
            if (!isset($known[$c])) {
                $this->bad($f, 'There is no property with the code "' . $c . '".');
            }
        }
        if ($from === $to) {
            $this->bad('to_property', 'Choose a different property to send to.');
        }
        if (mb_strlen(trim((string) ($clean['what'] ?? ''))) < 2) {
            $this->bad('what', $kind === 'staff' ? 'Write the name of the person.' : 'Write the stock item.');
        }
        $q = trim((string) ($clean['quantity'] ?? ''));
        if ($kind === 'stock' && (!ctype_digit($q) || (int) $q < 1 || (int) $q > 100000)) {
            $this->bad('quantity', 'Quantity: a whole number from 1 to 100000.');
        }
        if ($kind === 'staff' && $q !== '' && $q !== '1') {
            $this->bad('quantity', 'For staff leave the quantity blank.');
        }
        $status = (string) ($clean['status'] ?? 'requested');
        $was = $existing ? (string) ($existing->data['status'] ?? 'requested') : 'requested';
        if (!isset(self::STATUS_NEXT[$status])) {
            $this->bad('status', 'Choose the status from the list.');
        }
        if (!in_array($status, self::STATUS_NEXT[$was], true)) {
            $this->bad('status', 'A transfer that is "' . $was . '" cannot become "' . $status . '".');
        }
        if (!$existing && $status !== 'requested') {
            $this->bad('status', 'A new transfer starts as requested.');
        }
    }

    public function prepareTransfer(array $data, ?Record $rec, User $by): array
    {
        $old = $rec ? (array) $rec->data : [];
        $data['from_property'] = strtoupper(trim((string) $data['from_property']));
        $data['to_property'] = strtoupper(trim((string) $data['to_property']));
        $today = now()->utc()->format('Y-m-d');
        $data['status'] = (string) ($data['status'] ?? 'requested');
        $data['approved_by'] = (string) ($old['approved_by'] ?? '');
        $data['approved_on'] = (string) ($old['approved_on'] ?? '');
        $data['completed_on'] = (string) ($old['completed_on'] ?? '');
        if ($data['status'] === 'approved' && ($old['status'] ?? '') !== 'approved') {
            $data['approved_by'] = (string) ($by->name ?? '');
            $data['approved_on'] = $today;
        }
        if ($data['status'] === 'completed' && ($old['status'] ?? '') !== 'completed') {
            $data['completed_on'] = $today;
        }
        return $data;
    }

    /* ============================== side by side ============================== */

    private function isDate(string $d): bool
    {
        $x = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $x !== false && $x->format('Y-m-d') === $d;
    }

    private function pct(int $a, int $b): int
    {
        return $b > 0 ? (int) round($a * 100 / $b) : 0;
    }

    private function avg(int $sum, int $n): int
    {
        return $n > 0 ? intdiv($sum + intdiv($n, 2), $n) : 0;
    }

    /**
     * Every property the person may see, for the days from..to.
     * Rooms are the "declared rooms" of the property. Sold, ADR and RevPAR follow the rules of the Reports (7.4): confirmed,
     * checked-in and checked-out reservations; a total is shared over its nights.
     */
    public function snapshot(string $from, string $to): array
    {
        if (!$this->isDate($from) || !$this->isDate($to)) {
            $this->fail('Write the dates as year-month-day.');
        }
        if ($to < $from) {
            $this->fail('The last date must not be before the first date.');
        }
        $days = (int) ((strtotime($to) - strtotime($from)) / 86400) + 1;
        if ($days > self::MAX_DAYS) {
            $this->fail('A comparison can cover up to ' . self::MAX_DAYS . ' days.');
        }
        return app(TenantContext::class)->runCombined(function () use ($from, $to, $days) {
            $ids = array_values(array_map('strval', app(TenantContext::class)->scopedPropertyIds()));
            $props = $ids ? DB::table('properties')->whereIn('id', $ids)->whereNull('deleted_at')->orderBy('name')->get(['id', 'code', 'name', 'declared_rooms']) : collect();
            $row = [];
            foreach ($props as $p) {
                $row[(string) $p->id] = ['id' => (string) $p->id, 'code' => strtoupper((string) $p->code), 'name' => (string) $p->name, 'rooms' => (int) $p->declared_rooms,
                    'sold' => 0, 'revenue' => 0, 'charges' => 0, 'arrivals' => 0, 'departures' => 0, 'inhouse' => 0];
            }
            foreach (Record::query()->where('register', 'reservations')->whereIn('data->status', array_merge(self::SOLD, ['no_show']))->where('data->check_in', '<=', $to)->where('data->check_out', '>', $from)->get(['data', 'property_id']) as $r) {
                $p = (string) $r->property_id;
                if (!isset($row[$p])) {
                    continue;
                }
                $in = (string) $r->data['check_in'];
                $out = (string) $r->data['check_out'];
                $st = (string) $r->data['status'];
                if ($st === 'no_show') {
                    continue;
                }
                $n = max(1, (int) round((strtotime($out) - strtotime($in)) / 86400));
                $total = (int) ($r->data['total'] ?? 0);
                $base = intdiv($total, $n);
                $rest = $total - $base * $n;
                for ($i = 0; $i < $n; $i++) {
                    $d = date('Y-m-d', strtotime($in . ' +' . $i . ' days'));
                    if ($d >= $from && $d <= $to) {
                        $row[$p]['sold']++;
                        $row[$p]['revenue'] += $base + ($i < $rest ? 1 : 0);
                    }
                }
                if ($in >= $from && $in <= $to) {
                    $row[$p]['arrivals']++;
                }
                if ($st === 'checked_out' && $out >= $from && $out <= $to) {
                    $row[$p]['departures']++;
                }
                if ($st === 'checked_in' && $in <= $to && $out > $to) {
                    $row[$p]['inhouse']++;
                }
            }
            foreach (Record::query()->where('register', 'folio_charges')->whereBetween('data->date', [$from, $to])->get(['data', 'property_id']) as $c) {
                $p = (string) $c->property_id;
                if (isset($row[$p]) && empty($c->data['voided'])) {
                    $row[$p]['charges'] += (int) $c->data['amount'];
                }
            }
            $rows = [];
            $tot = ['rooms' => 0, 'sold' => 0, 'revenue' => 0, 'charges' => 0, 'arrivals' => 0, 'departures' => 0, 'inhouse' => 0];
            foreach ($row as $r) {
                foreach ($tot as $k => $_) {
                    $tot[$k] += $r[$k];
                }
                $rows[] = $this->figures($r, $days);
            }
            usort($rows, fn ($a, $b) => [$b['revpar'], $a['name']] <=> [$a['revpar'], $b['name']]);
            foreach ($rows as $i => $r) {
                $rows[$i]['rank'] = $i + 1;
            }
            $clusters = [];
            foreach (Record::query()->where('register', 'region_clusters')->where('data->active', true)->orderBy('title')->get() as $c) {
                $codes = self::parseCodes((string) ($c->data['property_codes'] ?? ''));
                $sum = ['rooms' => 0, 'sold' => 0, 'revenue' => 0, 'charges' => 0, 'arrivals' => 0, 'departures' => 0, 'inhouse' => 0];
                $n = 0;
                foreach ($row as $r) {
                    if (in_array($r['code'], $codes, true)) {
                        $n++;
                        foreach ($sum as $k => $_) {
                            $sum[$k] += $r[$k];
                        }
                    }
                }
                $f = $this->figures($sum + ['id' => '', 'code' => '', 'name' => (string) $c->data['name']], $days);
                $clusters[] = ['kind' => (string) $c->data['kind'], 'name' => (string) $c->data['name'], 'properties' => $n] + $f;
            }
            usort($clusters, fn ($a, $b) => [$a['kind'], $a['name']] <=> [$b['kind'], $b['name']]);
            return ['from' => $from, 'to' => $to, 'days' => $days, 'rows' => $rows, 'total' => $this->figures($tot + ['id' => '', 'code' => '', 'name' => 'Whole chain'], $days), 'clusters' => $clusters];
        });
    }

    private function figures(array $r, int $days): array
    {
        $avail = $r['rooms'] * $days;
        return $r + ['occupancy' => $this->pct($r['sold'], $avail), 'adr' => $this->avg($r['revenue'], $r['sold']), 'revpar' => $this->avg($r['revenue'], $avail)];
    }

    public function facts(): array
    {
        try {
            $day = now()->utc()->format('Y-m-d');
            $s = $this->snapshot($day, $day);
            return ['properties' => count($s['rows']), 'occupancy' => $s['total']['occupancy'], 'inhouse' => $s['total']['inhouse']];
        } catch (\Throwable $e) {
            return ['properties' => null, 'occupancy' => null, 'inhouse' => null];
        }
    }
}
