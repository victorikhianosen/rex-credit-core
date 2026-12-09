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
        if (!Schema::hasTable('loan_schedule')) {
            Schema::create('loan_schedule', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->date('date');
            $table->string('description');
            $table->decimal('principal', 8, 2);
            $table->decimal('interest', 8, 2);
            $table->decimal('fees', 8, 2);
            $table->decimal('penalty', 8, 2);
            $table->decimal('due', 8, 2);
            $table->decimal('paid', 8, 2);
            $table->decimal('total_due', 8, 2);
            $table->decimal('principal_due', 8, 2);
            $table->decimal('principal_balance', 8, 2);
            $table->decimal('pending_due', 8, 2);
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
        Schema::dropIfExists('loan_schedule');
    }
};
