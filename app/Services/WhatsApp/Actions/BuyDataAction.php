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

class BuyDataAction implements BotActionInterface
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
                return BotActionResult::transitionWithList($text, BotState::AwaitingAccountSelection, $list, 'buy_data', ['_debit_currency' => 'NGN']);
            }
            if ($buttons) {
                return BotActionResult::transitionWithButtons($text, BotState::AwaitingAccountSelection, $buttons, 'buy_data', ['_debit_currency' => 'NGN']);
            }
            return BotActionResult::transition($text, BotState::AwaitingAccountSelection, 'buy_data', ['_debit_currency' => 'NGN']);
        }

        $wfStep = $context->workflow?->step ?? 'collecting';

        Log::info('BuyDataAction: execute', [
            'identifier' => SensitiveLogSanitizer::maskPhone($context->identifier),
            'wf_step'    => $wfStep,
        ]);

        if ($wfStep === 'executing') {
            return $this->executeData($session, $savings);
        }

        if ($wfStep === 'awaiting_otp') {
            return $this->handlePostConfirmation($session, $borrower);
        }

        return $this->collectAndConfirm($context, $savings);
    }

    // ── Phase helpers ────────────────────────────────────────────────────────────

    private function collectAndConfirm(BotActionContext $context, Savings $savings): BotActionResult
    {
        $session        = $context->session;
        $pending        = $session->pending_data ?? [];
        $recipientPhone = $pending['phone_number'] ?? null;
        $network        = isset($pending['network']) ? strtolower($pending['network']) : null;
        $tariffTypeId   = $pending['tariffTypeId'] ?? $pending['tarrifTypeId'] ?? null;
        $dataPlan       = $pending['data_plan']    ?? null;
        $amount         = isset($pending['amount']) ? (float) $pending['amount'] : null;

        if (! $recipientPhone) {
            $retries = (int) ($pending['_phone_retries'] ?? 0);
            if ($retries >= 2) {
                return BotActionResult::failed(
                    "I wasn't able to get the recipient phone number after 2 attempts. Please try again."
                );
            }
            return BotActionResult::collect(
                "What phone number should receive the data?",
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

        // Plan selection.
        // _plan_options presence means we already showed the user a numbered list.
        // When it's set, always resolve from raw user input — never trust what OpenAI
        // extracted as tariffTypeId/data_plan, since "1" becomes tariffTypeId: "1" which
        // doesn't match a real plan code.
        $planOptions = $pending['_plan_options'] ?? null;

        if ($planOptions) {
            // Extract just the numeric part to tolerate inputs like "1.", "1 ", "  1"
            $rawText  = trim($context->text ?? '');
            $rawNum   = trim(preg_replace('/[^0-9]/', '', $rawText));
            $rawLabel = strtolower(trim($rawText));

            $resolved = null;
            if ($rawNum !== '' && isset($planOptions[$rawNum])) {
                $resolved = $planOptions[$rawNum];
            }
            if (! $resolved) {
                $resolved = $this->resolvePlanFromInput($rawLabel, $planOptions, $network, $amount);
            }

            if ($resolved) {
                $tariffTypeId = $resolved['tariffTypeId'];
                $dataPlan     = $resolved['label'];
                $amount       = (float) $resolved['price'];
            } else {
                [$planOptions, $planList] = $this->buildPlanList($network);
                return BotActionResult::collectList(
                    $planList->body,
                    $planList,
                    array_merge($updates, ['phone_number' => $recipientPhone, 'network' => $network, '_plan_options' => $planOptions]),
                );
            }
        } elseif (! $tariffTypeId && ! $dataPlan) {
            // No plan chosen yet — fetch and show the list
            [$planOptions, $planList] = $this->buildPlanList($network);
            return BotActionResult::collectList(
                $planList->body,
                $planList,
                array_merge($updates, ['phone_number' => $recipientPhone, 'network' => $network, '_plan_options' => $planOptions]),
            );
        } else {
            // tariffTypeId or dataPlan came from OpenAI on the initial message — resolve via API
            if (! $tariffTypeId || ! $amount) {
                $resolvedPlan = $this->resolveDataPlan($network, $dataPlan, $amount, $tariffTypeId);
                if (! $resolvedPlan) {
                    [$planOptions, $planList] = $this->buildPlanList($network);
                    return BotActionResult::collectList(
                        "I couldn't match that plan. " . $planList->body,
                        $planList,
                        array_merge($updates, ['phone_number' => $recipientPhone, 'network' => $network, '_plan_options' => $planOptions]),
                    );
                }
                $tariffTypeId = $resolvedPlan['tariffTypeId'];
                $dataPlan     = $resolvedPlan['label'];
                $amount       = (float) $resolvedPlan['price'];
            }
        }

        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::collect(sprintf(
                "You don't have enough funds. Your balance is *₦%s* but you're trying to buy *₦%s* data.",
                number_format($balance, 2),
                number_format($amount, 2)
            ));
        }

        $networkLabel = strtoupper($network);
        $planLabel    = $dataPlan ? " ({$dataPlan})" : '';
        $summary      = "You're about to buy *₦" . number_format($amount, 2) . "* {$networkLabel} data{$planLabel}\n"
                      . "For: *{$recipientPhone}*";

        return BotActionResult::confirmWithButtons('buy_data', BotButtonMessage::yesNo($summary), array_merge($updates, [
            'phone_number' => $recipientPhone,
            'network'      => $network,
            'data_plan'    => $dataPlan,
            'amount'       => $amount,
            'tariffTypeId' => $tariffTypeId,
        ]));
    }

    private function handlePostConfirmation(BotConversation $session, Borrower $borrower): BotActionResult
    {
        $pending      = $session->pending_data ?? [];
        $amount       = isset($pending['amount']) ? (float) $pending['amount'] : 0;
        $network      = strtoupper($pending['network'] ?? '');
        $dataPlan     = $pending['data_plan'] ?? '';
        $phone        = $pending['phone_number'] ?? '';

        $this->otp->generateAndSend($borrower, 'buy_data');
        $maskedEmail = SensitiveLogSanitizer::maskEmail($borrower->email);
        $planLabel   = $dataPlan ? " ({$dataPlan})" : '';

        Log::info('BuyDataAction: OTP sent', [
            'identifier' => SensitiveLogSanitizer::maskPhone($borrower->phone ?? ''),
        ]);

        return BotActionResult::awaitOtp(
            "A 6-digit code has been sent to *{$maskedEmail}*. "
            . "Enter the code to confirm *₦" . number_format($amount, 2) . "* {$network} data{$planLabel} for *{$phone}*, "
            . "or type *cancel* to abort.",
            'buy_data',
        );
    }

    private function executeData(
        BotConversation $session,
        Savings         $savings,
    ): BotActionResult {
        $pending        = $session->pending_data ?? [];
        $recipientPhone = $pending['phone_number'] ?? null;
        $network        = $pending['network']       ?? null;
        $dataPlan       = $pending['data_plan']     ?? null;
        $amount         = (float) ($pending['amount'] ?? 0);
        $tariffTypeId   = $pending['tariffTypeId'] ?? $pending['tarrifTypeId'] ?? null;

        if (! $recipientPhone || ! $network || $amount <= 0 || ! $tariffTypeId) {
            return BotActionResult::failed("Something went wrong — data purchase details are missing. Please start again.");
        }

        $savings->refresh();
        $balance = (float) $savings->available_balance;
        if ($balance < $amount) {
            return BotActionResult::failed("Your balance (*₦" . number_format($balance, 2) . "*) is now insufficient.");
        }

        Log::info('BuyDataAction: executing purchase', [
            'network'      => $network,
            'data_plan'    => $dataPlan,
            'amount'       => $amount,
        ]);

        try {
            $newBalance = DB::transaction(function () use ($savings, $amount, $recipientPhone, $network, $dataPlan, $tariffTypeId) {
                [$activeProvider, $mapping] = $this->resolveBillingContext();

                if ((float) $activeProvider->balance < $amount) {
                    throw new \RuntimeException('This service is not available at the moment. Please try again later.');
                }

                $response = $this->bills->data([
                    'phone'        => $recipientPhone,
                    'network'      => strtolower($network),
                    'amount'       => $amount,
                    'data_plan'    => $dataPlan ?? '',
                    'tariffTypeId' => $tariffTypeId,
                ]);

                Log::info('BuyDataAction: API response', ['response' => $response]);

                $status = (string) ($response['status'] ?? '');
                if ($status !== '2000' && strtolower($response['response'] ?? '') !== 'success') {
                    throw new \RuntimeException($response['message'] ?? 'Data purchase failed.');
                }

                $planLabel = $dataPlan ? " ({$dataPlan})" : '';
                $ref = $response['referenceNumber'] ?? $response['customer_reference'] ?? ('WA-DAT-' . strtoupper(Str::random(8)));

                app(SavingsLedgerService::class)->postBatch([
                    [
                        'savings_id'       => $savings->id,
                        'borrower_id'      => $savings->borrower_id,
                        'direction'        => 'debit',
                        'amount'           => $amount,
                        'transaction_date' => now()->toDateString(),
                        'transaction_time' => now()->toTimeString(),
                        'description'      => "Data purchase{$planLabel} — {$recipientPhone} (" . strtoupper($network) . ")",
                        'narration'        => "Data purchase{$planLabel} for {$recipientPhone}",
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
            Log::error('BuyDataAction: failed', ['error' => $e->getMessage(), 'borrower_id' => $savings->borrower_id]);
            return BotActionResult::failed("Data purchase failed: " . $e->getMessage() . " Please try again.");
        }

        $planLabel = $dataPlan ? " ({$dataPlan})" : '';
        return BotActionResult::done(
            "Done! *₦" . number_format($amount, 2) . "* data{$planLabel} has been activated for *{$recipientPhone}*. "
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

    private function resolveDataPlan(string $network, ?string $dataPlan, ?float $amount, ?string $tariffTypeId): ?array
    {
        $response = $this->bills->get_data_plans($network);
        $plans    = $response['data'] ?? [];

        if (! is_array($plans) || empty($plans)) {
            return null;
        }

        $labelNeedle  = $dataPlan     ? strtolower(trim($dataPlan))     : null;
        $tariffNeedle = $tariffTypeId ? trim((string) $tariffTypeId)    : null;
        $amountNeedle = $amount !== null ? round((float) $amount, 2)    : null;

        foreach ($plans as $plan) {
            $planTariffTypeId = (string) ($plan['tarrifTypeId'] ?? $plan['tariffTypeId'] ?? '');
            $planPrice        = round((float) ($plan['price'] ?? 0), 2);
            $planLabel        = trim((string) ($plan['name'] ?? $plan['desc'] ?? $plan['description'] ?? ''));

            if ($tariffNeedle && $planTariffTypeId === $tariffNeedle) {
                return ['tariffTypeId' => $planTariffTypeId, 'price' => $planPrice, 'label' => $planLabel];
            }

            if ($labelNeedle && $planLabel !== '' && str_contains(strtolower($planLabel), $labelNeedle)) {
                return ['tariffTypeId' => $planTariffTypeId, 'price' => $planPrice, 'label' => $planLabel];
            }
        }

        if ($amountNeedle !== null) {
            $priceMatches = array_values(array_filter($plans, fn ($p) => round((float) ($p['price'] ?? 0), 2) === $amountNeedle));

            if (count($priceMatches) === 1) {
                $plan = $priceMatches[0];
                return [
                    'tariffTypeId' => (string) ($plan['tarrifTypeId'] ?? $plan['tariffTypeId'] ?? ''),
                    'price'        => round((float) ($plan['price'] ?? 0), 2),
                    'label'        => trim((string) ($plan['name'] ?? $plan['desc'] ?? $plan['description'] ?? '')),
                ];
            }
        }

        return null;
    }

    /**
     * Fetch data plans for a network and return [options_map, BotListMessage].
     * options_map: ["1" => ["tariffTypeId"=>"x","price"=>500,"label"=>"500MB Daily"], ...]
     * Row IDs in the list match options_map keys ("1", "2", …) so both list-tap
     * and typed-number selection resolve through the same _plan_options logic.
     */
    private function buildPlanList(string $network): array
    {
        $response = $this->bills->get_data_plans($network);
        $plans    = $response['data'] ?? [];

        $networkLabel = strtoupper($network);

        if (empty($plans)) {
            $fallback = new BotListMessage(
                body:       "I couldn't fetch {$networkLabel} data plans right now. Please try again.",
                buttonText: 'Retry',
                sections:   [['title' => $networkLabel . ' Plans', 'rows' => [['id' => 'retry', 'title' => 'Retry']]]],
            );
            return [[], $fallback];
        }

        usort($plans, fn ($a, $b) => ((float) ($a['price'] ?? 0)) <=> ((float) ($b['price'] ?? 0)));

        $compactPlans = array_slice($plans, 0, 10); // WhatsApp max 10 rows per list
        $options      = [];
        $rows         = [];

        foreach ($compactPlans as $i => $plan) {
            $num   = (string) ($i + 1);
            $label = $this->shortenPlanLabel(trim((string) ($plan['name'] ?? $plan['desc'] ?? $plan['description'] ?? 'Plan')));
            $price = number_format((float) ($plan['price'] ?? 0), 2);
            $id    = (string) ($plan['tarrifTypeId'] ?? $plan['tariffTypeId'] ?? '');

            $options[$num] = [
                'tariffTypeId' => $id,
                'price'        => (float) ($plan['price'] ?? 0),
                'label'        => trim((string) ($plan['name'] ?? $plan['desc'] ?? $plan['description'] ?? '')),
            ];

            $rows[] = ['id' => $num, 'title' => $label, 'description' => "₦{$price}"];
        }

        $suffix = count($plans) > count($compactPlans)
            ? ' (showing top ' . count($compactPlans) . ')'
            : '';

        $list = new BotListMessage(
            body:       "Choose a {$networkLabel} data plan{$suffix}:",
            buttonText: 'View Plans',
            sections:   [['title' => $networkLabel . ' Data Plans', 'rows' => $rows]],
        );

        return [$options, $list];
    }

    /**
     * Resolve user input to a plan entry from the stored options map.
     * Accepts: "3", "500MB", "500", "1GB daily", etc.
     */
    private function resolvePlanFromInput(string $raw, array $planOptions, string $network, ?float $hintAmount): ?array
    {
        if ($raw === '') {
            return null;
        }

        // Numeric selection from the displayed list
        if (isset($planOptions[$raw])) {
            return $planOptions[$raw];
        }

        // Fall back to resolveDataPlan for label/amount/tariffTypeId matching
        return $this->resolveDataPlan($network, $raw, $hintAmount, $raw);
    }

    private function shortenPlanLabel(string $label): string
    {
        $label = preg_replace('/\s+/', ' ', $label) ?? $label;
        if (mb_strlen($label) <= 45) {
            return $label;
        }
        return rtrim(mb_substr($label, 0, 42)) . '...';
    }
}
