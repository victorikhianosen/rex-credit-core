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
        Schema::table('loan_fees_values', function (Blueprint $table) {
            $table->unsignedBigInteger('loan_product_id')->nullable()->after('loan_id');
            $table->unsignedBigInteger('loan_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('loan_fees_values', function (Blueprint $table) {
            $table->dropColumn('loan_product_id');
            $table->unsignedBigInteger('loan_id')->nullable(false)->change();
        });
    }
};
