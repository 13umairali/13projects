<?php
// Dahiinn P4.S3 ID-0007 LOCKED R2

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

/**
 * Fixed Assets (sub-phase 4.3): a register of assets with straight-line depreciation posted to the books.
 *
 *  Purchase      Dr 1500 Fixed Assets, Cr a cash or bank account (a payment voucher) or Cr 2000 Accounts Payable (bought on credit).
 *  Depreciation  per month-end: Dr 5800 Depreciation Expense, Cr 1590 Accumulated Depreciation. The first month is the month of purchase.
 *                Month k's total is floor((cost - residual) * k / life), so the last month always lands exactly on cost minus residual.
 *  Disposal      Dr 1590 (depreciation so far), Dr cash or bank (proceeds), Cr 1500 (cost); the difference to the net book value goes to
 *                4300 Other Revenue (gain) or 5900 Miscellaneous Expense (loss).
 * The two new accounts 1590 and 5800 are added to the chart the first time they are needed.
 */
class FixedAssetService
{
    private function acc(): AccountingService
    {
        return app(AccountingService::class);
    }

    private function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function bad(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function today(?User $by): string
    {
        return app(FrontDeskService::class)->today($by);
    }

    private function money(): string
    {
        return app(RecordService::class)->currency();
    }

    private function touch(Record $rec, array $changes, string $action): void
    {
        $rec->fill(['data' => array_merge((array) $rec->data, $changes)])->save();
        app(AuditService::class)->log('record.updated', $rec, ['register' => 'fixed_assets', 'fields' => array_keys($changes), 'action' => $action], app(\App\Support\TenantContext::class)->accountId(), $rec->property_id);
        app(RecordService::class)->flushCache();
    }

    private function make(string $register, ?string $propertyId, array $data, string $title): Record
    {
        $rec = new Record(['title' => mb_substr($title, 0, 190), 'data' => $data, 'search_text' => mb_strtolower(mb_substr($title, 0, 190))]);
        $rec->register = $register;
        if ($propertyId !== null && $propertyId !== '') {
            $rec->property_id = $propertyId;
        }
        $rec->save();
        app(AuditService::class)->log('record.created', $rec, ['register' => $register, 'fields' => array_keys($data)], app(\App\Support\TenantContext::class)->accountId(), $propertyId);
        app(RecordService::class)->flushCache();
        return $rec;
    }

    /** An account by code; created in the chart the first time when it is one of the two this service owns. */
    private function account(string $code): Record
    {
        $a = $this->acc()->accountByCode($code);
        if ($a) {
            if (($a->data['active'] ?? true) === false) {
                $this->fail('The account ' . $code . ' is switched off.');
            }
            return $a;
        }
        $own = ['1590' => ['Accumulated Depreciation', 'asset'], '5800' => ['Depreciation Expense', 'expense']];
        if (!isset($own[$code])) {
            $this->fail('The account ' . $code . ' is missing. Open Chart of Accounts and press "Load the standard chart".');
        }
        // made with no property chosen, so that every property of the hotel account shares it
        return app(\App\Support\TenantContext::class)->runCombined(fn () => $this->make('accounts', null, ['code' => $code, 'name' => $own[$code][0], 'type' => $own[$code][1], 'bank' => false, 'active' => true], $code . ' - ' . $own[$code][0]));
    }

    /* ============================== form rules ============================== */

    public function checkAsset(array $clean, ?Record $existing): void
    {
        $cost = (int) ($clean['cost'] ?? 0);
        $res = (int) ($clean['residual'] ?? 0);
        $life = (string) ($clean['life_months'] ?? '');
        if ($cost <= 0) {
            $this->bad('cost', 'The cost must be more than zero.');
        }
        if ($res < 0 || $res > $cost) {
            $this->bad('residual', 'The residual value is from zero up to the cost.');
        }
        if (!ctype_digit($life) || (int) $life < 1 || (int) $life > 600) {
            $this->bad('life_months', 'The useful life is a whole number of months, from 1 to 600.');
        }
        if (!in_array($clean['category'] ?? '', ['building', 'furniture', 'equipment', 'vehicle', 'it', 'other'], true)) {
            $this->bad('category', 'Choose the category.');
        }
        if ($existing && !empty($existing->data['purchase_voucher'])) {
            foreach (['cost', 'residual', 'purchase_date', 'life_months'] as $f) {
                if ((string) ($existing->data[$f] ?? '') !== (string) ($clean[$f] ?? '')) {
                    $this->bad($f, 'This asset is already posted to the books: its cost, residual value, date and life cannot change.');
                }
            }
        }
    }

    public function prepareAsset(array $data, ?Record $rec, User $by): array
    {
        $old = $rec ? (array) $rec->data : [];
        foreach (['status' => 'in_service', 'depreciated' => 0, 'dep_months' => 0, 'dep_through' => '', 'purchase_voucher' => '', 'disposed_on' => ''] as $k => $default) {
            $data[$k] = $old[$k] ?? $default;
        }
        return $data;
    }

    /* ============================== depreciation maths ============================== */

    public static function monthEnd(string $date): string
    {
        return (new \DateTimeImmutable($date))->modify('last day of this month')->format('Y-m-d');
    }

    /** The last month-end that is not after the day given. */
    public static function lastMonthEnd(string $day): string
    {
        return $day === self::monthEnd($day) ? $day : (new \DateTimeImmutable($day))->modify('first day of this month')->modify('-1 day')->format('Y-m-d');
    }

    /** Total depreciation after k months of life. */
    public function cumulative(Record $a, int $k): int
    {
        $base = (int) $a->data['cost'] - (int) ($a->data['residual'] ?? 0);
        $life = max(1, (int) $a->data['life_months']);
        return intdiv($base * min($k, $life), $life);
    }

    /** How many months of depreciation are due up to a month-end (capped at the life). */
    public function monthsDue(Record $a, string $through): int
    {
        $p = new \DateTimeImmutable((string) $a->data['purchase_date']);
        $t = new \DateTimeImmutable($through);
        $n = ((int) $t->format('Y') * 12 + (int) $t->format('n')) - ((int) $p->format('Y') * 12 + (int) $p->format('n')) + 1;
        return max(0, min($n, (int) $a->data['life_months']));
    }

    public function netBook(Record $a): int
    {
        return (int) $a->data['cost'] - (int) ($a->data['depreciated'] ?? 0);
    }

    /* ============================== posting ============================== */

    /** @param string $from "payable" or the id of an active cash or bank account */
    public function purchase(Record $a, string $from, ?string $date, User $by): Record
    {
        if (!empty($a->data['purchase_voucher'])) {
            $this->fail('This asset is already posted to the books.');
        }
        $date = $date !== null && $date !== '' ? $date : (string) $a->data['purchase_date'];
        $cost = (int) $a->data['cost'];
        $asset = $this->account('1500');
        if ($from === 'payable') {
            $v = $this->acc()->post('journal', $date, 'Purchase of asset ' . $a->data['code'] . ' - ' . $a->data['name'], [
                ['account' => (string) $asset->id, 'debit' => $cost, 'memo' => (string) $a->data['code']],
                ['account' => (string) $this->account('2000')->id, 'credit' => $cost, 'memo' => 'Bought on credit'],
            ], (string) $a->data['code'], $by, [], (string) $a->property_id);
        } else {
            $cash = Record::query()->where('register', 'accounts')->find($from);
            if (!$cash || empty($cash->data['bank']) || ($cash->data['active'] ?? true) === false) {
                $this->fail('Choose an active cash or bank account, or "bought on credit".');
            }
            $v = $this->acc()->post('payment', $date, 'Purchase of asset ' . $a->data['code'] . ' - ' . $a->data['name'], [
                ['account' => (string) $asset->id, 'debit' => $cost, 'memo' => (string) $a->data['code']],
                ['account' => (string) $cash->id, 'credit' => $cost, 'memo' => 'Asset purchase'],
            ], (string) $a->data['code'], $by, [], (string) $a->property_id);
        }
        $this->touch($a, ['purchase_voucher' => (string) $v->id, 'purchase_posted' => $date], 'purchase');
        return $v;
    }

    /** Depreciation up to a month-end. Returns the voucher, or null when nothing is due. */
    public function depreciate(Record $a, ?string $through, User $by): ?Record
    {
        if (empty($a->data['purchase_voucher'])) {
            $this->fail('Post the purchase of this asset first.');
        }
        if (($a->data['status'] ?? 'in_service') !== 'in_service') {
            $this->fail('This asset is disposed of.');
        }
        $today = $this->today($by);
        $through = $through !== null && $through !== '' ? $through : self::lastMonthEnd($today);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $through) || $through !== self::monthEnd($through)) {
            $this->fail('Depreciation is posted up to a month-end date.');
        }
        if ($through > $today) {
            $this->fail('That month-end has not come yet.');
        }
        $n = $this->monthsDue($a, $through);
        $done = (int) ($a->data['dep_months'] ?? 0);
        if ($n <= $done) {
            return null;
        }
        $amount = $this->cumulative($a, $n) - $this->cumulative($a, $done);
        if ($amount <= 0) {
            $this->touch($a, ['dep_months' => $n, 'dep_through' => $through], 'depreciation');
            return null;
        }
        $v = $this->acc()->post('journal', $through, 'Depreciation of ' . $a->data['code'] . ' - ' . $a->data['name'] . ' (' . ($n - $done) . ' month(s))', [
            ['account' => (string) $this->account('5800')->id, 'debit' => $amount, 'memo' => (string) $a->data['code']],
            ['account' => (string) $this->account('1590')->id, 'credit' => $amount, 'memo' => (string) $a->data['code']],
        ], (string) $a->data['code'], $by, [], (string) $a->property_id);
        $this->touch($a, ['depreciated' => (int) ($a->data['depreciated'] ?? 0) + $amount, 'dep_months' => $n, 'dep_through' => $through], 'depreciation');
        return $v;
    }

    /** @return array{posted:int,skipped:int,failed:array<int,string>} */
    public function depreciateAll(?string $through, User $by): array
    {
        $r = ['posted' => 0, 'skipped' => 0, 'failed' => []];
        foreach (Record::query()->where('register', 'fixed_assets')->get() as $a) {
            if (empty($a->data['purchase_voucher']) || ($a->data['status'] ?? 'in_service') !== 'in_service') {
                $r['skipped']++;
                continue;
            }
            try {
                $this->depreciate($a, $through, $by) ? $r['posted']++ : $r['skipped']++;
            } catch (\Throwable $e) {
                $r['failed'][] = $a->title . ': ' . $e->getMessage();
            }
        }
        return $r;
    }

    public function dispose(Record $a, string $date, int $proceeds, string $method, User $by): Record
    {
        if (empty($a->data['purchase_voucher'])) {
            $this->fail('Post the purchase of this asset first.');
        }
        if (($a->data['status'] ?? 'in_service') !== 'in_service') {
            $this->fail('This asset is already disposed of.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > $this->today($by)) {
            $this->fail('Write the date of the disposal (not in the future).');
        }
        if ($date < (string) $a->data['purchase_date']) {
            $this->fail('The disposal cannot be before the purchase date.');
        }
        if ($proceeds < 0) {
            $this->fail('The proceeds cannot be negative.');
        }
        $due = $this->monthsDue($a, self::lastMonthEnd($date));
        if ($due > (int) ($a->data['dep_months'] ?? 0)) {
            $this->fail('Run depreciation up to the end of the month before the disposal first.');
        }
        if ($proceeds > 0 && !in_array($method, ['cash', 'bank'], true)) {
            $this->fail('Choose whether the proceeds came in cash or to the bank.');
        }
        $cost = (int) $a->data['cost'];
        $dep = (int) ($a->data['depreciated'] ?? 0);
        $diff = $proceeds - ($cost - $dep);
        $lines = [['account' => (string) $this->account('1500')->id, 'credit' => $cost, 'memo' => 'Cost']];
        if ($dep > 0) {
            $lines[] = ['account' => (string) $this->account('1590')->id, 'debit' => $dep, 'memo' => 'Depreciation so far'];
        }
        if ($proceeds > 0) {
            $lines[] = ['account' => (string) $this->account($method === 'cash' ? '1000' : '1010')->id, 'debit' => $proceeds, 'memo' => 'Proceeds'];
        }
        if ($diff > 0) {
            $lines[] = ['account' => (string) $this->account('4300')->id, 'credit' => $diff, 'memo' => 'Gain on disposal'];
        } elseif ($diff < 0) {
            $lines[] = ['account' => (string) $this->account('5900')->id, 'debit' => -$diff, 'memo' => 'Loss on disposal'];
        }
        $v = $this->acc()->post('journal', $date, 'Disposal of asset ' . $a->data['code'] . ' - ' . $a->data['name'], $lines, (string) $a->data['code'], $by, [], (string) $a->property_id);
        $this->touch($a, ['status' => 'disposed', 'disposed_on' => $date, 'disposal_voucher' => (string) $v->id, 'disposal_proceeds' => $proceeds], 'disposal');
        return $v;
    }

    /* ============================== reading ============================== */

    /** @return array{rows:array<int,Record>,cost:int,depreciated:int,net:int,due:int} assets in service, with what depreciation is waiting up to the last month-end */
    public function summary(?User $by = null): array
    {
        $rows = Record::query()->where('register', 'fixed_assets')->orderBy('title')->get();
        $cost = 0;
        $dep = 0;
        $due = 0;
        $end = self::lastMonthEnd($this->today($by));
        foreach ($rows as $a) {
            if (!empty($a->data['purchase_voucher']) && ($a->data['status'] ?? 'in_service') === 'in_service') {
                $cost += (int) $a->data['cost'];
                $dep += (int) ($a->data['depreciated'] ?? 0);
                $due += $this->cumulative($a, $this->monthsDue($a, $end)) - (int) ($a->data['depreciated'] ?? 0);
            }
        }
        return ['rows' => $rows->all(), 'cost' => $cost, 'depreciated' => $dep, 'net' => $cost - $dep, 'due' => $due, 'through' => $end];
    }
}
