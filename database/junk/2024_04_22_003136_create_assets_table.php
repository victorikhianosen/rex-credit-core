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
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_type');
            $table->boolean('is_purchased_or_opening_value');
            $table->date('date');
            $table->decimal('value');
            $table->unsignedBigInteger('bank_account_id');
            $table->boolean('asset_sold')->nullable();
            $table->date('sold_date')->nullable();
            $table->decimal('sold_value')->nullable();
            $table->unsignedBigInteger('destination_sold_bank_account_id')->nullable();
            $table->decimal('replacement_value')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('bought_from')->nullable();
            $table->text('description_of_asset')->nullable();
            $table->string('invoice_or_receipt_photo')->nullable();
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
