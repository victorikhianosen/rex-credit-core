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
        if (!Schema::hasTable('loans')) {
            return;
        }

        Schema::table('loans', function (Blueprint $table) {
            // ---------------------------
            // Missing columns (from table 1)
            // ---------------------------
            if (!Schema::hasColumn('loans', 'disbursement_date')) {
                $table->date('disbursement_date')->nullable()->after('loan_amount');
            }

            if (!Schema::hasColumn('loans', 'interest_amount')) {
                $table->decimal('interest_amount', 10, 2)->nullable()->after('maturity_date');
            }

            if (!Schema::hasColumn('loans', 'daily_interest_amount')) {
                $table->decimal('daily_interest_amount', 15, 2)->nullable()->after('interest_amount');
            }

            if (!Schema::hasColumn('loans', 'due_principal')) {
                $table->decimal('due_principal', 15, 2)->nullable()->after('due_interest');
            }
        });

        // ---------------------------
        // Mismatches (make table 2 match table 1)
        // ---------------------------
        Schema::table('loans', function (Blueprint $table) {
            // paid_interest: decimal(15,2) nullable
            if (Schema::hasColumn('loans', 'paid_interest')) {
                $table->decimal('paid_interest', 15, 2)->nullable()->change();
            }

            // balloon_repayment_amount: decimal(10,2) nullable
            if (Schema::hasColumn('loans', 'balloon_repayment_amount')) {
                $table->decimal('balloon_repayment_amount', 10, 2)->nullable()->change();
            }

            // accrued_interest: nullable (table 1)
            if (Schema::hasColumn('loans', 'accrued_interest')) {
                $table->decimal('accrued_interest', 10, 2)->nullable()->change();
            }

            // past due related fields: nullable (table 1)
            if (Schema::hasColumn('loans', 'past_due_principal')) {
                $table->decimal('past_due_principal', 20, 2)->nullable()->change();
            }
            if (Schema::hasColumn('loans', 'past_due_interest')) {
                $table->decimal('past_due_interest', 20, 2)->nullable()->change();
            }
            if (Schema::hasColumn('loans', 'due_interest')) {
                $table->decimal('due_interest', 20, 2)->nullable()->change();
            }
            if (Schema::hasColumn('loans', 'total_outstanding_principal')) {
                $table->decimal('total_outstanding_principal', 20, 2)->nullable()->change();
            }
            if (Schema::hasColumn('loans', 'loan_arrears')) {
                $table->decimal('loan_arrears', 20, 2)->nullable()->change();
            }
            if (Schema::hasColumn('loans', 'last_payment_amount')) {
                $table->decimal('last_payment_amount', 20, 2)->nullable()->change();
            }

            // past_due_date: varchar(255) nullable (table 1)
            if (Schema::hasColumn('loans', 'past_due_date')) {
                $table->string('past_due_date', 255)->nullable()->change();
            }
        });

        // ---------------------------
        // Index alignment
        // ---------------------------
        Schema::table('loans', function (Blueprint $table) {
            if (Schema::hasColumn('loans', 'loan_account_number')) {
                try {
                    $table->index('loan_account_number');
                } catch (\Throwable $e) {
                    // Ignore when index already exists.
                }
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('loans')) {
            return;
        }

        // Reverting precisely can be risky if your current system depends on the new columns/types.
        // I'll do a reasonable rollback that undoes what we added/changed to match your request.

        Schema::table('loans', function (Blueprint $table) {
            // drop index (ignore if it didn't exist previously)
            try {
                $table->dropIndex(['loan_account_number']);
            } catch (\Throwable $e) {}

            // drop added columns
            if (Schema::hasColumn('loans', 'disbursement_date')) {
                $table->dropColumn('disbursement_date');
            }
            if (Schema::hasColumn('loans', 'interest_amount')) {
                $table->dropColumn('interest_amount');
            }
            if (Schema::hasColumn('loans', 'daily_interest_amount')) {
                $table->dropColumn('daily_interest_amount');
            }
            if (Schema::hasColumn('loans', 'due_principal')) {
                $table->dropColumn('due_principal');
            }

            // revert key type mismatches back to table 2 original (best-effort)
            if (Schema::hasColumn('loans', 'paid_interest')) {
                $table->decimal('paid_interest', 10, 2)->nullable()->change();
            }
            if (Schema::hasColumn('loans', 'balloon_repayment_amount')) {
                $table->decimal('balloon_repayment_amount', 20, 2)->default(0.00)->change();
            }
            if (Schema::hasColumn('loans', 'accrued_interest')) {
                $table->decimal('accrued_interest', 10, 2)->default(0.00)->change();
            }

            // revert not-null fields back to NOT NULL defaults (table 2 original)
            if (Schema::hasColumn('loans', 'past_due_principal')) {
                $table->decimal('past_due_principal', 20, 2)->default(0.00)->change();
            }
            if (Schema::hasColumn('loans', 'past_due_interest')) {
                $table->decimal('past_due_interest', 20, 2)->default(0.00)->change();
            }
            if (Schema::hasColumn('loans', 'due_interest')) {
                $table->decimal('due_interest', 20, 2)->default(0.00)->change();
            }
            if (Schema::hasColumn('loans', 'total_outstanding_principal')) {
                $table->decimal('total_outstanding_principal', 20, 2)->default(0.00)->change();
            }
            if (Schema::hasColumn('loans', 'loan_arrears')) {
                $table->decimal('loan_arrears', 20, 2)->default(0.00)->change();
            }
            if (Schema::hasColumn('loans', 'last_payment_amount')) {
                $table->decimal('last_payment_amount', 20, 2)->default(0.00)->change();
            }

            // revert past_due_date to date (table 2 original)
            if (Schema::hasColumn('loans', 'past_due_date')) {
                $table->date('past_due_date')->nullable()->change();
            }
        });
    }
};
