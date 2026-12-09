<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('fixed_deposits')) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            // Missing fields
            if (!Schema::hasColumn('fixed_deposits', 'fd_account_no')) {
                $table->string('fd_account_no', 191)->nullable()->after('amount');
            }

            if (!Schema::hasColumn('fixed_deposits', 'savings_product_id')) {
                $table->string('savings_product_id', 255)->nullable();
            }
            if (!Schema::hasColumn('fixed_deposits', 'account_type')) {
                $table->string('account_type', 255)->nullable()->default('fixed_deposit');
            }
            if (!Schema::hasColumn('fixed_deposits', 'configuration')) {
                $table->json('configuration')->nullable();
            }

            if (!Schema::hasColumn('fixed_deposits', 'terminated_at')) {
                $table->timestamp('terminated_at')->nullable()->after('maturity_date');
            }
            if (!Schema::hasColumn('fixed_deposits', 'penalty_amount')) {
                $table->decimal('penalty_amount', 15, 2)->nullable()->after('terminated_at');
            }

            if (!Schema::hasColumn('fixed_deposits', 'interest_payment_type')) {
                $table->string('interest_payment_type', 191)->nullable()->after('penalty_amount');
            }
            if (!Schema::hasColumn('fixed_deposits', 'total_interest_payable')) {
                $table->decimal('total_interest_payable', 20, 2)->nullable()->after('interest_payment_type');
            }
            if (!Schema::hasColumn('fixed_deposits', 'total_interest_payable_to_date')) {
                $table->decimal('total_interest_payable_to_date', 20, 2)->nullable()->after('total_interest_payable');
            }
            if (!Schema::hasColumn('fixed_deposits', 'total_interest_accrued')) {
                $table->decimal('total_interest_accrued', 20, 2)->nullable()->after('total_interest_payable_to_date');
            }

            if (!Schema::hasColumn('fixed_deposits', 'account_officer')) {
                $table->string('account_officer', 191)->nullable()->after('total_interest_accrued');
            }
            if (!Schema::hasColumn('fixed_deposits', 'roll_over_option')) {
                $table->string('roll_over_option', 191)->nullable()->after('account_officer');
            }
            if (!Schema::hasColumn('fixed_deposits', 'depreciation_value_over_time')) {
                $table->text('depreciation_value_over_time')->nullable()->after('roll_over_option');
            }

            if (!Schema::hasColumn('fixed_deposits', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('fixed_deposits', 'withholding_tax_rate')) {
                $table->decimal('withholding_tax_rate', 8, 2)->nullable()->after('paid_at');
            }
            if (!Schema::hasColumn('fixed_deposits', 'penalty_rate')) {
                $table->decimal('penalty_rate', 8, 2)->nullable()->after('withholding_tax_rate');
            }

            // Schema alignment
            if (!Schema::hasColumn('fixed_deposits', 'duration_days')) {
                $table->integer('duration_days')->nullable();
            }
        });

        // Make user_id nullable
        if (Schema::hasColumn('fixed_deposits', 'user_id')) {
            Schema::table('fixed_deposits', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        }

        // Expand status enum to match table 1
        if (Schema::hasColumn('fixed_deposits', 'status')) {
            DB::statement("
                ALTER TABLE fixed_deposits 
                MODIFY status ENUM(
                    'pending',
                    'active',
                    'terminated',
                    'matured',
                    'closed'
                ) NOT NULL DEFAULT 'active'
            ");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('fixed_deposits')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('fixed_deposits', 'fd_account_no') ? 'fd_account_no' : null,
            Schema::hasColumn('fixed_deposits', 'savings_product_id') ? 'savings_product_id' : null,
            Schema::hasColumn('fixed_deposits', 'account_type') ? 'account_type' : null,
            Schema::hasColumn('fixed_deposits', 'configuration') ? 'configuration' : null,
            Schema::hasColumn('fixed_deposits', 'terminated_at') ? 'terminated_at' : null,
            Schema::hasColumn('fixed_deposits', 'penalty_amount') ? 'penalty_amount' : null,
            Schema::hasColumn('fixed_deposits', 'interest_payment_type') ? 'interest_payment_type' : null,
            Schema::hasColumn('fixed_deposits', 'total_interest_payable') ? 'total_interest_payable' : null,
            Schema::hasColumn('fixed_deposits', 'total_interest_payable_to_date') ? 'total_interest_payable_to_date' : null,
            Schema::hasColumn('fixed_deposits', 'total_interest_accrued') ? 'total_interest_accrued' : null,
            Schema::hasColumn('fixed_deposits', 'account_officer') ? 'account_officer' : null,
            Schema::hasColumn('fixed_deposits', 'roll_over_option') ? 'roll_over_option' : null,
            Schema::hasColumn('fixed_deposits', 'depreciation_value_over_time') ? 'depreciation_value_over_time' : null,
            Schema::hasColumn('fixed_deposits', 'paid_at') ? 'paid_at' : null,
            Schema::hasColumn('fixed_deposits', 'withholding_tax_rate') ? 'withholding_tax_rate' : null,
            Schema::hasColumn('fixed_deposits', 'penalty_rate') ? 'penalty_rate' : null,
            Schema::hasColumn('fixed_deposits', 'duration_days') ? 'duration_days' : null,
        ]);

        if (!empty($columns)) {
            Schema::table('fixed_deposits', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            // Revert user_id to NOT NULL where column exists.
            if (Schema::hasColumn('fixed_deposits', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
            }
        });

        // Revert status enum to original table 2 definition
        if (Schema::hasColumn('fixed_deposits', 'status')) {
            DB::statement("
                ALTER TABLE fixed_deposits 
                MODIFY status ENUM(
                    'active',
                    'closed',
                    'matured'
                ) NOT NULL DEFAULT 'active'
            ");
        }
    }

};
