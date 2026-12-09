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
        if (!Schema::hasTable('fixed_deposits')) {
            Schema::create('fixed_deposits', function (Blueprint $table) {
            $table->id();
            $table->enum('owner', ['bank','customer']);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('fd_account_no', 191)->nullable();
            $table->decimal('interest_rate', 5, 2);
            $table->integer('duration_days');
            $table->date('start_date');
            $table->text('deposit_description')->nullable();
            $table->string('savings_product_id')->nullable();
            $table->string('account_type')->nullable()->default('fixed_deposit');
            $table->longText('configuration')->nullable();
            $table->date('maturity_date')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->decimal('penalty_amount', 15, 2)->nullable();
            $table->string('interest_payment_type', 191)->nullable();
            $table->decimal('total_interest_payable', 20, 2)->nullable();
            $table->decimal('total_interest_payable_to_date', 20, 2)->nullable();
            $table->decimal('total_interest_accrued', 20, 2)->nullable();
            $table->string('account_officer', 191)->nullable();
            $table->string('roll_over_option', 191)->nullable();
            $table->text('depreciation_value_over_time')->nullable();
            $table->enum('status', ['pending','active','terminated','matured','awaiting_approval','paid'])->default('active');
            $table->timestamp('paid_at')->nullable();
            $table->decimal('withholding_tax_rate', 8, 2)->nullable();
            $table->decimal('penalty_rate', 8, 2)->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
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
        Schema::dropIfExists('fixed_deposits');
    }
};
