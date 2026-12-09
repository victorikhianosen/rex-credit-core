<?php

namespace App\Exceptions;

/**
 * An inward suspense request / approval was refused for a business reason (wrong
 * status, the maker approving their own request, missing GL or merchant). The
 * message is safe to show to staff as-is.
 */
class InwardSuspenseRefused extends \RuntimeException {}
