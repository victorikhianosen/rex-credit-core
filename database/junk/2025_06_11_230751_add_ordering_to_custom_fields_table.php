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
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->integer('ordering')->default(0)->after('default_value'); // Adjust 'after' as needed
        });
    }

    public function down()
    {
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->dropColumn('ordering');
        });
    }
};
