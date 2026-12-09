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
        Schema::table('savings', function (Blueprint $table) {
            $table->string('account_name')->nullable()->after('account_number');
            $table->string('bank_name')->nullable()->after('account_name');
        });
    }

    public function down()
    {
        Schema::table('savings', function (Blueprint $table) {
            $table->dropColumn('account_name');
        });
    }
};
