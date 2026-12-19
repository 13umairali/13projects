<?php
// Dahiinn P8.S13 ID-0004 LOCKED R1

// Dahiinn P8.S13 - keys for the Power BI / Excel connector. Only a one-way hash of each key is kept.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('powerbi_tokens')) {
            Schema::create('powerbi_tokens', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable();          // null = every property the creator may see
                $t->uuid('user_id');                          // whose permissions the key uses
                $t->string('label', 80);
                $t->char('token_hash', 64)->unique();
                $t->char('token_tail', 4);
                $t->text('tables');                           // comma separated table keys
                $t->timestamp('expires_at')->nullable();
                $t->timestamp('revoked_at')->nullable();
                $t->timestamp('last_used_at')->nullable();
                $t->unsignedBigInteger('use_count')->default(0);
                $t->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('powerbi_tokens');
    }
};
