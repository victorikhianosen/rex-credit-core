<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 (plan) precomputes everything Phase 3 (book) needs to write — the repayment rows,
 * savings ledger events, loan/schedule bulk-update rows — so Phase 3 never has to re-derive
 * money math from scratch; it only re-validates the concurrency snapshot and replays this.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_repayment_plans', function (Blueprint $table) {
            $table->json('payload')->nullable()->after('concurrency_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('loan_repayment_plans', function (Blueprint $table) {
            $table->dropColumn('payload');
        });
    }
};
