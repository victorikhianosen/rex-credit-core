<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorrowerDuplicatePhoneReview extends Model
{
    protected $table = 'borrower_duplicate_phone_reviews';

    protected $fillable = [
        'phone',
        'reviewed_by_staff_id',
        'reviewed_by_name',
        'note',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_by_staff_id' => 'integer',
        'reviewed_at'          => 'datetime',
    ];
}
