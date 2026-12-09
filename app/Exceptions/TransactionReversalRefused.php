<?php

namespace App\Exceptions;

/**
 * A reversal was refused for a business reason (wrong status, provider says the
 * money already left, receiver can't cover it, ...). The message is safe to show
 * to staff as-is.
 */
class TransactionReversalRefused extends \RuntimeException {}
