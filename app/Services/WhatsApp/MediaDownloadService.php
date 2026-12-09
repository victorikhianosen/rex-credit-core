<?php

namespace App\Services\WhatsApp;

use App\Services\FileUploadService;
use Illuminate\Support\Facades\Log;

class MediaDownloadService
{
    public function __construct(
        private WhatsAppSender   $sender,
        private FileUploadService $uploader,
    ) {}

    public function downloadBinary(string $mediaId, string $phone): ?string
    {
        $binary = $this->sender->downloadMedia($mediaId);

        if ($binary === null) {
            Log::error('MediaDownloadService: download returned null', [
                'media_id' => $mediaId,
                'phone'    => $phone,
            ]);
            return null;
        }

        return $binary;
    }

    /**
     * Download a media file from Meta CDN and store it locally.
     *
     * @param  string $mediaId  The media_id from the WhatsApp webhook payload
     * @param  string $phone    The sender's phone number (used to organise storage path)
     * @param  string $type     File type hint: 'passport', 'nin_slip', etc.
     * @return string|null      Relative storage path (e.g. kyc/2348012345678/passport.jpg), or null on failure
     */
    public function downloadAndSave(string $mediaId, string $phone, string $type = 'passport'): ?string
    {
        $binary = $this->downloadBinary($mediaId, $phone);
        if ($binary === null) {
            return null;
        }

        return $this->saveBinary($binary, $phone, $type);
    }

    public function saveBinary(string $binary, string $phone, string $type = 'passport'): string
    {
        $extension = $this->detectExtension($binary);
        $digits    = preg_replace('/\D/', '', $phone);
        $path      = 'borrower_photos/kyc/' . $digits . '/' . $type . '.' . $extension;

        $path = $this->uploader->put($path, $binary);

        Log::info('MediaDownloadService: saved', ['path' => $path]);

        return $path;
    }

    // -------------------------------------------------------------------------

    private function detectExtension(string $binary): string
    {
        // Check magic bytes
        if (str_starts_with($binary, "\xFF\xD8\xFF")) {
            return 'jpg';
        }
        if (str_starts_with($binary, "\x89PNG")) {
            return 'png';
        }
        if (str_starts_with($binary, 'RIFF') && substr($binary, 8, 4) === 'WEBP') {
            return 'webp';
        }

        return 'jpg'; // safe default for WhatsApp images
    }
}
