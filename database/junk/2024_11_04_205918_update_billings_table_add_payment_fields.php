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
        Schema::table('billings', function (Blueprint $table) {
            $table->string('payment_method')->nullable();   
            $table->string('card_last4', 4)->nullable();     
            $table->string('card_expiry_month', 2)->nullable();    
            $table->string('card_expiry_year', 4)->nullable();      
            $table->string('authorization_code')->nullable();      
            $table->string('reference')->nullable();      
            $table->string('card_type')->nullable();      
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'card_last4',
                'card_expiry_month',
                'card_expiry_year',
                'authorization_code',
                'reference',
                'card_type'
            ]);
        });
    }
};
