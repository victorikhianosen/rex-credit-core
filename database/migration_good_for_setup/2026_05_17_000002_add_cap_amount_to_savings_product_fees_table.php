<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_product_fees', function (Blueprint $table) {
            // Maximum fee amount when fee_type = 'percentage'. Null = no cap.
            $table->decimal('cap_amount', 19, 4)->nullable()->after('fee_value');
        });
    }

    public function down(): void
    {
        Schema::table('savings_product_fees', function (Blueprint $table) {
            $table->dropColumn('cap_amount');
        });
    }
};
