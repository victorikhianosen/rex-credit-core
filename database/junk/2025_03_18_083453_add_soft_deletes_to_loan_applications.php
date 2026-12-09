<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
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
            if (Schema::hasTable($tableName)) { // Check if table exists
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (!Schema::hasColumn($tableName, 'deleted_at')) {
                        $table->softDeletes(); // Adds deleted_at column if it doesn't exist
                    }
                });
            }
        }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            //
        });
    }
};
