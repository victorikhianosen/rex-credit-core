<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Investor;
use App\Models\Savings;

class SearchController extends Controller
{
    public function ajaxSearchBar(Request $request)
    {
        $searchText = $request->input('search');
        $category = $request->input('category');
        $searchOption = $request->input('search_options');

        $results = [];
        $count = 0;

        switch ($category) {
            case 'Borrowers':
                $query = Borrower::query();
                break;
            case 'Loans':
                $query = Loan::query();
                break;
            case 'Investors':
                $query = Investor::query();
                break;
            case 'Savings':
                $query = Savings::query();
                break;
            default:
                return response()->json(['count' => 0, 'results' => null]);
        }

        if ($searchOption !== 'All Branches') {
            $query->where('branch_id', $searchOption);
        }

        $query->where(function ($q) use ($searchText) {
            $q->where('first_name', 'like', "%$searchText%")
                ->orWhere('last_name', 'like', "%$searchText%")
                ->orWhere('business_name', 'like', "%$searchText%")
                ->orWhere('email', 'like', "%$searchText%");
        });

        $items = $query->get();

        foreach ($items as $item) {
            $results[] = [
                'title' => '<b>' . $item->title . ' ' . $item->first_name . ' ' . $item->last_name . ' - ' . $item->branch . ' - ' . $item->unique_number . '</b>',
                'description' => '',
                'url' => route('view_borrowers_branch', ['id' => $item->id])
            ];
        }

        $count = count($results);
        return response()->json(['count' => $count, 'results' => $results ?: null]);
    }
}
