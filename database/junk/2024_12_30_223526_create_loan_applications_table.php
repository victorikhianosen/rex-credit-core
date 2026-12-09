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
        Schema::create('loan_applications', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->date('dob');
            $table->string('phone', 15);
            $table->string('other_phone', 15)->nullable();
            $table->string('bvn', 11);
            $table->string('nin', 11);
            $table->string('email')->nullable();
            $table->string('address');
            $table->string('state')->nullable();
            $table->string('employment_type');
            $table->string('employer');
            $table->string('ippis');
            $table->date('employment_date');
            $table->string('grade_level');
            $table->decimal('net_pay', 15, 2);
            $table->integer('tenor');
            $table->decimal('loan_amount', 15, 2);
            $table->string('purpose')->nullable();
            $table->string('customer_status', 3);
            $table->string('photo');
            $table->string('id_card');
            $table->string('payslip');
            $table->string('bank_statement')->nullable();
            $table->string('account_officer_code');
            $table->string('officer_email')->nullable();
            $table->text('feedback')->nullable();
            $table->text('agreement');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('loan_applications');
    }
};
