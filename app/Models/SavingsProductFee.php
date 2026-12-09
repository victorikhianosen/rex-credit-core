<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Despite the table/class name, this now also holds fees assigned directly to
 * a borrower (assignable_type = 'borrower') rather than to a savings product —
 * see assignable_type/assignable_id. Rows created the original way (a plain
 * savings_product_id, no assignable_type) behave exactly as before.
 */
class SavingsProductFee extends Model
{
    use SoftDeletes;

    /**
     * The caution fee is a fee row like any other, but no transaction
     * fires this trigger: it is charged once per merchant, when a terminal is
     * assigned, and is always looked up by this fixed slug.
     */
    public const CAUTION_FEE_TRIGGER = 'caution_fee';

    public const CAUTION_FEE_SLUG = 'caution-fee';

    /** Caution fee settlement: charged to income at assignment (the default)… */
    public const CAUTION_MODE_DEBIT = 'debit';

    /** …or held in the merchant's account until lock_release_txn_count transactions. */
    public const CAUTION_MODE_LOCK = 'lock';

    protected $table = 'savings_product_fees';

    protected $fillable = [
        'savings_product_id',
        'company_id',
        'assignable_type',
        'assignable_id',
        'name',
        'slug',
        'fee_type',
        'fee_value',
        'cap_amount',
        'applies_to',
        'min_transaction_amount',
        'max_transaction_amount',
        'income_gl_id',
        'caution_fee_mode',
        'lock_release_txn_count',
        'is_active',
    ];

    protected $casts = [
        'fee_value'              => 'decimal:4',
        'cap_amount'             => 'decimal:4',
        'min_transaction_amount' => 'decimal:4',
        'max_transaction_amount' => 'decimal:4',
        'is_active'              => 'boolean',
        'savings_product_id'     => 'integer',
        'income_gl_id'           => 'integer',
        'company_id'             => 'integer',
        'assignable_id'          => 'integer',
        'lock_release_txn_count' => 'integer',
    ];

    // ── Scopes ────────────────────────────────────────────────────────────────

    /** Only fees that should actually fire: active and non-zero value. */
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_active', true)->where('fee_value', '>', 0);
    }

    /** Filter by the event that triggers them (e.g. 'outward_transfer'). */
    public function scopeForTrigger(\Illuminate\Database\Eloquent\Builder $query, string $trigger): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('applies_to', $trigger);
    }

    // ── Resolution (customer override precedence) ───────────────────────────────

    /**
     * Resolves the fee(s) that should actually fire for a trigger: if this
     * borrower has any active fee(s) assigned directly to them for this
     * trigger, those fully replace the product's fees for it — not additive.
     * A borrower with no override still gets the product's fee(s) as before.
     */
    public static function resolveFor(int $savingsProductId, int $borrowerId, string $trigger): \Illuminate\Support\Collection
    {
        $borrowerFees = static::where('assignable_type', 'borrower')
            ->where('assignable_id', $borrowerId)
            ->active()
            ->forTrigger($trigger)
            ->orderBy('id')
            ->get();

        if ($borrowerFees->isNotEmpty()) {
            return $borrowerFees;
        }

        return static::where('savings_product_id', $savingsProductId)
            ->active()
            ->forTrigger($trigger)
            ->orderBy('id')
            ->get();
    }

    /** Same precedence as resolveFor(), for slug-based single-fee lookups (e.g. caution fee). */
    public static function resolveBySlugFor(int $savingsProductId, int $borrowerId, string $slug): ?self
    {
        return static::where('assignable_type', 'borrower')
            ->where('assignable_id', $borrowerId)
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first()
            ?? static::where('savings_product_id', $savingsProductId)
                ->where('slug', $slug)
                ->where('is_active', true)
                ->first();
    }

    /**
     * The slug a fee should be saved with. A caution fee always gets the
     * reserved slug (and must be a flat amount with an income GL, one per
     * product or per customer); any other fee gets a name-based slug that can
     * never collide with the reserved one.
     *
     * @param  \Closure(string): bool  $taken  whether a slug is already used in this fee's scope,
     *                                         not counting the fee being edited
     * @param  string|null  $currentSlug  pass the fee's existing slug to keep it on edit
     * @param  bool  $requiresIncomeGl  false for a caution fee in lock mode, which never posts to income
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public static function slugForSave(string $name, string $appliesTo, string $feeType, $incomeGlId, \Closure $taken, ?string $currentSlug = null, bool $requiresIncomeGl = true): string
    {
        if ($appliesTo === self::CAUTION_FEE_TRIGGER) {
            $errors = [];
            if ($feeType !== 'flat') {
                $errors['fee_type'] = 'The caution fee must be a flat amount.';
            }
            if ($requiresIncomeGl && empty($incomeGlId)) {
                $errors['income_gl_id'] = 'Choose an income GL account for the caution fee.';
            }
            if ($currentSlug !== self::CAUTION_FEE_SLUG && $taken(self::CAUTION_FEE_SLUG)) {
                $errors['applies_to'] = 'A caution fee is already set up here. Edit that one instead of adding another.';
            }
            if ($errors) {
                throw \Illuminate\Validation\ValidationException::withMessages($errors);
            }

            return self::CAUTION_FEE_SLUG;
        }

        if ($currentSlug && $currentSlug !== self::CAUTION_FEE_SLUG) {
            return $currentSlug;
        }

        $baseSlug = \Illuminate\Support\Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;
        while ($slug === self::CAUTION_FEE_SLUG || $taken($slug)) {
            $slug = $baseSlug.'-'.$counter++;
        }

        return $slug;
    }

    /**
     * The caution fee settlement columns to save from a fee form. Any fee
     * that is not a caution fee in lock mode gets the debit defaults.
     *
     * @return array{caution_fee_mode:string,lock_release_txn_count:?int}
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public static function cautionModeFields(bool $isCautionFee, ?string $mode, $releaseTxnCount): array
    {
        if (! $isCautionFee || $mode !== self::CAUTION_MODE_LOCK) {
            return ['caution_fee_mode' => self::CAUTION_MODE_DEBIT, 'lock_release_txn_count' => null];
        }

        if (! is_numeric($releaseTxnCount) || (int) $releaseTxnCount < 1) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'lock_release_txn_count' => 'Enter how many transactions release the locked caution fee (at least 1).',
            ]);
        }

        return ['caution_fee_mode' => self::CAUTION_MODE_LOCK, 'lock_release_txn_count' => (int) $releaseTxnCount];
    }

    public function isCautionLock(): bool
    {
        return $this->isCautionFee() && $this->caution_fee_mode === self::CAUTION_MODE_LOCK;
    }

    public function isCautionFee(): bool
    {
        return $this->applies_to === self::CAUTION_FEE_TRIGGER;
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function savingsProduct(): BelongsTo
    {
        return $this->belongsTo(SavingsProduct::class, 'savings_product_id');
    }

    public function incomeGl(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'income_gl_id');
    }

    /** Only meaningful when assignable_type === 'borrower'. */
    public function assignedBorrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class, 'assignable_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Calculate the actual fee amount for a given transaction amount. */
    public function calculate(float $transactionAmount): float
    {
        // Honour min/max thresholds: return 0 if transfer is outside range
        if ($this->min_transaction_amount !== null && $transactionAmount < (float) $this->min_transaction_amount) {
            return 0.0;
        }
        if ($this->max_transaction_amount !== null && $transactionAmount > (float) $this->max_transaction_amount) {
            return 0.0;
        }

        $value = (float) $this->fee_value;

        $amount = match ($this->fee_type) {
            'percentage' => round(($transactionAmount * $value) / 100, 2),
            default      => round($value, 2),
        };

        // Apply cap: percentage fees cannot exceed cap_amount when set
        if ($this->fee_type === 'percentage' && $this->cap_amount !== null) {
            $cap = (float) $this->cap_amount;
            if ($cap > 0 && $amount > $cap) {
                $amount = $cap;
            }
        }

        return $amount;
    }
}
