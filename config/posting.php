<?php

/*
| Rebuilt on the server: the original config/posting.php was never committed.
| Only keys that map to a variable in the environment are defined here; every
| other key is left out on purpose so the default written at each config() call
| site in the code still applies. Add the remaining business settings from the
| original file if you find it.
*/

return [

    'batch_upload_max_rows' => env('BATCH_UPLOAD_POSTING_MAX_ROWS'),

];
