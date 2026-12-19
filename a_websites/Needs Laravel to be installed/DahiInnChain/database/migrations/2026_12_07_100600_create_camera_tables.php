<?php
// Dahiinn P11.S3 ID-0015 LOCKED R1

// Dahiinn P11.S3 - CCTV cameras: the camera list (addresses kept encrypted) and the events cameras report.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cameras')) {
            Schema::create('cameras', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->index();
                $t->string('name', 80);
                $t->string('location', 80)->default('');
                $t->string('kind', 10)->default('link');          // link | frame | image
                $t->text('url')->nullable();                       // encrypted: may hold a user name and password
                $t->unsignedSmallInteger('refresh_seconds')->default(5);
                $t->boolean('enabled')->default(true);
                $t->string('token_hash', 64)->nullable();          // sha256 of the event token; the token itself is never kept
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('camera_events')) {
            Schema::create('camera_events', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->index();
                $t->uuid('camera_id')->index();
                $t->string('kind', 10)->default('motion');         // motion | line | face | plate | tamper | other
                $t->string('note', 200)->default('');
                $t->text('snapshot_url')->nullable();              // encrypted
                $t->uuid('incident_id')->nullable();
                $t->timestamp('created_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('camera_events');
        Schema::dropIfExists('cameras');
    }
};
