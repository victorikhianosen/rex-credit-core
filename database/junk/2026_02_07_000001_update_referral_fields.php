<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            if (Schema::hasColumn('borrowers', 'referrer_id')) {
                $table->dropIndex(['referrer_id']);
                $table->dropColumn('referrer_id');
            }
            if (Schema::hasColumn('borrowers', 'referral_code_used')) {
                $table->dropColumn('referral_code_used');
            }
        });

        Schema::table('referral_commissions', function (Blueprint $table) {
            if (!Schema::hasColumn('referral_commissions', 'referral_code_used')) {
                $table->string('referral_code_used', 50)->nullable()->after('referred_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('referral_commissions', function (Blueprint $table) {
            if (Schema::hasColumn('referral_commissions', 'referral_code_used')) {
                $table->dropColumn('referral_code_used');
            }
        });

        Schema::table('borrowers', function (Blueprint $table) {
            if (!Schema::hasColumn('borrowers', 'referrer_id')) {
                $table->unsignedBigInteger('referrer_id')->nullable()->after('referral_code');
                $table->index(['referrer_id']);
            }
            if (!Schema::hasColumn('borrowers', 'referral_code_used')) {
                $table->string('referral_code_used', 50)->nullable()->after('referrer_id');
            }
        });
    }
};
