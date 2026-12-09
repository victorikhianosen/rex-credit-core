<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrower_beneficiaries', function (Blueprint $table) {
            if (!Schema::hasColumn('borrower_beneficiaries', 'recipient_code')) {
                $table->string('recipient_code', 100)->nullable()->after('bank_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrower_beneficiaries', function (Blueprint $table) {
            $table->dropColumn('recipient_code');
        });
    }
};
