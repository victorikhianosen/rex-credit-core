<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoanProduct extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;
    use SoftDeletes;

    protected $casts = [
        // Money
        'minimum_principal_amount'        => 'decimal:4',
        'default_principal_amount'        => 'decimal:4',
        'maximum_principal_amount'        => 'decimal:4',
        'minimum_loan_interest'           => 'decimal:4',
        'default_loan_interest'           => 'decimal:4',
        'maximum_loan_interest'           => 'decimal:4',
        'loan_interest_rate_after_maturity' => 'decimal:4',
        'first_repayment_amount'          => 'decimal:4',
        'last_repayment_amount'           => 'decimal:4',
        'override_each_repayment_amount_to' => 'decimal:4',
        'balloon_repayment_amount'        => 'decimal:4',
        // Integers
        'company_id'                    => 'integer',
        'branch_id'                     => 'integer',
        'minimum_loan_duration'         => 'integer',
        'default_loan_duration'         => 'integer',
        'maximum_loan_duration'         => 'integer',
        'minimum_number_of_repayments'  => 'integer',
        'default_number_of_repayments'  => 'integer',
        'max_no_of_repayments'          => 'integer',
        'recurring_period_after_maturity' => 'integer',
        // Booleans
        'round_up_off_interest'             => 'boolean',
        'add_automatic_payments'            => 'boolean',
        'extend_loan_after_maturity'        => 'boolean',
        'include_fees_after_maturity'       => 'boolean',
        'keep_loan_status_as_past_maturity' => 'boolean',
        'calculate_interest_pro_rata_basis' => 'boolean',
        'move_first_repayment_date'         => 'boolean',
        'stop_duplicate_repayment'          => 'boolean',
    ];

    protected $fillable = [
        'loan_product_name',
        'set_release_date',
        'disbursed_by',
        'minimum_prinicpal_amount',
        'default_principal_amount',
        'maximum_principal_amount',
        'interest_method',
        'interest_type',
        'loan_interest_period',
        'minimum_loan_interest',
        'default_loan_interest',
        'maximum_loan_interest',
        'loan_duration_period',
        'minimum_loan_duration',
        'default_loan_duration',
        'maximum_loan_duration',
        'repayment_cycle',
        'minimum_number_of_repayments',
        'default_number_of_repayments',
        'max_no_of_repayments',
        'loan_status',
        'branch_id',
        'decimal_places',
        'repayment_order',
        'add_automatic_payments',
        'extend_loan_after_maturity',
        'calculate_interest_on',
        'loan_interest_rate_after_maturity',
        'recurring_period_after_maturity',
        'first_repayment_amount',
        'last_repayment_amount',
        'override_each_repayment_amount_to',
        'calculate_interest_pro_rata_basis',
        'interest_charged_in_loan_schedule',
        'principal_charged_in_loan_schedule',
        'balloon_repayment_amount',
        'move_first_repayment_date',
        'loan_schedule_description',
        'source_of_fund_for_principal_amount',
        'stop_duplicate_repayment',
        'round_up_off_interest',
        'time_to_post_between',
        'cashorbank',
        'extend_loan_maturity_interest_type',
        'include_fees_after_maturity',
        'keep_loan_status_as_past_maturity'
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }
    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id'); // 'branch_id' is the foreign key
    }

    public function Loans() {
        return $this->hasMany(Loan::class);
    }
    public function OpenLoans() {
        return $this->hasMany(Loan::class)->where("loan_status", "1");
    }

    public function loanApplications()
    {
        return $this->hasMany(LoanApplication::class, 'loan_product');
    }
}
