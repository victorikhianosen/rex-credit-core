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
        if (!Schema::hasTable('plans')) {
            Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('plan_name');
            $table->decimal('plan_amount', 8, 2);
            $table->string('duration', 50)->nullable();
            $table->string('currency');
            $table->longText('features')->nullable();
            $table->integer('max_users')->default(1);
            $table->integer('max_loans')->default(1000);
            $table->integer('max_savings')->default(500);
            $table->unsignedBigInteger('company_id');
            $table->string('serial_no', 191);
            $table->string('trans_unique_ref', 191);
            $table->string('rrn', 191);
            $table->decimal('amount', 12, 2);
            $table->string('dispute_reason', 191);
            $table->text('description');
            $table->string('status', 191)->default('Pending');
            $table->json('data')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
