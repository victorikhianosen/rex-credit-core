<?php

namespace App\Services\Baas;

use App\Events\NibssInflowSucceeded;
use App\Models\AccountGlMapping;
use App\Models\BaasTransaction;
use App\Models\Savings;
use App\Services\SavingsLedgerService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Books money that arrived at a customer's virtual account from outside:
 *   DR Cash at rexbank (the product's bank GL)   CR Customer deposits (control GL)
 * and credits the customer's savings balance.
 *
 * BaaS has already credited the wallet, so this only writes RexCredit's side. It is
 * idempotent on the BaaS reference and can be re-run for a row left `succeeded`.
 */
class InboundCreditPoster
{
    public const POSTED = 'posted';
    public const DUPLICATE = 'duplicate';
    public const NO_ACCOUNT = 'no_account';
    public const NO_GL = 'no_gl';
    public const FAILED = 'failed';

    public function __construct(
        private SavingsLedgerService $ledger,
        private BaasMovements $movements,
    ) {}

    /**
     * @param array{reference:string, account_number:string, amount:int|float|string,
     *              originator_name?:?string, originator_account?:?string, originator_bank?:?string,
     *              narration?:?string} $credit
     *
     * @return array{outcome:string, message?:string, savings_id?:int}
     */
    public function post(array $credit): array
    {
        // Two deliveries of the same credit arriving together must not both book it.
        $lock = Cache::lock('baas-inbound:' . trim((string) $credit['reference']), 60);
        if (! $lock->get()) {
            return ['outcome' => self::DUPLICATE, 'message' => 'Being processed by another worker.'];
        }

        try {
            return $this->book($credit);
        } finally {
            $lock->release();
        }
    }

    private function book(array $credit): array
    {
        $reference = trim((string) $credit['reference']);
        $account = trim((string) $credit['account_number']);
        $amount = number_format((float) $credit['amount'], 2, '.', '');

        if ($reference === '' || (float) $amount <= 0) {
            return ['outcome' => self::FAILED, 'message' => 'Missing reference or non-positive amount.'];
        }

        $savings = Savings::withoutGlobalScopes()->where('account_number', $account)->first();
        if (! $savings) {
            // Money is sitting in a BaaS wallet that RexCredit has no account for. Keep the
            // evidence; do not invent a ledger home for it.
            Log::critical('BaaS inbound credit for an unknown account', compact('reference', 'account', 'amount'));

            return ['outcome' => self::NO_ACCOUNT, 'message' => "No savings account {$account}."];
        }

        $mapping = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();

        if (! $mapping || ! $mapping->bank_gl || ! $mapping->control_gl) {
            // This product's own GL mapping is missing/incomplete. SavingsLedgerService does its
            // own separate lookup by savings_product_id, so patching bank_gl here in memory isn't
            // enough — persist a real mapping row so every lookup in the pipeline finds it. Don't
            // refuse the credit for a setup gap; self-heal using the exact company/product of the
            // account actually being credited (not a separate admin tool that might scope
            // companies/products differently and miss this one), and log loudly either way.
            $mapping = $this->ensureMapping($savings->company_id, $savings->savings_product_id, $reference, $savings->id);

            if (! $mapping) {
                return ['outcome' => self::NO_GL, 'message' => 'No GL mapping available for this company.', 'savings_id' => $savings->id];
            }
        }

        $bankGl = $mapping->bank_gl;

        $tx = BaasTransaction::firstOrCreate(
            ['reference' => $reference],
            [
                'type' => 'inbound_credit',
                'account_number' => $account,
                'counterparty_account' => $credit['originator_account'] ?? null,
                'amount' => $amount,
                'status' => BaasTransaction::SUCCEEDED,
                'company_id' => $savings->company_id,
                'savings_id' => $savings->id,
                'request' => array_filter([
                    'originator_name' => $credit['originator_name'] ?? null,
                    'originator_bank' => $credit['originator_bank'] ?? null,
                    'narration' => $credit['narration'] ?? null,
                ]),
                'resolved_at' => now(),
            ]
        );

        // Money that came in from outside BaaS (a card payment, a bank debit) and that RexCredit then credited
        // to the wallet through BaaS is booked the same way as a transfer in.
        if (! in_array($tx->type, ['inbound_credit', 'wallet_funding'], true)) {
            // The same reference is one of our own outward movements: an echo, not new money.
            return ['outcome' => self::DUPLICATE, 'message' => 'Reference belongs to an outward movement.', 'savings_id' => $savings->id];
        }
        if ($tx->status === BaasTransaction::POSTED) {
            return ['outcome' => self::DUPLICATE, 'savings_id' => $savings->id];
        }

        $channel = trim((string) ($credit['channel'] ?? '')) ?: 'BAAS INWARD';
        $sender = trim((string) ($credit['originator_name'] ?? '')) ?: 'Unknown';
        $senderAccount = trim((string) ($credit['originator_account'] ?? ''));
        $senderBank = trim((string) ($credit['originator_bank'] ?? ''));
        $narration = trim((string) ($credit['narration'] ?? ''));
        $fullNarration = "{$channel}: {$sender}" . ($senderAccount !== '' ? "/{$senderAccount}" : '')
            . ($narration !== '' ? " - {$narration}" : '');

        try {
            $this->ledger->postBatch([[
                'company_id' => $savings->company_id,
                'branch_id' => $savings->branch_id,
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'credit',
                'amount' => (float) $amount,
                'second_leg_coa_id' => (int) $bankGl,
                'transaction_date' => now()->toDateString(),
                'transaction_time' => now()->toTimeString(),
                'description' => $narration !== '' ? $narration : ($channel === 'BAAS INWARD' ? 'Inward transfer' : 'Wallet funding'),
                'narration' => $fullNarration,
                'reference' => $reference,
                'link_id' => $savings->id,
                'link_type' => 'savings',
                'apply_holds' => true,
                'status_id' => 'successful',
                'posted_by_name' => $channel,
                'data' => [
                    'channel' => $channel,
                    'receiver_name' => $savings->account_name,
                    'receiver_account' => $savings->account_number,
                    'receiver_bank' => config('baas.rex_bank_name'),
                    'sender_name' => $sender,
                    'sender_account' => $senderAccount,
                    'sender_bank' => $senderBank,
                    'baas_reference' => $reference,
                ],
            ]], [
                'batch_ref' => 'BAAS-' . $reference,
                'now' => now()->toDateTimeString(),
            ]);
        } catch (\Throwable $e) {
            // The wallet is credited at BaaS but our books are not. The row stays
            // `succeeded` so the reconciler retries it; surface it loudly meanwhile.
            Log::critical('BaaS inbound credit received but not booked', ['reference' => $reference, 'error' => $e->getMessage()]);

            return ['outcome' => self::FAILED, 'message' => $e->getMessage(), 'savings_id' => $savings->id];
        }

        $savingsTxId = DB::table('savings_transactions')->where('reference', $reference)->whereNull('deleted_at')->value('id');
        $this->movements->markPosted($tx, $savingsTxId ? (int) $savingsTxId : null);

        // New money may have settled repayment holds; the wallet must now give that money back.
        try {
            app(LoanCashMovements::class)->sweepHoldSettlements();
        } catch (\Throwable $e) {
            Log::warning('BaaS inbound credit: hold settlement sweep failed', ['reference' => $reference, 'error' => $e->getMessage()]);
        }

        try {
            if ($borrower = $savings->borrower) {
                event(new NibssInflowSucceeded($borrower, $savings, (float) $amount, $reference, $sender, $senderBank));
            }
        } catch (\Throwable $e) {
            Log::warning('BaaS inbound credit: notification failed', ['reference' => $reference, 'error' => $e->getMessage()]);
        }

        return ['outcome' => self::POSTED, 'savings_id' => $savings->id];
    }

    /**
     * Gets this exact (company, savings product) a usable GL mapping, creating one if needed:
     * 1. a savings-type donor in the same company with both GLs set, cloned wholesale;
     * 2. failing that, any product type's donor (loan, fixed_deposit, …) in the same company —
     *    the specific sub-GLs (fees, interest, …) don't carry over cleanly across types, so only
     *    control_gl/bank_gl are borrowed. NOTE: this trades accounting precision for availability
     *    — a loan GL is a different classification (often an asset/receivable) from a deposit
     *    liability, so the credit lands in an account finance did not intend for deposits. Expect
     *    the critical log line this emits to drive a real remap, not to be ignored.
     * 3. failing that, a brand-new chart_of_accounts entry, classified from the company's own
     *    chart (or the global account-type reference tables if it has none) — only reached when
     *    the company truly has no GL mapping of any kind to learn a classification from.
     *
     * Public so /fix-gl-mapping (FixGlMappingController) can proactively run the same self-heal.
     */
    public function ensureMapping(int $companyId, int $productId, string $reference = 'manual-fix', int $savingsId = 0): ?AccountGlMapping
    {
        $savingsDonor = AccountGlMapping::withoutGlobalScopes()
            ->where('company_id', $companyId)->where('product_type', 'savings')
            ->whereNotNull('bank_gl')->whereNotNull('control_gl')
            ->first();

        if ($savingsDonor) {
            Log::critical('BaaS inbound credit: savings product had no GL mapping, cloned one from the company', [
                'reference' => $reference, 'savings_id' => $savingsId, 'savings_product_id' => $productId, 'cloned_from_product_id' => $savingsDonor->product_id,
            ]);

            return AccountGlMapping::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $companyId, 'product_type' => 'savings', 'product_id' => $productId],
                $savingsDonor->only([
                    'branch_id', 'control_gl', 'rexpay_control_gl', 'paystack_control_gl', 'bank_gl',
                    'internal_transfer_suspense_gl', 'outward_transfer_suspense_gl', 'fees_gl',
                    'principal_overdue_gl', 'interest_overdue_gl', 'interest_receivable_gl',
                    'fees_in_suspense_gl', 'interest_in_suspense_gl', 'interest_income_gl',
                    'bill_type_fees', 'income_mode', 'fees_income_gl', 'provision_expense_gl',
                    'provision_loan_loss_gl', 'interest_expense_gl', 'interest_payable_gl',
                    'overdraft_gl', 'wht_gl', 'cot_income_gl', 'penalty_gl', 'upfront_interest_gl',
                ]),
            );
        }

        $anyDonor = AccountGlMapping::withoutGlobalScopes()
            ->where('company_id', $companyId)->whereNotNull('control_gl')->first();
        $templateCoaId = $anyDonor->control_gl ?? DB::table('chart_of_accounts')->where('company_id', $companyId)->value('id');

        if ($anyDonor) {
            Log::critical('BaaS inbound credit: no savings GL mapping, reused a non-savings GL for this company', [
                'reference' => $reference, 'savings_id' => $savingsId, 'savings_product_id' => $productId, 'gl' => $templateCoaId, 'donor_product_type' => $anyDonor->product_type,
            ]);

            return AccountGlMapping::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $companyId, 'product_type' => 'savings', 'product_id' => $productId],
                ['control_gl' => $templateCoaId, 'bank_gl' => $templateCoaId, 'income_mode' => 'instant'],
            );
        }

        // No chart_of_accounts row to copy a classification from either — the deepest gap: this
        // company has no accounting setup at all. Classify the new account from the global
        // reference tables (account_type_mains/account_types/cash_flow_types are not
        // company-scoped) instead of refusing the credit outright.
        if ($templateCoaId) {
            $template = DB::table('chart_of_accounts')->where('id', $templateCoaId)->first();
            $type = $template->type;
            $group = $template->group;
            $cashFlowType = $template->cash_flow_type;
            $branchId = $template->branch_id;
            $branchIds = $template->branch_ids;
        } else {
            $group = DB::table('account_type_mains')->where('name', 'Liability')->value('id') ?: 9;
            $type = DB::table('account_types')->where('name', 'Deposit & Other Accounts')->value('id') ?: 25;
            $cashFlowType = DB::table('cash_flow_types')->value('id') ?: 2;
            $branchId = null;
            $branchIds = null;
        }

        $nextCode = (int) DB::table('chart_of_accounts')->where('company_id', $companyId)->max('code') + 1;

        $coaId = DB::table('chart_of_accounts')->insertGetId([
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'code' => $nextCode,
            'name' => 'Rex Channels Wallet (auto-created)',
            'type' => $type,
            'group' => $group,
            'cash_flow_type' => $cashFlowType,
            'branch_ids' => $branchIds,
            'status' => 'editable',
            'bring_forward' => 'yes',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::critical('BaaS inbound credit: company had no chart of accounts to borrow from, created one', [
            'reference' => $reference, 'savings_id' => $savingsId, 'savings_product_id' => $productId, 'new_coa_id' => $coaId,
        ]);

        return AccountGlMapping::withoutGlobalScopes()->updateOrCreate(
            ['company_id' => $companyId, 'product_type' => 'savings', 'product_id' => $productId],
            ['branch_id' => $branchId, 'control_gl' => $coaId, 'bank_gl' => $coaId, 'income_mode' => 'instant'],
        );
    }
}
