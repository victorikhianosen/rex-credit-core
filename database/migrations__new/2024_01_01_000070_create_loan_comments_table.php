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
        if (!Schema::hasTable('loan_comments')) {
            Schema::create('loan_comments', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('staff_id');
            $table->text('comments');
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('loan_id');
            $table->string('file')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_comments');
    }
};
