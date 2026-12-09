<?php

namespace App\Notifications;

use App\Models\PendingAction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sent to the maker when their submitted action reaches a terminal decision
 * (approved+executed, approved+failed, rejected, or expired).
 */
class ApprovalDecided extends Notification
{
    use Queueable;

    public function __construct(
        public readonly PendingAction $action,
        public readonly string $outcome, // approved|rejected|expired
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $status = $this->action->status;
        $msg = match ($this->outcome) {
            'rejected' => "Your action \"{$this->action->title}\" was rejected.",
            'expired' => "Your action \"{$this->action->title}\" expired without approval.",
            default => $status === PendingAction::STATUS_EXECUTED
                ? "Your action \"{$this->action->title}\" was approved and executed."
                : "Your action \"{$this->action->title}\" was approved but failed to execute.",
        };

        return [
            'kind' => 'approval_decided',
            'pending_action_id' => $this->action->id,
            'action_key' => $this->action->action_key,
            'outcome' => $this->outcome,
            'status' => $status,
            'message' => $msg,
            'url' => route('admin.approvals.show', $this->action->id),
        ];
    }
}
