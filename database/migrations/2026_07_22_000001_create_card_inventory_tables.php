<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('card_supply_batches')) {
            Schema::create('card_supply_batches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('batch_ref')->unique();
                $table->string('card_product_code')->nullable();
                $table->string('card_type')->default('PHYSICAL');
                $table->unsignedInteger('total_cards')->default(0);
                $table->unsignedInteger('available_cards')->default(0);
                $table->json('raw_response')->nullable();
                $table->unsignedBigInteger('fetched_by')->nullable();
                $table->timestamp('fetched_at')->nullable();
                $table->timestamps();

                $table->index('company_id');
            });
        }

        if (!Schema::hasTable('card_inventory')) {
            Schema::create('card_inventory', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('supply_batch_id')->nullable();
                $table->string('providus_card_id')->nullable()->unique();
                $table->string('masked_pan')->nullable();
                $table->text('pan_encrypted')->nullable();
                $table->string('card_product_code')->nullable();
                $table->string('card_type')->default('PHYSICAL');
                $table->date('expiry_date')->nullable();
                $table->string('status')->default('AVAILABLE'); // AVAILABLE | LINKED | DEFECTIVE
                $table->unsignedBigInteger('linked_to_request_id')->nullable();
                $table->timestamp('linked_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'status']);
                $table->index('supply_batch_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('card_inventory');
        Schema::dropIfExists('card_supply_batches');
    }
};
