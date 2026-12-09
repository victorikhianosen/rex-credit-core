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
        if (
            !Schema::hasTable('journals') ||
            !Schema::hasColumn('journals', 'bank_account_id') ||
            Schema::hasColumn('journals', 'borrower_id')
        ) {
            return;
        }

        Schema::table('journals', function (Blueprint $table) {
            $table->renameColumn('bank_account_id', 'borrower_id');
        });
    }

    public function down()
    {
        if (
            !Schema::hasTable('journals') ||
            !Schema::hasColumn('journals', 'borrower_id') ||
            Schema::hasColumn('journals', 'bank_account_id')
        ) {
            return;
        }

        Schema::table('journals', function (Blueprint $table) {
            $table->renameColumn('borrower_id', 'bank_account_id');
        });
    }
};
