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
        if (!Schema::hasTable('business_directors')) {
            return;
        }

        Schema::table('business_directors', function (Blueprint $table) {
            if (!Schema::hasColumn('business_directors', 'address')) {
                $table->string('address')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('business_directors', 'dob')) {
                $table->date('dob')->nullable()->after('address');
            }
            if (!Schema::hasColumn('business_directors', 'gender')) {
                $table->string('gender')->nullable()->after('dob');
            }
            if (!Schema::hasColumn('business_directors', 'nationality')) {
                $table->string('nationality')->nullable()->after('gender');
            }
        });

        if (
            Schema::hasColumn('business_directors', 'share_percentage') &&
            !Schema::hasColumn('business_directors', 'shares_held')
        ) {
            Schema::table('business_directors', function (Blueprint $table) {
                $table->renameColumn('share_percentage', 'shares_held');
            });
        }

        // Schema::dropIfExists('directors');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('business_directors')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('business_directors', 'address') ? 'address' : null,
            Schema::hasColumn('business_directors', 'dob') ? 'dob' : null,
            Schema::hasColumn('business_directors', 'gender') ? 'gender' : null,
            Schema::hasColumn('business_directors', 'nationality') ? 'nationality' : null,
        ]);

        if (!empty($columns)) {
            Schema::table('business_directors', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }

        if (
            Schema::hasColumn('business_directors', 'shares_held') &&
            !Schema::hasColumn('business_directors', 'share_percentage')
        ) {
            Schema::table('business_directors', function (Blueprint $table) {
                $table->renameColumn('shares_held', 'share_percentage');
            });
        }
    }
};
