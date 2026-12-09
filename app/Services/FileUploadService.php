<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Central file upload service.
 *
 * Production  → permanent files go to s3-uploads (private), served via signed URLs.
 * Local/staging → permanent files go to the public disk, served via local URLs.
 * Temp CSV files → always local disk, never S3 (jobs need a physical path).
 *
 * Cross-app document access: rexmobile, rexcore, rexcredit and the BRM
 * dashboard are separate deployments. store()/put() persist a self-describing
 * value — "s3-uploads:<key>" in production (any sibling app can turn it back
 * into a fresh signed URL with its own AWS credentials, since they share the
 * bucket) or a full absolute URL on local/staging (fetchable over HTTP even
 * when the apps sit in separate directories on the same server) — instead of
 * a bare relative path, which only ever resolved on the app that wrote it.
 *
 * Path normalisation: legacy paths stored with a leading "public/" prefix
 * (e.g. "public/selfies/abc.jpg") are stripped to "selfies/abc.jpg" before
 * any disk operation so old DB records continue to resolve correctly.
 */
class FileUploadService
{
    // ── Disk resolution ───────────────────────────────────────────────────────

    private function uploadDisk(): string
    {
        return $this->s3Configured() ? 's3-uploads' : 'public';
    }

    private function isProduction(): bool
    {
        return $this->s3Configured();
    }

    private function s3Configured(): bool
    {
        return !empty(config('filesystems.disks.s3-uploads.bucket'));
    }

    /**
     * Strip the legacy "public/" prefix that old code stored with the local disk,
     * and the "s3-uploads:" prefix used by the cross-app storable reference.
     * All other paths are returned unchanged.
     */
    private function normalisePath(string $path): string
    {
        if (str_starts_with($path, 's3-uploads:')) {
            $path = substr($path, strlen('s3-uploads:'));
        }

        return str_starts_with($path, 'public/') ? substr($path, 7) : $path;
    }

    /**
     * Resolve any accepted reference format (bare relative path, legacy
     * "public/"-prefixed path, "s3-uploads:"-prefixed reference, or a full
     * /storage/ URL) to the raw disk key for low-level Storage:: operations.
     */
    private function resolveKey(string $path): string
    {
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $this->storedPath($path) ?? $path;
        }

        return $this->normalisePath($path);
    }

    /**
     * Build the value to persist in the database for a freshly stored file:
     * a self-describing "s3-uploads:" reference in production (any of the
     * sibling apps — rexcore, rexcredit, the BRM dashboard — can turn this
     * back into a fresh signed URL using their own AWS credentials, since
     * they share the same bucket), or the full absolute URL on local/staging
     * disks (resolvable over HTTP by the other apps even when they live in
     * separate directories on the same server).
     */
    private function toStorableReference(string $path): string
    {
        if ($this->isProduction()) {
            return 's3-uploads:' . $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Resolve a stored media value to a browser URL.
     *
     * Use this for borrower photos, business logos, and similar display assets.
     * It accepts new DB values like "borrower_photos/a.jpg", legacy values like
     * "public/borrower_photos/a.jpg" or "/storage/borrower_photos/a.jpg", and
     * existing full URLs. S3-backed uploads are returned as temporary signed URLs.
     */
    public function displayUrl(?string $value, ?string $fallback = null, int $minutes = 15): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || strtolower($value) === 'n/a') {
            return $fallback ? $this->displayUrl($fallback, null, $minutes) : null;
        }

        if (str_starts_with($value, 'data:')) {
            return $value;
        }

        // Self-describing reference produced by store()/put() in production —
        // regenerate a fresh signed URL from the bucket key it carries.
        if (str_starts_with($value, 's3-uploads:')) {
            $signed = $this->temporaryS3Url(substr($value, strlen('s3-uploads:')), $minutes);

            return $signed ?? ($fallback ? $this->displayUrl($fallback, null, $minutes) : null);
        }

        // rexwebapp's key convention (its own separate bucket) — recognized here
        // only so this app can display files rexwebapp uploaded. rexwebapp keeps
        // writing this way; we only ever read it.
        if (str_starts_with($value, 's3:')) {
            return $this->crossGroupS3Url(substr($value, 3), $minutes) ?? $value;
        }

        $plainPath = ltrim($value, '/');

        // dd($value, $plainPath, $this->isProduction());

        //if local return asset url if production return s3 signed url
        if(!filter_var($value, FILTER_VALIDATE_URL)) {
            return $this->isProduction()
                ? ($this->temporaryS3Url($plainPath, $minutes) ?? asset($plainPath))
                : asset('storage/'.$plainPath);
        }


        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $storedPath = $this->storedPath($value);

            return $storedPath
                ? ($this->temporaryS3Url($storedPath, $minutes) ?? $value)
                : $value;
        }

        $storedPath = $this->storedPath($value);

        return $storedPath
            ? ($this->temporaryS3Url($storedPath, $minutes) ?? asset($plainPath))
            : asset($plainPath);
    }

    /**
     * Extract the relative upload path from a DB value or local/S3 storage URL.
     */
    public function storedPath(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || strtolower($value) === 'n/a' || str_starts_with($value, 'data:')) {
            return null;
        }

        if (str_starts_with($value, 's3-uploads:')) {
            return $this->normalisePath(substr($value, strlen('s3-uploads:')));
        }

        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $path = parse_url($value, PHP_URL_PATH);
            if (! $path) {
                return null;
            }

            $path = ltrim($path, '/');
            if (str_starts_with($path, 'storage/')) {
                $value = substr($path, 8);
            } elseif (($position = strpos($path, '/storage/')) !== false) {
                $value = substr($path, $position + 9);
            } else {
                return null;
            }
        }

        $value = ltrim($value, '/');

        if ($this->isStaticAssetPath($value)) {
            return null;
        }

        if (str_starts_with($value, 'storage/')) {
            $value = substr($value, 8);
        }

        if (str_starts_with($value, 'app/public/')) {
            $value = substr($value, 11);
        }

        return $this->normalisePath($value);
    }

    private function isStaticAssetPath(string $path): bool
    {
        return str_starts_with($path, 'images/')
            || str_starts_with($path, 'assets/')
            || str_starts_with($path, 'css/')
            || str_starts_with($path, 'js/')
            || str_starts_with($path, 'vendor/')
            || str_starts_with($path, 'build/')
            || str_starts_with($path, 'favicon');
    }

    private function temporaryS3Url(string $path, int $minutes): ?string
    {
        try {
            return Storage::disk('s3-uploads')->temporaryUrl(
                $this->normalisePath($path),
                now()->addMinutes($minutes)
            );
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve a rexwebapp-style "s3:"-prefixed key against its own bucket
     * (the 'rex_loan_docs' disk). rexwebapp is a separate app with its own
     * bucket by design — this only lets us *read* what it wrote.
     */
    private function crossGroupS3Url(string $path, int $minutes): ?string
    {
        try {
            return Storage::disk('rex_loan_docs')->temporaryUrl($path, now()->addMinutes($minutes));
        } catch (\Throwable) {
            return null;
        }
    }

    // ── Permanent file storage (sensitive docs + all uploads) ─────────────────

    /**
     * Store an uploaded file permanently.
     * Returns the full storable reference to be saved in the database — see
     * toStorableReference() — so any of the sibling apps (rexcore, rexcredit,
     * the BRM dashboard) can resolve the file, not just this one.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, $this->uploadDisk());

        return $this->toStorableReference($path);
    }

    /**
     * Write raw binary content (e.g. a QoreID identity photo) to the upload disk.
     * Returns the full storable reference to be saved in the database.
     */
    public function put(string $path, string $content): string
    {
        $clean = $this->normalisePath($path);
        Storage::disk($this->uploadDisk())->put($clean, $content);

        return $this->toStorableReference($clean);
    }

    /**
     * Read file content from the upload disk (used for AWS Rekognition etc.).
     */
    public function get(string $path): string
    {
        [$disk, $key] = $this->locate($path) ?? [$this->uploadDisk(), $this->resolveKey($path)];

        return Storage::disk($disk)->get($key);
    }

    /**
     * Generate a signed (time-limited) URL for a private document.
     * In local/staging returns a plain public URL for convenience.
     */
    public function signedUrl(string $path, int $minutes = 15): string
    {
        $clean = $this->resolveKey($path);

        if ($this->isProduction()) {
            return Storage::disk('s3-uploads')->temporaryUrl($clean, now()->addMinutes($minutes));
        }

        return Storage::disk('public')->url($clean);
    }

    /**
     * Alias kept for call-sites that serve non-sensitive public assets (logos etc.).
     * In production these are still signed — they are only displayed to
     * authenticated users so a 15-minute window is perfectly acceptable.
     */
    public function publicUrl(string $path, int $minutes = 15): string
    {
        return $this->signedUrl($path, $minutes);
    }

    public function delete(string $path): bool
    {
        [$disk, $key] = $this->locate($path) ?? [$this->uploadDisk(), $this->resolveKey($path)];

        return Storage::disk($disk)->delete($key);
    }

    public function exists(string $path): bool
    {
        return $this->locate($path) !== null;
    }

    /**
     * Where a stored reference actually lives: the upload disk (S3) first, then the local public disk for files
     * from before uploads moved to S3. Returns [disk, key], or null when it is nowhere.
     *
     * @return array{0:string,1:string}|null
     */
    public function locate(string $reference): ?array
    {
        $key = $this->resolveKey(trim($reference));
        if ($key === '' || strtolower($key) === 'n/a') {
            return null;
        }

        $candidates = array_unique([$this->uploadDisk(), 'public']);
        foreach ($candidates as $disk) {
            try {
                if (Storage::disk($disk)->exists($key)) {
                    return [$disk, $key];
                }
            } catch (\Throwable $e) {
                Log::warning('FileUploadService: could not check a disk', ['disk' => $disk, 'error' => $e->getMessage()]);
            }
        }

        return null;
    }

    public function size(string $reference): ?int
    {
        return ($found = $this->locate($reference)) ? (int) Storage::disk($found[0])->size($found[1]) : null;
    }

    public function mimeType(string $reference): ?string
    {
        return ($found = $this->locate($reference)) ? (Storage::disk($found[0])->mimeType($found[1]) ?: null) : null;
    }

    public function read(string $reference): ?string
    {
        return ($found = $this->locate($reference)) ? Storage::disk($found[0])->get($found[1]) : null;
    }

    /**
     * The files in a directory of the uploads, newest first: from S3, plus any still on the local public disk
     * from before uploads moved.
     *
     * @return array<int, array{path:string,name:string,size:int,modified:int}>
     */
    public function listFiles(string $directory): array
    {
        $items = [];
        foreach (array_unique([$this->uploadDisk(), 'public']) as $diskName) {
            try {
                $disk = Storage::disk($diskName);
                foreach ($disk->files($directory) as $path) {
                    $items[$path] ??= ['path' => $path, 'name' => basename($path), 'size' => (int) $disk->size($path), 'modified' => (int) $disk->lastModified($path)];
                }
            } catch (\Throwable $e) {
                Log::warning('FileUploadService: could not list a disk', ['disk' => $diskName, 'error' => $e->getMessage()]);
            }
        }

        usort($items, fn ($a, $b) => $b['modified'] <=> $a['modified']);

        return array_values($items);
    }

    /** Streams a stored file to the browser, inline or as a download. */
    public function response(string $reference, ?string $name = null, bool $download = false): ?\Symfony\Component\HttpFoundation\StreamedResponse
    {
        if (! ($found = $this->locate($reference))) {
            return null;
        }

        $disk = Storage::disk($found[0]);
        $name ??= basename($found[1]);

        return $download ? $disk->download($found[1], $name) : $disk->response($found[1], $name);
    }

    /**
     * Runs $use with a real file on this server's disk holding the stored file (for tools that need a path, like
     * pdftotext), then removes the copy. Returns whatever $use returns, or null if the file is not found.
     */
    public function withLocalCopy(string $reference, \Closure $use): mixed
    {
        $found = $this->locate($reference);
        if (! $found) {
            return null;
        }

        $copy = tempnam(sys_get_temp_dir(), 'rexfile_');
        try {
            $in = Storage::disk($found[0])->readStream($found[1]);
            $out = fopen($copy, 'wb');
            stream_copy_to_stream($in, $out);
            fclose($out);
            is_resource($in) && fclose($in);

            return $use($copy);
        } finally {
            @unlink($copy);
        }
    }

    /**
     * Saves a file the app generated (a report, an export) with the uploads, so it lives in S3 and not on this
     * server. Returns the stored reference.
     */
    public function putGenerated(string $path, string $contents): string
    {
        return $this->put($path, $contents);
    }

    /** A link to a generated file that lasts long enough to be emailed or opened later (a day by default). */
    public function downloadUrl(string $reference, int $minutes = 1440): ?string
    {
        return $this->displayUrl($reference, null, $minutes);
    }

    // ── Temp file storage (CSV uploads processed by jobs) ────────────────────
    // Always on the local disk — jobs use storage_path() to get a physical path.

    public function tempStore(UploadedFile $file, string $directory = 'uploads'): string
    {
        return $file->store($directory, 'local');
    }

    /**
     * Absolute local filesystem path for a temp file.
     * Only valid for files stored via tempStore().
     */
    public function tempPath(string $path): string
    {
        return storage_path('app/' . $path);
    }

    public function tempDelete(string $path): void
    {
        Storage::disk('local')->delete($path);
    }

    public function tempExists(string $path): bool
    {
        return Storage::disk('local')->exists($path);
    }

    public function tempGet(string $path): string
    {
        return Storage::disk('local')->get($path);
    }
}
