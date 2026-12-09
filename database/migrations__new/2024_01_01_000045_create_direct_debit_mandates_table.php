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
        if (!Schema::hasTable('direct_debit_mandates')) {
            Schema::create('direct_debit_mandates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('email');
            $table->string('account_number');
            $table->string('bank_code');
            $table->string('reference');
            $table->string('status')->default('pending');
            $table->longText('payload')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('email_account_id');
            $table->string('event_title');
            $table->date('event_from_date');
            $table->string('event_from_time');
            $table->date('event_to_date')->nullable();
            $table->string('event_to_time')->nullable();
            $table->string('event_timezone');
            $table->string('event_location')->nullable();
            $table->text('event_description')->nullable();
            $table->text('event_invite_guests')->nullable();
            $table->string('event_notification')->nullable();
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
        Schema::dropIfExists('direct_debit_mandates');
    }
};
