<?php

namespace App\Services\Bot\Data;

readonly class BotButtonMessage
{
    /**
     * @param string $body     The message/question body
     * @param array  $buttons  [['id' => string, 'title' => string], ...]  max 3 buttons
     */
    public function __construct(
        public string $body,
        public array  $buttons,
    ) {}

    /**
     * Standard Yes/No confirmation buttons.
     */
    public static function yesNo(string $body): self
    {
        return new self(
            body:    $body,
            buttons: [
                ['id' => 'yes',    'title' => '✅ Confirm'],
                ['id' => 'cancel', 'title' => '❌ Cancel'],
            ],
        );
    }
}
