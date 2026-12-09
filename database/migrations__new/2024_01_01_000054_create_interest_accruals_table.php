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
        if (!Schema::hasTable('interest_accruals')) {
            Schema::create('interest_accruals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('link_id');
            $table->string('link_type');
            $table->unsignedBigInteger('borrower_id');
            $table->date('start_date');
            $table->integer('no_of_days');
            $table->decimal('interest_per_annum', 10, 2);
            $table->decimal('interest_per_day', 10, 2);
            $table->decimal('daily_accrued_interest', 15, 2);
            $table->date('last_accrual_date');
            $table->enum('status', ['pending','processed','reversed'])->default('pending');
            $table->integer('company_id');
            $table->integer('branch_id');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interest_accruals');
    }
};
