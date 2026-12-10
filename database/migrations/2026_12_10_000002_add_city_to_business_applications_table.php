<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The business onboarding form collects "city" and BusinessController::validated() requires
 * it, but the column was never created and 'city' was never added to BusinessApplication's
 * $fillable — so it was silently dropped on every save. A customer who used "Skip" or "Back"
 * before finishing lost their city permanently: "Continue Setup" then re-hydrates an empty
 * city into step two's hidden field, which step two has no way to re-collect, so "Save &
 * Proceed" fails forever with "The city field is required."
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('business_applications', 'city')) {
                $table->string('city')->nullable()->after('state');
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            if (Schema::hasColumn('business_applications', 'city')) {
                $table->dropColumn('city');
            }
        });
    }
};
