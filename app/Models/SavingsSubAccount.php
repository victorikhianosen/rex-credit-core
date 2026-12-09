<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Mirrors rexmobileapp's App\Models\SavingsSubAccount — same table, same
 * shared DB in a real deployment. Canonical creation/external-credit
 * posting lives in rexmobileapp's SavingsSubAccountLedgerGateway; rexcore
 * only creates rows here via ProcessTerminalSubAccountMigrationJob (a
 * plain create with total_received=0 — no ledger posting involved at
 * creation time), plus admin-side reads.
 */
class SavingsSubAccount extends Model
{
    protected static bool $allowDirectBalanceMutation = false;

    protected $fillable = [
        'company_id',
        'business_id',
        'parent_savings_id',
        'borrower_id',
        'terminal_id',
        'account_number',
        'account_name',
        'label',
        'status',
        'total_received',
    ];

    protected $casts = [
        'id' => 'integer',
        'company_id' => 'integer',
        'business_id' => 'integer',
        'parent_savings_id' => 'integer',
        'borrower_id' => 'integer',
        'terminal_id' => 'integer',
        'account_number' => 'string',
        'account_name' => 'string',
        'label' => 'string',
        'status' => 'string',
        'total_received' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::updating(function (self $account) {
            if (! array_key_exists('total_received', $account->getDirty())) {
                return;
            }

            if (self::$allowDirectBalanceMutation) {
                return;
            }

            throw new RuntimeException(
                'Direct savings sub-account total_received mutation is blocked. Use rexmobileapp\'s SavingsSubAccountLedgerGateway.'
            );
        });
    }

    public static function withoutBalanceGuard(callable $callback)
    {
        $previous = self::$allowDirectBalanceMutation;
        self::$allowDirectBalanceMutation = true;
        try {
            return $callback();
        } finally {
            self::$allowDirectBalanceMutation = $previous;
        }
    }

    public function parentSavings()
    {
        return $this->belongsTo(Savings::class, 'parent_savings_id');
    }

    public function business()
    {
        return $this->belongsTo(BusinessApplication::class, 'business_id');
    }

    public function terminal()
    {
        return $this->belongsTo(Terminal::class, 'terminal_id');
    }

    // A sub-account has no ledger of its own — its transactions are
    // savings_transactions on the parent, tagged sub_account_number. Use
    // App\Services\SavingsSubAccounts\TerminalLedgerReader.
}
