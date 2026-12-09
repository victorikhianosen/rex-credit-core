<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\BorrowerSecurityQuestion;
use App\Models\SecurityQuestion;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SecurityQuestionController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $query = SecurityQuestion::query()->where('is_active', true);

        if (Schema::hasColumn('security_questions', 'company_id')) {
            $query->where(function ($q) use ($borrower) {
                $q->whereNull('company_id')
                    ->orWhere('company_id', $borrower->company_id);
            });
        }

        $questions = $query->orderBy('id')->get(['id', 'question']);
        $selected = BorrowerSecurityQuestion::where('borrower_id', $borrower->id)
            ->pluck('question_id')
            ->map(fn ($id) => (int) $id)
            ->values();

        return $this->success([
            'questions' => $questions,
            'selected_question_ids' => $selected,
        ], 'Security questions retrieved successfully');
    }

    public function store(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $requiredCount = (int) config('security_questions.required_count', 3);

        $request->validate([
            'questions' => ['required', 'array', "size:{$requiredCount}"],
            'questions.*.question_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('security_questions', 'id')->where(function ($query) use ($borrower) {
                    $query->where('is_active', true);
                    if (Schema::hasColumn('security_questions', 'company_id')) {
                        $query->where(function ($q) use ($borrower) {
                            $q->whereNull('company_id')
                                ->orWhere('company_id', $borrower->company_id);
                        });
                    }
                }),
            ],
            'questions.*.answer' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $entries = [];
        foreach ($request->input('questions', []) as $item) {
            $entries[] = [
                'borrower_id' => $borrower->id,
                'question_id' => (int) $item['question_id'],
                'answer_hash' => Hash::make((string) $item['answer']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::transaction(function () use ($borrower, $entries) {
            BorrowerSecurityQuestion::where('borrower_id', $borrower->id)->delete();
            BorrowerSecurityQuestion::insert($entries);
        });

        return $this->success([], 'Security questions saved successfully', 201);
    }
}
