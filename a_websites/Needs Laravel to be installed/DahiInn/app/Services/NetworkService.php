<?php
// Dahiinn P6.S2 ID-0005 LOCKED R1

namespace App\Services;

use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Network & Referrals (sub-phase 6.2).
 *  - Referral: a hotel account has a code. A hotel registered through it has referred_by_account_id; the referrer earns the platform's
 *    referral percent (default 20%) of every subscription payment of that hotel.
 *  - Network: a Network Admin's hotels have partner_network_id; he earns the network percent (default 1%) of their payments.
 *  - Payments are recorded by the Platform Owner (the real payment flow of 6.3 will call recordPayment). One payment is credited once.
 *  - Wallet: a ledger per owner (account or network) and currency. Balance = the sum of its entries. A payout request reserves its amount;
 *    "paid" writes the negative entry.
 *  - Tasks and points: the Platform Owner defines tasks and awards them to hotels. Points are only a score.
 * Every read and write names the owner explicitly (plain DB queries): nobody can read another account's wallet.
 */
class NetworkService
{
    public function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function now(): string
    {
        return now()->utc()->format('Y-m-d H:i:s');
    }

    private function percentBp(string $key, $default): int
    {
        $v = app(SettingsResolver::class)->get($key, $default);
        return max(0, min(10000, (int) round(((float) $v) * 100)));
    }

    public function referralPercent(): string
    {
        return rtrim(rtrim(number_format($this->percentBp('referral.percent', 20) / 100, 2, '.', ''), '0'), '.');
    }

    public function networkPercent(): string
    {
        return rtrim(rtrim(number_format($this->percentBp('network.earning_percent', 1) / 100, 2, '.', ''), '0'), '.');
    }

    /* ============================== accounts and codes ============================== */

    public function account(?string $id): ?object
    {
        return $id ? DB::table('hotel_accounts')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    public function network(?string $id): ?object
    {
        return $id ? DB::table('partner_networks')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    private function newCode(string $table, string $column, string $prefix): string
    {
        for ($i = 0; $i < 20; $i++) {
            $code = $prefix . strtoupper(Str::random(8));
            if (!DB::table($table)->where($column, $code)->exists()) {
                return $code;
            }
        }
        $this->fail('A code could not be made. Try again.');
    }

    public function referralCode(string $accountId): string
    {
        $a = $this->account($accountId);
        if (!$a) {
            $this->fail('This hotel account does not exist.');
        }
        if (!empty($a->referral_code)) {
            return (string) $a->referral_code;
        }
        $code = $this->newCode('hotel_accounts', 'referral_code', 'DH');
        DB::table('hotel_accounts')->where('id', $accountId)->update(['referral_code' => $code]);
        return $code;
    }

    public function inviteCode(string $networkId): string
    {
        $n = $this->network($networkId);
        if (!$n) {
            $this->fail('This network does not exist.');
        }
        if (!empty($n->invite_code)) {
            return (string) $n->invite_code;
        }
        $code = $this->newCode('partner_networks', 'invite_code', 'NW');
        DB::table('partner_networks')->where('id', $networkId)->update(['invite_code' => $code]);
        return $code;
    }

    public function link(string $code, string $param = 'ref'): string
    {
        return rtrim((string) url('/register'), '/') . '?' . $param . '=' . $code;
    }

    /** Is a payment already recorded for this hotel? Then its referrer and network are locked. */
    private function hasPayments(string $accountId): bool
    {
        return DB::table('subscription_payments')->where('hotel_account_id', $accountId)->exists();
    }

    /** The Platform Owner links a hotel to the referrer whose code was used at registration (blank code removes the link). */
    public function setReferrer(string $accountId, ?string $code): void
    {
        $a = $this->account($accountId);
        if (!$a) {
            $this->fail('This hotel account does not exist.');
        }
        if ($this->hasPayments($accountId)) {
            $this->fail('This hotel already has a payment recorded: its referrer cannot be changed.');
        }
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            DB::table('hotel_accounts')->where('id', $accountId)->update(['referred_by_account_id' => null]);
            return;
        }
        $r = DB::table('hotel_accounts')->whereNull('deleted_at')->where('referral_code', $code)->first();
        if (!$r) {
            $this->fail('No hotel has the referral code ' . $code . '.');
        }
        if ((string) $r->id === $accountId) {
            $this->fail('A hotel cannot refer itself.');
        }
        $walk = $r;
        for ($i = 0; $i < 20 && $walk; $i++) {
            if ((string) ($walk->referred_by_account_id ?? '') === $accountId) {
                $this->fail('This would make a circle: that hotel was itself referred by this one.');
            }
            $walk = $this->account($walk->referred_by_account_id ?? null);
        }
        DB::table('hotel_accounts')->where('id', $accountId)->update(['referred_by_account_id' => (string) $r->id]);
    }

    public function setNetwork(string $accountId, ?string $code): void
    {
        $a = $this->account($accountId);
        if (!$a) {
            $this->fail('This hotel account does not exist.');
        }
        if ($this->hasPayments($accountId)) {
            $this->fail('This hotel already has a payment recorded: its network cannot be changed.');
        }
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            DB::table('hotel_accounts')->where('id', $accountId)->update(['partner_network_id' => null]);
            return;
        }
        $n = DB::table('partner_networks')->whereNull('deleted_at')->where('invite_code', $code)->first();
        if (!$n) {
            $this->fail('No network has the invitation code ' . $code . '.');
        }
        DB::table('hotel_accounts')->where('id', $accountId)->update(['partner_network_id' => (string) $n->id]);
    }

    /* ============================== payments and earnings ============================== */

    /**
     * Records a paid subscription payment of a hotel and credits the referrer and the Network Admin. One payment is credited once.
     * @return array{payment:string,referral:int,network:int}
     */
    public function recordPayment(string $accountId, string $amount, string $currency, string $paidOn, ?string $reference, ?string $note, ?string $by = null): array
    {
        $a = $this->account($accountId);
        if (!$a) {
            $this->fail('Choose the hotel.');
        }
        $currency = strtoupper(trim($currency));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $this->fail('Write the currency as 3 letters, like USD.');
        }
        try {
            $minor = Money::toMinor($amount, $currency);
        } catch (\InvalidArgumentException $e) {
            $this->fail('Write the amount like 120.00.');
        }
        if ($minor <= 0) {
            $this->fail('The amount must be above zero.');
        }
        $d = \DateTimeImmutable::createFromFormat('Y-m-d', $paidOn);
        if (!$d || $d->format('Y-m-d') !== $paidOn) {
            $this->fail('Write the date as year-month-day.');
        }
        if ($paidOn > now()->utc()->addDay()->format('Y-m-d')) {
            $this->fail('A payment cannot be dated in the future.');
        }
        $reference = trim((string) $reference);
        if ($reference !== '' && DB::table('subscription_payments')->where('reference', $reference)->exists()) {
            $this->fail('A payment with this reference is already recorded.');
        }

        return DB::transaction(function () use ($a, $accountId, $minor, $currency, $paidOn, $reference, $note, $by) {
            $pid = (string) Str::uuid();
            DB::table('subscription_payments')->insert([
                'id' => $pid, 'hotel_account_id' => $accountId, 'amount_minor' => $minor, 'currency_code' => $currency, 'paid_on' => $paidOn,
                'reference' => $reference !== '' ? $reference : null, 'note' => mb_substr(trim((string) $note), 0, 190) ?: null,
                'recorded_by' => $by, 'created_at' => $this->now(), 'updated_at' => $this->now(),
            ]);
            $out = ['payment' => $pid, 'referral' => 0, 'network' => 0];

            $ref = $this->account($a->referred_by_account_id ?? null);
            $bp = $this->percentBp('referral.percent', 20);
            $amt = intdiv($minor * $bp, 10000);
            if ($ref && $amt > 0) {
                $this->credit('account', (string) $ref->id, 'referral', $amt, $currency, $accountId, $pid, 'Referral reward: ' . $a->name, $by);
                $out['referral'] = $amt;
            }

            $net = $this->network($a->partner_network_id ?? null);
            $bp = $this->percentBp('network.earning_percent', 1);
            $amt = intdiv($minor * $bp, 10000);
            if ($net && ($net->status ?? 'active') === 'active' && $amt > 0) {
                $this->credit('network', (string) $net->id, 'network', $amt, $currency, $accountId, $pid, 'Network earning: ' . $a->name, $by);
                $out['network'] = $amt;
            }
            return $out;
        });
    }

    private function credit(string $type, string $ownerId, string $kind, int $minor, string $currency, ?string $source, ?string $paymentId, string $note, ?string $by): void
    {
        DB::table('wallet_entries')->insert([
            'id' => (string) Str::uuid(), 'owner_type' => $type, 'owner_id' => $ownerId, 'kind' => $kind, 'amount_minor' => $minor,
            'currency_code' => $currency, 'source_account_id' => $source, 'payment_id' => $paymentId,
            'note' => mb_substr($note, 0, 190), 'created_by' => $by, 'created_at' => $this->now(),
        ]);
    }

    /** Payments of the hotels a referrer referred, or of the hotels of a network: one row per hotel with the earning. */
    public function hotelsOf(string $type, string $ownerId): array
    {
        $q = DB::table('hotel_accounts as h')->leftJoin('plans as p', 'p.id', '=', 'h.plan_id')->whereNull('h.deleted_at');
        $q = $type === 'account' ? $q->where('h.referred_by_account_id', $ownerId) : $q->where('h.partner_network_id', $ownerId);
        $kind = $type === 'account' ? 'referral' : 'network';
        $rows = [];
        foreach ($q->orderBy('h.name')->get(['h.id', 'h.name', 'h.status', 'h.created_at', 'p.name as plan']) as $h) {
            $paid = [];
            foreach (DB::table('subscription_payments')->where('hotel_account_id', $h->id)->get() as $p) {
                $paid[$p->currency_code] = ($paid[$p->currency_code] ?? 0) + (int) $p->amount_minor;
            }
            $earned = [];
            foreach (DB::table('wallet_entries')->where('owner_type', $type)->where('owner_id', $ownerId)->where('kind', $kind)->where('source_account_id', $h->id)->get() as $e) {
                $earned[$e->currency_code] = ($earned[$e->currency_code] ?? 0) + (int) $e->amount_minor;
            }
            $rows[] = ['id' => (string) $h->id, 'name' => (string) $h->name, 'status' => (string) $h->status, 'plan' => (string) ($h->plan ?? ''), 'since' => (string) $h->created_at, 'paid' => $paid, 'earned' => $earned];
        }
        return $rows;
    }

    /* ============================== wallet and payouts ============================== */

    /** @return array<string,int> currency => balance */
    public function balances(string $type, string $ownerId): array
    {
        $out = [];
        foreach (DB::table('wallet_entries')->where('owner_type', $type)->where('owner_id', $ownerId)->get(['currency_code', 'amount_minor']) as $e) {
            $out[$e->currency_code] = ($out[$e->currency_code] ?? 0) + (int) $e->amount_minor;
        }
        ksort($out);
        return $out;
    }

    public function balance(string $type, string $ownerId, string $currency): int
    {
        return $this->balances($type, $ownerId)[strtoupper($currency)] ?? 0;
    }

    public function reserved(string $type, string $ownerId, string $currency): int
    {
        return (int) DB::table('payout_requests')->where('owner_type', $type)->where('owner_id', $ownerId)->where('currency_code', strtoupper($currency))->where('status', 'requested')->sum('amount_minor');
    }

    public function available(string $type, string $ownerId, string $currency): int
    {
        return $this->balance($type, $ownerId, $currency) - $this->reserved($type, $ownerId, $currency);
    }

    public function ledger(string $type, string $ownerId, int $limit = 100): array
    {
        return DB::table('wallet_entries')->where('owner_type', $type)->where('owner_id', $ownerId)->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get()->all();
    }

    public function requestPayout(string $type, string $ownerId, string $amount, string $currency, ?string $method, ?string $by): string
    {
        $currency = strtoupper(trim($currency));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $this->fail('Write the currency as 3 letters, like USD.');
        }
        try {
            $minor = Money::toMinor($amount, $currency);
        } catch (\InvalidArgumentException $e) {
            $this->fail('Write the amount like 50.00.');
        }
        if ($minor <= 0) {
            $this->fail('The amount must be above zero.');
        }
        $method = trim((string) $method);
        if ($method === '') {
            $this->fail('Write where the money should be sent (bank account or other details).');
        }
        if (mb_strlen($method) > 190) {
            $this->fail('The payment details can have at most 190 characters.');
        }
        $avail = $this->available($type, $ownerId, $currency);
        if ($minor > $avail) {
            $this->fail('You can ask for at most ' . Money::format(max(0, $avail), $currency) . ' now (balance minus requests that wait).');
        }
        $id = (string) Str::uuid();
        DB::table('payout_requests')->insert([
            'id' => $id, 'owner_type' => $type, 'owner_id' => $ownerId, 'amount_minor' => $minor, 'currency_code' => $currency,
            'method' => $method, 'status' => 'requested', 'requested_by' => $by, 'requested_at' => $this->now(),
        ]);
        return $id;
    }

    public function payoutOf(string $id): ?object
    {
        return DB::table('payout_requests')->where('id', $id)->first();
    }

    public function payoutCancel(string $id, string $type, string $ownerId, ?string $by): void
    {
        $p = $this->payoutOf($id);
        if (!$p || $p->owner_type !== $type || (string) $p->owner_id !== $ownerId) {
            $this->fail('This request was not found.');
        }
        if ($p->status !== 'requested') {
            $this->fail('Only a request that waits can be cancelled.');
        }
        DB::table('payout_requests')->where('id', $id)->update(['status' => 'cancelled', 'decided_by' => $by, 'decided_at' => $this->now(), 'decision_note' => 'Cancelled by the requester']);
    }

    public function payoutPay(string $id, ?string $note, ?string $by): void
    {
        DB::transaction(function () use ($id, $note, $by) {
            $p = DB::table('payout_requests')->where('id', $id)->lockForUpdate()->first();
            if (!$p) {
                $this->fail('This request was not found.');
            }
            if ($p->status !== 'requested') {
                $this->fail('This request is already ' . $p->status . '.');
            }
            if ($this->balance($p->owner_type, (string) $p->owner_id, (string) $p->currency_code) < (int) $p->amount_minor) {
                $this->fail('The balance is lower than the request: it cannot be paid.');
            }
            $eid = (string) Str::uuid();
            DB::table('wallet_entries')->insert([
                'id' => $eid, 'owner_type' => $p->owner_type, 'owner_id' => $p->owner_id, 'kind' => 'payout', 'amount_minor' => -((int) $p->amount_minor),
                'currency_code' => $p->currency_code, 'source_account_id' => null, 'payment_id' => null,
                'note' => mb_substr('Payout paid' . (trim((string) $note) !== '' ? ': ' . trim((string) $note) : ''), 0, 190), 'created_by' => $by, 'created_at' => $this->now(),
            ]);
            DB::table('payout_requests')->where('id', $id)->update(['status' => 'paid', 'decided_by' => $by, 'decided_at' => $this->now(), 'decision_note' => mb_substr(trim((string) $note), 0, 190) ?: null, 'entry_id' => $eid]);
        });
    }

    public function payoutReject(string $id, ?string $reason, ?string $by): void
    {
        $p = $this->payoutOf($id);
        if (!$p) {
            $this->fail('This request was not found.');
        }
        if ($p->status !== 'requested') {
            $this->fail('This request is already ' . $p->status . '.');
        }
        if (trim((string) $reason) === '') {
            $this->fail('Write the reason for rejecting.');
        }
        DB::table('payout_requests')->where('id', $id)->update(['status' => 'rejected', 'decided_by' => $by, 'decided_at' => $this->now(), 'decision_note' => mb_substr(trim((string) $reason), 0, 190)]);
    }

    public function payoutsOf(string $type, string $ownerId): array
    {
        return DB::table('payout_requests')->where('owner_type', $type)->where('owner_id', $ownerId)->orderByDesc('requested_at')->get()->all();
    }

    /* ============================== tasks and points ============================== */

    public function taskSave(string $code, string $title, string $points, ?string $description): string
    {
        $code = strtolower(trim($code));
        if (!preg_match('/^[a-z0-9_]{3,40}$/', $code)) {
            $this->fail('The task code has 3 to 40 small letters, digits or _.');
        }
        if (trim($title) === '' || mb_strlen(trim($title)) > 150) {
            $this->fail('Write the task title (up to 150 characters).');
        }
        if (!ctype_digit(trim($points)) || (int) $points < 1 || (int) $points > 100000) {
            $this->fail('Write the points from 1 to 100000.');
        }
        if (DB::table('network_tasks')->where('code', $code)->exists()) {
            $this->fail('A task with this code exists already.');
        }
        $id = (string) Str::uuid();
        DB::table('network_tasks')->insert(['id' => $id, 'code' => $code, 'title' => trim($title), 'description' => mb_substr(trim((string) $description), 0, 300) ?: null, 'points' => (int) $points, 'is_active' => 1, 'created_at' => $this->now(), 'updated_at' => $this->now()]);
        return $id;
    }

    public function taskToggle(string $id): void
    {
        $t = DB::table('network_tasks')->where('id', $id)->first();
        if (!$t) {
            $this->fail('This task was not found.');
        }
        DB::table('network_tasks')->where('id', $id)->update(['is_active' => $t->is_active ? 0 : 1, 'updated_at' => $this->now()]);
    }

    public function taskAward(string $taskId, string $accountId, ?string $note, ?string $by): void
    {
        $t = DB::table('network_tasks')->where('id', $taskId)->first();
        if (!$t) {
            $this->fail('Choose the task.');
        }
        if (!$t->is_active) {
            $this->fail('This task is switched off.');
        }
        if (!$this->account($accountId)) {
            $this->fail('Choose the hotel.');
        }
        if (DB::table('task_awards')->where('task_id', $taskId)->where('hotel_account_id', $accountId)->exists()) {
            $this->fail('This hotel already has the points of this task.');
        }
        DB::table('task_awards')->insert(['id' => (string) Str::uuid(), 'task_id' => $taskId, 'hotel_account_id' => $accountId, 'points' => (int) $t->points, 'awarded_on' => now()->utc()->format('Y-m-d'), 'note' => mb_substr(trim((string) $note), 0, 190) ?: null, 'awarded_by' => $by, 'created_at' => $this->now(), 'updated_at' => $this->now()]);
    }

    public function points(string $accountId): int
    {
        return (int) DB::table('task_awards')->where('hotel_account_id', $accountId)->sum('points');
    }

    /** All active tasks with the day this hotel got them, if it did. */
    public function tasksFor(string $accountId): array
    {
        $awards = DB::table('task_awards')->where('hotel_account_id', $accountId)->get()->keyBy('task_id');
        $out = [];
        foreach (DB::table('network_tasks')->where('is_active', 1)->orderByDesc('points')->orderBy('title')->get() as $t) {
            $out[] = ['title' => (string) $t->title, 'description' => (string) ($t->description ?? ''), 'points' => (int) $t->points, 'done_on' => isset($awards[$t->id]) ? (string) $awards[$t->id]->awarded_on : ''];
        }
        return $out;
    }

    /* ============================== dashboard ============================== */

    /** @return array{hotels:int,points:int,pending:int,balance:string} */
    public function facts(string $type, string $ownerId): array
    {
        $bal = [];
        foreach ($this->balances($type, $ownerId) as $c => $m) {
            $bal[] = Money::format($m, $c);
        }
        return [
            'hotels' => count($this->hotelsOf($type, $ownerId)),
            'points' => $type === 'account' ? $this->points($ownerId) : 0,
            'pending' => (int) DB::table('payout_requests')->where('owner_type', $type)->where('owner_id', $ownerId)->where('status', 'requested')->count(),
            'balance' => $bal === [] ? '0.00' : implode(', ', $bal),
        ];
    }
}
