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
        if (!Schema::hasTable('borrowers')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            if (!Schema::hasColumn('borrowers', 'company_id')) {
                $table->unsignedBigInteger('company_id')->after('loan_officer_id');
            }
            if (!Schema::hasColumn('borrowers', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->after('company_id');
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('borrowers')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('borrowers', 'company_id') ? 'company_id' : null,
            Schema::hasColumn('borrowers', 'branch_id') ? 'branch_id' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
