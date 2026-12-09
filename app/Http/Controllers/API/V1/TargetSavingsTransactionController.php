<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\FixedDeposit;
use App\Models\SavingsTransaction;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class TargetSavingsTransactionController extends Controller
{
    use ApiResponse;

    public function index(Request $request, int $id)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $target = FixedDeposit::where('account_type', 'target_savings')
            ->where('owner', 'customer')
            ->where('owner_id', $borrower->id)
            ->where('id', $id)
            ->first();

        if (!$target) {
            return $this->error('Target savings not found for this borrower.', 404);
        }

        $perPage = (int) $request->query('per_page', 20);
        $perPage = $perPage > 0 ? min($perPage, 100) : 20;

        $needle = 'target savings #' . $id;

        $query = SavingsTransaction::where('borrower_id', $borrower->id)
            ->where('company_id', $borrower->company_id)
            ->whereRaw('LOWER(transaction_description) LIKE ?', ['%' . strtolower($needle) . '%'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc');

        $page = $query->paginate($perPage);

        $items = array_map(function ($tx) {
            return [
                'id' => $tx->id,
                'date' => $tx->transaction_date,
                'description' => $tx->transaction_description,
                'debit' => $tx->debit,
                'credit' => $tx->credit,
                'balance' => $tx->balance,
                'reference' => $tx->reference,
            ];
        }, $page->items());

        return $this->success([
            'data' => $items,
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ], 'Target savings transactions retrieved successfully');
    }
}
