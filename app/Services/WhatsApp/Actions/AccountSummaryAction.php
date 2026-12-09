<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\Borrower;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\SavingsAccountService;
use App\Services\WhatsApp\SavingsAccountResolver;
use Illuminate\Support\Facades\Log;

class AccountSummaryAction implements BotActionInterface
{
    public function __construct(
        private SavingsAccountResolver $resolver,
        private SavingsAccountService  $savingsAccountService,
    ) {}

    public function execute(BotActionContext $context): BotActionResult
    {
        $session = $context->session;

        if (! $session->borrower_id) {
            return BotActionResult::reply("I need to know your account first. Are you registered? If yes, say *hi* so I can look you up.");
        }

        $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
        if (! $borrower) {
            return BotActionResult::reply("I couldn't find your account. Please contact support.");
        }

        $extracted   = $context->intentPayload['extracted'] ?? [];
        $pendingData = $session->pending_data ?? [];

        $hasAccountRef = ! empty($extracted['account_label'])
                      || ! empty($pendingData['account_label'])
                      || ! empty($extracted['currency'])
                      || ! empty($pendingData['currency']);

        if ($hasAccountRef) {
            $rawCurrency = $extracted['currency'] ?? ($pendingData['currency'] ?? null);
            $currency    = SavingsAccountResolver::normalizeCurrency($rawCurrency);
            $savings     = $this->resolver->resolveForDebit((int) $borrower->id, array_merge($pendingData, $extracted), $currency);

            if ($savings) {
                $symbol  = SavingsAccountResolver::symbol(strtoupper($savings->currency ?? 'NGN'));
                $balance = number_format((float) $savings->available_balance, 2);
                $label   = $savings->wa_label ?: strtoupper($savings->currency ?? 'NGN');
                return BotActionResult::reply("Your *{$label}* available balance is *{$symbol}{$balance}*.");
            }
        }

        $savingsIds = $this->resolver->allSavingsIds((int) $borrower->id);

        if (empty($savingsIds)) {
            return $this->createAndShowAccount($borrower);
        }

        return BotActionResult::reply($this->resolver->allBalancesReply((int) $borrower->id, $borrower->first_name));
    }

    private function createAndShowAccount(Borrower $borrower): BotActionResult
    {
        if ($borrower->status !== 'active') {
            return BotActionResult::reply(
                "You don't have an account number yet, {$borrower->first_name}. "
                . "Please complete your registration first."
            );
        }

        if (empty($borrower->first_name) || empty($borrower->last_name) || empty($borrower->phone)) {
            Log::warning('AccountSummaryAction: borrower missing required fields for account creation', [
                'borrower_id' => $borrower->id,
            ]);
            return BotActionResult::reply(
                "I couldn't set up your account number because some of your profile details are missing. "
                . "Please contact support."
            );
        }

        $result = $this->savingsAccountService->createSavingsAccount([
            'borrower_id'  => $borrower->id,
            'first_name'   => $borrower->first_name,
            'last_name'    => $borrower->last_name,
            'account_name' => trim($borrower->first_name . ' ' . $borrower->last_name),
            'account_type' => 'individual',
            'company_id'   => (int) ($borrower->company_id ?? config('app.company_id', 9)),
            'branch_id'    => (int) ($borrower->branch_id  ?? 1),
            'phone'        => $borrower->phone,
            'email'        => $borrower->email,
        ], true);

        if ($result['ok'] ?? false) {
            $data          = $result['data'];
            $accountNumber = $data['account_number'] ?? 'N/A';
            $bankName      = $data['bank_name']      ?? 'Rex MFBank';

            return BotActionResult::reply(
                "Great news, {$borrower->first_name}! Your account number has been set up.\n\n"
                . "Account Number: *{$accountNumber}*\n"
                . "Bank: *{$bankName}*\n\n"
                . "You can share this number to receive money. Is there anything else I can help you with?"
            );
        }

        if (($result['status'] ?? 0) === 409 && isset($result['data']['account_number'])) {
            $accountNumber = $result['data']['account_number'];
            return BotActionResult::reply(
                "Here's your account, {$borrower->first_name}!\n\n"
                . "Account Number: *{$accountNumber}*\n\n"
                . "Is there anything else I can help you with?"
            );
        }

        Log::error('AccountSummaryAction: auto account creation failed', ['borrower_id' => $borrower->id]);

        return BotActionResult::reply(
            "You don't have an account number yet, {$borrower->first_name}. "
            . "I tried to create one but ran into an issue. Please type *open account* or contact support."
        );
    }
}
