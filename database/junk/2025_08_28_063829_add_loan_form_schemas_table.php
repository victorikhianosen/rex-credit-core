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
        Schema::table('loan_form_schemas', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->string('category')->nullable()->after('name');
            $table->string('type')->nullable()->after('category');
            $table->string('status')->nullable()->after('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
