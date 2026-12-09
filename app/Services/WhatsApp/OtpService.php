<?php

namespace App\Services\WhatsApp;

use App\Models\Borrower;
use Illuminate\Support\Facades\Log;

class OtpService
{
    private const OTP_TTL_MINUTES  = 5;
    private const MAX_ATTEMPTS     = 3;
    private const ATTEMPT_CACHE_TTL = 600; // 10 min in seconds

    /**
     * Generate a 6-digit OTP, store it on the borrower, and send it to their email.
     * Matches the existing base64_encode pattern used by RegistrationController.
     */
    public function generateAndSend(Borrower $borrower, string $purpose = 'transaction'): bool
    {
        $otp = random_int(100000, 999999);

        $borrower->otp            = base64_encode($otp);
        $borrower->otp_expires_at = now()->addMinutes(self::OTP_TTL_MINUTES);
        $borrower->save();

        cache()->forget('otp_attempts_' . $borrower->id);

        return $this->sendEmail($borrower, (string) $otp, $purpose);
    }

    /**
     * Verify an OTP submitted by the user.
     * Returns true on success, false on wrong code.
     * Throws \RuntimeException if expired or brute-forced.
     */
    public function verify(Borrower $borrower, string $submittedCode): bool
    {
        // Brute-force guard
        $cacheKey = 'otp_attempts_' . $borrower->id;
        $attempts = cache()->get($cacheKey, 0);

        if ($attempts >= self::MAX_ATTEMPTS) {
            // Clear the OTP to force a resend
            $borrower->otp            = null;
            $borrower->otp_expires_at = null;
            $borrower->save();
            cache()->forget($cacheKey);

            throw new \RuntimeException('Too many incorrect attempts. Please request a new code.');
        }

        // Expired check
        if (! $borrower->otp_expires_at || now()->greaterThan($borrower->otp_expires_at)) {
            throw new \RuntimeException('Your code has expired. Please request a new one.');
        }

        $expected = (string) base64_decode($borrower->otp ?? '');

        if ($submittedCode !== $expected) {
            cache()->put($cacheKey, $attempts + 1, self::ATTEMPT_CACHE_TTL);
            return false;
        }

        // Success — clear OTP and reset attempt counter
        $borrower->otp            = null;
        $borrower->otp_expires_at = null;
        $borrower->save();
        cache()->forget($cacheKey);

        return true;
    }

    /**
     * Clear any pending OTP on the borrower (e.g. user cancelled).
     */
    public function clear(Borrower $borrower): void
    {
        $borrower->otp            = null;
        $borrower->otp_expires_at = null;
        $borrower->save();
    }

    // -------------------------------------------------------------------------

    private function sendEmail(Borrower $borrower, string $otp, string $purpose): bool
    {
        $purposeLabel = match ($purpose) {
            'register'    => 'complete your registration',
            'send_money'  => 'authorise your transfer',
            'buy_airtime' => 'authorise your airtime purchase',
            'buy_data'    => 'authorise your data purchase',
            default       => 'authorise your transaction',
        };

        $msg  = "Your Rex MFBank verification code is: <strong>{$otp}</strong><br><br>";
        $msg .= "Use this code to {$purposeLabel}. It expires in " . self::OTP_TTL_MINUTES . " minutes.<br><br>";
        $msg .= "If you did not initiate this, please ignore this message.";

        try {
            $view = view('emails.generic', ['msg' => $msg]);
            tribearcSendMail('Rex MFBank — Your verification code', $view, $borrower->email);
            return true;
        } catch (\Throwable $e) {
            Log::error('OtpService: failed to send email', [
                'borrower_id' => $borrower->id,
                'error'       => $e->getMessage(),
            ]);
            return false;
        }
    }
}
