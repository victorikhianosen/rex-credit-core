<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Credit Manager approval creates the borrower with customer_status (whether the applicant
 * was already a customer), and the Borrower model lists it as fillable, but no database has the
 * column, so the approval failed with "Unknown column". Additive and guarded.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrowers') && ! Schema::hasColumn('borrowers', 'customer_status')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->string('customer_status', 50)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('borrowers', 'customer_status')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->dropColumn('customer_status');
            });
        }
    }
};
