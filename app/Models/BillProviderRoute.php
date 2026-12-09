<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One provider in a bill type's routing chain (priority 1 = primary, 2+ =
 * fallback). The table is owned by rexmobileapp (migration
 * 2026_09_28_000001), which reads it through BillProviderRouter; this app
 * edits it from the Bill Routing screen.
 */
class BillProviderRoute extends Model
{
    protected $table = 'bill_provider_routes';

    protected $fillable = [
        'bill_type',
        'bill_provider_id',
        'priority',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'id'               => 'integer',
        'bill_type'        => 'string',
        'bill_provider_id' => 'integer',
        'priority'         => 'integer',
        'is_active'        => 'boolean',
        'updated_by'       => 'integer',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(BillProvider::class, 'bill_provider_id');
    }
}
