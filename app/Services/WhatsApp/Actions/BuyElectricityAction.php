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

class BuyElectricityAction implements BotActionInterface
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

        $savings = $this->resolver->resolveForDebit((int) $borrower->id, $context->pendingData());
        if (! $savings) {
            [$text, $buttons, $list] = $this->resolver->disambiguateInteractive((int) $borrower->id, $borrower->first_name);
            if ($list) {
                return BotActionResult::transitionWithList($text, BotState::AwaitingAccountSelection, $list, 'buy_electricity', ['_debit_currency' => 'NGN']);
            }
            if ($buttons) {
                return BotActionResult::transitionWithButtons($text, BotState::AwaitingAccountSelection, $buttons, 'buy_electricity', ['_debit_currency' => 'NGN']);
            }
            return BotActionResult::transition($text, BotState::AwaitingAccountSelection, 'buy_electricity', ['_debit_currency' => 'NGN']);
        }

        $wfStep = $context->workflow?->step ?? 'collecting';

        Log::info('BuyElectricityAction: execute', [
            'identifier' => SensitiveLogSanitizer::maskPhone($context->identifier),
            'wf_step'    => $wfStep,
        ]);

        if ($wfStep === 'executing') {
            return $this->executeElectricity($session, $savings);
        }

        if ($wfStep === 'awaiting_otp') {
            return $this->handlePostConfirmation($session, $borrower);
        }

        return $this->collectAndConfirm($context, $borrower, $savings);
    }

    // ── Phase helpers ────────────────────────────────────────────────────────────

    private function collectAndConfirm(
        BotActionContext $context,
        Borrower         $borrower,
        Savings          $savings,
    ): BotActionResult {
        $session      = $context->session;
        $pending      = $session->pending_data ?? [];
        $rawText      = trim($context->text ?? '');
        $rawDigits    = preg_replace('/[^0-9]/', '', $rawText);
        $isBareDigits = $rawText !== '' && $rawText === $rawDigits;
        $digitLen     = strlen($rawDigits);
        $updates      = [];

        $meterNumber = $pending['meter_number'] ?? null;
        $meterType   = $pending['meter_type']   ?? 'PREPAID';
        $phone       = $borrower->phone;                          // always from account — never ask the user
        $amount      = isset($pending['amount']) ? (float) $pending['amount'] : null;

        // ── Field-shape heuristics ────────────────────────────────────────────
        // Observed meter-number formats:
        //   • 11 digits, does NOT start with '0'  (e.g. 45056955029, 43901732792)
        //   • 13 digits, may start with '0'        (e.g. 0125213062883)
        // Nigerian phone numbers: always 11 digits starting with '0'.
        //
        // Rule: a bare 11–13 digit string is a meter number UNLESS it is exactly
        // 11 digits AND starts with '0' (in which case it is a phone number).
        //
        // When the bot asks for the meter number, AI sometimes copies the digit
        // string into both `meter_number` AND `amount`, overwriting the confirmed
        // amount.  Detect and correct that here before any field check.
        $isMeterShaped = $isBareDigits && $digitLen >= 11 && $digitLen <= 13
            && ! ($digitLen === 11 && str_starts_with($rawDigits, '0'));

        if ($isMeterShaped && ! $meterNumber) {
            $meterNumber             = $rawDigits;
            $updates['meter_number'] = $rawDigits;
        }

        // If AI put the meter-number value into `amount`, clear it so we can re-collect.
        // Any amount >= ₦1,000,000 is also unconditionally rejected — no realistic top-up
        // is that large, and it's the telltale sign of a meter number misrouted to amount.
        if ($amount !== null && $amount >= 1_000_000) {
            $amount            = null;
            $updates['amount'] = null;
        }

        if (! $meterNumber) {
            $retries = (int) ($pending['_meter_retries'] ?? 0);
            if ($retries >= 2) {
                return BotActionResult::failed(
                    "I wasn't able to get your meter number after 2 attempts. Please try again."
                );
            }
            $hint = ($isBareDigits && $digitLen === 11 && str_starts_with($rawDigits, '0'))
                ? "That looks like a phone number. Please send the *11–13 digit meter number* from your electricity bill."
                : "What's the meter number you'd like to recharge?";
            $updates['_meter_retries'] = $retries + 1;
            return BotActionResult::collect($hint, $updates);
        }

        if (! $amount || $amount < 1000) {
            return BotActionResult::collect("How much would you like to recharge? (minimum ₦1,000)", $updates);
        }

        // Resolve disco: validate/normalize whatever OpenAI extracted against the actual provider list.
        // OpenAI may return "Abuja Electricity" instead of the required code "AEDC", so we always
        // run it through resolveDiscoFromInput. If it can't be mapped, treat it as missing.
        $rawDisco = $pending['disco'] ?? $pending['service_type'] ?? null;
        $disco    = $rawDisco !== null
            ? $this->resolveDiscoFromInput(strtolower(trim((string) $rawDisco)), [])
            : null;

        // Provider selection — show interactive list on first pass, resolve on subsequent passes
        if (! $disco) {
            $options = $pending['_disco_options'] ?? null;

            if ($options) {
                $raw      = strtolower(trim($context->text ?? ''));
                $resolved = $this->resolveDiscoFromInput($raw, $options);
                if ($resolved) {
                    $disco = $resolved;
                } else {
                    return BotActionResult::collect(
                        "Please choose from the list or type a provider code directly.",
                        $updates,
                    );
                }
            } else {
                [$options, $providerList] = $this->buildProviderList();
                return BotActionResult::selectFrom('disco', $providerList, array_merge($updates, ['_disco_options' => $options]));
            }
        }

        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::collect(sprintf(
                "You don't have enough funds. Your balance is *₦%s* but you need *₦%s*.",
                number_format($balance, 2),
                number_format($amount, 2)
            ));
        }

        // Verify meter before presenting confirmation
        Log::info('BuyElectricityAction: verifying meter', [
            'disco'      => $disco,
            'meter_type' => $meterType,
        ]);

        try {
            $lookup = $this->bills->name_lookup([
                'meter_number'   => $meterNumber,
                'account_number' => $meterNumber,
                'service_type'   => $disco,
                'disco'          => $disco,
                'meter_type'     => $meterType,
                'type'           => 'electricity',
            ]);
        } catch (\Throwable $e) {
            Log::error('BuyElectricityAction: meter lookup failed', ['error' => $e->getMessage()]);
            return BotActionResult::collect(
                "I couldn't verify that meter number right now. Please check the number and try again.",
                $updates,
            );
        }

        Log::info('BuyElectricityAction: meter lookup result', ['result' => $lookup]);

        if (strtolower($lookup['status'] ?? '') !== 'success') {
            return BotActionResult::collect(
                "Meter verification failed: " . ($lookup['message'] ?? 'invalid meter number') . ". Please check and try again.",
                $updates,
            );
        }

        $customerName    = $lookup['data']['customerName']    ?? 'Unknown';
        $customerAddress = $lookup['data']['customerAddress'] ?? null;
        $minAmount       = $lookup['data']['minimumAmount']   ?? null;

        if ($minAmount && $amount < (float) $minAmount) {
            return BotActionResult::collect(
                "The minimum recharge amount for this meter is *₦" . number_format((float) $minAmount, 2) . "*. "
                . "Please provide a higher amount.",
                $updates,
            );
        }

        $addressLine = $customerAddress ? "\nAddress: *{$customerAddress}*" : '';
        $summary     = "Meter verified! ✅\n\n"
                     . "Customer: *{$customerName}*{$addressLine}\n"
                     . "Meter:    *{$meterNumber}* ({$meterType})\n"
                     . "Disco:    *" . strtoupper($disco) . "*\n"
                     . "Amount:   *₦" . number_format($amount, 2) . "*";

        return BotActionResult::confirmWithButtons('buy_electricity', BotButtonMessage::yesNo($summary), array_merge($updates, [
            'meter_number'     => $meterNumber,
            'disco'            => $disco,
            'service_type'     => $disco,
            'meter_type'       => $meterType,
            'phone'            => $phone,
            'amount'           => $amount,
            'customer_name'    => $customerName,
            'customer_address' => $customerAddress,
        ]));
    }

    private function handlePostConfirmation(BotConversation $session, Borrower $borrower): BotActionResult
    {
        $pending     = $session->pending_data ?? [];
        $amount      = isset($pending['amount']) ? (float) $pending['amount'] : 0;
        $meterNumber = $pending['meter_number'] ?? '';
        $disco       = strtoupper($pending['disco'] ?? '');

        $this->otp->generateAndSend($borrower, 'buy_electricity');
        $maskedEmail = SensitiveLogSanitizer::maskEmail($borrower->email);

        Log::info('BuyElectricityAction: OTP sent', [
            'identifier' => SensitiveLogSanitizer::maskPhone($borrower->phone ?? ''),
        ]);

        return BotActionResult::awaitOtp(
            "A 6-digit code has been sent to *{$maskedEmail}*. "
            . "Enter the code to confirm *₦" . number_format($amount, 2) . "* electricity for meter *{$meterNumber}* ({$disco}), "
            . "or type *cancel* to abort.",
            'buy_electricity',
        );
    }

    private function executeElectricity(BotConversation $session, Savings $savings): BotActionResult
    {
        $pending     = $session->pending_data ?? [];
        $meterNumber = $pending['meter_number'] ?? null;
        $disco       = $pending['disco']        ?? null;
        $meterType   = $pending['meter_type']   ?? 'PREPAID';
        $phone       = $pending['phone']        ?? '';
        $amount      = (float) ($pending['amount'] ?? 0);

        if (! $meterNumber || ! $disco || $amount <= 0) {
            return BotActionResult::failed("Something went wrong — electricity details are missing. Please start again.");
        }

        $savings->refresh();
        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::failed("Your balance (*₦" . number_format($balance, 2) . "*) is now insufficient.");
        }

        Log::info('BuyElectricityAction: executing vend', ['disco' => $disco, 'amount' => $amount]);

        try {
            $result = DB::transaction(function () use ($savings, $amount, $meterNumber, $disco, $meterType, $phone, $pending) {
                [$activeProvider, $mapping] = $this->resolveBillingContext();

                $response = $this->bills->buy_electricity([
                    'meter_number' => $meterNumber,
                    'disco'        => $disco,
                    'meter_type'   => $meterType,
                    'phone'        => $phone,
                    'amount'       => $amount,
                    'name'         => $pending['customer_name'] ?? null,
                    'order_id'     => 'WA-ELC-' . time() . rand(10, 99),
                ]);

                Log::info('BuyElectricityAction: vend response', ['response' => $response]);

                if (($response['status'] ?? '') !== 'success') {
                    throw new \RuntimeException($response['message'] ?? 'Electricity purchase failed.');
                }

                $ref = $response['data']['transaction_reference']
                    ?? $response['data']['order_id']
                    ?? ('WA-ELC-' . strtoupper(Str::random(8)));

                app(SavingsLedgerService::class)->postBatch([
                    [
                        'savings_id'       => $savings->id,
                        'borrower_id'      => $savings->borrower_id,
                        'direction'        => 'debit',
                        'amount'           => $amount,
                        'transaction_date' => now()->toDateString(),
                        'transaction_time' => now()->toTimeString(),
                        'description'      => "Electricity — {$meterNumber} (" . strtoupper($disco) . ")",
                        'narration'        => "Electricity recharge for meter {$meterNumber}",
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
                return [
                    'new_balance' => (float) $savings->available_balance,
                    'token'       => $response['data']['token'] ?? null,
                    'units'       => $response['data']['units'] ?? null,
                ];
            });
        } catch (\Throwable $e) {
            Log::error('BuyElectricityAction: vend failed', ['error' => $e->getMessage()]);
            return BotActionResult::failed("Electricity purchase failed: " . $e->getMessage() . " Please try again.");
        }

        $tokenLine = $result['token'] ? "\nToken:   *{$result['token']}*" : '';
        $unitsLine = $result['units'] ? "\nUnits:   *{$result['units']} kWh*" : '';

        return BotActionResult::done(
            "Done! ✅ Electricity purchased successfully.\n\n"
            . "Meter:    *{$meterNumber}*{$tokenLine}{$unitsLine}\n"
            . "Amount:   *₦" . number_format($amount, 2) . "*\n"
            . "Balance:  *₦" . number_format($result['new_balance'], 2) . "*"
        );
    }

    // ── Provider list helpers ────────────────────────────────────────────────────

    /**
     * Fetch electricity providers and return [options_map, BotListMessage].
     * options_map: ["AEDC" => "AEDC", "EKEDC" => "EKEDC", ...] keyed by code for resolveDiscoFromInput.
     * Row IDs in the list are the provider codes so a list-tap resolves directly via selectFrom fast-path.
     */
    private function buildProviderList(): array
    {
        $plans     = $this->bills->electricity_plans();
        $providers = $plans['data'] ?? [];

        $options = [];
        $rows    = [];

        foreach ($providers as $p) {
            $code = $p['code'] ?? '';
            $name = $p['name'] ?? $code;
            if ($code === '') continue;
            $options[$code] = $code;
            $rows[]         = ['id' => $code, 'title' => $name, 'description' => "Code: {$code}"];
        }

        $list = new BotListMessage(
            body:       "Which electricity provider?",
            buttonText: 'Select Provider',
            sections:   [['title' => 'Electricity Providers', 'rows' => $rows]],
        );

        return [$options, $list];
    }

    /**
     * Resolve raw user input to a provider code using the stored options map.
     * Accepts: "1", "AEDC", "Abuja", "abuja electricity", etc.
     */
    private function resolveDiscoFromInput(string $raw, array $options): ?string
    {
        if ($raw === '') {
            return null;
        }

        // Numeric selection
        if (isset($options[$raw])) {
            return $options[$raw];
        }

        $upper = strtoupper($raw);

        // Exact code match against option values
        foreach ($options as $code) {
            if (strtoupper($code) === $upper) {
                return $code;
            }
        }

        // Partial name match against known provider names from electricity_plans
        $plans     = $this->bills->electricity_plans();
        $providers = $plans['data'] ?? [];
        foreach ($providers as $p) {
            $code = $p['code'] ?? '';
            $name = strtolower($p['name'] ?? '');
            if ($code === '' || $name === '') {
                continue;
            }
            if (str_contains($name, $raw) || str_contains($raw, $name)
                || strtoupper($code) === $upper) {
                return $code;
            }
        }

        return null;
    }

    // ── Private helpers ──────────────────────────────────────────────────────────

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
