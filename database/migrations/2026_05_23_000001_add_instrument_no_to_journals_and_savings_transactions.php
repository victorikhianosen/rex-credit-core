<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            if (!Schema::hasColumn('journals', 'instrument_no')) {
                $table->string('instrument_no', 100)->nullable()->after('batch_ref')->index();
            }
        });

        Schema::table('savings_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('savings_transactions', 'instrument_no')) {
                $table->string('instrument_no', 100)->nullable()->after('reference')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropIndex(['instrument_no']);
            $table->dropColumn('instrument_no');
        });

        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->dropIndex(['instrument_no']);
            $table->dropColumn('instrument_no');
        });
    }
};
