<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        if (!Schema::hasTable('borrowers') || Schema::hasColumn('borrowers', 'kyc_tier')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            $table->tinyInteger('kyc_tier')->default(1)->after('status');
        });
    }

    public function down()
    {
        if (!Schema::hasTable('borrowers') || !Schema::hasColumn('borrowers', 'kyc_tier')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn('kyc_tier');
        });
    }
};
