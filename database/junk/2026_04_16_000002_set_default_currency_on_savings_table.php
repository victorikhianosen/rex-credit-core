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
        if (! Schema::hasTable('savings') || ! Schema::hasColumn('savings', 'currency')) {
            return;
        }

        DB::table('savings')
            ->whereNull('currency')
            ->orWhere('currency', '')
            ->update(['currency' => 'NGN']);

        Schema::table('savings', function (Blueprint $table) {
            $table->string('currency', 255)->nullable()->default('NGN')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('savings') || ! Schema::hasColumn('savings', 'currency')) {
            return;
        }

        Schema::table('savings', function (Blueprint $table) {
            $table->string('currency', 255)->nullable()->default(null)->change();
        });
    }
};
