<?php


return [
    'test_bank_code'           => env('TESTBANKCODE', '058'),
    'test_bank_account_number' => env('TESTBANKACCOUNTNUMBER', '0236763310'),
    'offer_subscription_gl' => (int) env('NGX_OFFER_SUBSCRIPTION_GL', 0),
    'base_url'    => env('NGX_BASE_URL', 'https://api.ngxgroup.com/exchange/v1'),
    'gateway_url' => env('NGX_GATEWAY_URL', 'https://api.ngxgroup.com'),
    'api_key'     => env('NGX_API_KEY', ''),

];
