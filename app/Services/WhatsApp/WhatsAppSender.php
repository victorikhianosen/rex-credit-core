<?php

namespace App\Services\WhatsApp;

use App\Services\Bot\Data\BotButtonMessage;
use App\Services\Bot\Data\BotListMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppSender
{
    private string $baseUrl;
    private string $phoneNumberId;
    private string $accessToken;

    public function __construct()
    {
        $version             = config('services.whatsapp.api_version', 'v19.0');
        $this->phoneNumberId = config('services.whatsapp.phone_number_id');
        $this->accessToken   = config('services.whatsapp.access_token');
        $this->baseUrl       = "https://graph.facebook.com/{$version}/{$this->phoneNumberId}/messages";
    }

    /**
     * Send a plain text message.
     */
    public function sendText(string $to, string $message): bool
    {
        return $this->send([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'text',
            'text'              => [
                'preview_url' => false,
                'body'        => $message,
            ],
        ]);
    }

    /**
     * Send a pre-approved WhatsApp template message.
     *
     * @param  string  $to            Recipient phone (international, no +)
     * @param  string  $templateName  Approved template name
     * @param  string  $languageCode  e.g. 'en_US'
     * @param  array   $bodyParams    Ordered list of {{N}} substitutions for the BODY component
     */
    public function sendTemplate(string $to, string $templateName, string $languageCode, array $bodyParams = []): bool
    {
        $template = [
            'name'     => $templateName,
            'language' => ['code' => $languageCode],
        ];

        if (! empty($bodyParams)) {
            $template['components'] = [[
                'type'       => 'body',
                'parameters' => array_map(
                    fn(string $v) => ['type' => 'text', 'text' => $v],
                    array_values($bodyParams)
                ),
            ]];
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'template',
            'template'          => $template,
        ]);
    }

    /**
     * Send an image by URL (e.g. a QR code hosted on the server).
     */
    public function sendImageUrl(string $to, string $imageUrl, string $caption = ''): bool
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'image',
            'image'             => [
                'link'    => $imageUrl,
            ],
        ];

        if ($caption !== '') {
            $payload['image']['caption'] = $caption;
        }

        return $this->send($payload);
    }

    /**
     * Send an image by media_id (previously uploaded to Meta).
     */
    public function sendImageById(string $to, string $mediaId, string $caption = ''): bool
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'image',
            'image'             => [
                'id' => $mediaId,
            ],
        ];

        if ($caption !== '') {
            $payload['image']['caption'] = $caption;
        }

        return $this->send($payload);
    }

    /**
     * Send an interactive list message (up to 10 rows across all sections).
     * WhatsApp renders this as a tappable list sheet; InApp channel overrides this method.
     */
    public function sendList(string $to, BotListMessage $list): bool
    {
        $sections = [];
        foreach ($list->sections as $section) {
            $rows = [];
            foreach ($section['rows'] as $row) {
                $r = [
                    'id'    => $row['id'],
                    'title' => mb_substr($row['title'], 0, 24),
                ];
                if (! empty($row['description'])) {
                    $r['description'] = mb_substr($row['description'], 0, 72);
                }
                $rows[] = $r;
            }
            $s = ['rows' => $rows];
            if (! empty($section['title'])) {
                $s['title'] = $section['title'];
            }
            $sections[] = $s;
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'interactive',
            'interactive'       => [
                'type' => 'list',
                'body' => ['text' => $list->body],
                'action' => [
                    'button'   => mb_substr($list->buttonText, 0, 20),
                    'sections' => $sections,
                ],
            ],
        ]);
    }

    /**
     * Send interactive reply buttons (max 3).
     * WhatsApp renders these as tappable buttons; InApp channel overrides this method.
     */
    public function sendButtons(string $to, BotButtonMessage $buttons): bool
    {
        $btns = [];
        foreach (array_slice($buttons->buttons, 0, 3) as $btn) {
            $btns[] = [
                'type'  => 'reply',
                'reply' => [
                    'id'    => $btn['id'],
                    'title' => mb_substr($btn['title'], 0, 20),
                ],
            ];
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'interactive',
            'interactive'       => [
                'type'   => 'button',
                'body'   => ['text' => $buttons->body],
                'action' => ['buttons' => $btns],
            ],
        ]);
    }

    /**
     * Mark a message as read (improves UX — shows double blue ticks).
     */
    public function markRead(string $messageId): bool
    {
        return $this->send([
            'messaging_product' => 'whatsapp',
            'status'            => 'read',
            'message_id'        => $messageId,
        ]);
    }

    /**
     * Upload raw PNG bytes to Meta's media API and return the media_id.
     * Use the returned ID with sendImageById() to avoid needing a public URL.
     *
     * @return string|null  media_id on success, null on failure
     */
    public function uploadPng(string $pngBytes, string $filename = 'qrcode.png'): ?string
    {
        $version = config('services.whatsapp.api_version', 'v19.0');
        $url     = "https://graph.facebook.com/{$version}/{$this->phoneNumberId}/media";

        try {
            $response = Http::withToken($this->accessToken)
                ->attach('file', $pngBytes, $filename, ['Content-Type' => 'image/png'])
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'type'              => 'image/png',
                ]);

            if (! $response->ok()) {
                Log::error('WhatsApp: media upload failed', [
                    'status'   => $response->status(),
                    'response' => $response->body(),
                ]);
                return null;
            }

            return $response->json('id');
        } catch (\Throwable $e) {
            Log::error('WhatsApp: media upload exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Fetch media metadata from Meta by media_id.
     */
    public function getMediaMetadata(string $mediaId): ?array
    {
        $version = config('services.whatsapp.api_version', 'v19.0');

        $response = Http::withToken($this->accessToken)
            ->get("https://graph.facebook.com/{$version}/{$mediaId}");

        if (! $response->ok()) {
            Log::error('WhatsApp: failed to get media metadata', [
                'media_id' => $mediaId,
                'response' => $response->body(),
            ]);
            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    /**
     * Download media from Meta CDN by media_id.
     * Returns raw binary content or null on failure.
     */
    public function downloadMedia(string $mediaId): ?string
    {
        $metadata = $this->getMediaMetadata($mediaId);
        if (!$metadata) {
            return null;
        }

        $downloadUrl = $metadata['url'] ?? null;
        if (! $downloadUrl) {
            return null;
        }

        // Step 2: download the actual file
        $fileResponse = Http::withToken($this->accessToken)->get($downloadUrl);

        if (! $fileResponse->ok()) {
            Log::error('WhatsApp: failed to download media', ['url' => $downloadUrl]);
            return null;
        }

        return $fileResponse->body();
    }

    /**
     * Core HTTP sender.
     */
    private function send(array $payload): bool
    {
        try {
            $response = Http::withToken($this->accessToken)
                ->post($this->baseUrl, $payload);

            if (! $response->ok()) {
                Log::error('WhatsApp send failed', [
                    'status'   => $response->status(),
                    'response' => $response->body(),
                    'payload'  => $payload,
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('WhatsApp send exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
