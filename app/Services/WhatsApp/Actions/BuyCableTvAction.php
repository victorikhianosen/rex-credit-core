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

class BuyCableTvAction implements BotActionInterface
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
                return BotActionResult::transitionWithList($text, BotState::AwaitingAccountSelection, $list, 'buy_cable_tv', ['_debit_currency' => 'NGN']);
            }
            if ($buttons) {
                return BotActionResult::transitionWithButtons($text, BotState::AwaitingAccountSelection, $buttons, 'buy_cable_tv', ['_debit_currency' => 'NGN']);
            }
            return BotActionResult::transition($text, BotState::AwaitingAccountSelection, 'buy_cable_tv', ['_debit_currency' => 'NGN']);
        }

        $wfStep = $context->workflow?->step ?? 'collecting';

        Log::info('BuyCableTvAction: execute', [
            'identifier' => SensitiveLogSanitizer::maskPhone($context->identifier),
            'wf_step'    => $wfStep,
        ]);

        if ($wfStep === 'executing') {
            return $this->executeCable($session, $savings);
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
        $session  = $context->session;
        $pending  = $session->pending_data ?? [];
        $rawText  = trim($context->text ?? '');
        $updates  = [];

        $smartcard   = $pending['smartcard_number'] ?? null;
        $disco       = isset($pending['disco']) ? strtoupper($pending['disco']) : null;
        $tariffClass = $pending['tariff_class'] ?? $pending['package_code'] ?? null;
        $amount      = isset($pending['amount']) ? (float) $pending['amount'] : null;
        $phone       = $borrower->phone;  // always from account — never ask the user

        if (! $smartcard) {
            $retries = (int) ($pending['_smartcard_retries'] ?? 0);
            if ($retries >= 2) {
                return BotActionResult::failed(
                    "I wasn't able to get your smartcard/IUC number after 2 attempts. Please try again."
                );
            }
            return BotActionResult::collect(
                "What's your smartcard/IUC number?",
                ['_smartcard_retries' => $retries + 1],
            );
        }

        if (! $disco || ! in_array($disco, ['DSTV', 'GOTV', 'STARTIMES'])) {
            return BotActionResult::selectFrom('disco', new BotListMessage(
                body:       "Which cable TV provider?",
                buttonText: 'Select Provider',
                sections:   [[
                    'title' => 'Cable TV Providers',
                    'rows'  => [
                        ['id' => 'DSTV',      'title' => 'DSTV',      'description' => 'DStv subscription renewal'],
                        ['id' => 'GOTV',      'title' => 'GOtv',      'description' => 'GOtv subscription renewal'],
                        ['id' => 'STARTIMES', 'title' => 'Startimes', 'description' => 'StarTimes subscription renewal'],
                    ],
                ]],
            ));
        }

        // ── Package selection ────────────────────────────────────────────────
        // Always show the list on the first pass; on subsequent passes resolve
        // the user's selection from the stored options map (same pattern as BuyData).
        // Amount is auto-set from the plan price — never ask the user separately.
        if (! $tariffClass) {
            $packageOptions = $pending['_package_options'] ?? null;

            if ($packageOptions) {
                $rawNum   = trim(preg_replace('/[^0-9]/', '', $rawText));
                $resolved = null;

                if ($rawNum !== '' && isset($packageOptions[$rawNum])) {
                    $resolved = $packageOptions[$rawNum];
                }
                if (! $resolved) {
                    $resolved = $this->resolvePackageFromInput(strtolower($rawText), $packageOptions);
                }

                if ($resolved) {
                    $tariffClass             = $resolved['code'];
                    $amount                  = (float) $resolved['price'];
                    $updates['tariff_class'] = $tariffClass;
                    $updates['amount']       = $amount;
                    $updates['_package_options'] = null;
                } else {
                    [$packageOptions, $packageList] = $this->buildPackageList($disco);
                    return BotActionResult::collectList(
                        $packageList->body,
                        $packageList,
                        ['_package_options' => $packageOptions],
                    );
                }
            } else {
                [$packageOptions, $packageList] = $this->buildPackageList($disco);
                return BotActionResult::collectList(
                    $packageList->body,
                    $packageList,
                    ['_package_options' => $packageOptions],
                );
            }
        }

        if (! $amount || $amount < 100) {
            return BotActionResult::collect("How much is the subscription amount?", $updates);
        }

        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::collect(sprintf(
                "You don't have enough funds. Your balance is *₦%s* but you need *₦%s*.",
                number_format($balance, 2),
                number_format($amount, 2)
            ), $updates);
        }

        $summary = "You're about to pay *₦" . number_format($amount, 2) . "* for *{$disco} — {$tariffClass}*\n"
                 . "Smartcard: *{$smartcard}*";

        return BotActionResult::confirmWithButtons('buy_cable_tv', BotButtonMessage::yesNo($summary), array_merge($updates, [
            'smartcard_number' => $smartcard,
            'disco'            => $disco,
            'tariff_class'     => $tariffClass,
            'amount'           => $amount,
            'phone'            => $phone,
        ]));
    }

    private function handlePostConfirmation(BotConversation $session, Borrower $borrower): BotActionResult
    {
        $pending     = $session->pending_data ?? [];
        $amount      = isset($pending['amount']) ? (float) $pending['amount'] : 0;
        $disco       = $pending['disco'] ?? '';
        $tariffClass = $pending['tariff_class'] ?? '';
        $smartcard   = $pending['smartcard_number'] ?? '';

        $this->otp->generateAndSend($borrower, 'buy_cable_tv');
        $maskedEmail = SensitiveLogSanitizer::maskEmail($borrower->email);

        Log::info('BuyCableTvAction: OTP sent', [
            'identifier' => SensitiveLogSanitizer::maskPhone($borrower->phone ?? ''),
        ]);

        return BotActionResult::awaitOtp(
            "A 6-digit code has been sent to *{$maskedEmail}*. "
            . "Enter the code to confirm *₦" . number_format($amount, 2) . "* {$disco} ({$tariffClass}) for smartcard *{$smartcard}*, "
            . "or type *cancel* to abort.",
            'buy_cable_tv',
        );
    }

    private function executeCable(BotConversation $session, Savings $savings): BotActionResult
    {
        $pending     = $session->pending_data ?? [];
        $smartcard   = $pending['smartcard_number'] ?? null;
        $disco       = $pending['disco']            ?? null;
        $tariffClass = $pending['tariff_class']     ?? null;
        $amount      = (float) ($pending['amount']  ?? 0);
        $phone       = $pending['phone']            ?? '';

        if (! $smartcard || ! $disco || $amount <= 0) {
            return BotActionResult::failed("Something went wrong — cable TV details are missing. Please start again.");
        }

        $savings->refresh();
        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::failed("Your balance (*₦" . number_format($balance, 2) . "*) is now insufficient.");
        }

        Log::info('BuyCableTvAction: executing vend', [
            'disco'        => $disco,
            'tariff_class' => $tariffClass,
            'amount'       => $amount,
        ]);

        try {
            $newBalance = DB::transaction(function () use ($savings, $amount, $smartcard, $disco, $tariffClass, $phone) {
                [$activeProvider, $mapping] = $this->resolveBillingContext();

                $response = $this->bills->cable([
                    'smartcard_number' => $smartcard,
                    'disco'            => $disco,
                    'tariff_class'     => $tariffClass,
                    'amount'           => $amount,
                    'phone'            => $phone,
                    'order_id'         => 'WA-CAB-' . time() . rand(10, 99),
                ]);

                Log::info('BuyCableTvAction: vend response', ['response' => $response]);

                $status = (string) ($response['status'] ?? '');
                if ($status !== '2000' && strtolower($response['response'] ?? '') !== 'success') {
                    throw new \RuntimeException($response['message'] ?? 'Cable TV subscription failed.');
                }

                $ref = $response['referenceNumber']
                    ?? $response['customer_reference']
                    ?? ('WA-CAB-' . strtoupper(Str::random(8)));

                app(SavingsLedgerService::class)->postBatch([
                    [
                        'savings_id'       => $savings->id,
                        'borrower_id'      => $savings->borrower_id,
                        'direction'        => 'debit',
                        'amount'           => $amount,
                        'transaction_date' => now()->toDateString(),
                        'transaction_time' => now()->toTimeString(),
                        'description'      => "{$disco} subscription — {$smartcard}",
                        'narration'        => "{$disco} cable TV for smartcard {$smartcard}",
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
            Log::error('BuyCableTvAction: vend failed', ['error' => $e->getMessage()]);
            return BotActionResult::failed("Cable TV subscription failed: " . $e->getMessage() . " Please try again.");
        }

        return BotActionResult::done(
            "Done! ✅ *{$disco}* subscription activated.\n\n"
            . "Smartcard: *{$smartcard}*\n"
            . "Package:   *{$tariffClass}*\n"
            . "Amount:    *₦" . number_format($amount, 2) . "*\n"
            . "Balance:   *₦" . number_format($newBalance, 2) . "*"
        );
    }

    // ── Private helpers ──────────────────────────────────────────────────────────

    /**
     * Fetch packages for a provider and return [options_map, BotListMessage].
     * options_map: ["1" => ["code"=>"...","label"=>"...","price"=>0.0], ...]
     * Row IDs match options_map keys so both list-tap and typed-number resolve the same way.
     */
    private function buildPackageList(string $disco): array
    {
        $response = $this->bills->cable_plans($disco);
        $plans    = $response['data'] ?? [];

        if (empty($plans)) {
            $fallback = new BotListMessage(
                body:       "I couldn't fetch {$disco} packages right now. Please try again.",
                buttonText: 'Retry',
                sections:   [['title' => "{$disco} Packages", 'rows' => [['id' => 'retry', 'title' => 'Retry']]]],
            );
            return [[], $fallback];
        }

        usort($plans, fn ($a, $b) => ((float) ($a['price'] ?? 0)) <=> ((float) ($b['price'] ?? 0)));

        $options = [];
        $rows    = [];

        foreach (array_slice($plans, 0, 10) as $i => $plan) {
            $num   = (string) ($i + 1);
            $label = trim((string) ($plan['name'] ?? $plan['description'] ?? 'Package'));
            $code  = trim((string) ($plan['id'] ?? $plan['tarrifTypeId'] ?? ''));
            $price = (float) ($plan['price'] ?? 0);

            $options[$num] = ['code' => $code, 'label' => $label, 'price' => $price];
            $rows[]        = [
                'id'          => $num,
                'title'       => mb_strlen($label) > 45 ? mb_substr($label, 0, 42) . '...' : $label,
                'description' => '₦' . number_format($price, 2),
            ];
        }

        $list = new BotListMessage(
            body:       "Choose a {$disco} package:",
            buttonText: 'View Packages',
            sections:   [['title' => "{$disco} Packages", 'rows' => $rows]],
        );

        return [$options, $list];
    }

    /**
     * Resolve a free-text input (plan name fragment or amount) against the stored options map.
     */
    private function resolvePackageFromInput(string $raw, array $options): ?array
    {
        foreach ($options as $opt) {
            if (str_contains(strtolower((string) ($opt['label'] ?? '')), $raw)) {
                return $opt;
            }
        }

        // Try matching by price if user typed an amount
        $asAmount = (float) preg_replace('/[^0-9.]/', '', $raw);
        if ($asAmount > 0) {
            foreach ($options as $opt) {
                if (abs(((float) ($opt['price'] ?? 0)) - $asAmount) < 1) {
                    return $opt;
                }
            }
        }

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
