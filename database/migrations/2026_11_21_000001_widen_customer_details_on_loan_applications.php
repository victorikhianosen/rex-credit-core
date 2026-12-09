<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * customer_details stores json_encode($savings) — the full savings row — which
     * routinely exceeds the old varchar(255) and fails approval with
     * "Data too long for column 'customer_details'".
     */
    public function up(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->text('customer_details')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->string('customer_details', 255)->nullable()->change();
        });
    }
};
