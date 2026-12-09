<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop any index on a column before converting it to TEXT.
        // TEXT columns cannot be in a key without an explicit prefix length.
        $drop = function (string $table, string $column): void {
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

        $drop('borrowers', 'bvn');
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN bvn TEXT NULL");

        $drop('borrowers', 'nin');
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN nin TEXT NULL");

        $drop('borrowers', 'dob');
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN dob TEXT NULL");

        $drop('loan_applications', 'bvn');
        DB::statement("ALTER TABLE loan_applications MODIFY COLUMN bvn TEXT NULL");

        $drop('loan_applications', 'nin');
        DB::statement("ALTER TABLE loan_applications MODIFY COLUMN nin TEXT NULL");

        $drop('loan_applications', 'dob');
        DB::statement("ALTER TABLE loan_applications MODIFY COLUMN dob TEXT NULL");

        $drop('face_verifications', 'bvn');
        DB::statement("ALTER TABLE face_verifications MODIFY COLUMN bvn TEXT NULL");

        $drop('business_directors', 'bvn');
        DB::statement("ALTER TABLE business_directors MODIFY COLUMN bvn TEXT NULL");

        $drop('business_directors', 'dob');
        DB::statement("ALTER TABLE business_directors MODIFY COLUMN dob TEXT NULL");

        $drop('next_of_kins', 'dob');
        DB::statement("ALTER TABLE next_of_kins MODIFY COLUMN dob TEXT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN bvn VARCHAR(15) NULL");
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN nin VARCHAR(15) NULL");
        DB::statement("ALTER TABLE borrowers MODIFY COLUMN dob VARCHAR(255) NULL");

        DB::statement("ALTER TABLE loan_applications MODIFY COLUMN bvn VARCHAR(11) NULL");
        DB::statement("ALTER TABLE loan_applications MODIFY COLUMN nin VARCHAR(11) NULL");
        DB::statement("ALTER TABLE loan_applications MODIFY COLUMN dob DATE NULL");

        DB::statement("ALTER TABLE face_verifications MODIFY COLUMN bvn VARCHAR(191) NULL");

        DB::statement("ALTER TABLE business_directors MODIFY COLUMN bvn VARCHAR(255) NULL");
        DB::statement("ALTER TABLE business_directors MODIFY COLUMN dob DATE NULL");

        DB::statement("ALTER TABLE next_of_kins MODIFY COLUMN dob DATE NULL");
    }
};
