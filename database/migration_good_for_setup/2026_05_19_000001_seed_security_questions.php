<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = '2026-02-06 23:10:22';

        DB::table('security_questions')->upsert(
            [
                ['id' => 1, 'question' => "What is your mother's maiden name?",         'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'question' => 'What was the name of your first school?',    'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'question' => 'What is the name of your first pet?',        'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 4, 'question' => 'What city were you born in?',                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 5, 'question' => "What is your favorite childhood friend's name?", 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 6, 'question' => "What is your favorite teacher's name?",      'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 7, 'question' => 'What is your favorite food?',                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 8, 'question' => 'What was your first job title?',             'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ],
            ['id'],
            ['question', 'is_active']
        );
    }

    public function down(): void
    {
        DB::table('security_questions')->whereIn('id', range(1, 8))->delete();
    }
};
