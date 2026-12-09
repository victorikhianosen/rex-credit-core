<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionRoleAssignment extends Model
{
    protected $table = 'commission_role_assignments';

    protected $fillable = [
        'borrower_id',
        'role_key',
        'merchant_borrower_id',
        'company_id',
        'branch_id',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }
}
