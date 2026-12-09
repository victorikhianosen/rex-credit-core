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
        Schema::create('ledger_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_id')->unique(); // Unique report identifier
            $table->unsignedBigInteger('coa_id'); // Chart of Accounts ID
            $table->date('from_date'); // Start date for the report range
            $table->date('to_date'); // End date for the report range
            $table->decimal('total_debit', 15, 2); // Total debit amount in the selected range
            $table->decimal('total_credit', 15, 2); // Total credit amount in the selected range
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending'); // Status of report generation
            $table->timestamps(); // Created and updated timestamps
        });
    }

    public function down()
    {
        Schema::dropIfExists('ledger_reports');
    }
};
