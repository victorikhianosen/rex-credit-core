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
        if (!Schema::hasTable('business_applications')) {
            return;
        }

        Schema::table('business_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('business_applications', 'logo')) {
                $table->string('logo', 191)->nullable()->after('business_name');
            }
            if (!Schema::hasColumn('business_applications', 'years_in_business')) {
                $table->integer('years_in_business')->nullable()->after('industry');
            }
            if (!Schema::hasColumn('business_applications', 'years_at_office_location')) {
                $table->integer('years_at_office_location')->nullable()->after('business_address');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('business_applications')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('business_applications', 'logo') ? 'logo' : null,
            Schema::hasColumn('business_applications', 'years_in_business') ? 'years_in_business' : null,
            Schema::hasColumn('business_applications', 'years_at_office_location') ? 'years_at_office_location' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('business_applications', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
