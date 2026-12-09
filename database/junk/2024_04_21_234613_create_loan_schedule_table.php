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
        Schema::create('loan_schedule', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('description');
            $table->decimal('principal');
            $table->decimal('interest');
            $table->decimal('fees');
            $table->decimal('penalty');
            $table->decimal('due');
            $table->decimal('paid');
            $table->decimal('total_due');
            $table->decimal('principal_due');
            $table->decimal('principal_balance');
            $table->decimal('pending_due');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_schedule');
    }
};
