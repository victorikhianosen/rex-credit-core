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
        if (!Schema::hasTable('loan_fees')) {
            Schema::create('loan_fees', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('name', 255)->nullable(false);
                $table->integer('control_gl')->nullable();
                $table->boolean('deductable_fees')->nullable();
                $table->string('fee_calculation_type', 255)->nullable(false);
                $table->string('fee_percentage_of', 255)->nullable(false);
            });
            return;
        }

        if (Schema::hasColumn('loan_fees', 'fee_percentage_of')) {
            Schema::table('loan_fees', function (Blueprint $table) {
                $table->string('fee_percentage_of', 255)->nullable(false)->change();
            });
        }

  
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('loan_fees') && Schema::hasColumn('loan_fees', 'fee_percentage_of')) {
            Schema::table('loan_fees', function (Blueprint $table) {
                $table->string('fee_percentage_of')->nullable()->change();
            });
        }
    }
};
