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
        if (!Schema::hasTable('savings_products')) {
            Schema::create('savings_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('product_name')->nullable();
            $table->decimal('developer_fee_percent', 5, 2)->default(0.00);
            $table->string('account_type')->nullable()->default('savings');
            $table->longText('configuration')->nullable();
            $table->integer('allow_duplicate_transactions')->nullable();
            $table->decimal('interest_rate_per_annum', 8, 2)->nullable();
            $table->decimal('withholding_tax_rate', 8, 2)->nullable();
            $table->decimal('penalty_rate', 8, 2)->nullable();
            $table->string('interest_method')->nullable();
            $table->string('interest_posting_frequency')->nullable();
            $table->string('when_should_interest_be_added')->nullable();
            $table->decimal('minimum_balance_for_interest_rate', 10, 2)->nullable();
            $table->integer('allow_savings_overdrawn')->nullable();
            $table->decimal('minimum_balance_for_withdrawal', 10, 2)->nullable();
            $table->string('branch_ids')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('status');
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
        Schema::dropIfExists('savings_products');
    }
};
