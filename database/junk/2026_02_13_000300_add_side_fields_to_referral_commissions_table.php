<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referral_commissions', function (Blueprint $table) {
            if (!Schema::hasColumn('referral_commissions', 'referrer_amount')) {
                $table->decimal('referrer_amount', 14, 2)->nullable()->after('amount');
            }
            if (!Schema::hasColumn('referral_commissions', 'referred_amount')) {
                $table->decimal('referred_amount', 14, 2)->nullable()->after('referrer_amount');
            }
            if (!Schema::hasColumn('referral_commissions', 'referrer_status')) {
                $table->string('referrer_status', 20)->default('pending')->after('status');
            }
            if (!Schema::hasColumn('referral_commissions', 'referred_status')) {
                $table->string('referred_status', 20)->default('pending')->after('referrer_status');
            }
            if (!Schema::hasColumn('referral_commissions', 'referrer_cashed_out_at')) {
                $table->timestamp('referrer_cashed_out_at')->nullable()->after('referred_status');
            }
            if (!Schema::hasColumn('referral_commissions', 'referred_cashed_out_at')) {
                $table->timestamp('referred_cashed_out_at')->nullable()->after('referrer_cashed_out_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('referral_commissions', function (Blueprint $table) {
            $drop = [];
            foreach ([
                'referrer_amount',
                'referred_amount',
                'referrer_status',
                'referred_status',
                'referrer_cashed_out_at',
                'referred_cashed_out_at',
            ] as $column) {
                if (Schema::hasColumn('referral_commissions', $column)) {
                    $drop[] = $column;
                }
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};

