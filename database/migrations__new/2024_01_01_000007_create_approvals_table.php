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
        if (!Schema::hasTable('approvals')) {
            Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_application_id');
            $table->unsignedBigInteger('user_id');
            $table->string('staff_name')->nullable();
            $table->text('remark')->nullable();
            $table->dateTime('datetime');
            $table->string('in_charge');
            $table->integer('tenor');
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['in_progress','update_required','pending','approved','rejected'])->default('pending');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approvals');
    }
};
