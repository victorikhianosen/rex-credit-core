<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('repayments')
            || !Schema::hasColumn('repayments', 'paid_principal')
            || !Schema::hasColumn('repayments', 'paid_interest')) {
            return;
        }

        // Coerce NULLs and round to 4 dp so the ALTER never truncates.
        DB::statement("UPDATE `repayments` SET `paid_principal` = ROUND(COALESCE(`paid_principal`, 0), 4)");
        DB::statement("UPDATE `repayments` SET `paid_interest`  = ROUND(COALESCE(`paid_interest`,  0), 4)");

        // Disable strict mode for this connection so warnings don't abort the ALTER.
        DB::statement("SET SESSION sql_mode = ''");

        Schema::table('repayments', function (Blueprint $table) {
            $table->decimal('paid_principal', 19, 4)->default(0)->change();
            $table->decimal('paid_interest', 19, 4)->default(0)->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('repayments')
            || !Schema::hasColumn('repayments', 'paid_principal')
            || !Schema::hasColumn('repayments', 'paid_interest')) {
            return;
        }

        Schema::table('repayments', function (Blueprint $table) {
            $table->decimal('paid_principal', 15, 2)->default(0)->change();
            $table->decimal('paid_interest', 15, 2)->default(0)->change();
        });
    }
};
