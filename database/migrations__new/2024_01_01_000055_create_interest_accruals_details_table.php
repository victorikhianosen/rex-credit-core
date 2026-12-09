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
        if (!Schema::hasTable('interest_accruals_details')) {
            Schema::create('interest_accruals_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('link_id');
            $table->string('link_type');
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->decimal('balance', 15, 2);
            $table->decimal('daily_accrued_interest', 15, 2);
            $table->decimal('total_accrued_interest', 15, 2)->default(0.00);
            $table->decimal('interest_rate_per_annum', 8, 4);
            $table->integer('no_of_days')->default(1);
            $table->date('accrual_date');
            $table->string('month', 25);
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id');
            $table->enum('status', ['pending','posted'])->default('pending');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interest_accruals_details');
    }
};
