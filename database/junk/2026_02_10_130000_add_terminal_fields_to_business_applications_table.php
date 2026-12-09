<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            $table->json('terminal_ids')->nullable();
            $table->json('terminal_serial_nos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            $table->dropColumn(['terminal_ids', 'terminal_serial_nos']);
        });
    }
};
