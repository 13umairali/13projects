<?php
// Dahiinn P6.S2 ID-0004 LOCKED R1

// Dahiinn P6.S2 - tables of Network & Referrals: payments, wallet, payouts, tasks and points.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('hotel_accounts', 'referral_code')) {
            Schema::table('hotel_accounts', function (Blueprint $t) {
                $t->string('referral_code', 20)->nullable()->unique();
            });
        }
        if (!Schema::hasColumn('partner_networks', 'invite_code')) {
            Schema::table('partner_networks', function (Blueprint $t) {
                $t->string('invite_code', 20)->nullable()->unique();
            });
        }

        if (!Schema::hasTable('subscription_payments')) {
            Schema::create('subscription_payments', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->unsignedBigInteger('amount_minor');
                $t->char('currency_code', 3);
                $t->date('paid_on');
                $t->string('reference', 60)->nullable()->unique();
                $t->string('note', 190)->nullable();
                $t->uuid('recorded_by')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('wallet_entries')) {
            Schema::create('wallet_entries', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('owner_type', 10);                 // account | network
                $t->uuid('owner_id');
                $t->string('kind', 20);                       // referral | network | payout | adjustment
                $t->bigInteger('amount_minor');               // signed: credits are positive, payouts negative
                $t->char('currency_code', 3);
                $t->uuid('source_account_id')->nullable();
                $t->uuid('payment_id')->nullable();
                $t->string('note', 190)->nullable();
                $t->uuid('created_by')->nullable();
                $t->timestamp('created_at')->nullable();
                $t->index(['owner_type', 'owner_id']);
                $t->unique(['payment_id', 'owner_type', 'owner_id', 'kind'], 'wallet_one_credit_per_payment');
            });
        }

        if (!Schema::hasTable('payout_requests')) {
            Schema::create('payout_requests', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('owner_type', 10);
                $t->uuid('owner_id');
                $t->unsignedBigInteger('amount_minor');
                $t->char('currency_code', 3);
                $t->string('method', 190);
                $t->string('status', 12)->default('requested'); // requested | paid | rejected | cancelled
                $t->uuid('requested_by')->nullable();
                $t->timestamp('requested_at')->nullable();
                $t->uuid('decided_by')->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->string('decision_note', 190)->nullable();
                $t->uuid('entry_id')->nullable();
                $t->index(['owner_type', 'owner_id']);
                $t->index('status');
            });
        }

        if (!Schema::hasTable('network_tasks')) {
            Schema::create('network_tasks', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('code', 40)->unique();
                $t->string('title', 150);
                $t->string('description', 300)->nullable();
                $t->unsignedInteger('points')->default(0);
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('task_awards')) {
            Schema::create('task_awards', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('task_id')->index();
                $t->uuid('hotel_account_id')->index();
                $t->unsignedInteger('points');
                $t->date('awarded_on');
                $t->string('note', 190)->nullable();
                $t->uuid('awarded_by')->nullable();
                $t->timestamps();
                $t->unique(['task_id', 'hotel_account_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['task_awards', 'network_tasks', 'payout_requests', 'wallet_entries', 'subscription_payments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
