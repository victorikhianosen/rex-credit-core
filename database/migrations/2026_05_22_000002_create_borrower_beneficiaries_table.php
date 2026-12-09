<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrower_beneficiaries')) {
            return;
        }

        Schema::create('borrower_beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->enum('type', ['airtime', 'data', 'cable', 'electricity', 'transfer']);
            $table->string('nickname')->nullable();

            // Airtime / Data
            $table->string('phone_number')->nullable();
            $table->string('network_provider')->nullable(); // MTN, Airtel, Glo, 9mobile

            // Cable TV
            $table->string('smartcard_number')->nullable();
            $table->string('cable_provider')->nullable(); // DSTV, GOtv, Startimes

            // Electricity
            $table->string('meter_number')->nullable();
            $table->string('meter_type')->nullable(); // prepaid, postpaid
            $table->string('disco_code')->nullable(); // e.g. EKEDC, IKEDC

            // Bank Transfer
            $table->string('account_number')->nullable();
            $table->string('bank_code')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_name')->nullable(); // resolved name from name enquiry

            $table->timestamps();

            $table->foreign('borrower_id')->references('id')->on('borrowers')->onDelete('cascade');
            $table->index(['borrower_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_beneficiaries');
    }
};
