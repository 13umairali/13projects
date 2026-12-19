<?php
// Dahiinn P10.S1 ID-0004 LOCKED R2

// Dahiinn P10.S1 - the Dahiinn Assistant: settings per hotel account, chats and messages.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_settings')) {
            Schema::create('agent_settings', function (Blueprint $t) {
                $t->uuid('hotel_account_id')->primary();
                $t->boolean('enabled')->default(true);
                $t->unsignedInteger('monthly_limit')->default(300);
                $t->string('agent_name', 40)->default('Dahiinn Assistant');
                $t->string('greeting', 300)->nullable();
                $t->string('tone', 12)->default('friendly');
                $t->uuid('updated_by')->nullable();
                $t->timestamp('created_at')->nullable();
                $t->timestamp('updated_at')->nullable();
            });
        }

        if (!Schema::hasTable('agent_conversations')) {
            Schema::create('agent_conversations', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('user_id')->index();
                $t->uuid('property_id')->nullable();
                $t->string('title', 120);
                $t->timestamp('created_at')->nullable();
                $t->timestamp('updated_at')->nullable();
                $t->index(['hotel_account_id', 'user_id', 'updated_at'], 'agent_conv_owner_idx');
            });
        }

        if (!Schema::hasTable('agent_messages')) {
            Schema::create('agent_messages', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->uuid('conversation_id')->index();
                $t->uuid('hotel_account_id');
                $t->uuid('user_id');
                $t->string('role', 12);                          // user | assistant
                $t->text('body');
                $t->string('source', 10)->default('user');       // user | ai | test | help
                $t->unsignedInteger('input_tokens')->default(0);
                $t->unsignedInteger('output_tokens')->default(0);
                $t->timestamp('created_at')->nullable();
                $t->index(['hotel_account_id', 'role', 'created_at'], 'agent_msg_usage_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_messages');
        Schema::dropIfExists('agent_conversations');
        Schema::dropIfExists('agent_settings');
    }
};
