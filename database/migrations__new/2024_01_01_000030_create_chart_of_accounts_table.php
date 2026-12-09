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
        if (!Schema::hasTable('chart_of_accounts')) {
            Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('code');
            $table->string('name');
            $table->string('type');
            $table->string('group');
            $table->string('cash_flow_type');
            $table->longText('branch_ids')->nullable();
            $table->string('status')->nullable();
            $table->string('bring_forward')->nullable();
            $table->longText('tags')->nullable();
            $table->decimal('debit_balance', 20, 2)->default(0.00);
            $table->decimal('credit_balance', 20, 2)->default(0.00);
            $table->timestamps();
            $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chart_of_accounts');
    }
};
