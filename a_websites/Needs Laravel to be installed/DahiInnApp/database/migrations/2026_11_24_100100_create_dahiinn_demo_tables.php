<?php
// Dahiinn P8.S10 ID-0004 LOCKED R2

// Dahiinn P8.S10 - the Demo hotel: one row per visitor who has a private copy of the demo hotel.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('demo_sessions')) {
            Schema::create('demo_sessions', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->char('token_hash', 64)->unique();          // sha256 of the secret kept in the visitor's cookie
                $t->uuid('hotel_account_id')->unique();        // the private copy of the demo hotel
                $t->uuid('template_account_id');               // the demo hotel it was copied from
                $t->char('salt', 12);                          // hex used to give every row of the copy its own id
                $t->string('tag', 12);
                $t->string('ip', 45)->nullable();
                $t->timestamp('created_at')->nullable();
                $t->timestamp('last_seen_at')->nullable();
                $t->timestamp('first_edit_at')->nullable();    // the 24 hour clock starts here
                $t->timestamp('expires_at')->nullable();
                $t->unsignedInteger('restored_count')->default(0);
                $t->index('expires_at');
                $t->index('last_seen_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_sessions');
    }
};
