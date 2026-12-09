<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\SavingsAccountService;
use Illuminate\Support\Facades\Log;

class OpenAccountAction implements BotActionInterface
{
    public function __construct(
        private SavingsAccountService $savingsAccountService,
    ) {}

    /**
     * Open a new savings account for an already-registered customer.
     */
    public function execute(BotActionContext $context): BotActionResult
    {
        $session = $context->session;

        if (! $session->borrower_id) {
            return BotActionResult::done("I need to know who you are first. Are you already registered? If yes, please reply with your *registered email address*.");
        }

        $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);

        if (! $borrower) {
            return BotActionResult::done("I couldn't find your account. Please type 'register' if you're new, or contact support.");
        }

        if ($borrower->status !== 'active') {
            return BotActionResult::reply("Your account isn't fully activated yet. Please complete your registration first.");
        }

        $companyId = (int) ($borrower->company_id ?? config('app.company_id', 9));
        $branchId  = (int) ($borrower->branch_id  ?? 1);

        $existing = Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrower->id)
            ->where('account_type', 'individual')
            ->whereNotNull('account_number')
            ->first();

        if ($existing) {
            return BotActionResult::done(
                "You already have an account with us!\n\n"
                . "Account Number: *{$existing->account_number}*\n"
                . "Bank: " . ($existing->bank_name ?? 'Rex MFBank') . "\n\n"
                . "Is there anything else I can help you with?"
            );
        }

        $result = $this->savingsAccountService->createSavingsAccount([
            'borrower_id'  => $borrower->id,
            'first_name'   => $borrower->first_name,
            'last_name'    => $borrower->last_name,
            'account_name' => trim($borrower->first_name . ' ' . $borrower->last_name),
            'account_type' => 'individual',
            'company_id'   => $companyId,
            'branch_id'    => $branchId,
            'phone'        => $borrower->phone,
            'email'        => $borrower->email,
        ], true);

        if ($result['ok'] ?? false) {
            $data          = $result['data'];
            $accountNumber = $data['account_number'] ?? 'N/A';
            $bankName      = $data['bank_name']      ?? 'Rex MFBank';

            return BotActionResult::done(
                "Your new account is ready, {$borrower->first_name}!\n\n"
                . "Account Number: *{$accountNumber}*\n"
                . "Bank: {$bankName}\n\n"
                . "You can share this number to receive money. Is there anything else I can help you with?"
            );
        }

        if (($result['status'] ?? 0) === 409 && isset($result['data']['account_number'])) {
            $accountNumber = $result['data']['account_number'];
            return BotActionResult::done(
                "You already have an account with us!\n\n"
                . "Account Number: *{$accountNumber}*\n\n"
                . "Is there anything else I can help you with?"
            );
        }

        Log::error('OpenAccountAction: account creation failed', [
            'borrower_id' => $borrower->id,
            'result'      => $result,
        ]);

        return BotActionResult::reply("I wasn't able to open an account right now. Please try again later or contact support.");
    }
}
