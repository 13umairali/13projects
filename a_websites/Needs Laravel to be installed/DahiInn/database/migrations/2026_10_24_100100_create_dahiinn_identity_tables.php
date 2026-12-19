<?php
// Dahiinn P1.S2 ID-0004 LOCKED R1

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Sub-phase 1.2: identity tables.
 |  - users: password age, failed-login counter, temporary lock, last sign-in address
 |  - login_history: who signed in (or tried to), when, from which address and device (append-only)
 |  - permission_grants: per hotel account, per role or per user, per screen and action, with a property scope
 | Every step checks before it creates, so running it twice is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $t) {
                if (!Schema::hasColumn('users', 'password_changed_at')) {
                    $t->timestamp('password_changed_at')->nullable();
                }
                if (!Schema::hasColumn('users', 'failed_login_count')) {
                    $t->unsignedSmallInteger('failed_login_count')->default(0);
                }
                if (!Schema::hasColumn('users', 'locked_until')) {
                    $t->timestamp('locked_until')->nullable();
                }
                if (!Schema::hasColumn('users', 'last_login_ip')) {
                    $t->string('last_login_ip', 45)->nullable();
                }
            });
        }

        if (!Schema::hasTable('login_history')) {
            Schema::create('login_history', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->nullable()->index();
                $t->uuid('user_id')->nullable()->index();
                $t->string('user_code', 190)->nullable()->index();   // what was typed, even for unknown users
                $t->string('event', 30)->index();                    // success|failed|locked|blocked|logout|timeout|password_changed|password_reset
                $t->string('reason', 255)->nullable();
                $t->string('ip', 45)->nullable();
                $t->string('user_agent', 255)->nullable();
                $t->string('browser', 40)->nullable();
                $t->string('os', 40)->nullable();
                $t->string('device', 20)->nullable();                // desktop|mobile|tablet
                $t->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (!Schema::hasTable('permission_grants')) {
            Schema::create('permission_grants', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->uuid('hotel_account_id')->index();
                $t->string('subject_type', 10);                      // role | user
                $t->string('subject', 60);                           // role key, or user id
                $t->string('screen', 60);
                $t->string('action', 20);                            // view|add|edit|delete|approve|print|export|import
                $t->boolean('allowed')->default(true);
                $t->string('scope', 10)->default('all');             // this | selected | all
                $t->uuid('granted_by')->nullable();
                $t->timestamps();
                $t->unique(['hotel_account_id', 'subject_type', 'subject', 'screen', 'action'], 'uq_permission_grant');
                $t->foreign('hotel_account_id')->references('id')->on('hotel_accounts')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_grants');
        Schema::dropIfExists('login_history');
    }
};
