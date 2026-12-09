<?php

namespace App\Services\Bot;

use App\Services\Bot\Data\BotButtonMessage;
use App\Services\Bot\Data\BotListMessage;
use App\Services\WhatsApp\WhatsAppSender;

/**
 * Drop-in replacement for WhatsAppSender used by BotDebugController.
 * Captures all outbound sends into an array instead of hitting the WhatsApp API.
 */
class CapturingSender extends WhatsAppSender
{
    private array $captured = [];

    public function __construct()
    {
        // Deliberately skip parent::__construct() — we never send real HTTP requests.
    }

    public function sendText(string $to, string $message): bool
    {
        $this->captured[] = ['type' => 'text', 'to' => $to, 'message' => $message];
        return true;
    }

    public function sendList(string $to, BotListMessage $list): bool
    {
        $this->captured[] = [
            'type'        => 'list',
            'to'          => $to,
            'body'        => $list->body,
            'button_text' => $list->buttonText,
            'sections'    => $list->sections,
        ];
        return true;
    }

    public function sendButtons(string $to, BotButtonMessage $buttons): bool
    {
        $this->captured[] = [
            'type'    => 'buttons',
            'to'      => $to,
            'body'    => $buttons->body,
            'buttons' => $buttons->buttons,
        ];
        return true;
    }

    public function sendTemplate(string $to, string $templateName, string $languageCode, array $bodyParams = []): bool
    {
        $this->captured[] = ['type' => 'template', 'to' => $to, 'template' => $templateName, 'params' => $bodyParams];
        return true;
    }

    public function sendImageUrl(string $to, string $imageUrl, string $caption = ''): bool
    {
        $this->captured[] = ['type' => 'image_url', 'to' => $to, 'url' => $imageUrl, 'caption' => $caption];
        return true;
    }

    public function sendImageById(string $to, string $mediaId, string $caption = ''): bool
    {
        $this->captured[] = ['type' => 'image_id', 'to' => $to, 'media_id' => $mediaId, 'caption' => $caption];
        return true;
    }

    public function markRead(string $messageId): bool
    {
        return true;
    }

    public function downloadMedia(string $mediaId): ?string
    {
        return null;
    }

    /** @return list<array> All send calls made during this request. */
    public function getCaptured(): array
    {
        return $this->captured;
    }

    /**
     * The first captured reply in a human-readable form, regardless of type.
     * Text → the message string.
     * List → body + bulleted row titles.
     * Buttons → body + button labels.
     */
    public function firstReply(): ?string
    {
        $first = $this->captured[0] ?? null;
        if ($first === null) {
            return null;
        }

        return match ($first['type']) {
            'text'    => $first['message'],
            'list'    => $this->formatListForDebug($first),
            'buttons' => $this->formatButtonsForDebug($first),
            default   => null,
        };
    }

    private function formatListForDebug(array $item): string
    {
        $lines = [$item['body'], '', '[List: ' . $item['button_text'] . ']'];
        foreach ($item['sections'] as $section) {
            if (! empty($section['title'])) {
                $lines[] = '  ' . $section['title'] . ':';
            }
            foreach ($section['rows'] as $row) {
                $desc  = isset($row['description']) ? ' — ' . $row['description'] : '';
                $lines[] = '    • [' . $row['id'] . '] ' . $row['title'] . $desc;
            }
        }
        return implode("\n", $lines);
    }

    private function formatButtonsForDebug(array $item): string
    {
        $lines = [$item['body'], ''];
        foreach ($item['buttons'] as $btn) {
            $lines[] = '  [' . $btn['id'] . '] ' . $btn['title'];
        }
        return implode("\n", $lines);
    }
}
