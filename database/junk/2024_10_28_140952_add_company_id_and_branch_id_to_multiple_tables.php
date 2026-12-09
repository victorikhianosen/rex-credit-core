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
            'expenses',
            'bank_accounts',
            'borrowers_group',
            'borrowers_group_members',
            // 'calendars',
            'cash_sources',
            'chart_of_accounts',
            'cash_flow_types',
            'collateral_register',
            'collateral_types',
            'collections',
            // 'collectors',
            'custom_fields',
            // 'events',
            'guarantors',
            'incomes',
            'investors',
            'journals',
            'loan_officers',
            'loan_products',
            'loan_reminders',
            'loan_schedule',
            'loan_status',
            'loan_status_histories',
            'payrolls',
            'repayment_methods',
            'roles',
            'savings',
            'savings_products',
            'savings_statuses',
            'savings_transactions',
            'saving_transaction_types',
            'savings_transaction_types',
            'saving_fees',
            'schedules',
            'staffs',
            'taxes',
        ];

        foreach ($tables as $table) {
            // First, drop columns if they exist
            Schema::table($table, function (Blueprint $table) {
                if (Schema::hasColumn($table->getTable(), 'company_id')) {
                    $table->dropColumn('company_id');
                }
                if (Schema::hasColumn($table->getTable(), 'branch_id')) {
                    $table->dropColumn('branch_id');
                }
            });

            // Then, add the columns
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id'); // Adjust 'after' column as needed
                $table->unsignedBigInteger('branch_id')->nullable()->after('company_id'); // Adjust 'after' column as needed

                // Uncomment the following lines if you have corresponding tables for foreign keys
                // $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                // $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            });
        }
    }

    public function down()
    {
        $connection = Schema::getConnection();
        $connection->statement('SET FOREIGN_KEY_CHECKS=0');

        $tables = [
            'repayments',
            'loans',
            'borrowers',
            'expense',
            'bank_accounts',
            'borrowers_group',
            'borrowers_group_members',
            'calendars',
            'cash_sources',
            'chart_of_accounts',
            'cash_flow_types',
            'collateral_register',
            'collateral_types',
            'collections',
            'collectors',
            'custom_fields',
            'events',
            'guarantors',
            'incomes',
            'investors',
            'journals',
            'loan_officers',
            'loan_products',
            'loan_reminders',
            'loan_schedule',
            'loan_status',
            'loan_status_histories',
            'payrolls',
            'repayment_methods',
            'roles',
            'savings',
            'savings_product',
            'savings_statuses',
            'savings_transactions',
            'saving_transaction_types',
            'savings_transaction_types',
            'savings_fees',
            'schedules',
            'staffs',
            'taxes'
        ];

        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach (['company_id', 'branch_id'] as $column) {
                $constraint = "{$table}_{$column}_foreign";
                $hasConstraint = $connection->table('information_schema.table_constraints')
                    ->where('constraint_schema', $connection->getDatabaseName())
                    ->where('table_name', $table)
                    ->where('constraint_name', $constraint)
                    ->where('constraint_type', 'FOREIGN KEY')
                    ->exists();
                if ($hasConstraint) {
                    $connection->statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
                }
            }

            $dropColumns = array_filter([
                Schema::hasColumn($table, 'company_id') ? 'company_id' : null,
                Schema::hasColumn($table, 'branch_id') ? 'branch_id' : null,
            ]);

            if (empty($dropColumns)) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) use ($dropColumns) {
                $table->dropColumn($dropColumns);
            });
        }

        $connection->statement('SET FOREIGN_KEY_CHECKS=1');
    }



};
