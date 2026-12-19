<?php
// Dahiinn P11.S3 ID-0005 LOCKED R1

// Dahiinn P10.S4 - documents the Assistant writes for the person (letters, notices, reports, contracts, guest replies). Text only; nothing is sent.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_documents')) {
            Schema::create('agent_documents', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable();
                $t->uuid('user_id');
                $t->uuid('conversation_id')->nullable();
                $t->string('kind', 20);
                $t->string('title', 200);
                $t->mediumText('body');
                $t->timestamps();
                $t->index(['hotel_account_id', 'user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_documents');
    }
};
