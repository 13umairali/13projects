<?php
// Dahiinn P11.S3 ID-0006 LOCKED R1

// Dahiinn P11.S3 - phone receptionist: phone lines, call log, caller turns, messages and booking requests taken.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('phone_lines')) {
            Schema::create('phone_lines', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable();
                $t->string('number', 20)->unique();
                $t->string('label', 60)->default('');
                $t->boolean('enabled')->default(false);
                $t->string('handover_number', 20)->nullable();
                $t->string('greeting', 300)->nullable();
                $t->string('language', 10)->default('en-US');
                $t->unsignedInteger('monthly_call_limit')->default(200);
                $t->unsignedSmallInteger('retention_days')->default(30);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('phone_calls')) {
            Schema::create('phone_calls', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable();
                $t->uuid('line_id')->nullable();
                $t->string('call_sid', 64)->unique();
                $t->text('caller')->nullable();
                $t->boolean('is_test')->default(false);
                $t->string('status', 12)->default('active');
                $t->mediumText('state')->nullable();
                $t->unsignedSmallInteger('turns')->default(0);
                $t->string('summary', 300)->default('');
                $t->timestamp('started_at')->nullable();
                $t->timestamp('ended_at')->nullable();
                $t->timestamps();
                $t->index(['hotel_account_id', 'started_at']);
            });
        }
        if (!Schema::hasTable('phone_turns')) {
            Schema::create('phone_turns', function (Blueprint $t) {
                $t->id();
                $t->uuid('call_id')->index();
                $t->uuid('hotel_account_id');
                $t->string('role', 10);
                $t->text('body');
                $t->timestamp('created_at')->nullable();
            });
        }
        if (!Schema::hasTable('phone_messages')) {
            Schema::create('phone_messages', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable();
                $t->uuid('call_id')->nullable();
                $t->string('kind', 12)->default('message');
                $t->string('caller_name', 100)->default('');
                $t->text('callback')->nullable();
                $t->text('body');
                $t->text('details')->nullable();
                $t->string('status', 8)->default('new');
                $t->uuid('handled_by')->nullable();
                $t->timestamp('handled_at')->nullable();
                $t->timestamps();
                $t->index(['hotel_account_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        foreach (['phone_messages', 'phone_turns', 'phone_calls', 'phone_lines'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
