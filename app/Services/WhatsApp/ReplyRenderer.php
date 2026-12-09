<?php

namespace App\Services\WhatsApp;

use App\Models\BotConversation;

class ReplyRenderer
{
    /**
     * Returns the requested language ('english', 'pidgin') if the message is a
     * language-switch request, or null if it is not.
     */
    public function detectLanguageSwitch(?string $text): ?string
    {
        if (!is_string($text) || trim($text) === '') {
            return null;
        }

        $normalized = strtolower(trim($text));

        $toEnglish = [
            'reply in english', 'speak english', 'switch to english', 'respond in english',
            'use english', 'talk to me in english', 'write in english', 'english please',
            'please use english', 'english only', 'change to english', 'back to english',
        ];

        $toPidgin = [
            'reply in pidgin', 'speak pidgin', 'switch to pidgin', 'use pidgin',
            'talk pidgin', 'reply pidgin', 'pidgin please', 'change to pidgin',
            'reply naija', 'use naija', 'speak naija',
        ];

        foreach ($toEnglish as $phrase) {
            if (str_contains($normalized, $phrase)) {
                return 'english';
            }
        }

        foreach ($toPidgin as $phrase) {
            if (str_contains($normalized, $phrase)) {
                return 'pidgin';
            }
        }

        return null;
    }

    public function detectPreferredStyle(?string $text): string
    {
        if (!is_string($text) || trim($text) === '') {
            return 'english';
        }

        $normalized = strtolower(trim($text));

        $markers = [
            'abeg', 'dey', 'wetin', 'how far', 'no wahala', 'una', ' fit ', ' wan ',
            'make i', 'wey', 'oga', 'bros', 'shey', 'sef', 'small small', 'i no',
            'i dey', 'e no', 'na wetin', 'how much remain', 'make una',
        ];

        foreach ($markers as $marker) {
            if (str_contains(' ' . $normalized . ' ', $marker)) {
                return 'pidgin';
            }
        }

        return 'english';
    }

    public function render(?BotConversation $session, string $reply): string
    {
        $style = $session?->pending_data['preferred_reply_style'] ?? 'english';

        if ($style !== 'pidgin') {
            return $reply;
        }

        $map = [
            'Hello.' => 'How far.',
            'Hello' => 'How far',
            'No problem!' => 'No wahala!',
            'No problem' => 'No wahala',
            'Sorry' => 'Sorry o',
            'I can help with' => 'I fit help with',
            'I can help you' => 'I fit help you',
            'What would you like to do?' => 'Wetin you want make I do for you?',
            'Let me check your account balance for you.' => 'Make I check your account balance for you.',
            'Let me pull your recent transactions for you.' => 'Make I bring your recent transactions for you.',
            'Let me search your transactions for that.' => 'Make I search your transactions for that one.',
            'Let me get your account details for receiving money.' => 'Make I bring your account details make you fit receive money.',
            'Please try again.' => 'Abeg try again.',
            'Please try again in a moment.' => 'Abeg try again small time.',
            'Your current available balance is' => 'Your current available balance na',
            'How can I help you today?' => 'How I fit help you today?',
            'Please start over by typing' => 'Abeg start again by typing',
            'Please check and try again.' => 'Abeg check am well and try again.',
            'Thanks for the image!' => 'Thanks for the image o!',
            'If you\'re registering, just type' => 'If you dey register, just type',
            'I can only understand text and image messages.' => 'Na only text and image messages I fit understand for now.',
        ];

        return strtr($reply, $map);
    }
}
