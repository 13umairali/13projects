<?php
// Dahiinn P1.S1 ID-0004 LOCKED R1

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('partner_networks')) {
            Schema::create('partner_networks', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('code', 40)->unique();
                $t->string('name');
                $t->uuid('admin_user_id')->nullable()->index();      // the Network Admin
                $t->string('status', 20)->default('active');         // active|inactive|suspended|blocked
                $t->string('status_reason')->nullable();
                $this->audit($t);
            });
        }

        if (!Schema::hasTable('hotel_accounts')) {
            Schema::create('hotel_accounts', function (Blueprint $t) {
                $t->uuid('id')->primary();                           // this id is the tenant id everywhere
                $t->uuid('partner_network_id')->nullable()->index();
                $t->uuid('plan_id')->nullable()->index();
                $t->string('name')->unique();                        // a hotel name can be registered only once
                $t->string('slug', 80)->unique();                    // used in the hotel web address
                $t->string('account_type', 20)->default('independent'); // independent|chain
                $t->string('status', 20)->default('active');         // active|inactive|suspended|blocked
                $t->string('status_reason')->nullable();
                $t->string('email')->unique();                       // an email can be registered only once
                $t->string('phone', 40)->nullable();
                $t->string('owner_name')->nullable();
                $t->string('tax_number', 60)->nullable();
                $t->string('licence_number', 60)->nullable();
                $t->string('verification_status', 20)->default('pending'); // pending|verified|rejected
                $t->timestamp('verified_at')->nullable();
                $t->char('country_code', 2)->nullable();
                $t->char('reporting_currency', 3)->default('USD');
                $t->string('default_timezone', 64)->default('UTC');
                $t->string('default_language', 10)->default('en');
                $t->string('hotel_type_preset', 30)->default('mid_level'); // small|mid_level|resort|luxury|chain
                $t->timestamp('trial_starts_at')->nullable();
                $t->timestamp('trial_ends_at')->nullable();
                $t->string('registered_via', 40)->nullable();        // e.g. dahimail (10% discount rule is a setting)
                $t->unsignedSmallInteger('discount_percent')->default(0);
                $t->uuid('referred_by_account_id')->nullable()->index(); // referral link owner (percentage is a setting)
                $this->audit($t);
                $t->foreign('partner_network_id')->references('id')->on('partner_networks');
                $t->foreign('plan_id')->references('id')->on('plans');
            });
        }

        if (!Schema::hasTable('regions')) {
            Schema::create('regions', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id');
                $t->string('code', 30);
                $t->string('name');
                $this->audit($t);
                $t->unique(['hotel_account_id', 'code']);
                $t->foreign('hotel_account_id')->references('id')->on('hotel_accounts');
            });
        }

        if (!Schema::hasTable('properties')) {
            Schema::create('properties', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id');
                $t->uuid('region_id')->nullable()->index();
                $t->string('code', 30);
                $t->string('name');
                $t->string('status', 20)->default('active');         // active|inactive|suspended|blocked
                $t->string('status_reason')->nullable();
                $t->char('country_code', 2)->nullable();
                $t->string('city')->nullable();
                $t->string('state')->nullable();
                $t->string('postal_code', 20)->nullable();
                $t->string('address_line1')->nullable();
                $t->string('address_line2')->nullable();
                $t->string('phone', 40)->nullable();
                $t->string('email')->nullable();
                $t->char('currency_code', 3)->default('USD');
                $t->string('timezone', 64)->default('UTC');         // IANA name, per property
                $t->string('language', 10)->default('en');
                $t->char('tax_country', 2)->nullable();
                $t->unsignedTinyInteger('star_rating')->nullable();
                $t->string('logo_path')->nullable();
                $t->string('monogram', 4)->nullable();              // shown when there is no logo
                $t->decimal('latitude', 10, 7)->nullable();
                $t->decimal('longitude', 10, 7)->nullable();
                $t->unsignedSmallInteger('declared_rooms')->default(0);
                $t->timestamp('activated_at')->nullable();
                $t->timestamp('deactivated_at')->nullable();
                $this->audit($t);
                $t->unique(['hotel_account_id', 'code']);
                $t->index(['hotel_account_id', 'status']);
                $t->foreign('hotel_account_id')->references('id')->on('hotel_accounts');
                $t->foreign('region_id')->references('id')->on('regions');
            });
        }

        foreach (['outlets' => 'outlet_type', 'departments' => 'department_type', 'stores' => 'store_type'] as $table => $typeColumn) {
            if (Schema::hasTable($table)) {
                continue;
            }
            Schema::create($table, function (Blueprint $t) use ($typeColumn) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id');
                $t->string('code', 30);
                $t->string('name');
                $t->string($typeColumn, 30)->default('other');
                $t->string('status', 20)->default('active');
                $this->audit($t);
                $t->unique(['property_id', 'code']);
                $t->foreign('property_id')->references('id')->on('properties');
            });
        }

        if (!Schema::hasTable('user_property_access')) {
            Schema::create('user_property_access', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('user_id');
                $t->uuid('property_id');
                $t->uuid('granted_by')->nullable();
                $t->timestamps();
                $t->unique(['user_id', 'property_id']);
                $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $t->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_property_access');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('outlets');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('hotel_accounts');
        Schema::dropIfExists('partner_networks');
    }

    private function audit(Blueprint $t): void
    {
        $t->uuid('created_by')->nullable();
        $t->uuid('updated_by')->nullable();
        $t->timestamps();
        $t->softDeletes();
    }
};
