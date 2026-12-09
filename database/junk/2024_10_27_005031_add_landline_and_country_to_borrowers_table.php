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
        Schema::table('borrowers', function (Blueprint $table) {
            // Add landline and country columns
            $table->string('landline')->nullable()->after('zipcode'); // Adjust after column as needed
            $table->string('country')->nullable()->after('landline'); // Adjust after column as needed
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Drop landline and country columns
            $table->dropColumn(['landline', 'country']);
        });
    }
};
