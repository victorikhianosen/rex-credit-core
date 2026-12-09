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
        Schema::table('ledger_reports', function (Blueprint $table) {
            $table->string('file_path')->nullable()->after('report_id');
        });
        Schema::table('ledger_reports', function (Blueprint $table) {
            $table->dropColumn('report_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('ledger_reports', function (Blueprint $table) {
            // Rename the 'file_path' field back to 'report_id'
            $table->renameColumn('file_path', 'report_id');
        });
    }
};
