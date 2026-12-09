<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\MultipleSavingsAccountsException;
use App\Exceptions\NoSavingsAccountException;
use App\Exceptions\SavingsAccountNotFoundException;
use App\Http\Controllers\Controller;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\FixedDeposit;
use App\Models\FixedDepositExitRequest;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Scopes\CompanyScope;
use App\Services\Notifications\TransactionNotificationService;
use App\Services\SavingsAccountResolver;
use App\Services\SavingsLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Operations review queue for RexSave/RexVault exits: withdrawal and termination
 * requests submitted by customers from the mobile app (rexmobileapp). A matured
 * plan's payout arrives here as a 'withdrawal' — ProcessFixedDepositEODJob no longer
 * credits a maturity itself and no longer raises a request of its own: maturing is
 * not withdrawing, so a matured plan just holds its funds until the customer taps
 * Withdraw. ('maturity' request_type is still handled below for rows raised by the
 * earlier iteration of that job; nothing writes it now.) GL posting here mirrors
 * rexmobileapp's TargetSavingsController/InvestmentController exactly (same GL
 * mapping resolution, event shape, narration, batch-ref format) — only the trigger
 * moved from request-time to approval-time, and amounts are taken from the snapshot
 * recorded when the customer submitted the request rather than recomputed.
 */
class OperationsReviewController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $status = $request->input('status', 'pending');
        $requestType = $request->input('request_type');
        $productType = $request->input('product_type');
        $search = $request->input('search');

        $query = FixedDepositExitRequest::with(['borrower', 'fixedDeposit'])
            ->where('company_id', $companyId)
            ->latest('requested_at');

        if ($status) {
            $query->where('status', $status);
        }
        if ($requestType) {
            $query->where('request_type', $requestType);
        }
        if ($productType) {
            $query->where('product_type', $productType);
        }
        if ($search) {
            $query->whereHas('borrower', function ($bq) use ($search) {
                $bq->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $requests = $query->paginate(20)->withQueryString();

        $countsQuery = FixedDepositExitRequest::where('company_id', $companyId);
        if ($productType) {
            $countsQuery->where('product_type', $productType);
        }
        $counts = $countsQuery
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('operations.exit_requests.index', compact('requests', 'counts', 'status', 'requestType', 'productType', 'search'));
    }

    public function show(int $id)
    {
        $companyId = auth()->user()->company_id;
        $exitRequest = FixedDepositExitRequest::with(['borrower', 'fixedDeposit', 'reviewer'])
            ->where('company_id', $companyId)
            ->findOrFail($id);

        return view('operations.exit_requests.show', compact('exitRequest'));
    }

    public function approve(int $id)
    {
        $companyId = auth()->user()->company_id;
        $exitRequest = FixedDepositExitRequest::where('company_id', $companyId)
            ->where('status', 'pending')
            ->findOrFail($id);

        DB::beginTransaction();
        try {
            $fd = FixedDeposit::where('id', $exitRequest->fixed_deposit_id)->lockForUpdate()->first();

            if (! $fd || $fd->status !== 'awaiting_approval') {
                DB::rollBack();
                return redirect()->back()->with('error', 'This ' . strtolower($exitRequest->productLabel()) . ' plan is no longer awaiting approval.');
            }

            if ($exitRequest->request_type === 'maturity') {
                $payout = $this->postMaturityPayout($fd, $exitRequest);
            } elseif ($exitRequest->product_type === 'target_savings') {
                $payout = $this->postTargetSavingsPayout($fd, $exitRequest);
            } else {
                $payout = $this->postFixedDepositPayout($fd, $exitRequest);
            }

            if ($exitRequest->request_type === 'maturity') {
                // The end state ProcessFixedDepositEODJob used to write itself when it
                // settled a maturity in-line, so downstream reporting is unchanged.
                $fd->status = 'matured';
                $fd->paid_at = now();
                $fd->terminated_at = now();
            } elseif ($exitRequest->request_type === 'withdrawal') {
                $fd->status = 'paid';
                $fd->paid_at = now();
            } else {
                $fd->status = 'terminated';
                $fd->terminated_at = now();
                if ($exitRequest->product_type === 'fixed_deposit') {
                    $fd->penalty_amount = $exitRequest->penalty_amount;
                }
            }
            $fd->save();

            $exitRequest->status = 'approved';
            $exitRequest->reviewed_by = auth()->id();
            $exitRequest->reviewed_at = now();
            $exitRequest->save();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Operations exit request approval failed', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Approval failed: ' . $e->getMessage());
        }

        $borrower = Borrower::find($exitRequest->borrower_id);
        if ($borrower) {
            $actionLabel = $this->actionLabel($exitRequest->request_type);

            app(TransactionNotificationService::class)->notify(
                $borrower,
                'credit',
                ucfirst($actionLabel) . ' request approved',
                "Your {$exitRequest->productLabelWithPlanName()} {$actionLabel} request has been approved. Principal and interest have been credited to your savings account.",
                details: $this->notificationDetails($exitRequest, $actionLabel, 'Approved'),
            );

            $this->sendPayoutCreditAlerts($borrower, $exitRequest, $payout);
        }

        return redirect()->route('admin.operations.exit_requests.show', $id)
            ->with('success', $exitRequest->productLabel() . ' request approved. Principal and interest credited, customer notified.');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $companyId = auth()->user()->company_id;
        $exitRequest = FixedDepositExitRequest::where('company_id', $companyId)
            ->where('status', 'pending')
            ->findOrFail($id);

        DB::transaction(function () use ($exitRequest, $request) {
            $fd = FixedDeposit::where('id', $exitRequest->fixed_deposit_id)->lockForUpdate()->first();
            if ($fd && $fd->status === 'awaiting_approval') {
                // Put the plan back where it was before the customer asked, not blindly to
                // 'active': a plan that had already run its term is matured, and calling it
                // active again would restart interest accrual on a finished plan.
                $fd->status = $fd->maturity_processed_at ? 'matured' : 'active';
                $fd->save();
            }

            $exitRequest->status = 'rejected';
            $exitRequest->rejection_reason = $request->input('reason');
            $exitRequest->reviewed_by = auth()->id();
            $exitRequest->reviewed_at = now();
            $exitRequest->save();
        });

        $borrower = Borrower::find($exitRequest->borrower_id);
        if ($borrower) {
            $actionLabel = $this->actionLabel($exitRequest->request_type);

            app(TransactionNotificationService::class)->notify(
                $borrower,
                'debit',
                ucfirst($actionLabel) . ' request rejected',
                "Your {$exitRequest->productLabelWithPlanName()} {$actionLabel} request was not approved. Reason: {$request->input('reason')}",
                details: $this->notificationDetails($exitRequest, $actionLabel, 'Rejected'),
            );
        }

        return redirect()->route('admin.operations.exit_requests.index')
            ->with('success', 'Request rejected. Customer notified.');
    }

    // ──────────────────────────────────────────────────────────────
    // GL posting — mirrors rexmobileapp's live TargetSavingsController/
    // InvestmentController exactly, driven by the exit request's snapshot.
    // ──────────────────────────────────────────────────────────────

    /**
     * Where an approved exit request pays out to.
     *
     * The account named on the request wins — that is the account the customer was
     * quoted against, and for anything raised since the funding account was recorded it
     * IS the funding account. Failing that, the plan's own funding account, then the
     * ordinary borrower-level rules for plans old enough to have neither.
     *
     * The three payout paths used to each resolve this differently — two of them via
     * `Savings::where('borrower_id', ...)->first()` — so a customer holding more than
     * one savings account could be credited into whichever row sorted first, and which
     * account that was depended on which payout path the reviewer happened to trigger.
     */
    private function resolvePayoutAccount(FixedDeposit $fd, FixedDepositExitRequest $exitRequest): Savings
    {
        if ($exitRequest->savings_account_number) {
            $named = Savings::withoutGlobalScope(CompanyScope::class)
                ->where('borrower_id', $fd->owner_id)
                ->where('account_number', $exitRequest->savings_account_number)
                ->where('status', 'active')
                ->first();

            if ($named) {
                return $named;
            }

            Log::warning('Exit request names a savings account that is missing or inactive; falling back to the plan\'s funding account.', [
                'exit_request_id' => $exitRequest->id,
                'fixed_deposit_id' => $fd->id,
                'savings_account_number' => $exitRequest->savings_account_number,
            ]);
        }

        try {
            return app(SavingsAccountResolver::class)->resolveForPlan($fd);
        } catch (NoSavingsAccountException|MultipleSavingsAccountsException|SavingsAccountNotFoundException $e) {
            throw new \RuntimeException('Unable to resolve savings account: ' . $e->getMessage());
        }
    }

    private function postTargetSavingsPayout(FixedDeposit $fd, FixedDepositExitRequest $exitRequest): array
    {
        $savings = $this->resolvePayoutAccount($fd, $exitRequest);

        // The product the plan was booked under, not the company's newest one; the newest
        // is only a fallback when that product has no mapping left. Same rule as
        // TargetSavingsController::planProductId().
        $fixedDepositGlMapping = ($fd->savings_product_id
                ? $this->resolveTargetSavingsGlMapping((int) $fd->savings_product_id)
                : null)
            ?? $this->resolveTargetSavingsGlMapping(
                (int) SavingsProduct::where('account_type', 'target_savings')->orderBy('id', 'desc')->value('id')
            );
        if (! $fixedDepositGlMapping) {
            throw new \RuntimeException('GL Mapping not found for Target Savings!');
        }

        $interestGl = $fixedDepositGlMapping->interest_payable_gl ?? $fixedDepositGlMapping->interest_expense_gl;
        if (! $interestGl) {
            throw new \RuntimeException('No Interest GL found for this Target Savings!');
        }

        $isWithdrawal = $exitRequest->request_type === 'withdrawal';
        $principal = (float) $exitRequest->principal_amount;
        // Gross interest, for both request types. The penalty is taken off by its own
        // debit leg below, so netting it off here as well (as this line used to, via
        // interest_amount - penalty_amount) charged the customer the penalty twice.
        // TargetSavingsController::terminate() posts the gross figure for the same reason.
        $interestAmount = (float) $exitRequest->interest_amount;
        $penaltyAmount = (float) $exitRequest->penalty_amount;
        $wht = (float) $exitRequest->withholding_tax_amount;

        // The penalty debit must always post or the customer is overpaid against the
        // net_payout they were quoted. Without a penalty/fees income GL it goes back against
        // interest expense, as the Fixed Deposit payout below does, rather than blocking
        // the approval over a mapping gap.
        $penaltyGl = $fixedDepositGlMapping->penalty_income_gl;
        if ($penaltyAmount > 0 && empty($penaltyGl)) {
            Log::warning('Target Savings penalty credited back to interest GL: no penalty/fees income GL on the product mapping.', [
                'fixed_deposit_id' => $fd->id,
                'exit_request_id' => $exitRequest->id,
                'penalty_amount' => $penaltyAmount,
            ]);
            $penaltyGl = $fixedDepositGlMapping->interest_expense_gl ?: $interestGl;
        }
        if ($wht > 0 && empty($fixedDepositGlMapping->wht_gl)) {
            throw new \RuntimeException('No WHT GL configured for this Target Savings product.');
        }

        $financialDate = business_date($fd->company_id) ?: now()->toDateString();
        $today = now()->toDateString();
        $nowTs = $today . ' ' . now()->format('H:i:s');
        $batchRef = ($isWithdrawal ? 'TS-MAT-' : 'TS-TERM-') . ($fd->fd_account_no ?? $fd->id) . '-' . (int) (microtime(true) * 1000);
        $principalNarration = $this->payoutNarration($fd, $isWithdrawal ? 'Principal (Matured)' : 'Principal (Terminated)');

        $savingsEvents = [[
            'borrower_id' => $savings->borrower_id,
            'savings_id' => $savings->id,
            'direction' => 'credit',
            'amount' => $principal,
            'second_leg_coa_id' => $fixedDepositGlMapping->control_gl,
            'transaction_date' => $today,
            'financial_date' => $financialDate,
            'description' => $principalNarration,
            'narration' => $principalNarration,
            'reference' => $batchRef,
            'company_id' => $savings->company_id,
            'branch_id' => $savings->branch_id,
            'link_id' => $fd->id,
            'link_type' => 'target_savings',
            'apply_holds' => false,
        ]];

        if ($interestAmount > 0) {
            // Credit, not debit: this leg pays the customer their interest and clears the
            // interest payable it was accrued into. It read 'debit' here — the one posting
            // path of the four in this file that did — which deducted the interest from the
            // customer's savings instead of paying it, on top of the principal credit.
            // TargetSavingsController::terminate() posts this same leg as a credit.
            $savingsEvents[] = [
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'credit',
                'amount' => $interestAmount,
                'second_leg_coa_id' => $interestGl,
                'transaction_date' => $today,
                'financial_date' => $financialDate,
                'description' => $this->payoutNarration($fd, 'Interest'),
                'narration' => $this->payoutNarration($fd, 'Interest'),
                'reference' => $batchRef,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'link_id' => $fd->id,
                'link_type' => 'target_savings',
                'apply_holds' => false,
            ];

            // Not gated on $isWithdrawal: interest is taxable however the plan ends, so a
            // termination withholds on the post-penalty interest just as a maturity
            // withholds on the full interest. The amount comes from the request snapshot.
            if ($wht > 0) {
                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'debit',
                    'amount' => $wht,
                    'second_leg_coa_id' => $fixedDepositGlMapping->wht_gl,
                    'transaction_date' => $today,
                    'financial_date' => $financialDate,
                    'description' => $this->payoutNarration($fd, 'Withholding Tax (' . $this->formatRate($fd->withholdingTaxRate()) . ')'),
                    'narration' => $this->payoutNarration($fd, 'Withholding Tax (' . $this->formatRate($fd->withholdingTaxRate()) . ')'),
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $fd->id,
                    'link_type' => 'target_savings',
                    'apply_holds' => false,
                ];
            }
        }

        if ($penaltyAmount > 0) {
            $savingsEvents[] = [
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'debit',
                'amount' => $penaltyAmount,
                'second_leg_coa_id' => $penaltyGl,
                'transaction_date' => $today,
                'financial_date' => $financialDate,
                'description' => $this->payoutNarration($fd, 'Early Termination Penalty (' . $this->formatRate($fd->terminationPenaltyRate()) . ')'),
                'narration' => $this->payoutNarration($fd, 'Early Termination Penalty (' . $this->formatRate($fd->terminationPenaltyRate()) . ')'),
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
            'financial_date' => $financialDate,
        ]);

        return ['savings' => $savings, 'principal' => $principal, 'interest' => $interestAmount, 'penalty' => $penaltyAmount, 'wht' => $wht, 'reference' => $batchRef];
    }

    private function postFixedDepositPayout(FixedDeposit $fd, FixedDepositExitRequest $exitRequest): array
    {
        $savings = $this->resolvePayoutAccount($fd, $exitRequest);

        // Prefer the fixed_deposit row: product ids are only unique per product_type, and
        // a loan product sharing this id would otherwise be picked if it sorted first.
        $fixedDepositGlMapping = AccountGlMapping::where('product_id', $fd->savings_product_id)
            ->where('product_type', $fd->account_type ?: 'fixed_deposit')
            ->first()
            ?? AccountGlMapping::where('product_id', $fd->savings_product_id)->first();
        if (! $fixedDepositGlMapping || ! $fixedDepositGlMapping->interest_expense_gl) {
            throw new \RuntimeException('GL Mapping not found for Fixed Deposit!');
        }
        $interestExpenseGl = $fixedDepositGlMapping->interest_expense_gl;

        $isWithdrawal = $exitRequest->request_type === 'withdrawal';
        $principal = (float) $exitRequest->principal_amount;
        // Gross interest is credited and the penalty and WHT are each debited back as their
        // own statement line, as banks conventionally show interest and WHT on interest:
        // the customer can reconcile the tax withheld (a tax credit to them) and see what
        // early termination cost, and each line matches one GL leg. Amounts come from the
        // request snapshot, so net payout always equals the net_payout the customer was quoted.
        $interestAmount = (float) $exitRequest->interest_amount;
        $penaltyAmount = $isWithdrawal ? 0.0 : (float) $exitRequest->penalty_amount;
        $wht = (float) $exitRequest->withholding_tax_amount;

        if ($wht > 0 && empty($fixedDepositGlMapping->wht_gl)) {
            throw new \RuntimeException('No WHT GL configured for this Fixed Deposit product.');
        }

        // With gross interest credited, the penalty debit must always post or the customer
        // is overpaid against the net_payout they were quoted. Products without a penalty
        // income GL (older FD products have none) take it back against interest expense —
        // the customer is charged the same and the GL balances; only the income line is
        // missing — rather than blocking the approval over a mapping gap.
        $penaltyGl = $fixedDepositGlMapping->penalty_income_gl;
        if ($penaltyAmount > 0 && empty($penaltyGl)) {
            Log::warning('Fixed Deposit penalty credited back to interest expense: no penalty/fees income GL on the product mapping.', [
                'fixed_deposit_id' => $fd->id,
                'exit_request_id' => $exitRequest->id,
                'penalty_amount' => $penaltyAmount,
            ]);
            $penaltyGl = $interestExpenseGl;
        }

        $today = business_date($savings->company_id);
        $nowTs = $today . ' ' . now()->format('H:i:s');
        $batchRef = ($isWithdrawal ? 'FD-MAT-' : 'FD-TERM-') . $fd->id . '-' . (int) (microtime(true) * 1000);

        $legs = [[
            'direction' => 'credit',
            'amount' => $principal,
            'gl' => $fixedDepositGlMapping->control_gl,
            'description' => $this->payoutNarration($fd, $isWithdrawal ? 'Principal (Matured)' : 'Principal (Terminated)'),
        ]];

        if ($interestAmount > 0) {
            $legs[] = [
                'direction' => 'credit',
                'amount' => $interestAmount,
                'gl' => $interestExpenseGl,
                'description' => $this->payoutNarration($fd, 'Interest'),
            ];
        }

        if ($penaltyAmount > 0) {
            $legs[] = [
                'direction' => 'debit',
                'amount' => $penaltyAmount,
                'gl' => $penaltyGl,
                'description' => $this->payoutNarration($fd, 'Early Termination Penalty (' . $this->formatRate($fd->terminationPenaltyRate()) . ')'),
            ];
        }

        if ($wht > 0) {
            $legs[] = [
                'direction' => 'debit',
                'amount' => $wht,
                'gl' => (int) $fixedDepositGlMapping->wht_gl,
                'description' => $this->payoutNarration($fd, 'Withholding Tax (' . $this->formatRate($fd->withholdingTaxRate()) . ')'),
            ];
        }

        $events = array_map(fn (array $leg) => [
            'savings_id' => $savings->id,
            'borrower_id' => $savings->borrower_id,
            'direction' => $leg['direction'],
            'amount' => $leg['amount'],
            'second_leg_coa_id' => $leg['gl'],
            'transaction_date' => $today,
            'description' => $leg['description'],
            'narration' => $leg['description'],
            'reference' => $batchRef,
            'company_id' => $savings->company_id,
            'branch_id' => $savings->branch_id,
            'link_id' => $fd->id,
            'link_type' => 'FixedDeposit',
            'apply_holds' => false,
        ], $legs);

        app(SavingsLedgerService::class)->postBatch($events, [
            'batch_ref' => $batchRef,
            'now' => $nowTs,
        ]);

        return [
            'savings' => $savings,
            'principal' => $principal,
            'interest' => $interestAmount,
            'penalty' => $penaltyAmount,
            'wht' => $wht,
            'reference' => $batchRef,
        ];
    }

    /** "10%", "7.5%" — a rate for a statement line, without trailing zeros. */
    private function formatRate(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.') . '%';
    }

    /**
     * Customer-facing statement line, e.g. "RexVault Interest - School Fees". Leads with
     * the product and the leg so it still reads when a statement truncates it, and names
     * the plan rather than its internal id. The plan name has no length limit at signup,
     * so it is capped to stay inside journals.narration (varchar 255).
     */
    private function payoutNarration(FixedDeposit $fd, string $leg): string
    {
        $label = $fd->productLabel() . ' ' . $leg;
        $name = $fd->planName();

        return $name !== null ? $label . ' - ' . Str::limit($name, 50) : $label;
    }

    /**
     * Payout for a plan that matured on its own (request_type 'maturity').
     *
     * Kept separate from the customer-initiated payouts above because the GL legs are
     * the EOD job's, not the mobile controllers': accrual credits interest_payable
     * daily, so maturity has to debit interest_payable — not interest_expense, which
     * would double-count the expense — and WHT is withheld from the customer here.
     * The amounts come from the snapshot the job took at maturity; nothing is recomputed.
     */
    private function postMaturityPayout(FixedDeposit $fd, FixedDepositExitRequest $exitRequest): array
    {
        $savings = $this->resolvePayoutAccount($fd, $exitRequest);

        $accountType = $fd->account_type ?: 'fixed_deposit';
        $gl = AccountGlMapping::where('product_id', $fd->savings_product_id)
            ->where('product_type', $accountType)
            ->first();

        if (! $gl || ! $gl->control_gl) {
            throw new \RuntimeException("GL mapping not found for {$accountType} product #{$fd->savings_product_id}.");
        }

        $principal = (float) $exitRequest->principal_amount;
        $interest = (float) $exitRequest->interest_amount;
        $wht = (float) $exitRequest->withholding_tax_amount;

        if ($interest > 0 && ! $gl->interest_payable_gl) {
            throw new \RuntimeException('No interest payable GL configured for this product.');
        }
        if ($wht > 0 && ! $gl->wht_gl) {
            throw new \RuntimeException('No WHT GL configured for this product.');
        }

        $today = business_date($savings->company_id) ?: now()->toDateString();
        $nowTs = $today . ' ' . now()->format('H:i:s');
        $batchRef = 'FD-MAT-APV-' . ($fd->fd_account_no ?? $fd->id) . '-' . (int) (microtime(true) * 1000);
        $narration = $this->payoutNarration($fd, 'Principal (Matured)');

        $events = [[
            'savings_id' => $savings->id,
            'borrower_id' => $savings->borrower_id,
            'direction' => 'credit',
            'amount' => $principal,
            'second_leg_coa_id' => (int) $gl->control_gl,
            'transaction_date' => $today,
            'description' => $narration,
            'narration' => $narration,
            'reference' => $batchRef,
            'company_id' => $savings->company_id,
            'branch_id' => $savings->branch_id ?? 1,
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
                'second_leg_coa_id' => (int) $gl->interest_payable_gl,
                'transaction_date' => $today,
                'description' => $this->payoutNarration($fd, 'Interest'),
                'narration' => $this->payoutNarration($fd, 'Interest'),
                'reference' => $batchRef,
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id ?? 1,
                'link_id' => $fd->id,
                'link_type' => 'FixedDeposit',
                'apply_holds' => false,
            ];

            if ($wht > 0) {
                $events[] = [
                    'savings_id' => $savings->id,
                    'borrower_id' => $savings->borrower_id,
                    'direction' => 'debit',
                    'amount' => $wht,
                    'second_leg_coa_id' => (int) $gl->wht_gl,
                    'transaction_date' => $today,
                    'description' => $this->payoutNarration($fd, 'Withholding Tax (' . $this->formatRate($fd->withholdingTaxRate()) . ')'),
                    'narration' => $this->payoutNarration($fd, 'Withholding Tax (' . $this->formatRate($fd->withholdingTaxRate()) . ')'),
                    'reference' => $batchRef,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id ?? 1,
                    'link_id' => $fd->id,
                    'link_type' => 'FixedDeposit',
                    'apply_holds' => false,
                ];
            }
        }

        // No 'skip_transaction': in this codebase's SavingsLedgerService that flag also
        // suppresses the savings_transactions rows and the running balance updates, so the
        // customer would get GL entries and no statement line. approve() already holds a
        // transaction; postBatch's inner one nests as a savepoint.
        app(SavingsLedgerService::class)->postBatch($events, [
            'batch_ref' => $batchRef,
            'now' => $nowTs,
        ]);

        return ['savings' => $savings, 'principal' => $principal, 'interest' => $interest, 'wht' => $wht, 'reference' => $batchRef];
    }

    /**
     * One credit alert per leg the approval paid into the customer's savings — the
     * principal and, when there is any, the interest — as each is a separate line on
     * their statement. The approval notice above only says the request went through;
     * without these the customer never got the per-credit alerts every other credit
     * to their account produces. Sent after commit so a rolled-back approval never
     * alerts, and a delivery failure never undoes a posted payout.
     *
     * The interest alert also itemises the interest earned, the penalty and the WHT, so
     * the customer can see how the credited amount was reached.
     *
     * @param array{savings: Savings, principal: float, interest: float, gross_interest?: float, penalty?: float, wht?: float, reference: string} $payout
     */
    private function sendPayoutCreditAlerts(Borrower $borrower, FixedDepositExitRequest $exitRequest, array $payout): void
    {
        $credits = [
            'Principal' => (float) $payout['principal'],
            'Interest' => (float) $payout['interest'],
        ];
        $penalty = (float) ($payout['penalty'] ?? 0);
        $wht = (float) ($payout['wht'] ?? 0);
        $accountNumber = $payout['savings']->account_number;
        $plan = $exitRequest->productLabelWithPlanName();

        foreach ($credits as $leg => $amount) {
            if ($amount <= 0) {
                continue;
            }

            $formatted = number_format($amount, 2);

            $details = [
                ['label' => 'Transaction Type', 'value' => "{$leg} Credit"],
                ['label' => 'Amount', 'value' => "₦{$formatted}"],
            ];
            if ($leg === 'Interest' && ($penalty > 0 || $wht > 0)) {
                // Every payout path credits gross interest and debits the charges after, so
                // $amount is the gross; gross_interest is honoured if a path ever nets them.
                $gross = isset($payout['gross_interest']) ? (float) $payout['gross_interest'] : $amount;
                $details[] = ['label' => 'Interest Earned', 'value' => '₦' . number_format($gross, 2)];
                if ($penalty > 0) {
                    $details[] = ['label' => 'Early Termination Penalty', 'value' => '-₦' . number_format($penalty, 2)];
                }
                if ($wht > 0) {
                    $details[] = ['label' => 'Withholding Tax', 'value' => '-₦' . number_format($wht, 2)];
                }
                $details[] = ['label' => 'Net Interest', 'value' => '₦' . number_format(max($gross - $penalty - $wht, 0), 2)];
            }
            $details = array_merge($details, $this->planDetailRows($exitRequest), [
                ['label' => 'Account', 'value' => $accountNumber],
                ['label' => 'Reference', 'value' => $payout['reference']],
                ['label' => 'Transaction Date', 'value' => now()->format('M jS, Y H:i:s')],
            ]);

            try {
                app(TransactionNotificationService::class)->notify(
                    $borrower,
                    'credit',
                    "{$leg} Credit",
                    "₦{$formatted} {$leg} from your {$plan} has been credited to your account {$accountNumber}. Ref: {$payout['reference']}.",
                    ['type' => 'credit_alert', 'reference' => $payout['reference']],
                    $details,
                );
            } catch (\Throwable $e) {
                Log::warning('Exit request payout credit alert failed', [
                    'exit_request_id' => $exitRequest->id,
                    'leg' => $leg,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Rows for the email's details box. The plan name leads because a customer can hold
     * several plans; the internal plan id is left out — it means nothing to a customer.
     */
    private function notificationDetails(FixedDepositExitRequest $exitRequest, string $actionLabel, string $status): array
    {
        return array_merge($this->planDetailRows($exitRequest), [
            ['label' => 'Request', 'value' => ucfirst($actionLabel)],
            ['label' => 'Status', 'value' => $status],
        ]);
    }

    /** Plan name (when the customer gave one) and the product they know it by. */
    private function planDetailRows(FixedDepositExitRequest $exitRequest): array
    {
        $rows = [];
        if ($planName = $exitRequest->fixedDeposit?->planName()) {
            $rows[] = ['label' => 'Savings Name', 'value' => $planName];
        }
        $rows[] = ['label' => 'Product', 'value' => $exitRequest->customerProductLabel()];

        return $rows;
    }

    private function actionLabel(string $requestType): string
    {
        return match ($requestType) {
            'withdrawal' => 'withdrawal',
            'maturity' => 'maturity payout',
            default => 'termination',
        };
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
}
