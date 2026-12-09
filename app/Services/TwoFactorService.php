<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\BorrowerRecoveryCode;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function __construct(private readonly Google2FA $google2fa) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    public function getQrCodeUrl(Borrower $borrower, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $borrower->email ?? $borrower->phone,
            $secret,
        );
    }

    public function verifyCode(string $secret, string $code, ?string &$lastUsed = null): bool
    {
        $timestamp = $this->google2fa->verifyKeyNewer($secret, $code, $lastUsed);

        if ($timestamp !== false) {
            $lastUsed = $timestamp;
            return true;
        }

        return false;
    }

    /**
     * Generate 8 single-use recovery codes and store them (hashed) on the borrower.
     * Returns the plain-text codes to show the user once.
     */
    public function generateRecoveryCodes(Borrower $borrower): array
    {
        // Delete old codes first
        $borrower->recoveryCodes()->delete();

        $plain = [];

        for ($i = 0; $i < 8; $i++) {
            $code    = strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
            $plain[] = $code;

            BorrowerRecoveryCode::create([
                'borrower_id' => $borrower->id,
                'code'        => bcrypt($code),
            ]);
        }

        return $plain;
    }

    /**
     * Attempt to consume a recovery code. Returns true and marks it used on success.
     */
    public function consumeRecoveryCode(Borrower $borrower, string $input): bool
    {
        $input = strtoupper(trim($input));

        $record = $borrower->recoveryCodes()
            ->whereNull('used_at')
            ->get()
            ->first(fn($r) => \Illuminate\Support\Facades\Hash::check($input, $r->code));

        if (! $record) {
            return false;
        }

        $record->update(['used_at' => now()]);

        return true;
    }

    /**
     * Enable TOTP for the borrower after they have verified their first code.
     */
    public function enable(Borrower $borrower, string $secret): void
    {
        $borrower->update([
            'totp_secret'     => $secret,
            'totp_enabled_at' => now(),
        ]);
    }

    /**
     * Disable TOTP and wipe recovery codes.
     */
    public function disable(Borrower $borrower): void
    {
        $borrower->recoveryCodes()->delete();
        $borrower->update([
            'totp_secret'      => null,
            'totp_enabled_at'  => null,
            'totp_last_used_at' => null,
        ]);
    }
}
