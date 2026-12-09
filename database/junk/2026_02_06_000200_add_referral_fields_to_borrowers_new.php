<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->string('referral_code', 50)->nullable()->after('unique_number');
            $table->decimal('commission_balance', 14, 2)->default(0)->after('referral_code');

            $table->unique(['company_id', 'referral_code'], 'borrowers_company_referral_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropUnique('borrowers_company_referral_code_unique');
            $table->dropColumn(['referral_code', 'commission_balance']);
        });
    }
};
