<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_disputes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('serial_no');
            $table->string('trans_unique_ref');
            $table->string('rrn');
            $table->decimal('amount', 12, 2);
            $table->string('dispute_reason');
            $table->text('description');
            $table->string('status')->default('Pending');
            $table->json('data')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'serial_no']);
            $table->unique('trans_unique_ref');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_disputes');
    }
};
