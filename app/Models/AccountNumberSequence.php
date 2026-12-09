<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class AccountNumberSequence extends Model
{
    protected $table = 'account_number_sequences';

    protected $fillable = [
        'slug', 'label', 'range_start', 'range_end',
        'last_minted', 'pad_to', 'is_phone_based', 'is_active',
        'company_id', 'description',
    ];

    protected $casts = [
        'pad_to'         => 'integer',
        'is_phone_based' => 'boolean',
        'is_active'      => 'boolean',
    ];

    /**
     * range_start / range_end / last_minted hold up to 10-digit account numbers,
     * which overflow a signed 32-bit int. Store AND read them as strings so a
     * native-prepared-statement driver can't truncate them to their low 32 bits
     * on write — the old `'string'` cast only stringified on read, leaving the
     * write path binding a raw PHP int.
     */
    protected function rangeStart(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : (string) $value,
            set: fn ($value) => $value === null ? null : (string) $value,
        );
    }

    protected function rangeEnd(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : (string) $value,
            set: fn ($value) => $value === null ? null : (string) $value,
        );
    }

    protected function lastMinted(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : (string) $value,
            set: fn ($value) => $value === null ? null : (string) $value,
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeBySlug(Builder $query, string $slug): Builder
    {
        return $query->where('slug', $slug);
    }

    public function scopeForCompany(Builder $query, ?int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function getUsedCountAttribute(): int
    {
        if ($this->last_minted === null) return 0;
        return max(0, (int) $this->last_minted - (int) $this->range_start + 1);
    }

    public function getRemainingCountAttribute(): int
    {
        $last = $this->last_minted !== null ? (int) $this->last_minted : (int) $this->range_start - 1;
        return max(0, (int) $this->range_end - $last);
    }

    public function getTotalCountAttribute(): int
    {
        return max(0, (int) $this->range_end - (int) $this->range_start + 1);
    }

    public function getUsedPercentAttribute(): float
    {
        if ($this->total_count === 0) return 0;
        return round($this->used_count / $this->total_count * 100, 1);
    }
}
