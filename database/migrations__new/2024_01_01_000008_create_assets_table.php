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
        if (!Schema::hasTable('assets')) {
            Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->nullable();
            $table->longText('gl_configuration')->nullable();
            $table->string('asset_type');
            $table->integer('is_purchased_or_opening_value');
            $table->date('date');
            $table->decimal('book_value', 15, 2);
            $table->decimal('original_value', 15, 2)->nullable();
            $table->string('depreciation_value_over_time')->nullable();
            $table->decimal('depreciate_rate', 8, 2)->nullable();
            $table->string('depreciation_frequency', 50)->nullable();
            $table->decimal('accumulated_depreciation', 15, 2)->nullable();
            $table->decimal('net_book_value', 15, 2)->nullable();
            $table->string('status', 50)->default('active');
            $table->integer('company_id')->nullable();
            $table->integer('branch_id')->nullable();
            $table->unsignedBigInteger('bank_account_id');
            $table->integer('asset_sold')->nullable();
            $table->date('sold_date')->nullable();
            $table->decimal('sold_value', 8, 2)->nullable();
            $table->unsignedBigInteger('destination_sold_bank_account_id')->nullable();
            $table->decimal('replacement_value', 8, 2)->nullable();
            $table->string('serial_number')->nullable();
            $table->string('bought_from')->nullable();
            $table->text('description_of_asset')->nullable();
            $table->string('invoice_or_receipt_photo')->nullable();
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
        Schema::dropIfExists('assets');
    }
};
