<?php
// Dahiinn P6.S3 ID-0005 LOCKED R1

namespace App\Services;

use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Subscription & Billing (sub-phase 6.3, named SubscriptionService because BillingService is the guest billing of 2.5). There is no online payment gateway: the hotel asks for an invoice of a plan, pays outside Dahiinn
 * (bank, cash, mobile wallet), and the Platform Owner confirms the payment. Confirming records the payment (so the referral and network
 * shares are credited, see NetworkService), activates the plan and sets the paid period.
 * Every query names the hotel account. Nothing here blocks a hotel whose period has ended: that rule is not built yet.
 */
class SubscriptionService
{
    public const KINDS = ['bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'cheque' => 'Cheque', 'mobile_wallet' => 'Mobile wallet', 'other' => 'Other'];

    public function fail(string $message): never
    {
        throw new \InvalidArgumentException($message);
    }

    private function now(): string
    {
        return now()->utc()->format('Y-m-d H:i:s');
    }

    private function net(): NetworkService
    {
        return app(NetworkService::class);
    }

    public function account(?string $id): ?object
    {
        return $id ? DB::table('hotel_accounts')->where('id', $id)->whereNull('deleted_at')->first() : null;
    }

    public function plan(?string $id): ?object
    {
        return $id ? DB::table('plans')->where('id', $id)->whereNull('deleted_at')->first() : null;
    }

    public function plans(): array
    {
        return DB::table('plans')->whereNull('deleted_at')->where('is_active', 1)->orderBy('sort_order')->orderBy('name')->get()->all();
    }

    public function subscription(string $accountId): ?object
    {
        return DB::table('subscriptions')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->orderByDesc('created_at')->first();
    }

    /* ============================== state, usage, limits ============================== */

    /** @return array{state:string,label:string,days:int|null,ends:string} */
    public function state(string $accountId): array
    {
        $s = $this->subscription($accountId);
        $today = now()->utc()->format('Y-m-d');
        if (!$s) {
            return ['state' => 'none', 'label' => 'No subscription', 'days' => null, 'ends' => ''];
        }
        $days = fn (?string $d) => $d ? (int) floor((strtotime(substr($d, 0, 10)) - strtotime($today)) / 86400) : null;
        if ($s->status === 'active' && $s->current_period_end) {
            $left = $days((string) $s->current_period_end);
            return $left >= 0
                ? ['state' => 'active', 'label' => 'Active', 'days' => $left, 'ends' => substr((string) $s->current_period_end, 0, 10)]
                : ['state' => 'overdue', 'label' => 'Period ended: renew', 'days' => $left, 'ends' => substr((string) $s->current_period_end, 0, 10)];
        }
        if ($s->status === 'trial' && $s->trial_ends_at) {
            $left = $days((string) $s->trial_ends_at);
            return $left >= 0
                ? ['state' => 'trial', 'label' => 'Trial', 'days' => $left, 'ends' => substr((string) $s->trial_ends_at, 0, 10)]
                : ['state' => 'trial_ended', 'label' => 'Trial ended: choose a plan', 'days' => $left, 'ends' => substr((string) $s->trial_ends_at, 0, 10)];
        }
        return ['state' => (string) $s->status, 'label' => ucfirst((string) $s->status), 'days' => null, 'ends' => ''];
    }

    public function usage(string $accountId): array
    {
        return [
            'properties' => (int) DB::table('properties')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->count(),
            'rooms' => (int) DB::table('properties')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->sum('declared_rooms'),
            'users' => (int) DB::table('users')->where('hotel_account_id', $accountId)->whereNull('deleted_at')->count(),
        ];
    }

    public function limitsOfPlan(?object $plan): array
    {
        return ['properties' => $plan->max_properties ?? null, 'rooms' => $plan->max_rooms ?? null, 'users' => $plan->max_users ?? null];
    }

    /** Rows for the Usage page: what is used, what the current plan allows. */
    public function usageRows(string $accountId): array
    {
        $a = $this->account($accountId);
        $lim = $this->limitsOfPlan($this->plan($a->plan_id ?? null));
        $use = $this->usage($accountId);
        $rows = [];
        foreach (['properties' => 'Properties', 'rooms' => 'Rooms', 'users' => 'Users'] as $k => $label) {
            $l = $lim[$k];
            $rows[] = ['label' => $label, 'used' => $use[$k], 'limit' => $l === null ? null : (int) $l, 'percent' => ($l === null || (int) $l === 0) ? null : min(100, (int) round($use[$k] * 100 / (int) $l))];
        }
        return $rows;
    }

    /* ============================== invoices ============================== */

    private function nextNumber(): string
    {
        $max = 0;
        foreach (DB::table('subscription_invoices')->pluck('number') as $n) {
            $max = max($max, (int) substr((string) $n, 2));
        }
        return 'SI' . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    public function openInvoice(string $accountId): ?object
    {
        return DB::table('subscription_invoices')->where('hotel_account_id', $accountId)->where('status', 'open')->first();
    }

    /** The hotel asks for an invoice of a plan (the plan it has, to renew, or another one). */
    public function requestInvoice(string $accountId, ?string $planId, ?string $by): string
    {
        $a = $this->account($accountId);
        if (!$a) {
            $this->fail('This hotel account was not found.');
        }
        $p = $this->plan($planId);
        if (!$p || !$p->is_active) {
            $this->fail('Choose one of the plans.');
        }
        if ($open = $this->openInvoice($accountId)) {
            $this->fail('You already have the open invoice ' . $open->number . '. Pay it, or cancel it on the Invoices page, before asking for another.');
        }
        if ((int) $p->price_minor <= 0) {
            $this->fail('This plan has no price yet. Ask the platform owner.');
        }
        $use = $this->usage($accountId);
        foreach (['properties' => 'properties', 'rooms' => 'rooms', 'users' => 'users'] as $k => $label) {
            $l = $this->limitsOfPlan($p)[$k];
            if ($l !== null && $use[$k] > (int) $l) {
                $this->fail('This plan allows ' . (int) $l . ' ' . $label . ' and you use ' . $use[$k] . '. Choose a bigger plan or reduce first.');
            }
        }
        $disc = max(0, min(100, (int) ($a->discount_percent ?? 0)));
        $list = (int) $p->price_minor;
        $amount = $list - intdiv($list * $disc, 100);
        $id = (string) Str::uuid();
        DB::table('subscription_invoices')->insert([
            'id' => $id, 'number' => $this->nextNumber(), 'hotel_account_id' => $accountId, 'plan_id' => $p->id, 'plan_name' => (string) $p->name,
            'billing_period' => (string) $p->billing_period, 'list_minor' => $list, 'discount_percent' => $disc, 'amount_minor' => $amount,
            'currency_code' => (string) $p->currency_code, 'status' => 'open', 'issued_on' => now()->utc()->format('Y-m-d'),
            'due_on' => now()->utc()->addDays(14)->format('Y-m-d'), 'created_by' => $by, 'created_at' => $this->now(), 'updated_at' => $this->now(),
        ]);
        return $id;
    }

    public function invoice(string $id): ?object
    {
        return DB::table('subscription_invoices')->where('id', $id)->first();
    }

    public function invoicesOf(string $accountId): array
    {
        return DB::table('subscription_invoices')->where('hotel_account_id', $accountId)->orderByDesc('issued_on')->orderByDesc('number')->get()->all();
    }

    public function invoicesAll(int $limit = 100): array
    {
        return DB::table('subscription_invoices')->orderByRaw("status = 'open' desc")->orderByDesc('issued_on')->orderByDesc('number')->limit($limit)->get()->all();
    }

    /** The hotel (accountId given) or the platform owner (null) cancels an open invoice. */
    public function voidInvoice(string $id, ?string $accountId, ?string $by): void
    {
        $i = $this->invoice($id);
        if (!$i || ($accountId !== null && (string) $i->hotel_account_id !== $accountId)) {
            $this->fail('This invoice was not found.');
        }
        if ($i->status !== 'open') {
            $this->fail('Only an open invoice can be cancelled.');
        }
        DB::table('subscription_invoices')->where('id', $id)->update(['status' => 'void', 'updated_at' => $this->now()]);
    }

    /** The Platform Owner confirms that the invoice was paid: records the payment, activates the plan, sets the period. */
    public function markPaid(string $id, string $paidOn, ?string $reference, ?string $by): void
    {
        DB::transaction(function () use ($id, $paidOn, $reference, $by) {
            $i = DB::table('subscription_invoices')->where('id', $id)->lockForUpdate()->first();
            if (!$i) {
                $this->fail('This invoice was not found.');
            }
            if ($i->status !== 'open') {
                $this->fail('This invoice is already ' . $i->status . '.');
            }
            $res = $this->net()->recordPayment((string) $i->hotel_account_id, Money::fromMinor((int) $i->amount_minor, (string) $i->currency_code), (string) $i->currency_code, $paidOn, $reference, 'Invoice ' . $i->number, $by);

            $months = $i->billing_period === 'yearly' ? 12 : 1;
            $sub = $this->subscription((string) $i->hotel_account_id);
            $start = $paidOn;
            if ($sub && $sub->status === 'active' && $sub->current_period_end && substr((string) $sub->current_period_end, 0, 10) > $paidOn && (string) $sub->plan_id === (string) $i->plan_id) {
                $start = substr((string) $sub->current_period_end, 0, 10);   // an early renewal continues the paid period
            }
            $end = (new \DateTimeImmutable($start))->modify('+' . $months . ' month')->format('Y-m-d');
            $vals = ['plan_id' => $i->plan_id, 'status' => 'active', 'billing_period' => $i->billing_period, 'price_minor' => (int) $i->list_minor, 'currency_code' => $i->currency_code,
                'current_period_start' => $start . ' 00:00:00', 'current_period_end' => $end . ' 00:00:00', 'grace_ends_at' => null, 'updated_at' => $this->now()];
            if ($sub) {
                DB::table('subscriptions')->where('id', $sub->id)->update($vals);
            } else {
                DB::table('subscriptions')->insert($vals + ['id' => (string) Str::uuid(), 'hotel_account_id' => $i->hotel_account_id, 'created_at' => $this->now()]);
            }
            DB::table('hotel_accounts')->where('id', $i->hotel_account_id)->update(['plan_id' => $i->plan_id]);
            DB::table('subscription_invoices')->where('id', $id)->update(['status' => 'paid', 'paid_on' => $paidOn, 'payment_id' => $res['payment'], 'updated_at' => $this->now()]);
        });
    }

    /** The Platform Owner gives more trial days (1 to 365), counted from the later of today and the present end. */
    public function extendTrial(string $accountId, string $days, ?string $by): void
    {
        if (!ctype_digit(trim($days)) || (int) $days < 1 || (int) $days > 365) {
            $this->fail('Write the days from 1 to 365.');
        }
        $s = $this->subscription($accountId);
        if (!$s || $s->status !== 'trial') {
            $this->fail('This hotel is not on a trial.');
        }
        $from = max(strtotime(now()->utc()->format('Y-m-d')), $s->trial_ends_at ? strtotime(substr((string) $s->trial_ends_at, 0, 10)) : 0);
        $end = date('Y-m-d', $from + (int) $days * 86400) . ' 00:00:00';
        DB::table('subscriptions')->where('id', $s->id)->update(['trial_ends_at' => $end, 'updated_at' => $this->now()]);
        DB::table('hotel_accounts')->where('id', $accountId)->update(['trial_ends_at' => $end]);
    }

    /* ============================== payment methods ============================== */

    public function methodsOf(string $accountId): array
    {
        return DB::table('payment_methods')->where('hotel_account_id', $accountId)->orderByDesc('is_default')->orderBy('label')->get()->all();
    }

    /** A note of how the hotel pays. No card or bank account numbers are kept: only a name and, if wished, the last 4 digits. */
    public function methodSave(string $accountId, string $kind, string $label, ?string $details, bool $default, ?string $by): string
    {
        if (!isset(self::KINDS[$kind])) {
            $this->fail('Choose how you pay.');
        }
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 80) {
            $this->fail('Write a name for this way of paying (up to 80 characters).');
        }
        $details = trim((string) $details);
        if (mb_strlen($details) > 190) {
            $this->fail('The details can have at most 190 characters.');
        }
        foreach ([$label, $details] as $text) {
            if (preg_match('/\d(?:[ \-]?\d){11,}/', $text)) {
                $this->fail('Do not type a card or bank account number here. Write a name and, if you wish, only the last 4 digits.');
            }
        }
        if (DB::table('payment_methods')->where('hotel_account_id', $accountId)->count() >= 10) {
            $this->fail('You can keep at most 10 ways of paying. Remove one first.');
        }
        $first = !DB::table('payment_methods')->where('hotel_account_id', $accountId)->exists();
        $id = (string) Str::uuid();
        return DB::transaction(function () use ($id, $accountId, $kind, $label, $details, $default, $first, $by) {
            if ($default && !$first) {
                DB::table('payment_methods')->where('hotel_account_id', $accountId)->update(['is_default' => 0]);
            }
            DB::table('payment_methods')->insert(['id' => $id, 'hotel_account_id' => $accountId, 'kind' => $kind, 'label' => $label, 'details' => $details !== '' ? $details : null,
                'is_default' => ($default || $first) ? 1 : 0, 'created_by' => $by, 'created_at' => $this->now(), 'updated_at' => $this->now()]);
            return $id;
        });
    }

    public function methodDelete(string $id, string $accountId): void
    {
        $m = DB::table('payment_methods')->where('id', $id)->where('hotel_account_id', $accountId)->first();
        if (!$m) {
            $this->fail('This way of paying was not found.');
        }
        DB::table('payment_methods')->where('id', $id)->delete();
        if ($m->is_default && ($next = DB::table('payment_methods')->where('hotel_account_id', $accountId)->orderBy('label')->first())) {
            DB::table('payment_methods')->where('id', $next->id)->update(['is_default' => 1]);
        }
    }

    /* ============================== dashboard ============================== */

    public function facts(string $accountId): array
    {
        $a = $this->account($accountId);
        $st = $this->state($accountId);
        $inv = $this->openInvoice($accountId);
        return [
            'plan' => (string) ($this->plan($a->plan_id ?? null)->name ?? 'No plan'),
            'state' => $st['label'],
            'days' => $st['days'] === null ? '-' : (string) max(0, $st['days']),
            'open' => $inv ? $inv->number : 'none',
            'methods' => (int) DB::table('payment_methods')->where('hotel_account_id', $accountId)->count(),
        ];
    }
}
