<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            // Counter-leg for card-funded NGX offer subscriptions (product_type 'offer_subscription'):
            // card money settles through RexPay, so the NGX control GL is credited against this GL
            // instead of a customer savings account. Null means card postings are skipped.
            $table->unsignedBigInteger('rexpay_control_gl')->nullable()->after('control_gl');
        });
    }

    public function down(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->dropColumn('rexpay_control_gl');
        });
    }
};
