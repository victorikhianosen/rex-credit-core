<?php

namespace App\Services;

use App\Mail\SettlementFloatLowBalance;
use App\Models\SettlementFloat;
use App\Models\SettlementFloatMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Running balance of our prefunded CIP (CoralPay) float, which CoralPay has no
 * balance API for. Ops anchor the number (funding / statement adjustment) and
 * the sync lowers it by every CIP outward transfer rexmobileapp records.
 *
 * Kept entirely off the transfer path: the sync only *reads* savings_transactions
 * (InnoDB consistent reads, no locks) strictly by primary key — the table has no
 * secondary indexes — and the only row it locks is its own settlement_floats row.
 * A slow or broken sync therefore never delays or fails a transfer; the number
 * just lags.
 *
 * Rows are keyed by savings_transactions.id, never reference: Phase 3 finalize
 * rewrites the TRF-… reference to the provider's.
 */
class SettlementFloatService
{
    private const PAGE_SIZE = 1000;
    private const MAX_PAGES_PER_RUN = 10;

    /**
     * Rows younger than this are left for the next run: an auto-increment id is
     * assigned at insert but only visible at commit, so a lower id can appear
     * after a higher one. Advancing the cursor past very fresh rows could skip it.
     */
    private const SETTLE_SECONDS = 30;

    /** Terminal statuses where the money never left (or came back to) the float. */
    private const RETURNED_STATUSES = ['failed', 'reversed'];

    public function forCompany(int $companyId, string $provider = SettlementFloat::PROVIDER_CIP): ?SettlementFloat
    {
        return SettlementFloat::where('company_id', $companyId)->where('provider', $provider)->first();
    }

    /**
     * First-time setup. The cursor starts at the current newest transaction so
     * historical transfers are never charged against the opening balance.
     */
    public function setUp(int $companyId, float $openingBalance, string $note, string $staffName, string $provider = SettlementFloat::PROVIDER_CIP): SettlementFloat
    {
        return DB::transaction(function () use ($companyId, $openingBalance, $note, $staffName, $provider) {
            $float = SettlementFloat::create([
                'company_id'        => $companyId,
                'provider'          => $provider,
                'balance'           => 0,
                'last_synced_tx_id' => (int) DB::table('savings_transactions')->max('id'),
                'last_synced_at'    => now(),
            ]);

            $this->applyManual($float, SettlementFloatMovement::TYPE_ADJUSTMENT, $openingBalance, 'Opening balance: ' . $note, null, $staffName);

            return $float;
        });
    }

    public function recordFunding(SettlementFloat $float, float $amount, ?string $reference, ?string $note, string $staffName): void
    {
        DB::transaction(function () use ($float, $amount, $reference, $note, $staffName) {
            $locked = SettlementFloat::lockForUpdate()->findOrFail($float->id);
            $this->applyManual($locked, SettlementFloatMovement::TYPE_FUNDING, $amount, $note, $reference, $staffName);
        });

        $this->checkAlerts($float->fresh());
    }

    /** Re-anchor to the balance on the provider's statement. */
    public function adjustTo(SettlementFloat $float, float $actualBalance, string $note, string $staffName): void
    {
        DB::transaction(function () use ($float, $actualBalance, $note, $staffName) {
            $locked = SettlementFloat::lockForUpdate()->findOrFail($float->id);
            $delta = round($actualBalance - $locked->balance, 2);
            $this->applyManual($locked, SettlementFloatMovement::TYPE_ADJUSTMENT, $delta, $note, null, $staffName);
        });

        $this->checkAlerts($float->fresh());
    }

    /**
     * @return array{counted: int, returned: int, closed: int}
     */
    public function sync(SettlementFloat $float): array
    {
        $stats = DB::transaction(function () use ($float) {
            $locked = SettlementFloat::lockForUpdate()->findOrFail($float->id);
            $stats = ['counted' => 0, 'returned' => 0, 'closed' => 0];

            $this->resolveOpenTransfers($locked, $stats);
            $this->countNewTransfers($locked, $stats);

            $locked->last_synced_at = now();
            $locked->save();

            return $stats;
        });

        // Mail goes out only after the float lock is released.
        $this->checkAlerts($float->fresh());

        return $stats;
    }

    /**
     * Transfers counted while pending: once final, close them, crediting the
     * float back if the provider never paid out.
     */
    private function resolveOpenTransfers(SettlementFloat $float, array &$stats): void
    {
        $open = SettlementFloatMovement::where('settlement_float_id', $float->id)
            ->where('type', SettlementFloatMovement::TYPE_TRANSFER)
            ->where('is_open', true)
            ->get();

        if ($open->isEmpty()) {
            return;
        }

        $rows = DB::table('savings_transactions')
            ->whereIn('id', $open->pluck('savings_transaction_id'))
            ->get(['id', 'status_id', 'deleted_at'])
            ->keyBy('id');

        foreach ($open as $movement) {
            $row = $rows->get($movement->savings_transaction_id);

            if ($row && $row->deleted_at === null && in_array($row->status_id, self::RETURNED_STATUSES, true)) {
                $this->apply($float, [
                    'type'                   => SettlementFloatMovement::TYPE_TRANSFER_RETURN,
                    'amount'                 => -$movement->amount,
                    'fee'                    => $movement->fee,
                    'savings_transaction_id' => $movement->savings_transaction_id,
                    'reference'              => $movement->reference,
                    'note'                   => "Transfer {$row->status_id}",
                    'created_by'             => 'system',
                ]);
                $movement->update(['is_open' => false]);
                $stats['returned']++;
                continue;
            }

            if (!$row || $row->deleted_at !== null) {
                // Row gone — outcome unknown, so assume the money left (errs toward alerting early).
                Log::warning('SettlementFloatService: open transfer row missing or deleted; kept as spent', [
                    'settlement_float_id'    => $float->id,
                    'savings_transaction_id' => $movement->savings_transaction_id,
                ]);
                $movement->update(['is_open' => false]);
                $stats['closed']++;
                continue;
            }

            if ($row->status_id === 'successful') {
                $movement->update(['is_open' => false]);
                $stats['closed']++;
            }
            // pending / manual_review / anything else: still in flight — check again next run.
        }
    }

    private function countNewTransfers(SettlementFloat $float, array &$stats): void
    {
        $cutoff = now()->subSeconds(self::SETTLE_SECONDS);

        for ($page = 0; $page < self::MAX_PAGES_PER_RUN; $page++) {
            $rows = DB::table('savings_transactions')
                ->where('id', '>', $float->last_synced_tx_id)
                ->where('company_id', $float->company_id)
                ->orderBy('id')
                ->limit(self::PAGE_SIZE)
                ->get(['id', 'reference', 'provider', 'category', 'debit', 'status_id', 'deleted_at', 'created_at']);

            foreach ($rows as $row) {
                if ($row->created_at !== null && Carbon::parse($row->created_at)->gt($cutoff)) {
                    return;
                }

                $float->last_synced_tx_id = (int) $row->id;

                if (!$this->isFloatOutflow($float, $row)) {
                    continue;
                }

                // Failed before we ever saw it: the float was never charged.
                if (in_array($row->status_id, self::RETURNED_STATUSES, true)) {
                    continue;
                }

                $amount = round((float) $row->debit, 2);
                $fee = round($float->fee_per_transfer, 2);

                $this->apply($float, [
                    'type'                   => SettlementFloatMovement::TYPE_TRANSFER,
                    'amount'                 => -($amount + $fee),
                    'fee'                    => $fee,
                    'savings_transaction_id' => $row->id,
                    'reference'              => $row->reference,
                    'is_open'                => $row->status_id !== 'successful',
                    'created_by'             => 'system',
                ]);
                $stats['counted']++;
            }

            if ($rows->count() < self::PAGE_SIZE) {
                return;
            }
        }
    }

    private function isFloatOutflow(SettlementFloat $float, object $row): bool
    {
        return $row->deleted_at === null
            && $row->provider === $float->provider
            && $row->category === 'outward_transfer'
            && (float) $row->debit > 0;
    }

    private function applyManual(SettlementFloat $float, string $type, float $amount, ?string $note, ?string $reference, string $staffName): void
    {
        $this->apply($float, [
            'type'       => $type,
            'amount'     => round($amount, 2),
            'reference'  => $reference,
            'note'       => $note,
            'created_by' => $staffName,
        ]);
        $float->save();
    }

    /** Caller must hold the float row lock and save the float afterwards. */
    private function apply(SettlementFloat $float, array $movement): void
    {
        $float->balance = round($float->balance + $movement['amount'], 2);

        SettlementFloatMovement::create($movement + [
            'settlement_float_id' => $float->id,
            'balance_after'       => $float->balance,
        ]);
    }

    /**
     * One email per drop into each level; critical repeats hourly while it
     * stays there. Funding back above the low threshold re-arms both.
     */
    public function checkAlerts(SettlementFloat $float): void
    {
        $level = $float->alertLevel();
        $last = $float->last_alert_level;
        $rank = ['low' => 1, 'critical' => 2];

        if ($level === null) {
            if ($last !== null) {
                $float->update(['last_alert_level' => null]);
            }
            return;
        }

        $escalated = $last === null || $rank[$level] > $rank[$last];
        $repeatCritical = $level === 'critical' && (!$float->last_alerted_at || $float->last_alerted_at->lt(now()->subHour()));

        if (!$escalated && !$repeatCritical) {
            if ($rank[$level] < $rank[$last]) {
                // Partially funded out of critical but still low — re-arm critical.
                $float->update(['last_alert_level' => $level]);
            }
            return;
        }

        $recipients = $float->alertEmailList();
        if (!$recipients) {
            Log::warning('SettlementFloatService: float below threshold but no alert emails configured', [
                'settlement_float_id' => $float->id,
                'level'               => $level,
                'balance'             => $float->balance,
            ]);
            return;
        }

        try {
            Mail::to($recipients)->send(new SettlementFloatLowBalance($float, $level, $this->hoursRemaining($float)));
        } catch (\Throwable $e) {
            // Not marked alerted, so the next run retries.
            Log::error('SettlementFloatService: low balance alert email failed', [
                'settlement_float_id' => $float->id,
                'error'               => $e->getMessage(),
            ]);
            return;
        }

        $float->update(['last_alert_level' => $level, 'last_alerted_at' => now()]);
    }

    /** Net spend over the last 24h, per hour. */
    public function hourlyBurn(SettlementFloat $float): float
    {
        $net = (float) SettlementFloatMovement::where('settlement_float_id', $float->id)
            ->whereIn('type', [SettlementFloatMovement::TYPE_TRANSFER, SettlementFloatMovement::TYPE_TRANSFER_RETURN])
            ->where('created_at', '>=', now()->subDay())
            ->sum('amount');

        return $net < 0 ? -$net / 24 : 0.0;
    }

    public function hoursRemaining(SettlementFloat $float): ?float
    {
        $burn = $this->hourlyBurn($float);

        return $burn > 0 ? max(0, $float->balance) / $burn : null;
    }
}
