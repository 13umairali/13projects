<?php
// Dahiinn P1.S1 ID-0003 LOCKED R1

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('languages')) {
            Schema::create('languages', function (Blueprint $t) {
                $t->string('code', 10)->primary();               // e.g. en, ar, ur, pa-Arab
                $t->string('name');
                $t->string('native_name');
                $t->string('direction', 3)->default('ltr');      // ltr|rtl
                $t->boolean('is_enabled')->default(true);
                $t->boolean('needs_review')->default(true);      // machine-made seed text, needs human review
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $t) {
                $t->char('code', 2)->primary();                  // ISO 3166-1 alpha-2
                $t->string('name');
                $t->char('currency_code', 3);
                $t->string('default_timezone', 64);
                $t->json('timezones')->nullable();
                $t->json('languages')->nullable();
                $t->string('phone_prefix', 8)->nullable();
                $t->string('date_format', 20)->default('d/m/Y');
                $t->unsignedTinyInteger('week_start')->default(1);   // 0 Sunday ... 6 Saturday
                $t->json('tax_defaults')->nullable();                // starting points, confirm with a local accountant
                $t->json('emergency_numbers')->nullable();
                $t->json('payment_defaults')->nullable();
                $t->string('einvoice_status', 20)->default('none');  // none|placeholder|clearance|realtime
                $t->text('einvoice_note')->nullable();
                $t->boolean('verify_required')->default(true);       // every country pack is "(verify)"
                $t->date('last_reviewed_on')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('timezones')) {
            Schema::create('timezones', function (Blueprint $t) {
                $t->string('name', 64)->primary();               // IANA name, e.g. Asia/Karachi
                $t->string('region', 40)->index();
                $t->string('label');
            });
        }

        if (!Schema::hasTable('plans')) {
            Schema::create('plans', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('code', 40)->unique();
                $t->string('name');
                $t->text('description')->nullable();
                $t->unsignedBigInteger('price_minor')->default(0);   // smallest currency unit
                $t->char('currency_code', 3)->default('USD');
                $t->string('billing_period', 10)->default('monthly'); // monthly|yearly
                $t->unsignedSmallInteger('trial_days')->nullable();   // null = use the platform default (180)
                $t->unsignedInteger('max_properties')->nullable();    // null = unlimited
                $t->unsignedInteger('max_rooms')->nullable();
                $t->unsignedInteger('max_users')->nullable();
                $t->unsignedInteger('max_channels')->nullable();
                $t->json('features')->nullable();                     // feature flags per plan
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->boolean('is_active')->default(true);
                $t->boolean('is_public')->default(true);              // shown on the front page
                $t->boolean('is_default_value')->default(true);       // "default, owner to confirm"
                $t->uuid('created_by')->nullable();
                $t->uuid('updated_by')->nullable();
                $t->timestamps();
                $t->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
        Schema::dropIfExists('timezones');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('languages');
    }
};
