<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldsToLoanProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('loan_products', function (Blueprint $table) {
            $table->boolean('round_up_off_interest')->default(false)->after('decimal_places');
            $table->integer('time_to_post_between')->nullable()->after('add_automatic_payments');
            $table->string('cashorbank')->nullable()->after('time_to_post_between');
            $table->string('extend_loan_maturity_interest_type')->nullable()->after('extend_loan_after_maturity');
            $table->boolean('include_fees_after_maturity')->default(false)->after('recurring_period_after_maturity');
            $table->boolean('keep_loan_status_as_past_maturity')->default(false)->after('include_fees_after_maturity');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('loan_products', function (Blueprint $table) {
            $table->dropColumn('round_up_off_interest');
            $table->dropColumn('time_to_post_between');
            $table->dropColumn('cashorbank');
            $table->dropColumn('extend_loan_maturity_interest_type');
            $table->dropColumn('include_fees_after_maturity');
            $table->dropColumn('keep_loan_status_as_past_maturity');
        });
    }
}
