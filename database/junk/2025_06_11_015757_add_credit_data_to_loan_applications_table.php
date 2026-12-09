<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->json('bank_statement_summary')->nullable()->after('nin');
            $table->json('credit_history')->nullable()->after('bank_statement_summary');
            $table->boolean('bvn_verified')->nullable()->after('credit_history');
            $table->boolean('nin_verified')->nullable()->after('bvn_verified');
        });
    }

    public function down()
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropColumn([
                'bank_statement_summary',
                'credit_history',
                'bvn_verified',
                'nin_verified'
            ]);
        });
    }
};
