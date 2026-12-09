<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            // Counter-leg for Paystack card-funded NGX offer subscriptions (product_type
            // 'offer_subscription'): the NGX control GL is credited against this GL.
            // Null means Paystack card postings are skipped.
            $table->unsignedBigInteger('paystack_control_gl')->nullable()->after('rexpay_control_gl');
        });
    }

    public function down(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->dropColumn('paystack_control_gl');
        });
    }
};
