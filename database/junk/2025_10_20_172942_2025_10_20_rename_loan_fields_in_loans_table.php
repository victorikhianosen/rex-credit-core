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
        Schema::table('loans', function (Blueprint $table) {
            // Rename columns
            if (Schema::hasColumn('loans', 'source_principal_amount') && !Schema::hasColumn('loans', 'loan_account_balance')) {
                $table->renameColumn('source_principal_amount', 'loan_account_balance');
            }

            if (Schema::hasColumn('loans', 'balance_amount') && !Schema::hasColumn('loans', 'principal_balance')) {
                $table->renameColumn('balance_amount', 'principal_balance');
            }

            if (Schema::hasColumn('loans', 'principal_amount') && !Schema::hasColumn('loans', 'loan_amount')) {
                $table->renameColumn('principal_amount', 'loan_amount');
            }

            if (Schema::hasColumn('loans', 'amount_paid') && !Schema::hasColumn('loans', 'paid_principal')) {
                $table->renameColumn('amount_paid', 'paid_principal');
            }

            if (Schema::hasColumn('loans', 'interest_amount') && !Schema::hasColumn('loans', 'paid_interest')) {
                $table->renameColumn('interest_amount', 'paid_interest');
            }

            if (Schema::hasColumn('loans', 'total_due_amount') && !Schema::hasColumn('loans', 'total_outstanding_amount')) {
                $table->renameColumn('total_due_amount', 'total_outstanding_amount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            // Reverse renames
            if (Schema::hasColumn('loans', 'loan_account_balance') && !Schema::hasColumn('loans', 'source_principal_amount')) {
                $table->renameColumn('loan_account_balance', 'source_principal_amount');
            }

            if (Schema::hasColumn('loans', 'principal_balance') && !Schema::hasColumn('loans', 'balance_amount')) {
                $table->renameColumn('principal_balance', 'balance_amount');
            }

            if (Schema::hasColumn('loans', 'loan_amount') && !Schema::hasColumn('loans', 'principal_amount')) {
                $table->renameColumn('loan_amount', 'principal_amount');
            }

            if (Schema::hasColumn('loans', 'paid_principal') && !Schema::hasColumn('loans', 'amount_paid')) {
                $table->renameColumn('paid_principal', 'amount_paid');
            }

            if (Schema::hasColumn('loans', 'paid_interest') && !Schema::hasColumn('loans', 'interest_amount')) {
                $table->renameColumn('paid_interest', 'interest_amount');
            }

            if (Schema::hasColumn('loans', 'total_outstanding_amount') && !Schema::hasColumn('loans', 'total_due_amount')) {
                $table->renameColumn('total_outstanding_amount', 'total_due_amount');
            }
            if (Schema::hasColumn('loans', 'total_outstanding')) {
                $table->renameColumn('total_outstanding', 'loan_arrears');
            }
        });
    }
};
