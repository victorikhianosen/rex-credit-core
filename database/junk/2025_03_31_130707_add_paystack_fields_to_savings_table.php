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
        Schema::table('savings', function (Blueprint $table) {
            $table->json('paystack_response')->nullable()->after('updated_at'); // Stores full response
            $table->string('paystack_code')->nullable()->after('paystack_response'); // Transaction code
        });
    }

    public function down()
    {
        Schema::table('savings', function (Blueprint $table) {
            $table->dropColumn(['paystack_response', 'paystack_code']);
        });
    }
};
