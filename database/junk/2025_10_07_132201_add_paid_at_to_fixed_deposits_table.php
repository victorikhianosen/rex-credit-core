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
            if (!Schema::hasColumn('fixed_deposits', 'penalty_amount')) {
                $table->string('penalty_amount')->nullable()->after('maturity_date');
            }
            if (!Schema::hasColumn('fixed_deposits', 'terminated_at')) {
                $table->timestamp('terminated_at')->nullable()->after('maturity_date');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('fixed_deposits')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('fixed_deposits', 'penalty_amount') ? 'penalty_amount' : null,
            Schema::hasColumn('fixed_deposits', 'terminated_at') ? 'terminated_at' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
