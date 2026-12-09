<?php

namespace App\Services\Approvals\Exceptions;

/** Captured payload hash no longer matches — the approved intent was tampered with. */
class PayloadIntegrityException extends ApprovalException {}
