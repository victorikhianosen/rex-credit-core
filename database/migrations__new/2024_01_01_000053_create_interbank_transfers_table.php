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
        if (!Schema::hasTable('interbank_transfers')) {
            Schema::create('interbank_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('from_bank_account_id');
            $table->unsignedBigInteger('to_bank_account_id');
            $table->date('transfer_date');
            $table->decimal('transfer_amount', 10, 2);
            $table->string('description')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interbank_transfers');
    }
};
