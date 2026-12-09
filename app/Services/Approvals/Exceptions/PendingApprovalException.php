<?php

namespace App\Services\Approvals\Exceptions;

use App\Models\PendingAction;

/**
 * Thrown by the RequiresApproval trait when an action was captured for
 * approval instead of executed. Controllers catch this and turn it into a
 * "submitted for approval" flash message.
 */
class PendingApprovalException extends ApprovalException
{
    public function __construct(public readonly PendingAction $pendingAction)
    {
        parent::__construct('This action was submitted for approval.');
    }
}
