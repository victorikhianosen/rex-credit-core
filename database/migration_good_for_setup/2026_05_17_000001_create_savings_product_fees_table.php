<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_product_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('savings_product_id');
            $table->string('name');                          // e.g. "Processing Fee", "VAT"
            $table->enum('fee_type', ['flat', 'percentage'])->default('flat');
            $table->decimal('fee_value', 19, 4);             // ₦ amount or % value (e.g. 1.5 = 1.5%)
            $table->string('applies_to')->default('outward_transfer'); // extensible trigger key
            $table->decimal('min_transaction_amount', 19, 4)->nullable(); // only apply if transfer >= this
            $table->decimal('max_transaction_amount', 19, 4)->nullable(); // only apply if transfer <= this
            $table->unsignedBigInteger('income_gl_id')->nullable();  // FK → chart_of_accounts; null = use GL mapping fees_income_gl
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('savings_product_id')->references('id')->on('savings_products')->onDelete('cascade');
            $table->foreign('income_gl_id')->references('id')->on('chart_of_accounts')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_product_fees');
    }
};
