<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasAnchor = Schema::hasColumn('borrowers', 'is_politically_exposed');

        Schema::table('borrowers', function (Blueprint $table) use ($hasAnchor) {
            if (!Schema::hasColumn('borrowers', 'is_watchlisted')) {
                $column = $table->boolean('is_watchlisted')->default(false);
                if ($hasAnchor) {
                    $column->after('is_politically_exposed');
                }
            }
            if (!Schema::hasColumn('borrowers', 'watchlist_reason')) {
                $table->text('watchlist_reason')->nullable()->after('is_watchlisted');
            }
            if (!Schema::hasColumn('borrowers', 'watchlisted_at')) {
                $table->timestamp('watchlisted_at')->nullable()->after('watchlist_reason');
            }
            if (!Schema::hasColumn('borrowers', 'watchlisted_by')) {
                $table->unsignedBigInteger('watchlisted_by')->nullable()->after('watchlisted_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $columns = array_filter(
                ['is_watchlisted', 'watchlist_reason', 'watchlisted_at', 'watchlisted_by'],
                fn ($column) => Schema::hasColumn('borrowers', $column)
            );
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
