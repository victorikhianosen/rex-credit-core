<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class CompanyScope implements Scope
{
  public function apply(Builder $builder, Model $model)
  {
    // This scope applies a global filter to ensure that only records belonging to the authenticated user's company and branch are retrieved.
    // It checks if the user is authenticated and then filters the results based on the user's company
    if (auth()->check()) {
      // $builder->where('company_id', auth()->user()->company_id)->where('branch_id', auth()->user()->branch_id);
      $builder->where('company_id', auth()->user()->company_id);
    }
  }
}
