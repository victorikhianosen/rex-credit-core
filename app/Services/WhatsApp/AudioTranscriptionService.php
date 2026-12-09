<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AudioTranscriptionService
{
    public function __construct(
        private WhatsAppSender $sender,
    ) {}

    public function transcribeWhatsAppAudio(string $mediaId, string $phone): ?string
    {
        $binary = $this->sender->downloadMedia($mediaId);
        if ($binary === null) {
            Log::error('AudioTranscriptionService: failed to download audio', [
                'media_id' => $mediaId,
                'phone' => $phone,
            ]);
            return null;
        }

        $metadata = $this->sender->getMediaMetadata($mediaId) ?? [];
        $mimeType = (string) ($metadata['mime_type'] ?? 'audio/ogg');
        $extension = $this->extensionFromMime($mimeType);
        $path = 'whatsapp_audio/' . $phone . '/' . now()->format('YmdHis') . '_' . $mediaId . '.' . $extension;

        Storage::disk('local')->put($path, $binary);
        $fullPath = Storage::disk('local')->path($path);

        try {
            $response = Http::withToken((string) config('services.openai.key'))
                ->attach('file', file_get_contents($fullPath), basename($fullPath), ['Content-Type' => $mimeType])
                ->post('https://api.openai.com/v1/audio/transcriptions', [
                    'model' => config('services.openai.transcription_model', 'gpt-4o-mini-transcribe'),
                ]);

            if (! $response->ok()) {
                Log::error('AudioTranscriptionService: transcription failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'media_id' => $mediaId,
                    'mime_type' => $mimeType,
                ]);
                return null;
            }

            $text = trim((string) ($response->json('text') ?? ''));

            if ($text === '') {
                Log::warning('AudioTranscriptionService: empty transcript', [
                    'media_id' => $mediaId,
                    'phone' => $phone,
                ]);
                return null;
            }

            return $text;
        } catch (\Throwable $e) {
            Log::error('AudioTranscriptionService: exception', [
                'message' => $e->getMessage(),
                'media_id' => $mediaId,
            ]);
            return null;
        }
    }

    private function extensionFromMime(string $mimeType): string
    {
        return match (strtolower($mimeType)) {
            'audio/mpeg', 'audio/mp3' => 'mp3',
            'audio/mp4', 'audio/m4a' => 'm4a',
            'audio/wav', 'audio/x-wav' => 'wav',
            'audio/webm' => 'webm',
            'audio/ogg', 'application/ogg' => 'ogg',
            default => 'ogg',
        };
    }
}
