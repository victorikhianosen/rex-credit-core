<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('bank_account_name');
            $table->string('currency')->nullable();
            $table->longText('set_defaults')->nullable();
            $table->longText('branches_id');
            $table->string('type')->nullable();
            $table->string('group')->nullable();
            $table->string('cash_flow_type')->nullable();
            $table->string('bring_forward')->nullable();
            $table->string('status');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
