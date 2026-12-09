<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanDailySnapshot extends Model
{
    protected $table = 'loan_daily_snapshots';

    protected $fillable = [
        'loan_id',
        'company_id',
        'branch_id',
        'borrower_id',
        'snapshot_date',
        'days_past_due',
        'past_due_date',
        'provision_status',
        'loan_status_name',
        'past_due',
        'outstanding_balance',
        'outstanding_principal',
        'principal_balance',
        'accrued_interest',
        'loan_arrears',
        'past_due_principal',
        'past_due_interest',
    ];

    protected $casts = [
        'snapshot_date'        => 'date',
        'past_due_date'        => 'date',
        'days_past_due'        => 'integer',
        'past_due'             => 'boolean',
        'outstanding_balance'  => 'decimal:4',
        'outstanding_principal'=> 'decimal:4',
        'principal_balance'    => 'decimal:4',
        'accrued_interest'     => 'decimal:4',
        'loan_arrears'         => 'decimal:4',
        'past_due_principal'   => 'decimal:4',
        'past_due_interest'    => 'decimal:4',
    ];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * Fetch the snapshot for a given loan on a specific date.
     * If no exact snapshot exists for that date, returns the most recent
     * snapshot on or before that date (handles weekends / non-EOD days).
     */
    public static function forLoanOnDate(int $loanId, string $date): ?self
    {
        return static::where('loan_id', $loanId)
            ->where('snapshot_date', '<=', $date)
            ->orderByDesc('snapshot_date')
            ->first();
    }

    /**
     * Fetch all loan snapshots for a company on a specific date.
     * Used by the provisioning report and any-date queries.
     */
    public static function forCompanyOnDate(int $companyId, string $date)
    {
        return static::where('company_id', $companyId)
            ->where('snapshot_date', $date)
            ->get();
    }
}
