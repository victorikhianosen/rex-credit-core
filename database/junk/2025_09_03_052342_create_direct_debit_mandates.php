<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('direct_debit_mandates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained()->cascadeOnDelete();
            
            $table->string('email');
            $table->string('account_number');
            $table->string('bank_code');
            $table->string('reference')->unique(); // Paystack reference
            $table->string('status')->default('pending'); // pending | created | active | failed

            $table->json('payload')->nullable(); // store webhook/response payload
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('direct_debit_mandates');
    }
};
