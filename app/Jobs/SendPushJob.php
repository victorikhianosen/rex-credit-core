<?php

namespace App\Jobs;

use App\Models\Borrower;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SendPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 60;

    /**
     * @param string     $target     'user' | 'broadcast'
     * @param int|null   $borrowerId Required when target = 'user'
     * @param int|null   $companyId  Required when target = 'broadcast'
     * @param array      $notification  ['title', 'body', 'type', 'uri']
     * @param array      $data
     * @param int|null   $staffId
     */
    public function __construct(
        protected string $target,
        protected ?int   $borrowerId,
        protected ?int   $companyId,
        protected array  $notification,
        protected array  $data     = [],
        protected ?int   $staffId  = null,
    ) {}

    public function handle(): void
    {
        $this->persist();

        try {
            match ($this->target) {
                'user'      => FcmService::toUser((int) $this->borrowerId, $this->notification, $this->data, $this->staffId),
                'broadcast' => FcmService::broadcast((int) $this->companyId, $this->notification, $this->data, $this->staffId),
                default     => Log::warning('SendPushJob: unknown target', ['target' => $this->target]),
            };
        } catch (\Throwable $e) {
            Log::error('SendPushJob: failed', ['target' => $this->target, 'error' => $e->getMessage()]);
        }
    }

    private function persist(): void
    {
        try {
            $companyId  = $this->companyId;
            $branchId   = null;
            $borrowerId = $this->borrowerId;

            if ($this->target === 'user' && $borrowerId) {
                $borrower  = Borrower::withoutGlobalScopes()->select('company_id', 'branch_id')->find($borrowerId);
                $companyId = $borrower?->company_id ?? $companyId;
                $branchId  = $borrower?->branch_id;
            }

            DB::table('notifications')->insert([
                'id'              => (string) Str::uuid(),
                'type'            => 'App\\Notifications\\AppNotification',
                'notifiable_type' => 'App\\Models\\Borrower',
                'notifiable_id'   => $borrowerId ?? 0,
                'data'            => json_encode([
                    'title'   => $this->notification['title'] ?? '',
                    'message' => $this->notification['body']  ?? '',
                    'type'    => $this->notification['type']  ?? 'general',
                    'uri'     => $this->notification['uri']   ?? '',
                    'channel' => 'app',
                    'sent_by' => 'system',
                ]),
                'read_at'         => null,
                'company_id'      => $companyId,
                'borrower_id'     => $borrowerId,
                'branch_id'       => $branchId,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('SendPushJob: failed to persist notification', ['error' => $e->getMessage()]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendPushJob: all attempts failed', [
            'target'      => $this->target,
            'borrower_id' => $this->borrowerId,
            'error'       => $e->getMessage(),
        ]);
    }
}
