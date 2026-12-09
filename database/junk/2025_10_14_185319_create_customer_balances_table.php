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
        if (Schema::hasTable('customer_balance_snapshots')) {
            return;
        }

        Schema::create('customer_balance_snapshots', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('borrower_id')->constrained();
            $table->bigInteger('company_id')->nullable();
            $table->bigInteger('branch_id')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('customer_type')->nullable();

            $table->decimal('available_balance', 20, 2)->default(0);
            $table->decimal('ledger_balance', 20, 2)->default(0);
            $table->decimal('loan_balance', 20, 2)->default(0);
            $table->decimal('fixed_deposit_balance', 20, 2)->default(0);
            $table->decimal('total_balance', 20, 2)->default(0);

            $table->date('business_date');
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_balance_snapshots');
    }
};
