<?php
// Dahiinn P8.S11 ID-0004 LOCKED R2

// Dahiinn P8.S11 - the Demo data page: one row for every time a hotel copied demo data into itself.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('demo_imports')) {
            Schema::create('demo_imports', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable();
                $t->uuid('user_id')->nullable();
                $t->string('packages', 120);              // for example "setup,customers"
                $t->text('summary')->nullable();          // what was added, as plain text
                $t->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_imports');
    }
};
