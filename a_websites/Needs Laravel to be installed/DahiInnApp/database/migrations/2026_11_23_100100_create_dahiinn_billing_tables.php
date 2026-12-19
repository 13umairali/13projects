<?php
// Dahiinn P6.S3 ID-0004 LOCKED R1

// Dahiinn P6.S3 - tables of Subscription & Billing: invoices of the plan and the payment methods a hotel keeps.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subscription_invoices')) {
            Schema::create('subscription_invoices', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('number', 20)->unique();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('plan_id')->nullable();
                $t->string('plan_name', 150);
                $t->string('billing_period', 10)->default('monthly');
                $t->unsignedBigInteger('list_minor');
                $t->unsignedSmallInteger('discount_percent')->default(0);
                $t->unsignedBigInteger('amount_minor');
                $t->char('currency_code', 3)->default('USD');
                $t->string('status', 10)->default('open');      // open | paid | void
                $t->date('issued_on');
                $t->date('due_on');
                $t->date('paid_on')->nullable();
                $t->uuid('payment_id')->nullable();
                $t->string('note', 190)->nullable();
                $t->uuid('created_by')->nullable();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('payment_methods')) {
            Schema::create('payment_methods', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->string('kind', 20);
                $t->string('label', 80);
                $t->string('details', 190)->nullable();
                $t->boolean('is_default')->default(false);
                $t->uuid('created_by')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('subscription_invoices');
    }
};
