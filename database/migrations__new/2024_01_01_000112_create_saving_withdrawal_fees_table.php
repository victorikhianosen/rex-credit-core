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
        if (!Schema::hasTable('saving_withdrawal_fees')) {
            Schema::create('saving_withdrawal_fees', function (Blueprint $table) {
            $table->id();
            $table->string('fee_name');
            $table->string('fee_calculation');
            $table->decimal('fee_amount', 8, 2);
            $table->string('apply_to_withdrawal_types');
            $table->decimal('min_withdrawal_amount', 8, 2);
            $table->decimal('max_withdrawal_amount', 8, 2);
            $table->unsignedBigInteger('saving_product_id');
            $table->unsignedBigInteger('bank_account_id');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saving_withdrawal_fees');
    }
};
