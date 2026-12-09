<?php

return [
    // Take a database backup before closing the day. Always on in production; the test suite turns
    // it off because the backup reconnects the database, which a transaction-wrapped test cannot follow.
    'backup_before_run' => (bool) env('EOD_BACKUP_BEFORE_RUN', true),

    'queues' => [
        'savings' => env('EOD_QUEUE_SAVINGS', 'default'),
        'loans' => env('EOD_QUEUE_LOANS', 'default'),
        'fixed_deposits' => env('EOD_QUEUE_FIXED_DEPOSITS', 'default'),
        'placements' => env('EOD_QUEUE_PLACEMENTS', 'default'),
        'treasury_bills' => env('EOD_QUEUE_TREASURY_BILLS', 'default'),
        'journals' => env('EOD_QUEUE_JOURNALS', 'default'),
        'backup' => env('EOD_QUEUE_BACKUP', 'default'),
    ],
    'chunks' => [
        'savings_accruals' => (int) env('EOD_CHUNK_SAVINGS_ACCRUALS', 1000),
        'loans' => (int) env('EOD_CHUNK_LOANS', 1000),
        'fixed_deposits' => (int) env('EOD_CHUNK_FIXED_DEPOSITS', 1000),
        'placements' => (int) env('EOD_CHUNK_PLACEMENTS', 1000),
        'treasury_bills' => (int) env('EOD_CHUNK_TREASURY_BILLS', 1000),
    ],
    'savings_interest' => [
        'max_monthly_customer_withdrawals' => (int) env('EOD_SAVINGS_INTEREST_MAX_MONTHLY_WITHDRAWALS', 3),
    ],
    // GL integrity checks run as the last EOD stage (App\Jobs\RunGlIntegrityCheckJob).
    //   off    — the stage is skipped
    //   report — findings are stored and EOD completes "with exceptions"; never blocks
    //   gate   — a finding not in the accepted baseline (or a check error) fails
    //            the EOD chain, so the business date is not advanced
    'gl_integrity' => [
        'mode' => env('EOD_GL_INTEGRITY_MODE', 'report'),
        // Findings stored per check per run; the run still counts them all.
        'max_findings_per_check' => (int) env('EOD_GL_INTEGRITY_MAX_FINDINGS', 500),
    ],
    'provisioning' => [
        'general_gl_code' => env('PROVISION_GENERAL_GL_CODE', '20230001'),
        'specific_gl_code' => env('PROVISION_SPECIFIC_GL_CODE', '20220001'),
        'expense_gl_code' => env('PROVISION_EXPENSE_GL_CODE', '50090001'),
    ],
];
