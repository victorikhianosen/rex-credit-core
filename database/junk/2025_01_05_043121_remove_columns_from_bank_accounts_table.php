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
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn(['type', 'group', 'cash_flow_type', 'bring_forward']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->string('type')->nullable();
            $table->string('group')->nullable();
            $table->string('cash_flow_type')->nullable();
            $table->string('bring_forward')->nullable();
        });
    }
};
