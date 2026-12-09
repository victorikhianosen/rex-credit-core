<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Purely additive: lets a fee be assigned directly to a borrower instead
     * of only a savings product. Existing product-scoped rows are untouched —
     * savings_product_id keeps the same values, just becomes nullable so a
     * borrower-only row can omit it.
     *
     * The FK drop/re-add is guarded by an actual information_schema lookup
     * rather than assumed by Laravel's naming convention — the live table
     * may not have been created by the migration_good_for_setup file that
     * defines it, so the constraint may not exist under that name (or at all).
     */
    public function up(): void
    {
        $fkName = $this->existingSavingsProductForeignKey();

        if ($fkName) {
            Schema::table('savings_product_fees', function (Blueprint $table) use ($fkName) {
                $table->dropForeign($fkName);
            });
        }

        Schema::table('savings_product_fees', function (Blueprint $table) {
            $table->unsignedBigInteger('savings_product_id')->nullable()->change();

            if (!Schema::hasColumn('savings_product_fees', 'assignable_type')) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id')->index();
                $table->string('assignable_type')->nullable()->after('savings_product_id'); // 'borrower' | 'savings_product'
                $table->unsignedBigInteger('assignable_id')->nullable()->after('assignable_type');
                $table->index(['assignable_type', 'assignable_id']);
            }
        });

        // Only re-add the FK if one existed before — don't introduce a new
        // constraint an environment didn't already have.
        if ($fkName) {
            Schema::table('savings_product_fees', function (Blueprint $table) {
                $table->foreign('savings_product_id')->references('id')->on('savings_products')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        $fkName = $this->existingSavingsProductForeignKey();

        if ($fkName) {
            Schema::table('savings_product_fees', function (Blueprint $table) use ($fkName) {
                $table->dropForeign($fkName);
            });
        }

        Schema::table('savings_product_fees', function (Blueprint $table) {
            $table->dropIndex(['assignable_type', 'assignable_id']);
            $table->dropColumn(['company_id', 'assignable_type', 'assignable_id']);
        });

        Schema::table('savings_product_fees', function (Blueprint $table) {
            $table->unsignedBigInteger('savings_product_id')->nullable(false)->change();
        });

        if ($fkName) {
            Schema::table('savings_product_fees', function (Blueprint $table) {
                $table->foreign('savings_product_id')->references('id')->on('savings_products')->onDelete('cascade');
            });
        }
    }

    /** Returns the actual FK constraint name on savings_product_fees.savings_product_id, or null if none exists. */
    private function existingSavingsProductForeignKey(): ?string
    {
        $row = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->select('CONSTRAINT_NAME')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'savings_product_fees')
            ->where('COLUMN_NAME', 'savings_product_id')
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->first();

        return $row->CONSTRAINT_NAME ?? null;
    }
};
