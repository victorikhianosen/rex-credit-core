<?php

namespace App\Services\Bot;

/**
 * In-memory request-scoped trace collector for the bot simulator.
 *
 * Activated only when BOT_DEBUG_TRACER=true in .env (or explicitly via enable()).
 * All trace() calls are no-ops when not enabled — zero cost in production.
 */
class BotDebugTracer
{
    private static bool  $enabled   = false;
    private static float $startedAt = 0.0;
    private static array $events    = [];

    public static function enable(): void
    {
        self::$enabled   = true;
        self::$startedAt = microtime(true);
        self::$events    = [];
    }

    public static function isEnabled(): bool
    {
        return self::$enabled;
    }

    /**
     * Record a trace event.
     *
     * @param string $phase   One of: session, fast_path, guards, intent, dispatch, workflow, result
     * @param string $label   Short human-readable label
     * @param array  $data    Any structured data to attach
     */
    public static function trace(string $phase, string $label, array $data = []): void
    {
        if (! self::$enabled) {
            return;
        }

        self::$events[] = [
            'ms'    => (int) round((microtime(true) - self::$startedAt) * 1000),
            'phase' => $phase,
            'label' => $label,
            'data'  => $data,
        ];
    }

    /**
     * Return all recorded events and reset state.
     */
    public static function flush(): array
    {
        $events        = self::$events;
        self::$enabled = false;
        self::$events  = [];
        return $events;
    }
}
