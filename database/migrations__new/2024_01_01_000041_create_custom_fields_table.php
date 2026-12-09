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
        if (!Schema::hasTable('custom_fields')) {
            Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('table_name');
            $table->string('field_name');
            $table->string('data_type');
            $table->integer('required');
            $table->integer('branches');
            $table->string('default_value')->nullable();
            $table->integer('ordering')->default(0);
            $table->longText('data_options')->nullable();
            $table->unsignedBigInteger('custom_fields_id');
            $table->unsignedBigInteger('borrower_id');
            $table->string('value');
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_fields');
    }
};
