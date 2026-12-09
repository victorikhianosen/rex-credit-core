<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use App\Scopes\CompanyScope;

/**
 * Loads the signed-in borrower without the company scope.
 *
 * CompanyScope asks auth()->check() who is signed in, which is the very lookup this provider is in the
 * middle of answering: with the scope applied, restoring a customer from their session never returns.
 * Which company they belong to is a fact about the borrower, read after they are loaded.
 */
class PortalUserProvider extends EloquentUserProvider
{
    protected function newModelQuery($model = null)
    {
        return parent::newModelQuery($model)->withoutGlobalScope(CompanyScope::class);
    }
}
