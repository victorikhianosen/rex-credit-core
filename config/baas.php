<?php

/*
| Rebuilt on the server: the original config/baas.php was never committed.
| Only keys that map to a variable in the environment are defined here; every
| other key is left out on purpose so the default written at each config() call
| site in the code still applies. Add the remaining business settings from the
| original file if you find it.
*/

return [

    'api_key' => env('BAAS_API_KEY'),
    'base_url' => env('BAAS_BASE_URL'),
    'driver' => env('BAAS_DRIVER'),
    'rex_bank_name' => env('BAAS_REX_BANK_NAME'),
    'webhook_secret' => env('BAAS_WEBHOOK_SECRET'),

    // Plain HTTP client settings, not business values — safe to default here rather
    // than leave null (HttpBaasGateway::client() has no fallback of its own, so a
    // null timeout crashes PendingRequest::timeout() with a TypeError before any
    // request is even sent).
    'timeout' => (int) env('BAAS_TIMEOUT', 30),
    'connect_timeout' => (int) env('BAAS_CONNECT_TIMEOUT', 10),

    // Webhook signature timestamp tolerance; reconciliation windows. Also plain
    // operational settings, not lending/business decisions.
    'webhook_tolerance_seconds' => (int) env('BAAS_WEBHOOK_TOLERANCE_SECONDS', 300),
    'reconcile_min_age_minutes' => (int) env('BAAS_RECONCILE_MIN_AGE_MINUTES', 60),
    'reconcile_not_found_after_minutes' => (int) env('BAAS_RECONCILE_NOT_FOUND_AFTER_MINUTES', 1440),

    // Real business/bank values below — left unset until supplied: rex_bank_code
    // and cash_gl_coa_id are both already null-safe at their call sites (see
    // BaasPartnerAdapter::sendMoney() and BaasReconciler::checkMaster()).
    'rex_bank_code' => env('BAAS_REX_BANK_CODE'),
    'cash_gl_coa_id' => env('BAAS_CASH_GL_COA_ID'),
    // The account debited for every loan disbursement before the customer's wallet is
    // credited — see LoanCashMovements::disburseViaParent().
    'parent_account' => env('BAAS_REX_PARENT_ACCOUNT'),
    'parity_scope' => env('BAAS_PARITY_SCOPE'),
    'loans_via_baas' => (bool) env('BAAS_LOANS_VIA_BAAS', false),
    'loans_enabled_since' => env('BAAS_LOANS_ENABLED_SINCE'),

];
