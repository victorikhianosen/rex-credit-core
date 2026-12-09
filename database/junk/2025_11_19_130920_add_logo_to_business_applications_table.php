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
        if (!Schema::hasTable('business_applications') || Schema::hasColumn('business_applications', 'logo')) {
            return;
        }

        Schema::table('business_applications', function (Blueprint $table) {
            $table->string('logo')->nullable()->after('business_name'); 
        });
    }

    public function down()
    {
        if (!Schema::hasTable('business_applications') || !Schema::hasColumn('business_applications', 'logo')) {
            return;
        }

        Schema::table('business_applications', function (Blueprint $table) {
            $table->dropColumn('logo');
        });
    }
};
