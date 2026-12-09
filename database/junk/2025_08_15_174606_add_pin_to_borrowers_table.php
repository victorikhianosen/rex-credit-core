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
        if (!Schema::hasTable('borrowers') || Schema::hasColumn('borrowers', 'pin')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            $table->string('pin')
                ->nullable()
                ->after('facial_verification_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('borrowers') || !Schema::hasColumn('borrowers', 'pin')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn('pin');
        });
    }
};
