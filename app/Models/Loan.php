<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;
use RuntimeException;

class Loan extends Model
{
    use \App\Models\Concerns\Auditable;

    /** Running figures already covered by the ledger; not worth a row each time. */
    protected array $auditExclude = ['total_outstanding_amount', 'accrued_interest', 'principal_balance', 'paid_principal', 'loan_account_balance', 'past_due_principal', 'due_principal', 'total_outstanding_principal', 'last_payment_amount', 'last_repayment'];
    use HasFactory;
    use SoftDeletes;

    /**
     * Guard direct past-due mutations.
     * Use Loan::withoutPastDueGuard(fn() => ...) for explicit overrides.
     */
    protected static bool $allowDirectPastDueMutation = false;

    static $completed = "completed";
    protected $fillable = [
        'application_id',
        'borrower_id',
        'loan_amount',
        'loan_release_date',
        'interest_method',
        'interest_type',
        'maturity_date',
        'interest_amount',
        'total_outstanding_amount',
        'balloon_repayment_amount',
        'fees_amount',
        'principal_balance',
        'paid_principal',
        'loan_account_balance',
        'penalty_amount',
        'repayment_cycle',
        'loan_interest_rate',
        'loan_duration',
        'number_of_repayments',
        'amortization_due',
        'loan_status',
        'loan_product_id',
        'decimal_places',
        'interest_start_date',
        'paid_interest',
        'non_deductible_fees',
        'collateral_status',
        'days_past_due',
        'days_past_maturity',
        'days_to_maturity',
        'deductable_fees',
        'disbursed_by',
        'last_repayment',
        'loan_officer_id',
        'loan_status_name',
        'loan_title',
        'past_due',
        'loan_account_number',
        'accrued_interest',
        'company_id',
        'branch_id',
        'loan_arrears',
        'total_outstanding_principal',
        'past_due_principal',
        'past_due_interest',
        'due_interest',
        'due_principal',
        'borrower_name',
        'description',
        'past_due_date',
        'provision_status',
        'ippis',
        'mda',
        'account_officer_id',
    ];

    protected $casts = [
        // Money
        'loan_amount'                     => 'decimal:4',
        'interest_amount'                 => 'decimal:4',
        'daily_interest_amount'           => 'decimal:4',
        'total_outstanding_amount'        => 'decimal:4',
        'balloon_repayment_amount'        => 'decimal:4',
        'fees_amount'                     => 'decimal:4',
        'accrued_interest'                => 'decimal:4',
        'principal_balance'               => 'decimal:4',
        'paid_principal'                  => 'decimal:4',
        'loan_account_balance'            => 'decimal:4',
        'penalty_amount'                  => 'decimal:4',
        'paid_interest'                   => 'decimal:4',
        'past_due_principal'              => 'decimal:4',
        'past_due_interest'               => 'decimal:4',
        'due_interest'                    => 'decimal:4',
        'due_principal'                   => 'decimal:4',
        'total_outstanding_principal'     => 'decimal:4',
        'loan_arrears'                    => 'decimal:4',
        'last_payment_amount'             => 'decimal:4',

        // Dates
        // 'disbursement_date'               => 'date',
        // 'loan_release_date'               => 'date',
        // 'maturity_date'                   => 'date',
        // 'next_repayment_date'             => 'date',
        // 'created_at'                      => 'datetime',
        // 'updated_at'                      => 'datetime',

        // Integers
        'application_id'                  => 'integer',
        'borrower_id'                     => 'integer',
        'company_id'                      => 'integer',
        'branch_id'                       => 'integer',
        'coa_id'                          => 'integer',
        'days_past_due'                   => 'integer',
        'days_past_maturity'              => 'integer',
        'days_to_maturity'                => 'integer',
        // Dates
        'disbursement_date'   => 'date',
        'loan_release_date'   => 'date',
        'maturity_date'       => 'date',
        'past_due_date'       => 'date',
        'next_repayment_date' => 'date',
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
    ];


    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);

        static::updating(function (self $loan) {
            $watched = ['past_due_principal', 'past_due_interest'];
            $dirty = array_intersect($watched, array_keys($loan->getDirty()));

            if (empty($dirty)) {
                return;
            }

            if (self::$allowDirectPastDueMutation) {
                return;
            }

            throw new RuntimeException(
                'Direct loan past-due mutation is blocked. Use SavingsLedgerService (or explicit Loan::withoutPastDueGuard override).'
            );
        });
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    public function application()
    {
        return $this->belongsTo(LoanApplication::class, 'application_id');
    }


    public function loanStatus()
    {
        return $this->belongsTo(LoanStatus::class, 'loan_status');
    }

    // Define the relationship to LoanCollateral model
    public function collaterals()
    {
        return $this->hasMany(LoanCollateral::class, 'collateral_loan_id');
    }


    public function LoanProduct()
    {
        return $this->hasOne(LoanProduct::class, 'id', 'loan_product_id');
    }

    public function LoanStatusHistory()
    {
        return $this->hasMany(LoanStatusHistory::class, 'loan_id', 'id');
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'loan_id', 'id');
    }

    //get paid repayments amount
    public function paid_repayments()
    {
        return Repayment::where("loan_id", $this->id)->where("status", "approved")->sum("total_amount_paid");
    }

    public function repayments()
    {
        return $this->hasMany(Repayment::class, 'loan_id', 'id');
    }
    public function LastRepayment()
    {
        return Repayment::where("loan_id", $this->id)->orderBy("id", "DESC")->first();
    }
    public function LastSchedule()
    {
        return Schedule::where("loan_id", $this->id)->orderBy("id", "DESC")->first();
    }
    public function nextdue()
    {
        return Schedule::where("loan_id", $this->id)->where("status", "pending")->first();
    }
    public function DueRepayments()
    {
        return Schedule::where("loan_id", $this->id)->where("repayment_date", "<", date("Y-m-d"))->where("status", "pending")->get();
    }
    public function CompletedSchedules()
    {
        return Schedule::where("loan_id", $this->id)->where("status", "completed")->get();
    }

    public function PendingSchedules()
    {
        return $this->hasMany(Schedule::class, 'loan_id', 'id')->where("status", Schedule::$pending);
    }

    public function loan_product()
    {
        return $this->belongsTo(LoanProduct::class, 'loan_product_id');
    }

    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class,  'coa_id');
    }

    public static function withoutPastDueGuard(callable $callback)
    {
        $previous = self::$allowDirectPastDueMutation;
        self::$allowDirectPastDueMutation = true;
        try {
            return $callback();
        } finally {
            self::$allowDirectPastDueMutation = $previous;
        }
    }
}
