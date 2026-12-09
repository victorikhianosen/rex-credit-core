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
        if (!Schema::hasTable('saving_fees')) {
            Schema::create('saving_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('fee_name');
            $table->decimal('fee_amount', 8, 2);
            $table->string('posting_frequency');
            $table->string('when_to_add');
            $table->integer('pro_rata_basis');
            $table->integer('if_zero_negative_balance');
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
        Schema::dropIfExists('saving_fees');
    }
};
