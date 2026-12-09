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
            'loan_collaterals',
            'loan_collateral_statuses',
            'loan_files',
            'loan_investment_products',
            'permissions'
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
                $table->unsignedBigInteger('company_id')->nullable(); // Adjust 'after' column as needed
                $table->unsignedBigInteger('branch_id')->nullable()->after('company_id'); // Adjust 'after' column as needed

                // Uncomment the following lines if you have corresponding tables for foreign keys
                // $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                // $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            });
        }
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
