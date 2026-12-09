<?php

return [
    // Card payments into a wallet, in naira.
    'card_min' => (float) env('CARD_PAYMENT_MIN', 500),
    'card_max' => (float) env('CARD_PAYMENT_MAX', 5000000),
];
