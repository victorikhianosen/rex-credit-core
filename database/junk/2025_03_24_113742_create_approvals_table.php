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
        // Schema::create('approvals', function (Blueprint $table) {
        //     $table->id();
        //     $table->foreignId('loan_application_id')->constrained('loan_applications')->onDelete('cascade'); // Refers to users table
        //     $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Refers to users table
        //     $table->string('staff_name')->nullable();
        //     $table->text('remark')->nullable();
        //     $table->dateTime('datetime');
        //     $table->string('in_charge');
        //     $table->integer('tenor'); // Loan or project duration (in months/days)
        //     $table->decimal('amount', 15, 2);
        //     $table->enum('status', ['in_progress','update_required','pending', 'approved', 'rejected'])->default('pending');
        //     $table->timestamps();
        // });
    }

    public function down()
    {
        Schema::dropIfExists('approvals');
    }
};
