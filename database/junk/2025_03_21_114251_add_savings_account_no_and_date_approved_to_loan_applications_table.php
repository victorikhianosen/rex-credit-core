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
            $table->string('gender')->nullable()->after('loan_form'); // Change 'some_existing_column' to an actual column in your table
            $table->string('loan_product')->nullable()->after('gender'); // Change 'some_existing_column' to an actual column in your table
            $table->string('savings_account_no')->nullable()->after('loan_product'); // Change 'some_existing_column' to an actual column in your table
            $table->date('date_approved')->nullable()->after('savings_account_no');
        });
    }

    public function down()
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropColumn(['savings_account_no', 'date_approved']);
        });
    }
};
