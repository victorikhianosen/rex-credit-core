<?php

namespace App\Services\Nfc;

use App\Models\NfcCard;
use App\Models\NfcToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Illuminate\Support\Facades\DB;

class NfcCardService
{
    private const LABEL = 'REX';
    private const VERSION = 1;

    public function issueCard(int $customerId, string $pin, int $pinThreshold = 2000): array
    {
        //check if customer already has an active card
        $existingCard = NfcCard::where('customer_id', $customerId)->where('status', 'active')
            ->first();
        if ($existingCard) {
            throw new RuntimeException('Customer already has an active NFC card');
        }

        $cardId = $this->generateCardId();
        $pinHash = Hash::driver('argon2id')->make($pin);

        $card = NfcCard::create([
            'customer_id' => $customerId,
            'card_id' => $cardId,
            'status' => 'active',
            'pin_hash' => $pinHash,
            'pin_threshold' => $pinThreshold,
            'failed_pin_attempts' => 0,
        ]);

        return [
            'card_id' => $card->card_id,
            'payload_text' => $this->encryptPayload($this->buildPayload($card)),
        ];
    }

    public function getNFCcardByCardId(string $cardId): ?array
    {
        $card = NfcCard::where('card_id', $cardId)->first();
        if (!$card) {
            return null;
        }

        $tokens = NfcToken::where('card_id', $cardId)->get();

        return [
            'card_id' => $card->card_id,
            "customer" => $card->customer_id,
            'payload_text' => $this->encryptPayload($this->buildPayload($card, $tokens->toArray())),
        ];
    }

    public function rotateCard(string $cardId): array
    {
        $card = NfcCard::where('card_id', $cardId)->first();
        if (!$card) {
            throw new RuntimeException('Card not found');
        }

        $card->status = 'revoked';
        $card->save();

        $newCardId = $this->generateCardId();
        $newCard = NfcCard::create([
            'customer_id' => $card->customer_id,
            'card_id' => $newCardId,
            'status' => 'active',
            'pin_hash' => $card->pin_hash,
            'pin_threshold' => $card->pin_threshold,
            'failed_pin_attempts' => 0,
            'balance' => $card->balance,
        ]);

        return [
            'card_id' => $newCard->card_id,
            'payload_text' => $this->encryptPayload($this->buildPayload($newCard)),
        ];
    }



    public function BuyTokens(int $customerId, string $cardId, int $amount): array
    {
        $card = NfcCard::where("card_id", $cardId)->first();
        if (!$card) {
            throw new RuntimeException('Card not found');
        }

        if ($amount <= 0) {
            throw new RuntimeException('Invalid amount');
        }

        // Convert to integer naira (or kobo-safe if needed)
        $amount = (int) round($amount);

        /**
         * Denominations (DESC order for greedy generation)
         * Includes small units for exact matching
         */

        $denominations = [
            100,
            50,
            20,
            10
        ];

        if ($amount < 1000) {
            $denominations = [
                20,
                10
            ];
        }

        $remaining = $amount;
        $tokens = [];

        foreach ($denominations as $denom) {
            if ($remaining <= 0) break;

            $count = intdiv($remaining, $denom);

            if ($count > 0) {
                for ($i = 0; $i < $count; $i++) {

                    // cryptographic token material
                    $raw = Str::uuid()->toString() . '|' . $cardId . '|' . $denom . '|' . microtime(true);
                    $cryptoToken = hash('sha256', $raw);

                    $tokens[] = [
                        'token' => $cryptoToken,
                        'amount' => $denom,
                        'card_id' => $cardId,
                        'user_id' => $customerId,
                        'status' => 'ACTIVE',
                        'issuer' => 'DANFO_POS_CORE',
                        'signature' => hash_hmac('sha256', $cryptoToken, config('app.key')),
                        'issued_device_id' => request()->header('X-DEVICE-ID'),
                        'issued_at' => now(),
                    ];
                }

                $remaining -= $count * $denom;
            }
        }

        if ($remaining !== 0) {
            // Should never happen because 1-naira exists
            throw new RuntimeException('Tokenization failed: unmatched amount');
        }

        DB::transaction(function () use ($tokens, $card, $amount) {
            foreach ($tokens as $token) {
                DB::table('nfc_tokens')->insert([
                    'token'            => $token['token'],
                    'amount'           => $token['amount'],
                    'card_id'          => $token['card_id'],
                    'user_id'          => $token['user_id'],
                    'status'           => $token['status'],
                    'issuer'           => $token['issuer'],
                    'signature'        => $token['signature'],
                    'issued_device_id' => $token['issued_device_id'],
                    'issued_at'        => $token['issued_at'],
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            $card->balance += $amount;
            $card->save();
        });


        return $tokens;
    }


    private function generateCardId(): string
    {
        $attempts = 0;
        do {
            $attempts++;
            $cardId = bin2hex(random_bytes(16));
        } while (NfcCard::where('card_id', $cardId)->exists() && $attempts < 5);

        if (NfcCard::where('card_id', $cardId)->exists()) {
            throw new RuntimeException('Unable to generate unique card ID');
        }

        return strtolower($cardId);
    }

    private function buildPayload(NfcCard $card, array $tokens = []): array
    {
        $base = sprintf('%s|v%d|%s', self::LABEL, self::VERSION, $card->card_id);
        $crc = $this->calculateCrc16($base);
        return [
            'card_id' => $base . '|' . $crc,
            "balance" => $card->balance,
            'tokens' => $tokens
        ];
    }


    private function calculateCrc16(string $input): string
    {
        $crc = 0xFFFF;
        $bytes = unpack('C*', $input);

        foreach ($bytes as $byte) {
            $crc ^= ($byte << 8);
            for ($i = 0; $i < 8; $i++) {
                if ($crc & 0x8000) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }


    public function parsePayload(string $payload): array
    {
        $parts = explode('|', $payload);

        if (count($parts) !== 4) {
            throw new RuntimeException('Invalid payload format');
        }

        [$label, $version, $cardId, $crc] = $parts;

        // Rebuild base string
        $base = $label . '|' . $version . '|' . $cardId;

        // Recalculate CRC
        $calculatedCrc = $this->calculateCrc16($base);

        if ($calculatedCrc !== $crc) {
            throw new RuntimeException('CRC validation failed — payload tampered');
        }

        return [
            'label' => $label,
            'version' => $version,
            'card_id' => $cardId,
            'crc' => $crc,
            'valid' => true
        ];
    }


    protected function encryptPayload($data)
    {
        // return $data;
        if ($data === null) {
            return null;
        }
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);

        $encrypted = openssl_encrypt(
            $json,
            'AES-256-CBC',
            config('nfc.encryption_key'),
            OPENSSL_RAW_DATA,
            config('nfc.iv')
        );

        return base64_encode($encrypted);
    }
}
