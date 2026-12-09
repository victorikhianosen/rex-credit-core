<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrower_locations')) {
            return;
        }

        Schema::create('borrower_locations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->index();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->enum('source', ['login', 'transfer', 'bill_payment'])->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('device_id')->nullable();
            $table->boolean('is_flagged')->default(false)->index();
            $table->string('reference')->nullable()->comment('transaction reference for non-login events');
            $table->timestamp('recorded_at')->useCurrent()->index();

            $table->foreign('borrower_id')->references('id')->on('borrowers')->cascadeOnDelete();
            $table->index(['borrower_id', 'recorded_at']);
            $table->index(['borrower_id', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_locations');
    }
};
