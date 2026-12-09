<?php

namespace App\Services\Bot\Enums;

enum BotChannel: string
{
    case WhatsApp = 'whatsapp';
    case InApp    = 'in_app';

    /**
     * Derive channel from the session identifier string.
     * In-app identifiers are prefixed with 'app:'.
     */
    public static function fromIdentifier(string $identifier): self
    {
        return str_starts_with($identifier, 'app:') ? self::InApp : self::WhatsApp;
    }

    /**
     * Derive borrower_id from an in-app identifier, or null for WhatsApp.
     */
    public function borrowerIdFromIdentifier(string $identifier): ?int
    {
        if ($this !== self::InApp) {
            return null;
        }

        $id = (int) str_replace('app:', '', $identifier);
        return $id > 0 ? $id : null;
    }

    public function sessionCacheKey(string $identifier): string
    {
        return "bot:session:{$this->value}:{$identifier}";
    }
}
