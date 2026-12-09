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
            $table->string('passport_photo')->nullable();
            $table->string('nin_slip_image')->nullable();
        });
    }

    public function down()
    {
        Schema::table('business_applications', function (Blueprint $table) {
            $table->dropColumn(['passport_photo', 'nin_slip_image']);
        });
    }
};
