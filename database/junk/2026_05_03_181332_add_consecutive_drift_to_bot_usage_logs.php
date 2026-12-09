<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bot_usage_logs', function (Blueprint $table) {
            // Tracks off-topic messages IN A ROW — resets to 0 whenever the user
            // completes a real banking action. Drives the escalation ladder.
            $table->unsignedInteger('consecutive_drift_count')->default(0)->after('drift_count');
        });
    }

    public function down(): void
    {
        Schema::table('bot_usage_logs', function (Blueprint $table) {
            $table->dropColumn('consecutive_drift_count');
        });
    }
};
