<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Table is created by rexmobileapp's migration (shared production database) —
 * do not add a migration for this table here.
 */
class FixedDepositExitRequest extends Model
{
    protected $fillable = [
        'fixed_deposit_id', 'borrower_id', 'company_id', 'branch_id',
        'request_type', 'product_type', 'status',
        'principal_amount', 'interest_amount', 'penalty_amount', 'withholding_tax_amount', 'net_payout',
        'savings_account_number', 'rejection_reason',
        'requested_at', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:4',
        'interest_amount' => 'decimal:4',
        'penalty_amount' => 'decimal:4',
        'withholding_tax_amount' => 'decimal:4',
        'net_payout' => 'decimal:4',
        'requested_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function isTargetSavings(): bool
    {
        return $this->product_type === 'target_savings';
    }

    /**
     * Short product name for headings, notifications and narrations — the two
     * products have different rules, so nothing user-facing should call a
     * RexSave plan a fixed deposit.
     */
    public function productLabel(): string
    {
        return $this->isTargetSavings() ? 'Target Savings' : 'Fixed Deposit';
    }

    /** Brand + product, e.g. "RexSave (Target Savings)". */
    public function productFullName(): string
    {
        return $this->isTargetSavings() ? 'RexSave (Target Savings)' : 'RexVault (Fixed Deposit)';
    }

    /** The brand a customer knows the product by (display_name, else RexSave/RexVault). */
    public function customerProductLabel(): string
    {
        return $this->fixedDeposit?->productLabel()
            ?? FixedDeposit::labelForAccountType($this->product_type);
    }

    /** How the underlying plan is referenced, e.g. "Plan #162" / "FD #162". Staff-facing only. */
    public function planReference(): string
    {
        return ($this->isTargetSavings() ? 'Plan #' : 'FD #') . $this->fixed_deposit_id;
    }

    /**
     * Customer-facing product plus the customer's plan name, e.g. "RexVault – School
     * Fees", so a customer with several plans can tell which one a notification is
     * about without being shown an internal plan id. Falls back to the product alone
     * when the plan was never named.
     */
    public function productLabelWithPlanName(): string
    {
        $planName = $this->fixedDeposit?->planName();
        $label = $this->customerProductLabel();

        return $planName ? $label . ' – ' . $planName : $label;
    }

    public function fixedDeposit()
    {
        return $this->belongsTo(FixedDeposit::class);
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
