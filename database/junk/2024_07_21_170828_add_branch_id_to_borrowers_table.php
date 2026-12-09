<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBranchIdToBorrowersTable extends Migration
{
    public function up()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // $table->integer('branch_id')->nullable()->after('loan_officer_id');
        });
    }

    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // $table->dropColumn('branch_id');
        });
    }
}
