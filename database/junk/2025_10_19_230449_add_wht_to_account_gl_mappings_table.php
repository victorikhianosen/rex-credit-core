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
        if (Schema::hasTable('account_gl_mappings')) {
            Schema::table('account_gl_mappings', function (Blueprint $table) {
                if (!Schema::hasColumn('account_gl_mappings', 'wht_gl')) {
                    $table->decimal('wht_gl')->nullable();
                }
                if (!Schema::hasColumn('account_gl_mappings', 'penalty_gl')) {
                    $table->decimal('penalty_gl')->nullable();
                }
            });
        }

        if (Schema::hasTable('savings_products')) {
            Schema::table('savings_products', function (Blueprint $table) {
                if (!Schema::hasColumn('savings_products', 'withholding_tax_rate')) {
                    $table->decimal('withholding_tax_rate')->nullable();
                }
                if (!Schema::hasColumn('savings_products', 'penalty_rate')) {
                    $table->decimal('penalty_rate')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('account_gl_mappings')) {
            $columns = array_filter([
                Schema::hasColumn('account_gl_mappings', 'wht_gl') ? 'wht_gl' : null,
                Schema::hasColumn('account_gl_mappings', 'penalty_gl') ? 'penalty_gl' : null,
            ]);

            if (!empty($columns)) {
                Schema::table('account_gl_mappings', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('savings_products')) {
            $columns = array_filter([
                Schema::hasColumn('savings_products', 'withholding_tax_rate') ? 'withholding_tax_rate' : null,
                Schema::hasColumn('savings_products', 'penalty_rate') ? 'penalty_rate' : null,
            ]);

            if (!empty($columns)) {
                Schema::table('savings_products', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
