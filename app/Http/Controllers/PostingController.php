<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Journal;
use Illuminate\Http\Request;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;

class PostingController extends Controller
{
    // Show form
    public function showSinglePostingForm()
    {
        $glAccounts = ChartOfAccount::all(); // Fetch all GL accounts for selection
        return view('posting.single_posting', compact('glAccounts'));
    }

    // Process the posting
    public function processSinglePosting(Request $request)
    {
        $request->validate([
            'debit_gl' => 'required|exists:gl_accounts,id',
            'credit_gl' => 'required|exists:gl_accounts,id|different:debit_gl',
            'amount' => 'required|numeric|min:1',
            'narration' => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            // Debit entry
            Journal::create([
                'gl_account_id' => $request->debit_gl,
                'debit' => $request->amount,
                'credit' => 0,
                'narration' => $request->narration,
                'posted_by' => auth()->id(),
            ]);

            // Credit entry
            Journal::create([
                'gl_account_id' => $request->credit_gl,
                'debit' => 0,
                'credit' => $request->amount,
                'narration' => $request->narration,
                'posted_by' => auth()->id(),
            ]);

            DB::commit();
            return redirect()->back()->with('success', 'GL to GL Posting completed successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to post transaction: ' . $e->getMessage());
        }
    }
}
