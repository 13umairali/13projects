<?php
// Dahiinn P1.S3 ID-0004 LOCKED R8

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-phase 1.3: screen texts in the database (editable, with a "needs human review" flag) and the person's own theme.
 * Every step checks first, so running it again is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('translations')) {
            Schema::create('translations', function (Blueprint $t) {
                $t->id();
                $t->string('locale', 10);
                $t->string('text_key', 150);
                $t->text('text_value');
                $t->boolean('needs_review')->default(true);   // machine-made starting text, a person should check it
                $t->timestamps();
                $t->unique(['locale', 'text_key']);
                $t->index('text_key');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'theme')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('theme', 10)->nullable();            // auto | light | dark; empty = the default of the hotel
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'theme')) {
            Schema::table('users', function (Blueprint $t) {
                $t->dropColumn('theme');
            });
        }
        Schema::dropIfExists('translations');
    }
};
