<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
     public function up() {
        Schema::create('treasury_bills', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 15, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->integer('duration_months');
            $table->date('start_date');
            $table->date('maturity_date')->nullable();
            $table->text('description')->nullable();
            $table->boolean('recurring')->default(false);
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('treasury_bills');
    }
};
