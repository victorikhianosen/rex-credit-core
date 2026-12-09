<?php

namespace App\Services;

use App\Models\Borrower;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FcmService
{
    private static ?\Kreait\Firebase\Contract\Messaging $messaging = null;

    // ─── Public static API ────────────────────────────────────────────────────

    /**
     * Send to one borrower.
     *
     * $notification = ['title'=>'', 'body'=>'', 'type'=>'', 'uri'=>'']
     * $data         = any extra key-value pairs the Flutter app needs
     */
    public static function toUser(int $borrowerId, array $notification, array $data = [], ?int $staffId = null): array
    {
        $borrower = Borrower::withoutGlobalScopes()->select('id', 'company_id', 'fcm_token')->find($borrowerId);
        if (!$borrower || empty($borrower->fcm_token)) {
            return [0, 0];
        }

        [$success, $failure] = static::dispatch([$borrower->fcm_token], $notification, $data);
        static::log($borrower->company_id, $notification, $data, 'user', $borrowerId, $success, $failure, $staffId);

        return [$success, $failure];
    }

    /**
     * Send to a list of borrower IDs.
     */
    public static function toMany(array $borrowerIds, int $companyId, array $notification, array $data = [], ?int $staffId = null): void
    {
        $tokens = Borrower::withoutGlobalScopes()
            ->whereIn('id', $borrowerIds)
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->toArray();

        if (empty($tokens)) {
            return;
        }

        [$success, $failure] = static::dispatch($tokens, $notification, $data);
        static::log($companyId, $notification, $data, 'broadcast', null, $success, $failure, $staffId);
    }

    /**
     * Broadcast to all borrowers in a company.
     */
    public static function broadcast(int $companyId, array $notification, array $data = [], ?int $staffId = null): void
    {
        $tokens = Borrower::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->toArray();

        if (empty($tokens)) {
            return;
        }

        [$success, $failure] = static::dispatch($tokens, $notification, $data);
        static::log($companyId, $notification, $data, 'broadcast', null, $success, $failure, $staffId);
    }

    // ─── Internal ─────────────────────────────────────────────────────────────

    public static function dispatchPublic(array $tokens, array $notification, array $data): array
    {
        return static::dispatch($tokens, $notification, $data);
    }

    private static function dispatch(array $tokens, array $notification, array $data): array
    {
        $messaging = static::messaging();
        if ($messaging === null) {
            return [0, count($tokens)];
        }

        $title = $notification['title'] ?? '';
        $body  = $notification['body']  ?? '';

        // FCM data values must all be strings
        $fcmData = array_merge(
            ['type' => $notification['type'] ?? 'general', 'uri' => $notification['uri'] ?? ''],
            $data
        );
        $fcmData = array_map('strval', $fcmData);

        $success = 0;
        $failure = 0;

        foreach (array_chunk($tokens, 500) as $batch) {
            try {
                $message = CloudMessage::new()
                    ->withNotification(Notification::create($title, $body))
                    ->withData($fcmData);

                $report  = $messaging->sendMulticast($message, $batch);
                $success += $report->successes()->count();
                $failure += $report->failures()->count();
            } catch (\Throwable $e) {
                Log::error('FcmService: dispatch error — ' . $e->getMessage());
                $failure += count($batch);
            }
        }

        return [$success, $failure];
    }

    private static function messaging(): ?\Kreait\Firebase\Contract\Messaging
    {
        if (static::$messaging !== null) {
            return static::$messaging;
        }

        $credPath = config('services.firebase.credentials') ?: config_path('firebase_credentials.json');
        if (!file_exists($credPath)) {
            Log::error('FcmService: firebase_credentials.json not found at: ' . $credPath);
            return null;
        }

        try {
            static::$messaging = (new Factory)
                ->withServiceAccount($credPath)
                ->createMessaging();
        } catch (\Throwable $e) {
            Log::error('FcmService: factory init failed — ' . $e->getMessage());
            return null;
        }

        return static::$messaging;
    }

    private static function log(
        int $companyId,
        array $notification,
        array $data,
        string $targetType,
        ?int $targetBorrowerId,
        int $success,
        int $failure,
        ?int $staffId
    ): void {
        try {
            DB::table('push_notification_logs')->insert([
                'company_id'         => $companyId,
                'sent_by_staff_id'   => $staffId,
                'title'              => $notification['title'] ?? '',
                'body'               => $notification['body']  ?? '',
                'type'               => $notification['type']  ?? 'general',
                'uri'                => $notification['uri']   ?? null,
                'data'               => !empty($data) ? json_encode($data) : null,
                'target_type'        => $targetType,
                'target_borrower_id' => $targetBorrowerId,
                'success_count'      => $success,
                'failure_count'      => $failure,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('FcmService: log insert failed — ' . $e->getMessage());
        }
    }
}
