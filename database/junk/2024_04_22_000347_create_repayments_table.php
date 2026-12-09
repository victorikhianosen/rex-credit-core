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
        Schema::create('repayments', function (Blueprint $table) {
            $table->id();
            $table->date('collection_date');
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('loan_id');
            $table->string('collected_by');
            $table->string('repayment_method');
            $table->decimal('total_amount_paid', 10, 2);
            $table->string('receipt')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('bank_account_id');
            $table->integer('coa_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repayments');
    }
};
