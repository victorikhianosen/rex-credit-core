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
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('asset_type');
            $table->enum('is_purchased_or_opening_value', ['purchase', 'opening']);
            $table->date('date');
            $table->decimal('value', 15, 2);
            $table->unsignedBigInteger('bank_account_id')->nullable();
            $table->boolean('asset_sold')->default(false);
            $table->date('sold_date')->nullable();
            $table->decimal('sold_value', 15, 2)->nullable();
            $table->unsignedBigInteger('destination_sold_bank_account_id')->nullable();
            $table->string('depreciation_value_over_time')->nullable();
            $table->decimal('replacement_value', 15, 2);
            $table->string('serial_number')->nullable();
            $table->string('bought_from')->nullable();
            $table->string('description_of_asset')->nullable();
            $table->string('invoice_or_receipt_photo')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('fixed_assets');
    }
};
