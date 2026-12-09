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
        if (!Schema::hasTable('fixed_deposits')) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            if (!Schema::hasColumn('fixed_deposits', 'interest_payment_type')) {
                $table->string('interest_payment_type')->nullable()->after('maturity_date');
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
                $table->string('account_officer')->nullable()->after('total_interest_accrued');
            }
            if (!Schema::hasColumn('fixed_deposits', 'roll_over_option')) {
                $table->string('roll_over_option')->nullable()->after('account_officer');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('fixed_deposits')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('fixed_deposits', 'interest_payment_type') ? 'interest_payment_type' : null,
            Schema::hasColumn('fixed_deposits', 'total_interest_payable') ? 'total_interest_payable' : null,
            Schema::hasColumn('fixed_deposits', 'total_interest_payable_to_date') ? 'total_interest_payable_to_date' : null,
            Schema::hasColumn('fixed_deposits', 'total_interest_accrued') ? 'total_interest_accrued' : null,
            Schema::hasColumn('fixed_deposits', 'account_officer') ? 'account_officer' : null,
            Schema::hasColumn('fixed_deposits', 'roll_over_option') ? 'roll_over_option' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
