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
        if (!Schema::hasTable('incomes')) {
            Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('income_type');
            $table->decimal('income_amount', 10, 2);
            $table->date('income_date');
            $table->unsignedBigInteger('loan_id')->nullable();
            $table->bigInteger('coa_id')->nullable();
            $table->integer('is_recurring');
            $table->string('recurring_period')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('bank_account_id');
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
        Schema::dropIfExists('incomes');
    }
};
