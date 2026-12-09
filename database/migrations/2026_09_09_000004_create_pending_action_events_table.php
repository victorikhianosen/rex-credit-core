<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Maker–Checker (dual control) — see docs/maker-checker-plan.md §5.
 *
 * Append-only transition log for a pending_action (created, approved,
 * rejected, executed, failed, expired, cancelled). Complements the existing
 * AuditTrail middleware; never updated or deleted.
 *
 * Shared banker2 DB between rexcore and rexmobileapp — hasTable() guarded.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pending_action_events')) {
            Schema::create('pending_action_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pending_action_id');
                $table->string('event', 40);                 // created|approved|rejected|executed|failed|expired|cancelled|retry
                $table->unsignedBigInteger('actor_id')->nullable();  // users.id (null = system)
                $table->string('actor_name', 191)->nullable();
                $table->longText('context')->nullable();      // json
                $table->timestamp('created_at')->nullable();

                $table->index(['pending_action_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_action_events');
    }
};
