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

class QrCodeAction implements BotActionInterface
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
            return BotActionResult::reply("I need to find your account first. Please reply with your *registered email address*.");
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
        $currencyLabel = $currency !== 'NGN' ? " ({$currency})" : '';
        $caption       = "QR Code — {$accountName}{$currencyLabel} | {$accountNumber}";

        try {
            $qr      = $this->qr->generateForAccount($accountNumber, $accountName, $bankName);
            $mediaId = $this->sender->uploadPng($qr['png'], "qr_{$accountNumber}.png");

            if (! $mediaId) {
                Log::warning('QrCodeAction: QR upload failed', ['identifier' => $phone]);
                return BotActionResult::reply(
                    "I generated your QR code but couldn't send the image. "
                    . "Your {$currency} account number is *{$accountNumber}* ({$bankName})."
                );
            }

            $sent = $this->sender->sendImageById($phone, $mediaId, $caption);

            if (! $sent) {
                Log::warning('QrCodeAction: image send failed', ['identifier' => $phone]);
                return BotActionResult::reply(
                    "I generated your QR code but couldn't send the image. "
                    . "Your {$currency} account number is *{$accountNumber}* ({$bankName})."
                );
            }
        } catch (\Throwable $e) {
            Log::error('QrCodeAction: generation failed', ['error' => $e->getMessage()]);
            return BotActionResult::reply(
                "I wasn't able to generate your QR code right now. "
                . "Your {$currency} account number is *{$accountNumber}* ({$bankName})."
            );
        }

        return BotActionResult::reply(
            "Here's your {$currency} QR code for scan-to-pay, {$borrower->first_name}! "
            . "Anyone can scan it to send money directly to your account (*{$accountNumber}*)."
        );
    }
}
