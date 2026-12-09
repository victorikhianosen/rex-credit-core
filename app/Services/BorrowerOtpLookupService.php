<?php

namespace App\Services;

use App\Models\Borrower;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The most recent OTPs sent to a borrower that are stored in a recoverable
 * form (base64): the borrower's own email/phone OTP columns and the
 * pre_registration_otps onboarding row. Hashed OTPs (device_change_otps,
 * otp_codes, baas_otps) cannot be recovered and are not covered here.
 *
 * The borrower columns are nulled once an OTP is verified, so a used OTP only
 * survives in pre_registration_otps.
 */
class BorrowerOtpLookupService
{
    /**
     * @return array<int, array{source: string, label: string, channel: ?string, code: ?string, issued_at: ?string, expires_at: ?string, status: string}>
     */
    public function latestFor(Borrower $borrower): array
    {
        $rows = [];

        if ($borrower->email_otp) {
            $rows[] = $this->row('borrower_email_otp', 'Email OTP', 'email', $borrower->email_otp,
                $borrower->email_otp_expires_at, null, null);
        }

        if ($borrower->otp) {
            $rows[] = $this->row('borrower_otp', 'WhatsApp / Bot OTP', 'whatsapp', $borrower->otp,
                $borrower->otp_expires_at, null, null);
        }

        $pre = DB::table('pre_registration_otps')
            ->where('company_id', $borrower->company_id)
            ->where(function ($q) use ($borrower) {
                $q->where('borrower_id', $borrower->id);
                if ($borrower->email) {
                    $q->orWhere('email', $borrower->email);
                }
                if ($borrower->phone) {
                    $q->orWhere('phone', $borrower->phone);
                }
            })
            ->where('otp', '!=', '')
            ->orderByDesc('updated_at')
            ->first();

        if ($pre) {
            $rows[] = $this->row('pre_registration_otp', 'Onboarding OTP', $pre->channel ?: 'email', $pre->otp,
                $pre->expires_at ? \Carbon\Carbon::parse($pre->expires_at) : null,
                $pre->verified_at ? \Carbon\Carbon::parse($pre->verified_at) : null,
                $pre->updated_at ? \Carbon\Carbon::parse($pre->updated_at) : null);
        }

        usort($rows, fn ($a, $b) => strcmp((string) $b['issued_at'], (string) $a['issued_at']));

        return $rows;
    }

    /** base64 of a 4-8 digit code; a bare digit string (legacy rows) is returned as is. */
    public function decode(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }

        $decoded = base64_decode($stored, true);
        if ($decoded !== false && preg_match('/^\d{4,8}$/', $decoded)) {
            return $decoded;
        }

        return preg_match('/^\d{4,8}$/', $stored) ? $stored : null;
    }

    private function row(string $source, string $label, ?string $channel, string $stored, ?CarbonInterface $expiresAt, ?CarbonInterface $usedAt, ?CarbonInterface $issuedAt): array
    {
        // Without a stored issue time, derive it from the TTL-based expiry (5 min).
        $issuedAt ??= $expiresAt?->copy()->subMinutes(5);

        $status = $usedAt ? 'used' : (($expiresAt && $expiresAt->isPast()) ? 'expired' : 'active');

        return [
            'source' => $source,
            'label' => $label,
            'channel' => $channel,
            'code' => $this->decode($stored),
            'issued_at' => $issuedAt?->toDateTimeString(),
            'expires_at' => $expiresAt?->toDateTimeString(),
            'status' => $status,
        ];
    }
}
