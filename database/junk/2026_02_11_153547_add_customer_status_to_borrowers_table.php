<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('borrowers') && !Schema::hasColumn('borrowers', 'customer_status')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->string('customer_status')->nullable();
            });
        }

        if (Schema::hasTable('loan_applications') && Schema::hasColumn('loan_applications', 'customer_details')) {
            Schema::table('loan_applications', function (Blueprint $table) {
                $table->longText('customer_details')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('borrowers') && Schema::hasColumn('borrowers', 'customer_status')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->dropColumn('customer_status');
            });
        }

        if (Schema::hasTable('loan_applications') && Schema::hasColumn('loan_applications', 'customer_details')) {
            DB::table('loan_applications')
                ->whereNull('customer_details')
                ->update(['customer_details' => '']);

            Schema::table('loan_applications', function (Blueprint $table) {
                $table->longText('customer_details')->nullable(false)->change();
            });
        }
    }
};
