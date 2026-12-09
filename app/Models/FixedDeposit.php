<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FixedDeposit extends Model
{
    use \App\Models\Concerns\Auditable;

    /** Accrual/EOD churn is covered by the ledger; not worth a row each day. */
    protected array $auditExclude = ['total_interest_accrued', 'total_interest_payable_to_date', 'depreciation_value_over_time', 'last_auto_saved_at', 'last_auto_save_reminder_sent_at', 'auto_save_failed_attempts', 'maturity_notified_at'];

    /** Fixed deposits, target savings and placements share this table. */
    public function auditCategory(): string
    {
        return match ($this->account_type) {
            'target_savings' => 'target_savings',
            'placement' => 'placements',
            default => 'fixed_deposits',
        };
    }
    use HasFactory;
    use SoftDeletes;

    /** Fallback for plans booked before the rate was collected. Mirrors rexmobileapp. */
    public const DEFAULT_RATE = 10.0;

    protected $casts = [
        // Money
        'amount' => 'decimal:4',
        'interest_rate' => 'decimal:4',
        'total_interest_payable' => 'decimal:4',
        'total_interest_payable_to_date' => 'decimal:4',
        'total_interest_accrued' => 'decimal:4',
        'withholding_tax_rate' => 'decimal:4',
        'penalty_rate' => 'decimal:4',
        'penalty_amount' => 'decimal:4',
        // Integers
        'user_id' => 'integer',
        'duration_days' => 'integer',
        'company_id' => 'integer',
        'branch_id' => 'integer',
        'owner_id' => 'integer',
        'savings_id' => 'integer',
        // Dates
        'start_date' => 'date',
        'maturity_date' => 'date',
        'terminated_at' => 'datetime',
        'paid_at' => 'datetime',
        // JSON
        'configuration' => 'array',
    ];

    protected $fillable = [
        'user_id',
        'amount',
        'interest_rate',
        'duration_days',
        'account_type',
        'start_date',
        'maturity_date',
        'status',
        'deposit_description',
        'owner',
        'owner_id',
        'savings_id',
        'savings_account_number',
        'company_id',
        'branch_id',
        'savings_product_id',
        'configuration',
        'interest_payment_type',
        'total_interest_payable',
        'total_interest_payable_to_date',
        'total_interest_accrued',
        'account_officer',
        'roll_over_option',
        'withholding_tax_rate',
        'penalty_rate',
        'fd_account_no',

    ];

    public function setDepositDescriptionAttribute(?string $value): void
    {
        $this->attributes['deposit_description'] = $value !== null ? ucwords(strtolower($value)) : null;
    }

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    /**
     * Fixed deposits, target savings and placements all share this table and are
     * told apart only by account_type — without this filter a target savings plan
     * shows up on the fixed deposit screens as well as its own.
     *
     * Nulls count as fixed deposits: the column is nullable with a 'fixed_deposit'
     * default, so rows that predate the column must not fall out of the FD lists.
     */
    public function scopeFixedDepositsOnly($query)
    {
        return $query->where(function ($q) {
            $q->where('fixed_deposits.account_type', 'fixed_deposit')
                ->orWhereNull('fixed_deposits.account_type');
        });
    }

    /**
     * The `configuration` column is written with an explicit json_encode() on top of
     * the 'array' cast (see TargetSavingsController), so rows can hold either a real
     * JSON object or a JSON string wrapping one. Decode until an array falls out.
     */
    public function configurationData(): array
    {
        $value = $this->configuration;

        for ($i = 0; $i < 3 && is_string($value); $i++) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? $value : [];
    }

    /** Customer-chosen plan name, e.g. "School Fees" — RexSave plans always carry one. */
    public function planName(): ?string
    {
        return $this->deposit_description ?: null;
    }

    /**
     * Ledger narration label, e.g. "Target Savings - School Fees #233", so a customer
     * with several plans can tell them apart on a statement. The plan name has no
     * length limit at signup, so it is capped to keep narrations inside
     * journals.narration (varchar 255). Mirrors rexmobileapp.
     */
    public function narrationLabel(string $product, int|string|null $ref = null): string
    {
        $ref ??= $this->id;
        $name = $this->planName();

        return $name !== null ? "{$product} - ".Str::limit($name, 50)." #{$ref}" : "{$product} #{$ref}";
    }

    /**
     * Customer-facing product name: the savings product's display_name when one is
     * set, otherwise RexSave for target savings and RexVault for fixed deposits.
     * Mirrors rexmobileapp — anything a borrower reads must use this, not the
     * back-office product_name (e.g. "SLS FD") or the internal account_type.
     */
    public function productLabel(): string
    {
        return self::labelForProduct($this->savingsProduct?->display_name, $this->account_type);
    }

    public static function labelForProduct(?string $displayName, ?string $accountType): string
    {
        $displayName = trim((string) $displayName);

        return $displayName !== '' ? $displayName : self::labelForAccountType($accountType);
    }

    public static function labelForAccountType(?string $accountType): string
    {
        return $accountType === 'target_savings' ? 'RexSave' : 'RexVault';
    }

    /**
     * Duration in whole months.
     *
     * The column behind this used to be `duration_months`; it was renamed to
     * `duration_days`, so the value has to be derived. Target savings rows store
     * duration_days as months x 30 while maturity_date is start_date plus N calendar
     * months, which makes the dates the authoritative source — duration_days only
     * fills in for rows with no maturity date. Null for anything under a month:
     * those read better in days.
     */
    public function getDurationMonthsAttribute(): ?int
    {
        if ($this->start_date && $this->maturity_date) {
            $months = (int) Carbon::parse($this->start_date)->startOfDay()
                ->diffInMonths(Carbon::parse($this->maturity_date)->startOfDay(), true);

            return $months > 0 ? (int) $months : null;
        }

        $days = (int) $this->duration_days;

        return $days >= 30 ? intdiv($days, 30) : null;
    }

    /** Goal the customer set for a RexSave plan; null for fixed deposits. */
    public function targetAmount(): ?float
    {
        $target = $this->configurationData()['target_amount'] ?? null;

        return $target !== null ? (float) $target : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function savingsProduct()
    {
        return $this->belongsTo(SavingsProduct::class, 'savings_product_id');
    }

    /**
     * Withholding tax on interest, as a percentage (e.g. 10 for 10%).
     *
     * The rate agreed at booking is copied onto the deposit, so that is the source of
     * truth; deposits booked before that was persisted fall back to the product they
     * were opened under. Ported from rexmobileapp so a plan terminated through the web
     * admin is charged exactly what the mobile API would charge it.
     */
    public function withholdingTaxRate(): float
    {
        return $this->configuredRate('withholding_tax_rate');
    }

    /**
     * Early-liquidation penalty, as a percentage (e.g. 10 for 10%).
     */
    public function penaltyRate(): float
    {
        return $this->configuredRate('penalty_rate');
    }

    /**
     * The penalty actually charged when a plan is terminated before maturity.
     *
     * Unlike penaltyRate(), a configured 0 does NOT stand here: plans booked before
     * penalty_rate was collected at booking were written with a literal 0 by the
     * creation defaults, so honouring it would exempt the whole existing book from a
     * penalty the product terms do charge. A genuinely penalty-free product should get
     * its own flag rather than a 0 rate.
     */
    public function terminationPenaltyRate(): float
    {
        $rate = $this->penaltyRate();

        return $rate > 0 ? $rate : self::DEFAULT_RATE;
    }

    /**
     * A configured 0 is honoured — only an absent rate falls through.
     */
    private function configuredRate(string $column): float
    {
        if ($this->{$column} !== null) {
            return (float) $this->{$column};
        }

        return $this->savingsProduct?->{$column} !== null
            ? (float) $this->savingsProduct->{$column}
            : self::DEFAULT_RATE;
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class, 'owner_id');
    }

    /**
     * The savings account this plan was funded from — and therefore the account every
     * later leg of its life settles against: top-ups, monthly interest drops, the
     * maturity payout, and whatever operations approves on a termination.
     *
     * Recorded at booking so the customer never has to name an account again and the
     * reviewer is never left guessing which of a multi-account customer's accounts to
     * credit.
     */
    public function fundingSavings()
    {
        return $this->belongsTo(Savings::class, 'savings_id');
    }

    /**
     * Account number of the funding account.
     *
     * Falls back to `configuration.savings_account_number` for target savings plans
     * booked before the column existed — those wrote the number into the config blob,
     * which is the only record of the debited account they have.
     */
    public function fundingAccountNumber(): ?string
    {
        if (! empty($this->savings_account_number)) {
            return (string) $this->savings_account_number;
        }

        $number = $this->configurationData()['savings_account_number'] ?? null;

        return $number !== null && $number !== '' ? (string) $number : null;
    }

    /**
     * Resolve the funding account as a model, or null when this plan predates the
     * column and left no trace of it. Callers should treat null as "fall back to
     * SavingsAccountResolver", not as an error: legacy plans are still live.
     *
     * A recorded account is only honoured while it is still active and still belongs to
     * this plan's owner — anything else would let a stale or mis-stamped row pay a
     * different customer, or credit an account that has since been closed.
     */
    public function resolveFundingSavings(): ?Savings
    {
        if (! $this->owner_id) {
            return null;
        }

        if ($this->savings_id) {
            $account = Savings::withoutGlobalScope(CompanyScope::class)
                ->where('id', $this->savings_id)
                ->where('borrower_id', $this->owner_id)
                ->where('status', 'active')
                ->first();

            if ($account) {
                return $account;
            }
        }

        $accountNumber = $this->fundingAccountNumber();

        if ($accountNumber) {
            return Savings::withoutGlobalScope(CompanyScope::class)
                ->where('account_number', $accountNumber)
                ->where('borrower_id', $this->owner_id)
                ->where('status', 'active')
                ->first();
        }

        return null;
    }

    /**
     * Stamp the funding account onto the plan. Idempotent, and never overwrites an
     * account already recorded — the account that funded a plan is a historical fact,
     * not something a later top-up from elsewhere should rewrite.
     */
    public function recordFundingSavings(Savings $savings): void
    {
        if ($this->savings_id) {
            return;
        }

        $this->savings_id = $savings->id;
        $this->savings_account_number = $savings->account_number;
        $this->save();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function accountOfficer()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    // accruals, relationship is link_id and link_type = 'fixed_deposit'
    public function interestAccruals()
    {
        return $this->morphMany(InterestAccrual::class, 'link');
    }

    // accrual details, relationship is link_id and link_type = 'fixed_deposit'
    public function interestAccrualDetails()
    {
        return $this->morphMany(InterestAccrualDetails::class, 'link');
    }
}
