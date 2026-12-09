<?php

namespace App\Services\CreditAi;

use App\Models\Approval;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Records each approval step (the existing `approvals` log) as a credit
 * decision linked to the AI assessment the officer was looking at, and
 * whether the officer agreed with it. Disagreements carry the override reason
 * picked on the application page (ai_override_reason / ai_override_note).
 *
 * Over time this answers the question that matters: when officers overrode
 * the AI, who turned out to be right?
 */
final class DecisionRecorder
{
    public function record(Approval $approval): void
    {
        try {
            $application = DB::table('loan_applications')->where('id', $approval->loan_application_id)->first(['id', 'company_id']);
            if (! $application) {
                return;
            }

            $assessment = DB::table('credit_assessments')
                ->where('loan_application_id', $application->id)
                ->where('kind', 'ai')
                ->orderByDesc('version')
                ->first(['id', 'risk']);
            $risk = $assessment ? (json_decode((string) $assessment->risk, true) ?: []) : [];
            $aiRecommendation = $risk['recommendation'] ?? null;

            $decision = match ($approval->status) {
                'approved' => 'approve',
                'rejected' => 'decline',
                'update_required' => 'refer',
                default => (string) $approval->status,
            };

            $request = request();
            $reason = $request?->input('ai_override_reason');
            $staff = $approval->user_id ? DB::table('staffs')->where('user_id', $approval->user_id)->first(['role_id']) : null;
            $stage = $staff ? DB::table('roles')->where('id', $staff->role_id)->value('role_name') : null;

            DB::table('credit_decisions')->insert([
                'company_id' => $application->company_id,
                'loan_application_id' => $application->id,
                'approval_id' => $approval->id,
                'assessment_id' => $assessment->id ?? null,
                'stage' => $stage,
                'decision' => $decision,
                'amount' => $approval->amount,
                'tenor' => $approval->tenor,
                'ai_recommendation' => $aiRecommendation,
                'ai_grade' => $risk['grade'] ?? null,
                'agrees_with_ai' => self::agrees($decision, $aiRecommendation),
                'override_reason' => array_key_exists((string) $reason, (array) config('credit_ai.override_reasons')) ? $reason : null,
                'override_note' => $request?->input('ai_override_note') ? mb_substr((string) $request->input('ai_override_note'), 0, 2000) : null,
                'decided_by' => $approval->user_id,
                'decided_at' => $approval->datetime ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Never let learning-data capture break an approval.
            Log::warning('Credit AI: could not record decision', ['approval_id' => $approval->id, 'error' => $e->getMessage()]);
        }
    }

    public static function agrees(string $decision, ?string $aiRecommendation): ?bool
    {
        if ($aiRecommendation === null || ! in_array($decision, ['approve', 'decline'], true)) {
            return null;
        }

        return $decision === 'decline'
            ? $aiRecommendation === RiskEngine::DECLINE
            : $aiRecommendation !== RiskEngine::DECLINE;
    }
}
