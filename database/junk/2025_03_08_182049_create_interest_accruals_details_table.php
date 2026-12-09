<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('interest_accruals_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('link_id'); // Link to account
            $table->string('link_type'); // Link to savings account
            $table->unsignedBigInteger('borrower_id')->nullable(); // Link to borrower
            $table->decimal('balance', 15, 2); // Balance at the time of accrual
            $table->decimal('daily_accrued_interest', 15, 2); // Interest accrued that day
            $table->decimal('total_accrued_interest', 15, 2)->default(0); // Total accrued so far
            $table->decimal('interest_rate_per_annum', 8, 4); // Annual interest rate
            $table->integer('no_of_days')->default(1); // Number of days accrued
            $table->date('accrual_date'); // The exact date of accrual
            $table->string('month', 25); // YYYY-MM format for monthly tracking
            $table->unsignedBigInteger('company_id'); // Multi-company support
            $table->unsignedBigInteger('branch_id'); // Branch tracking
            $table->enum('status', ['pending', 'posted'])->default('pending'); // Status tracking
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('savings_interest_accruals');
    }
};
