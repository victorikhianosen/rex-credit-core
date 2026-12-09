<?php

namespace App\Support;

final class WebsiteHost
{
    /**
     * Extract a clean hostname from a company's free-text "website" field for
     * use in things like an outgoing email's From address. The field is
     * hand-typed by staff and often missing a scheme, or has a mistyped one
     * (e.g. "httpsL//live.rexgo.com") — parse_url() can't recover a host from
     * that, and naively falling back to the raw string produces garbage like
     * "hello@httpsL//live.rexgo.com". This only ever returns a value that
     * looks like a real hostname, or null so the caller can fall back to a
     * known-good default instead.
     */
    public static function resolve(?string $website): ?string
    {
        $raw = trim((string) $website);
        if ($raw === '') {
            return null;
        }

        $hostPattern = '/^(?!-)[a-z0-9-]{1,63}(?<!-)(\.(?!-)[a-z0-9-]{1,63}(?<!-))+$/i';

        // Try the value as given, then with an https:// scheme prepended for
        // bare "example.com"-style entries — whichever yields a real-looking
        // hostname first. Anything else (mistyped scheme, stray characters,
        // free text) falls through to null.
        foreach ([$raw, 'https://' . $raw] as $candidate) {
            $host = parse_url($candidate, PHP_URL_HOST);
            // An IP address (e.g. a local dev APP_URL like http://127.0.0.1:8001) matches
            // the hostname pattern below — digits are valid label characters — but is never
            // a usable domain for an email's From address; mail servers reject it outright.
            if ($host && ! filter_var($host, FILTER_VALIDATE_IP) && preg_match($hostPattern, $host)) {
                return strtolower($host);
            }
        }

        return null;
    }
}
