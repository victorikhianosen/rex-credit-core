<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NextOfKin extends Model
{
    use HasFactory;
    protected $table = 'next_of_kins';

    protected $fillable = [
        'company_id',
        'branch_id',
        'borrower_id',
        'first_name',
        'middle_name',
        'last_name',
        'dob',
        'relationship',
        'phone',
        'email',
        'address',
        'spouse_first_name',
        'spouse_middle_name',
        'spouse_surname',
    ];

    protected $casts = [];

    public function setDobAttribute(?string $value): void
    {
        if ($value === null) {
            $this->attributes['dob'] = null;
            return;
        }

        try {
            $decoded = decrypt($value);
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            $decoded = $value;
        }

        $this->attributes['dob'] = $decoded;
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

   
}
