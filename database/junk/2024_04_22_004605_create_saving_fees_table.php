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
        Schema::create('saving_fees', function (Blueprint $table) {
            $table->id();
            $table->string('fee_name');
            $table->decimal('fee_amount');
            $table->string('posting_frequency');
            $table->string('when_to_add');
            $table->boolean('pro_rata_basis');
            $table->boolean('if_zero_negative_balance');
            $table->unsignedBigInteger('saving_product_id');
            $table->unsignedBigInteger('bank_account_id');
            $table->timestamps();

            // $table->foreign('saving_product_id')->references('id')->on('saving_products');
            // $table->foreign('bank_account_id')->references('id')->on('bank_accounts');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saving_fees');
    }
};
