<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Attribute;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\GlIntegrity\ControlGlMap;
use App\Services\WalletBalanceBroadcaster;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Savings extends Model
{
    use \App\Models\Concerns\Auditable;

    /** Running figures already covered by the ledger; not worth a row each time. */
    protected array $auditExclude = ['available_balance', 'ledger_balance', 'overdraft_balance'];
    use HasFactory;
    use SoftDeletes;

    /**
     * Hard guard against out-of-band balance updates.
     * Toggle via Savings::withoutBalanceGuard(fn() => ...).
     */
    protected static bool $allowDirectBalanceMutation = false;
    
    protected $guarded = ['id'];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);

        static::updating(function (self $savings) {
            $watched = ['available_balance', 'ledger_balance', 'overdraft_balance', 'overdraft_fees'];
            $dirty = array_intersect($watched, array_keys($savings->getDirty()));

            if (empty($dirty)) {
                return;
            }

            if (self::$allowDirectBalanceMutation) {
                return;
            }

            throw new RuntimeException(
                'Direct savings balance mutation is blocked. Use SavingsLedgerService::postBatch/postBatchWithExternalRows.'
            );
        });

        // An account opens empty; money arrives through the ledger, so the
        // statement and the control GL always explain the balance.
        static::creating(function (self $savings) {
            if (self::$allowDirectBalanceMutation) {
                return;
            }

            foreach (['available_balance', 'ledger_balance'] as $column) {
                if (round((float) ($savings->getAttribute($column) ?? 0), 2) != 0.0) {
                    throw new RuntimeException(
                        'A savings account must be opened with a zero balance. Fund it through SavingsLedgerService::postBatch.'
                    );
                }
            }
        });

        // Deleting an account that still holds money (on the account, or on its
        // control GL) would leave GL balance that no account explains.
        static::deleting(function (self $savings) {
            $reason = $savings->deletionBlocker();
            if ($reason !== null) {
                throw new RuntimeException("Savings account {$savings->account_number} cannot be deleted: {$reason}.");
            }
        });

        static::updated(function (self $savings) {
            $watched = ['available_balance', 'ledger_balance'];
            $changed = array_intersect($watched, array_keys($savings->getChanges()));

            if (!empty($changed) && $savings->borrower_id) {
                WalletBalanceBroadcaster::push($savings->borrower_id, $savings);
            }
        });
    }

    protected $casts = [
        'available_balance' => 'decimal:2', // Always 2 decimal places
        'ledger_balance' => 'decimal:2',
        // Integers
        'company_id'         => 'integer',
        'branch_id'          => 'integer',
        'borrower_id'        => 'integer',
        'staff_id'           => 'integer',
        'savings_product_id' => 'integer',
        // Decimals / Money
        'deposits'                       => 'decimal:2',
        'transfer_in'                    => 'decimal:2',
        'withdrawal'                     => 'decimal:2',
        'fees'                           => 'decimal:2',
        'interest'                       => 'decimal:2',
        'dividends'                      => 'decimal:2',
        'transfer_out'                   => 'decimal:2',
        'daily_withdrawal_limit'         => 'decimal:2',
        'whatsapp_no_otp_limit'          => 'decimal:4',
        'commissions'                    => 'decimal:2',
        'overdraft_balance'              => 'decimal:2',
        'overdraft_fees'                 => 'decimal:2',
        'minimum_balance_for_interest'   => 'decimal:2',
        'interest_rate_per_annum'        => 'decimal:2',
        'cot_rate'                       => 'decimal:4',
        'minimum_balance_for_withdrawal' => 'decimal:2',
        // Dates
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];


    public function borrower()
    {
        return $this->belongsTo(Borrower::class,  'borrower_id');
    }

    public function business()
    {
        return $this->belongsTo(BusinessApplication::class, 'business_id');
    }
    public function staff()
    {
        return $this->belongsTo(Staff::class,  'staff_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function savings_product()
    {
        return $this->belongsTo(SavingsProduct::class,  'savings_product_id');
    }

    public function transactions()
    {
        return $this->hasMany(SavingsTransaction::class,  'savings_id');
    }

    public function lastTransaction()
    {
       return SavingsTransaction::where("savings_id", $this->id)->orderBy("id", 'desc')->first();
    }

    /**
     * A business savings account is identified by its linked business application,
     * or by the account/borrower being typed as business.
     */
    public function isBusinessAccount(): bool
    {
        if (filled($this->business_id)) {
            return true;
        }

        $type = $this->account_type ?: $this->borrower?->customer_type;

        return strtolower(trim((string) $type)) === 'business';
    }

    /**
     * Name to show for this account: the registered business name for business
     * accounts, the personal (or staff) name otherwise.
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->isBusinessAccount()) {
            $businessName = $this->business?->business_name
                ?: $this->borrower?->business_name
                ?: $this->borrower?->businessApplication?->business_name
                ?: $this->account_name;

            if (filled($businessName)) {
                return $businessName;
            }
        }

        return $this->borrower?->displayName()
            ?: ($this->staff?->name
                ?: ($this->account_name ?: 'N/A'));
    }

    public function deposit($amount)
    {
        self::withoutBalanceGuard(function () use ($amount) {
            $this->available_balance += $amount;
            $this->ledger_balance += $amount;
            $this->save();
        });
        // optionally log transaction
    }

    /** Why this account cannot be deleted, or null when it holds nothing. */
    public function deletionBlocker(): ?string
    {
        foreach (['ledger_balance', 'available_balance', 'overdraft_balance'] as $column) {
            if (round((float) ($this->getRawOriginal($column) ?? 0), 2) != 0.0) {
                return "its {$column} is " . number_format((float) $this->getRawOriginal($column), 2);
            }
        }

        $controlGl = ControlGlMap::savingsControlGl((int) $this->company_id, (int) $this->savings_product_id);
        if ($controlGl !== null) {
            $residueKobo = (int) DB::table('journals')
                ->where('company_id', $this->company_id)
                ->whereNull('deleted_at')
                ->where('coa_id', $controlGl)
                ->where('link_type', 'savings')
                ->where('link_id', $this->id)
                ->selectRaw('ROUND((COALESCE(SUM(credit_amount), 0) - COALESCE(SUM(debit_amount), 0)) * 100) AS kobo')
                ->value('kobo');

            if ($residueKobo !== 0) {
                return 'journals linked to it still hold ' . number_format($residueKobo / 100, 2) . " on its control GL #{$controlGl}";
            }
        }

        return null;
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

    

    //==autogenerate the savings account number sequentially
    // protected static function boot()
    // {
    //     parent::boot();

    //     static::creating(function ($customer) {
    //         $customer->account_number = self::generateAccountNumber();
    //     });
    // }

    // public static function generateAccountNumber()
    // {
    //     // Get the last customer's account number or start at a base number
    //     $lastAccountNumber = self::max('account_number') ?? 999999999; // Starting base number
    //     return $lastAccountNumber + 1;
    // }
}
