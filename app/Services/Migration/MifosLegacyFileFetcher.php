<?php

namespace App\Services\Migration;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Reads a legacy RexBank document by the (source_kind, source_ref) pair the
 * 09_documents export emits:
 *
 *  - s3_key:        a bare key in the legacy bucket ("60163_Screenshot.pdf").
 *                   Most objects uploaded since 2025 are private, so these go
 *                   through the credentialed "mifos-legacy" disk, never HTTP.
 *  - url:           a full URL. URLs pointing at the legacy bucket itself are
 *                   turned back into keys and read through the disk too (the
 *                   object may have gone private since); any other host is
 *                   fetched over HTTP.
 *  - legacy_upload: "uploads/..." paths written by the legacy Laravel app,
 *                   fetched over HTTP from mifos.legacy_uploads_base_url.
 *
 * Every failure is a RuntimeException carrying a message fit for the
 * migration report.
 */
class MifosLegacyFileFetcher
{
    private const DISK = 'mifos-legacy';

    public function fetch(string $kind, string $ref): string
    {
        [$via, $target] = $this->locate($kind, $ref);

        try {
            if ($via === 'disk') {
                return Storage::disk(self::DISK)->get($target);
            }

            return Http::timeout(60)->get($target)->throw()->body();
        } catch (\Throwable $e) {
            throw new RuntimeException("could not read {$kind} '{$ref}': " . $e->getMessage(), 0, $e);
        }
    }

    /** Throws (like fetch) when the source cannot even be located, e.g. missing configuration. */
    public function exists(string $kind, string $ref): bool
    {
        [$via, $target] = $this->locate($kind, $ref);

        try {
            if ($via === 'disk') {
                return Storage::disk(self::DISK)->exists($target);
            }

            return Http::timeout(30)->head($target)->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{0: 'disk'|'http', 1: string} where to read from, and the key or URL
     */
    private function locate(string $kind, string $ref): array
    {
        $ref = trim($ref);
        if ($ref === '') {
            throw new RuntimeException('empty source reference');
        }

        switch ($kind) {
            case 's3_key':
                return ['disk', $this->diskKey(ltrim($ref, '/'))];

            case 'url':
                $key = $this->legacyBucketKey($ref);

                return $key !== null ? ['disk', $this->diskKey($key)] : ['http', $ref];

            case 'legacy_upload':
                $base = rtrim((string) config('mifos.legacy_uploads_base_url'), '/');
                if ($base === '') {
                    throw new RuntimeException('MIFOS_LEGACY_UPLOADS_BASE_URL is not set, cannot fetch ' . $ref);
                }

                return ['http', $base . '/' . ltrim($ref, '/')];
        }

        throw new RuntimeException("unknown source_kind '{$kind}'");
    }

    private function diskKey(string $key): string
    {
        if (empty(config('filesystems.disks.' . self::DISK . '.bucket'))) {
            throw new RuntimeException('MIFOS_LEGACY_AWS_BUCKET is not set, cannot fetch ' . $key);
        }

        return $key;
    }

    /** The object key when $url points at the legacy bucket (virtual-hosted or path style), else null. */
    private function legacyBucketKey(string $url): ?string
    {
        $bucket = (string) config('filesystems.disks.' . self::DISK . '.bucket');
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = ltrim(rawurldecode((string) parse_url($url, PHP_URL_PATH)), '/');

        if ($bucket === '' || $host === '' || $path === '') {
            return null;
        }

        if (str_starts_with($host, strtolower($bucket) . '.s3.') || $host === strtolower($bucket) . '.s3.amazonaws.com') {
            return $path;
        }

        if (preg_match('/^s3[.-]([a-z0-9-]+\.)?amazonaws\.com$/', $host) && str_starts_with($path, $bucket . '/')) {
            return substr($path, strlen($bucket) + 1);
        }

        return null;
    }
}
