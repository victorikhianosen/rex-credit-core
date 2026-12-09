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
        Schema::create('staff_restrictions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('staff_id');
            $table->string('restrict_day_of_week');
            $table->time('restrict_login_time');
            $table->boolean('restrict_backdating');
            $table->boolean('restrict_repayment_approval');
            $table->boolean('restrict_savings_transactions_approval');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_restrictions');
    }
};
