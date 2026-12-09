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
        if (!Schema::hasTable('staff_restrictions')) {
            Schema::create('staff_restrictions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('staff_id');
            $table->string('restrict_day_of_week');
            $table->string('restrict_login_time');
            $table->integer('restrict_backdating');
            $table->integer('restrict_repayment_approval');
            $table->integer('restrict_savings_transactions_approval');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_restrictions');
    }
};
