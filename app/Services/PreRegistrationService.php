<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\PreRegistrationOtp;
use Illuminate\Support\Facades\Log;

/**
 * Shared pre-registration logic across all channels (mobile, WhatsApp, InApp).
 *
 * Responsibilities:
 *   - Find / create pending registration records
 *   - Advance step markers
 *   - Duplicate detection (borrowers table + completed pre-reg rows)
 *   - Email OTP generation and verification (pre-borrower phase)
 *   - Restore bot session data from a saved record
 */
class PreRegistrationService
{
    // ── Lookup ────────────────────────────────────────────────────────────────

    /**
     * Find the most-recent pending (incomplete) registration for a phone or email.
     * Matches on either identifier independently.
     */
    public function findPending(?string $phone, ?string $email, int $companyId): ?PreRegistrationOtp
    {
        if (! $phone && ! $email) {
            return null;
        }

        $query = PreRegistrationOtp::where('company_id', $companyId)->pending();

        if ($phone && $email) {
            $query->where(fn ($q) => $q->where('phone', $phone)->orWhere('email', $email));
        } elseif ($phone) {
            $query->where('phone', $phone);
        } else {
            $query->where('email', $email);
        }

        return $query->latest()->first();
    }

    /**
     * True when a borrower account already exists for this phone or email,
     * OR when a completed pre_registration_otps row exists (belt-and-suspenders
     * for cases where the borrower row is missing but the intent was fulfilled).
     */
    public function isFullyRegistered(?string $phone, ?string $email, int $companyId): bool
    {
        if (! $phone && ! $email) {
            return false;
        }

        $borrowerQ = Borrower::withoutGlobalScopes()->where('company_id', $companyId);
        $preRegQ   = PreRegistrationOtp::where('company_id', $companyId)->completed();

        if ($phone && $email) {
            $match = fn ($q) => $q->where('phone', $phone)->orWhere('email', $email);
            return $borrowerQ->where($match)->exists()
                || $preRegQ->where($match)->exists();
        }

        if ($phone) {
            return $borrowerQ->where('phone', $phone)->exists()
                || $preRegQ->where('phone', $phone)->exists();
        }

        return $borrowerQ->where('email', $email)->exists()
            || $preRegQ->where('email', $email)->exists();
    }

    // ── Step management ───────────────────────────────────────────────────────

    public function advanceStep(PreRegistrationOtp $record, string $step, array $fields = []): void
    {
        $record->update(array_merge(['step' => $step], $fields));
    }

    public function markComplete(PreRegistrationOtp $record, int $borrowerId): void
    {
        $record->update([
            'step'         => 'complete',
            'completed_at' => now(),
            'borrower_id'  => $borrowerId,
        ]);
    }

    // ── Bot helpers ───────────────────────────────────────────────────────────

    /**
     * Create a fresh pre-registration record for a bot channel.
     */
    public function createForBot(string $phone, string $channel, int $companyId, int $botConversationId): PreRegistrationOtp
    {
        return PreRegistrationOtp::create([
            'company_id'          => $companyId,
            'phone'               => $phone,
            'channel'             => $channel,
            'step'                => 'started',
            'email'               => '',
            'otp'                 => '',
            'expires_at'          => now()->addDays(7),
            'bot_conversation_id' => $botConversationId,
        ]);
    }

    /**
     * Return an array shaped like bot_conversations.pending_data so the
     * orchestrator can resume field collection from a saved record.
     */
    public function restoreBotSession(PreRegistrationOtp $record): array
    {
        $data = [];

        foreach (['email', 'first_name', 'last_name', 'dob', 'id_type', 'id_value', 'passport_media_id'] as $field) {
            if (! empty($record->$field)) {
                $data[$field] = $record->$field; // id_value decrypted by SafeEncrypted cast
            }
        }

        return $data;
    }

    // ── Email OTP (pre-borrower) ──────────────────────────────────────────────

    /**
     * Generate a 6-digit OTP, store it on the record, and send to the email.
     * Used by the bot channel where no Borrower model exists yet.
     */
    public function sendEmailOtp(PreRegistrationOtp $record): void
    {
        $otp = random_int(100000, 999999);

        $record->update([
            'otp'         => base64_encode((string) $otp),
            'expires_at'  => now()->addMinutes(10),
            'verified_at' => null,
            'step'        => 'otp_sent',
        ]);

        $msg  = "Use this code to verify your email address: *{$otp}*";
        $msg .= "\n\nThis code expires in 10 minutes.";
        $msg .= "\n\nIf you did not request this, please ignore this message.";

        $view = view('emails.generic', ['msg' => $msg]);
        tribearcSendMail(config('app.name') . ' - Verify your email', $view, $record->email);

        Log::info('PreRegistrationService: email OTP sent', [
            'email'      => $record->email,
            'company_id' => $record->company_id,
        ]);
    }

    /**
     * Verify a 6-digit OTP against the stored value on the record.
     *
     * Returns true on match; false on wrong code; throws \RuntimeException on expiry.
     */
    public function verifyEmailOtp(PreRegistrationOtp $record, string $code): bool
    {
        if (! $record->expires_at || now()->greaterThan($record->expires_at)) {
            throw new \RuntimeException('OTP has expired. Type *resend* to get a new code.');
        }

        $expected = (string) base64_decode((string) $record->otp);

        if (preg_replace('/\D/', '', $code) !== $expected) {
            return false;
        }

        $record->update([
            'verified_at' => now(),
            'step'        => 'otp_verified',
        ]);

        return true;
    }
}
