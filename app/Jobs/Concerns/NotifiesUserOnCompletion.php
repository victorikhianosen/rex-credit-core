<?php

namespace App\Jobs\Concerns;

use App\Models\User;
use App\Services\Notifications\NotificationSocketService;
use Illuminate\Support\Facades\Log;

trait NotifiesUserOnCompletion
{
    protected function notifyUser(string $message, int $uploaded = 0, int $skipped = 0, array $errors = [], array $skippedItems = [], ?string $reportUrl = null): void
    {
        $user = $this->resolveNotifyUser();
        if (!$user) {
            return;
        }

        $details = [
            'type'           => $this->notifyType ?? 'upload',
            'user'           => $user,
            'total_uploaded' => $uploaded,
            'skipped_count'  => $skipped,
            'message'        => $message,
            'result_path'    => null,
            'report_url'     => $reportUrl,
            'errors'         => $errors,
            'skipped_items'  => $skippedItems,
        ];

        $view = view('emails.batch_upload_completed', ['details' => $details]);
        tribearcSendMail(config('app.name') . ' - Bulk Upload Completed! - ' . now(), $view, $user->email);

        try {
            app(NotificationSocketService::class)->emit(
                'bulk-upload-completed',
                [
                    'message'  => $message,
                    'uploaded' => $uploaded,
                    'skipped'  => $skipped,
                    'user_id'  => $user->id,
                ],
                'admin-user-' . $user->id,
            );
        } catch (\Throwable $e) {
            Log::warning(class_basename($this) . ': socket notify failed', ['error' => $e->getMessage()]);
        }
    }

    private function resolveNotifyUser(): ?User
    {
        if (isset($this->user) && $this->user instanceof User) {
            return $this->user;
        }
        if (isset($this->userId)) {
            return User::find($this->userId);
        }
        return null;
    }
}
