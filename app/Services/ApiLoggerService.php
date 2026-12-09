<?php

namespace App\Services;

use App\Models\LogTrail;

class ApiLoggerService
{
    /**
     * Log any third-party API request/response
     */
    public function log(
        string $url,
        $payload = null,
        $response = null,
        string $type = 'GET',
        int $status = null,
        $userId = null,
        $Id = null
    ): LogTrail {
        return LogTrail::updateOrCreate(
            ['id' => $Id],
            [
            'user_id'  => $userId ?? (auth()->check() ? auth()->id() : null),
            'url'      => $url,
            'payload'  => is_array($payload) ? json_encode($payload) : $payload,
            'response' => is_array($response) ? json_encode($response) : $response,
            'type'     => strtoupper($type),
            'status'   => $status,
        ]);
    }
}
