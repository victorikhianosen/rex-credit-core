<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('savings_products', function (Blueprint $table) {
            if (!Schema::hasColumn('savings_products', 'cot_rate')) {
                $table->decimal('cot_rate', 8, 4)->nullable()->default(0.1)->after('withholding_tax_rate');
            }
        });

        Schema::table('account_gl_mappings', function (Blueprint $table) {
            if (!Schema::hasColumn('account_gl_mappings', 'cot_income_gl')) {
                $table->unsignedBigInteger('cot_income_gl')->nullable()->after('wht_gl');
            }
        });
    }

    public function down(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->dropColumn('cot_income_gl');
        });

        Schema::table('savings_products', function (Blueprint $table) {
            $table->dropColumn('cot_rate');
        });
    }
};
