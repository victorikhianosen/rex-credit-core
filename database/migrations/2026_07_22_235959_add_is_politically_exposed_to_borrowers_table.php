<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            if (!Schema::hasColumn('borrowers', 'is_politically_exposed')) {
                $table->boolean('is_politically_exposed')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            if (Schema::hasColumn('borrowers', 'is_politically_exposed')) {
                $table->dropColumn('is_politically_exposed');
            }
        });
    }
};
