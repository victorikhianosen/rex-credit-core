<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\DeviceChangeOtp;
use Illuminate\Support\Facades\Hash;

class DeviceBindingService
{
    /**
     * Check whether the incoming device matches the registered device.
     *
     * Returns:
     *  'ok'          — device matches (or borrower has no bound device yet, auto-register)
     *  'change'      — different device detected, OTP has been sent
     *  'pending_otp' — OTP already issued for this pending device, awaiting verification
     */
    public function check(Borrower $borrower, string $deviceId, ?string $devicePlatform): string
    {
        // First-time registration — no device bound yet
        if (! $borrower->device_id) {
            $this->register($borrower, $deviceId, $devicePlatform);
            return 'ok';
        }

        // Same device
        if ($borrower->device_id === $deviceId) {
            return 'ok';
        }

        // Different device — check if OTP already sent for this pending device
        $existing = DeviceChangeOtp::where('borrower_id', $borrower->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->where('pending_device_id', $deviceId)
            ->first();

        if ($existing) {
            return 'pending_otp';
        }

        // Issue new OTP
        $this->issueChangeOtp($borrower, $deviceId, $devicePlatform);

        return 'change';
    }

    public function register(Borrower $borrower, string $deviceId, ?string $devicePlatform): void
    {
        $borrower->update([
            'device_id'           => $deviceId,
            'device_platform'     => $devicePlatform,
            'device_registered_at' => now(),
            'device_verified_at'  => now(),
        ]);
    }

    public function issueChangeOtp(Borrower $borrower, string $pendingDeviceId, ?string $pendingDevicePlatform): void
    {
        // Expire any previous pending OTPs
        DeviceChangeOtp::where('borrower_id', $borrower->id)
            ->whereNull('used_at')
            ->update(['expires_at' => now()]);

        $plain = (string) random_int(100000, 999999);

        DeviceChangeOtp::create([
            'borrower_id'             => $borrower->id,
            'otp'                     => Hash::make($plain),
            'pending_device_id'       => $pendingDeviceId,
            'pending_device_platform' => $pendingDevicePlatform,
            'expires_at'              => now()->addMinutes(10),
        ]);

        $this->sendChangeOtpEmail($borrower, $plain);
    }

    public function verifyChangeOtp(Borrower $borrower, string $otp, string $deviceId): bool
    {
        $record = DeviceChangeOtp::where('borrower_id', $borrower->id)
            ->where('pending_device_id', $deviceId)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $record) {
            return false;
        }

        if (! Hash::check($otp, $record->otp)) {
            return false;
        }

        $record->update(['used_at' => now()]);

        $this->register($borrower, $record->pending_device_id, $record->pending_device_platform);

        return true;
    }

    private function sendChangeOtpEmail(Borrower $borrower, string $otp): void
    {
        $view = view('emails.device_change_otp', [
            'name' => $borrower->name(),
            'otp'  => $otp,
        ])->render();

        tribearcSendMail(
            config('app.name') . ' - New device detected',
            $view,
            $borrower->email,
        );
    }
}
