<?php

namespace App\Services\Bot;

use App\Models\BotUsageLog;
use Illuminate\Support\Facades\Log;

class BotUsageGuardService
{
    /**
     * Kept for backwards-compatibility — no longer blocks anyone.
     * Returns null always; escalation is handled inline via recordDrift().
     */
    public function checkGate(string $identifier): ?string
    {
        return null;
    }

    /**
     * Record that a message was received. Creates the log row on first contact.
     */
    public function recordMessage(string $identifier, ?int $borrowerId = null): void
    {
        $log = BotUsageLog::firstOrCreate(
            ['identifier' => $identifier],
            [
                'borrower_id'             => $borrowerId,
                'window_start'            => now(),
                'message_count'           => 0,
                'drift_count'             => 0,
                'consecutive_drift_count' => 0,
                'tokens_used'             => 0,
            ]
        );

        $log->message_count++;

        if ($borrowerId && ! $log->borrower_id) {
            $log->borrower_id = $borrowerId;
        }

        $log->save();
    }

    /**
     * Record a drift event and return the appropriate warm redirect message.
     *
     * - Level 1–2 : friendly redirect with personality
     * - Level 3   : redirect + human support link offered
     * - Level 4+  : every reply includes the support link (never blocks)
     *
     * The consecutive counter resets whenever resetDrift() is called
     * (i.e. when the user successfully completes a banking action).
     */
    public function recordDrift(string $identifier): string
    {
        $log = BotUsageLog::where('identifier', $identifier)->first();

        if (! $log) {
            return $this->buildDriftReply(1);
        }

        $log->drift_count++;
        $log->consecutive_drift_count++;
        $log->save();

        Log::info('BotUsageGuard: drift recorded', [
            'identifier'             => $identifier,
            'consecutive_drift'      => $log->consecutive_drift_count,
            'total_drift'            => $log->drift_count,
        ]);

        return $this->buildDriftReply($log->consecutive_drift_count);
    }

    /**
     * Call this after any successful banking action dispatch.
     * Resets the consecutive drift counter so the user starts fresh —
     * past off-topic messages don't penalise them forever.
     */
    public function resetDrift(string $identifier): void
    {
        $log = BotUsageLog::where('identifier', $identifier)->first();

        if (! $log || $log->consecutive_drift_count === 0) {
            return;
        }

        $log->consecutive_drift_count = 0;
        $log->save();

        Log::info('BotUsageGuard: consecutive drift reset after banking action', [
            'identifier' => $identifier,
        ]);
    }

    /**
     * Add to the running token count (kept for analytics/monitoring).
     */
    public function recordTokens(string $identifier, int $tokens): void
    {
        if ($tokens <= 0) {
            return;
        }

        $log = BotUsageLog::where('identifier', $identifier)->first();

        if (! $log) {
            return;
        }

        $log->tokens_used += $tokens;
        $log->save();
    }

    /**
     * Quick rule-based check for obvious off-topic messages (no OpenAI call needed).
     */
    public function isOffTopic(string $text): bool
    {
        $normalized = strtolower(trim($text));

        foreach (config('bot_guard.off_topic_patterns', []) as $pattern) {
            if (str_contains($normalized, strtolower((string) $pattern))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether the message signals frustration with the bank/app.
     * Frustration is NOT off-topic — it's a banking signal that deserves empathy.
     */
    public function isFrustration(string $text): bool
    {
        $normalized = strtolower(trim($text));

        foreach (config('bot_guard.frustration_patterns', []) as $pattern) {
            if (str_contains($normalized, strtolower((string) $pattern))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return the empathetic frustration reply with the support link injected.
     */
    public function frustrationReply(): string
    {
        $template = config('bot_guard.frustration_reply', "I'm sorry to hear that. Our support team can help: :support_link:");
        return str_replace(':support_link:', $this->buildSupportLink(), $template);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function buildDriftReply(int $consecutiveCount): string
    {
        $threshold = config('bot_guard.escalation_threshold', 3);
        $replies   = config('bot_guard.drift_replies', []);

        if ($consecutiveCount > $threshold) {
            $template = config('bot_guard.escalation_reply', "Our support team can help: :support_link:");
            return str_replace(':support_link:', $this->buildSupportLink(), $template);
        }

        $key      = min($consecutiveCount, max(array_keys($replies)));
        $template = $replies[$key] ?? end($replies);

        return str_replace(':support_link:', $this->buildSupportLink(), (string) $template);
    }

    /**
     * Build a WhatsApp click-to-chat URL from the configured support phone.
     * Accepts Nigerian local (07030...) or international (2347030...) formats.
     */
    private function buildSupportLink(): string
    {
        $phone  = (string) config('bot_guard.support_phone', '07030674035');
        $digits = preg_replace('/\D/', '', $phone);

        // Convert Nigerian local 0XXXXXXXXXX → 234XXXXXXXXXX
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '234' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits;
    }
}
