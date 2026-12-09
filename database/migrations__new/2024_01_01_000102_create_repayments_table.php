<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('repayments')) {
            Schema::create('repayments', function (Blueprint $table) {
            $table->id();
            $table->date('collection_date');
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('loan_id');
            $table->integer('installment')->nullable();
            $table->string('collected_by');
            $table->string('repayment_method');
            $table->decimal('total_amount_paid', 20, 2);
            $table->integer('paid_principal')->nullable();
            $table->integer('paid_interest')->nullable();
            $table->string('receipt')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('schedule_id')->nullable();
            $table->unsignedBigInteger('company_id')->default(1);
            $table->integer('branch_id')->nullable();
            $table->integer('coa_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repayments');
    }
};
