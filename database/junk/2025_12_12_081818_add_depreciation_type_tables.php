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
        Schema::table('assets', function (Blueprint $table) {
            $table->renameColumn('value', 'book_value');
        });

        // Step 2: Add new columns after book_value
        Schema::table('assets', function (Blueprint $table) {
            $table->decimal('original_value', 15, 3)->nullable()->after('book_value');
            $table->decimal('depreciate_rate', 8, 3)->nullable()->after('original_value');
            $table->string('depreciation_frequency', 50)->nullable()->after('depreciate_rate');
            $table->decimal('accumulated_depreciation', 15, 3)->nullable()->after('depreciation_frequency');
            $table->decimal('net_book_value', 15, 3)->nullable()->after('accumulated_depreciation');
            $table->string('status', 50)->default('active')->after('net_book_value');
        });
    }

 
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            // Rename 'book_value' back to 'value'
            $table->renameColumn('book_value', 'value');

            // Drop the added columns
            $table->dropColumn([
                'original_value',
                'depreciate_rate',
                'depreciation_frequency',
                'accumulated_depreciation',
                'net_book_value',
                'status',
            ]);
        });
    }
};
