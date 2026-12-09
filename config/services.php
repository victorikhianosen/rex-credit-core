<?php

/*
| Rebuilt on the server: the original config/services.php was never committed.
| Only keys that map to a variable in the environment are defined here; every
| other key is left out on purpose so the default written at each config() call
| site in the code still applies. Add the remaining business settings from the
| original file if you find it.
*/

return [

    'buypower' => [
        'base_url' => env('BUYPOWER_BASE_URL'),
        'token' => env('BUYPOWER_TOKEN'),
    ],
    'cardservice' => [
        'base_url' => env('CARDSERVICE_BASE_URL'),
        'client_id' => env('CARDSERVICE_CLIENT_ID'),
        'client_secret' => env('CARDSERVICE_CLIENT_SECRET'),
        'source_code' => env('CARDSERVICE_SOURCE_CODE'),
    ],
    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
    ],
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL'),
    ],
    'paystack' => [
        'payment_url' => env('PAYSTACK_PAYMENT_URL'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
    ],
    'qoreid' => [
        'client_id' => env('QOREID_CLIENT_ID'),
        'client_secret' => env('QOREID_CLIENT_SECRET'),
    ],
    'quickteller' => [
        'base_url' => env('QUICKTELLER_BASE_URL'),
        'client_id' => env('QUICKTELLER_CLIENT_ID'),
        'client_secret' => env('QUICKTELLER_CLIENT_SECRET'),
        'token_url' => env('QUICKTELLER_TOKEN_URL'),
    ],
    'rex_ai' => [
        'timeout' => env('REX_AI_TIMEOUT'),
        'url' => env('REX_AI_URL'),
    ],
    'rex_app' => [
        'api_key' => env('REX_APP_API_KEY'),
        'bank_code' => env('REX_APP_BANK_CODE'),
        'base_url' => env('REX_APP_BASE_URL'),
        'base_url_dev' => env('REX_APP_BASE_URL_DEV'),
        'local_account_numbers' => env('REX_APP_LOCAL_ACCOUNT_NUMBERS'),
        'nibss_inflow_gl' => env('NIBSS_INFLOW_GL_COA_ID'),
        'transfer_secret' => env('REX_TRANSFER_SECRET_KEY'),
    ],
    'rexapp' => [
        'client_id' => env('CLIENT_ID'),
        'client_secret' => env('CLIENT_SECRET'),
        'nibss_webhook_secret' => env('NIBSS_WEBHOOK_SECRET'),
        'x_client_id' => env('X_CLIENT_ID'),
        'x_client_secret' => env('X_CLIENT_SECRET'),
        'x_source_code' => env('X_SOURCE_CODE'),
    ],
    'sls_esb' => [
        'base_url' => env('SLS_ESB_BASE_URL'),
        'concurrency' => env('SLS_ESB_CONCURRENCY'),
        'timeout' => env('SLS_ESB_TIMEOUT'),
        'token' => env('SLS_ESB_TOKEN'),
    ],
    'sms' => [
        'api_key' => env('SMS_API_KEY'),
        'base_url' => env('SMS_BASE_URL'),
        'enabled' => env('SMS_ENABLED'),
        'provider' => env('SMS_PROVIDER'),
        'sender_id' => env('SMS_SENDER_ID'),
    ],
    'topupbox' => [
        'api_key' => env('TOPUPBOX_API_KEY'),
        'base_url' => env('TOPUPBOX_BASE_URL'),
    ],
    'whatsapp' => [
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'api_version' => env('WHATSAPP_API_VERSION'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'enabled' => env('WHATSAPP_ENABLED'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'session_store' => env('WHATSAPP_SESSION_STORE'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
    ],

];
