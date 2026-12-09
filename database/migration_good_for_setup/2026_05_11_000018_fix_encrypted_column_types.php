<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $dropIndexes = function (string $table, string $column): void {
            $indexes = DB::select(
                "SELECT INDEX_NAME FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME   = ?
                   AND COLUMN_NAME  = ?
                   AND INDEX_NAME  != 'PRIMARY'",
                [$table, $column]
            );
            foreach ($indexes as $idx) {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$idx->INDEX_NAME}`");
            }
        };

        // borrowers
        $dropIndexes('borrowers', 'bvn');
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN bvn TEXT NULL");
        $dropIndexes('borrowers', 'nin');
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN nin TEXT NULL");
        $dropIndexes('borrowers', 'dob');
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN dob TEXT NULL");

        // loan_applications
        if (Schema::hasTable('loan_applications')) {
            if (Schema::hasColumn('loan_applications', 'bvn')) {
                $dropIndexes('loan_applications', 'bvn');
                DB::statement("ALTER TABLE loan_applications MODIFY COLUMN bvn TEXT NULL");
            }
            if (Schema::hasColumn('loan_applications', 'nin')) {
                $dropIndexes('loan_applications', 'nin');
                DB::statement("ALTER TABLE loan_applications MODIFY COLUMN nin TEXT NULL");
            }
            if (Schema::hasColumn('loan_applications', 'dob')) {
                $dropIndexes('loan_applications', 'dob');
                DB::statement("ALTER TABLE loan_applications MODIFY COLUMN dob TEXT NULL");
            }
        }

        // face_verifications
        $dropIndexes('face_verifications', 'bvn');
        DB::statement("ALTER TABLE face_verifications MODIFY COLUMN bvn TEXT NULL");

        // business_directors
        $dropIndexes('business_directors', 'bvn');
        DB::statement("ALTER TABLE business_directors MODIFY COLUMN bvn TEXT NULL");
        $dropIndexes('business_directors', 'dob');
        DB::statement("ALTER TABLE business_directors MODIFY COLUMN dob TEXT NULL");

        // next_of_kins
        $dropIndexes('next_of_kins', 'dob');
        DB::statement("ALTER TABLE next_of_kins MODIFY COLUMN dob TEXT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN bvn VARCHAR(15) NULL");
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN nin VARCHAR(15) NULL");
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN dob VARCHAR(255) NULL");
        DB::statement("ALTER TABLE face_verifications MODIFY COLUMN bvn VARCHAR(191) NULL");
        DB::statement("ALTER TABLE business_directors MODIFY COLUMN bvn VARCHAR(255) NULL");
        DB::statement("ALTER TABLE business_directors MODIFY COLUMN dob DATE NULL");
        DB::statement("ALTER TABLE next_of_kins MODIFY COLUMN dob DATE NULL");
    }
};
