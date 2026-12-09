<?php

namespace App\Services\WhatsApp;

use App\Models\BotConversation;
use App\Services\Bot\Enums\BotChannel;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class ConversationSessionService
{
    private const SESSION_TTL_MINUTES = 30;
    private const MAX_HISTORY_PAIRS   = 10;

    /**
     * Load an active session for the phone number, or create a fresh one.
     * Expired sessions are reset to idle automatically.
     */
    public function getOrCreate(string $phone): BotConversation
    {
        $cached = $this->cacheStore()->get($this->cacheKey($phone));
        if (is_array($cached)) {
            $expiresAt = isset($cached['expires_at']) ? Carbon::parse($cached['expires_at']) : null;
            if (!$expiresAt || $expiresAt->isFuture()) {
                return $this->hydrateSession($cached);
            }

            $this->cacheStore()->forget($this->cacheKey($phone));
        }

        $session = BotConversation::where('phone', $phone)->first();

        if (! $session) {
            $session = BotConversation::create([
                'phone'        => $phone,
                'channel'      => BotChannel::fromIdentifier($phone)->value,
                'state'        => 'idle',
                'history'      => [],
                'pending_data' => [],
                'expires_at'   => now()->addMinutes(self::SESSION_TTL_MINUTES),
            ]);

            $this->cacheSession($session);
            return $session;
        }

        // Reset if session has expired
        if ($session->expires_at && $session->expires_at->isPast()) {
            $this->reset($session);
        }

        $session = $session->fresh();
        $this->cacheSession($session);

        return $session;
    }

    /**
     * Append a user + assistant message pair to the history.
     * Keeps only the last MAX_HISTORY_PAIRS pairs.
     */
    public function appendHistory(BotConversation $session, string $userMessage, string $assistantReply): void
    {
        $history = $session->history ?? [];

        $history[] = ['role' => 'user',      'content' => $userMessage];
        $history[] = ['role' => 'assistant',  'content' => $assistantReply];

        // Trim to last MAX_HISTORY_PAIRS pairs (2 messages per pair)
        $maxMessages = self::MAX_HISTORY_PAIRS * 2;
        if (count($history) > $maxMessages) {
            $history = array_slice($history, -$maxMessages);
        }

        $session->forceFill([
            'history'    => $history,
            'expires_at' => now()->addMinutes(self::SESSION_TTL_MINUTES),
            'updated_at' => now(),
        ]);

        $this->cacheSession($session);
        $this->syncShadow($session, [
            'history'    => $session->history,
            'updated_at' => $session->updated_at,
            'expires_at' => $session->expires_at,
        ]);
    }

    /**
     * Merge new fields into pending_data (does not overwrite existing keys unless provided).
     */
    public function mergePendingData(BotConversation $session, array $data): void
    {
        $existing = $session->pending_data ?? [];
        // Filter AFTER merge so null values in $data overwrite (clear) existing keys,
        // then null entries are stripped from storage.  Filtering before merge means
        // null can never clear a field that already has a value.
        $merged   = array_filter(
            array_merge($existing, $data),
            fn($v) => $v !== null && $v !== '',
        );

        $session->forceFill([
            'pending_data' => $merged,
            'expires_at' => now()->addMinutes(self::SESSION_TTL_MINUTES),
            'updated_at' => now(),
        ]);

        $this->cacheSession($session);
        $this->syncShadow($session, [
            'pending_data' => $merged,
            'expires_at' => $session->expires_at,
            'updated_at' => $session->updated_at,
        ]);
    }

    /**
     * Transition the session to a new state.
     */
    public function setState(BotConversation $session, string $state, ?string $pendingAction = null): void
    {
        $session->forceFill([
            'state'          => $state,
            'pending_action' => $pendingAction,
            'expires_at'     => now()->addMinutes(self::SESSION_TTL_MINUTES),
            'updated_at'     => now(),
        ]);

        $this->cacheSession($session);
        $this->syncShadow($session, [
            'state' => $state,
            'pending_action' => $pendingAction,
            'expires_at' => $session->expires_at,
            'updated_at' => $session->updated_at,
        ]);
    }

    /**
     * Attach a borrower to the session once they are identified/logged in.
     */
    public function attachBorrower(BotConversation $session, int $borrowerId): void
    {
        $session->forceFill([
            'borrower_id' => $borrowerId,
            'updated_at' => now(),
        ]);

        $this->cacheSession($session);

        try {
            $this->syncShadow($session, [
                'borrower_id' => $borrowerId,
                'updated_at' => $session->updated_at,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::error('ConversationSessionService: failed to attach borrower — FK violation or missing record', [
                'borrower_id' => $borrowerId,
                'session_id'  => $session->id,
                'error'       => $e->getMessage(),
            ]);
            // Roll back the in-memory attach so the session stays consistent
            $session->forceFill(['borrower_id' => null]);
            $this->cacheSession($session);
        }
    }

    /**
     * Clear pending_data and reset state to idle (e.g. after a completed action or timeout).
     */
    public function reset(BotConversation $session): void
    {
        $session->forceFill([
            'state'          => 'idle',
            'pending_data'   => [],
            'pending_action' => null,
            'expires_at'     => now()->addMinutes(self::SESSION_TTL_MINUTES),
            'updated_at'     => now(),
        ]);

        $this->cacheSession($session);
        $this->syncShadow($session, [
            'state' => 'idle',
            'pending_data' => [],
            'pending_action' => null,
            'expires_at' => $session->expires_at,
            'updated_at' => $session->updated_at,
        ]);
    }

    /**
     * Fully wipe a session including history (e.g. user says "stop" or "cancel").
     */
    public function clear(BotConversation $session): void
    {
        $session->forceFill([
            'state'          => 'idle',
            'history'        => [],
            'pending_data'   => [],
            'pending_action' => null,
            'expires_at'     => now()->addMinutes(self::SESSION_TTL_MINUTES),
            'updated_at'     => now(),
        ]);

        $this->cacheSession($session);
        $this->syncShadow($session, [
            'state' => 'idle',
            'history' => [],
            'pending_data' => [],
            'pending_action' => null,
            'expires_at' => $session->expires_at,
            'updated_at' => $session->updated_at,
        ]);
    }

    private function cacheStore(): CacheRepository
    {
        $store = config('services.whatsapp.session_store', 'redis');

        try {
            return Cache::store($store);
        } catch (\Throwable) {
            return Cache::store(config('cache.default'));
        }
    }

    /**
     * Canonical cache key using the channel-aware format.
     * Legacy format: 'whatsapp:session:{phone}' — still readable as fallback.
     * New format: 'bot:session:{channel}:{identifier}'
     */
    private function cacheKey(string $identifier): string
    {
        return BotChannel::fromIdentifier($identifier)->sessionCacheKey($identifier);
    }

    private function cacheSession(BotConversation $session): void
    {
        $ttl = (int) now()->diffInSeconds($session->expires_at ?? now()->addMinutes(self::SESSION_TTL_MINUTES), false);
        $ttl = max($ttl, self::SESSION_TTL_MINUTES * 60);

        $key = $this->cacheKey($session->phone);
        $this->cacheStore()->put($key, $this->snapshot($session), $ttl);
    }

    private function snapshot(BotConversation $session): array
    {
        return [
            'id'             => $session->id,
            'phone'          => $session->phone,
            'channel'        => $session->channel ?? BotChannel::fromIdentifier($session->phone ?? '')->value,
            'borrower_id'    => $session->borrower_id,
            'state'          => $session->state,
            'history'        => $session->history ?? [],
            'pending_data'   => $session->pending_data ?? [],
            'pending_action' => $session->pending_action,
            'expires_at'     => optional($session->expires_at)->toDateTimeString(),
            'created_at'     => optional($session->created_at)->toDateTimeString(),
            'updated_at'     => optional($session->updated_at)->toDateTimeString(),
        ];
    }

    private function hydrateSession(array $payload): BotConversation
    {
        $identifier = $payload['phone'] ?? '';
        $session    = new BotConversation();
        $session->forceFill([
            'id'             => $payload['id'] ?? null,
            'phone'          => $identifier,
            'channel'        => $payload['channel'] ?? BotChannel::fromIdentifier($identifier)->value,
            'borrower_id'    => $payload['borrower_id'] ?? null,
            'state'          => $payload['state'] ?? 'idle',
            'history'        => $payload['history'] ?? [],
            'pending_data'   => $payload['pending_data'] ?? [],
            'pending_action' => $payload['pending_action'] ?? null,
            'expires_at'     => isset($payload['expires_at']) ? Carbon::parse($payload['expires_at']) : null,
            'created_at'     => isset($payload['created_at']) ? Carbon::parse($payload['created_at']) : now(),
            'updated_at'     => isset($payload['updated_at']) ? Carbon::parse($payload['updated_at']) : now(),
        ]);
        $session->exists = ! empty($payload['id']);

        return $session;
    }

    private function syncShadow(BotConversation $session, array $attributes): void
    {
        if ($session->exists && $session->id) {
            BotConversation::where('id', $session->id)->update($attributes);
            return;
        }

        $shadow = BotConversation::updateOrCreate(
            ['phone' => $session->phone],
            array_merge([
                'channel'        => $session->channel ?? BotChannel::fromIdentifier($session->phone ?? '')->value,
                'borrower_id'    => $session->borrower_id,
                'state'          => $session->state,
                'pending_action' => $session->pending_action,
                'pending_data'   => $session->pending_data ?? [],
                'history'        => $session->history ?? [],
                'expires_at'     => $session->expires_at,
            ], $attributes)
        );

        $session->id = $shadow->id;
        $session->exists = true;
    }
}
