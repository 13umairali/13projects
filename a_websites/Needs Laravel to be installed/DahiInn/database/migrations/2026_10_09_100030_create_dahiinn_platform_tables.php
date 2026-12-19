<?php
// Dahiinn P1.S1 ID-0005 LOCKED R1

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('plan_id')->nullable()->index();
                $t->string('status', 20)->default('trial');           // trial|active|grace|expired|suspended|cancelled
                $t->timestamp('trial_starts_at')->nullable();
                $t->timestamp('trial_ends_at')->nullable();
                $t->timestamp('current_period_start')->nullable();
                $t->timestamp('current_period_end')->nullable();
                $t->timestamp('grace_ends_at')->nullable();
                $t->timestamp('cancelled_at')->nullable();
                $t->string('billing_period', 10)->default('monthly');
                $t->unsignedBigInteger('price_minor')->default(0);    // smallest currency unit
                $t->char('currency_code', 3)->default('USD');
                $t->uuid('created_by')->nullable();
                $t->uuid('updated_by')->nullable();
                $t->timestamps();
                $t->softDeletes();
                $t->foreign('hotel_account_id')->references('id')->on('hotel_accounts');
                $t->foreign('plan_id')->references('id')->on('plans');
            });
        }

        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('scope', 20);                              // platform|account|region|property
                $t->string('scope_ref', 60);                          // platform | account:<uuid> | region:<uuid> | property:<uuid>
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('region_id')->nullable();
                $t->uuid('property_id')->nullable()->index();
                $t->string('setting_key', 120);
                $t->longText('setting_value')->nullable();            // JSON text
                $t->boolean('is_locked')->default(false);             // locked by head office
                $t->date('effective_from')->nullable();
                $t->date('last_reviewed_on')->nullable();
                $t->string('note')->nullable();                       // e.g. "default, owner to confirm"
                $t->uuid('created_by')->nullable();
                $t->uuid('updated_by')->nullable();
                $t->timestamps();
                $t->unique(['scope_ref', 'setting_key']);
                $t->index('scope');
            });
        }

        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('property_id')->nullable()->index();
                $t->uuid('user_id')->nullable()->index();
                $t->string('action', 80)->index();
                $t->string('subject_type', 80)->nullable();
                $t->string('subject_id', 40)->nullable();
                $t->json('details')->nullable();
                $t->string('ip_address', 45)->nullable();
                $t->string('user_agent')->nullable();
                $t->char('prev_hash', 64)->nullable();                // tamper-evident chain of hashes
                $t->char('hash', 64);
                $t->timestamp('created_at')->useCurrent();            // append-only: no updated_at, no soft delete
            });
        }

        if (!Schema::hasTable('domain_events')) {
            Schema::create('domain_events', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('event_name', 80)->index();                // e.g. property.added
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('property_id')->nullable()->index();
                $t->json('payload')->nullable();
                $t->timestamp('occurred_at')->useCurrent();
                $t->timestamp('processed_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_events');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('subscriptions');
    }
};
