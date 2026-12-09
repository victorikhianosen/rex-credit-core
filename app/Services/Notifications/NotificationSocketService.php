<?php

namespace App\Services\Notifications;

use App\Jobs\SendSocketJob;

class NotificationSocketService
{
    public function emit(string $event, array $data, ?string $channel = null, ?int $companyId = null, ?int $borrowerId = null): void
    {
        SendSocketJob::dispatch($event, $data, $channel, $companyId, $borrowerId);
    }

    public function emitMulti(string $event, array $data, array $channels): void
    {
        foreach ($channels as $channel) {
            SendSocketJob::dispatch($event, $data, $channel);
        }
    }
}
