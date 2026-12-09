<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up() {
        Schema::table('interest_accruals', function (Blueprint $table) {
            // Drop old fields
            $table->dropColumn(['loan_id', 'accrual_date']);

            // Add new fields
            $table->unsignedBigInteger('link_id')->after('id');
            $table->string('link_type')->after('link_id');
            $table->unsignedBigInteger('borrower_id')->after('link_type');
            $table->date('start_date')->after('borrower_id');
            $table->integer('no_of_days')->after('start_date');
            $table->decimal('interest_per_annum', 10, 2)->after('no_of_days');
            $table->decimal('interest_per_day', 10, 2)->after('interest_per_annum');
            $table->decimal('daily_accrued_interest', 15, 2)->change(); // Modify existing field
            $table->date('last_accrual_date')->after('daily_accrued_interest');
            $table->integer('company_id')->after('last_accrual_date');
            $table->integer('branch_id')->after('company_id');
            $table->enum('status', ['pending', 'processed', 'reversed'])->default('pending')->after('last_accrual_date');
        });
    }

    public function down() {
        Schema::table('interest_accruals', function (Blueprint $table) {
            // Reverse the changes
            $table->dropColumn(['link_id', 'link_type', 'borrower_id', 'start_date', 'no_of_days', 'interest_per_annum', 'interest_per_day', 'last_accrual_date', 'status']);
            $table->unsignedBigInteger('loan_id')->after('id');
            $table->date('accrual_date')->after('daily_accrued_interest');
        });
    }
};
