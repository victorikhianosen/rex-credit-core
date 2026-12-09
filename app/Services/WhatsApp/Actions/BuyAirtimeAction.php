<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\AccountGlMapping;
use App\Models\BillProvider;
use App\Models\BotConversation;
use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Bills\BillProviderBalanceService;
use App\Services\Bills\BillsService;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\Bot\Data\BotButtonMessage;
use App\Services\Bot\Data\BotListMessage;
use App\Services\Bot\Enums\BotState;
use App\Services\SavingsLedgerService;
use App\Services\WhatsApp\OtpService;
use App\Services\WhatsApp\SavingsAccountResolver;
use App\Support\SensitiveLogSanitizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BuyAirtimeAction implements BotActionInterface
{
    public function __construct(
        private BillsService               $bills,
        private BillProviderBalanceService $providerBalances,
        private OtpService                 $otp,
        private SavingsAccountResolver     $resolver,
    ) {}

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

        $savings = $this->resolver->resolveForDebit((int) $borrower->id, $context->pendingData());
        if (! $savings) {
            [$text, $buttons, $list] = $this->resolver->disambiguateInteractive((int) $borrower->id, $borrower->first_name);
            if ($list) {
                return BotActionResult::transitionWithList($text, BotState::AwaitingAccountSelection, $list, 'buy_airtime', ['_debit_currency' => 'NGN']);
            }
            if ($buttons) {
                return BotActionResult::transitionWithButtons($text, BotState::AwaitingAccountSelection, $buttons, 'buy_airtime', ['_debit_currency' => 'NGN']);
            }
            return BotActionResult::transition($text, BotState::AwaitingAccountSelection, 'buy_airtime', ['_debit_currency' => 'NGN']);
        }

        $wfStep = $context->workflow?->step ?? 'collecting';

        Log::info('BuyAirtimeAction: execute', [
            'identifier' => SensitiveLogSanitizer::maskPhone($context->identifier),
            'wf_step'    => $wfStep,
        ]);

        if ($wfStep === 'executing') {
            return $this->executeAirtime($session, $borrower, $savings);
        }

        if ($wfStep === 'awaiting_otp') {
            return $this->handlePostConfirmation($session, $borrower);
        }

        return $this->collectAndConfirm($session, $savings);
    }

    // ── Phase helpers ────────────────────────────────────────────────────────────

    private function collectAndConfirm(BotConversation $session, Savings $savings): BotActionResult
    {
        $pending        = $session->pending_data ?? [];
        $recipientPhone = $pending['phone_number'] ?? null;
        $network        = isset($pending['network']) ? strtolower($pending['network']) : null;
        $amount         = isset($pending['amount']) ? (float) $pending['amount'] : null;

        if (! $recipientPhone) {
            $retries = (int) ($pending['_phone_retries'] ?? 0);
            if ($retries >= 2) {
                return BotActionResult::failed(
                    "I wasn't able to get the recipient phone number after 2 attempts. Please try again."
                );
            }
            return BotActionResult::collect(
                "What phone number should receive the airtime?",
                ['_phone_retries' => $retries + 1],
            );
        }

        $updates = [];
        if (! $network) {
            $network = $this->detectNetwork($recipientPhone);
            if (! $network) {
                return BotActionResult::selectFrom('network', new BotListMessage(
                    body:       "Which network is *{$recipientPhone}* on?",
                    buttonText: 'Select Network',
                    sections:   [[
                        'title' => 'Mobile Networks',
                        'rows'  => [
                            ['id' => 'mtn',     'title' => 'MTN',     'description' => '0803, 0806, 0810, 0813, 0814...'],
                            ['id' => 'airtel',  'title' => 'Airtel',  'description' => '0802, 0808, 0812, 0902, 0907...'],
                            ['id' => 'glo',     'title' => 'Glo',     'description' => '0805, 0807, 0811, 0815, 0905...'],
                            ['id' => '9mobile', 'title' => '9mobile', 'description' => '0809, 0817, 0818, 0909, 0908...'],
                        ],
                    ]],
                ), ['phone_number' => $recipientPhone]);
            }
            $updates['network'] = $network;
        }

        if (! $amount || $amount < 50) {
            return BotActionResult::collect(
                "How much airtime would you like to buy? (minimum ₦50)",
                $updates,
            );
        }

        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::collect(sprintf(
                "You don't have enough funds. Your balance is *₦%s* but you're trying to buy *₦%s* airtime.",
                number_format($balance, 2),
                number_format($amount, 2)
            ));
        }

        $networkLabel = strtoupper($network);
        $summary = "You're about to buy *₦" . number_format($amount, 2) . "* {$networkLabel} airtime\n"
                 . "For: *{$recipientPhone}*";

        return BotActionResult::confirmWithButtons('buy_airtime', BotButtonMessage::yesNo($summary), array_merge($updates, [
            'phone_number' => $recipientPhone,
            'network'      => $network,
            'amount'       => $amount,
        ]));
    }

    private function handlePostConfirmation(BotConversation $session, Borrower $borrower): BotActionResult
    {
        $pending      = $session->pending_data ?? [];
        $amount       = isset($pending['amount']) ? (float) $pending['amount'] : 0;
        $network      = strtoupper($pending['network'] ?? '');
        $phone        = $pending['phone_number'] ?? '';

        $this->otp->generateAndSend($borrower, 'buy_airtime');
        $maskedEmail = SensitiveLogSanitizer::maskEmail($borrower->email);

        Log::info('BuyAirtimeAction: OTP sent', [
            'identifier' => SensitiveLogSanitizer::maskPhone($borrower->phone ?? ''),
        ]);

        return BotActionResult::awaitOtp(
            "A 6-digit code has been sent to *{$maskedEmail}*. "
            . "Enter the code to confirm your *₦" . number_format($amount, 2) . "* {$network} airtime for *{$phone}*, "
            . "or type *cancel* to abort.",
            'buy_airtime',
        );
    }

    private function executeAirtime(
        BotConversation $session,
        Borrower        $borrower,
        Savings         $savings,
    ): BotActionResult {
        $pending        = $session->pending_data ?? [];
        $recipientPhone = $pending['phone_number'] ?? null;
        $network        = $pending['network']       ?? null;
        $amount         = (float) ($pending['amount'] ?? 0);

        if (! $recipientPhone || ! $network || $amount <= 0) {
            return BotActionResult::failed("Something went wrong — airtime details are missing. Please start again.");
        }

        $savings->refresh();
        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::failed("Your balance (*₦" . number_format($balance, 2) . "*) is now insufficient.");
        }

        try {
            $newBalance = DB::transaction(function () use ($savings, $amount, $recipientPhone, $network, $borrower) {
                [$activeProvider, $mapping] = $this->resolveBillingContext();

                if ((float) $activeProvider->balance < $amount) {
                    throw new \RuntimeException('This service is not available at the moment. Please try again later.');
                }

                $response = $this->bills->buy_airtime([
                    'phone'   => $recipientPhone,
                    'network' => strtolower($network),
                    'amount'  => $amount,
                ]);

                Log::info('BuyAirtimeAction: API response', ['response' => $response]);

                $status = (string) ($response['status'] ?? '');
                if ($status !== '2000' && strtolower($response['response'] ?? '') !== 'success') {
                    throw new \RuntimeException($response['message'] ?? 'Airtime purchase failed.');
                }

                $ref = $response['referenceNumber'] ?? $response['customer_reference'] ?? ('WA-AIR-' . strtoupper(Str::random(8)));

                app(SavingsLedgerService::class)->postBatch([
                    [
                        'savings_id'       => $savings->id,
                        'borrower_id'      => $savings->borrower_id,
                        'direction'        => 'debit',
                        'amount'           => $amount,
                        'transaction_date' => now()->toDateString(),
                        'transaction_time' => now()->toTimeString(),
                        'description'      => "Airtime purchase — {$recipientPhone} (" . strtoupper($network) . ")",
                        'narration'        => "Airtime recharge for {$recipientPhone}",
                        'reference'        => $ref,
                        'company_id'       => $savings->company_id,
                        'branch_id'        => $savings->branch_id,
                        'link_id'          => $savings->id,
                        'link_type'        => 'savings',
                        'second_leg_coa_id'=> (int) $mapping->control_gl,
                        'apply_holds'      => false,
                        'status_id'        => 'successful',
                        'data'             => $response,
                    ],
                ], [
                    'batch_ref'        => $ref,
                    'now'              => now()->toDateTimeString(),
                    'skip_transaction' => false,
                ]);

                $this->providerBalances->recordSuccessfulPurchase($activeProvider, $amount, $this->bills);

                $savings->refresh();
                return (float) $savings->available_balance;
            });
        } catch (\Throwable $e) {
            Log::error('BuyAirtimeAction: failed', ['error' => $e->getMessage(), 'borrower_id' => $borrower->id]);
            return BotActionResult::failed("Airtime purchase failed: " . $e->getMessage() . " Please try again.");
        }

        return BotActionResult::done(
            "Done! *₦" . number_format($amount, 2) . "* airtime has been sent to *{$recipientPhone}*. "
            . "Your new balance is *₦" . number_format($newBalance, 2) . "*."
        );
    }

    // ── Private helpers ──────────────────────────────────────────────────────────

    private function detectNetwork(string $phone): ?string
    {
        $digits = preg_replace('/^\+?234/', '0', $phone);
        $prefix = substr($digits, 0, 4);

        $mtn     = ['0703', '0706', '0803', '0806', '0810', '0813', '0814', '0816', '0903', '0906', '0913', '0916'];
        $airtel  = ['0701', '0708', '0802', '0808', '0812', '0902', '0907', '0901', '0904', '0912'];
        $glo     = ['0705', '0805', '0807', '0811', '0815', '0905', '0915'];
        $mobile9 = ['0809', '0817', '0818', '0909', '0908'];

        if (in_array($prefix, $mtn))     return 'mtn';
        if (in_array($prefix, $airtel))  return 'airtel';
        if (in_array($prefix, $glo))     return 'glo';
        if (in_array($prefix, $mobile9)) return '9mobile';

        return null;
    }

    private function resolveBillingContext(): array
    {
        $providerName   = config('bills.default');
        $activeProvider = BillProvider::where('name', $providerName)->first();

        if (! $activeProvider) {
            throw new \RuntimeException("No Bill provider record found for '{$providerName}'.");
        }

        $mapping = AccountGlMapping::where('product_type', 'bills_payment')
            ->where('product_id', $activeProvider->id)
            ->first();

        if (! $mapping || ! $mapping->control_gl) {
            throw new \RuntimeException('No GL mapping found for the active bill provider.');
        }

        return [$activeProvider, $mapping];
    }
}
