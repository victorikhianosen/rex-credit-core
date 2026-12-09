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
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->string('bank_gl')->nullable(); // Adjust column position
        });
    }

    public function down()
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->dropColumn('bank_gl');
        });
    }
};
