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
        Schema::create('pre_registration_otps', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('company_id');
            $table->string('email', 150);
            $table->string('otp');              // base64-encoded OTP value
            $table->timestamp('expires_at');    // OTP valid for 10 min
            $table->timestamp('verified_at')->nullable(); // set on successful verify; valid 30 min
            $table->timestamps();

            $table->unique(['company_id', 'email']); // one record per email+company at a time
            $table->index(['company_id', 'email', 'verified_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pre_registration_otps');
    }
};
