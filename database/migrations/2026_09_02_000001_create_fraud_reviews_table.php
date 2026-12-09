<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fraud Review Screen plan (docs/fraud-review-screen-plan.md) §2 — an actual audit
 * trail for the release/reverse admin actions. risk_decisions is deliberately
 * append-only (RiskDecision::UPDATED_AT = null) and has no reviewer/note field, so
 * this is a separate table rather than a mutation of that one.
 *
 * Shared physical database between rexmobileapp and rexcore (same banker2 DB, both
 * apps run their own copy of this migration) — guard with hasTable() so whichever
 * app runs it second doesn't fail on an already-created table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fraud_reviews')) {
            Schema::create('fraud_reviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('borrower_id');
                $table->unsignedBigInteger('risk_decision_id')->nullable();
                $table->string('action', 20); // release | reverse
                $table->string('reversed_transaction_reference', 100)->nullable();
                $table->string('reviewed_by_name', 191)->nullable();
                $table->string('reviewed_by_email', 191)->nullable();
                $table->text('note');
                $table->timestamp('created_at')->nullable();

                $table->index(['borrower_id', 'created_at']);
                $table->index('risk_decision_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fraud_reviews');
    }
};
