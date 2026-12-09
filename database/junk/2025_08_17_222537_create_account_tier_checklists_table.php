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
        Schema::create('account_tier_checklists', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->json('tiers');
            // Example JSON:
            // {
            //   "tier_1": ["bvn", "photo", "next_of_kin"],
            //   "tier_2": ["id_card", "utility_bill"],
            //   "tier_3": ["proof_of_income", "employment_letter"]
            // }
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_tier_checklists');
    }
};
