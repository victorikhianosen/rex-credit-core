<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A minimal stand-in log viewer at /my-logs for when the opcodesio/log-viewer package's own route
 * is blocked (e.g. a hosting WAF rejecting /log-viewer). Deliberately unauthenticated, same as that
 * package is currently configured (config('log-viewer.require_auth_in_production') === false) — see
 * AuthController precedent. Reads only files matching storage/logs/{laravel,http,external-api}-*.log;
 * no path traversal is possible since the file is picked from a whitelist built from the directory
 * listing, never from raw user input. Paginated (PER_PAGE entries at a time) rather than loading the
 * whole file, since these can run into the tens of megabytes.
 */
class MyLogsController extends Controller
{
    private const PER_PAGE = 200;

    private const MAX_RAW_ENTRIES = 20000; // hard cap on how far back a single request will scan

    public function show(Request $request): View
    {
        $files = $this->logFiles();
        $selected = $request->query('file');
        $file = in_array($selected, $files, true) ? $selected : ($files[0] ?? null);

        $page = max(1, (int) $request->query('page', 1));
        $query = trim((string) $request->query('q', ''));
        $level = trim((string) $request->query('level', ''));

        $needed = $page * self::PER_PAGE + 1; // +1 so we can tell whether a next page exists
        $filtered = $file ? $this->tail(storage_path("logs/{$file}"), $needed, $query, $level) : [];

        $entries = array_slice($filtered, ($page - 1) * self::PER_PAGE, self::PER_PAGE);
        $hasNext = count($filtered) > $page * self::PER_PAGE;

        return view('my-logs', [
            'files' => $files,
            'file' => $file,
            'page' => $page,
            'hasNext' => $hasNext,
            'hasPrev' => $page > 1,
            'perPage' => self::PER_PAGE,
            'query' => $query,
            'level' => $level,
            'entries' => $entries,
        ]);
    }

    /** @return string[] */
    private function logFiles(): array
    {
        // The dated *-YYYY-MM-DD.log files come from the app's own 'daily' channels
        // (http, external, offers). The undated laravel.log/http.log/etc. are what
        // Laravel's default 'single' driver writes to (e.g. LOG_CHANNEL=stack's
        // default ['single'] channel) — without these, every Log::error()/warning()
        // call that isn't explicitly routed to a named channel is invisible here.
        $files = array_merge(
            glob(storage_path('logs/laravel-*.log')) ?: [],
            glob(storage_path('logs/http-*.log')) ?: [],
            glob(storage_path('logs/external-api-*.log')) ?: [],
            glob(storage_path('logs/laravel.log')) ?: [],
            glob(storage_path('logs/http.log')) ?: [],
            glob(storage_path('logs/external.log')) ?: [],
            glob(storage_path('logs/offers.log')) ?: [],
        );
        $files = array_unique(array_map('basename', $files));
        usort($files, fn ($a, $b) => filemtime(storage_path("logs/{$b}")) <=> filemtime(storage_path("logs/{$a}")));

        return array_values($files);
    }

    /**
     * Reads log entries from the end of $path, newest first, until at least $needed entries
     * survive the $query/$level filters (or the file is exhausted / MAX_RAW_ENTRIES is hit).
     * Each entry is parsed into {raw, datetime, env, level, message, context} so the view can
     * render a table instead of a wall of text. $context is the trailing JSON Monolog appends
     * after the message, decoded and pretty-printed where present.
     */
    private function tail(string $path, int $needed, string $query, string $level): array
    {
        if (! is_file($path)) {
            return [];
        }

        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $hasFilter = $query !== '' || $level !== '';
        $chunkSize = 16384;
        $buffer = '';
        $pos = filesize($path);
        // Entries can span several physical lines (stack traces); filters shrink the surviving
        // count unpredictably, so over-read more aggressively whenever one is active.
        $rawWanted = min(self::MAX_RAW_ENTRIES, $needed * ($hasFilter ? 20 : 3));

        while ($pos > 0 && substr_count($buffer, "\n[") < $rawWanted) {
            $read = min($chunkSize, $pos);
            $pos -= $read;
            fseek($handle, $pos);
            $buffer = fread($handle, $read) . $buffer;
        }
        fclose($handle);

        // Split into log entries: each starts with a line like "[2026-11-03 14:40:00] ...".
        $parts = preg_split('/(?=^\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})/m', $buffer);
        $raws = array_values(array_filter(array_map('trim', $parts), fn ($e) => $e !== ''));
        $raws = array_reverse($raws);

        $entries = array_map(fn ($raw) => $this->parse($raw), $raws);

        if ($query !== '') {
            $entries = array_values(array_filter($entries, fn ($e) => stripos($e['raw'], $query) !== false));
        }

        if ($level !== '') {
            $entries = array_values(array_filter($entries, fn ($e) => strcasecmp($e['level'], $level) === 0));
        }

        return array_slice($entries, 0, $needed);
    }

    /** @return array{raw:string, datetime:?string, env:string, level:string, message:string, context:?string} */
    private function parse(string $raw): array
    {
        if (! preg_match('/^\[(?<datetime>[^\]]+)\]\s+(?<env>\w+)\.(?<level>\w+):\s*(?<rest>.*)$/s', $raw, $m)) {
            return ['raw' => $raw, 'datetime' => null, 'env' => '', 'level' => 'INFO', 'message' => $raw, 'context' => null];
        }

        $rest = $m['rest'];
        $message = $rest;
        $context = null;

        // Monolog appends context as JSON right after the message; find where valid JSON begins.
        $braceAt = null;
        for ($i = 0, $len = strlen($rest); $i < $len; $i++) {
            if ($rest[$i] === '{' || $rest[$i] === '[') {
                $candidate = trim(substr($rest, $i));
                $decoded = json_decode($candidate, true);
                if ($decoded !== null && json_last_error() === JSON_ERROR_NONE) {
                    $braceAt = $i;
                    $context = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                    break;
                }
            }
        }
        if ($braceAt !== null) {
            $message = trim(substr($rest, 0, $braceAt));
        }

        return [
            'raw' => $raw,
            'datetime' => $m['datetime'],
            'env' => $m['env'],
            'level' => strtoupper($m['level']),
            'message' => $message,
            'context' => $context,
        ];
    }
}
