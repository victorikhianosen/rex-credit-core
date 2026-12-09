<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            // Maximum transfer amount that bypasses OTP on WhatsApp bot.
            // NULL = user has not configured it yet.
            $table->decimal('whatsapp_no_otp_limit', 19, 4)->nullable()->after('daily_withdrawal_limit');
        });
    }

    public function down(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            $table->dropColumn('whatsapp_no_otp_limit');
        });
    }
};
