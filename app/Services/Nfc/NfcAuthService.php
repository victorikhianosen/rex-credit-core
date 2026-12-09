<?php

namespace App\Services\Nfc;

use App\Models\NfcCard;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;
use RuntimeException;

class NfcAuthService
{
    public function assertCardActive(NfcCard $card): void
    {
        if ($card->status !== 'active') {
            throw new RuntimeException('Card is not active');
        }

        if ($card->locked_until && $card->locked_until->isFuture()) {
            throw new RuntimeException('Card is locked');
        }
    }

    public function verifyPin(NfcCard $card, ?string $pin, int $amount): void
    {
        $threshold = $card->pin_threshold ?? 2000;
        if ($amount < $threshold) {
            return;
        }

        if (!$pin) {
            $this->registerFailure($card);
            throw new RuntimeException('PIN required');
        }

        if (!Hash::check($pin, $card->pin_hash)) {
            $this->registerFailure($card);
            throw new RuntimeException('Invalid PIN');
        }

        $card->failed_pin_attempts = 0;
        $card->locked_until = null;
        $card->save();
    }

    private function registerFailure(NfcCard $card): void
    {
        $card->failed_pin_attempts += 1;
        $maxAttempts = (int) config('nfc.pin_max_attempts', 3);
        if ($card->failed_pin_attempts >= $maxAttempts) {
            $lockMinutes = (int) config('nfc.pin_lock_minutes', 15);
            $card->locked_until = Carbon::now()->addMinutes($lockMinutes);
        }
        $card->save();
    }
}
