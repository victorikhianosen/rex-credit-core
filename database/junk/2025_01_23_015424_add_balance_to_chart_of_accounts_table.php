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
        if (Schema::hasTable('chart_of_accounts') && !Schema::hasColumn('chart_of_accounts', 'balance')) {
            Schema::table('chart_of_accounts', function (Blueprint $table) {
                $table->decimal('balance', 15, 2)->default(0)->after('name');
            });
        }

        if (!Schema::hasTable('loan_account_transactions')) {
            Schema::create('loan_account_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('loan_id');
                $table->enum('transaction_type', ['disbursement', 'repayment', 'fees', 'interest_accrual', 'penalty','others']);
                $table->decimal('amount', 15, 2);
                $table->date('transaction_date');
                $table->decimal('balance_after', 15, 2);
                $table->string('reference', 100);
                $table->unsignedBigInteger('gl_debit_coa_id');
                $table->unsignedBigInteger('gl_credit_coa_id');
                $table->timestamps();
            });
        }

        if (Schema::hasTable('loans') && !Schema::hasColumn('loans', 'loan_account_number')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->string('loan_account_number')->after('id');
            });
        }

        if (Schema::hasTable('savings_transactions')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                if (Schema::hasColumn('savings_transactions', 'coa_id')) {
                    $table->dropColumn('coa_id');
                }
                if (!Schema::hasColumn('savings_transactions', 'gl_debit_coa_id')) {
                    $table->unsignedBigInteger('gl_debit_coa_id')->after('status_id');
                }
                if (!Schema::hasColumn('savings_transactions', 'gl_credit_coa_id')) {
                    $table->unsignedBigInteger('gl_credit_coa_id')->after('gl_debit_coa_id');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('chart_of_accounts') && Schema::hasColumn('chart_of_accounts', 'balance')) {
            Schema::table('chart_of_accounts', function (Blueprint $table) {
                $table->dropColumn('balance');
            });
        }

        Schema::dropIfExists('loan_account_transactions');

        if (Schema::hasTable('loans') && Schema::hasColumn('loans', 'loan_account_number')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->dropColumn('loan_account_number');
            });
        }

        if (Schema::hasTable('savings_transactions')) {
            $dropColumns = array_filter([
                Schema::hasColumn('savings_transactions', 'gl_debit_coa_id') ? 'gl_debit_coa_id' : null,
                Schema::hasColumn('savings_transactions', 'gl_credit_coa_id') ? 'gl_credit_coa_id' : null,
            ]);

            Schema::table('savings_transactions', function (Blueprint $table) use ($dropColumns) {
                if (!empty($dropColumns)) {
                    $table->dropColumn($dropColumns);
                }
                if (!Schema::hasColumn('savings_transactions', 'coa_id')) {
                    $table->unsignedBigInteger('coa_id')->nullable();
                }
            });
        }
    }
};
