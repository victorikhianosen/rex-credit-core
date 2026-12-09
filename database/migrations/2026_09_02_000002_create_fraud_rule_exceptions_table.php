<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fraud Review Screen plan (docs/fraud-review-screen-plan.md) §8 — the deterministic,
 * human-authored "don't re-flag this customer" mechanism. Deliberately NOT a
 * self-training model: every row here is created by a reviewer at the moment of
 * release, always has a `rule` (or explicit "all rules") scope, a reason, and an
 * expiry — see the plan doc §8.3 for why exceptions are never permanent by default.
 *
 * Shared physical database between rexmobileapp and rexcore — guard with hasTable()
 * so whichever app runs this migration second doesn't fail on an already-created
 * table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fraud_rule_exceptions')) {
            Schema::create('fraud_rule_exceptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('borrower_id');
                $table->string('rule', 60)->nullable(); // null = applies to every rule
                $table->string('mode', 20); // suppress | raise_threshold
                $table->json('threshold_override')->nullable(); // only for raise_threshold
                $table->unsignedBigInteger('risk_decision_id')->nullable(); // the case that prompted this
                $table->text('reason');
                $table->string('created_by_name', 191)->nullable();
                $table->string('created_by_email', 191)->nullable();
                $table->timestamp('expires_at'); // not nullable — see plan §8.3
                $table->timestamp('revoked_at')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['borrower_id', 'rule']);
                $table->index(['expires_at', 'revoked_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fraud_rule_exceptions');
    }
};
