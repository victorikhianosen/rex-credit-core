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
            $table->json('data_options')->nullable()->after('ordering'); // or after any existing column
        });
    }

    public function down()
    {
        Schema::table('custom_fields', function (Blueprint $table) {
            $table->dropColumn('data_options');
        });
    }
};
