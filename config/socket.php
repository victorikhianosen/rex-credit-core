<?php

/*
| Rebuilt on the server: the original config/socket.php was never committed.
| Only keys that map to a variable in the environment are defined here; every
| other key is left out on purpose so the default written at each config() call
| site in the code still applies. Add the remaining business settings from the
| original file if you find it.
*/

return [

    'jwt_secret' => env('SOCKET_JWT_SECRET'),
    'node_url' => env('SOCKET_NODE_URL'),
    'secret' => env('SOCKET_SECRET'),

];
