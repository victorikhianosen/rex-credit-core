<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Mirror of rexmobileapp's app/Models/RiskDecision.php — same physical table
 * (risk_decisions), shared database. One row per RiskEngineService::assertCanTransact()
 * call over there. Append-only, read/queried from here for the Fraud Review screen.
 */
class RiskDecision extends Model
{
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    protected $fillable = [
        'borrower_id',
        'event_type',
        'recipient_key',
        'amount',
        'reference',
        'verdict',
        'rule',
        'auto_frozen',
        'ip',
        'device_id',
        'context',
    ];

    protected $casts = [
        'borrower_id'  => 'integer',
        'amount'       => 'float',
        'auto_frozen'  => 'boolean',
        'context'      => 'array',
        'created_at'   => 'datetime',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }
}
