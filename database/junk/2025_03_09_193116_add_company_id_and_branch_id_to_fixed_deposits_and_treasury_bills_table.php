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
        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->after('status', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
            });
        });

        Schema::table('treasury_bills', function (Blueprint $table) {
            $table->after('recurring', function (Blueprint $table) {
                $table->string('status')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
            });
        });
    }

    public function down()
    {
        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->dropColumn(['company_id', 'branch_id']);
        });

        Schema::table('treasury_bills', function (Blueprint $table) {
            $table->dropColumn(['company_id', 'branch_id']);
        });
    }
};
