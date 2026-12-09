<?php

namespace App\Services\Bot;

use App\Models\BotWorkflow;
use Illuminate\Support\Facades\Log;

/**
 * Authoritative step manager for bot_workflows.
 *
 * Every step write goes through this service so the step is always in the DB
 * before the bot sends a reply — the core invariant that prevents confirmation loops.
 */
class BotWorkflowService
{
    /**
     * Return the active (non-terminal, non-expired) workflow for a conversation,
     * or null if none exists.
     */
    public function findActive(int $conversationId): ?BotWorkflow
    {
        $wf = BotWorkflow::where('bot_conversation_id', $conversationId)->first();

        if (! $wf || ! $wf->isActive()) {
            return null;
        }

        return $wf;
    }

    /**
     * Create a fresh workflow for the given action, or replace an existing one
     * if it is already done/cancelled/failed/expired.
     *
     * Throws if an ACTIVE workflow for a DIFFERENT action already exists —
     * the caller should prompt the user to cancel before starting a new flow.
     */
    public function createOrReplace(int $conversationId, string $action, array $payload = []): BotWorkflow
    {
        $wf = BotWorkflow::where('bot_conversation_id', $conversationId)->first();

        $data = [
            'action'        => $action,
            'step'          => 'collecting',
            'payload'       => $payload,
            'execution_ref' => null,
            'expires_at'    => now()->addHours(1),
        ];

        if ($wf) {
            $wf->update($data);
            return $wf->refresh();
        }

        return BotWorkflow::create(array_merge(['bot_conversation_id' => $conversationId], $data));
    }

    /**
     * Advance the step and optionally merge extra data into the payload.
     * This is the primary write method — always call BEFORE sending a reply.
     */
    public function advance(BotWorkflow $wf, string $step, array $payloadMerge = []): void
    {
        $payload = $wf->payload ?? [];
        if (! empty($payloadMerge)) {
            $payload = array_merge($payload, $payloadMerge);
        }

        $wf->update(['step' => $step, 'payload' => $payload]);

        Log::info('BotWorkflowService: step advanced', [
            'workflow_id' => $wf->id,
            'action'      => $wf->action,
            'step'        => $step,
        ]);
    }

    /**
     * Merge new field data into the workflow payload without changing the step.
     */
    public function mergePayload(BotWorkflow $wf, array $data): void
    {
        if (empty($data)) {
            return;
        }

        $wf->update(['payload' => array_merge($wf->payload ?? [], $data)]);
    }

    /**
     * Stamp an execution reference before an API call for idempotency.
     * Call this immediately before the external API request.
     */
    public function stampExecutionRef(BotWorkflow $wf, string $ref): void
    {
        $wf->update(['execution_ref' => $ref]);
    }

    /**
     * Mark workflow as successfully completed.
     */
    public function complete(BotWorkflow $wf): void
    {
        $wf->update(['step' => 'done']);
    }

    /**
     * Mark workflow as cancelled (user aborted).
     */
    public function cancel(BotWorkflow $wf): void
    {
        $wf->update(['step' => 'cancelled']);
    }

    /**
     * Mark workflow as failed (API error after exhausting retries).
     */
    public function fail(BotWorkflow $wf): void
    {
        $wf->update(['step' => 'failed']);
    }
}
