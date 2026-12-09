<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\Contracts\SmsDriverInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TermiiDriver implements SmsDriverInterface
{
    public function __construct(
        private string $apiKey,
        private string $senderId,
        private string $baseUrl = 'https://v3.api.termii.com',
    ) {}

    public function name(): string
    {
        return 'termii';
    }

    public function send(string $to, string $message): array
    {
        $to = $this->normalizePhone($to);

        $response = Http::timeout(15)->post("{$this->baseUrl}/api/sms/send", [
            'to'      => $to,
            'from'    => $this->senderId,
            'sms'     => $message,
            'type'    => 'plain',
            'channel' => 'dnd',
            'api_key' => $this->apiKey,
        ]);

        $body = $response->json();
        $success = $response->successful() && ($body['code'] ?? '') === 'ok';

        Log::info('TermiiDriver: send', [
            'to'          => $to,
            'status_code' => $response->status(),
            'response'    => $body,
        ]);

        return [
            'success'     => $success,
            'status_code' => $response->status(),
            'message'     => $body['message'] ?? ($success ? 'Sent' : 'Failed'),
            'raw'         => $body,
        ];
    }

    // Termii expects international format without +: 2348012345678
    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);

        if (str_starts_with($phone, '0') && strlen($phone) === 11) {
            return '234' . substr($phone, 1);
        }

        return $phone;
    }
}
