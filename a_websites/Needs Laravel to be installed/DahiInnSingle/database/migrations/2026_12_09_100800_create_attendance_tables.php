<?php
// Dahiinn P11.S5 ID-0022 LOCKED R1

// Dahiinn P11.S5 - Selfie attendance: the paired phones, every punch (with its place and selfie), the rules of each property and each person's weekly day off.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('attendance_settings')) {
            Schema::create('attendance_settings', function (Blueprint $t) {
                $t->uuid('property_id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->boolean('enabled')->default(true);
                $t->unsignedSmallInteger('radius_m')->default(500);
                $t->unsignedSmallInteger('accuracy_m')->default(100);
                $t->unsignedTinyInteger('grace_min')->default(10);
                $t->unsignedSmallInteger('early_min')->default(60);
                $t->unsignedTinyInteger('weekly_off')->default(7);     // 1 Monday ... 7 Sunday
                $t->string('default_start', 5)->default('09:00');
                $t->string('default_end', 5)->default('17:00');
                $t->unsignedSmallInteger('keep_days')->default(90);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('attendance_staff_off')) {
            Schema::create('attendance_staff_off', function (Blueprint $t) {
                $t->string('staff_id', 64)->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->index();
                $t->unsignedTinyInteger('off_day');
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('attendance_devices')) {
            Schema::create('attendance_devices', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->index();
                $t->string('staff_id', 64)->index();
                $t->string('staff_name', 120)->default('');
                $t->string('issued_by', 64);
                $t->string('code_hash', 64)->nullable()->index();
                $t->timestamp('code_expires_at')->nullable();
                $t->string('token_hash', 64)->nullable()->unique();
                $t->string('label', 80)->default('');
                $t->timestamp('paired_at')->nullable();
                $t->timestamp('consented_at')->nullable();
                $t->timestamp('last_seen_at')->nullable();
                $t->timestamp('revoked_at')->nullable();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('attendance_punches')) {
            Schema::create('attendance_punches', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->index();
                $t->string('staff_id', 64)->index();
                $t->string('device_id', 64)->default('');
                $t->date('business_date')->index();
                $t->string('kind', 3);                          // in | out
                $t->string('result', 10)->default('ok');        // ok | rejected
                $t->string('reason', 160)->default('');
                $t->timestamp('punched_at');
                $t->string('local_time', 5)->default('');
                $t->decimal('lat', 10, 7)->nullable();
                $t->decimal('lng', 10, 7)->nullable();
                $t->unsignedInteger('accuracy_m')->nullable();
                $t->unsignedInteger('distance_m')->nullable();
                $t->boolean('mock')->default(false);
                $t->string('selfie_path', 200)->nullable();
                $t->string('selfie_hash', 40)->nullable()->index();
                $t->string('flags', 120)->default('');
                $t->string('slot', 120)->nullable()->unique();  // staff|date|kind for accepted punches: one check-in and one check-out a day
                $t->timestamps();
                $t->index(['property_id', 'business_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_punches');
        Schema::dropIfExists('attendance_devices');
        Schema::dropIfExists('attendance_staff_off');
        Schema::dropIfExists('attendance_settings');
    }
};
