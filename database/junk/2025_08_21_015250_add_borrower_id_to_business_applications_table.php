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
        if (!Schema::hasTable('business_applications') || Schema::hasColumn('business_applications', 'borrower_id')) {
            return;
        }

        Schema::table('business_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('borrower_id')->nullable()->after('id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('business_applications') || !Schema::hasColumn('business_applications', 'borrower_id')) {
            return;
        }

        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();
        $fkExists = $connection->table('information_schema.table_constraints')
            ->where('constraint_schema', $database)
            ->where('table_name', 'business_applications')
            ->where('constraint_name', 'business_applications_borrower_id_foreign')
            ->where('constraint_type', 'FOREIGN KEY')
            ->exists();

        if ($fkExists) {
            $connection->statement('ALTER TABLE `business_applications` DROP FOREIGN KEY `business_applications_borrower_id_foreign`');
        }

        Schema::table('business_applications', function (Blueprint $table) {
            $table->dropColumn('borrower_id');
        });
    }
};
