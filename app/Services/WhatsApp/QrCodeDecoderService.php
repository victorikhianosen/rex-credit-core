<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Log;
use Zxing\QrReader;

class QrCodeDecoderService
{
    /**
     * Attempt to read the QR code content from raw image binary using
     * a QR scanner library with a few preprocessing variants.
     *
     * Returns the raw QR text (e.g. "REXQR:...") or null if no QR code
     * was detected or decoding failed.
     */
    public function decodeFromBinary(string $imageBinary): ?string
    {
        if (empty($imageBinary)) {
            return null;
        }

        try {
            foreach ($this->buildDecodeCandidates($imageBinary) as $candidate) {
                $reader = new QrReader($candidate, QrReader::SOURCE_TYPE_BLOB, false);
                $text = $this->normalizeDecodedText((string) ($reader->text() ?? ''));

                if ($text !== '' && $text !== 'NO_QR_CODE') {
                    Log::info('QrCodeDecoderService: decoded QR text', ['text' => substr($text, 0, 120)]);
                    return $text;
                }
            }
        } catch (\Throwable $e) {
            Log::error('QrCodeDecoderService: QR decode failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function normalizeDecodedText(string $text): string
    {
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        $text = preg_replace('/^```(?:text)?\s*/i', '', $text) ?? $text;
        $text = preg_replace('/\s*```$/', '', $text) ?? $text;
        $text = trim($text, " \t\n\r\0\x0B\"'");

        if (preg_match('/REXQR:[A-Za-z0-9\-_]+=*/', $text, $matches)) {
            return trim($matches[0]);
        }

        if (preg_match('/\{.*\}/s', $text, $matches)) {
            return trim($matches[0]);
        }

        return trim($text);
    }

    /**
     * Build several image variants because WhatsApp-compressed images can be
     * harder to decode reliably from a single pass.
     *
     * @return list<string>
     */
    private function buildDecodeCandidates(string $imageBinary): array
    {
        $candidates = [$imageBinary];

        $image = @imagecreatefromstring($imageBinary);
        if (! $image) {
            return $candidates;
        }

        try {
            $variants = [];

            $variants[] = $this->encodePng($image);

            $gray = $this->copyImage($image);
            imagefilter($gray, IMG_FILTER_GRAYSCALE);
            imagefilter($gray, IMG_FILTER_CONTRAST, -40);
            $variants[] = $this->encodePng($gray);
            imagedestroy($gray);

            $width = imagesx($image);
            $height = imagesy($image);
            $scaled = imagescale($image, max($width * 2, 800), max($height * 2, 800), IMG_BILINEAR_FIXED);
            if ($scaled !== false) {
                imagefilter($scaled, IMG_FILTER_GRAYSCALE);
                imagefilter($scaled, IMG_FILTER_CONTRAST, -50);
                $variants[] = $this->encodePng($scaled);
                imagedestroy($scaled);
            }

            foreach ($variants as $variant) {
                if (is_string($variant) && $variant !== '') {
                    $candidates[] = $variant;
                }
            }
        } finally {
            imagedestroy($image);
        }

        return array_values(array_unique($candidates));
    }

    private function copyImage(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $copy = imagecreatetruecolor($width, $height);
        imagecopy($copy, $image, 0, 0, 0, 0, $width, $height);

        return $copy;
    }

    private function encodePng(\GdImage $image): string
    {
        ob_start();
        imagepng($image);
        return (string) ob_get_clean();
    }
}
