<?php
// Dahiinn P11.S3 ID-0004 LOCKED R1

// Dahiinn P10.S3 - drafts the Assistant prepares and the person approves or rejects. A draft is only text until it is approved.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_drafts')) {
            Schema::create('agent_drafts', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable();
                $t->uuid('user_id');
                $t->uuid('conversation_id')->nullable();
                $t->string('register', 60);
                $t->string('summary', 300)->default('');
                $t->mediumText('payload');
                $t->string('status', 12)->default('pending');
                $t->uuid('decided_by')->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->uuid('result_record_id')->nullable();
                $t->string('result_note', 300)->nullable();
                $t->timestamps();
                $t->index(['hotel_account_id', 'user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_drafts');
    }
};
