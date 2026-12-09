<?php

namespace App\Services\CreditAi;

use Illuminate\Support\Facades\DB;

/**
 * Training data for an optional fine-tune of the memo writer: for each
 * application a credit officer finished with (edited or rated well), the
 * prompt the model saw and the officer-approved final memo, as chat JSONL.
 *
 * Fine-tuning teaches house style and judgment patterns. It does not teach
 * default risk — the statistical model does that.
 */
final class FineTuneExporter
{
    /** @return int lines written */
    public function export(string $path, ?int $companyId = null, int $minRating = 4): int
    {
        $applications = DB::table('credit_assessments')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where(function ($q) use ($minRating) {
                $q->where('kind', 'officer_edit')
                    ->orWhereIn('id', DB::table('credit_feedback')->groupBy('assessment_id')->havingRaw('AVG(rating) >= ?', [$minRating])->select('assessment_id'));
            })
            ->distinct()
            ->pluck('loan_application_id');

        $handle = fopen($path, 'w');
        $lines = 0;
        foreach ($applications as $applicationId) {
            $versions = DB::table('credit_assessments')->where('loan_application_id', $applicationId)->orderBy('version')->get();
            $source = $versions->where('kind', 'ai')->last();
            $final = $versions->last();
            if (! $source || ! $source->input_snapshot || ! $final->raw_memo) {
                continue;
            }

            fwrite($handle, json_encode(['messages' => [
                ['role' => 'system', 'content' => MemoPrompt::SYSTEM],
                ['role' => 'user', 'content' => $source->input_snapshot],
                ['role' => 'assistant', 'content' => $final->raw_memo],
            ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
            $lines++;
        }
        fclose($handle);

        return $lines;
    }
}
