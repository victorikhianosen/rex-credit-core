<?php

namespace App\Http\Controllers;

use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Models\FixedDeposit;
use App\Models\SavingsProduct;
use App\Services\FixedDepositLedgerService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlacementController extends Controller
{

    use ApiResponse;

    public function index()
    {
        $placement = FixedDeposit::with('user')
            ->where('account_type', 'placement')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('placement.view_placement', compact('placement'));
    }

    public function create()
    {
        $accounts = ChartOfAccount::where('company_id', auth()->user()->company_id)->get();

        // Look up placement product settings and its GL mapping
        $placementProduct = SavingsProduct::where('account_type', 'placement')
            ->where('company_id', auth()->user()->company_id)->orderBy('id', 'desc')
            ->first();



        $productGlMapping = null;
        if ($placementProduct) {
            $productGlMapping = AccountGlMapping::where('product_type', 'placement')
                ->where('product_id', $placementProduct->id)
                ->where('company_id', auth()->user()->company_id)->orderBy('id', 'desc')
                ->first();
        }

        // Resolve GL account names for read-only display
        $glAccountNames = [];
        if ($productGlMapping) {
            $glIds = array_filter([
                $productGlMapping->interest_receivable_gl,
                $productGlMapping->interest_income_gl,
                $productGlMapping->wht_gl,
            ]);
            if (!empty($glIds)) {
                $glAccounts = ChartOfAccount::whereIn('id', $glIds)->get()->keyBy('id');
                foreach (['interest_receivable_gl', 'interest_income_gl', 'wht_gl'] as $field) {
                    $id = $productGlMapping->$field;
                    if ($id && $glAccounts->has($id)) {
                        $acc = $glAccounts->get($id);
                        $glAccountNames[$field] = ($acc->code ?? '') . ' - ' . $acc->name;
                    }
                }
            }
        }

        // dd($productGlMapping);

        return view('placement.add_placement', compact('accounts', 'productGlMapping', 'glAccountNames'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'amount' => str_replace(',', '', $request->amount),
            'start_date' => Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d'),
        ]);

        $request->validate([
            'owner' => 'required|in:bank',
            'external_bank_name' => 'nullable|string|max:255',
            'placement_gl' => 'required|exists:chart_of_accounts,id',
            'bank_gl' => 'required|exists:chart_of_accounts,id',
            'amount' => 'required|numeric|min:1000',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'duration_days' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'roll_over_option' => 'required|string',
            'interest_payment_type' => 'required|string',
            'withholding_tax_rate' => 'nullable|numeric|min:0|max:100',
            'penalty_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        // Upfront interest + roll over with interest doesn't make sense
        if ($request->interest_payment_type === 'upfront' && $request->roll_over_option === 'roll_over_with_interest') {
            return redirect()->back()->with('error', 'Roll over with interest is not allowed for upfront interest payment type.');
        }

        // Look up the placement product GL mapping from settings
        $placementProduct = SavingsProduct::where('account_type', 'placement')
            ->where('company_id', auth()->user()->company_id)
            ->first();

        if (!$placementProduct) {
            return redirect()->back()->with('error', 'Please configure Placement Product Settings first. Go to Savings Products to add a Placement product.');
        }

        $productGlMapping = AccountGlMapping::where('product_type', 'placement')
            ->where('product_id', $placementProduct->id)
            ->where('company_id', auth()->user()->company_id)
            ->first();

        if (!$productGlMapping || empty($productGlMapping->interest_receivable_gl) || empty($productGlMapping->interest_income_gl)) {
            return redirect()->back()->with('error', 'Placement Product GL mapping is incomplete. Please configure Interest Receivable GL and Interest Income GL in Placement Product Settings.');
        }

        // Find or create a per-placement GL mapping combining per-placement GLs with product-level GLs
        $glMapping = AccountGlMapping::where('control_gl', $request->placement_gl)
            ->where('bank_gl', $request->bank_gl)
            ->where('company_id', auth()->user()->company_id)
            ->where('product_type', 'placement')
            ->first();

        if (!$glMapping) {
            $glMapping = AccountGlMapping::create([
                'product_type' => 'placement',
                'product_id' => 0,
                'control_gl' => $request->placement_gl,
                'bank_gl' => $request->bank_gl,
                'interest_receivable_gl' => $productGlMapping->interest_receivable_gl,
                'interest_income_gl' => $productGlMapping->interest_income_gl,
                'wht_gl' => $productGlMapping->wht_gl,
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
            ]);
        } else {
            // Sync interest GLs from product settings
            $glMapping->update([
                'interest_receivable_gl' => $productGlMapping->interest_receivable_gl,
                'interest_income_gl' => $productGlMapping->interest_income_gl,
                'wht_gl' => $productGlMapping->wht_gl,
            ]);
        }

        $maturity_date = date('Y-m-d', strtotime("+{$request->duration_days} days", strtotime($request->start_date)));

        DB::beginTransaction();

        try {
            $fd = FixedDeposit::create([
                'owner' => 'bank',
                'owner_id' => null,
                'fd_account_no' => generateFixedDepositAccountNumber(auth()->user()->company_id),
                'user_id' => auth()->id(),
                'amount' => $request->amount,
                'interest_rate' => $request->interest_rate,
                'duration_days' => $request->duration_days,
                'start_date' => $request->start_date,
                'maturity_date' => $maturity_date,
                'deposit_description' => $request->deposit_description ?? ($request->external_bank_name ? "Placement at {$request->external_bank_name}" : 'Placement'),
                'status' => 'active',
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
                'account_type' => 'placement',
                'savings_product_id' => $glMapping->id,
                'roll_over_option' => $request->roll_over_option ?? 'no_rollover',
                'interest_payment_type' => $request->interest_payment_type,
                'total_interest_payable' => 0,
                'total_interest_payable_to_date' => 0,
                'total_interest_accrued' => 0,
                'withholding_tax_rate' => $request->withholding_tax_rate ?? 10,
                'penalty_rate' => $request->penalty_rate ?? 0,
            ]);

            if ($fd) {
                $principal = $request->amount;
                $today = business_date($fd->company_id) ?? now()->toDateString();
                $nowTs = $today . ' ' . now()->format('H:i:s');
                $batchRef = 'PL-OPEN-' . ($fd->fd_account_no ?? $fd->id) . '-' . (int)(microtime(true) * 1000);
                $narration = "Principal for Placement #{$fd->fd_account_no}";

                // Placement booking: DR Placement Asset (control_gl), CR Bank (bank_gl)
                // Company is sending money OUT to an external bank
                $journalRows = [
                    [
                        'debit_amount' => $principal,
                        'credit_amount' => 0,
                        'coa_id' => $glMapping->control_gl,
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => $narration,
                        'link_id' => $fd->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $fd->company_id,
                        'branch_id' => $fd->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'debit',
                    ],
                    [
                        'credit_amount' => $principal,
                        'debit_amount' => 0,
                        'coa_id' => $glMapping->bank_gl,
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => $narration,
                        'link_id' => $fd->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $fd->company_id,
                        'branch_id' => $fd->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'credit',
                    ],
                ];

                // If upfront interest, record the interest income immediately
                if ($request->interest_payment_type === 'upfront') {
                    $interest = ($principal * $fd->interest_rate * $fd->duration_days) / (100 * 365);
                    $whtRate = ($fd->withholding_tax_rate / 100);
                    $wht = round($interest * $whtRate, 2);
                    $netInterest = round($interest - $wht, 2);

                    if ($interest > 0) {
                        if (empty($glMapping->interest_income_gl)) {
                            throw new \RuntimeException('Placement interest income GL not configured.');
                        }

                        // DR Bank GL (net cash received from external bank)
                        $journalRows[] = [
                            'debit_amount' => $netInterest,
                            'credit_amount' => 0,
                            'coa_id' => $glMapping->bank_gl,
                            'narration' => "Upfront Interest for Placement #{$fd->fd_account_no}",
                            'journal_date' => $today,
                            'description' => "Upfront Interest for Placement #{$fd->fd_account_no}",
                            'link_id' => $fd->id,
                            'link_type' => 'FixedDeposit',
                            'company_id' => $fd->company_id,
                            'branch_id' => $fd->branch_id,
                            'batch_ref' => $batchRef,
                            'created_at' => $nowTs,
                            'updated_at' => $nowTs,
                            'status' => 'approved',
                            'type' => 'debit',
                        ];

                        // DR WHT Receivable (tax withheld by external bank)
                        if ($wht > 0) {
                            $whtGl = $glMapping->wht_receivable_gl ?? $glMapping->wht_gl;
                            if (empty($whtGl)) {
                                throw new \RuntimeException('Placement WHT GL not configured.');
                            }
                            $journalRows[] = [
                                'debit_amount' => $wht,
                                'credit_amount' => 0,
                                'coa_id' => $whtGl,
                                'narration' => "WHT on Upfront Interest for Placement #{$fd->fd_account_no}",
                                'journal_date' => $today,
                                'description' => "WHT on Upfront Interest for Placement #{$fd->fd_account_no}",
                                'link_id' => $fd->id,
                                'link_type' => 'FixedDeposit',
                                'company_id' => $fd->company_id,
                                'branch_id' => $fd->branch_id,
                                'batch_ref' => $batchRef,
                                'created_at' => $nowTs,
                                'updated_at' => $nowTs,
                                'status' => 'approved',
                                'type' => 'debit',
                            ];
                        }

                        // CR Interest Income (full gross interest earned)
                        $journalRows[] = [
                            'credit_amount' => $interest,
                            'debit_amount' => 0,
                            'coa_id' => $glMapping->interest_income_gl,
                            'narration' => "Upfront Interest for Placement #{$fd->fd_account_no}",
                            'journal_date' => $today,
                            'description' => "Upfront Interest for Placement #{$fd->fd_account_no}",
                            'link_id' => $fd->id,
                            'link_type' => 'FixedDeposit',
                            'company_id' => $fd->company_id,
                            'branch_id' => $fd->branch_id,
                            'batch_ref' => $batchRef,
                            'created_at' => $nowTs,
                            'updated_at' => $nowTs,
                            'status' => 'approved',
                            'type' => 'credit',
                        ];
                    }
                }

                app(FixedDepositLedgerService::class)->post($journalRows);
            }

            DB::commit();

            return redirect()->route('placement.index')->with('success', 'Placement created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }


    public function show($id)
    {
        $fd = FixedDeposit::findOrFail($id);

        // Resolve external bank name from description
        $ownerName = $fd->deposit_description ?? 'External Bank';

        // interest_accrued (single summary record)
        $interestRecord = DB::table('interest_accruals')
            ->where('link_type', 'FixedDeposit')
            ->where('link_id', $fd->id)
            ->first();

        // interest accruals detail rows
        $details = DB::table('interest_accruals_details')
            ->where('link_type', 'FixedDeposit')
            ->where('link_id', $fd->id)
            ->orderBy('id', 'asc')
            ->get();

        // compute totals
        $detailsTotal = (float) $details->sum(function ($row) {
            return isset($row->amount) ? (float) $row->amount : 0;
        });

        $totalAccrued = $interestRecord && isset($interestRecord->daily_accrued_interest)
            ? (float) $interestRecord->daily_accrued_interest
            : $detailsTotal;

        // journal entries for this placement
        $journals = DB::table('journals')
            ->where('link_type', 'FixedDeposit')
            ->where('link_id', $fd->id)
            ->orderBy('id', 'asc')
            ->get();

        return view('placement.show_placement', compact('fd', 'ownerName', 'interestRecord', 'details', 'totalAccrued', 'journals'));
    }

    public function edit($id)
    {
        $deposit = FixedDeposit::findOrFail($id);

        if ($deposit->status !== 'active') {
            return redirect()->route('placement.show', $id)->with('error', 'Only active placements can be edited.');
        }

        $accounts = ChartOfAccount::where('company_id', auth()->user()->company_id)->get();
        $glMapping = AccountGlMapping::find($deposit->savings_product_id);

        // Look up product-level GL mapping for read-only display
        $placementProduct = SavingsProduct::where('account_type', 'placement')
            ->where('company_id', auth()->user()->company_id)
            ->first();

        $productGlMapping = null;
        if ($placementProduct) {
            $productGlMapping = AccountGlMapping::where('product_type', 'placement')
                ->where('product_id', $placementProduct->id)
                ->where('company_id', auth()->user()->company_id)
                ->first();
        }

        // Resolve GL account names for read-only display
        $glAccountNames = [];
        $sourceMapping = $productGlMapping ?? $glMapping;
        if ($sourceMapping) {
            $glIds = array_filter([
                $sourceMapping->interest_receivable_gl,
                $sourceMapping->interest_income_gl,
                $sourceMapping->wht_gl,
            ]);
            if (!empty($glIds)) {
                $glAccounts = ChartOfAccount::whereIn('id', $glIds)->get()->keyBy('id');
                foreach (['interest_receivable_gl', 'interest_income_gl', 'wht_gl'] as $field) {
                    $fieldId = $sourceMapping->$field;
                    if ($fieldId && $glAccounts->has($fieldId)) {
                        $acc = $glAccounts->get($fieldId);
                        $glAccountNames[$field] = ($acc->code ?? '') . ' - ' . $acc->name;
                    }
                }
            }
        }

        return view('placement.edit', compact('deposit', 'accounts', 'glMapping', 'glAccountNames'));
    }

    public function update(Request $request, $id)
    {
        $request->merge([
            'amount' => str_replace(',', '', $request->amount),
            'start_date' => Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d'),
        ]);

        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'duration_days' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'deposit_description' => 'nullable|string',
        ]);

        $deposit = FixedDeposit::findOrFail($id);

        if ($deposit->status !== 'active') {
            return redirect()->route('placement.show', $id)->with('error', 'Only active placements can be updated.');
        }

        $maturity_date = date('Y-m-d', strtotime("+{$request->duration_days} days", strtotime($request->start_date)));

        $deposit->update([
            'amount' => $request->amount,
            'interest_rate' => $request->interest_rate,
            'duration_days' => $request->duration_days,
            'start_date' => $request->start_date,
            'maturity_date' => $maturity_date,
            'deposit_description' => $request->deposit_description,
            'withholding_tax_rate' => $request->withholding_tax_rate ?? $deposit->withholding_tax_rate,
            'penalty_rate' => $request->penalty_rate ?? $deposit->penalty_rate,
        ]);

        // Sync GL mapping with latest product settings
        $glMapping = AccountGlMapping::find($deposit->savings_product_id);
        if ($glMapping) {
            $placementProduct = SavingsProduct::where('account_type', 'placement')
                ->where('company_id', auth()->user()->company_id)
                ->first();

            if ($placementProduct) {
                $productGlMapping = AccountGlMapping::where('product_type', 'placement')
                    ->where('product_id', $placementProduct->id)
                    ->where('company_id', auth()->user()->company_id)
                    ->first();

                if ($productGlMapping) {
                    $glMapping->update([
                        'interest_receivable_gl' => $productGlMapping->interest_receivable_gl,
                        'interest_income_gl' => $productGlMapping->interest_income_gl,
                        'wht_gl' => $productGlMapping->wht_gl,
                    ]);
                }
            }
        }

        return redirect()->route('placement.index')->with('success', 'Placement updated successfully.');
    }

    /**
     * Liquidate (pre-maturity termination) a placement.
     * Returns principal to bank + settles accrued interest.
     */
    public function liquidate($id, Request $request)
    {
        try {
            $fd = FixedDeposit::findOrFail($id);

            if ($fd->status !== 'active' || $fd->account_type !== 'placement') {
                return redirect()->route('placement.show', $id)->with('error', 'Only active placements can be liquidated.');
            }

            $glMapping = AccountGlMapping::find($fd->savings_product_id);
            if (!$glMapping) {
                return redirect()->route('placement.show', $id)->with('error', 'GL mapping not found for this placement.');
            }

            $today = business_date($fd->company_id) ?? now()->toDateString();
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'PL-LIQ-' . ($fd->fd_account_no ?? $fd->id) . '-' . (int)(microtime(true) * 1000);

            $principal = $fd->amount;
            $daysElapsed = (int) Carbon::parse($fd->start_date)->diffInDays(Carbon::parse($today), true);
            $accruedInterest = ($principal * ($fd->interest_rate / 100) * $daysElapsed) / 365;
            $totalInterest = ($principal * ($fd->interest_rate / 100) * $fd->duration_days) / 365;

            // For upfront: interest was already paid, compute the unearned portion to reverse
            if ($fd->interest_payment_type === 'upfront') {
                $interest = $totalInterest - $accruedInterest; // unearned interest to reverse
            } else {
                $interest = $accruedInterest; // interest earned to pay out
            }

            // Apply pre-liquidation penalty on accrued interest
            $preLiquidationCharge = 0;
            if ($fd->penalty_rate > 0) {
                $preLiquidationCharge = round($accruedInterest * ($fd->penalty_rate / 100), 2);
            }

            // WHT on interest
            $whtRate = ($fd->withholding_tax_rate / 100);
            $wht = round($accruedInterest * $whtRate, 2);

            DB::beginTransaction();

            $journalRows = [];
            $narration = "Placement Liquidation #{$fd->fd_account_no}";

            // 1. Principal return: DR Bank (cash coming back), CR Placement Asset (remove asset)
            $journalRows[] = [
                'debit_amount' => $principal,
                'credit_amount' => 0,
                'coa_id' => $glMapping->bank_gl,
                'narration' => $narration . ' - Principal',
                'journal_date' => $today,
                'description' => 'Placement Liquidation Principal Return',
                'link_id' => $fd->id,
                'link_type' => 'FixedDeposit',
                'company_id' => $fd->company_id,
                'branch_id' => $fd->branch_id,
                'batch_ref' => $batchRef,
                'created_at' => $nowTs,
                'updated_at' => $nowTs,
                'status' => 'approved',
                'type' => 'debit',
            ];
            $journalRows[] = [
                'credit_amount' => $principal,
                'debit_amount' => 0,
                'coa_id' => $glMapping->control_gl,
                'narration' => $narration . ' - Principal',
                'journal_date' => $today,
                'description' => 'Placement Liquidation Principal Return',
                'link_id' => $fd->id,
                'link_type' => 'FixedDeposit',
                'company_id' => $fd->company_id,
                'branch_id' => $fd->branch_id,
                'batch_ref' => $batchRef,
                'created_at' => $nowTs,
                'updated_at' => $nowTs,
                'status' => 'approved',
                'type' => 'credit',
            ];

            // 2. Interest settlement
            if ($fd->interest_payment_type === 'upfront' && $interest > 0) {
                // Reverse unearned interest: DR Interest Income, CR Bank
                $journalRows[] = [
                    'debit_amount' => round($interest, 2),
                    'credit_amount' => 0,
                    'coa_id' => $glMapping->interest_income_gl,
                    'narration' => $narration . ' - Unearned Interest Reversal',
                    'journal_date' => $today,
                    'description' => 'Placement Liquidation Unearned Interest Reversal',
                    'link_id' => $fd->id,
                    'link_type' => 'FixedDeposit',
                    'company_id' => $fd->company_id,
                    'branch_id' => $fd->branch_id,
                    'batch_ref' => $batchRef,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                    'status' => 'approved',
                    'type' => 'debit',
                ];
                $journalRows[] = [
                    'credit_amount' => round($interest, 2),
                    'debit_amount' => 0,
                    'coa_id' => $glMapping->bank_gl,
                    'narration' => $narration . ' - Unearned Interest Reversal',
                    'journal_date' => $today,
                    'description' => 'Placement Liquidation Unearned Interest Reversal',
                    'link_id' => $fd->id,
                    'link_type' => 'FixedDeposit',
                    'company_id' => $fd->company_id,
                    'branch_id' => $fd->branch_id,
                    'batch_ref' => $batchRef,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                    'status' => 'approved',
                    'type' => 'credit',
                ];
            } elseif ($interest > 0) {
                // End of contract / monthly: settle only the interest actually accrued by EOD
                $actualAccrued = round(floatval($fd->total_interest_accrued), 2);

                // Recalculate WHT and penalty based on actual accrued amount, not recalculated interest
                $wht = round($actualAccrued * $whtRate, 2);
                $preLiquidationCharge = ($fd->penalty_rate > 0) ? round($actualAccrued * ($fd->penalty_rate / 100), 2) : 0;
                $netInterest = round($actualAccrued - $wht - $preLiquidationCharge, 2);

                // DR Bank (net cash received)
                if ($netInterest > 0) {
                    $journalRows[] = [
                        'debit_amount' => $netInterest,
                        'credit_amount' => 0,
                        'coa_id' => $glMapping->bank_gl,
                        'narration' => $narration . ' - Interest Payout',
                        'journal_date' => $today,
                        'description' => 'Placement Liquidation Interest Payout',
                        'link_id' => $fd->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $fd->company_id,
                        'branch_id' => $fd->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'debit',
                    ];
                }

                // DR WHT Receivable (tax withheld by external bank)
                if ($wht > 0) {
                    $whtGl = $glMapping->wht_receivable_gl ?? $glMapping->wht_gl;
                    $journalRows[] = [
                        'debit_amount' => $wht,
                        'credit_amount' => 0,
                        'coa_id' => $whtGl,
                        'narration' => $narration . ' - WHT',
                        'journal_date' => $today,
                        'description' => 'Placement Liquidation WHT',
                        'link_id' => $fd->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $fd->company_id,
                        'branch_id' => $fd->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'debit',
                    ];
                }

                // CR Interest Receivable — clear what was actually accrued by EOD
                $interestReceivableGl = $glMapping->interest_receivable_gl ?? $glMapping->interest_payable_gl;
                if ($actualAccrued > 0) {
                    $journalRows[] = [
                        'credit_amount' => $actualAccrued,
                        'debit_amount' => 0,
                        'coa_id' => $interestReceivableGl,
                        'narration' => $narration . ' - Interest Receivable Settlement',
                        'journal_date' => $today,
                        'description' => 'Placement Liquidation Interest Receivable Settlement',
                        'link_id' => $fd->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $fd->company_id,
                        'branch_id' => $fd->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'credit',
                    ];
                }

                // Penalty charge GL entry
                if ($preLiquidationCharge > 0 && !empty($glMapping->penalty_gl)) {
                    $journalRows[] = [
                        'debit_amount' => $preLiquidationCharge,
                        'credit_amount' => 0,
                        'coa_id' => $glMapping->penalty_gl,
                        'narration' => $narration . ' - Pre-liquidation Penalty',
                        'journal_date' => $today,
                        'description' => 'Placement Liquidation Penalty',
                        'link_id' => $fd->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $fd->company_id,
                        'branch_id' => $fd->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'debit',
                    ];
                }
            }

            app(FixedDepositLedgerService::class)->post($journalRows);

            $fd->status = 'terminated';
            $fd->terminated_at = $today;
            $fd->save();

            DB::commit();

            $successMsg = "Placement liquidated successfully. Principal: ₦" . number_format($principal, 2)
                . ", Interest: ₦" . number_format($actualAccrued ?? $accruedInterest, 2)
                . ($wht > 0 ? ", WHT: ₦" . number_format($wht, 2) : '')
                . ($preLiquidationCharge > 0 ? ", Penalty: ₦" . number_format($preLiquidationCharge, 2) : '');

            return redirect()->route('placement.show', $fd->id)->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('placement.show', $id)->with('error', 'An error occurred while liquidating placement: ' . $e->getMessage());
        }
    }

    // Delete deposit
    public function destroy($id)
    {
        $deposit = FixedDeposit::findOrFail($id);

        if ($deposit->status !== 'active') {
            return redirect()->route('placement.show', $id)->with('error', 'Only active placements can be deleted.');
        }

        $deposit->delete();

        return redirect()->route('placement.index')->with('success', 'Placement deleted successfully.');
    }
}
