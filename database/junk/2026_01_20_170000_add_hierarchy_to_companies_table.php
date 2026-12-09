<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_company_id')->nullable()->after('id');
            $table->string('company_type')->nullable()->after('parent_company_id');
            $table->index(['parent_company_id', 'company_type']);
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['parent_company_id', 'company_type']);
            $table->dropColumn(['parent_company_id', 'company_type']);
        });
    }
};
