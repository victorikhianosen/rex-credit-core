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
        if (Schema::hasTable('name_enquiries')) {
            return;
        }

        Schema::create('name_enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->nullable();
            $table->string('account_no');
            $table->string('destination_institution_code')->nullable();
            $table->string('account_name')->nullable();
            $table->string('name_enquiry_ref')->unique();
            $table->string('status')->default('SUCCESS');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('name_enquiries');
    }
};
