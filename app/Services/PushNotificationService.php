<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\Company;
use App\Services\Notifications\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PushNotificationService
{
    public function sendToBorrower(int $borrowerId, string $title, string $message, array $data = []): string
    {
        $borrower = Borrower::find($borrowerId);
        if (!$borrower) {
            throw new \RuntimeException('Borrower not found.');
        }

        $id = $this->storeNotification([
            'notifiable_type' => Borrower::class,
            'notifiable_id' => $borrower->id,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
            'borrower_id' => $borrower->id,
            'title' => $title,
            'message' => $message,
            'sent_by' => 'system',
            'channel' => $data['channel'] ?? null,
            'data' => $data,
        ]);

        NotificationService::socket('app-notification', array_merge($data, [
            'title'       => $title,
            'message'     => $message,
            'channel'     => $data['channel'] ?? null,
            'company_id'  => $borrower->company_id,
            'borrower_id' => $borrower->id,
        ]), $data['channel'] ?? null, $borrower->company_id, $borrower->id);

        NotificationService::push($borrower->id, $title, $message, $data);

        return $id;
    }

    public function sendToCompany(int $companyId, string $title, string $message, array $data = []): string
    {
        $company = Company::find($companyId);
        if (!$company) {
            throw new \RuntimeException('Company not found.');
        }

        $id = $this->storeNotification([
            'notifiable_type' => Company::class,
            'notifiable_id' => $company->id,
            'company_id' => $company->id,
            'branch_id' => null,
            'borrower_id' => null,
            'title' => $title,
            'message' => $message,
            'sent_by' => 'system',
            'channel' => $data['channel'] ?? null,
            'data' => $data,
        ]);

        NotificationService::socket('app-notification', array_merge($data, [
            'title'      => $title,
            'message'    => $message,
            'channel'    => $data['channel'] ?? null,
            'company_id' => $company->id,
        ]), $data['channel'] ?? null, $company->id, null);

        return $id;
    }

    public function sendToChannel(string $channel, string $title, string $message, array $data = []): string
    {
        $id = $this->storeNotification([
            'notifiable_type' => 'channel',
            'notifiable_id' => 0,
            'company_id' => $data['company_id'] ?? null,
            'branch_id' => $data['branch_id'] ?? null,
            'borrower_id' => $data['borrower_id'] ?? null,
            'title' => $title,
            'message' => $message,
            'sent_by' => 'system',
            'channel' => $channel,
            'data' => $data,
        ]);

        NotificationService::socket('app-notification', array_merge($data, [
            'title'   => $title,
            'message' => $message,
            'channel' => $channel,
        ]), $channel, $data['company_id'] ?? null, $data['borrower_id'] ?? null);

        return $id;
    }

    public function sendManual(array $payload): string
    {
        $id = $this->storeNotification($payload + ['sent_by' => 'admin']);

        $title     = $payload['title']   ?? '';
        $body      = $payload['body']    ?? $payload['message'] ?? '';
        $data      = $payload['data']    ?? [];
        $staffId   = $payload['sent_by_staff_id'] ?? null;
        $companyId = (int) ($payload['company_id'] ?? 0);

        $notification = [
            'title' => $title,
            'body'  => $body,
            'type'  => $payload['type'] ?? 'general',
            'uri'   => $payload['uri']  ?? '',
        ];

        if (!empty($payload['target_borrower_id'])) {
            NotificationService::push((int) $payload['target_borrower_id'], $title, $body, $data + ['staffId' => $staffId]);
        } elseif ($companyId) {
            NotificationService::pushToCompany($companyId, $title, $body, $data, $staffId);
        }

        NotificationService::socket('app-notification', array_merge($data, [
            'title'       => $title,
            'message'     => $body,
            'channel'     => $payload['channel'] ?? null,
            'company_id'  => $payload['company_id'] ?? null,
            'borrower_id' => $payload['borrower_id'] ?? null,
        ]), $payload['channel'] ?? null, $payload['company_id'] ?? null, $payload['borrower_id'] ?? null);
        return $id;
    }

    private function storeNotification(array $payload): string
    {
        $id = (string) Str::uuid();
        $data = $payload['data'] ?? [];
        $data['title'] = $payload['title'] ?? $data['title'] ?? null;
        $data['message'] = $payload['message'] ?? $data['message'] ?? null;
        $data['channel'] = $payload['channel'] ?? $data['channel'] ?? null;
        $data['sent_by'] = $payload['sent_by'] ?? $data['sent_by'] ?? null;

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'App\\Notifications\\AppNotification',
            'notifiable_type' => $payload['notifiable_type'],
            'notifiable_id' => $payload['notifiable_id'],
            'data' => json_encode($data),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'company_id' => $payload['company_id'] ?? null,
            'borrower_id' => $payload['borrower_id'] ?? null,
            'branch_id' => $payload['branch_id'] ?? null,
        ]);

        return $id;
    }

}
