<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer's request to move up a KYC tier that needs a person to look at it (Tier 3: the utility bill
 * and any income proof). Tier 2 is granted automatically when the profile is complete; Tier 3 waits here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kyc_tier_requests')) {
            return;
        }

        Schema::create('kyc_tier_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('borrower_id')->index();
            $table->unsignedTinyInteger('from_tier');
            $table->unsignedTinyInteger('to_tier');
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->text('decision_note')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_tier_requests');
    }
};
