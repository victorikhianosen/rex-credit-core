<?php

namespace App\Services\Baas\Exceptions;

/** BaaS answered and did NOT perform the movement. Safe to release holds and fail. */
class BaasRejectedException extends BaasException {}
