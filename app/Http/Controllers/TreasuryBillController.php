<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ChartOfAccount;
use App\Models\TreasuryBill;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\ChartOfAccountService;
use App\Models\Savings;
use App\Services\SavingsLedgerService;

class TreasuryBillController extends Controller
{
    public function index()
    {
        $treasuryBills = TreasuryBill::with('ownership')->latest()->paginate(20);
        // dd($treasuryBills->ownerRelation);
        return view('treasury_bills.index', compact('treasuryBills'));
    }

    public function create()
    {
        $accounts = ChartOfAccount::get();
        $borrowers = Borrower::pluck(DB::raw("CONCAT(first_name, ' ', last_name)"), 'id');
        // dd($borrowers);
        return view('treasury_bills.create', compact('accounts', 'borrowers'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'face_value' => str_replace(',', '', $request->face_value),
            'discount_rate' => str_replace(',', '', $request->discount_rate),
            'purchase_price' => str_replace(',', '', $request->purchase_price),
        ]);

        $request->merge([
            'owner' => $request->owner ?? 'bank',
        ]);

        $validated = $request->validate([
            'owner' => 'required',
            'face_value' => 'required|numeric|min:1000',
            'discount_rate' => 'required|numeric|min:0|max:100',
            'purchase_price' => 'required|numeric',
            'duration_days' => 'required|integer|min:1',
            'start_date' => 'required',
            'description' => 'nullable|string',
            'owner_id' => 'nullable|string',
            'recurring' => 'boolean',
        ]);

        // Set amount = purchase_price (what's actually paid/received)
        $validated['amount'] = $validated['purchase_price'];
        // Store discount_rate as interest_rate for backward compatibility
        $validated['interest_rate'] = $validated['discount_rate'];

        $validated['start_date'] = Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d');
        $validated['maturity_date'] = Carbon::parse($validated['start_date'])->addDays($validated['duration_days'])->format('Y-m-d');

        $validated['status'] = 'active';
        $validated['company_id'] = auth()->user()->company_id;
        $validated['branch_id'] = auth()->user()->branch_id;


        // dd($validated);
        // Store GL configuration as JSON (like Fixed Assets)
        $glConfiguration = [];
        if ($request->owner == 'bank') {
            $validated['owner_id'] = null;
            $glConfiguration = [
                'control_gl' => $request->control_gl,
                'bank_gl' => $request->bank_gl,
                'interest_receivable_gl' => $request->interest_receivable_gl,
                'interest_income_gl' => $request->interest_income_gl,
            ];
        } else {
            $glConfiguration = [
                'control_gl' => $request->control_gl,
                'interest_expense_gl' => $request->interest_expense_gl,
                'interest_payable_gl' => $request->interest_payable_gl,
            ];
        }

        $validated['gl_configuration'] = $glConfiguration;

        // dd($validated);
        $tbill = TreasuryBill::create($validated);

        if ($tbill) {
            $today = business_date(auth()->user()->company_id);

            if ($request->owner === 'customer') {
                $savings = Savings::where('borrower_id', $validated['owner_id'])->first();
                if (!$savings) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Customer does not have a savings account for this transaction.');
                }

                $savingsGl = AccountGlMapping::where('product_type', 'savings')
                    ->where('product_id', $savings->savings_product_id)
                    ->first();

                if (!$savingsGl || !$savingsGl->control_gl) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Savings GL mapping is missing for this customer.');
                }

                $narration = "T-Bill purchase #{$tbill->id} - {$tbill->purchase_price}";
                $reference = 'TBILL-' . $tbill->id;

                app(SavingsLedgerService::class)->postBatch([
                    [
                        'borrower_id' => $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'direction' => 'debit',
                        'amount' => (float) $tbill->purchase_price,
                        'second_leg_coa_id' => (int) $request->control_gl,
                        'transaction_date' => $today,
                        'description' => $narration,
                        'narration' => $narration,
                        'reference' => $reference,
                        'company_id' => $savings->company_id,
                        'branch_id' => $savings->branch_id,
                        'link_id' => $tbill->id,
                        'link_type' => 'TBill',
                        'apply_holds' => false,
                    ],
                ], [
                    'batch_ref' => $reference,
                    'now' => $today . ' ' . now()->format('H:i:s'),
                ]);
            } else if ($request->owner === 'bank') {
                // For bank T-Bills, post initial GL entries
                // DR: Control GL (T-Bill asset) with purchase_price, CR: Bank GL (cash out) with purchase_price
                $narration = "Bank T-Bill purchase #{$tbill->id} - {$tbill->description}";

                // Initial journal entries for bank T-Bill purchase
                DB::table('journals')->insert([
                    [
                        'debit_amount' => (float) $tbill->purchase_price,
                        'credit_amount' => 0,
                        'coa_id' => (int) $glConfiguration['control_gl'],
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => 'Bank T-Bill Purchase',
                        'link_id' => $tbill->id,
                        'link_type' => 'TBillBank',
                        'company_id' => $tbill->company_id,
                        'branch_id' => $tbill->branch_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'status' => 'approved',
                        'type' => 'debit',
                    ],
                    [
                        'credit_amount' => (float) $tbill->purchase_price,
                        'debit_amount' => 0,
                        'coa_id' => (int) $glConfiguration['bank_gl'],
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => 'Bank T-Bill Purchase',
                        'link_id' => $tbill->id,
                        'link_type' => 'TBillBank',
                        'company_id' => $tbill->company_id,
                        'branch_id' => $tbill->branch_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'status' => 'approved',
                        'type' => 'credit',
                    ],
                ]);
            }
        }

        // //do the actual journal entry
        // $chartOfAccountService = new ChartOfAccountService;
        // $chartOfAccountService->addJournalEntry($request->amount, $request->control_gl, $request->bank_gl, $request->interest_receivable_gl, $request->interest_income_gl, $request->description);

        return redirect()->route('treasury_bills.index')->with('success', 'Treasury Bill created successfully.');
    }

    public function edit($id)
    {
        $treasuryBill = TreasuryBill::findOrFail($id);
        $accounts = ChartOfAccount::all();
        $borrowers = Borrower::pluck(DB::raw("CONCAT(first_name, ' ', last_name)"), 'id');
        return view('treasury_bills.create', compact('treasuryBill', 'accounts', 'borrowers'));
    }

    public function update(Request $request, TreasuryBill $treasuryBill)
    {
        $request->merge([
            'face_value' => str_replace(',', '', $request->face_value),
            'discount_rate' => str_replace(',', '', $request->discount_rate),
            'purchase_price' => str_replace(',', '', $request->purchase_price),
        ]);

        $validated = $request->validate([
            'face_value' => 'required|numeric|min:1000',
            'discount_rate' => 'required|numeric|min:0|max:100',
            'purchase_price' => 'required|numeric',
            'duration_days' => 'required|integer|min:1',
            'start_date' => 'required',
            'description' => 'nullable|string',
            'recurring' => 'boolean',
        ]);

        $validated['amount'] = $validated['purchase_price'];
        $validated['interest_rate'] = $validated['discount_rate'];
        $validated['start_date'] = Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d');
        $validated['maturity_date'] = Carbon::parse($validated['start_date'])->addMonths($validated['duration_days'])->format('Y-m-d');

        $treasuryBill->update($validated);

        return redirect()->route('treasury_bills.index')->with('success', 'Treasury Bill updated successfully.');
    }

    public function destroy(TreasuryBill $treasuryBill)
    {
        $treasuryBill->delete();
        return redirect()->route('treasury_bills.index')->with('success', 'Treasury Bill deleted successfully.');
    }

    public function show($id)
    {
        $tbill = TreasuryBill::with('ownership')->findOrFail($id);

        $linkType = $tbill->owner === 'bank' ? 'TBillBank' : 'TBill';

        // Interest accrual summary record
        $interestRecord = DB::table('interest_accruals')
            ->where('link_type', $linkType)
            ->where('link_id', $tbill->id)
            ->first();

        // Interest accrual detail rows
        $details = DB::table('interest_accruals_details')
            ->where('link_type', $linkType)
            ->where('link_id', $tbill->id)
            ->orderBy('id', 'asc')
            ->get();

        $totalAccrued = $interestRecord && isset($interestRecord->daily_accrued_interest)
            ? (float) $interestRecord->daily_accrued_interest
            : (float) $details->sum(fn($row) => isset($row->daily_accrued_interest) ? (float) $row->daily_accrued_interest : (isset($row->amount) ? (float) $row->amount : 0));

        // Journal entries
        $journals = DB::table('journals')
            ->where('link_type', $linkType)
            ->where('link_id', $tbill->id)
            ->orderBy('id', 'asc')
            ->get();

        return view('treasury_bills.show', compact('tbill', 'interestRecord', 'details', 'totalAccrued', 'journals'));
    }

    /**
     * Liquidate (pre-maturity termination) a treasury bill.
     */
    public function liquidate($id)
    {
        try {
            DB::beginTransaction();

            $tbill = TreasuryBill::findOrFail($id);

            if ($tbill->status !== 'active') {
                return redirect()->route('treasury_bills.show', $id)->with('error', 'Only active T-Bills can be liquidated.');
            }

            $glConfig = $tbill->gl_configuration ?? [];
            if (!$glConfig || !isset($glConfig['control_gl'])) {
                return redirect()->route('treasury_bills.show', $id)->with('error', 'T-Bill GL configuration is missing.');
            }

            $today = business_date(auth()->user()->company_id) ?? now()->toDateString();
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'TBILL-LIQ-' . $tbill->id . '-' . (int)(microtime(true) * 1000);

            $faceValue = floatval($tbill->face_value ?? $tbill->amount);
            $purchasePrice = floatval($tbill->purchase_price ?? $tbill->amount);
            $totalDiscount = $faceValue - $purchasePrice;

            $linkType = $tbill->owner === 'bank' ? 'TBillBank' : 'TBill';

            // Get actual accrued interest from EOD
            $interestRecord = DB::table('interest_accruals')
                ->where('link_type', $linkType)
                ->where('link_id', $tbill->id)
                ->first();

            $actualAccrued = $interestRecord ? round(floatval($interestRecord->daily_accrued_interest), 2) : 0;

            if ($tbill->owner === 'bank') {
                $this->liquidateBankTBill($tbill, $glConfig, $today, $nowTs, $batchRef, $purchasePrice, $actualAccrued);
            } else {
                $this->liquidateCustomerTBill($tbill, $glConfig, $today, $nowTs, $batchRef, $purchasePrice, $actualAccrued);
            }

            $tbill->update([
                'status' => 'liquidated',
            ]);

            DB::commit();

            $successMsg = "T-Bill liquidated successfully. Purchase Price: ₦" . number_format($purchasePrice, 2)
                . ", Accrued Discount: ₦" . number_format($actualAccrued, 2);

            return redirect()->route('treasury_bills.show', $tbill->id)->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("T-Bill liquidation failed: {$e->getMessage()}");
            return redirect()->route('treasury_bills.show', $id)->with('error', 'Failed to liquidate T-Bill: ' . $e->getMessage());
        }
    }

    /**
     * Liquidate a bank-owned T-Bill.
     * Returns principal to bank + settles accrued discount.
     */
    private function liquidateBankTBill($tbill, $glConfig, $today, $nowTs, $batchRef, $purchasePrice, $actualAccrued)
    {
        $narration = "Bank T-Bill Liquidation #{$tbill->id} - {$tbill->description}";
        $journalRows = [];

        // 1. Principal return: DR Bank GL (cash back), CR Control GL (close T-Bill asset)
        if (!isset($glConfig['bank_gl'])) {
            throw new \RuntimeException('Bank GL not configured for this T-Bill.');
        }

        $journalRows[] = [
            'debit_amount' => $purchasePrice,
            'credit_amount' => 0,
            'coa_id' => (int) $glConfig['bank_gl'],
            'narration' => $narration . ' - Principal',
            'journal_date' => $today,
            'description' => 'Bank T-Bill Liquidation Principal Return',
            'link_id' => $tbill->id,
            'link_type' => 'TBillBank',
            'company_id' => $tbill->company_id,
            'branch_id' => $tbill->branch_id,
            'batch_ref' => $batchRef,
            'created_at' => $nowTs,
            'updated_at' => $nowTs,
            'status' => 'approved',
            'type' => 'debit',
        ];
        $journalRows[] = [
            'credit_amount' => $purchasePrice,
            'debit_amount' => 0,
            'coa_id' => (int) $glConfig['control_gl'],
            'narration' => $narration . ' - Principal',
            'journal_date' => $today,
            'description' => 'Bank T-Bill Liquidation Principal Return',
            'link_id' => $tbill->id,
            'link_type' => 'TBillBank',
            'company_id' => $tbill->company_id,
            'branch_id' => $tbill->branch_id,
            'batch_ref' => $batchRef,
            'created_at' => $nowTs,
            'updated_at' => $nowTs,
            'status' => 'approved',
            'type' => 'credit',
        ];

        // 2. Settle accrued discount: CR Interest Receivable GL (close what was accrued by EOD)
        if ($actualAccrued > 0 && isset($glConfig['interest_receivable_gl'])) {
            // DR Bank GL (cash received for accrued discount)
            $journalRows[] = [
                'debit_amount' => $actualAccrued,
                'credit_amount' => 0,
                'coa_id' => (int) $glConfig['bank_gl'],
                'narration' => $narration . ' - Discount Settlement',
                'journal_date' => $today,
                'description' => 'Bank T-Bill Liquidation Discount Settlement',
                'link_id' => $tbill->id,
                'link_type' => 'TBillBank',
                'company_id' => $tbill->company_id,
                'branch_id' => $tbill->branch_id,
                'batch_ref' => $batchRef,
                'created_at' => $nowTs,
                'updated_at' => $nowTs,
                'status' => 'approved',
                'type' => 'debit',
            ];

            // CR Interest Receivable GL (clear accrued receivable)
            $journalRows[] = [
                'credit_amount' => $actualAccrued,
                'debit_amount' => 0,
                'coa_id' => (int) $glConfig['interest_receivable_gl'],
                'narration' => $narration . ' - Discount Settlement',
                'journal_date' => $today,
                'description' => 'Bank T-Bill Liquidation Discount Settlement',
                'link_id' => $tbill->id,
                'link_type' => 'TBillBank',
                'company_id' => $tbill->company_id,
                'branch_id' => $tbill->branch_id,
                'batch_ref' => $batchRef,
                'created_at' => $nowTs,
                'updated_at' => $nowTs,
                'status' => 'approved',
                'type' => 'credit',
            ];
        }

        DB::table('journals')->insert($journalRows);
    }

    /**
     * Liquidate a customer-owned T-Bill.
     * Returns purchase price to customer savings + settles accrued discount.
     */
    private function liquidateCustomerTBill($tbill, $glConfig, $today, $nowTs, $batchRef, $purchasePrice, $actualAccrued)
    {
        $savings = Savings::where('borrower_id', $tbill->owner_id)->first();
        if (!$savings) {
            throw new \RuntimeException('Customer savings account not found.');
        }

        $savingsGl = AccountGlMapping::where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();

        if (!$savingsGl || !$savingsGl->control_gl) {
            throw new \RuntimeException('Savings GL mapping is missing for this customer.');
        }

        $narration = "T-Bill Liquidation #{$tbill->id} - {$tbill->description}";
        $reference = 'TBILL-LIQ-' . $tbill->id;

        // Return purchase price to customer savings
        // CR Customer Savings, DR Control GL (close T-Bill liability)
        app(SavingsLedgerService::class)->postBatch([
            [
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'credit',
                'amount' => (float) $purchasePrice,
                'second_leg_coa_id' => (int) $glConfig['control_gl'],
                'transaction_date' => $today,
                'description' => $narration . ' - Principal',
                'narration' => $narration . ' - Principal',
                'reference' => $reference,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'link_id' => $tbill->id,
                'link_type' => 'TBill',
                'apply_holds' => false,
            ],
        ], [
            'batch_ref' => $reference,
            'now' => $nowTs,
        ]);

        // Settle accrued discount: DR Interest Payable GL (clear payable), CR Customer Savings
        if ($actualAccrued > 0 && isset($glConfig['interest_payable_gl'])) {
            $interestNarration = $narration . ' - Accrued Discount Settlement';
            $interestRef = 'TBILL-LIQ-INT-' . $tbill->id;

            app(SavingsLedgerService::class)->postBatch([
                [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => (float) $actualAccrued,
                    'second_leg_coa_id' => (int) $glConfig['interest_payable_gl'],
                    'transaction_date' => $today,
                    'description' => $interestNarration,
                    'narration' => $interestNarration,
                    'reference' => $interestRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $tbill->id,
                    'link_type' => 'TBill',
                    'apply_holds' => false,
                ],
            ], [
                'batch_ref' => $interestRef,
                'now' => $nowTs,
            ]);
        }
    }

    public function redeem($id)
    {
        try {
            DB::beginTransaction();

            $tbill = TreasuryBill::findOrFail($id);

            // Validate T-Bill status
            if ($tbill->status !== 'active') {
                return redirect()->back()->with('error', 'This T-Bill is not active and cannot be redeemed.');
            }

            // Only customer T-Bills can be redeemed early
            if ($tbill->owner !== 'customer') {
                return redirect()->back()->with('error', 'Only customer T-Bills can be redeemed.');
            }

            // Get customer's savings account
            $savings = Savings::where('borrower_id', $tbill->owner_id)->first();
            if (!$savings) {
                return redirect()->back()->with('error', 'Customer savings account not found.');
            }

            $savingsGl = AccountGlMapping::where('product_type', 'savings')
                ->where('product_id', $savings->savings_product_id)
                ->first();

            if (!$savingsGl || !$savingsGl->control_gl) {
                return redirect()->back()->with('error', 'Savings GL mapping is missing.');
            }

            // Get T-Bill GL configuration from JSON field
            $glConfig = $tbill->gl_configuration ?? [];

            if (!$glConfig || !isset($glConfig['control_gl'])) {
                return redirect()->back()->with('error', 'T-Bill GL configuration is missing.');
            }

            $today = business_date(auth()->user()->company_id);
            $redemptionDate = Carbon::parse($today);
            $narration = "T-Bill Early Redemption #{$tbill->id} - {$tbill->description}";
            $reference = 'TBILL-REDEEM-' . $tbill->id;

            // Return purchase price to customer's savings account
            // Journal entries: DR T-Bill GL, CR Customer Savings GL
            app(SavingsLedgerService::class)->postBatch([
                [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => (float) $tbill->purchase_price,
                    'second_leg_coa_id' => (int) $glConfig['control_gl'],
                    'transaction_date' => $today,
                    'description' => $narration,
                    'narration' => $narration,
                    'reference' => $reference,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $tbill->id,
                    'link_type' => 'TBill',
                    'apply_holds' => false,
                ],
            ], [
                'batch_ref' => $reference,
                'now' => $today . ' ' . now()->format('H:i:s'),
            ]);

            // Update T-Bill status to redeemed
            $tbill->update([
                'status' => 'redeemed',
                'updated_at' => now(),
            ]);

            DB::commit();

            return redirect()->route('treasury_bills.index')
                ->with('success', 'T-Bill redeemed successfully. Principal has been returned to customer\'s account.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("T-Bill redemption failed: {$e->getMessage()}");
            return redirect()->back()->with('error', 'Failed to redeem T-Bill: ' . $e->getMessage());
        }
    }
}
