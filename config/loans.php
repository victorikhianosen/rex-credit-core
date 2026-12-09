<?php

return [
    // A wallet must hold at least this much before a business loan application can be started from it.
    'min_start_balance' => (float) env('LOAN_MIN_BALANCE', 5000),

    // Held, not taken: the wallet must be able to cover the credit bureau search fee.
    'credit_bureau_fee' => (float) env('CREDIT_BUREAU_FEE', 5000),
];
