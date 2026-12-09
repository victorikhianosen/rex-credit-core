<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrower_messaging_usage')) {
            return;
        }

        Schema::create('borrower_messaging_usage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('savings_id')->nullable()->comment('Populated at billing time');
            $table->enum('channel', ['sms', 'whatsapp']);
            $table->string('period', 7)->comment('YYYY-MM');
            $table->unsignedInteger('unit_count')->default(0);
            $table->decimal('unit_price', 10, 4)->default(0);
            $table->decimal('total_amount', 10, 4)->default(0);
            $table->boolean('billed')->default(false)->index();
            $table->timestamp('billed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'borrower_id', 'channel', 'period'], 'usage_unique');
            $table->index(['company_id', 'period', 'billed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_messaging_usage');
    }
};
