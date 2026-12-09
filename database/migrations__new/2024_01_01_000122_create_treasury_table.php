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
        if (!Schema::hasTable('treasury')) {
            Schema::create('treasury', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('currency', 10);
            $table->decimal('rates_to_dollar', 15, 6)->default(0.000000);
            $table->enum('fee_type', ['percentage','fixed']);
            $table->decimal('fees_value', 15, 6)->default(0.000000);
            $table->decimal('fees_capped_at', 20, 6)->nullable();
            $table->decimal('balance', 20, 6)->default(0.000000);
            $table->decimal('low_threshold_limit', 20, 6)->default(0.000000);
            $table->longText('configuration')->nullable();
            $table->enum('status', ['active','inactive'])->default('active');
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->string('owner');
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->json('gl_configuration')->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->integer('duration_months');
            $table->date('start_date');
            $table->date('maturity_date')->nullable();
            $table->text('description')->nullable();
            $table->integer('recurring')->default(0);
            $table->string('status')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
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
        Schema::dropIfExists('treasury');
    }
};
