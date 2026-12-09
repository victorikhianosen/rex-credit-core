<?php

/*
| Rebuilt on the server: the original config/pos.php was never committed.
| Only keys that map to a variable in the environment are defined here; every
| other key is left out on purpose so the default written at each config() call
| site in the code still applies. Add the remaining business settings from the
| original file if you find it.
*/

return [

    'socket_channel' => env('POS_SOCKET_CHANNEL'),
    'socket_event_invoice' => env('POS_SOCKET_EVENT_INVOICE'),
    'socket_event_inward' => env('POS_SOCKET_EVENT_INWARD'),

];
