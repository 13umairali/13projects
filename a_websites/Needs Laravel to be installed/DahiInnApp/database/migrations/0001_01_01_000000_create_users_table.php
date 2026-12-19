<?php
// Dahiinn P1.S1 ID-0002 LOCKED R1

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->nullable()->index();   // tenant (null for platform and network users)
                $t->uuid('partner_network_id')->nullable()->index(); // set for Network Admins
                $t->uuid('home_property_id')->nullable()->index();
                $t->string('user_code', 40)->unique();               // the login "User ID"
                $t->string('name');
                $t->string('email')->nullable()->unique();
                $t->string('phone', 40)->nullable()->unique();
                $t->string('password');
                $t->string('role_key', 60)->index();                 // e.g. platform_owner, property_gm
                $t->unsignedSmallInteger('rank')->default(30);       // 100 owner ... 10 guest
                $t->string('scope', 20)->default('property');        // platform|network|account|properties|property
                $t->string('status', 20)->default('active');         // active|inactive|suspended|blocked
                $t->string('status_reason')->nullable();
                $t->boolean('must_change_password')->default(false);
                $t->string('locale', 10)->nullable();
                $t->string('timezone', 64)->nullable();
                $t->timestamp('email_verified_at')->nullable();
                $t->timestamp('last_login_at')->nullable();
                $t->rememberToken();
                $this->audit($t);
            });
        }

        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $t) {
                $t->string('email')->primary();
                $t->string('token');
                $t->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $t) {
                $t->string('id')->primary();
                $t->char('user_id', 36)->nullable()->index();
                $t->string('ip_address', 45)->nullable();
                $t->text('user_agent')->nullable();
                $t->longText('payload');
                $t->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }

    private function audit(Blueprint $t): void
    {
        $t->uuid('created_by')->nullable();
        $t->uuid('updated_by')->nullable();
        $t->timestamps();
        $t->softDeletes();
    }
};
