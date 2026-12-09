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
        $table->decimal('pay_off', 15, 2)->nullable()->after('loan_amount'); // adjust 'after' to suit your schema
        $table->decimal('withdrawal', 15, 2)->nullable()->after('pay_off');
    });
}

public function down(): void
{
    Schema::table('loan_applications', function (Blueprint $table) {
        $table->dropColumn(['pay_off', 'withdrawal']);
    });
}
};
