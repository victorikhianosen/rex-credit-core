<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * App\Models\Director already lists `nin` in $fillable, but the table never
 * had the column — it was silently dropped on every save. The Limited
 * Liability onboarding spec requires it, so adding it for real now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_directors', function (Blueprint $table) {
            $table->string('nin')->nullable()->after('bvn');
        });
    }

    public function down(): void
    {
        Schema::table('business_directors', function (Blueprint $table) {
            $table->dropColumn('nin');
        });
    }
};
