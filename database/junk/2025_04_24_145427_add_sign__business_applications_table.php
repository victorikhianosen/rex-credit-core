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
        Schema::table('business_applications', function (Blueprint $table) {
            $table->longText('sign')->nullable()->after('status');
            // Adjust 'after' as needed based on your column order preference
        });
    }

    public function down()
    {
        Schema::table('business_applications', function (Blueprint $table) {
            $table->dropColumn('sign');
        });
    }
};
