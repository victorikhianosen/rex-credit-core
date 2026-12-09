<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->unsignedBigInteger('control_gl')->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->unsignedBigInteger('control_gl')->nullable(false)->default(0)->change();
        });
    }
};
