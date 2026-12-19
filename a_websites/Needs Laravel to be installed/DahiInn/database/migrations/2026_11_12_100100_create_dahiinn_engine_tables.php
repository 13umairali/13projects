<?php
// Dahiinn P1.S4 ID-0004 LOCKED R2

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-phase 1.4: the tables of the engines (records, approvals, notifications, templates, sensitive-access log, sync receipts).
 * Every block checks first, so running the migration twice is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('records')) {
            Schema::create('records', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable()->index();
                $t->string('register', 40);                       // which register (address_book, reminders, ...)
                $t->string('title', 190)->nullable();             // the main name shown in lists
                $t->json('data')->nullable();                     // plain fields (money inside as integer minor units)
                $t->longText('secure')->nullable();               // sensitive fields, encrypted as one block
                $t->text('search_text')->nullable();              // lower-case plain text used by the search box (never sensitive values)
                $this->audit($t);
                $t->index(['hotel_account_id', 'register']);
            });
        }

        if (!Schema::hasTable('approval_requests')) {
            Schema::create('approval_requests', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->uuid('property_id')->nullable()->index();
                $t->string('kind', 60);                           // e.g. record.delete
                $t->string('title', 190);
                $t->string('subject_type', 60)->nullable();
                $t->string('subject_id', 40)->nullable();
                $t->json('payload')->nullable();
                $t->string('status', 20)->default('pending');     // pending | approved | rejected
                $t->uuid('requested_by')->nullable()->index();
                $t->uuid('decided_by')->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->string('decision_note', 250)->nullable();
                $this->audit($t);
                $t->index(['hotel_account_id', 'status']);
            });
        }

        if (!Schema::hasTable('dahiinn_notifications')) {
            Schema::create('dahiinn_notifications', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('user_id')->index();
                $t->string('title', 190);
                $t->string('body', 500)->nullable();
                $t->string('url', 250)->nullable();
                $t->string('level', 12)->default('info');         // info | warn | action
                $t->timestamp('read_at')->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->index(['user_id', 'read_at']);
            });
        }

        if (!Schema::hasTable('doc_templates')) {
            Schema::create('doc_templates', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->string('tkey', 60);                           // e.g. welcome_letter
                $t->string('name', 120);
                $t->string('subject', 190)->nullable();
                $t->text('body');
                $this->audit($t);
                $t->unique(['hotel_account_id', 'tkey']);
            });
        }

        if (!Schema::hasTable('sensitive_access_logs')) {
            Schema::create('sensitive_access_logs', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('property_id')->nullable();
                $t->uuid('user_id')->nullable()->index();
                $t->string('register', 40);
                $t->string('record_id', 40)->nullable();
                $t->string('field', 60);
                $t->string('action', 20);                         // view | reveal | export | print
                $t->string('ip_address', 45)->nullable();
                $t->timestamp('created_at')->useCurrent();        // append-only
            });
        }

        if (!Schema::hasTable('sync_receipts')) {
            Schema::create('sync_receipts', function (Blueprint $t) {
                $t->char('id', 36)->primary();                    // the id the device gave the operation: a repeat is answered, not repeated
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('user_id')->nullable();
                $t->string('op', 40);
                $t->string('status', 12);
                $t->string('message', 250)->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        foreach (['sync_receipts', 'sensitive_access_logs', 'doc_templates', 'dahiinn_notifications', 'approval_requests', 'records'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function audit(Blueprint $t): void
    {
        $t->uuid('created_by')->nullable();
        $t->uuid('updated_by')->nullable();
        $t->timestamps();
        $t->softDeletes();
    }
};
