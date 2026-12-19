<?php
// Dahiinn P10.S2 ID-0004 LOCKED R2

// Dahiinn P10.S2 - the Assistant keeps the small figures table that goes with an answer.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agent_messages') && !Schema::hasColumn('agent_messages', 'figures')) {
            Schema::table('agent_messages', function (Blueprint $t) {
                $t->mediumText('figures')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('agent_messages') && Schema::hasColumn('agent_messages', 'figures')) {
            Schema::table('agent_messages', function (Blueprint $t) {
                $t->dropColumn('figures');
            });
        }
    }
};
