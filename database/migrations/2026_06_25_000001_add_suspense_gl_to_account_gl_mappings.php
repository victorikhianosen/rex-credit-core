<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            if (!Schema::hasColumn('account_gl_mappings', 'internal_transfer_suspense_gl')) {
                $table->unsignedBigInteger('internal_transfer_suspense_gl')->nullable()->after('bank_gl');
            }
            if (!Schema::hasColumn('account_gl_mappings', 'outward_transfer_suspense_gl')) {
                $table->unsignedBigInteger('outward_transfer_suspense_gl')->nullable()->after('internal_transfer_suspense_gl');
            }
        });
    }

    public function down(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            $table->dropColumn(['internal_transfer_suspense_gl', 'outward_transfer_suspense_gl']);
        });
    }
};
