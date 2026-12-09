<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanFile extends Model
{
    use HasFactory;
    protected $guarded =[];

    protected $fillable = ['loan_id', 'field_key', 'file','company_id','branch_id'];
}
