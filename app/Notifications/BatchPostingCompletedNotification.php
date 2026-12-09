<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BatchPostingCompletedNotification extends Notification
{
    use Queueable;

    protected $data;

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        // return [
        //     'message' => $this->data['message'] ?? 'Your batch posting has been processed successfully.',
        // ];
        return [
            'message' => 'Your borrower bulk upload is complete.',
            'result_path' => $this->data['result_path'] ?? null,
            'type' => $this->data['type'] ?? null,
        ];
    }
}