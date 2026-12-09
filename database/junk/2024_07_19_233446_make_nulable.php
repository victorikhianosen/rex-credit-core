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
        Schema::table('branches', function (Blueprint $table) {
            $table->string("country")->nullable()->change();
            $table->string("timezone")->nullable()->change();
            $table->string("currency")->nullable()->change();
            $table->string("date_format")->nullable()->change();
            $table->string("decimal_separator")->nullable()->change();
            $table->string("state")->nullable()->change();
            $table->string("city")->nullable()->change();
            $table->string("landline")->nullable()->change();
            $table->string("phone")->nullable()->change();
            $table->string("address")->nullable()->change();
            $table->decimal("min_loan_amount", 20, 2)->nullable()->change();
            $table->decimal("max_loan_amount", 20, 2)->nullable()->change();
            $table->decimal("min_loan_interest_rate", 20, 2)->nullable()->change();
            $table->decimal("max_loan_interest_rate", 20, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            //
        });
    }
};
