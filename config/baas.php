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

];
