<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable()->index();
            $table->string('reference')->unique();
            $table->string('offer_id');
            $table->string('offer_name')->nullable();
            $table->integer('units');
            $table->decimal('amount', 18, 2)->nullable();
            $table->decimal('unit_share_price', 18, 2)->nullable();
            $table->string('chn')->nullable();
            $table->string('broker_id')->nullable();
            $table->string('broker_name')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('ngx_investor_id')->nullable();
            $table->string('ngx_subscription_id')->nullable();
            $table->string('ngx_transaction_reference')->nullable();
            $table->string('status')->default('pending'); // pending, success, failed
            $table->json('ngx_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_subscriptions');
    }
};
