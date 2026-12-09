<?php

namespace App\Services\Baas\Exceptions;

/**
 * No usable answer (timeout, connection drop, 5xx, malformed body). The movement
 * may have happened. Never compensate and never retry under a new reference; look
 * the reference up instead.
 */
class BaasUnknownOutcomeException extends BaasException {}
