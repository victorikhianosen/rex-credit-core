<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WalletBalanceBroadcaster
{
    public static function push(int|string $borrowerId, object $savings): void
    {
        $nodeUrl = rtrim(config('socket.node_url'), '/');
        $secret  = config('socket.secret');

        if (empty($nodeUrl) || empty($secret)) {
            return;
        }

        $room = "app:{$borrowerId}";

        Http::withHeaders(['X-Socket-Secret' => $secret])
            ->timeout(3)
            ->async()
            ->post("{$nodeUrl}/internal/emit", [
                'room'  => $room,
                'event' => 'wallet_balance',
                'data'  => [
                    'available_balance' => (string) $savings->available_balance,
                    'ledger_balance'    => (string) $savings->ledger_balance,
                    'currency'          => 'NGN',
                ],
            ])
            ->then(null, function ($e) use ($room) {
                Log::warning("WalletBalanceBroadcaster: failed for {$room}: " . $e->getMessage());
            });
    }
}
