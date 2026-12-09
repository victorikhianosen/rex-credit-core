<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SettlementFloatMovement extends Model
{
    public const TYPE_FUNDING = 'funding';
    public const TYPE_ADJUSTMENT = 'adjustment';
    public const TYPE_TRANSFER = 'transfer';
    public const TYPE_TRANSFER_RETURN = 'transfer_return';

    public const UPDATED_AT = null;

    protected $fillable = [
        'settlement_float_id', 'type', 'amount', 'fee', 'balance_after',
        'savings_transaction_id', 'reference', 'is_open', 'note', 'created_by',
    ];

    protected $casts = [
        'amount'        => 'float',
        'fee'           => 'float',
        'balance_after' => 'float',
        'is_open'       => 'boolean',
    ];

    public function settlementFloat()
    {
        return $this->belongsTo(SettlementFloat::class);
    }
}
