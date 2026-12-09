<?php

namespace App\Services\Sms\Contracts;

interface SmsDriverInterface
{
    /**
     * Send an SMS message.
     *
     * @return array{success: bool, status_code: int, message: string, raw: mixed}
     */
    public function send(string $to, string $message): array;

    public function name(): string;
}
