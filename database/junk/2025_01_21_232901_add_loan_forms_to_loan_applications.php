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
            $table->string('bank_code')->nullable()->after('bank_name');
            $table->string('settlement_file_path')->nullable();
        });
    }

    public function down()
    {
        Schema::table('loan_applications', function (Blueprint $table) {

            $table->dropColumn(['bank_code', 'settlement_file_path']);
        });
    }
};
