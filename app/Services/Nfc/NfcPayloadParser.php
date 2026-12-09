<?php

namespace App\Services\Nfc;

use Illuminate\Validation\ValidationException;

class NfcPayloadParser
{
    public function parse(string $payload): array
    {
        $parts = array_map('trim', explode('|', $payload));
        if (count($parts) < 3) {
            throw ValidationException::withMessages([
                'card_payload' => ['Invalid NFC payload format.'],
            ]);
        }

        [$label, $version, $cardId] = $parts;
        if ($label !== 'REX') {
            throw ValidationException::withMessages([
                'card_payload' => ['Invalid NFC label.'],
            ]);
        }

        if ($version !== 'v1') {
            throw ValidationException::withMessages([
                'card_payload' => ['Unsupported NFC version.'],
            ]);
        }

        if (!ctype_xdigit($cardId) || strlen($cardId) !== 32) {
            throw ValidationException::withMessages([
                'card_payload' => ['Invalid card ID.'],
            ]);
        }

        if (count($parts) === 4) {
            $crc = strtoupper($parts[3]);
            $expected = $this->calculateCrc16($label . '|' . $version . '|' . $cardId);
            if ($crc !== $expected) {
                throw ValidationException::withMessages([
                    'card_payload' => ['CRC check failed.'],
                ]);
            }
        }

        return [
            'card_id' => strtolower($cardId),
            'label' => $label,
            'version' => $version,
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
}
