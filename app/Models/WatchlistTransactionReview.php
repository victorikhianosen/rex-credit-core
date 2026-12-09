<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WatchlistTransactionReview extends Model
{
    protected $table = 'watchlist_transaction_reviews';

    protected $fillable = [
        'company_id',
        'borrower_id',
        'transaction_type',
        'transaction_id',
        'status',
        'reviewed_by',
        'reviewed_at',
        'notes',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
