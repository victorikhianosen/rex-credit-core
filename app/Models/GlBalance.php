<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GlBalance extends Model
{
    protected $table = 'gl_balances';

    protected $fillable = [
        'coa_id',
        'company_id',
        'balance_date',
        'opening_balance',
        'total_debit',
        'total_credit',
        'closing_balance',
        'status',
    ];

    protected $casts = [
        'balance_date'    => 'date',
        'opening_balance' => 'decimal:4',
        'total_debit'     => 'decimal:4',
        'total_credit'    => 'decimal:4',
        'closing_balance' => 'decimal:4',
    ];

    public function coa(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'coa_id');
    }

    /**
     * True when the COA's normal side is debit (assets=1, expenses=5).
     * Passed in or derived from the related COA code.
     */
    public static function isDebitNormal(string $coaCode): bool
    {
        return in_array(substr($coaCode, 0, 1), ['1', '5'], true);
    }

    /**
     * Compute the net closing balance from opening and period movements.
     *
     * @param float  $opening
     * @param float  $totalDebit
     * @param float  $totalCredit
     * @param bool   $isDebitNormal  true for assets/expenses, false for liab/equity/income
     */
    public static function computeClosing(
        float $opening,
        float $totalDebit,
        float $totalCredit,
        bool $isDebitNormal
    ): float {
        return $isDebitNormal
            ? $opening + $totalDebit - $totalCredit
            : $opening + $totalCredit - $totalDebit;
    }

    /**
     * Fetch the most recent closing_balance for a COA before or on $beforeDate.
     * Returns 0.0 when no prior snapshot exists.
     */
    public static function lastClosing(int $coaId, int $companyId, string $beforeDate): float
    {
        $row = static::where('coa_id', $coaId)
            ->where('company_id', $companyId)
            ->where('balance_date', '<', $beforeDate)
            ->orderByDesc('balance_date')
            ->value('closing_balance');

        return $row !== null ? (float) $row : 0.0;
    }
}
