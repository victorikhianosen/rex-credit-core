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
        Schema::table('loans', function (Blueprint $table) {
            $table->decimal('past_due_principal', 20, 2)->default(0)->after('past_due');
            $table->decimal('past_due_interest', 20, 2)->default(0)->after('past_due_principal');
            $table->decimal('due_interest', 20, 2)->default(0)->after('past_due_interest');

            $table->decimal('total_outstanding_principal', 20, 2)->default(0)->after('due_interest');
            $table->date('past_due_date')->nullable()->after('total_outstanding_principal');

            $table->decimal('last_payment_amount', 20, 2)->default(0)->after('past_due_date');
            $table->date('next_repayment_date')->nullable()->after('last_payment_amount');
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn([
                'past_due_principal',
                'past_due_interest',
                'due_interest',
                'total_outstanding_principal',
                'past_due_date',
                'last_payment_amount',
                'next_repayment_date',
            ]);
        });
    }
};
