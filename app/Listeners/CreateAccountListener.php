<?php

namespace App\Listeners;

use App\Events\AccountCreated;
use App\Services\SavingsAccountService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

class CreateAccountListener implements ShouldQueue
{
    use InteractsWithQueue;

    protected SavingsAccountService $savingsAccountService;

    public $tries = 3;
    public $timeout = 120;

    public function __construct(SavingsAccountService $savingsAccountService)
    {
        $this->savingsAccountService = $savingsAccountService;
    }

    public function handle(AccountCreated $event)
    {
        \Log::info('Queued listener started', $event->accountData);

        try {
            $res = $this->savingsAccountService->createSavingsAccount($event->accountData, true);
            if (empty($res['ok'])) {
                throw new \RuntimeException($res['message'] ?? 'Savings account creation failed.');
            }
            \Log::info('Account created successfully');
        } catch (Throwable $e) {
            \Log::error('Account creation failed', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
                'data'    => $event->accountData,
            ]);

            throw $e; // mark job as failed so Laravel calls failed()
        }
    }

    public function failed(Throwable $exception)
    {
        // This is called if the job fails completely after retries
        \Log::error('Queued job permanently failed', [
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
