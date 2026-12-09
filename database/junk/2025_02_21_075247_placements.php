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
        // Schema::create('placements', function (Blueprint $table) {
            // $table->id();
            // $table->decimal('amount', 15, 2);
            // $table->unsignedBigInteger('bank_gl');
            // $table->unsignedBigInteger('placement_gl');
            // $table->string('description');
            // $table->enum('status', ['pending', 'placed', 'matured', 'cancelled'])
            //     ->default('pending');
            // $table->date('placement_date')->nullable();
            // $table->date('maturity_date')->nullable();
            // $table->decimal('interest_rate', 5, 2)->nullable();
            // $table->string('placement_reference')->nullable();
            // $table->unsignedBigInteger('branch_id')->nullable();
            // $table->unsignedBigInteger('created_by')->nullable();
            // $table->timestamps();

            // $table->foreign('bank_gl')
            //     ->references('id')
            //     ->on('chart_of_accounts')
            //     ->onDelete('restrict');

            // $table->foreign('placement_gl')
            //     ->references('id')
            //     ->on('chart_of_accounts')
            //     ->onDelete('restrict');

            // $table->foreign('branch_id')
            //     ->references('id')
            //     ->on('branches')
            //     ->onDelete('restrict');

            // $table->foreign('created_by')
            //     ->references('id')
            //     ->on('users')
            //     ->onDelete('restrict');
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('placements');
    }
};
