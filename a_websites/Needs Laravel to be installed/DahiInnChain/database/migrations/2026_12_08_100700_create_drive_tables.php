<?php
// Dahiinn P11.S3 ID-0019 LOCKED R1

// Dahiinn P11.S3 - Drive-Through: one ticket per car (the order itself is an ordinary take-away order) and the lane settings of each property.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('drive_tickets')) {
            Schema::create('drive_tickets', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->index();
                $t->string('order_id', 64)->index();
                $t->date('business_date')->index();
                $t->unsignedInteger('seq');
                $t->string('ticket_no', 12);
                $t->unsignedTinyInteger('lane')->default(1);
                $t->string('car', 60)->default('');
                $t->string('plate', 20)->default('');
                $t->string('customer', 60)->default('');
                $t->string('status', 10)->default('active');     // active | handed | left
                $t->timestamp('ready_at')->nullable();
                $t->timestamp('handed_at')->nullable();
                $t->timestamp('left_at')->nullable();
                $t->string('created_by', 80)->default('');
                $t->timestamps();
                $t->unique(['property_id', 'business_date', 'seq']);
            });
        }
        if (!Schema::hasTable('drive_settings')) {
            Schema::create('drive_settings', function (Blueprint $t) {
                $t->uuid('property_id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->unsignedTinyInteger('lanes')->default(1);
                $t->unsignedSmallInteger('target_seconds')->default(300);
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_settings');
        Schema::dropIfExists('drive_tickets');
    }
};
