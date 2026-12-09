<?php

namespace App\Http\Controllers;

use App\Services\ProductRateResolver;
use App\Exceptions\MultipleSavingsAccountsException;
use App\Exceptions\NoSavingsAccountException;
use App\Exceptions\SavingsAccountNotFoundException;
use App\Models\AccountGlMapping;
use App\Models\FixedDeposit;
use App\Models\Savings;
use App\Services\SavingsAccountResolver;
use App\Services\SavingsLedgerService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvestmentController extends Controller
{
    use ApiResponse;

    //write teh function to get investment categories
    public function getCategories() {
        $categories = [
            'Stocks',
            'Bonds',
            'Mutual Funds',
            'Real Estate',
            'ETFs',
            'Cryptocurrency',
            'Commodities',
            'Savings Accounts',
            'Certificates of Deposit (CDs)',
            'Retirement Accounts (e.g., IRA, 401(k))',
            'Annuities',
            'Precious Metals (e.g., Gold, Silver)',
            'Venture Capital',
            'Hedge Funds',
        ];
        return $this->success($categories);
    }


    public function create_investment(Request $request)
    {
        $request->validate([
            'investment_name' => 'required|string|max:100',
            'amount' => 'required|numeric|min:10000|max:100000000',
            'duration_months' => 'required|integer|min:1|max:24',
            'category' => 'nullable|string',
        ]);

        $user = auth()->user();
        $amount = $request->amount;
        $duration_days = $request->duration_months*30;

        // Rate from the product's tiers, else the code fallback — see ProductRateResolver.
        $customer = auth()->guard('borrower')->user() ?? $user;
        $savingsProduct = $customer ? ProductRateResolver::latestProduct((int) $customer->company_id, 'fixed_deposit') : null;
        if (!$savingsProduct) {
            return $this->error('Fixed Deposit product not found.', 404);
        }

        $ratePercent = ProductRateResolver::fixedDepositRate($savingsProduct, $duration_days);
        if (!$ratePercent) {
            return $this->error("No valid rate found for {$duration_days} days.", 422);
        }
        $rate = $ratePercent / 100;
        $withholdingTaxRate = ProductRateResolver::withholdingTaxRate($savingsProduct);

        $annualRate = $rate;
        $dailyRate = $annualRate / 365;
        $interest = $amount * $dailyRate * $duration_days;
        $withholdingTax = $interest * ($withholdingTaxRate / 100);
        $netInterest = $interest - $withholdingTax;
        $maturityAmount = $amount + $netInterest;

        DB::beginTransaction();
        try {

            //get borrower from logged in auth guard borrower
            $owner = auth()->guard('borrower')->user();

            $savingsAccount = \App\Models\Savings::where('borrower_id', $owner->id)
                ->where('status', 'Active')
                ->first();

            if (!$savingsAccount) {
                DB::rollBack();
                return $this->error('Active savings account not found for borrower.', 404);
            }
            if ($savingsAccount->available_balance < $amount) {
                DB::rollBack();
                return $this->error('Insufficient balance in savings account.', 422);
            }

            //find the account mapping for fixed deposit investment
            $investmentGL = AccountGlMapping::where('company_id', $owner->company_id)
                ->where('product_type', 'fixed_deposit')
                ->first();
            if (!$investmentGL) {
                DB::rollBack();
                return $this->error('Account mapping for fixed deposit investment not found.', 500);
            }

            // Create the investment (fixed deposit)
            $investment = FixedDeposit::create([
                'deposit_description' => $request->investment_name,
                'savings_product_id' => $savingsProduct->id,
                'account_type' => 'fixed_deposit',
                'configuration' => $savingsProduct->configuration,
                'user_id' => $user->id,
                'owner' => 'customer',
                'owner_id' => $owner->id,
                // The account the principal is debited from, recorded on the deposit so
                // withdrawal, termination and the operations approval that releases the
                // money all settle back to it without asking for an account again.
                'savings_id' => $savingsAccount->id,
                'savings_account_number' => $savingsAccount->account_number,
                'amount' => $amount,
                'interest_rate' => $annualRate * 100, // percentage
                'duration_days' => round($duration_days * 30),
                'rate' => $rate * 100, // percentage
                'interest' => $netInterest,
                'maturity_amount' => $maturityAmount,
                'start_date' => now(),
                'maturity_date' => now()->addDays($duration_days),
                'status' => 'active',
                'company_id' => $owner->company_id,
                'branch_id' => $owner->branch_id,
            ]);

            $today = business_date($owner->company_id);
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'FD-INV-' . ($investment->id) . '-' . (int)(microtime(true) * 1000);
            $narration = 'Investment in fixed deposit - ' . $request->investment_name . ' by ' . $owner->first_name . ' ' . $owner->last_name;

            app(SavingsLedgerService::class)->postBatch([[
                'savings_id' => $savingsAccount->id,
                'borrower_id' => $owner->id,
                'direction' => 'debit',
                'amount' => $amount,
                'second_leg_coa_id' => $investmentGL->control_gl,
                'transaction_date' => $today,
                'description' => 'Debit for investment: ' . $request->investment_name,
                'narration' => $narration,
                'reference' => $batchRef,
                'company_id' => $owner->company_id,
                'branch_id' => $owner->branch_id,
                'link_id' => $investment->id,
                'link_type' => 'FixedDeposit',
                'apply_holds' => false,
                'skip_overdraft' => true,
            ]], [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
                'skip_transaction' => false,
            ]);

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Failed to create investment: ' . $e->getMessage(), 500);
        }

        return $this->success($investment, 'Investment booked successfully');
    }


    //function to calculate investment summary
    public function calculateSummary(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:100000|max:100000000',
            'duration_months' => 'required|integer|min:1|max:24',
        ]);

        $amount = $request->amount;
        $duration = $request->duration_months * 30;

        // Same product and rate as create_investment() — see ProductRateResolver.
        $customer = auth()->guard('borrower')->user() ?? auth()->user();
        $savingsProduct = $customer ? ProductRateResolver::latestProduct((int) $customer->company_id, 'fixed_deposit') : null;
        if (!$savingsProduct) {
            return $this->error('Fixed Deposit product not found.', 404);
        }

        $ratePercent = ProductRateResolver::fixedDepositRate($savingsProduct, $duration);
        if (!$ratePercent) {
            return $this->error("No valid rate found for {$duration} days.", 422);
        }
        $rate = $ratePercent / 100;
        $withholdingTaxRate = ProductRateResolver::withholdingTaxRate($savingsProduct);

        // Calculate using selected rate
        $dailyRate = $rate / 365;
        $grossInterest = $amount * $dailyRate * $duration;
        $withholdingTax = $grossInterest * ($withholdingTaxRate / 100);
        $netInterest = $grossInterest - $withholdingTax;
        $maturityAmount = $amount + $netInterest;

        return $this->success([
            'investment_amount' => $amount,
            'duration_months' => $request->duration_months,
            'interest_rate' => $ratePercent . '%',
            'gross_interest' => round($grossInterest, 2),
            'withholding_tax' => round($withholdingTax, 2),
            'net_interest' => round($netInterest, 2),
            'payout_amount' => round($maturityAmount, 2),
            'maturity_date' => now()->addDays($duration)->toDateString(),
        ], 'Investment summary calculated successfully');
    }

    //function to get list of investments for logged in user
    public function getList()
    {
        $owner_id = auth()->guard('borrower')->user()->id;

        $investments = FixedDeposit::where('owner', 'customer')
            ->where('owner_id', $owner_id)
            ->where('account_type', 'fixed_deposit')
            ->with(['interestAccrualDetails' => fn($q) => $q->orderBy('accrual_date')])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $investments->getCollection()->transform(function ($item) {
            $data = $item->toArray();
            $data['id'] = base64_encode((string) $item->id);
            $data['total_accrued_interest'] = (float) ($item->total_interest_accrued ?? 0);
            $data['accruals_schedule'] = $item->interestAccrualDetails->map(fn($a) => [
                'accrual_date'            => $a->accrual_date,
                'daily_accrued_interest'  => (float) $a->daily_accrued_interest,
                'total_accrued_interest'  => (float) $a->total_accrued_interest,
                'interest_rate_per_annum' => (float) $a->interest_rate_per_annum,
            ])->values();
            unset($data['interest_accrual_details']);
            return $data;
        });

        return $this->success($investments, 'Investment list retrieved successfully');
    }


    //function to get a signle investment details
    public function getDetails($id)
    {
        $owner_id = auth()->guard('borrower')->user()->id;
        //get investment with accruals so far
        $investment = FixedDeposit::where('owner', 'customer')
            ->where('owner_id', $owner_id)
            ->where('id', base64_decode($id))
            ->with('interestAccruals')
            ->first();

        if (!$investment) {
            return $this->error('Investment not found', 404);
        }

        return $this->success($investment, 'Investment details retrieved successfully');
    }


    public function getTerminationPenalty($id)
    {
        $fd = FixedDeposit::find(base64_decode($id));
        if (!$fd) {
            return $this->error('Target savings not found!');
        }
        if ($fd->status != 'active') {
            return $this->error('Only active target savings can be terminated!');
        }
        // Configured on the deposit, falling back to its product; this was a hardcoded
        // 0.10 that ignored the product's penalty_rate entirely.
        $penalty_rate = $fd->terminationPenaltyRate() / 100;
        $penalty_amount = $fd->amount * $penalty_rate;
        return $this->success([
            'penalty_rate' => $penalty_rate,
            'penalty_amount' => $penalty_amount,
            'payout_amount' => $fd->amount - $penalty_amount,
        ], 'Termination penalty calculated successfully');
    }

    public function terminate($id)
    {
        try {
            $fd = FixedDeposit::find(base64_decode($id));

            if (!$fd) {
                return $this->error('Fixed Deposit not found!');
            }

            if ($fd->status != 'active') {
                return $this->error('Only active fixed deposit can be terminated!');
            }

            // Settles back to the account that funded the deposit. This block used to read
            // $request->input('account_number') in a method that takes no Request at all,
            // so every termination died in the catch below.
            try {
                $savings = app(SavingsAccountResolver::class)->resolveForPlan($fd);
            } catch (NoSavingsAccountException) {
                return $this->error('No active savings account found for this customer.', 404);
            } catch (MultipleSavingsAccountsException) {
                return $this->error('Customer has multiple savings accounts. Provide account_number to specify which to credit.', 422);
            } catch (SavingsAccountNotFoundException) {
                return $this->error('The specified savings account was not found for this customer.', 404);
            }

            // GL Mappings
            $FixedDepositGlMapping = AccountGlMapping::where('product_id', $fd->savings_product_id)->first();

            if (!$FixedDepositGlMapping) {
                return $this->error('GL Mapping not found!');
            }

            if (!$FixedDepositGlMapping->interest_expense_gl) {
                return $this->error('No Interest Expense GL found for this Fixed Deposit!');
            }

            $InterestExpenseGl = $FixedDepositGlMapping->interest_expense_gl;

            // === COMPUTE TERMINATION VALUES ===
            $principal = $fd->amount;
            $accrued_interest = $fd->total_interest_accrued ?? 0;
            $penaltyGl = $FixedDepositGlMapping->penalty_income_gl;

            $penalty_rate = $fd->terminationPenaltyRate() / 100; // configured, not hardcoded
            $penalty_amount = $accrued_interest * $penalty_rate;
            $interest_after_penalty = $accrued_interest - $penalty_amount;

            $today = business_date($savings->company_id);
            $nowTs = $today . ' ' . now()->format('H:i:s');
            $batchRef = 'FD-TERM-' . $fd->id . '-' . (int)(microtime(true) * 1000);
            $narrationPrefix = "Termination of Fixed Deposit #{$fd->id}";

            // === SAVINGS EVENTS (principal + interest payout) ===
            $events = [[
                'savings_id' => $savings->id,
                'borrower_id' => $savings->borrower_id,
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
                'link_type' => 'FixedDeposit',
                'apply_holds' => false,
            ]];

            if ($interest_after_penalty > 0) {
                $events[] = [
                    'savings_id' => $savings->id,
                    'borrower_id' => $savings->borrower_id,
                    'direction' => 'credit',
                    'amount' => $interest_after_penalty,
                    'second_leg_coa_id' => $InterestExpenseGl,
                    'transaction_date' => $today,
                    'description' => "{$narrationPrefix} - Interest Payout (after penalty)",
                    'narration' => "{$narrationPrefix} - Interest Payout (after penalty)",
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $fd->id,
                    'link_type' => 'FixedDeposit',
                    'apply_holds' => false,
                ];
            }

            // === EXTERNAL JOURNAL ROWS (penalty GL-to-GL, no savings touch) ===
            // The customer's payout is already net of the penalty, so a missing GL costs no
            // cash — it understates interest expense and books no fee income. Keep charging
            // the penalty rather than waive it, but say so, because the gap is invisible
            // from the customer's side and would otherwise never surface.
            $externalRows = [];
            if ($penalty_amount > 0 && ! $penaltyGl) {
                \Log::warning('FD termination penalty charged with no penalty/fees income GL configured; income not recognised.', [
                    'fixed_deposit_id' => $fd->id,
                    'product_id' => $fd->savings_product_id,
                    'penalty_amount' => $penalty_amount,
                ]);
            }
            if ($penalty_amount > 0 && $penaltyGl) {
                $externalRows[] = [
                    'debit_amount' => $penalty_amount,
                    'credit_amount' => 0,
                    'coa_id' => $InterestExpenseGl,
                    'narration' => "{$narrationPrefix} - Interest Penalty",
                    'journal_date' => $today,
                    'description' => "{$narrationPrefix} - Interest Penalty",
                    'link_id' => $fd->id,
                    'link_type' => 'FixedDeposit',
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'batch_ref' => $batchRef,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                    'status' => 'approved',
                    'type' => 'debit',
                ];
                $externalRows[] = [
                    'credit_amount' => $penalty_amount,
                    'debit_amount' => 0,
                    'coa_id' => $penaltyGl,
                    'narration' => "{$narrationPrefix} - Interest Penalty",
                    'journal_date' => $today,
                    'description' => "{$narrationPrefix} - Interest Penalty",
                    'link_id' => $fd->id,
                    'link_type' => 'FixedDeposit',
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'batch_ref' => $batchRef,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                    'status' => 'approved',
                    'type' => 'credit',
                ];
            }

            DB::beginTransaction();

            app(SavingsLedgerService::class)->postBatchWithExternalRows($events, $externalRows, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
                'skip_transaction' => true,
            ]);

            // Update FD record
            $fd->status = 'terminated';
            $fd->penalty_amount = $penalty_amount;
            $fd->terminated_at = now();
            $fd->save();

            DB::commit();

            return $this->success('Fixed Deposit terminated successfully! Penalty applied on accrued interest.', [
                'principal' => $principal,
                'accrued_interest' => $accrued_interest,
                'penalty' => $penalty_amount,
                'interest_after_penalty' => $interest_after_penalty,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("FD Termination Error: " . $e->getMessage());
            return $this->error('An error occurred while terminating fixed deposit: ' . $e->getMessage());
        }
    }


    public function mature_withdrawal($id)
    {
        try {
            $fd = FixedDeposit::find(base64_decode($id));

            if (!$fd) {
                return $this->error('Fixed deposit not found!');
            }

            if ($fd->status != 'active') {
                return $this->error('Only active fixed deposits can be withdrawn!');
            }

            $today = now()->startOfDay();
            $maturity_date = \Carbon\Carbon::parse($fd->maturity_date)->startOfDay();

            if ($today->lt($maturity_date)) {
                return $this->error('This fixed deposit has not yet matured!');
            }

            // Same rule as termination, and the same undefined-$request bug as above.
            try {
                $savings = app(SavingsAccountResolver::class)->resolveForPlan($fd);
            } catch (NoSavingsAccountException) {
                return $this->error('No active savings account found for this customer.', 404);
            } catch (MultipleSavingsAccountsException) {
                return $this->error('Customer has multiple savings accounts. Provide account_number to specify which to credit.', 422);
            } catch (SavingsAccountNotFoundException) {
                return $this->error('The specified savings account was not found for this customer.', 404);
            }

            // === GL MAPPINGS ===
            $FixedDepositGlMapping = AccountGlMapping::where('product_id', $fd->savings_product_id)->first();

            if (!$FixedDepositGlMapping) {
                return $this->error('GL Mapping not found!');
            }

            if (!$FixedDepositGlMapping->interest_expense_gl) {
                return $this->error('No Interest Expense GL found for this product!');
            }

            $InterestExpenseGl = $FixedDepositGlMapping->interest_expense_gl;

            $principal = $fd->amount;
            $interest = $fd->total_interest_accrued ?? 0;
            $total_payout = $principal + $interest;

            $businessToday = business_date($savings->company_id);
            $nowTs = $businessToday . ' ' . now()->format('H:i:s');
            $batchRef = 'FD-MAT-' . $fd->id . '-' . (int)(microtime(true) * 1000);
            $narrationPrefix = "Fixed Deposit Maturity Payout #{$fd->id}";

            // === SAVINGS EVENTS ===
            $events = [[
                'savings_id' => $savings->id,
                'borrower_id' => $savings->borrower_id,
                'direction' => 'credit',
                'amount' => $principal,
                'second_leg_coa_id' => $FixedDepositGlMapping->control_gl,
                'transaction_date' => $businessToday,
                'description' => "{$narrationPrefix} - Principal",
                'narration' => "{$narrationPrefix} - Principal",
                'reference' => $batchRef,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'link_id' => $fd->id,
                'link_type' => 'FixedDeposit',
                'apply_holds' => false,
            ]];

            if ($interest > 0) {
                $events[] = [
                    'savings_id' => $savings->id,
                    'borrower_id' => $savings->borrower_id,
                    'direction' => 'credit',
                    'amount' => $interest,
                    'second_leg_coa_id' => $InterestExpenseGl,
                    'transaction_date' => $businessToday,
                    'description' => "{$narrationPrefix} - Interest",
                    'narration' => "{$narrationPrefix} - Interest",
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $fd->id,
                    'link_type' => 'FixedDeposit',
                    'apply_holds' => false,
                ];
            }

            DB::beginTransaction();

            app(SavingsLedgerService::class)->postBatch($events, [
                'batch_ref' => $batchRef,
                'now' => $nowTs,
                'skip_transaction' => true,
            ]);

            $fd->status = 'paid';
            $fd->paid_at = now();
            $fd->save();

            DB::commit();

            return $this->success('Fixed deposit maturity payout completed successfully!', [
                'principal' => $principal,
                'interest' => $interest,
                'total_payout' => $total_payout,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Fixed Deposit Maturity Error: " . $e->getMessage());
            return $this->error('Error processing maturity payout: ' . $e->getMessage());
        }
    }


}
