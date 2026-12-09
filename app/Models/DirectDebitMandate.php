<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DirectDebitMandate extends Model
{
    use HasFactory;

    protected $fillable = [
        'borrower_id',
        'email',
        'account_number',
        'bank_code',
        'reference',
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
