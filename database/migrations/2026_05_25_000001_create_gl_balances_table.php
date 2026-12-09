<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * gl_balances already exists (created by 2026_05_12_000002_create_gl_balances_table).
 * This migration:
 *  - renames total_debits → total_debit   (align with code convention)
 *  - renames total_credits → total_credit  (align with code convention)
 *  - adds status enum('open','closed')     (needed by CaptureGlDailyBalanceSnapshotJob)
 *  - adds updated_at timestamp             (needed for upsert tracking)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gl_balances')) {
            return;
        }

        Schema::create('gl_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('coa_id');
            $table->date('balance_date');
            $table->decimal('opening_balance', 19, 4)->default(0);
            $table->decimal('total_debit',     19, 4)->default(0);
            $table->decimal('total_credit',    19, 4)->default(0);
            $table->decimal('closing_balance', 19, 4)->default(0);
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['coa_id', 'company_id', 'balance_date'], 'uq_gl_balances_coa_co_date');
            $table->index(['company_id', 'balance_date'],            'idx_gl_balances_co_date');
            $table->index(['coa_id',     'balance_date'],            'idx_gl_balances_coa_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gl_balances');
    }
};
