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
        // Schema::table('loan_applications', function (Blueprint $table) {
        //     $table->string('customer_details')->nullable()->after('first_repayment_date');
        //     $table->string('officer_name')->nullable()->after('account_officer_code');
        //     $table->unsignedBigInteger('borrower_id')->nullable()->after('status');
        //     $table->unsignedBigInteger('savings_id')->nullable()->after('borrower_id');
        //     $table->unsignedBigInteger('loan_id')->nullable()->after('savings_id');
        //     $table->string('credit_approval')->nullable()->after('loan_id');
        //     $table->string('audit_approval')->nullable()->after('credit_approval');
        //     $table->string('manager_approval')->nullable()->after('audit_approval');
        // });
    }

    public function down(): void
    {
        if (!Schema::hasTable('loan_applications')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('loan_applications', 'customer_details') ? 'customer_details' : null,
            Schema::hasColumn('loan_applications', 'officer_name') ? 'officer_name' : null,
            Schema::hasColumn('loan_applications', 'borrower_id') ? 'borrower_id' : null,
            Schema::hasColumn('loan_applications', 'savings_id') ? 'savings_id' : null,
            Schema::hasColumn('loan_applications', 'loan_id') ? 'loan_id' : null,
            Schema::hasColumn('loan_applications', 'credit_approval') ? 'credit_approval' : null,
            Schema::hasColumn('loan_applications', 'audit_approval') ? 'audit_approval' : null,
            Schema::hasColumn('loan_applications', 'manager_approval') ? 'manager_approval' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('loan_applications', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
