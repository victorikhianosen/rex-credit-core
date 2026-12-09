<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendSocketJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 15;

    public function __construct(
        protected string  $event,
        protected array   $data,
        protected ?string $channel    = null,
        protected ?int    $companyId  = null,
        protected ?int    $borrowerId = null,
    ) {}

    public function handle(): void
    {
        $nodeUrl = rtrim((string) config('socket.node_url', ''), '/');
        $secret  = config('socket.secret', '');

        if ($nodeUrl === '' || $secret === '') {
            Log::warning('SendSocketJob: SOCKET_NODE_URL or SOCKET_SECRET not configured.');
            return;
        }

        $room = $this->channel ?: $this->resolveRoom();

        try {
            $response = Http::withHeaders(['X-Socket-Secret' => $secret])
                ->timeout(10)
                ->post("{$nodeUrl}/internal/emit", [
                    'room'  => $room,
                    'event' => $this->event,
                    'data'  => $this->data,
                ]);

            if ($response->failed()) {
                Log::warning('SendSocketJob: server returned error', [
                    'event'  => $this->event,
                    'room'   => $room,
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('SendSocketJob: emit failed', [
                'event' => $this->event,
                'room'  => $room,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendSocketJob: all attempts failed', [
            'event' => $this->event,
            'error' => $e->getMessage(),
        ]);
    }

    private function resolveRoom(): string
    {
        if ($this->borrowerId) {
            return "borrower-{$this->borrowerId}";
        }
        if ($this->companyId) {
            return "company-{$this->companyId}";
        }
        return config('socket.default_channel', 'rexmfb-channel');
    }
}
