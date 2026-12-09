<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('messaging_pricing')) {
            return;
        }

        Schema::create('messaging_pricing', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->enum('channel', ['sms', 'whatsapp']);
            $table->decimal('price_per_unit', 10, 4)->default(0);
            $table->string('currency', 3)->default('NGN');
            $table->unsignedBigInteger('income_gl_id')->nullable()->comment('COA account credited when billing borrowers');
            $table->timestamps();

            $table->unique(['company_id', 'channel']);
            $table->index('company_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messaging_pricing');
    }
};
