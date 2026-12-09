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
        if (!Schema::hasTable('repayment_cycles')) {
            Schema::create('repayment_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('repayment_type');
            $table->integer('no_of_days');
            $table->date('manual_date');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repayment_cycles');
    }
};
