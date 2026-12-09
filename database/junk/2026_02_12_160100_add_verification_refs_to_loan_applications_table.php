<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('bvn_verification_id')->nullable()->after('bvn');
            $table->unsignedBigInteger('nin_verification_id')->nullable()->after('nin');

            $table->foreign('bvn_verification_id', 'loan_applications_bvn_verification_fk')
                ->references('id')->on('identity_verifications')
                ->nullOnDelete();
            $table->foreign('nin_verification_id', 'loan_applications_nin_verification_fk')
                ->references('id')->on('identity_verifications')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropForeign('loan_applications_bvn_verification_fk');
            $table->dropForeign('loan_applications_nin_verification_fk');
            $table->dropColumn(['bvn_verification_id', 'nin_verification_id']);
        });
    }
};
