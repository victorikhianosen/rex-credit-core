<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;

class SystemParam extends Model
{
    protected $fillable = [
        'company_id', 'key', 'value', 'label', 'group', 'type', 'sort_order',
    ];

    protected $casts = [
        'company_id'  => 'integer',
        'sort_order'  => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new CompanyScope);
    }

    /**
     * Return the COA id for a GL-type param, or null if not configured.
     */
    public static function gl(string $key, int $companyId): ?int
    {
        $value = static::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('key', $key)
            ->value('value');

        return $value !== null && $value !== '' ? (int) $value : null;
    }

    /**
     * Return a raw string value for a non-GL config param, or null if not set.
     */
    public static function config(string $key, int $companyId): ?string
    {
        $value = static::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('key', $key)
            ->value('value');

        return $value !== null && $value !== '' ? (string) $value : null;
    }

    /**
     * Return all GL-type params as key => coa_id map for a company.
     */
    public static function glMap(int $companyId): array
    {
        return static::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('type', 'gl')
            ->pluck('value', 'key')
            ->map(fn($v) => $v !== null && $v !== '' ? (int) $v : null)
            ->all();
    }
}
