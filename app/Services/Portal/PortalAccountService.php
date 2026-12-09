<?php

namespace App\Services\Portal;

use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Scopes\CompanyScope;
use App\Models\Branch;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Services\SavingsAccountService;
use Illuminate\Support\Facades\Log;

/**
 * Opens a customer's wallet: one Rex Channels savings account, tier 1, whose number comes from BaaS
 * (SavingsAccountService -> virtual account provider -> BaasGateway). Safe to call again: an
 * existing account is returned, never a second one.
 */
class PortalAccountService
{
    public function __construct(private SavingsAccountService $savingsAccounts) {}

    /**
     * The "Rex Channels" savings product for this company, auto-created (with a GL mapping cloned
     * from an existing product) the first time it's needed, so a company never has to be set up by
     * hand before a customer can register. Safe to call again: an existing product is reused.
     */
    public function productId(int $companyId): ?int
    {
        $name = config('rexcredit.savings_product', 'Rex Channels');

        $existing = SavingsProduct::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->where('product_name', $name)
            ->value('id');

        return $existing ?: $this->provisionWalletProduct($companyId, $name);
    }

    private function provisionWalletProduct(int $companyId, string $name): ?int
    {
        // Prefer a donor that already has GL mapping, so the clone posts correctly from day one.
        $donor = SavingsProduct::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->whereIn('id', AccountGlMapping::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)->where('product_type', 'savings')->pluck('product_id'))
            ->orderBy('id')
            ->first();

        // No mapped donor: fall back to any savings product this company already has.
        $donor ??= SavingsProduct::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)->orderBy('id')->first();

        $branchId = $donor?->branch_id ?: ($this->branchId($companyId) ?? 1);

        $product = SavingsProduct::withoutGlobalScope(CompanyScope::class)->create(array_merge(
            $donor
                ? $donor->only([
                    'developer_fee_percent', 'account_type', 'configuration',
                    'allow_duplicate_transactions', 'interest_rate_per_annum', 'withholding_tax_rate',
                    'cot_rate', 'penalty_rate', 'interest_method', 'interest_posting_frequency',
                    'when_should_interest_be_added', 'minimum_balance_for_interest_rate',
                    'max_withdrawal_count', 'allow_savings_overdrawn', 'minimum_balance_for_withdrawal',
                    'branch_ids',
                ])
                // No savings product at all for this company: open with safe, inert defaults —
                // no interest, no fees — rather than fail registration outright.
                : [
                    'account_type' => 'savings', 'interest_rate_per_annum' => 0, 'cot_rate' => 0,
                    'interest_method' => 'pro_rata', 'interest_posting_frequency' => 1,
                    'when_should_interest_be_added' => 30, 'minimum_balance_for_interest_rate' => 0,
                    'minimum_balance_for_withdrawal' => 0,
                ],
            ['company_id' => $companyId, 'branch_id' => $branchId, 'product_name' => $name, 'display_name' => $name],
        ));

        $donorMapping = $donor
            ? AccountGlMapping::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)->where('product_type', 'savings')->where('product_id', $donor->id)
                ->first()
            : null;

        if ($donorMapping) {
            AccountGlMapping::withoutGlobalScope(CompanyScope::class)->create(array_merge(
                $donorMapping->only([
                    'branch_id', 'control_gl', 'rexpay_control_gl', 'paystack_control_gl', 'bank_gl',
                    'internal_transfer_suspense_gl', 'outward_transfer_suspense_gl', 'fees_gl',
                    'principal_overdue_gl', 'interest_overdue_gl', 'interest_receivable_gl',
                    'fees_in_suspense_gl', 'interest_in_suspense_gl', 'interest_income_gl',
                    'bill_type_fees', 'income_mode', 'fees_income_gl', 'provision_expense_gl',
                    'provision_loan_loss_gl', 'interest_expense_gl', 'interest_payable_gl',
                    'overdraft_gl', 'wht_gl', 'cot_income_gl', 'penalty_gl', 'upfront_interest_gl',
                ]),
                ['company_id' => $companyId, 'product_type' => 'savings', 'product_id' => $product->id],
            ));
        } else {
            // No GL mapping to copy: the product still opens wallets, but transactions on it
            // won't post to the GL correctly until someone adds a mapping via the admin screen.
            Log::warning('Portal: auto-created the wallet product with no GL mapping to clone — add one via /account-gl-mappings', ['company_id' => $companyId, 'product_id' => $product->id]);
        }

        Log::info('Portal: auto-created the wallet product', ['company_id' => $companyId, 'product_id' => $product->id, 'cloned_from' => $donor?->id]);

        return $product->id;
    }

    public function branchId(int $companyId): ?int
    {
        return Branch::withoutGlobalScope(CompanyScope::class)->where('home_branch_id', $companyId)->value('id');
    }

    public function savingsFor(Borrower $borrower): ?Savings
    {
        return Savings::withoutGlobalScope(CompanyScope::class)
            ->where('borrower_id', $borrower->id)
            ->where(fn ($q) => $q->whereNull('account_type')->orWhere('account_type', 'individual'))
            ->whereNotNull('account_number')
            ->orderBy('id')
            ->first();
    }

    /** @return array{ok: bool, message: string, savings: ?Savings} */
    public function ensureAccount(Borrower $borrower): array
    {
        if ($existing = $this->savingsFor($borrower)) {
            return ['ok' => true, 'message' => 'Account already open.', 'savings' => $existing];
        }

        $companyId = (int) $borrower->company_id;
        $productId = $this->productId($companyId);
        if (! $productId) {
            Log::error('Portal: the savings product is not configured', ['company_id' => $companyId, 'product' => config('rexcredit.savings_product', 'Rex Channels')]);

            return ['ok' => false, 'message' => 'We cannot open your account right now. Please try again shortly.', 'savings' => null];
        }

        try {
            $result = $this->savingsAccounts->createSavingsAccount([
                'borrower_id' => $borrower->id,
                'first_name' => $borrower->first_name,
                'last_name' => $borrower->last_name,
                'email' => $borrower->email,
                'phone' => $borrower->phone,
                'company_id' => $companyId,
                'branch_id' => $borrower->branch_id ?: ($this->branchId($companyId) ?? 1),
                'account_type' => 'individual',
                'savings_product_id' => $productId,
            ], true);
        } catch (\Throwable $e) {
            Log::error('Portal: opening the savings account failed', ['borrower_id' => $borrower->id, 'error' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'We cannot open your account right now. Please try again shortly.', 'savings' => null];
        }

        $savings = $this->savingsFor($borrower);
        if (empty($result['ok']) && ! $savings) {
            Log::warning('Portal: savings account was not opened', ['borrower_id' => $borrower->id, 'result' => $result['message'] ?? null]);

            return ['ok' => false, 'message' => 'We cannot open your account right now. Please try again shortly.', 'savings' => null];
        }

        if ($borrower->wallet_created != 1) {
            $borrower->forceFill(['wallet_created' => 1])->save();
        }

        return ['ok' => true, 'message' => 'Account opened.', 'savings' => $savings];
    }
}
