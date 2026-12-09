<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanFormSchema extends Model
{
    protected $fillable = ['name','category','type','loan_type', 'schema','status'];
    protected $casts = ['schema' => 'array'];
}