<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
     public function up()
    {
        Schema::create('loan_fees_values', function (Blueprint $table) {
            $table->id();  // Auto-incrementing primary key
            $table->bigInteger('loan_id')->unsigned();  // Foreign key to the loans table
            $table->bigInteger('loan_fees_id')->unsigned();  // Foreign key to the loan_fees table
            $table->decimal('value', 15, 2);  // The value of the fee, with two decimal places
            
            // // Add foreign key constraints (optional, but recommended)
            // $table->foreign('loan_id')->references('id')->on('loans')->onDelete('cascade');
            // $table->foreign('loan_fees_id')->references('id')->on('loan_fees')->onDelete('cascade');
            
            $table->timestamps();  // created_at and updated_at
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('loan_fees_values');
    }
};
