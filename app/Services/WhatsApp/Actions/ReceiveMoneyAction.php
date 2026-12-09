<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\Borrower;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\WhatsApp\QrCodeService;
use App\Services\WhatsApp\SavingsAccountResolver;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Support\Facades\Log;

class ReceiveMoneyAction implements BotActionInterface
{
    public function __construct(
        private QrCodeService          $qr,
        private WhatsAppSender         $sender,
        private SavingsAccountResolver $resolver,
    ) {}

    public function execute(BotActionContext $context): BotActionResult
    {
        $session = $context->session;
        $phone   = $context->identifier;
        $intent  = $context->intentPayload;

        if (! $session->borrower_id) {
            return BotActionResult::reply("I need to know your account first. Are you registered? If yes, please reply with your *registered email address*.");
        }

        $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
        if (! $borrower) {
            return BotActionResult::reply("I couldn't find your account. Please contact support.");
        }

        $rawCurrency = $intent['extracted']['currency'] ?? ($session->pending_data['currency'] ?? null);
        $currency    = SavingsAccountResolver::normalizeCurrency($rawCurrency);
        $savings     = $this->resolver->resolve((int) $borrower->id, $currency);

        if (! $savings) {
            return BotActionResult::reply($this->resolver->noAccountReply((int) $borrower->id, $currency, $borrower->first_name));
        }

        $accountNumber = $savings->account_number;
        $bankName      = $savings->bank_name ?? 'Rex MFBank';
        $accountName   = $savings->account_name ?? trim($borrower->first_name . ' ' . $borrower->last_name);

        $this->sendQrCode($phone, $accountNumber, $accountName, $bankName, $currency);

        $currencyLabel = $currency !== 'NGN' ? " ({$currency})" : '';

        return BotActionResult::reply(
            "Here are your account details, {$borrower->first_name}:\n\n"
            . "Account Name:   *{$accountName}*\n"
            . "Account Number: *{$accountNumber}*\n"
            . "Bank:           *{$bankName}*{$currencyLabel}\n\n"
            . "Share these details or the QR code above to receive money."
        );
    }

    private function sendQrCode(
        string $phone,
        string $accountNumber,
        string $accountName,
        string $bankName,
        string $currency
    ): void {
        try {
            $qr      = $this->qr->generateForAccount($accountNumber, $accountName, $bankName);
            $mediaId = $this->sender->uploadPng($qr['png'], "qr_{$accountNumber}.png");

            if (! $mediaId) {
                Log::warning('ReceiveMoneyAction: QR upload failed', ['identifier' => $phone]);
                return;
            }

            $caption = $currency !== 'NGN'
                ? "Scan to pay {$accountName} ({$currency})"
                : "Scan to pay {$accountName}";

            $sent = $this->sender->sendImageById($phone, $mediaId, $caption);

            if (! $sent) {
                Log::warning('ReceiveMoneyAction: QR image send failed', ['identifier' => $phone]);
            }
        } catch (\Throwable $e) {
            Log::error('ReceiveMoneyAction: QR generation failed', ['error' => $e->getMessage()]);
        }
    }
}
