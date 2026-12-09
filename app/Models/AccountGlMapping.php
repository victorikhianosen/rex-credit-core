<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
class AccountGlMapping extends Model
{

    use HasFactory;

    // The name of the table
    protected $table = 'account_gl_mappings';

    // The attributes that are mass assignable
    protected $fillable = [
        'product_type',                    // Example: varchar(255) for product type
        'product_id',                      // Example: bigint for product ID
        'control_gl',                      // Example: bigint for control GL
        'rexpay_control_gl',               // offer_subscription only: counter-leg for card (RexPay) payments
        'paystack_control_gl',             // offer_subscription only: counter-leg for card (Paystack) payments
        'fees_gl',                        // Example: bigint for fees GL
        'principal_overdue_gl',            // Example: bigint for principal overdue GL
        'interest_overdue_gl',             // Example: bigint for interest overdue GL
        'interest_receivable_gl',          // Example: bigint for interest receivable GL
        'fees_in_suspense_gl',             // Example: bigint for fees in suspense GL
        'interest_in_suspense_gl',         // Example: bigint for interest in suspense GL
        'interest_income_gl',              // Example: bigint for interest income GL
        'fees_income_gl',                  // Example: bigint for fees income GL
        'provision_expense_gl',            // Example: bigint for provision expense GL
        'provision_loan_loss_gl',          // Example: bigint for provision loan loss GL
        'interest_expense_gl',             // Example: bigint for interest expense GL
        'interest_payable_gl',             // Example: bigint for interest payable GL
        'overdraft_gl',                    // Example: bigint for overdraft GL
        'overdraft_income_gl',             // Example: bigint for overdraft income GL
        'wht_gl',
        'cot_income_gl',
        'penalty_gl',
        'upfront_interest_gl',
        'created_at',                      // Example: timestamp for created_at
        'updated_at',                      // Example: timestamp for updated_at
        'company_id',
        'branch_id',
        'bank_gl',
        'internal_transfer_suspense_gl',
        'outward_transfer_suspense_gl',
        'bill_type_fees',
        'income_mode',
    ];
    protected $casts = [
        // Integers
        'company_id'                      => 'integer',
        'branch_id'                       => 'integer',
        'product_id'                      => 'integer',
        'control_gl'                      => 'integer',
        'rexpay_control_gl'               => 'integer',
        'paystack_control_gl'             => 'integer',
        'fees_gl'                         => 'integer',
        'principal_overdue_gl'            => 'integer',
        'interest_overdue_gl'             => 'integer',
        'interest_receivable_gl'          => 'integer',
        'fees_in_suspense_gl'             => 'integer',
        'interest_in_suspense_gl'         => 'integer',
        'interest_income_gl'              => 'integer',
        'fees_income_gl'                  => 'integer',
        'provision_expense_gl'            => 'integer',
        'provision_loan_loss_gl'          => 'integer',
        'interest_expense_gl'             => 'integer',
        'interest_payable_gl'             => 'integer',
        'overdraft_gl'                    => 'integer',
        'wht_gl'                          => 'integer',
        'cot_income_gl'                   => 'integer',
        'penalty_gl'                      => 'integer',
        'upfront_interest_gl'             => 'integer',
        'internal_transfer_suspense_gl'   => 'integer',
        'outward_transfer_suspense_gl'    => 'integer',

        'bill_type_fees' => 'array',

        // Dates
        'created_at' => 'datetime',
        'updated_at' => 'datetime',

        // Other
        'id' => 'int',
    ];


    // The attributes that should be hidden for arrays
    protected $hidden = [
        // Fields you want to hide when converting to array or JSON
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    /**
     * The GL that early-termination penalties and product fees are credited to.
     *
     * Two columns have been used for this over time: the savings product form writes
     * `penalty_gl` (fixed deposit only), while every posting path reads `fees_income_gl`.
     * A product configured through the form therefore had no GL the posting code could
     * find, which blocked termination approvals. Read both, newest column first.
     */
    public function getPenaltyIncomeGlAttribute()
    {
        return $this->fees_income_gl ?: $this->penalty_gl;
    }

}
