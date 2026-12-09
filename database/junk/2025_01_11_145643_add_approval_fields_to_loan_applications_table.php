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
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->integer('approved_tenor')->nullable()->after('status'); // Tenor in months or relevant unit
            $table->decimal('approved_amount', 15, 2)->nullable()->after('approved_tenor'); // Approved amount with precision
            $table->text('rejection_reason')->nullable()->after('approved_amount'); // Reason for rejection
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropColumn(['approved_tenor', 'approved_amount', 'rejection_reason']);
        });
    }
};
