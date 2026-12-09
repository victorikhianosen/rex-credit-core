<?php

namespace App\Http\Controllers;

use App\Events\FixedDepositBooked;
use App\Events\FixedDepositLiquidated;
use Illuminate\Http\Request;
use App\Jobs\ProcessFixedDepositMigrate;
use App\Models\FixedDeposit;
use App\Models\ChartOfAccount;
use Carbon\Carbon;
use App\Models\Borrower;
use Illuminate\Support\Facades\DB;
use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Exceptions\MultipleSavingsAccountsException;
use App\Exceptions\NoSavingsAccountException;
use App\Exceptions\SavingsAccountNotFoundException;
use App\Services\FixedDepositLedgerService;
use App\Services\SavingsAccountResolver;
use App\Services\SavingsLedgerService;
use App\Traits\ApiResponse;
use App\Scopes\CompanyScope;

class FixedDepositController extends Controller
{

    use ApiResponse;

    public function index(Request $request)
    {
        $search = trim((string) $request->get('search'));

        $query = FixedDeposit::withoutGlobalScope(CompanyScope::class)
            ->leftJoin('borrowers', 'borrowers.id', '=', 'fixed_deposits.owner_id')
            ->select(
                'fixed_deposits.*',
                DB::raw("TRIM(CONCAT(COALESCE(borrowers.first_name, ''), ' ', COALESCE(borrowers.last_name, ''))) as customer_name")
            )
            ->where('fixed_deposits.company_id', auth()->user()->company_id)
            ->fixedDepositsOnly()
            ->orderBy('fixed_deposits.created_at', 'desc');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('fixed_deposits.fd_account_no', 'like', '%' . $search . '%')
                    ->orWhere('borrowers.first_name', 'like', '%' . $search . '%')
                    ->orWhere('borrowers.last_name', 'like', '%' . $search . '%')
                    ->orWhere(DB::raw("CONCAT_WS(' ', borrowers.first_name, borrowers.last_name)"), 'like', '%' . $search . '%')
                    ->orWhereExists(function ($savingsSubQuery) use ($search) {
                        $savingsSubQuery->select(DB::raw(1))
                            ->from('savings')
                            ->whereColumn('savings.borrower_id', 'fixed_deposits.owner_id')
                            ->where('savings.account_number', 'like', '%' . $search . '%');
                    });
            });
        }

        $fixed_deposits = $query->paginate(20)->appends($request->only('search'));

        return view('fixed_deposit.view_fixed_deposit', compact('fixed_deposits', 'search'));
    }

    public function create()
    {
        $accounts = ChartOfAccount::get();
        $fd_products = SavingsProduct::where('account_type', 'fixed_deposit')->get();
        $savings_accounts = Savings::with(['borrower' => fn($q) => $q->select('id', 'first_name', 'last_name')])
            ->select('id', 'account_number', 'borrower_id')
            ->where('company_id', auth()->user()->company_id)
            ->where('status', 'active')
            ->get()
            ->mapWithKeys(function ($s) {
                $name = trim(($s->borrower->first_name ?? '') . ' ' . ($s->borrower->last_name ?? ''));
                return [$s->id => $s->account_number . ' - ' . $name];
            });
        return view('fixed_deposit.add_fixed_deposit', compact('accounts', 'savings_accounts', 'fd_products'));
    }

    public function store(Request $request)
    {

        $request->merge([
            'amount' => str_replace(',', '', $request->amount),
            'start_date' => Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d')
        ]);

        // dd($request->all());

        $request->validate([
            'owner' => 'required',
            'owner_id' => 'nullable|string',
            'amount' => 'required|numeric|min:1000',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'duration_days' => 'required|min:1',
            'start_date' => 'required|date',
            'roll_over_option' => 'required|string',
            'interest_payment_type' => 'required|string',
            'withholding_tax_rate' => 'nullable|numeric|min:0|max:100',
            'penalty_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        //check if interest_payment_type is upfront, then don't allow roll_over_optionwith interest
        if ($request->interest_payment_type === 'upfront' &&   $request->roll_over_option == 'roll_over_with_interest') {
            return redirect()->back()->with('error', 'Roll over with interest is not allowed for upfront interest payment type.');
        }

        $maturity_date = date('Y-m-d', strtotime("+{$request->duration_days} days", strtotime($request->start_date)));

        DB::beginTransaction();

        try {

            $fixedDepositProduct = SavingsProduct::where('account_type', 'fixed_deposit')->orderBy('id', 'desc')->first();
            $FixedDeppositGlMapping = AccountGlMapping::where('product_type', 'fixed_deposit')->where('product_id', $fixedDepositProduct->id)->first();
            if (!$FixedDeppositGlMapping) {
                return redirect()->back()->with('Fixed Deposit GL Not found!');
            }

            $savings = null;

            if ($request->owner == 'bank') {
                $owner_id = null;
            } else {
                // owner_id is now a savings account ID (selected from dropdown)
                $savings = Savings::find($request->owner_id);

                if (!$savings) {
                    return redirect()->back()->with('error', 'Savings account not found');
                }

                $owner_id = $savings->borrower_id;

                $SavingGlMapping = AccountGlMapping::where('product_id', $savings->savings_product_id)->where('product_type', 'savings')->first();

                if (!$SavingGlMapping) {
                    return redirect()->back()->with('Savings GL Not found!');
                }

                if ($savings->available_balance < $request->amount) {
                    return redirect()->back()->with('error', 'Customer does not have enough balance for fixed deposit');
                }
            }


            $fd = FixedDeposit::create([
                'owner' => $request->owner,
                'owner_id' => $owner_id,
                // The account the principal is debited from, recorded on the deposit so
                // maturity, termination and the operations approval that releases the
                // money all settle back to it. Null for a bank-owned deposit, which is
                // funded from a GL rather than a customer's savings account.
                'savings_id' => $savings?->id,
                'savings_account_number' => $savings?->account_number,
                'fd_account_no' => generateFixedDepositAccountNumber(auth()->user()->company_id),
                'user_id' => auth()->id(),
                'amount' => $request->amount,
                'interest_rate' => $request->interest_rate,
                'duration_days' => $request->duration_days,
                'start_date' => $request->start_date,
                'maturity_date' => $maturity_date,
                'deposit_description' => ucwords(strtolower($request->deposit_description)),
                'deposit_recurring' => $request->deposit_description,
                'status' => 'active',
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
                'account_type' => 'fixed_deposit',
                'savings_product_id' => $fixedDepositProduct->id,
                'roll_over_option' => $request->roll_over_option ?? 'no-rollover',
                'interest_payment_type' => $request->interest_payment_type,
                'total_interest_payable' => 0,
                'total_interest_payable_to_date' => 0,
                'total_interest_accrued' => 0,
                'withholding_tax_rate' => $request->withholding_tax_rate ?? 10,
                'penalty_rate' => $request->penalty_rate ?? 0,
            ]);

            if ($fd) {
                //do the debit and credit entry
                $principal = $request->amount;
                $fixedDeposit = FixedDeposit::find($fd->id);

                //if its a customer, debit the customer account and credit the fixed deposit account
                if ($fixedDeposit->owner == 'customer') {
                    $today = business_date($fixedDeposit->company_id);
                    $nowTs = $today . ' ' . now()->format('H:i:s');
                    $batchRef = 'FD-OPEN-' . ($fixedDeposit->fd_account_no ?? $fixedDeposit->id) . '-' . (int)(microtime(true) * 1000);
                    $narration = "Principal for Fixed Deposit #{$fixedDeposit->id}";

                    $events = [[
                        'borrower_id' => $fixedDeposit->owner_id ?? null,
                        'savings_id' => $savings->id,
                        'direction' => 'debit',
                        'amount' => $principal,
                        'second_leg_coa_id' => $FixedDeppositGlMapping->control_gl,
                        'transaction_date' => $today,
                        'description' => $narration,
                        'narration' => $narration,
                        'reference' => $batchRef,
                        'company_id' => $fixedDeposit->company_id,
                        'branch_id' => $fixedDeposit->branch_id,
                        'link_id' => $fixedDeposit->id,
                        'link_type' => 'FixedDeposit',
                        'apply_holds' => false,
                        'skip_overdraft' => true,
                    ]];


                    if ($fd->interest_payment_type == 'upfront') {
                        $interest = ($principal * $fixedDeposit->interest_rate * $fixedDeposit->duration_days) / (100 * 365);
                        $maturityNarration = "Fixed Deposit Upfront Interest Payout for Fixed Deposit #{$fixedDeposit->fd_account_no}";
                        // Same dead `?? 0.10` as the target savings booking path.
                        $whtRate = $fixedDeposit->withholdingTaxRate() / 100;
                        $wht = round($interest * $whtRate, 2);
                        if ($interest > 0 && empty($FixedDeppositGlMapping->interest_expense_gl)) {
                            throw new \RuntimeException('Fixed Deposit interest expense GL not configured.');
                        }
                        if ($wht > 0 && empty($FixedDeppositGlMapping->wht_gl)) {
                            throw new \RuntimeException('Fixed Deposit WHT GL not configured.');
                        }

                        if ($interest > 0) {
                            $events[] = [
                                'borrower_id' => $savings->borrower_id,
                                'savings_id' => $savings->id,
                                'direction' => 'credit',
                                'amount' => $interest,
                                'second_leg_coa_id' => $FixedDeppositGlMapping->interest_expense_gl,
                                'transaction_date' => $today,
                                'description' => $maturityNarration . ' (interest payout)',
                                'narration' => $maturityNarration,
                                'reference' => $batchRef,
                                'company_id' => $savings->company_id,
                                'branch_id' => $savings->branch_id,
                                'link_id' => $fixedDeposit->id,
                                'link_type' => 'FixedDeposit',
                                'apply_holds' => false,
                            ];
                        }

                        if ($wht > 0) {
                            $events[] = [
                                'borrower_id' => $savings->borrower_id,
                                'savings_id' => $savings->id,
                                'direction' => 'debit',
                                'amount' => $wht,
                                'second_leg_coa_id' => $FixedDeppositGlMapping->wht_gl,
                                'transaction_date' => $today,
                                'description' => 'WHT Charges for ' . $maturityNarration,
                                'narration' => 'WHT Charges for ' . $maturityNarration,
                                'reference' => $batchRef,
                                'company_id' => $savings->company_id,
                                'branch_id' => $savings->branch_id,
                                'link_id' => $fixedDeposit->id,
                                'link_type' => 'FixedDeposit',
                                'apply_holds' => false,
                            ];
                        }
                    }

                    app(SavingsLedgerService::class)->postBatch($events, [
                        'batch_ref' => $batchRef,
                        'now' => $nowTs,
                    ]);
                } elseif ($fixedDeposit->owner == 'bank') {
                    //if its a bank, debit the fixed deposit account and credit the bank account

                    $today = business_date($fixedDeposit->company_id);
                    $nowTs = $today . ' ' . now()->format('H:i:s');
                    $batchRef = 'FD-OPEN-' . ($fixedDeposit->fd_account_no ?? $fixedDeposit->id) . '-' . (int)(microtime(true) * 1000);
                    $narration = "Principal for Fixed Deposit Placement # {$fixedDeposit->fd_account_no}";
                    $journalRows = [[
                        'debit_amount' => $principal,
                        'credit_amount' => 0,
                        'coa_id' => $FixedDeppositGlMapping->control_gl,
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => $narration,
                        'link_id' => $fixedDeposit->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $fixedDeposit->company_id,
                        'branch_id' => $fixedDeposit->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'debit',
                    ], [
                        'credit_amount' => $principal,
                        'debit_amount' => 0,
                        'coa_id' => $FixedDeppositGlMapping->bank_gl,
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => $narration,
                        'link_id' => $fixedDeposit->id,
                        'link_type' => 'FixedDeposit',
                        'company_id' => $fixedDeposit->company_id,
                        'branch_id' => $fixedDeposit->branch_id,
                        'batch_ref' => $batchRef,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                        'status' => 'approved',
                        'type' => 'credit',
                    ]];
                    app(FixedDepositLedgerService::class)->post($journalRows);
                }
            }


            // Backfill accruals and GL entries for backdated FDs
            if (Carbon::parse($fd->start_date)->isBefore(Carbon::today()) && $fd->status == 'active') {
                (new ProcessFixedDepositMigrate($fd->company_id))->handleSingle($fd);
            }


            // Commit transaction
            DB::commit();

            if ($fd->owner === 'customer' && !empty($owner_id)) {
                $fdBorrower = Borrower::find($owner_id);
                if ($fdBorrower) {
                    event(new FixedDepositBooked(
                        borrower:     $fdBorrower,
                        fixedDeposit: $fd,
                        amount:       (float) $request->amount,
                        durationDays: (int) $request->duration_days,
                        interestRate: (float) $request->interest_rate,
                    ));
                }
            }

            return redirect()->route('fixed-deposits.index')->with('success', 'Fixed deposit created successfully.');
        } catch (\Exception $e) {
            // Rollback if any error occurs
            DB::rollBack();

            // Optionally log or throw exception
            throw $e;
        }
    }


    public function show($id)
    {
        // load fixed deposit or 404 — fixedDepositsOnly() keeps target savings and
        // placements, which share this table, off the fixed deposit screens
        $fd = FixedDeposit::fixedDepositsOnly()->findOrFail($id);

        // try to resolve owner name (best-effort)
        $ownerName = null;
        $ownerSavingsUrl = null;
        if ($fd->owner === 'customer' && $fd->owner_id) {
            $borrower = Borrower::find($fd->owner_id);
            if ($borrower) {
                $ownerName = $borrower->first_name . ' ' . $borrower->last_name;
                $savings = Savings::where('borrower_id', $borrower->id)->first();
                if ($savings) {
                    $ownerSavingsUrl = '/savings/view_savings_account?savings_id=' . $savings->id;
                }
            } else {
                $ownerName = $fd->owner_id;
            }
        } elseif ($fd->owner === 'bank') {
            $ownerName = 'Bank';
        }

        // interest_accrued (single summary record, if your schema stores it)
        $interestRecord = DB::table('interest_accruals')
            ->where('link_type', 'FixedDeposit')
            ->where('link_id', $fd->id)
            ->first();

        // interest accruals detail rows (per-period / per-event)
        $details = DB::table('interest_accruals_details')
            ->where('link_type', 'FixedDeposit')
            ->where('link_id', $fd->id)
            ->orderBy('id', 'asc')
            ->get();

        // compute totals (prefer summary record amount when present)
        $detailsTotal = (float) $details->sum(function ($row) {
            return isset($row->amount) ? (float) $row->amount : 0;
        });

        $totalAccrued = $interestRecord && isset($interestRecord->amount)
            ? (float) $interestRecord->amount
            : $detailsTotal;


        $principal = $fd->amount; // ₦1,000,000
        $interestRate = $fd->interest_rate;   // 10% per annum
        $startDate = $fd->start_date;
        $maturityDate = $fd->maturity_date;
        $asAtDate = '2025-09-23';

        $result = calculateFixedDepositAccruals($principal, $interestRate, $startDate, $maturityDate, $asAtDate);

        return view('fixed_deposit.show_fixed_deposits', compact('fd', 'ownerName', 'ownerSavingsUrl', 'interestRecord', 'details', 'totalAccrued', 'result'));
    }

    public function edit($id)
    {
        $deposit = FixedDeposit::fixedDepositsOnly()->findOrFail($id);
        $accounts = ChartOfAccount::get();
        return view('fixed_deposit.edit', compact('deposit', 'accounts'));
    }

    // Update deposit
    public function update(Request $request, $id)
    {
        $request->merge([
            'amount'     => str_replace(',', '', $request->amount),
            'start_date' => Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d'),
        ]);

        $request->validate([
            'amount'               => 'required|numeric|min:1000',
            'interest_rate'        => 'required|numeric|min:0|max:100',
            'duration_days'        => 'required|integer|min:1',
            'start_date'           => 'required|date',
            'deposit_description'  => 'nullable|string',
            'roll_over_option'     => 'required|in:no_rollover,only_principal,roll_over_with_interest',
            'interest_payment_type' => 'required|in:upfront,drop_interest_monthly,end_of_contract',
            'withholding_tax_rate' => 'nullable|numeric|min:0|max:100',
            'penalty_rate'         => 'nullable|numeric|min:0|max:100',
        ]);

        $deposit = FixedDeposit::fixedDepositsOnly()->findOrFail($id);

        $startDateChanged    = $deposit->start_date->format('Y-m-d') !== $request->start_date;
        $durationChanged     = (int) $deposit->duration_days !== (int) $request->duration_days;
        $maturityDate        = ($startDateChanged || $durationChanged)
            ? Carbon::parse($request->start_date)->addDays((int) $request->duration_days)->format('Y-m-d')
            : $deposit->maturity_date->format('Y-m-d');

        $deposit->update([
            'amount'               => $request->amount,
            'interest_rate'        => $request->interest_rate,
            'duration_days'        => $request->duration_days,
            'start_date'           => $request->start_date,
            'maturity_date'        => $maturityDate,
            'deposit_description'  => $request->deposit_description,
            'roll_over_option'     => $request->roll_over_option,
            'interest_payment_type' => $request->interest_payment_type,
            'withholding_tax_rate' => (float) str_replace(',', '', $request->withholding_tax_rate ?: '0'),
            'penalty_rate'         => (float) str_replace(',', '', $request->penalty_rate ?: '0'),
        ]);

        return redirect()->route('fixed-deposits.show', $id)->with('success', 'Fixed deposit updated successfully.');
    }

    // Delete deposit
    public function destroy($id)
    {
        $deposit = FixedDeposit::fixedDepositsOnly()->findOrFail($id);
        $deposit->delete();

        return redirect()->route('fixed_deposits.index')->with('success', 'Deposit deleted successfully.');
    }



    public function liquidateFixedDeposit($id, Request $request)
    {

        $options = [
            'disable_wht' => $request->boolean('disable_wht'),
            'pre_liquidation_charge' => $request->boolean('pre_liquidation_charge'),
        ];

        $disableWHT = $options['disable_wht'] ?? false;
        $applyPreLiquidationCharge = $options['pre_liquidation_charge'] ?? true;

        $fd = FixedDeposit::fixedDepositsOnly()->find($id);
        if (!$fd) {
            return $this->error('Fixed Deposit not found', 404);
        }

        if (in_array($fd->status ?? '', ['matured', 'terminated'])) {
            return redirect()->back()->with('error', 'This Fixed Deposit is ' . $fd->status . ' and cannot be liquidated.');
        }

        $todayDate = business_date($fd->company_id) ?? now()->toDateString();
        $today = Carbon::parse($todayDate);
        $nowTs = $today->toDateString() . ' ' . now()->format('H:i:s');
        $batchRef = 'FD-LIQ-' . ($fd->fd_account_no ?? $fd->id);
        // dd($today);
        // 1. Calculate accrued interest till today
        $calculatedAccruedInterest = $fd->amount * ($fd->interest_rate / 100) * ((int) $today->diffInDays(Carbon::parse($fd->start_date), true) / 365);
        $storedAccruedInterest = floatval($fd->total_interest_accrued ?? 0);
        // Use stored accrued interest (actual daily postings) if available; fall back to formula when zero
        $accruedInterest = $storedAccruedInterest > 0 ? $storedAccruedInterest : $calculatedAccruedInterest;
        $totalInterest = ($fd->amount * ($fd->interest_rate / 100) * $fd->duration_days) / 365;
        if ($fd->interest_payment_type === 'upfront') {
            $interest = $totalInterest - $accruedInterest; //that's what the customer is not supposed to get
        } else {
            $interest = $accruedInterest; //that's what the customer is supposed to get
        }


        // 2. Apply pre-liquidation charge if applicable
        $preLiquidationCharge = 0;
        if ($applyPreLiquidationCharge) {
            $rate = $fd->penalty_rate ?? 10;
            $preLiquidationCharge = $accruedInterest * ($rate / 100);
            $accruedInterest -= $preLiquidationCharge;
        }

        // 3. Apply WHT on remaining accrued interest if not disabled
        // The condition used to read `if ($disableWHT)`, which inverted the operator's
        // intent: ticking "disable WHT" was the only way to have tax withheld, and every
        // ordinary liquidation paid the interest gross.
        $wht = 0;

        if (! $disableWHT) {
            $rate = $fd->withholding_tax_rate ?: 10;
            $wht = $accruedInterest * ($rate / 100);
            $accruedInterest -= $wht;
        }


        $d = $fd;
        try {
            $savings = app(SavingsAccountResolver::class)->resolve(
                (int) $d->owner_id,
                $request->input('account_number')
            );
        } catch (NoSavingsAccountException) {
            return $this->error('Savings account not found for this fixed deposit owner.', 404);
        } catch (MultipleSavingsAccountsException) {
            return $this->error('Customer has multiple savings accounts. Provide account_number to specify which to credit.', 422);
        } catch (SavingsAccountNotFoundException) {
            return $this->error('The specified savings account was not found for this customer.', 404);
        }

        $savingsGL = $savings ? AccountGlMapping::where('product_type', 'savings')->where('product_id', $savings->savings_product_id)->first() : null;

        $gl = AccountGlMapping::where('product_type', 'fixed_deposit')->where('product_id', $d->savings_product_id)->first();
        if (!$gl) {
            \Log::warning("FD EOD: missing GL mapping for fixed_deposit_id={$d->id}");
        }

        if (!$savingsGL || !$gl) {
            return $this->error('GL mapping missing for liquidation.', 400);
        }

        // 5. Post GL entries depending on interest_payment_type


        // Principal
        if ($savings && $savingsGL) {

            $principal = $d->amount;
            $maturityNarration = "Fixed Deposit Liquidation #$d->fd_account_no";
            $savingsEvents = [];

            // dd($gl);
            $interestReversalGl  = $gl->upfront_interest_gl;
            $preLiquidationGl    = $gl->penalty_gl;

            // Validate all GLs exist before posting anything
            $glsToCheck = array_filter([
                $gl->control_gl,
                $gl->interest_payable_gl,
                $interestReversalGl,
                $gl->wht_gl,
                $preLiquidationGl,
            ]);
            $existingGls = ChartOfAccount::whereIn('id', $glsToCheck)->pluck('id')->toArray();
            $missingGls  = array_diff($glsToCheck, $existingGls);
            
            if (!empty($missingGls)) {
                return redirect()->back()->with('error', 'GL account(s) not found in chart of accounts: ' . implode(', ', $missingGls));
            }

            if ($fd->interest_payment_type == 'upfront' && empty($interestReversalGl)) {
                return redirect()->back()->with('error', 'Upfront interest GL not configured for this fixed deposit product.');
            }
            if ($preLiquidationCharge > 0 && empty($preLiquidationGl)) {
                return redirect()->back()->with('error', 'Penalty GL not configured for this fixed deposit product.');
            }

           \Log::info("Liquidating FD #{$d->id}: principal={$principal}, interest={$interest}, wht={$wht}, preLiquidationCharge={$preLiquidationCharge}");

            $savingsEvents[] = [
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'credit',
                'amount' => $principal,
                'second_leg_coa_id' => $gl->control_gl,
                'transaction_date' => $today,
                'description' => $maturityNarration,
                'narration' => $maturityNarration,
                'reference' => $batchRef,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'link_id' => $d->id,
                'link_type' => 'FixedDeposit',
                'apply_holds' => false,
            ];

            // credit interest net
            if ($fd->interest_payment_type == 'upfront') {
                if ($interest > 0) {
                    $savingsEvents[] = [
                        'borrower_id' => $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'direction' => 'debit',
                        'amount' => $interest,
                        'second_leg_coa_id' => $interestReversalGl,
                        'transaction_date' => $today,
                        'description' => $maturityNarration . ' (interest reversal)',
                        'narration' => $maturityNarration,
                        'reference' => $batchRef,
                        'company_id' => $savings->company_id,
                        'branch_id' => $savings->branch_id,
                        'link_id' => $d->id,
                        'link_type' => 'FixedDeposit',
                        'apply_holds' => false,
                    ];
                }
            } else {
                if ($interest > 0) {
                    $savingsEvents[] = [
                        'borrower_id' => $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'direction' => 'credit',
                        'amount' => $interest,
                        'second_leg_coa_id' => $gl->interest_payable_gl,
                        'transaction_date' => $today,
                        'description' => $maturityNarration . ' (interest payout)',
                        'narration' => $maturityNarration,
                        'reference' => $batchRef,
                        'company_id' => $savings->company_id,
                        'branch_id' => $savings->branch_id,
                        'link_id' => $d->id,
                        'link_type' => 'FixedDeposit',
                        'apply_holds' => false,
                    ];

                    if ($wht > 0 && !empty($gl->wht_gl)) {
                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'debit',
                            'amount' => $wht,
                            'second_leg_coa_id' => $gl->wht_gl,
                            'transaction_date' => $today,
                            'description' => 'WHT Charges for ' . $maturityNarration,
                            'narration' => $maturityNarration,
                            'reference' => $batchRef,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' => $d->id,
                            'link_type' => 'FixedDeposit',
                            'apply_holds' => false,
                        ];
                    }
                }
            }

            if ($preLiquidationCharge > 0 && $preLiquidationGl) {
                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'debit',
                    'amount' => $preLiquidationCharge,
                    'second_leg_coa_id' => $preLiquidationGl,
                    'transaction_date' => $today,
                    'description' => $maturityNarration . ' (Pre-liquidation charge)',
                    'narration' => $maturityNarration,
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $d->id,
                    'link_type' => 'FixedDeposit',
                    'apply_holds' => false,
                ];
            }

            app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
            ]);
        }



        // 7. Mark FD as liquidated
        $fd->status = 'terminated';
        $fd->terminated_at = $today;
        $fd->save();

        if ($fd->owner === 'customer' && !empty($fd->owner_id)) {
            $fdBorrower = Borrower::find($fd->owner_id);
            if ($fdBorrower) {
                // Net of the WHT and pre-liquidation charge that were posted above, so the
                // customer's notification quotes what actually reached their account.
                event(new FixedDepositLiquidated(
                    borrower:      $fdBorrower,
                    fixedDeposit:  $fd,
                    principal:     (float) $fd->amount,
                    interestEarned: (float) $interest,
                    totalPayout:   round((float) $fd->amount + (float) $interest - (float) $wht - (float) $preLiquidationCharge, 2),
                ));
            }
        }

        return redirect()->route('fixed-deposits.show', $fd->id)->with('success', 'Fixed Deposit liquidated successfully.');
    }
}
