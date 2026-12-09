<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use Illuminate\Support\Facades\Log;

class SetTransferLimitAction implements BotActionInterface
{
    public function __construct() {}

    public function execute(BotActionContext $context): BotActionResult
    {
        $session = $context->session;

        if (! $session->borrower_id) {
            return BotActionResult::reply("I need to verify your identity first. Please reply with your *registered email address*.");
        }

        $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
        if (! $borrower) {
            return BotActionResult::reply("I couldn't find your account. Please contact support.");
        }

        $savings = Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrower->id)
            ->whereNotNull('account_number')
            ->where(fn($q) => $q->where('currency', 'NGN')->orWhereNull('currency'))
            ->latest()
            ->first();

        if (! $savings) {
            return BotActionResult::reply("You don't have an active account yet. Type 'open account' to get started.");
        }

        $pending = $session->pending_data ?? [];
        $amount  = isset($pending['amount']) ? (float) $pending['amount'] : null;

        if (! $amount || $amount <= 0) {
            $current = $savings->whatsapp_no_otp_limit !== null
                ? "*₦" . number_format((float) $savings->whatsapp_no_otp_limit, 2) . "*"
                : "not set";

            return BotActionResult::reply("What limit would you like to set? Transfers at or below this amount will be sent instantly without a code.\n\nYour current limit is {$current}.");
        }

        Log::info('SetTransferLimitAction: saving limit', [
            'borrower_id' => $borrower->id,
            'limit'       => $amount,
        ]);

        $savings->whatsapp_no_otp_limit = $amount;
        $savings->save();

        return BotActionResult::done(
            "Done! Your no-OTP transfer limit has been set to *₦" . number_format($amount, 2) . "*.\n\n"
            . "Transfers up to this amount will go through instantly. "
            . "Anything above will still require a confirmation code."
        );
    }
}
