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
        if (!Schema::hasTable('schedules')) {
            Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->integer('installment')->nullable();
            $table->string('interest_repayment');
            $table->date('repayment_date');
            $table->decimal('amount_paid', 15, 2)->default(0.00);
            $table->string('due_amount');
            $table->string('principal_balance');
            $table->string('loan_amount', 50)->default(0.000000);
            $table->integer('paid_principal')->nullable();
            $table->integer('paid_interest')->nullable();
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
        Schema::dropIfExists('schedules');
    }
};
