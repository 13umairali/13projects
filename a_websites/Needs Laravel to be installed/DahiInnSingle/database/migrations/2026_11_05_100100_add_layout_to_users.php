<?php
// Dahiinn P1.S3 ID-0005 LOCKED R8

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-phase 1.3 (revision R3): the person's own choice of look, "tiles" (tile view) or "sidebar" (web view with a left menu).
 * The step checks first, so running it again is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'layout')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('layout', 10)->nullable();   // tiles | sidebar; empty = tiles
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'layout')) {
            Schema::table('users', function (Blueprint $t) {
                $t->dropColumn('layout');
            });
        }
    }
};
