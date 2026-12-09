<?php

return [
    'matching' => [
        'high_confidence' => env('BOT_FAQ_HIGH_CONFIDENCE', 0.72),
        'medium_confidence' => env('BOT_FAQ_MEDIUM_CONFIDENCE', 0.52),
        'max_candidates' => env('BOT_FAQ_MAX_CANDIDATES', 5),
    ],

    'web_fallback' => [
        'enabled' => env('BOT_FAQ_WEB_FALLBACK_ENABLED', true),
        'model' => env('OPENAI_WEB_SEARCH_MODEL', env('OPENAI_MODEL', 'gpt-4o')),
        'tool' => env('OPENAI_WEB_SEARCH_TOOL', 'web_search'),
        'timeout' => env('BOT_FAQ_WEB_TIMEOUT', 45),
        'max_output_tokens' => env('BOT_FAQ_WEB_MAX_OUTPUT_TOKENS', 700),
        'allowed_domains' => array_filter(array_map(
            'trim',
            explode(',', (string) env('BOT_FAQ_WEB_ALLOWED_DOMAINS', ''))
        )),
    ],
];
