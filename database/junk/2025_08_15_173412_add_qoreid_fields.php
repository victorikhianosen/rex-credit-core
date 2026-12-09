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
        if (!Schema::hasTable('borrowers')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            if (!Schema::hasColumn('borrowers', 'facial_verification_id')) {
                $table->string('facial_verification_id', 100)->nullable()->after('otp_expires_at');
            }
            if (!Schema::hasColumn('borrowers', 'kyc_status')) {
                $table->string('kyc_status', 50)->default('pending')->after('facial_verification_id');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('borrowers')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('borrowers', 'facial_verification_id') ? 'facial_verification_id' : null,
            Schema::hasColumn('borrowers', 'kyc_status') ? 'kyc_status' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
