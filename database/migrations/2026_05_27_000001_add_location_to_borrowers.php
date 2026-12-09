<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            if (!Schema::hasColumn('borrowers', 'last_known_lat')) {
                $table->decimal('last_known_lat', 10, 7)->nullable()->after('updated_at');
            }
            if (!Schema::hasColumn('borrowers', 'last_known_lon')) {
                $table->decimal('last_known_lon', 10, 7)->nullable()->after('last_known_lat');
            }
            if (!Schema::hasColumn('borrowers', 'last_location_logged_at')) {
                $table->timestamp('last_location_logged_at')->nullable()->after('last_known_lon');
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn(['last_known_lat', 'last_known_lon', 'last_location_logged_at']);
        });
    }
};
