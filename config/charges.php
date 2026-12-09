<?php

return [
    'default_gl_target' => 'fees_gl',
    'fallback_gl_target' => 'bank_gl',
    'definitions' => [
        'commission' => [
            'description' => 'Transaction fees',
            'narration' => 'Transaction fees',
            'gl_target' => 'fees_gl',
            'fallback_gl_target' => 'bank_gl',
        ],
        'stamp_duty' => [
            'description' => 'Stamp duty',
            'narration' => 'Stamp duty',
            'gl_target' => 'fees_gl',
            'fallback_gl_target' => 'bank_gl',
        ],
        'processing_fee' => [
            'description' => 'Processing fee',
            'narration' => 'Processing fee',
            'gl_target' => 'fees_gl',
            'fallback_gl_target' => 'bank_gl',
        ],
    ],
];

