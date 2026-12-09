<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CardMandate extends Model
{
    use HasFactory;

    protected $fillable = [
        'borrower_id',
        'email',
        'reference',
        'authorization_code',
        'card_type',
        'last4',
        'bank',
        'status',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }
}
