<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Mirror of rexmobileapp's app/Models/FraudRuleException.php — same physical table
 * (fraud_rule_exceptions), shared database. Created here (via
 * App\Http\Controllers\Admin\FraudReviewController::release()) when a reviewer opts
 * to stop a rule from re-flagging a customer; read from there by
 * RiskEngineService::activeException() on every live transaction.
 */
class FraudRuleException extends Model
{
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    public const MODE_SUPPRESS = 'suppress';
    public const MODE_RAISE_THRESHOLD = 'raise_threshold';

    protected $fillable = [
        'borrower_id',
        'rule',
        'mode',
        'threshold_override',
        'risk_decision_id',
        'reason',
        'created_by_name',
        'created_by_email',
        'expires_at',
        'revoked_at',
    ];

    protected $casts = [
        'borrower_id'         => 'integer',
        'risk_decision_id'    => 'integer',
        'threshold_override'  => 'array',
        'expires_at'          => 'datetime',
        'revoked_at'          => 'datetime',
        'created_at'          => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }
}
