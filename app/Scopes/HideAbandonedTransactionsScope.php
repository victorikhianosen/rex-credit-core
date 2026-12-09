<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Database\Query\JoinClause;

/**
 * An abandoned savings transaction is a POS card attempt or pushed invoice that
 * nobody ever paid (rexmobileapp: PosService::abandonStaleCardInitiations(),
 * ReservedTransferAccountService::abandonStaleInvoiceTransactions()). No money
 * moved, so it is hidden from every listing, statement and report here.
 *
 * Eloquent reads get it through this scope; raw DB::table() listings call
 * HideAbandonedTransactionsScope::exclude($query, 'alias.status_id').
 */
class HideAbandonedTransactionsScope implements Scope
{
    public const STATUS = 'abandoned';

    public function apply(Builder $builder, Model $model): void
    {
        self::exclude($builder, $model->qualifyColumn('status_id'));
    }

    /**
     * @param  \Illuminate\Database\Query\Builder|Builder|JoinClause  $query
     */
    public static function exclude($query, string $column = 'status_id')
    {
        return $query->where(fn ($q) => $q->where($column, '!=', self::STATUS)->orWhereNull($column));
    }
}
