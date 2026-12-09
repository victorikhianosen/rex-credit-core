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
        if (!Schema::hasTable('loan_penalty')) {
            Schema::create('loan_penalty', function (Blueprint $table) {
            $table->id();
            $table->integer('enabled');
            $table->string('penalty_type');
            $table->string('calculate_penalty_on');
            $table->string('waive_penalty_on');
            $table->decimal('penalty_interest_rate', 8, 2);
            $table->integer('grace_period');
            $table->decimal('recurring_penalty_interest_rate', 8, 2);
            $table->integer('recurring_period');
            $table->string('loan_schedule_description');
            $table->unsignedBigInteger('loan_product_id');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_penalty');
    }
};
