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
        if (!Schema::hasTable('borrowers') || Schema::hasColumn('borrowers', 'otp_expires_at')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            $table->timestamp('otp_expires_at')->nullable()->after('otp');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('borrowers') || !Schema::hasColumn('borrowers', 'otp_expires_at')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn('otp_expires_at');
        });
    }
};
