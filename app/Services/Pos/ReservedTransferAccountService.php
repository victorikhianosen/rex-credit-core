<?php

namespace App\Services\Pos;

use App\Models\Company;
use App\Models\ReservedTransferAccount;
use App\Models\Savings;
use App\Models\Terminal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReservedTransferAccountService
{
    public function reserveForInvoice(int $companyId, Terminal $terminal, string $invoiceId, float $amount): ReservedTransferAccount
    {
        $ttlMinutes = (int) config('pos.transfer_reservation_ttl_minutes', 30);
        $ttlMinutes = $ttlMinutes > 0 ? $ttlMinutes : 30;
        $now = now();
        $expiresAt = $now->copy()->addMinutes($ttlMinutes);

        return DB::transaction(function () use ($companyId, $terminal, $invoiceId, $amount, $now, $expiresAt) {
            $this->expireStaleReservations($companyId, $now);
            $this->ensurePoolInitialized($companyId);
            $terminalSavings = $this->resolveTerminalSavings($terminal, $companyId);

            $existing = ReservedTransferAccount::query()
                ->where('company_id', $companyId)
                ->where('invoice_id', $invoiceId)
                ->where('serial_no', $terminal->serial_no)
                ->where('status', 'reserved')
                ->where('expires_at', '>', $now)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            $account = ReservedTransferAccount::query()
                ->where('company_id', $companyId)
                ->whereIn('status', ['available', 'expired', 'funded'])
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$account) {
                throw new PosValidationException('No reserved transfer account is currently available');
            }

            $account->savings_id = $terminalSavings->id;
            $account->terminal_id = $terminal->id;
            $account->serial_no = $terminal->serial_no;
            $account->status = 'reserved';
            $account->invoice_id = $invoiceId;
            $account->expected_amount = $amount;
            $account->reserved_at = $now;
            $account->expires_at = $expiresAt;
            $account->funded_at = null;
            $account->funded_transaction_id = null;
            $account->last_payment_reference = null;
            $account->save();

            return $account;
        });
    }

    public function syncCompanyPool(int $companyId): array
    {
        return DB::transaction(function () use ($companyId) {
            return $this->syncCompanyPoolLocked($companyId);
        });
    }

    public function findReservationForTransfer(string $accountNumber): ?ReservedTransferAccount
    {
        return ReservedTransferAccount::query()
            ->where('account_number', $accountNumber)
            ->where('status', 'reserved')
            ->lockForUpdate()
            ->first();
    }

    public function isActiveForAmount(ReservedTransferAccount $reservation, float $amount): bool
    {
        if ($reservation->status !== 'reserved') {
            return false;
        }

        if (!$reservation->expires_at || now()->greaterThan($reservation->expires_at)) {
            return false;
        }

        return abs((float) $reservation->expected_amount - $amount) < 0.000001;
    }

    public function expireReservation(ReservedTransferAccount $reservation): void
    {
        $reservation->status = 'expired';
        $reservation->reserved_at = null;
        $reservation->expires_at = null;
        $reservation->terminal_id = null;
        $reservation->serial_no = null;
        $reservation->invoice_id = null;
        $reservation->expected_amount = null;
        $reservation->save();
    }

    public function markFunded(ReservedTransferAccount $reservation, int $transactionId, string $paymentReference): void
    {
        $reservation->status = 'funded';
        $reservation->funded_at = now();
        $reservation->funded_transaction_id = $transactionId;
        $reservation->last_payment_reference = $paymentReference;
        $reservation->save();
    }

    public function releaseToAvailable(ReservedTransferAccount $reservation, ?int $transactionId = null, ?string $paymentReference = null): void
    {
        $reservation->status = 'available';
        $reservation->reserved_at = null;
        $reservation->expires_at = null;
        $reservation->terminal_id = null;
        $reservation->serial_no = null;
        $reservation->invoice_id = null;
        $reservation->expected_amount = null;
        $reservation->funded_at = now();
        $reservation->funded_transaction_id = $transactionId;
        $reservation->last_payment_reference = $paymentReference;
        $reservation->save();
    }

    public function expireStaleReservations(?int $companyId = null, ?Carbon $now = null): int
    {
        $now = $now ?: now();
        $query = ReservedTransferAccount::query()
            ->where('status', 'reserved')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now);

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        }

        return $query->update([
            'status' => 'expired',
            'reserved_at' => null,
            'expires_at' => null,
            'terminal_id' => null,
            'serial_no' => null,
            'invoice_id' => null,
            'expected_amount' => null,
            'updated_at' => $now,
        ]);
    }

    private function resolveTerminalSavings(Terminal $terminal, int $companyId): Savings
    {
        $savings = null;

        if (!empty($terminal->savings_id)) {
            $savings = Savings::query()->withoutGlobalScopes()->find((int) $terminal->savings_id);
        }

        if (!$savings && !empty($terminal->savings_account_number)) {
            $savings = Savings::query()->withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('account_number', $terminal->savings_account_number)
                ->first();
        }

        if (!$savings || (int) $savings->company_id !== $companyId) {
            throw new PosValidationException("Terminal {$terminal->serial_no} does not have a valid linked savings account.");
        }

        return $savings;
    }

    private function ensurePoolInitialized(int $companyId): void
    {
        $exists = ReservedTransferAccount::query()
            ->where('company_id', $companyId)
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            return;
        }

        $this->syncCompanyPoolLocked($companyId);
    }

    private function syncCompanyPoolLocked(int $companyId): array
    {
        $company = Company::query()->lockForUpdate()->findOrFail($companyId);
        $range = resolvePayWithTransferRangeForCompany($company);

        $created = 0;

        for ($number = (int) $range['start']; $number <= (int) $range['end']; $number++) {
            $accountNumber = (string) $number;

            $account = ReservedTransferAccount::query()
                ->where('company_id', $companyId)
                ->where('account_number', $accountNumber)
                ->lockForUpdate()
                ->first();

            if ($account) {
                continue;
            }

            ReservedTransferAccount::query()->create([
                'company_id' => $companyId,
                'savings_id' => null,
                'account_number' => $accountNumber,
                'status' => 'available',
            ]);
            $created++;
        }

        return [
            'company_id' => $companyId,
            'range_start' => (int) $range['start'],
            'range_end' => (int) $range['end'],
            'created' => $created,
            'updated' => 0,
            'total' => (int) $range['size'],
        ];
    }
}
