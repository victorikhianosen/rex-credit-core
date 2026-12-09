<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Mirror of rexmobileapp's app/Models/FraudReview.php — same physical table
 * (fraud_reviews), shared database. One row per fraud-review admin action (release
 * an auto-freeze, or reverse a completed notify-only-flagged transfer), written from
 * here by App\Http\Controllers\Admin\FraudReviewController.
 */
class FraudReview extends Model
{
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    protected $fillable = [
        'borrower_id',
        'risk_decision_id',
        'action',
        'reversed_transaction_reference',
        'reviewed_by_name',
        'reviewed_by_email',
        'note',
    ];

    protected $casts = [
        'borrower_id'      => 'integer',
        'risk_decision_id' => 'integer',
        'created_at'       => 'datetime',
    ];
}
