<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendOneSignalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 30;

    public function __construct(
        protected array  $playerIds,
        protected string $message,
        protected string $url      = '',
        protected string $appId    = '',
        protected string $apiKey   = '',
    ) {}

    public function handle(): void
    {
        $playerIds = array_values(array_filter($this->playerIds));
        if (empty($playerIds)) {
            return;
        }

        $appId  = $this->appId  ?: (string) config('services.onesignal.app_id', '');
        $apiKey = $this->apiKey ?: (string) config('services.onesignal.api_key', '');

        try {
            $body = array_filter([
                'app_id'             => $appId,
                'contents'           => ['en' => $this->message],
                'include_player_ids' => $playerIds,
                'url'                => $this->url ?: null,
            ]);

            $response = Http::withHeaders([
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $apiKey,
            ])->timeout(15)->post('https://api.onesignal.com/notifications', $body);

            if ($response->failed()) {
                Log::warning('SendOneSignalJob: non-2xx response', [
                    'status'     => $response->status(),
                    'player_ids' => $playerIds,
                ]);
            } else {
                Log::info('SendOneSignalJob: sent', ['count' => count($playerIds)]);
            }
        } catch (\Throwable $e) {
            Log::error('SendOneSignalJob: failed', ['error' => $e->getMessage()]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendOneSignalJob: all attempts failed', ['error' => $e->getMessage()]);
    }
}
