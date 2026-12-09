<?php

$inlineKey = env('REXPAY_PGP_PUBLIC_KEY');

return [
    'base_url'                => env('REXPAY_BASE_URL', 'https://pgs-sandbox.globalaccelerex.com'),
    'client_id'               => env('REXPAY_CLIENT_ID'),
    'secret_key'              => env('REXPAY_SECRET_KEY'),
    'gpg_bin'                 => env('REXPAY_GPG_BIN', '/usr/bin/gpg'),
    // Inline key takes priority; \n sequences are converted to real newlines for .env compatibility
    'pgp_public_key'          => $inlineKey ? str_replace('\n', "\n", $inlineKey) : null,
    'pgp_public_key_path'     => env('REXPAY_PGP_PUBLIC_KEY_PATH', storage_path('app/rexpay/rexpay_public.asc')),
    'my_public_key_path'       => env('REXPAY_MY_PUBLIC_KEY_PATH', storage_path('app/rexpay/my_public.asc')),
    'client_private_key_path' => env('REXPAY_CLIENT_PRIVATE_KEY_PATH', storage_path('app/rexpay/client_private.asc')),
    'client_passphrase'       => env('REXPAY_CLIENT_PASSPHRASE', ''),
];
