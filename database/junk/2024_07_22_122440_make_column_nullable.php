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
        Schema::table('staffs', function (Blueprint $table) {
            $table->string("branches")->nullable()->change();
            $table->string("payroll_branch_id")->nullable()->change();
            $table->string("gender")->nullable()->change();
            $table->string("country")->nullable()->change();
            $table->string("mobile")->nullable()->change();
            $table->date("dob")->nullable()->change();
            $table->text("address")->nullable()->change();
            $table->string("city")->nullable()->change();
            $table->string("state")->nullable()->change();
            $table->string("zipcode")->nullable()->change();
            $table->string("phone")->nullable()->change();
            $table->string("skype")->nullable()->change();
            $table->string("picture")->nullable()->change();
            
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staffs', function (Blueprint $table) {
            //
        });
    }
};
