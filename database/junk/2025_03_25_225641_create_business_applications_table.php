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
        Schema::create('business_applications', function (Blueprint $table) {
            $table->id();
            
            // Step 1: Personal Details
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone')->nullable();;
            $table->string('email')->unique();
            $table->enum('gender', ['Male', 'Female', 'Other'])->nullable();
            $table->date('dob')->nullable();;
            $table->string('bvn')->nullable()->unique();
            $table->string('nin')->nullable()->unique();
            $table->text('residential_address')->nullable();;
            $table->string('state')->nullable();;
            $table->string('lga')->nullable();;

            // Step 2: Business Details
            $table->string('business_name')->nullable();
            $table->string('cac_regno')->nullable();
            $table->date('date_of_incorporation')->nullable();
            $table->string('nature_of_business')->nullable();;
            $table->string('industry')->nullable();;
            $table->text('business_address')->nullable();;
            $table->string('website')->nullable();
            $table->string('tax_id')->nullable();

            // Step 3: Business Type & KYC Documents
            $table->enum('business_type', ['Not Registered', 'Business Name', 'Limited Liability', 'Cooperative'])->nullable();
            $table->string('utility_bill')->nullable();
            $table->string('photo')->nullable();
            $table->string('application_doc')->nullable();
            $table->string('form_c02')->nullable();
            $table->string('form_c07')->nullable();
            $table->string('memart')->nullable();
            $table->string('board_resolution')->nullable();
            $table->string('cooperative_certificate')->nullable();

            // Step 4: Submission Status
            $table->enum('status', ['Pending', 'Submitted', 'Approved', 'Rejected'])->default('Pending');

            $table->timestamps();
        });

        Schema::create('directors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_application_id')->constrained()->onDelete('cascade'); // Relationship with business applications
            $table->string('first_name');
            $table->string('last_name');
            $table->date('dob');
            $table->text('address');
            $table->string('bvn')->unique();
            $table->enum('gender', ['Male', 'Female', 'Other']);
            $table->string('nationality');
            $table->string('phone');
            $table->string('shares_held');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('directors');
        Schema::dropIfExists('business_applications');
    }
};
