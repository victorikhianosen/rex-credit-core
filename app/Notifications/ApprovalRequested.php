<?php

namespace App\Notifications;

use App\Models\PendingAction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Sent to eligible checkers when a maker submits an action for approval.
 */
class ApprovalRequested extends Notification
{
    use Queueable;

    public function __construct(public readonly PendingAction $action) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'approval_requested',
            'pending_action_id' => $this->action->id,
            'action_key' => $this->action->action_key,
            'title' => $this->action->title,
            'amount' => $this->action->amount,
            'maker_name' => $this->action->maker_name,
            'message' => "{$this->action->maker_name} submitted \"{$this->action->title}\" for your approval.",
            'url' => route('admin.approvals.show', $this->action->id),
        ];
    }
}
