<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('loan_daily_snapshots')) {
            return;
        }

        Schema::create('loan_daily_snapshots', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('loan_id');
            $table->unsignedInteger('company_id');
            $table->unsignedInteger('branch_id')->nullable();
            $table->unsignedInteger('borrower_id')->nullable();

            $table->date('snapshot_date');

            // DPD fields
            $table->unsignedInteger('days_past_due')->default(0);
            $table->date('past_due_date')->nullable();
            $table->string('provision_status', 50)->default('Performing');

            // Loan status
            $table->string('loan_status_name', 50)->nullable();
            $table->boolean('past_due')->default(false);

            // Balances (carried for point-in-time reporting)
            $table->decimal('outstanding_balance', 20, 4)->default(0);
            $table->decimal('outstanding_principal', 20, 4)->default(0);
            $table->decimal('principal_balance', 20, 4)->default(0);
            $table->decimal('accrued_interest', 20, 4)->default(0);
            $table->decimal('loan_arrears', 20, 4)->default(0);
            $table->decimal('past_due_principal', 20, 4)->default(0);
            $table->decimal('past_due_interest', 20, 4)->default(0);

            $table->timestamps();

            // Unique constraint prevents duplicate snapshots for the same loan+date
            $table->unique(['loan_id', 'company_id', 'snapshot_date'], 'unique_loan_snapshot_date');

            // Query indexes
            $table->index(['company_id', 'snapshot_date'], 'idx_company_date');
            $table->index(['loan_id', 'snapshot_date'],    'idx_loan_date');
            $table->index(['company_id', 'snapshot_date', 'provision_status'], 'idx_company_date_status');

            $table->foreign('loan_id')->references('id')->on('loans')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_daily_snapshots');
    }
};
