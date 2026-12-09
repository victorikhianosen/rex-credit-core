<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BorrowerMessagingUsage extends Model
{
    protected $table = 'borrower_messaging_usage';

    protected $fillable = [
        'company_id',
        'borrower_id',
        'savings_id',
        'channel',
        'period',
        'unit_count',
        'unit_price',
        'total_amount',
        'billed',
        'billed_at',
    ];

    protected $casts = [
        'company_id'   => 'integer',
        'borrower_id'  => 'integer',
        'savings_id'   => 'integer',
        'unit_count'   => 'integer',
        'unit_price'   => 'decimal:4',
        'total_amount' => 'decimal:4',
        'billed'       => 'boolean',
        'billed_at'    => 'datetime',
    ];

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function savings(): BelongsTo
    {
        return $this->belongsTo(Savings::class);
    }
}
