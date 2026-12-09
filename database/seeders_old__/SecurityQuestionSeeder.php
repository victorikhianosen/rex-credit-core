<?php

namespace Database\Seeders;

use App\Models\SecurityQuestion;
use Illuminate\Database\Seeder;

class SecurityQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $questions = [
            "What is your mother's maiden name?",
            'What was the name of your first school?',
            'What is the name of your first pet?',
            'What city were you born in?',
            "What is your favorite childhood friend's name?",
            "What is your favorite teacher's name?",
            'What is your favorite food?',
            'What was your first job title?',
        ];

        foreach ($questions as $question) {
            SecurityQuestion::firstOrCreate(
                ['question' => $question],
                ['is_active' => true]
            );
        }
    }
}
