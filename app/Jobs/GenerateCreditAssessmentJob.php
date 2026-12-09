<?php

namespace App\Jobs;

use App\Models\LoanApplication;
use App\Services\CreditAi\MemoPipeline;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Generates a credit assessment in the background — used where nobody is
 * waiting for it (the public business application form), so a submission no
 * longer blocks on, or pays for, an LLM call while the applicant waits.
 */
class GenerateCreditAssessmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;
    public int $tries = 2;
    public int $backoff = 120;

    public function __construct(public int $loanApplicationId)
    {
    }

    public function handle(MemoPipeline $pipeline): void
    {
        $application = LoanApplication::withoutGlobalScopes()->find($this->loanApplicationId);
        if (! $application || ! config('credit_ai.enabled')) {
            return;
        }

        $result = $pipeline->run($application);
        Log::info('Credit AI: assessment generated in background', [
            'loan_application_id' => $application->id,
            'assessment_id' => $result['assessment_id'] ?? null,
        ]);
    }
}
