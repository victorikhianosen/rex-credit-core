<?php

namespace App\Services\PublicLoan;

use App\Jobs\SendMailJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Proves an applicant controls the email they are applying with, before a public loan form is
 * shown or accepted. A six-digit code is emailed; five wrong guesses burn it. A verified email
 * lasts half an hour in the applicant's session, and the application is filed under it.
 */
class ContactVerifier
{
    public const CODE_TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const SESSION_MINUTES = 30;

    /** Emails a fresh code and returns it (the caller must not show it to the applicant). */
    public function send(string $email): string
    {
        $code = $this->issue($email);

        $html = view('emails.otp', [
            'title'     => 'Verification Code',
            'code'      => $code,
            'message'   => 'Use the code below to verify your identity.',
            'expiresIn' => self::CODE_TTL_MINUTES,
        ])->render();

        SendMailJob::dispatch(
            'Your Rex Credit verification code',
            $html,
            [$email],
            [],
            config('mail.from.address', 'noreply@rexcredit.com'),
            config('mail.from.name', 'Rex Credit'),
        );

        return $code;
    }

    /** Makes a fresh code for whatever it is sent to (an email address, or "phone:0803…") and remembers it; the caller delivers it. */
    public function issue(string $key): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($key), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(self::CODE_TTL_MINUTES));

        return $code;
    }

    public function check(string $email, string $code): bool
    {
        $entry = Cache::get($this->key($email));
        if (! $entry || $entry['attempts'] >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check(trim($code), $entry['hash'])) {
            $entry['attempts']++;
            Cache::put($this->key($email), $entry, now()->addMinutes(self::CODE_TTL_MINUTES));

            return false;
        }

        Cache::forget($this->key($email));

        return true;
    }

    public function remember(Request $request, string $email): void
    {
        $request->session()->put('loan_verified', ['email' => strtolower($email), 'at' => now()->timestamp]);
    }

    public function verifiedEmail(Request $request): ?string
    {
        $verified = $request->session()->get('loan_verified');
        if (! $verified || now()->timestamp - $verified['at'] > self::SESSION_MINUTES * 60) {
            return null;
        }

        return $verified['email'];
    }

    private function key(string $email): string
    {
        return 'public-loan-otp:' . sha1(strtolower(trim($email)));
    }
}
