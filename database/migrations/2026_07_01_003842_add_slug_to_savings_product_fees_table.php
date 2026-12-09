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
        Schema::table('savings_product_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('savings_product_fees', 'slug')) {
                $table->string('slug')->nullable()->after('name')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('savings_product_fees', function (Blueprint $table) {
            $table->dropIndex(['slug']);
            $table->dropColumn('slug');
        });
    }
};
