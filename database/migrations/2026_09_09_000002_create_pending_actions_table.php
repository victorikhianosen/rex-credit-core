<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Maker–Checker (dual control) — see docs/maker-checker-plan.md §5.
 *
 * A captured privileged action awaiting one or more approvals before it is
 * replayed. Nothing in the ledger / customer records changes until status
 * reaches "executed". Rows are append-only in spirit (soft-close, no hard
 * delete of decided rows).
 *
 * Shared banker2 DB between rexcore and rexmobileapp — hasTable() guarded.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pending_actions')) {
            Schema::create('pending_actions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();

                $table->string('action_key', 120);
                $table->string('title', 191);
                $table->text('summary')->nullable();

                $table->longText('payload');          // canonicalised captured intent (json)
                $table->char('payload_hash', 64);     // sha256 integrity lock
                $table->decimal('amount', 20, 4)->nullable();
                $table->string('currency', 3)->nullable();

                $table->string('status', 20)->default('pending'); // pending|approved|executing|executed|failed|rejected|expired|cancelled
                $table->unsignedTinyInteger('approvals_required')->default(1);

                $table->unsignedBigInteger('maker_id');           // users.id
                $table->string('maker_name', 191)->nullable();
                $table->timestamp('made_at')->nullable();
                $table->timestamp('ttl_expires_at')->nullable();

                $table->string('idempotency_key', 80)->unique();

                $table->timestamp('executed_at')->nullable();
                $table->longText('execution_result')->nullable(); // json
                $table->text('execution_error')->nullable();

                $table->nullableMorphs('subject');                // affected record (loan / savings / borrower / config row)
                $table->string('origin', 20)->default('web');     // web|job|console

                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'company_id']);
                $table->index(['action_key', 'status']);
                $table->index(['maker_id', 'status']);
                $table->index('ttl_expires_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_actions');
    }
};
