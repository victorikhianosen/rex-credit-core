<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mirror of rexmobileapp's migration of the same name — that repo owns this table
 * and writes to it; rexcore resolves items (Inward Suspense screen). Guarded by
 * hasTable, so it is a no-op wherever rexmobileapp already created it. Keep the
 * two in step.
 *
 * Inward NIP credits that settled but could not be credited to anyone — a transfer
 * to a POS invoice's reserved account with the wrong amount, or to a pool account
 * with no live reservation. The money is held on a suspense GL
 * (SystemParam inward_unmatched_suspense_gl); staff refund the sender or credit the
 * merchant from rexcore, with a second approver. See InwardSuspenseService.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inward_suspense_items')) {
            return;
        }

        Schema::create('inward_suspense_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();

            // The transfer. payment_reference is the inward credit's idempotency key.
            $table->string('payment_reference', 100)->unique();
            $table->string('session_id', 64)->nullable()->index();
            $table->string('reason', 30);
            $table->decimal('amount', 20, 2);
            $table->decimal('expected_amount', 20, 2)->nullable();
            $table->string('beneficiary_account', 30)->index();
            $table->string('narration', 255)->nullable();

            // The reservation it was meant for (all null for a free pool account).
            $table->unsignedBigInteger('reservation_id')->nullable();
            $table->string('invoice_id', 191)->nullable();
            $table->unsignedBigInteger('terminal_id')->nullable();
            $table->unsignedBigInteger('savings_id')->nullable();

            // Who sent it — what a refund goes back to.
            $table->string('originator_name', 191)->nullable();
            $table->string('originator_account', 30)->nullable();
            $table->string('originator_institution_code', 20)->nullable();
            $table->string('originator_bank', 191)->nullable();

            // The suspense posting: Dr settlement GL, Cr suspense GL.
            $table->unsignedBigInteger('settlement_gl_id')->nullable();
            $table->unsignedBigInteger('suspense_gl_id')->nullable();
            $table->string('batch_ref', 100)->nullable();
            $table->timestamp('posted_at')->nullable();

            // Resolution (rexcore): open -> pending_approval -> refunded | credited_to_merchant.
            $table->string('status', 30)->default('open')->index();
            $table->string('resolution_type', 30)->nullable();
            $table->string('resolution_reference', 100)->nullable();
            $table->text('resolution_note')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('resolution_batch_ref', 100)->nullable();

            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inward_suspense_items');
    }
};
