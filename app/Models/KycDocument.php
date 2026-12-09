<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KycDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'borrower_id',
        'business_id',
        'document_type',
        'file_path',
        'filename',
        'description',
        'status',
        'remarks',
        'verified_at',
    ];

    protected $casts = [
        'borrower_id' => 'integer',
        'business_id' => 'integer',
        'verified_at' => 'datetime',
    ];

    /**
     * Relationship: belongs to a Borrower (individual KYC).
     */
    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }


    /**
     * Check if document is verified.
     */
    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }
}
