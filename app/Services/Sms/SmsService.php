<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsDriverInterface;
use App\Services\Sms\Drivers\TermiiDriver;
use Illuminate\Support\Facades\Log;

class SmsService
{
    private static ?SmsDriverInterface $driver = null;

    public static function send(string $to, string $message): array
    {
        if (!config('services.sms.enabled', false)) {
            return ['success' => false, 'status_code' => 0, 'message' => 'SMS disabled', 'raw' => null];
        }

        try {
            return static::driver()->send($to, $message);
        } catch (\Throwable $e) {
            Log::error('SmsService: send failed', ['error' => $e->getMessage(), 'to' => $to]);
            return ['success' => false, 'status_code' => 0, 'message' => $e->getMessage(), 'raw' => null];
        }
    }

    public static function driver(): SmsDriverInterface
    {
        if (static::$driver !== null) {
            return static::$driver;
        }

        $provider = strtolower((string) config('services.sms.provider', 'termii'));

        static::$driver = match ($provider) {
            'termii' => new TermiiDriver(
                apiKey:   (string) config('services.sms.api_key', ''),
                senderId: (string) config('services.sms.sender_id', 'RexMFBank'),
                baseUrl:  (string) config('services.sms.base_url', 'https://v3.api.termii.com'),
            ),
            default => throw new \RuntimeException("Unsupported SMS provider: {$provider}"),
        };

        return static::$driver;
    }

    // Allow swapping driver at runtime (useful for testing)
    public static function setDriver(SmsDriverInterface $driver): void
    {
        static::$driver = $driver;
    }
}
