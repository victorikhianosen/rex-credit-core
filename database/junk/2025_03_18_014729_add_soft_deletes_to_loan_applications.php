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
        $tables = [
            'users',
            'loans',
            'borrowers',
            'loan_applications',
            'assets',
            'branches',
            'companies',
            'chart_of_accounts',
            'roles',
            'roles_permissions',
            'events',
            'expenses',
            'expense_types',
            'guarantors',
            'incomes',
            'journals',
            'loan_files',
            'loan_schedule',
            'repayments',
            'savings',
            'savings_products',
            'loan_products',
            'savings_transactions',
            'loan_account_transactions',
            'staffs',
            'treasury_bills',
            'fixed_deposits',
            'guarantor_files',
            // Add any other tables here
        ];

      foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $blueprint) use ($tableName) {
                    if (Schema::hasColumn($tableName, 'deleted_at')) {
                        $blueprint->dropSoftDeletes();
                    }
                });
            }
        }
    }

    public function down()
    {
        $tables = [
            'users',
            'loans',
            'repayments',
            'loan_applications',
            'borrowers',
            'transactions',
            'schedules',
            'permissions',
            'roles',
            'roles_permissions',
            'users_roles',
            // Add any other tables here
        ];

        // foreach ($tables as $table) {
        //     if (Schema::hasTable($table)) { // Check if table exists
        //         Schema::table($table, function (Blueprint $table) use ($table) {
        //             if (Schema::hasColumn($table->getTable(), 'deleted_at')) {
        //                 $table->dropSoftDeletes(); // Removes deleted_at column if it exists
        //             }
        //         });
        //     }
        // }
    }
};
