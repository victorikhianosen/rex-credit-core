<?php

namespace App\Services\Bills;

use App\Models\BillProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillProviderBalanceService
{
    public function recordSuccessfulPurchase(BillProvider $provider, float $amount, ?BillsService $bills = null): void
    {
        $this->decrementLocalBalance($provider, $amount);
        $this->syncProviderBalance($bills ?? new BillsService());
    }

    public function decrementLocalBalance(BillProvider $provider, float $amount): void
    {
        $amount = round(max($amount, 0), 2);

        if ($amount <= 0) {
            return;
        }

        $safeAmount = number_format($amount, 2, '.', '');

        BillProvider::query()
            ->whereKey($provider->id)
            ->update([
                'balance' => DB::raw('COALESCE(balance, 0) - ' . $safeAmount),
                'updated_at' => now(),
            ]);

        $provider->refresh();
    }

    public function syncProviderBalance(BillsService $bills): ?array
    {
        try {
            $result = $bills->balance();

            $status = $result['status'] ?? null;

            if ($status === 'unsupported') {
                Log::info('BillProviderBalanceService: provider balance sync is unsupported', [
                    'message' => $result['message'] ?? null,
                ]);
            } elseif ($status !== 'success') {
                Log::warning('BillProviderBalanceService: provider balance sync did not succeed', [
                    'status' => $result['status'] ?? null,
                    'message' => $result['message'] ?? null,
                ]);
            }

            return $result;
        } catch (\Throwable $e) {
            Log::warning('BillProviderBalanceService: provider balance sync failed', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
