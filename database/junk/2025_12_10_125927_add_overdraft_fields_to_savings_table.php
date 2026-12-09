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
        if (!Schema::hasTable('savings')) {
            return;
        }

        Schema::table('savings', function (Blueprint $table) {
            if (!Schema::hasColumn('savings', 'overdraft_balance')) {
                $table->decimal('overdraft_balance', 15, 2)
                    ->nullable()
                    ->after('customer_id');
            }

            if (!Schema::hasColumn('savings', 'overdraft_fees')) {
                $table->decimal('overdraft_fees', 15, 2)
                    ->nullable()
                    ->after('overdraft_balance');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('savings')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('savings', 'overdraft_balance') ? 'overdraft_balance' : null,
            Schema::hasColumn('savings', 'overdraft_fees') ? 'overdraft_fees' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('savings', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
