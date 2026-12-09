<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorrowerSecurityQuestion extends Model
{
    protected $table = 'borrower_security_questions';

    protected $fillable = [
        'borrower_id',
        'question_id',
        'answer_hash',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    public function question()
    {
        return $this->belongsTo(SecurityQuestion::class, 'question_id');
    }
}
