<?php

namespace App\Services\Nfc;

use App\Models\NfcCardState;
use Illuminate\Support\Carbon;
use RuntimeException;

class NfcReplayGuard
{
    public function lockForCard(string $cardId): NfcCardState
    {
        $state = NfcCardState::where('card_id', $cardId)->lockForUpdate()->first();
        if ($state) {
            return $state;
        }

        NfcCardState::create([
            'card_id' => $cardId,
            'last_seen_at' => null,
            'last_rrn' => null,
            'last_stan' => null,
            'replay_hashes' => [],
        ]);

        return NfcCardState::where('card_id', $cardId)->lockForUpdate()->first();
    }

    public function assertNotReplay(NfcCardState $state, string $rrn, string $stan): void
    {
        $hash = $this->hash($rrn, $stan);
        $hashes = $state->replay_hashes ?? [];

        if ($state->last_rrn === $rrn && $state->last_stan === $stan) {
            throw new RuntimeException('Replay detected');
        }

        if (in_array($hash, $hashes, true)) {
            throw new RuntimeException('Replay detected');
        }

        $minInterval = (int) config('nfc.min_interval_seconds', 2);
        if ($state->last_seen_at && (int) $state->last_seen_at->diffInSeconds(Carbon::now(), true) < $minInterval) {
            throw new RuntimeException('Too many requests');
        }
    }

    public function updateState(NfcCardState $state, string $rrn, string $stan): void
    {
        $hashes = $state->replay_hashes ?? [];
        $hashes[] = $this->hash($rrn, $stan);
        $max = (int) config('nfc.replay_window', 10);
        if (count($hashes) > $max) {
            $hashes = array_slice($hashes, -$max);
        }

        $state->last_rrn = $rrn;
        $state->last_stan = $stan;
        $state->last_seen_at = Carbon::now();
        $state->replay_hashes = $hashes;
        $state->save();
    }

    private function hash(string $rrn, string $stan): string
    {
        return hash('sha256', $rrn . '|' . $stan);
    }
}
