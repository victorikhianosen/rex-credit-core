<?php

namespace App\Http\Controllers;

use App\Events\TargetSavingsTopUpSucceeded;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\ChartOfAccount;
use App\Models\FixedDeposit;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\SavingsProduct;
use App\Models\SavingsTransaction;
use App\Exceptions\MultipleSavingsAccountsException;
use App\Exceptions\NoSavingsAccountException;
use App\Exceptions\SavingsAccountNotFoundException;
use App\Services\ProductRateResolver;
use App\Services\SavingsAccountResolver;
use App\Services\SavingsLedgerService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TargetSavingsController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $target_savings = FixedDeposit::with('borrower')->where('account_type', 'target_savings')->orderBy('created_at', 'desc')->paginate(20);
        return view('target_savings.view_target_savings', compact('target_savings'));
    }

    public function create(Request $request)
    {
        $accounts = ChartOfAccount::all();
        $borrowers = Borrower::select('id', 'first_name', 'last_name', 'unique_number')
            ->orderBy('first_name')->get();
        $products = SavingsProduct::where('account_type', 'target_savings')->get();
        return view('target_savings.add_target_savings', compact('accounts', 'products', 'borrowers'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'amount' => str_replace(',', '', $request->amount),
            'start_date' => Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d')
        ]);


        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'duration_days' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'roll_over_option' => 'required|string|in:no_rollover,only_principal,roll_over_with_interest',
            'interest_payment_type' => 'required|string|in:upfront,drop_interest_monthly,end_of_contract',
        ]);

        if ($request->interest_payment_type === 'upfront' && $request->roll_over_option === 'roll_over_with_interest') {
            return redirect()->back()->with('error', 'Roll over with interest is not allowed for upfront interest payment type.');
        }

        $durationDays = (int) $request->duration_days;
        $maturity_date = Carbon::parse($request->start_date)->addDays($durationDays)->toDateString();

        DB::beginTransaction();

        try {
            $owner_id = $request->borrower_id;
            try {
                $savings = app(SavingsAccountResolver::class)->resolve(
                    (int) $owner_id,
                    $request->input('account_number')
                );
            } catch (NoSavingsAccountException) {
                return redirect()->back()->with('error', 'Customer does not have an active savings account for target savings.');
            } catch (MultipleSavingsAccountsException) {
                return redirect()->back()->with('error', 'Customer has multiple savings accounts. Specify account_number to select which to debit.');
            } catch (SavingsAccountNotFoundException) {
                return redirect()->back()->with('error', 'The specified savings account was not found for this customer.');
            }

            $savings_product = SavingsProduct::where('account_type', 'target_savings')->orderBy('id', 'desc')->first();

            $FixedDeppositGlMapping = $this->resolveTargetSavingsGlMapping((int) $savings_product->id);
            $SavingGlMapping = $this->resolveSavingsGlMapping((int) $savings_product->id);

            if (!$SavingGlMapping) {
                return redirect()->back()->with('error', 'Savings GL Not found!');
            }

            if (!$FixedDeppositGlMapping) {
                return redirect()->back()->with('error', 'Target Savings GL Not found!');
            }

            //dd($savings->available_balance, $request->amount);
            if ($savings->available_balance < $request->amount) {
                return redirect()->back()->with('error', 'Customer does not have enough balance for target savings');
            }


            $fd = FixedDeposit::create([
                'owner' => 'customer',
                'owner_id' => $owner_id,
                // Recorded on the plan so top-up, maturity, termination and the operations
                // approval that releases the money all settle back to the account the plan
                // was opened from.
                'savings_id' => $savings->id,
                'savings_account_number' => $savings->account_number,
                'user_id' => auth()->id(),
                'amount' => $request->amount,
                'account_type' => 'target_savings',
                // Product tier for the term, else the flat product rate — see ProductRateResolver.
                'interest_rate' => ProductRateResolver::targetSavingsRate($savings_product, $durationDays),
                'duration_days' => $durationDays,
                'start_date' => $request->start_date,
                'maturity_date' => $maturity_date,
                'deposit_description' => $request->deposit_description,
                'status' => 'active',
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
                'savings_product_id' => $savings_product->id,
                'interest_payment_type' => $request->interest_payment_type,
                'roll_over_option' => $request->roll_over_option ?? 'no_rollover',
                'withholding_tax_rate' => $savings_product->withholding_tax_rate ?? 10,
                'penalty_rate' => $savings_product->penalty_rate ?? 0,
            ]);

            if ($fd) {
                $principal = $request->amount;
                $fixedDeposit = FixedDeposit::find($fd->id);

                $today = business_date($fixedDeposit->company_id);
                $nowTs = $today . ' ' . now()->format('H:i:s');
                $batchRef = 'TS-OPEN-' . ($fixedDeposit->fd_account_no ?? $fixedDeposit->id) . '-' . (int) (microtime(true) * 1000);
                $narration = "Principal for {$fixedDeposit->narrationLabel('Target Savings')}";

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
                    'link_type' => 'target_savings',
                    'apply_holds' => false,
                    'skip_overdraft' => true,
                ]];

                if ($fixedDeposit->interest_payment_type === 'upfront') {
                    $interest = ($principal * $fixedDeposit->interest_rate * $fixedDeposit->duration_days) / (100 * 365);
                    $accountRef = $fixedDeposit->fd_account_no ?? $fixedDeposit->id;
                    $maturityNarration = "Target Savings Upfront Interest Payout for {$fixedDeposit->narrationLabel('Target Savings', $accountRef)}";
                    // The former `?? 0.10` never fired — the division yields 0.0, not null,
                    // for an unset rate — so an unconfigured plan silently withheld nothing.
                    $whtRate = $fixedDeposit->withholdingTaxRate() / 100;
                    $wht = round($interest * $whtRate, 2);

                    if ($interest > 0 && empty($FixedDeppositGlMapping->interest_expense_gl)) {
                        throw new \RuntimeException('Target Savings interest expense GL not configured.');
                    }
                    if ($wht > 0 && empty($FixedDeppositGlMapping->wht_gl)) {
                        throw new \RuntimeException('Target Savings WHT GL not configured.');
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
                            'link_type' => 'target_savings',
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
                            'link_type' => 'target_savings',
                            'apply_holds' => false,
                        ];
                    }
                }

                app(SavingsLedgerService::class)->postBatch($events, [
                    'batch_ref' => $batchRef,
                    'now' => $nowTs,
                ]);

                // Create interest accrual records for tracking
                // Summary record (interest_accruals) tracks per-deposit totals
                // Detail records (interest_accruals_details) are created daily by EOD job
                // For upfront: Create initial detail record with full interest shown
                // For monthly/end_of_contract: No initial detail; EOD job creates daily
                $interest = ($principal * $fixedDeposit->interest_rate * $fixedDeposit->duration_days) / (100 * 365);

                if ($interest > 0) {
                    // Create main accrual summary record (always)
                    $accrual = InterestAccrual::create([
                        'link_type' => 'FixedDeposit',
                        'link_id' => $fixedDeposit->id,
                        'borrower_id' => $fixedDeposit->owner_id,
                        'start_date' => $fixedDeposit->start_date,
                        'interest_per_annum' => $fixedDeposit->interest_rate,
                        'interest_per_day' => ($principal * $fixedDeposit->interest_rate) / (100 * 365),
                        'daily_accrued_interest' => $fixedDeposit->interest_payment_type === 'upfront' ? $interest : 0,
                        'company_id' => $fixedDeposit->company_id,
                        'branch_id' => $fixedDeposit->branch_id,
                        'no_of_days' => $fixedDeposit->duration_days,
                        'last_accrual_date' => $fixedDeposit->start_date,
                        'status' => 'processed',
                    ]);

                    // Create initial detail record ONLY for upfront interest
                    // For monthly/end_of_contract: EOD job will create detail records starting tomorrow
                    if ($fixedDeposit->interest_payment_type === 'upfront') {
                        InterestAccrualDetails::create([
                            'link_id' => $fixedDeposit->id,
                            'link_type' => 'FixedDeposit',
                            'borrower_id' => $fixedDeposit->owner_id,
                            'balance' => $principal,
                            'daily_accrued_interest' => $interest,
                            'total_accrued_interest' => $interest,
                            'interest_rate_per_annum' => $fixedDeposit->interest_rate,
                            'no_of_days' => $fixedDeposit->duration_days,
                            'accrual_date' => $fixedDeposit->start_date,
                            'month' => Carbon::parse($fixedDeposit->start_date)->format('m'),
                            'company_id' => $fixedDeposit->company_id,
                            'branch_id' => $fixedDeposit->branch_id,
                            'status' => 'posted',
                        ]);
                    }
                }
            }

            // Commit transaction
            DB::commit();

            return redirect()->route('target-savings.index')->with('success', 'Target Savings created successfully.');
        } catch (\Exception $e) {
            // Rollback if any error occurs
            DB::rollBack();

            // Optionally log or throw exception
            throw $e;
        }
    }


    public function show($id)
    {
        // load the target savings plan or bail — fixed deposits and placements live in
        // the same table, so the account_type guard keeps them off the target savings screens
        $fd = FixedDeposit::where('account_type', 'target_savings')->find(base64_decode($id));

        if (!$fd) {
            return redirect()->back()->with('error', 'Target savings not found!');
        }
        // try to resolve owner name (best-effort)
        $ownerName = null;
        if ($fd->owner === 'customer' && $fd->owner_id) {
            $borrower = Borrower::find($fd->owner_id);
            if ($borrower) {
                // try common borrower name fields if relations aren't defined
                $ownerName = $borrower->first_name . ' ' . $borrower->last_name;
            } else {
                $ownerName = $fd->owner_id;
            }
        }

        // interest_accrued (single summary record, if your schema stores it)
        $interestRecord = DB::table('interest_accruals')
            ->where('link_type', 'FixedDeposit')
            ->where('link_id', $fd->id)
            ->orderByDesc('last_accrual_date')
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

        $totalAccrued = $interestRecord && isset($interestRecord->daily_accrued_interest)
            ? (float) $interestRecord->daily_accrued_interest
            : $detailsTotal;

        $autoSave = $this->autoSaveSummary($fd);

        return view('target_savings.show_target_savings', compact('fd', 'ownerName', 'interestRecord', 'details', 'totalAccrued', 'autoSave'));
    }

    /**
     * Plan settings and auto-save state for the show page.
     *
     * The auto-save run lives in rexmobileapp (TargetSavingsAutoSaveService); the
     * "configured", "eligible" and next-due rules here mirror it so the admin sees
     * what the scheduler will actually do, not just what the customer ticked.
     */
    private function autoSaveSummary(FixedDeposit $fd): array
    {
        $config = $fd->configurationData();
        $today = Carbon::today();

        $enabled = ! empty($config['auto_save']);
        $amount = isset($config['auto_save_amount']) ? (float) $config['auto_save_amount'] : null;
        $frequency = $config['frequency'] ?? null;
        $startDate = ! empty($config['auto_save_start_date']) ? Carbon::parse($config['auto_save_start_date']) : null;
        $lastSaved = $fd->last_auto_saved_at ? Carbon::parse($fd->last_auto_saved_at) : null;
        $maturity = $fd->maturity_date ? Carbon::parse($fd->maturity_date) : null;

        $configured = $enabled && $amount > 0 && $frequency && $startDate;
        $eligible = in_array($fd->status, ['active', 'pending'], true) && $maturity && $maturity->gte($today);

        // Earliest day the scheduler will debit again: never before the start date,
        // and a missed day is picked up on the next run, so never before today either.
        $nextDue = null;
        if ($configured && $eligible) {
            $nextDue = match ($frequency) {
                'daily' => $lastSaved && $lastSaved->isSameDay($today) ? $today->copy()->addDay() : $today->copy(),
                'weekly' => $lastSaved ? $lastSaved->copy()->startOfDay()->addDays(7) : $today->copy(),
                'monthly' => $lastSaved ? $lastSaved->copy()->startOfMonth()->addMonth() : $today->copy(),
                default => null,
            };

            if ($nextDue) {
                $nextDue = $nextDue->max($startDate->copy()->startOfDay())->max($today);
                if ($nextDue->gt($maturity)) {
                    $nextDue = null;
                }
            }
        }

        $targetAmount = $fd->targetAmount();

        return [
            'enabled' => $enabled,
            'configured' => $configured,
            'eligible' => $eligible,
            'amount' => $amount,
            'frequency' => $frequency,
            'start_date' => $startDate,
            'last_saved_at' => $lastSaved,
            'last_reminder_at' => $fd->last_auto_save_reminder_sent_at ? Carbon::parse($fd->last_auto_save_reminder_sent_at) : null,
            'failed_attempts' => (int) $fd->auto_save_failed_attempts,
            'max_failed_attempts' => 3, // TargetSavingsAutoSaveService::MAX_FAILED_ATTEMPTS in rexmobileapp
            'next_due' => $nextDue,
            'category' => $config['category'] ?? null,
            'target_amount' => $targetAmount,
            'progress' => $targetAmount > 0 ? min(100, round((float) $fd->amount / $targetAmount * 100, 1)) : null,
            'funding_account' => $fd->fundingAccountNumber(),
        ];
    }

    public function edit($id)
    {
        $deposit = FixedDeposit::where('account_type', 'target_savings')->findOrFail($id);
        $accounts = ChartOfAccount::get();
        $borrowers = Borrower::select('id', 'first_name', 'last_name', 'unique_number')
            ->orderBy('first_name')->get();
        return view('target_savings.edit', compact('deposit', 'accounts', 'borrowers'));
    }

    // Update deposit
    public function update(Request $request, $id)
    {

        $request->merge([
            'amount' => str_replace(',', '', $request->amount),
            'start_date' => Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d')
        ]);



        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'duration_days' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'deposit_description' => 'nullable|string',
            'roll_over_option' => 'required|string|in:no_rollover,only_principal,roll_over_with_interest',
            'interest_payment_type' => 'required|string|in:upfront,drop_interest_monthly,end_of_contract',
        ]);

        if ($request->interest_payment_type === 'upfront' && $request->roll_over_option === 'roll_over_with_interest') {
            return redirect()->back()->with('error', 'Roll over with interest is not allowed for upfront interest payment type.');
        }

        $durationDays = (int) $request->duration_days;

        $savings_product = SavingsProduct::where('account_type', 'target_savings')->orderBy('id', 'desc')->first();

        $deposit = FixedDeposit::where('account_type', 'target_savings')->findOrFail($id);
        $deposit->update([
            'amount' => $request->amount,
            'interest_rate' => $savings_product->interest_rate_per_annum,
            'duration_days' => $durationDays,
            'start_date' => $request->start_date,
            'deposit_description' => $request->deposit_description,
            'roll_over_option' => $request->roll_over_option,
            'interest_payment_type' => $request->interest_payment_type,
            'withholding_tax_rate' => $savings_product->withholding_tax_rate ?? 10,
            'penalty_rate' => $savings_product->penalty_rate ?? 0,
        ]);

        return redirect()->route('target-savings.index')->with('success', 'Deposit updated successfully.');
    }

    // Delete deposit
    /**
     * A plan with any GL journals or interest accruals has history that must stay
     * reconcilable, so it is soft-deleted and those records keep pointing at it. A plan
     * with neither (created but never funded or accrued) is removed outright, together
     * with the records that only exist for it, so nothing is left orphaned.
     */
    public function destroy($id)
    {
        $deposit = FixedDeposit::where('account_type', 'target_savings')->findOrFail($id);

        $linkedTo = fn ($query) => $query->where('link_id', $deposit->id)
            ->whereIn('link_type', ['FixedDeposit', 'target_savings']);

        $hasJournals = DB::table('journals')->where($linkedTo)->exists();
        $hasAccruals = DB::table('interest_accruals')->where($linkedTo)->exists()
            || DB::table('interest_accruals_details')->where($linkedTo)->exists();

        $hardDelete = ! $hasJournals && ! $hasAccruals;

        DB::transaction(function () use ($deposit, $hardDelete) {
            if ($hardDelete) {
                DB::table('fixed_deposit_exit_requests')->where('fixed_deposit_id', $deposit->id)->delete();
                $deposit->forceDelete();
            } else {
                $deposit->delete();
            }
        });

        app(\App\Services\AuditLogService::class)->log([
            'action'       => $hardDelete ? 'target_savings_deleted' : 'target_savings_archived',
            'category'     => 'savings',
            'severity'     => 'high',
            'subject_type' => 'target_savings',
            'subject_id'   => $deposit->id,
            'message'      => $hardDelete
                ? "Target savings plan #{$deposit->id} deleted (no journals or accruals)."
                : "Target savings plan #{$deposit->id} soft-deleted; its journals and accruals are kept.",
        ], request());

        return redirect()->route('target-savings.index')->with('success', $hardDelete
            ? 'Target savings plan deleted.'
            : 'Target savings plan archived. It has ledger or interest history, which has been kept.');
    }




    public function getCategories()
    {
        $categories = [
            ['id' => 1, 'name' => 'Travel'],
            ['id' => 2, 'name' => 'Education'],
            ['id' => 3, 'name' => 'Rent'],
            ['id' => 4, 'name' => 'Gadgets'],
            ['id' => 5, 'name' => 'Emergency Fund'],
        ];

        return response()->json([
            'success' => true,
            'categories' => $categories
        ], 200);
    }


    public function top_up_savings(Request $request, $id)
    {
        $request->validate([
            'topup_amount' => 'required|numeric|min:100|max:10000000',
        ]);

        DB::beginTransaction();

        try {
            // Find the target savings record
            $fixedDeposit = FixedDeposit::find(base64_decode($id));
            if (!$fixedDeposit || $fixedDeposit->account_type != 'target_savings') {
                return $this->error('Target savings plan not found!', 404);
            }

            // A top-up comes out of the same account the plan was opened from, so the
            // customer picks an account once, at creation, and never again.
            try {
                $savings = app(SavingsAccountResolver::class)->resolveForPlan(
                    $fixedDeposit,
                    $request->input('account_number')
                );
            } catch (NoSavingsAccountException) {
                return $this->error('No active savings account found for this customer.', 404);
            } catch (MultipleSavingsAccountsException) {
                return $this->error('Customer has multiple savings accounts. Provide account_number to specify which to debit.', 422);
            } catch (SavingsAccountNotFoundException) {
                return $this->error('The specified savings account was not found for this customer.', 404);
            }


            $savings_product = SavingsProduct::where('account_type', 'target_savings')->orderBy('id', 'desc')->first();
            // Get GL mappings
            $FixedDeppositGlMapping = $this->resolveTargetSavingsGlMapping((int) $savings_product->id);
            $SavingGlMapping = $this->resolveSavingsGlMapping((int) $savings_product->id);

            if (!$SavingGlMapping) {
                return $this->error('Savings GL Not found!');
            }
            if (!$FixedDeppositGlMapping) {
                return $this->error('Target Savings GL Not found!');
            }

            $topupAmount = $request->topup_amount;

            if ($savings->available_balance < $topupAmount) {
                return $this->error('Insufficient balance in savings account to top up target savings');
            }

            $today = business_date($savings->company_id);
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'TS-TOPUP-' . ($fixedDeposit->fd_account_no ?? $fixedDeposit->id) . '-' . (int) (microtime(true) * 1000);
            $narration = "Top Up for {$fixedDeposit->narrationLabel('Target Savings')}";

            $events = [[
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'debit',
                'amount' => $topupAmount,
                'second_leg_coa_id' => $FixedDeppositGlMapping->control_gl,
                'transaction_date' => $today,
                'description' => $narration,
                'narration' => $narration,
                'reference' => $batchRef,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'link_id' => $fixedDeposit->id,
                'link_type' => 'target_savings',
                'apply_holds' => false,
                'skip_overdraft' => true,
            ]];

            app(SavingsLedgerService::class)->postBatch($events, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
            ]);

            // Update the target savings amount
            $fixedDeposit->amount += $topupAmount;
            $fixedDeposit->save();

            DB::commit();

            $borrower = Borrower::find($fixedDeposit->owner_id);
            if ($borrower) {
                event(new TargetSavingsTopUpSucceeded(
                    borrower:     $borrower,
                    fixedDeposit: $fixedDeposit,
                    amount:       (float) $topupAmount,
                    newBalance:   (float) $fixedDeposit->amount,
                ));
            }

            return $this->success([
                'message' => 'Target savings topped up successfully',
                'fixed_deposit' => $fixedDeposit
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('An error occurred while topping up target savings: ' . $e->getMessage());
        }
    }

    /**
     * Save a new target savings plan
     */
    public function create_target_saving(Request $request)
    {
        $request->validate([
            'savings_plan_name' => 'required|string',
            'target_amount' => 'required|numeric|min:1',
            'category' => 'required|string',
            'duration' => 'required|integer|min:1',
            'auto_save' => 'required|boolean',
            'frequency' => 'nullable|required_if:auto_save,true|in:daily,weekly,monthly',
            'auto_save_start_date' => 'nullable|required_if:auto_save,true|date',
            'save_now_amount' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        // dd($request->all(), auth()->guard('borrower')->user()->id);

        //when you are doing autosave or save now, you must have a savings account and must save something now

        $start_date = $request->auto_save_start_date ?? now()->toDateString();
        $maturityDate = Carbon::parse($start_date)->addMonths($request->duration);

        //get borrower id from auth user
        $owner_id = auth()->guard('borrower')->user()->id;
        Log::info('owner id : ' . $owner_id);
        try {
            $savings = app(SavingsAccountResolver::class)->resolve(
                (int) $owner_id,
                $request->input('account_number')
            );
        } catch (NoSavingsAccountException) {
            return $this->error('No active savings account found for this customer.', 404);
        } catch (MultipleSavingsAccountsException) {
            return $this->error('Multiple savings accounts found. Provide account_number to specify which to debit.', 422);
        } catch (SavingsAccountNotFoundException) {
            return $this->error('The specified savings account was not found for this customer.', 404);
        }
        $savings_product = SavingsProduct::where('account_type', 'target_savings')->orderBy('id', 'desc')->first();
        if (!$savings_product) {
            return $this->error('Target Savings product not found!');
        }
        $FixedDeppositGlMapping = $this->resolveTargetSavingsGlMapping((int) $savings_product->id);
        // $SavingGlMapping = $this->resolveSavingsGlMapping((int) $savings->savings_product_id);

        // Log::info('TARGET SAVINGS ; ' . $savings->savings_product_id);

        // if (!$SavingGlMapping) {
        //     return $this->error('Savings GL Not found!');
        // }

        if (!$FixedDeppositGlMapping) {
            return $this->error('Target Savings GL Not found!');
        }

        //dd($savings->available_balance, $request->amount);
        if ($savings->available_balance < $request->save_now_amount) {
            return $this->error('Insufficient balance in savings account to create target savings plan');
        }

        // dd($request->duration);

        $fd = FixedDeposit::create([
            'owner' => 'customer',
            'owner_id' => $owner_id,
            // Recorded on the plan so every later leg (top-up, maturity payout,
            // termination, operations approval) settles back to the account the plan was
            // opened from without the customer naming it again.
            'savings_id' => $savings->id,
            'savings_account_number' => $savings->account_number,
            'user_id' => auth()->id(),
            'deposit_description' => $request->savings_plan_name,
            'amount' => $request->save_now_amount,
            'duration_days' => $request->duration * 30 ?? null,
            'interest_rate' => $savings_product->interest_rate_per_annum,
            'start_date' => $request->auto_save ? $request->auto_save_start_date : now()->toDateString(),
            'maturity_date' => $maturityDate,
            'account_type' => 'target_savings',
            'status' => 'active',
            'savings_product_id' => $savings_product->id,
            'interest_payment_type' => null,
            'roll_over_option' => 'no-rollover',
            'withholding_tax_rate' => 10,
            'penalty_rate' => $savings_product->penalty_rate ?? FixedDeposit::DEFAULT_RATE,
            'configuration' => json_encode([
                'target_amount' => $request->target_amount,
                'auto_save' => $request->auto_save,
                'auto_save_amount' => $request->save_now_amount,
                'frequency' => $request->frequency,
                'category' => $request->category,
                'auto_save_start_date' => $request->auto_save_start_date,
            ]),
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);

        if ($fd) {

            $principal = $request->save_now_amount;
            $fixedDeposit = FixedDeposit::find($fd->id);

            $today = business_date($fixedDeposit->company_id);
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'TS-OPEN-' . ($fixedDeposit->fd_account_no ?? $fixedDeposit->id) . '-' . (int) (microtime(true) * 1000);
            $narration = "Principal for {$fixedDeposit->narrationLabel('Target Savings')}";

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
                'link_type' => 'target_savings',
                'apply_holds' => false,
                'skip_overdraft' => true,
            ]];

            app(SavingsLedgerService::class)->postBatch($events, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
            ]);
        }

        // Commit transaction
        DB::commit();

        $borrower = Borrower::find($owner_id);
        if ($borrower && $fd) {
            event(new TargetSavingsTopUpSucceeded(
                borrower:     $borrower,
                fixedDeposit: $fd,
                amount:       (float) $request->save_now_amount,
                newBalance:   (float) $fd->amount,
            ));
        }

        return response()->json([
            'success' => true,
            'message' => 'Target savings plan created successfully',
            'data' => $fd
        ], 201);
    }

    /**
     * Calculate summary for a target savings plan
     */
    public function calculateSummary(Request $request)
    {
        $request->validate([
            'target_amount' => 'required|numeric|min:1',
            'duration' => 'required|integer|min:1',
            'frequency' => 'nullable|in:daily,weekly,monthly',
        ]);


        $target_amount = $request->target_amount;
        $amount_to_save = $request->amount_to_save;
        $duration = $request->duration;
        $frequency = $request->frequency;

        //this 4 dynamics are needed to calculate the summary, they work together, if I want to save 100,000 in 6 months, I must save 16,667 monthly or 3,846 weekly or 1,232 daily, if I indicate I want to save 20,000 monthly for 6 months, I will reach 120,000 target amount, so fix the summary to show target amount, duration, frequency, installment amount

        //get the interest rate from the target savings product
        $savings_product = SavingsProduct::where('account_type', 'target_savings')->orderBy('id', 'desc')->first();
        if (!$savings_product) {
            return $this->error('Target Savings product not found!');
        }

        // Calculate interest amount
        switch ($frequency) {
            case 'daily':
                $interest_rate = $savings_product->interest_rate_per_annum;
                $interest_amount = round(($target_amount * ($interest_rate / 100)) * ($duration / 12), 2);
                $maturity_amount = $target_amount + $interest_amount;
                $amount_to_save = round($target_amount / ($duration * 30), 2);
                break;
            case 'weekly':
                $interest_rate = $savings_product->interest_rate_per_annum;
                $interest_amount = round(($target_amount * ($interest_rate / 100)) * ($duration / 12), 2);
                $maturity_amount = $target_amount + $interest_amount;
                $amount_to_save = round($target_amount / ($duration * 4), 2);
                break;
            case 'monthly':
            default:
                $interest_rate = $savings_product->interest_rate_per_annum;
                $interest_amount = round(($target_amount * ($interest_rate / 100)) * ($duration / 12), 2);
                $maturity_amount = $target_amount + $interest_amount;
                $amount_to_save = round($target_amount / $duration, 2);
                break;
        }

        //return this summary page contains target amount, interest rate,  duration, frequency, interest amount, maturity amount, estimate payout amount, auto save yes or no,

        return $this->success([
            'target_amount' => $target_amount,
            'duration_months' => $duration,
            'frequency' => $frequency,
            'interest' => $interest_amount,
            'maturity_amount' => $maturity_amount,
            'interest_rate' => $interest_rate,
            'auto_save' => $request->auto_save ?? false,
            'amount_to_save' => $amount_to_save,
        ], 'Target savings summary calculated successfully');
    }

    /**
     * Get list of target savings for logged-in user
     */
    // public function getList()
    // {
    //     $borrower = auth()->guard('borrower')->user();

    //     if (!$borrower) {
    //         return $this->error('Customer not found!');
    //     }

    //     // Get all target savings for this borrower
    //     $savings = FixedDeposit::where('owner', 'customer')
    //         ->where('owner_id', $borrower->id)
    //         ->where('account_type', 'target_savings')
    //         ->get();

    //     if ($savings->isEmpty()) {
    //         return $this->error('No target savings found for this customer!');
    //     }

    //     $data = $savings->map(function ($saving) {
    //         // Amount saved so far (you may be tracking via transactions, but here we assume 'amount' field updates)
    //         $savedSoFar = $saving->amount ?? 0;
    //         dd($saving->configuration['target_amount']);
    //         // Target amount is in deposit_description or amount field
    //         $targetAmount = $saving->configuration['target_amount'] ?? $saving->amount;
    //         // dd($targetAmount);
    //         // Percentage completion
    //         $percentageCompletion = $targetAmount > 0
    //             ? round(($savedSoFar / $targetAmount) * 100, 2)
    //             : 0;

    //         // Days to maturity
    //         $daysToMaturity = null;
    //         if (!empty($saving->maturity_date)) {
    //             $daysToMaturity = now()->diffInDays(\Carbon\Carbon::parse($saving->maturity_date), false);
    //         }

    //         return [
    //             'id' => $saving->id,
    //             'deposit_description' => $saving->deposit_description,
    //             'target_amount' => $targetAmount,
    //             'saved_so_far' => $savedSoFar,
    //             'percentage_completion' => $percentageCompletion,
    //             'days_to_maturity' => $daysToMaturity,
    //             'status' => $saving->status,
    //             'start_date' => $saving->start_date,
    //             'maturity_date' => $saving->maturity_date,
    //         ];
    //     });

    //     return $this->success($data, 'Target savings retrieved successfully');
    // }

    public function getList($id = null)
    {
        $borrower = auth()->guard('borrower')->user();

        if (!$borrower) {
            DB::rollBack();
            return $this->error('Customer not found!');
        }

        $query = FixedDeposit::where('owner', 'customer')
            ->where('owner_id', $borrower->id)
            ->where('account_type', 'target_savings')
            ->with(['interestAccrualDetails' => fn($q) => $q->orderBy('accrual_date')]);

        // If ID is provided, fetch single record
        if ($id) {
            $saving = $query->where('id', base64_decode($id))->first();

            if (!$saving) {
                DB::rollBack();
                return $this->error('Target savings not found for this customer!');
            }

            $data = $this->transformSaving($saving);

            return $this->success($data, 'Target savings details retrieved successfully');
        }

        // Otherwise, fetch all target savings
        $savings = $query->get();

        if ($savings->isEmpty()) {
            DB::rollBack();
            return $this->error('No target savings found for this customer!');
        }

        $data = $savings->map(fn($saving) => $this->transformSaving($saving));

        // Compute totals
        $totalAmount = $savings->sum('amount');
        $totalInterest = $savings->sum('total_interest_accrued');

        $transactions = SavingsTransaction::where('borrower_id', $borrower->id)->where('transaction_description', 'LIKE', '%Target Savings%')->paginate(20);

        $response = [
            'savings' => $data,
            'transactions' => $transactions,
            'totals' => [
                'total_amount' => round($totalAmount, 2),
                'total_interest_accrued' => round($totalInterest, 2),
            ],
        ];

        return $this->success($response, 'Target savings list retrieved successfully');
    }

    /**
     * Transform a FixedDeposit (Target Savings) into response format
     */
    private function transformSaving($saving)
    {
        $startDate = \Carbon\Carbon::parse($saving->start_date);
        $maturityDate = \Carbon\Carbon::parse($saving->maturity_date);
        $today = now();

        // Frequency from configuration
        $config = is_array($saving->configuration) ? $saving->configuration : json_decode($saving->configuration, true);
        $frequency = $config['frequency'] ?? 'monthly'; // default monthly

        // Total days in plan
        $totalDays = (int) $startDate->diffInDays($maturityDate, false);

        // Days elapsed so far
        $elapsedDays = (int) $startDate->diffInDays($today, false);

        // Days left to maturity
        $daysToMaturity = (int) $today->diffInDays($maturityDate, false);

        // Percentage completion (based on elapsed days)
        $percentageCompletion = ($totalDays > 0)
            ? round(($elapsedDays / $totalDays) * 100, 2)
            : 0;


        // --------------- NEW FEATURE: RECURRING SCHEDULE ---------------- //
        // Money going into this plan is a debit on the funding wallet, posted with a batch
        // ref the journal links back to this plan — same lookup as rexmobileapp's
        // TargetSavingsController. Summing every savings_transactions row for the borrower
        // picked up all their wallet activity (transfers, bills, other plans). Only
        // successful rows count: pending, failed, reversed or abandoned money never moved.
        $batchRefs = \App\Models\Journal::where('link_type', 'target_savings')
            ->where('link_id', $saving->id)
            ->where('company_id', $saving->company_id)
            ->pluck('batch_ref')
            ->unique();

        $deposits = $batchRefs->isEmpty()
            ? collect()
            : DB::table('savings_transactions')
                ->where('company_id', $saving->company_id)
                ->whereIn('reference', $batchRefs)
                ->where('debit', '>', 0)
                ->where('status_id', 'successful')
                ->get(['debit', 'transaction_date']);

        $schedule = [];
        $cursor = $startDate->copy();

        while ($cursor <= $maturityDate) {

            // Check if user saved during this cycle
            $start = $cursor->copy();
            $end = $cursor->copy();

            if ($frequency === 'daily') {
                $next = $cursor->copy()->addDay();
            } elseif ($frequency === 'weekly') {
                $next = $cursor->copy()->addWeek();
            } elseif ($frequency === 'yearly') {
                $next = $cursor->copy()->addYear();
            } else {
                // Monthly default
                $next = $cursor->copy()->addMonth();
            }

            $end = $next->copy()->subSecond();

            $saved = (float) $deposits
                ->filter(fn ($tx) => \Carbon\Carbon::parse($tx->transaction_date)->between($start, $end))
                ->sum('debit');

            $schedule[] = [
                'date' => $cursor->toDateString(),
                'label' => $cursor->format('d M'),
                'amount_saved_in_period' => $saved,
                'status' => $cursor->isFuture() ? 'future' : ($saved > 0 ? 'done' : 'pending'),
            ];

            $cursor = $next->copy();
        }



        return [
            'id' => base64_encode($saving->id),
            'deposit_description' => $saving->deposit_description,
            'auto_save' => $config['auto_save'] ?? false,
            'auto_save_amount' => (float) ($config['auto_save_amount'] ?? 0),
            'auto_save_start_date' => $config['auto_save_start_date'] ?? null,
            'target_amount' => (float) ($config['target_amount'] ?? $saving->amount),
            'amount_saved' => $saving->amount,
            'percentage_completion' => max(min($percentageCompletion, 100), 0), // clamp 0–100
            'days_to_maturity' => $daysToMaturity,
            'status' => $saving->status,
            'start_date' => $saving->start_date,
            'maturity_date' => $saving->maturity_date,
            'frequency' => $frequency,
            'recurring_schedule' => $schedule,
            'total_accrued_interest' => (float) ($saving->total_interest_accrued ?? 0),
            'interest_rate' => (float) ($saving->interest_rate ?? 0),
            'duration_days' => $saving->duration_days,
            'accruals_schedule' => $saving->interestAccrualDetails->map(fn($a) => [
                'accrual_date'           => $a->accrual_date,
                'daily_accrued_interest' => (float) $a->daily_accrued_interest,
                'total_accrued_interest' => (float) $a->total_accrued_interest,
                'interest_rate_per_annum'=> (float) $a->interest_rate_per_annum,
            ])->values(),
        ];
    }

    private function resolveTargetSavingsGlMapping(int $productId): ?AccountGlMapping
    {
        return AccountGlMapping::where('product_type', 'target_savings')
            ->where('product_id', $productId)
            ->first()
            ?? AccountGlMapping::where('product_type', 'fixed_deposit')
            ->where('product_id', $productId)
            ->first()
            ?? AccountGlMapping::where('product_id', $productId)->first();
    }

    private function resolveSavingsGlMapping(int $productId): ?AccountGlMapping
    {
        return AccountGlMapping::where('product_type', 'savings')
            ->where('product_id', $productId)
            ->first()
            ?? AccountGlMapping::where('product_id', $productId)->first();
    }

    /**
     * The product a plan's GL postings belong to: the one it was booked under. This used
     * to be the company's newest target-savings product, so adding a product moved every
     * existing plan onto that product's GL mapping. Its penalty and fees GLs were then
     * used for all plans, and a product with none silently priced every termination at
     * no penalty. The newest product is only a fallback for plans whose own product is
     * unrecorded or has no GL mapping left (e.g. the product was deleted).
     */
    private function planProductId(FixedDeposit $fd): int
    {
        if ($fd->savings_product_id && $this->resolveTargetSavingsGlMapping((int) $fd->savings_product_id)) {
            return (int) $fd->savings_product_id;
        }

        $fallback = (int) SavingsProduct::where('account_type', 'target_savings')->orderBy('id', 'desc')->value('id');
        Log::warning('Target Savings plan has no usable product GL mapping; using the newest target savings product.', [
            'fixed_deposit_id' => $fd->id,
            'savings_product_id' => $fd->savings_product_id,
            'fallback_product_id' => $fallback,
        ]);

        return $fallback;
    }

    /**
     * Where an early-termination penalty is credited. Without a penalty or fees income GL
     * on the mapping it goes back against interest expense, as the Fixed Deposit approval
     * does: the customer is charged the same and the GL still balances; only the income
     * line is missing. The alternative, charging no penalty, overpays the customer.
     */
    private function penaltyGlFor(AccountGlMapping $mapping, FixedDeposit $fd)
    {
        if (! empty($mapping->penalty_income_gl)) {
            return $mapping->penalty_income_gl;
        }

        Log::warning('Target Savings penalty credited back to interest GL: no penalty/fees income GL on the product mapping.', [
            'fixed_deposit_id' => $fd->id,
            'gl_mapping_id' => $mapping->id,
        ]);

        return $mapping->interest_expense_gl ?: $mapping->interest_payable_gl;
    }

    private function getAccruedInterest(FixedDeposit $fd): float
    {
        $latestAccrual = InterestAccrual::where('link_type', 'FixedDeposit')
            ->where('link_id', $fd->id)
            ->orderByDesc('last_accrual_date')
            ->first();

        if ($latestAccrual && $latestAccrual->daily_accrued_interest !== null) {
            return (float) $latestAccrual->daily_accrued_interest;
        }

        return (float) ($fd->total_interest_accrued ?? 0);
    }

    /**
     * Toggle auto-save on or off for a target savings plan.
     * When enabling, new auto-save settings (amount, frequency, start_date) must be provided.
     * Preserves all other configuration fields (target_amount, category, etc.).
     */
    public function toggleAutoSave(Request $request, string $id): \Illuminate\Http\JsonResponse
    {
        $borrower = auth()->guard('borrower')->user();

        $request->validate([
            'auto_save'            => 'required|boolean',
            'auto_save_amount'     => 'required_if:auto_save,true|nullable|numeric|min:1',
            'frequency'            => 'required_if:auto_save,true|nullable|in:daily,weekly,monthly',
            'auto_save_start_date' => 'required_if:auto_save,true|nullable|date',
        ]);

        $fd = FixedDeposit::withoutGlobalScopes()
            ->whereNull('deleted_at') // withoutGlobalScopes() drops the soft-delete scope too
            ->where('id', base64_decode($id))
            ->where('owner_id', $borrower->id)
            ->where('account_type', 'target_savings')
            ->first();

        if (! $fd) {
            return $this->error('Target savings plan not found.', 404);
        }

        if ($fd->status !== 'active') {
            return $this->error('Auto-save can only be changed on an active plan.', 422);
        }

        $config = is_array($fd->configuration) ? $fd->configuration : (json_decode($fd->configuration, true) ?? []);

        if ($request->boolean('auto_save')) {
            $config['auto_save']            = true;
            $config['auto_save_amount']     = (float) $request->auto_save_amount;
            $config['frequency']            = $request->frequency;
            $config['auto_save_start_date'] = $request->auto_save_start_date;
        } else {
            $config['auto_save'] = false;
        }

        $fd->configuration = $config;
        $fd->save();

        return $this->success([
            'auto_save'            => $config['auto_save'],
            'auto_save_amount'     => $config['auto_save_amount'] ?? null,
            'frequency'            => $config['frequency'] ?? null,
            'auto_save_start_date' => $config['auto_save_start_date'] ?? null,
        ], $config['auto_save'] ? 'Auto-save enabled successfully.' : 'Auto-save disabled successfully.');
    }

    //build the auto save function
    public function autoSave()
    {
        //get all active target savings with auto save enabled
        $target_savings = FixedDeposit::where('account_type', 'target_savings')
            ->where('status', 'active')
            ->whereNotNull('configuration')
            ->get();

        foreach ($target_savings as $savings) {
            $config = is_array($savings->configuration) ? $savings->configuration : json_decode($savings->configuration, true);
            if ($config && isset($config['auto_save']) && $config['auto_save'] && isset($config['frequency']) && isset($config['auto_save_amount']) && isset($config['auto_save_start_date'])) {
                $frequency = $config['frequency'];
                $auto_save_amount = $config['auto_save_amount'];
                $start_date = Carbon::parse($config['auto_save_start_date']);
                $now = Carbon::now();

                //check if today is the day to auto save based on frequency and start date
                $should_auto_save = false;
                switch ($frequency) {
                    case 'daily':
                        if ($now->gte($start_date)) {
                            $should_auto_save = true;
                        }
                        break;
                    case 'weekly':
                        if ($now->gte($start_date) && (int) $now->diffInDays($start_date, true) % 7 == 0) {
                            $should_auto_save = true;
                        }
                        break;
                    case 'monthly':
                        if ($now->gte($start_date) && $now->day == $start_date->day) {
                            $should_auto_save = true;
                        }
                        break;
                }

                if ($should_auto_save) {
                    //perform the auto save
                    $owner_id = $savings->owner_id;
                    try {
                        $savings_account = app(SavingsAccountResolver::class)->resolveForPlan($savings);
                    } catch (NoSavingsAccountException) {
                        continue;
                    } catch (MultipleSavingsAccountsException) {
                        Log::info("AutoSave skipped for borrower #{$owner_id}: multiple savings accounts exist; account_number required.");
                        continue;
                    } catch (SavingsAccountNotFoundException) {
                        continue;
                    }

                    if ($savings_account->available_balance < $auto_save_amount) {
                        //skip if insufficient balance
                        continue;
                    }

                    $productId = $this->planProductId($savings);

                    $FixedDeppositGlMapping = $this->resolveTargetSavingsGlMapping($productId);
                    $SavingGlMapping = $this->resolveSavingsGlMapping($productId);

                    if (!$SavingGlMapping || !$FixedDeppositGlMapping) {
                        //skip if gl mappings not found
                        continue;
                    }

                    //fixed deposit transaction for the auto save amount
                    $fixedDeposit = $savings;

                    if ($fixedDeposit) {
                        $principal = $auto_save_amount;

                        $today = business_date($savings_account->company_id);
                        $nowTs = $today . ' ' . now()->format('H:i:s');
                        $batchRef = 'TS-AUTO-' . ($fixedDeposit->fd_account_no ?? $fixedDeposit->id) . '-' . (int) (microtime(true) * 1000);
                        $narration = "Top Up for {$fixedDeposit->narrationLabel('Target Savings')}";

                        $events = [[
                            'borrower_id' => $savings_account->borrower_id,
                            'savings_id' => $savings_account->id,
                            'direction' => 'debit',
                            'amount' => $principal,
                            'second_leg_coa_id' => $FixedDeppositGlMapping->control_gl,
                            'transaction_date' => $today,
                            'description' => $narration,
                            'narration' => $narration,
                            'reference' => $batchRef,
                            'company_id' => $savings_account->company_id,
                            'branch_id' => $savings_account->branch_id,
                            'link_id' => $fixedDeposit->id,
                            'link_type' => 'target_savings',
                            'apply_holds' => false,
                            'skip_overdraft' => true,
                        ]];

                        app(SavingsLedgerService::class)->postBatch($events, [
                            'batch_ref' => $batchRef,
                            'now' => $nowTs,
                        ]);

                        // Update the fixed deposit amount
                        $fixedDeposit->amount += $principal;
                        $fixedDeposit->save();
                    }
                }
            }
        }
    }


    //get the penalyty amount for early termination
    public function getTerminationPenalty($id)
    {
        $fd = FixedDeposit::find(base64_decode($id));
        if (!$fd) {
            return $this->error('Target savings not found!');
        }
        if ($fd->status != 'active') {
            return $this->error('Only active target savings can be terminated!');
        }
        $penalty_rate = $fd->terminationPenaltyRate() / 100;
        $penalty_amount = $fd->amount * $penalty_rate;
        return $this->success([
            'penalty_rate' => $penalty_rate,
            'penalty_amount' => $penalty_amount,
            'payout_amount' => $fd->amount - $penalty_amount,
        ], 'Termination penalty calculated successfully');
    }

    /**
     * Liquidate (pre-maturity termination) a target savings from web.
     * Returns principal + accrued interest (minus penalty & WHT) to the customer's savings account.
     */
    public function liquidate($id, Request $request)
    {
        try {
            $fd = FixedDeposit::find(base64_decode($id));

            if (!$fd) {
                return redirect()->back()->with('error', 'Target savings not found!');
            }

            if ($fd->status !== 'active') {
                return redirect()->back()->with('error', 'Only active target savings can be liquidated!');
            }

            // Liquidation pays back into the account that funded the plan; the form's
            // account_number only matters for plans booked before that was recorded.
            try {
                $savings = app(SavingsAccountResolver::class)->resolveForPlan(
                    $fd,
                    $request->input('account_number')
                );
            } catch (NoSavingsAccountException) {
                return redirect()->back()->with('error', 'No active savings account found for this customer.');
            } catch (MultipleSavingsAccountsException) {
                return redirect()->back()->with('error', 'Customer has multiple savings accounts. Specify account_number in the form.');
            } catch (SavingsAccountNotFoundException) {
                return redirect()->back()->with('error', 'The specified savings account was not found for this customer.');
            }

            $productId = $this->planProductId($fd);
            $SavingGlMapping = $this->resolveSavingsGlMapping($productId);
            $FixedDepositGlMapping = $this->resolveTargetSavingsGlMapping($productId);

            if (!$SavingGlMapping || !$FixedDepositGlMapping) {
                return redirect()->back()->with('error', 'GL Mapping not found!');
            }

            $interestGl = $FixedDepositGlMapping->interest_payable_gl ?? $FixedDepositGlMapping->interest_expense_gl;
            if (!$interestGl) {
                return redirect()->back()->with('error', 'No Interest GL found for this Target Savings!');
            }

            // === COMPUTE LIQUIDATION VALUES ===
            $principal = $fd->amount;
            $accrued_interest = $this->getAccruedInterest($fd);
            $applyPenalty = $request->boolean('apply_penalty', true);

            $penaltyGl = $this->penaltyGlFor($FixedDepositGlMapping, $fd);

            // Rates come from the plan's own configuration, falling back to the product it
            // was opened under; the raw penalty_rate column was read directly here, which
            // ignored the product and charged nothing on the legacy book that stores 0.
            $penalty_rate = $fd->terminationPenaltyRate() / 100;
            $penalty_amount = $applyPenalty ? round($accrued_interest * $penalty_rate, 2) : 0;
            $interest_after_penalty = max($accrued_interest - $penalty_amount, 0);

            // WHT on net interest
            $wht_rate = $fd->withholdingTaxRate();
            $wht = 0;
            if ($interest_after_penalty > 0 && $wht_rate > 0 && !empty($FixedDepositGlMapping->wht_gl)) {
                $wht = round($interest_after_penalty * ($wht_rate / 100), 2);
            }

            DB::beginTransaction();

            $today = business_date($fd->company_id);
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'TS-LIQ-' . ($fd->fd_account_no ?? $fd->id) . '-' . (int) (microtime(true) * 1000);
            $narrationPrefix = "Liquidation of {$fd->narrationLabel('Target Savings')}";

            $savingsEvents = [];

            // 1. Return principal to savings
            $savingsEvents[] = [
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'credit',
                'amount' => $principal,
                'second_leg_coa_id' => $FixedDepositGlMapping->control_gl,
                'transaction_date' => $today,
                'description' => "{$narrationPrefix} - Principal Return",
                'narration' => "{$narrationPrefix} - Principal Return",
                'reference' => $batchRef,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'link_id' => $fd->id,
                'link_type' => 'target_savings',
                'apply_holds' => false,
            ];

            // 2. Credit full accrued interest to savings, Debit interest GL (clears Interest Payable fully)
            if ($accrued_interest > 0) {
                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => $accrued_interest,
                    'second_leg_coa_id' => $interestGl,
                    'transaction_date' => $today,
                    'description' => "{$narrationPrefix} - Interest Charge",
                    'narration' => "{$narrationPrefix} - Interest Charge",
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $fd->id,
                    'link_type' => 'target_savings',
                    'apply_holds' => false,
                ];

                // 3. WHT debit
                if ($wht > 0) {
                    $savingsEvents[] = [
                        'borrower_id' => $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'direction' => 'debit',
                        'amount' => $wht,
                        'second_leg_coa_id' => $FixedDepositGlMapping->wht_gl,
                        'transaction_date' => $today,
                        'description' => "WHT Charges for {$narrationPrefix}",
                        'narration' => "WHT Charges for {$narrationPrefix}",
                        'reference' => $batchRef,
                        'company_id' => $savings->company_id,
                        'branch_id' => $savings->branch_id,
                        'link_id' => $fd->id,
                        'link_type' => 'target_savings',
                        'apply_holds' => false,
                    ];
                }
            }

            // 4. Penalty debit
            if ($penalty_amount > 0) {
                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'debit',
                    'amount' => $penalty_amount,
                    'second_leg_coa_id' => $penaltyGl,
                    'transaction_date' => $today,
                    'description' => "{$narrationPrefix} - Pre-liquidation Penalty",
                    'narration' => "{$narrationPrefix} - Pre-liquidation Penalty",
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $fd->id,
                    'link_type' => 'target_savings',
                    'apply_holds' => false,
                ];
            }

            app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
            ]);

            // 5. Mark as liquidated
            $fd->status = 'terminated';
            $fd->terminated_at = now();
            $fd->save();

            DB::commit();

            return redirect()->route('target-savings.show', base64_encode($fd->id))
                ->with('success', "Target Savings liquidated successfully. Principal: ₦" . number_format($principal, 2)
                    . ", Interest: ₦" . number_format($accrued_interest, 2)
                    . ($penalty_amount > 0 ? ", Penalty: ₦" . number_format($penalty_amount, 2) : '')
                    . ($wht > 0 ? ", WHT: ₦" . number_format($wht, 2) : ''));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Target Savings Liquidation Error: " . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred while liquidating target savings: ' . $e->getMessage());
        }
    }

    //write the terminate target savings function
    public function terminate($id)
    {
        try {
            $fd = FixedDeposit::find(base64_decode($id));

            if (!$fd) {
                return $this->error('Target savings not found!');
            }

            if ($fd->status != 'active') {
                return $this->error('Only active target savings can be terminated!');
            }

            // Settles back to the account that funded the plan. This used to take the
            // borrower's first savings row, which for a customer holding more than one
            // account credited whichever happened to sort first.
            try {
                $savings = app(SavingsAccountResolver::class)->resolveForPlan($fd);
            } catch (NoSavingsAccountException) {
                return $this->error('No active savings account found for this customer.', 404);
            } catch (MultipleSavingsAccountsException) {
                return $this->error('Customer has multiple savings accounts and this plan has no recorded funding account. Contact support.', 422);
            } catch (SavingsAccountNotFoundException) {
                return $this->error('The specified savings account was not found for this customer.', 404);
            }


            $productId = $this->planProductId($fd);
            // GL Mappings
            $SavingGlMapping = $this->resolveSavingsGlMapping($productId);
            $FixedDepositGlMapping = $this->resolveTargetSavingsGlMapping($productId);

            if (!$SavingGlMapping || !$FixedDepositGlMapping) {
                return $this->error('GL Mapping not found!');
            }

            $interestGl = $FixedDepositGlMapping->interest_payable_gl ?? $FixedDepositGlMapping->interest_expense_gl;
            if (!$interestGl) {
                return $this->error('No Interest GL found for this Target Savings!');
            }

            // === COMPUTE TERMINATION VALUES ===
            $principal = $fd->amount;
            $accrued_interest = $this->getAccruedInterest($fd);
            $penaltyGl = $this->penaltyGlFor($FixedDepositGlMapping, $fd);

            $penalty_rate = $fd->terminationPenaltyRate() / 100;
            $penalty_amount = round($accrued_interest * $penalty_rate, 2);
            $interest_after_penalty = max($accrued_interest - $penalty_amount, 0);

            // WHT on net interest, on the same terms as liquidate(): interest is taxable
            // however the plan ends, the penalty comes off before tax, and nothing is
            // withheld without a WHT GL to post it to.
            $wht_rate = $fd->withholdingTaxRate();
            $wht = 0;
            if ($interest_after_penalty > 0 && $wht_rate > 0 && !empty($FixedDepositGlMapping->wht_gl)) {
                $wht = round($interest_after_penalty * ($wht_rate / 100), 2);
            }

            DB::beginTransaction();

            $today = business_date($fd->company_id);
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'TS-TERM-' . ($fd->fd_account_no ?? $fd->id) . '-' . (int) (microtime(true) * 1000);
            $narrationPrefix = "Termination of {$fd->narrationLabel('Target Savings')}";

            $savingsEvents = [[
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'credit',
                'amount' => $principal,
                'second_leg_coa_id' => $FixedDepositGlMapping->control_gl,
                'transaction_date' => $today,
                'description' => "{$narrationPrefix} - Principal Payout",
                'narration' => "{$narrationPrefix} - Principal Payout",
                'reference' => $batchRef,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'link_id' => $fd->id,
                'link_type' => 'target_savings',
                'apply_holds' => false,
            ]];

            // Credit interest to savings, clearing the interest payable it accrued into.
            // This leg read 'debit', which took the interest back out of the customer's
            // savings on top of returning the principal. The amount is the gross accrued
            // interest, not interest_after_penalty: the penalty comes off in its own debit
            // leg below, so netting it here too would charge it twice. Both corrections
            // match liquidate() and OperationsReviewController::postTargetSavingsPayout().
            if ($accrued_interest > 0) {
                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => $accrued_interest,
                    'second_leg_coa_id' => $interestGl,
                    'transaction_date' => $today,
                    'description' => "{$narrationPrefix} - Interest Charge",
                    'narration' => "{$narrationPrefix} - Interest Charge",
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $fd->id,
                    'link_type' => 'target_savings',
                    'apply_holds' => false,
                ];

                if ($wht > 0) {
                    $savingsEvents[] = [
                        'borrower_id' => $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'direction' => 'debit',
                        'amount' => $wht,
                        'second_leg_coa_id' => $FixedDepositGlMapping->wht_gl,
                        'transaction_date' => $today,
                        'description' => "WHT Charges for {$narrationPrefix}",
                        'narration' => "WHT Charges for {$narrationPrefix}",
                        'reference' => $batchRef,
                        'company_id' => $savings->company_id,
                        'branch_id' => $savings->branch_id,
                        'link_id' => $fd->id,
                        'link_type' => 'target_savings',
                        'apply_holds' => false,
                    ];
                }
            }

            if ($penalty_amount > 0) {
                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'debit',
                    'amount' => $penalty_amount,
                    'second_leg_coa_id' => $penaltyGl,
                    'transaction_date' => $today,
                    'description' => "{$narrationPrefix} - Interest Penalty",
                    'narration' => "{$narrationPrefix} - Interest Penalty",
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $fd->id,
                    'link_type' => 'target_savings',
                    'apply_holds' => false,
                ];
            }

            app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
            ]);

            // Update FD record
            $fd->status = 'terminated';
            // $fd->penalty_amount = $penalty_amount;
            $fd->terminated_at = now();
            $fd->save();

            DB::commit();

            return $this->success('Target savings terminated successfully! Penalty applied on accrued interest.', [
                'principal' => $principal,
                'accrued_interest' => $accrued_interest,
                'penalty' => $penalty_amount,
                'interest_after_penalty' => $interest_after_penalty,
                'withholding_tax' => $wht,
                'net_payout' => round($principal + $interest_after_penalty - $wht, 2),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("FD Termination Error: " . $e->getMessage());
            return $this->error('An error occurred while terminating target savings: ' . $e->getMessage());
        }
    }


    public function mature_withdrawal($id)
    {
        try {
            $fd = FixedDeposit::find(base64_decode($id));

            if (!$fd) {
                return $this->error('Target savings not found!');
            }

            if ($fd->status != 'active') {
                return $this->error('Only active target savings can be withdrawn!');
            }

            $today = now()->startOfDay();
            $maturity_date = \Carbon\Carbon::parse($fd->maturity_date)->startOfDay();

            if ($today->lt($maturity_date)) {
                return $this->error('Target savings has not yet matured!');
            }

            // Same rule as termination: the funding account is the payout account.
            try {
                $savings = app(SavingsAccountResolver::class)->resolveForPlan($fd);
            } catch (NoSavingsAccountException) {
                return $this->error('No active savings account found for this customer.', 404);
            } catch (MultipleSavingsAccountsException) {
                return $this->error('Customer has multiple savings accounts and this plan has no recorded funding account. Contact support.', 422);
            } catch (SavingsAccountNotFoundException) {
                return $this->error('The specified savings account was not found for this customer.', 404);
            }


            $productId = $this->planProductId($fd);
            // === GL MAPPINGS ===
            $SavingGlMapping = $this->resolveSavingsGlMapping($productId);
            $FixedDepositGlMapping = $this->resolveTargetSavingsGlMapping($productId);

            if (!$SavingGlMapping || !$FixedDepositGlMapping) {
                return $this->error('GL Mapping not found!');
            }

            $interestGl = $FixedDepositGlMapping->interest_payable_gl ?? $FixedDepositGlMapping->interest_expense_gl;
            if (!$interestGl) {
                return $this->error('No Interest GL found for this Target Savings!');
            }

            // === COMPUTE PAYOUT ===
            $principal = $fd->amount;
            $interest = $this->getAccruedInterest($fd);
            $wht_rate = $fd->withholdingTaxRate();
            $wht = 0;
            if ($interest > 0 && $wht_rate > 0 && !empty($FixedDepositGlMapping->wht_gl)) {
                $wht = round($interest * ($wht_rate / 100), 2);
            }

            DB::beginTransaction();

            $today = business_date($fd->company_id);
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'TS-MAT-' . ($fd->fd_account_no ?? $fd->id) . '-' . (int) (microtime(true) * 1000);
            $narrationPrefix = "Maturity Payout for {$fd->narrationLabel('Target Savings')}";

            $savingsEvents = [[
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'credit',
                'amount' => $principal,
                'second_leg_coa_id' => $FixedDepositGlMapping->control_gl,
                'transaction_date' => $today,
                'description' => "{$narrationPrefix} - Principal",
                'narration' => "{$narrationPrefix} - Principal",
                'reference' => $batchRef,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'link_id' => $fd->id,
                'link_type' => 'target_savings',
                'apply_holds' => false,
            ]];

            // Debit interest from savings, Credit interest GL
            if ($interest > 0) {
                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'debit',
                    'amount' => $interest,
                    'second_leg_coa_id' => $interestGl,
                    'transaction_date' => $today,
                    'description' => "{$narrationPrefix} - Interest Charge",
                    'narration' => "{$narrationPrefix} - Interest Charge",
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $fd->id,
                    'link_type' => 'target_savings',
                    'apply_holds' => false,
                ];

                if ($wht > 0) {
                    $savingsEvents[] = [
                        'borrower_id' => $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'direction' => 'debit',
                        'amount' => $wht,
                        'second_leg_coa_id' => $FixedDepositGlMapping->wht_gl,
                        'transaction_date' => $today,
                        'description' => "WHT Charges for {$narrationPrefix}",
                        'narration' => "WHT Charges for {$narrationPrefix}",
                        'reference' => $batchRef,
                        'company_id' => $savings->company_id,
                        'branch_id' => $savings->branch_id,
                        'link_id' => $fd->id,
                        'link_type' => 'target_savings',
                        'apply_holds' => false,
                    ];
                }
            }

            app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
            ]);

            // === UPDATE FIXED DEPOSIT STATUS ===
            $fd->status = 'paid';
            $fd->paid_at = now();
            $fd->save();

            DB::commit();

            $total_payout = $principal + $interest - $wht;

            return $this->success('Target savings maturity payout completed successfully!', [
                'principal' => $principal,
                'interest' => $interest,
                'withholding_tax' => $wht,
                'total_payout' => $total_payout,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("FD Maturity Withdrawal Error: " . $e->getMessage());
            return $this->error('An error occurred while processing maturity payout: ' . $e->getMessage());
        }
    }
}
