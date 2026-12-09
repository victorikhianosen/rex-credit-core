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
        Schema::create('name_enquiries', function (Blueprint $table) {
            $table->id();

            // Foreign keys
            $table->unsignedBigInteger('company_id')->index()->index();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable()->index();

            // Type of enquiry: 'transfer', 'electricity', 'dstv', 'jamb', etc.
            $table->string('type')->index();

            // Provider or biller code (e.g. IBEDC, DStv, JAMB)
            $table->string('provider_code')->nullable();

            // Account / Meter / Smartcard / Reference number queried
            $table->string('reference')->index();

            // Name or title returned from the enquiry
            $table->string('resolved_name')->nullable();

            // Raw response from API (JSON)
            $table->json('raw_response')->nullable();

            // Whether the enquiry was successful
            $table->boolean('success')->default(false);

            // For transfers: optional bank name or bank code
            $table->string('bank_name')->nullable();
            $table->string('bank_code')->nullable();

            // For electricity / TV / JAMB etc: additional info
            $table->string('service_type')->nullable(); // e.g. "prepaid", "postpaid"
            $table->string('product_code')->nullable(); // e.g. DSTV Premium

            // Request metadata
            $table->string('initiated_by')->nullable(); // username or system
            $table->string('source_ip')->nullable();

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
