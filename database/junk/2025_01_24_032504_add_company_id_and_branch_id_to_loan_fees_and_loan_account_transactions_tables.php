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
        if (Schema::hasTable('loan_account_transactions')) {
            Schema::table('loan_account_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('loan_account_transactions', 'company_id')) {
                    $table->unsignedBigInteger('company_id')->nullable()->after('id');
                }
                if (!Schema::hasColumn('loan_account_transactions', 'branch_id')) {
                    $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('loan_fees')) {
            $this->dropColumnsIfExists('loan_fees', ['company_id', 'branch_id']);
        }

        if (Schema::hasTable('loan_account_transactions')) {
            $this->dropColumnsIfExists('loan_account_transactions', ['company_id', 'branch_id']);
        }
    }

    private function dropColumnsIfExists(string $tableName, array $columns): void
    {
        $dropColumns = array_values(array_filter($columns, fn ($column) => Schema::hasColumn($tableName, $column)));

        if (empty($dropColumns)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($dropColumns) {
            $table->dropColumn($dropColumns);
        });
    }
};
