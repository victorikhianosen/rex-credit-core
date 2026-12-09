<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionSetting extends Model
{
    protected $table = 'commission_settings';

    protected $fillable = [
        'key',
        'value',
        'is_active',
        'company_id',
        'branch_id',
    ];

    protected $casts = [
        'value' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Resolve a setting for a company, falling back to $default (typically a config() value)
     * when no company-specific override exists. A branch-scoped row wins over a company-wide one.
     */
    public static function forCompany(int $companyId, string $key, $default = null)
    {
        $rows = static::query()
            ->where('key', $key)
            ->where('is_active', true)
            ->where('company_id', $companyId)
            ->get();

        $row = $rows->firstWhere('branch_id', '!=', null) ?? $rows->firstWhere('branch_id', null);

        return $row ? ($row->value ?? $default) : $default;
    }
}
