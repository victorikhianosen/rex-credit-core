<?php

namespace App\Services\Bot\Data;

readonly class BotListMessage
{
    /**
     * @param string $body        Message text shown above the list opener button
     * @param string $buttonText  Label on the button that opens the list (max 20 chars)
     * @param array  $sections    [
     *                                ['title' => string, 'rows' => [
     *                                    ['id' => string, 'title' => string, 'description' => ?string],
     *                                ]]
     *                            ]
     *                            WhatsApp max: 10 rows total across all sections.
     */
    public function __construct(
        public string $body,
        public string $buttonText,
        public array  $sections,
    ) {}
}
