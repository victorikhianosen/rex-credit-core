<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGlReconciliationColumnsToAccountGlMappings extends Migration
{
    public function up()
    {
        // Schema::table('account_gl_mappings', function (Blueprint $table) {
        //     $table->unsignedBigInteger('suspense_gl')->nullable()->after('control_gl');
        //     $table->unsignedBigInteger('clearing_gl')->nullable()->after('suspense_gl');

        //     $table->foreign('suspense_gl')->references('id')->on('chart_of_accounts');
        //     $table->foreign('clearing_gl')->references('id')->on('chart_of_accounts');
        // });
    }

    public function down()
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->dropForeign(['suspense_gl']);
            $table->dropForeign(['clearing_gl']);
            $table->dropColumn(['suspense_gl', 'clearing_gl']);
        });
    }
}
