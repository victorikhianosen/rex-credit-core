<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\ModelNotFoundException;

trait BelongsToCompanyAndBranch
{
  // Boot method to hook into the model lifecycle
  public static function bootBelongsToCompanyAndBranch()
  {
    static::deleting(function ($model) {
      $user = auth()->user();

      // Ensure the model belongs to the current user's company and branch
      if ($model->company_id !== $user->company_id || $model->branch_id !== $user->branch_id) {
        throw new ModelNotFoundException('You are not authorized to delete this record.');
      }
    });
  }
}
