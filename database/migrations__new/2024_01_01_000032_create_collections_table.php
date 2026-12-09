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
        if (!Schema::hasTable('collections')) {
            Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->date('due_date');
            $table->decimal('due_principal_amount', 10, 2);
            $table->decimal('due_interest_amount', 10, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->decimal('due_fees', 10, 2);
            $table->decimal('due_penalty_amount', 10, 2);
            $table->string('description');
            $table->integer('paid');
            $table->decimal('balance', 10, 2);
            $table->string('status');
            $table->decimal('processing_fee', 10, 2);
            $table->decimal('insurance_fee', 10, 2);
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collections');
    }
};
