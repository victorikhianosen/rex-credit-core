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
        // Schema::rename('savings_interest_accruals', 'interest_accruals_details');
    }

    public function down()
    {
        Schema::rename('interest_accruals_details', 'savings_interest_accruals');
    }
};
