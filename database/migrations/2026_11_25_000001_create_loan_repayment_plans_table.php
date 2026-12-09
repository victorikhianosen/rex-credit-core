<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The audit trail for BaaS-first repayment collection: one row per EOD schedule attempt,
 * recording what ProcessLoanRepaymentJob planned to collect (Phase 1), whether BaaS actually
 * took the money (Phase 2), and whether it was safely booked to the GL afterward (Phase 3).
 * A row stuck at 'collected'/'baas_unknown'/'booking_blocked' means BaaS has real money that
 * is not yet reflected in the books — exactly the state a reconciler must never lose track of.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_repayment_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('savings_id');
            $table->date('business_date');
            $table->string('reference')->unique();
            $table->string('case'); // no_money | partial_interest | interest_covered | full_payment
            $table->json('amounts'); // interest/principal/hold split computed in Phase 1
            $table->json('concurrency_snapshot'); // fields re-checked before Phase 3 books
            $table->string('status')->default('planned');
            // planned | collected | baas_failed | baas_unknown | booked | booking_blocked
            $table->unsignedBigInteger('baas_transaction_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'business_date']);
            $table->index(['loan_id']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_repayment_plans');
    }
};
