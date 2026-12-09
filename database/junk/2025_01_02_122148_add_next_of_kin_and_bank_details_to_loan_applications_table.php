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
            $table->string('next_of_kin_name')->after('net_pay')->nullable();
            $table->string('next_of_kin_phone')->after('next_of_kin_name')->nullable();
            $table->string('next_of_kin_relationship')->after('next_of_kin_phone')->nullable();
            $table->string('bank_name')->after('next_of_kin_relationship')->nullable();
            $table->string('account_number')->after('bank_name')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropColumn([
                'next_of_kin_name',
                'next_of_kin_phone',
                'next_of_kin_relationship',
                'bank_name',
                'account_number',
            ]);
        });
    }
};
