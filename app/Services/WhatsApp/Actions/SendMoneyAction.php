<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\BotConversation;
use App\Models\Borrower;
use App\Models\Savings;
use App\Services\BankResolverService;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\Bot\Data\BotButtonMessage;
use App\Services\Bot\Data\BotListMessage;
use App\Services\Bot\Enums\BotState;
use App\Services\OutwardTransferService;
use App\Services\VirtualAccounts\VirtualAccountService;
use App\Services\WhatsApp\OtpService;
use App\Services\WhatsApp\SavingsAccountResolver;
use App\Support\SensitiveLogSanitizer;
use Illuminate\Support\Facades\Log;

class SendMoneyAction implements BotActionInterface
{
    public function __construct(
        private VirtualAccountService  $virtualAccounts,
        private OtpService             $otp,
        private SavingsAccountResolver $resolver,
        private BankResolverService    $bankResolver,
        private OutwardTransferService $transferService,
    ) {}

    public function execute(BotActionContext $context): BotActionResult
    {
        $session = $context->session;

        if (! $session->borrower_id) {
            return BotActionResult::transition(
                "I need to verify your identity first. Please reply with your *registered email address*.",
                BotState::AwaitingIdentity,
                $context->pendingAction(),
            );
        }

        $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
        if (! $borrower) {
            return BotActionResult::reply("I couldn't find your account. Please contact support.");
        }

        $kycStatus = strtolower(trim((string) ($borrower->kyc_status ?? 'pending')));
        if (! in_array($kycStatus, ['verified', 'approved', 'active'], true)) {
            return BotActionResult::reply(
                "Your identity verification is pending review. You cannot send money until your KYC is approved. "
                . "Please contact support if you need help."
            );
        }

        // Resolve source account — needed in every phase
        $savings = $this->resolver->resolveForDebit((int) $borrower->id, $context->pendingData());
        if (! $savings) {
            [$text, $buttons, $list] = $this->resolver->disambiguateInteractive((int) $borrower->id, $borrower->first_name);
            if ($list) {
                return BotActionResult::transitionWithList($text, BotState::AwaitingAccountSelection, $list, 'send_money', ['_debit_currency' => 'NGN']);
            }
            if ($buttons) {
                return BotActionResult::transitionWithButtons($text, BotState::AwaitingAccountSelection, $buttons, 'send_money', ['_debit_currency' => 'NGN']);
            }
            return BotActionResult::transition($text, BotState::AwaitingAccountSelection, 'send_money', ['_debit_currency' => 'NGN']);
        }

        $wfStep = $context->workflow?->step ?? 'collecting';

        Log::info('SendMoneyAction: execute', [
            'identifier' => SensitiveLogSanitizer::maskPhone($context->identifier),
            'wf_step'    => $wfStep,
        ]);

        // Post-OTP execution
        if ($wfStep === 'executing') {
            return $this->executeTransfer($session, $borrower, $savings);
        }

        // User confirmed — send OTP or execute directly (below-limit)
        if ($wfStep === 'awaiting_otp') {
            return $this->handlePostConfirmation($session, $borrower, $savings);
        }

        // Default: collect remaining fields and present confirmation summary
        return $this->collectAndConfirm($session, $borrower, $savings);
    }

    // ── Phase helpers ────────────────────────────────────────────────────────────

    private function collectAndConfirm(
        BotConversation $session,
        Borrower        $borrower,
        Savings         $savings,
    ): BotActionResult {
        $pending       = $session->pending_data ?? [];
        $accountNumber = $pending['account_number'] ?? $pending['recipient_account'] ?? null;
        $bankCode      = $pending['bank_code']       ?? null;
        $bankNameHint  = $pending['bank_name']       ?? $pending['recipient_bank'] ?? null;
        $amount        = isset($pending['amount']) ? (float) $pending['amount'] : null;

        if (! $bankCode && $bankNameHint) {
            $bankCode = $this->bankResolver->resolveCode((string) $bankNameHint);
        }

        if (! $accountNumber) {
            return BotActionResult::collect("What is the beneficiary's account number?");
        }
        if (! $bankCode) {
            return $this->askForBank($pending, $bankNameHint);
        }
        if (! $amount || $amount <= 0) {
            return BotActionResult::collect("How much would you like to send?");
        }

        // Require no-OTP limit before any transfer
        $noOtpLimit = $savings->whatsapp_no_otp_limit !== null
            ? (float) $savings->whatsapp_no_otp_limit
            : null;

        if ($noOtpLimit === null) {
            return BotActionResult::transition(
                "Before you can transfer, you need to set your *instant transfer limit* — "
                . "the maximum amount you can send without a confirmation code.\n\n"
                . "What limit would you like? (e.g. *5000* for ₦5,000)",
                BotState::SettingLimit,
                'send_money',
            );
        }

        // Balance check
        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::collect(sprintf(
                "You don't have enough funds. Your balance is *₦%s* but you're trying to send *₦%s*.",
                number_format($balance, 2),
                number_format($amount, 2)
            ));
        }

        // Name enquiry
        Log::info('SendMoneyAction: name enquiry', ['bank_code' => $bankCode, 'borrower_id' => $borrower->id]);

        try {
            $inquiry = $this->virtualAccounts->createRecipient([
                'borrower_id'    => $borrower->id,
                'bank_code'      => $bankCode,
                'account_number' => $accountNumber,
            ]);
        } catch (\Throwable $e) {
            Log::error('SendMoneyAction: name enquiry failed', ['error' => $e->getMessage()]);
            return BotActionResult::collect("I couldn't verify that account right now. Please try again in a moment.");
        }

        if (empty($inquiry['status'])) {
            $msg = $inquiry['message'] ?? 'Account verification failed.';
            return BotActionResult::collect("I couldn't verify that account: {$msg} Please check the details.");
        }

        $data          = $inquiry['data'] ?? [];
        $accountName   = $data['account_name']  ?? 'Unknown';
        $recipientCode = $data['recipient_code'] ?? null;
        $bankName      = $data['bank_name']      ?? $bankCode;

        if (! $recipientCode) {
            return BotActionResult::collect("Account verification failed — no reference returned. Please try again.");
        }

        $summary = "You're about to send *₦" . number_format($amount, 2) . "* to:\n"
                 . "Name: *{$accountName}*\n"
                 . "Bank: *{$bankName}*";

        // Generate a stable reference now so the eventual executeTransfer call is idempotent:
        // the same reference is reused whether the user confirms immediately or after OTP.
        $transferRef = $pending['transfer_reference'] ?? ('TRF-' . strtoupper(\Illuminate\Support\Str::random(16)));

        return BotActionResult::confirmWithButtons('send_money', BotButtonMessage::yesNo($summary), [
            'account_number'   => $accountNumber,
            'bank_code'        => $bankCode,
            'recipient_code'   => $recipientCode,
            'account_name'     => $accountName,
            'bank_name'        => $bankName,
            'amount'           => $amount,
            'transfer_reference' => $transferRef,
        ]);
    }

    private function askForBank(array $pending, ?string $bankNameHint): BotActionResult
    {
        $retries = (int) ($pending['_bank_retries'] ?? 0);
        $hint    = trim((string) ($bankNameHint ?? ''));

        // Hard exit after 2 failed attempts
        if ($retries >= 2) {
            return BotActionResult::failed(
                "I wasn't able to identify the bank after 2 attempts. "
                . "Please try again and include the full bank name in your message, "
                . "e.g. *Send 5000 to Zenith Bank 1234567890*."
            );
        }

        // First ask — no hint yet, just ask plainly
        if ($hint === '') {
            return BotActionResult::collect(
                "Which bank is the beneficiary using?",
                ['_bank_retries' => $retries + 1],
            );
        }

        // Bank name was given but didn't match — show feedback + closest banks
        $similar = $this->bankResolver->findSimilar($hint, 5);

        if (! empty($similar)) {
            $rows = array_map(fn ($b) => [
                'id'    => $b['code'],
                'title' => $b['name'],
            ], $similar);

            $list = new BotListMessage(
                body:        "I couldn't find *\"{$hint}\"* in our bank list. Did you mean one of these?",
                buttonText:  'Choose bank',
                sections:    [['title' => 'Suggested banks', 'rows' => $rows]],
            );

            return BotActionResult::selectFrom('bank_code', $list, ['_bank_retries' => $retries + 1]);
        }

        // Similar search returned nothing (empty CSV?) — plain text fallback
        return BotActionResult::collect(
            "I couldn't find *\"{$hint}\"*. Please try the full bank name, e.g. *Zenith Bank* or *GTBank*.",
            ['_bank_retries' => $retries + 1],
        );
    }

    private function handlePostConfirmation(
        BotConversation $session,
        Borrower        $borrower,
        Savings         $savings,
    ): BotActionResult {
        $pending    = $session->pending_data ?? [];
        $amount     = (float) ($pending['amount'] ?? 0);
        $noOtpLimit = $savings->whatsapp_no_otp_limit !== null
            ? (float) $savings->whatsapp_no_otp_limit
            : 0.0;

        // Below no-OTP limit — execute directly without OTP
        if ($amount > 0 && $amount <= $noOtpLimit) {
            Log::info('SendMoneyAction: below no-OTP limit, executing directly', [
                'amount'       => $amount,
                'no_otp_limit' => $noOtpLimit,
            ]);
            return $this->executeTransfer($session, $borrower, $savings);
        }

        // Above limit — gate behind OTP
        $this->otp->generateAndSend($borrower, 'send_money');
        $maskedEmail = SensitiveLogSanitizer::maskEmail($borrower->email);

        Log::info('SendMoneyAction: OTP sent', [
            'identifier' => SensitiveLogSanitizer::maskPhone($borrower->phone ?? ''),
            'amount'     => $amount,
        ]);

        return BotActionResult::awaitOtp(
            "This transfer of *₦" . number_format($amount, 2) . "* exceeds your instant limit of "
            . "*₦" . number_format($noOtpLimit, 2) . "*.\n\n"
            . "A 6-digit code has been sent to *{$maskedEmail}*. "
            . "Share the code here to confirm, or type *cancel* to abort.",
            'send_money',
        );
    }

    private function executeTransfer(
        BotConversation $session,
        Borrower        $borrower,
        Savings         $savings,
    ): BotActionResult {
        $pending       = $session->pending_data ?? [];
        $amount        = (float) ($pending['amount']   ?? 0);
        $recipientCode = $pending['recipient_code']     ?? null;
        $accountName   = $pending['account_name']       ?? 'beneficiary';
        $bankName      = $pending['bank_name']          ?? '';
        $transferRef   = $pending['transfer_reference'] ?? null;

        if (! $recipientCode || $amount <= 0) {
            return BotActionResult::failed("Something went wrong — transfer details are missing. Please start again.");
        }

        try {
            $result = $this->transferService->execute(
                $savings,
                $borrower,
                $recipientCode,
                $amount,
                "Transfer to {$accountName}",
                $transferRef,
                [
                    'name'    => $accountName,
                    'account' => $pending['account_number'] ?? null,
                    'bank'    => $bankName ?: null,
                ],
            );
        } catch (\Throwable $e) {
            Log::error('SendMoneyAction: transfer failed', [
                'error'       => $e->getMessage(),
                'borrower_id' => $borrower->id,
            ]);
            return BotActionResult::failed("Transfer failed: " . $e->getMessage() . " Please try again or contact support.");
        }

        return BotActionResult::done(
            "Transfer successful! *₦" . number_format($amount, 2) . "* has been sent to *{$accountName}* ({$bankName}).\n\n"
            . "Your new balance is *₦" . number_format($result['new_balance'], 2) . "*.\n"
            . ($result['reference'] ? "Reference: {$result['reference']}" : '')
        );
    }

}
