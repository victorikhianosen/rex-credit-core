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
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('agreement');
            $table->unsignedBigInteger('branch_id')->nullable()->after('company_id');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->string('website')->nullable()->after('country');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->string('website')->nullable()->after('country');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropColumn(['company_id', 'branch_id']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('website');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('website');
        });
    }
};
