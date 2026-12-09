<?php

namespace App\Services\Nfc;

use App\Models\LedgerTransaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DebitService
{
    public function debit(int $customerId, int $amount, string $rrn): array
    {
        return DB::transaction(function () use ($customerId, $amount, $rrn) {
            $wallet = Wallet::where('customer_id', $customerId)->lockForUpdate()->first();
            if (!$wallet) {
                throw new RuntimeException('Wallet not found');
            }

            if ($wallet->balance < $amount) {
                throw new RuntimeException('Insufficient balance');
            }

            $wallet->balance -= $amount;
            $wallet->save();

            $ledger = LedgerTransaction::create([
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'type' => 'debit',
                'reference' => $rrn,
                'balance_after' => $wallet->balance,
            ]);

            return [
                'balance' => $wallet->balance,
                'ledger_transaction_id' => $ledger->id,
            ];
        });
    }
}
