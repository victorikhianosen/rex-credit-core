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
            $table->dateTime('in_charge')->nullable()->after('rejection_reason');
            $table->dateTime('in_charge_time')->nullable()->after('in_charge');
        });
    }

    public function down()
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropColumn('in_charge_time');
        });
    }
};
