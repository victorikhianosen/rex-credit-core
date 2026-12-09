<?php

/*
| Rebuilt on the server: the original config/payload_encryption.php was never committed.
| Only keys that map to a variable in the environment are defined here; every
| other key is left out on purpose so the default written at each config() call
| site in the code still applies. Add the remaining business settings from the
| original file if you find it.
*/

return [

    'enabled' => env('PAYLOAD_ENCRYPTION'),
    'key' => env('PAYLOAD_ENCRYPTION_KEY'),

];
