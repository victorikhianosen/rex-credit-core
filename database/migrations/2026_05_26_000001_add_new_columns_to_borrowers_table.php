<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            foreach ([
                'district' => fn () => $table->string('district', 100)->nullable(),
                'lga' => fn () => $table->string('lga', 100)->nullable(),
                'icad_user_id' => fn () => $table->string('icad_user_id', 100)->nullable(),
                'home_town' => fn () => $table->string('home_town', 100)->nullable(),
                'place_of_birth' => fn () => $table->string('place_of_birth', 100)->nullable(),
                'marital_status' => fn () => $table->string('marital_status', 50)->nullable(),
                'nationality' => fn () => $table->string('nationality', 100)->nullable(),
                'mothers_maiden_name' => fn () => $table->string('mothers_maiden_name', 100)->nullable(),
                'mothers_name' => fn () => $table->string('mothers_name', 100)->nullable(),
                'date_id_issued' => fn () => $table->date('date_id_issued')->nullable(),
                'place_id_issued' => fn () => $table->string('place_id_issued', 100)->nullable(),
                'id_expiry_date' => fn () => $table->date('id_expiry_date')->nullable(),
                'id_issuing_authority' => fn () => $table->string('id_issuing_authority', 100)->nullable(),
                'resident_permit_number' => fn () => $table->string('resident_permit_number', 100)->nullable(),
                'permit_issue_date' => fn () => $table->date('permit_issue_date')->nullable(),
                'permit_expiry_date' => fn () => $table->date('permit_expiry_date')->nullable(),
                'is_politically_exposed' => fn () => $table->boolean('is_politically_exposed')->default(false),
            ] as $column => $add) {
                if (!Schema::hasColumn('borrowers', $column)) {
                    $add();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn([
                'district', 'lga', 'icad_user_id', 'home_town', 'place_of_birth',
                'marital_status', 'nationality', 'mothers_maiden_name', 'mothers_name',
                'date_id_issued', 'place_id_issued', 'id_expiry_date', 'id_issuing_authority',
                'resident_permit_number', 'permit_issue_date', 'permit_expiry_date',
                'is_politically_exposed',
            ]);
        });
    }
};
