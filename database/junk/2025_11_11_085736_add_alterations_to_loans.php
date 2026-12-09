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
        Schema::table('loans', function (Blueprint $table) {
            $table->decimal('accrued_interest', 10, 2)->default(0.00)->nullable()->change();
            $table->decimal('past_due_principal', 20, 2)->default(0.00)->nullable()->change();
            $table->decimal('past_due_interest', 20, 2)->default(0.00)->nullable()->change();
            $table->decimal('due_interest', 20, 2)->default(0.00)->nullable()->change();
            $table->decimal('total_outstanding_principal', 20, 2)->default(0.00)->nullable()->change();
            $table->decimal('loan_arrears', 20, 2)->default(0.00)->nullable()->change();
            $table->decimal('last_payment_amount', 20, 2)->change();
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->date('repayment_date')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('loans', function (Blueprint $table) {
            // Revert to original definitions - you'll need to know the original definitions
            // If you don't have the originals, you might want to skip the down() method
            // or adjust based on your previous schema
            
            $table->decimal('accrued_interest', 10, 2)->nullable()->change();
            $table->decimal('past_due_principal', 20, 2)->nullable()->change();
            $table->decimal('past_due_interest', 20, 2)->nullable()->change();
            $table->decimal('due_interest', 20, 2)->nullable()->change();
            $table->decimal('total_outstanding_principal', 20, 2)->nullable()->change();
            $table->decimal('loan_arrears', 20, 2)->nullable()->change();
            $table->decimal('last_payment_amount', 20, 2)->nullable()->change();
            
            // Note: Removing defaults in down() - adjust based on your original schema
        });
    }
};
