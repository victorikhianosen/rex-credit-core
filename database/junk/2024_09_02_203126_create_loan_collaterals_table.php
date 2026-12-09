<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLoanCollateralsTable extends Migration
{
    public function up()
    {
        Schema::create('loan_collaterals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('collateral_type_id');
            $table->string('collateral_product_name');
            $table->date('collateral_add_date');
            $table->decimal('collateral_present_value', 15, 2);
            $table->unsignedTinyInteger('collateral_status');
            $table->date('collateral_status_date')->nullable();
            $table->json('collateral_loan_id')->nullable();
            $table->string('collateral_serial_number')->nullable();
            $table->string('collateral_model_name')->nullable();
            $table->string('collateral_model_number')->nullable();
            $table->string('collateral_colour')->nullable();
            $table->date('collateral_date_of_man')->nullable();
            $table->unsignedTinyInteger('collateral_condition')->nullable();
            $table->string('collateral_address')->nullable();
            $table->text('collateral_description')->nullable();
            $table->string('collateral_registration_number')->nullable();
            $table->string('collateral_mileage')->nullable();
            $table->string('collateral_engine_number')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('loan_collaterals');
    }
}
