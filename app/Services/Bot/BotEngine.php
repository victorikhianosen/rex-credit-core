<?php

namespace App\Services\Bot;

use App\Models\BotConversation;
use App\Models\BotWorkflow;
use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\Bot\Data\BotButtonMessage;
use App\Services\Bot\Data\BotListMessage;
use App\Services\Bot\Enums\BotChannel;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Models\PreRegistrationOtp;
use App\Services\BankResolverService;
use App\Services\Bot\BotWorkflowService;
use App\Services\PreRegistrationService;
use App\Services\SavingsAccountService;
use App\Services\WhatsApp\ConversationSessionService;
use App\Services\WhatsApp\ImageTextExtractorService;
use App\Services\WhatsApp\OpenAIIntentService;
use App\Services\WhatsApp\OtpService;
use App\Services\WhatsApp\QrCodeDecoderService;
use App\Services\WhatsApp\QrCodeService;
use App\Services\WhatsApp\ReplyRenderer;
use App\Services\WhatsApp\SavingsAccountResolver;
use App\Services\WhatsApp\WhatsAppSender;
use App\Support\SensitiveLogSanitizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\Bot\BotDebugTracer;

/**
 * Channel-agnostic bot engine.
 *
 * BotEngine owns all orchestration logic — state routing, intent dispatch,
 * OTP/confirmation handling, account selection, registration, and conversation history.
 * It knows nothing about transport (WhatsApp or InApp); the caller supplies
 * a WhatsAppSender-compatible transport and an identifier.
 *
 * Entry point: handle().
 */
class BotEngine
{
    private const CANCEL_KEYWORDS = [
        'cancel', 'stop', 'quit', 'exit', 'abort',
        'nevermind', 'never mind', 'reset', 'start over', 'restart',
    ];

    private const LOGIN_KEYWORDS = ['login', 'log in', 'sign in', 'signin', 'verify me', 'verify identity'];

    private const GREETING_KEYWORDS = [
        'hi', 'hello', 'hey', 'start', 'menu', 'help', 'options', 'what can you do',
        'hii', 'helo', 'hy', 'howdy', 'sup', 'good morning', 'good afternoon', 'good evening',
    ];

    private const CONFIRM_WORDS = [
        'yes', 'confirm', 'proceed', 'ok', 'okay', 'sure', 'go ahead',
        'yep', 'yeah', 'do it', 'send', 'pay', 'proceed', 'continue',
    ];

    private const DENY_WORDS = [
        'no', 'nope', 'nah', 'dont', "don't", 'no please',
    ];

    private const OTP_RESEND_KEYWORDS = [
        'resend',
        'resend code',
        'resend otp',
        'retry',
        'send again',
        'send code',
        'send otp',
        'new code',
        'another code',
    ];

    private const WORKFLOW_ESCAPE_KEYWORDS = [
        // SendMoney
        'send money'      => 'send_money',
        'transfer money'  => 'send_money',
        'transfer funds'  => 'send_money',
        'make transfer'   => 'send_money',
        // BuyAirtime
        'buy airtime'     => 'buy_airtime',
        'get airtime'     => 'buy_airtime',
        'recharge phone'  => 'buy_airtime',
        // BuyData
        'buy data'        => 'buy_data',
        'get data'        => 'buy_data',
        'subscribe data'  => 'buy_data',
        // BuyElectricity
        'buy electricity' => 'buy_electricity',
        'pay electricity' => 'buy_electricity',
        'pay light'       => 'buy_electricity',
        'buy light'       => 'buy_electricity',
        'pay bills'       => 'buy_electricity',
        'pay bill'        => 'buy_electricity',
        // BuyCableTv
        'buy cable'       => 'buy_cable_tv',
        'cable tv'        => 'buy_cable_tv',
        'pay cable'       => 'buy_cable_tv',
        'pay dstv'        => 'buy_cable_tv',
        'pay gotv'        => 'buy_cable_tv',
        'subscribe dstv'  => 'buy_cable_tv',
        'subscribe gotv'  => 'buy_cable_tv',
        // AccountSummary
        'check balance'   => 'account_summary',
        'my balance'      => 'account_summary',
        'account balance' => 'account_summary',
    ];

    /** Lock TTL in seconds — prevents concurrent messages from racing */
    private const LOCK_TTL = 30;

    public function __construct(
        private ConversationSessionService $sessions,
        private OpenAIIntentService        $ai,
        private WhatsAppSender             $sender,
        private ReplyRenderer              $replyRenderer,
        private OtpService                 $otpService,
        private SavingsAccountService      $savingsAccountService,
        private QrCodeDecoderService       $qrDecoder,
        private QrCodeService              $qrCodeService,
        private ImageTextExtractorService  $imageExtractor,
        private BotUsageGuardService       $guard,
        private FaqAnswerService           $faqAnswers,
        private ActionRouter               $router,
        private WorkflowStateMachine       $stateMachine,
        private BankResolverService        $bankResolver,
        private PreRegistrationService     $preRegService,
        private BotWorkflowService         $workflowService,
    ) {}

    // ─────────────────────────────────────────────────────────────────────────
    // Public entry point
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Process a single inbound message from any channel.
     *
     * @param string      $identifier  Phone (WhatsApp) or 'app:{borrower_id}' (InApp)
     * @param string      $messageId   Unique message identifier for dedup / read receipts
     * @param string      $type        'text' | 'image'
     * @param string|null $text        Decoded message text
     * @param string|null $mediaId     Media identifier (WhatsApp media_id or InApp URL)
     */
    public function handle(
        string  $identifier,
        string  $messageId,
        string  $type,
        ?string $text,
        ?string $mediaId,
    ): void {
        $channel = BotChannel::fromIdentifier($identifier);

        // Concurrency lock: serialise messages from the same user
        $lock = Cache::lock("bot:lock:{$channel->value}:{$identifier}", self::LOCK_TTL);

        $lock->block(5, function () use ($identifier, $messageId, $type, $text, $mediaId, $channel) {
            $this->processMessage($channel, $identifier, $messageId, $type, $text, $mediaId);
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Core processing pipeline
    // ─────────────────────────────────────────────────────────────────────────

    private function processMessage(
        BotChannel $channel,
        string     $identifier,
        string     $messageId,
        string     $type,
        ?string    $text,
        ?string    $mediaId,
    ): void {
        $this->sender->markRead($messageId);

        $session = $this->sessions->getOrCreate($identifier);

        if (! $session->borrower_id) {
            $this->tryAutoAuthenticate($channel, $identifier, $session);
            $session->refresh();
        }

        $this->guard->recordMessage(
            $identifier,
            $session->borrower_id ? (int) $session->borrower_id : null
        );

        Log::info('BotEngine: message received', [
            'channel'        => $channel->value,
            'identifier'     => SensitiveLogSanitizer::maskPhone($identifier),
            'message_id'     => $messageId,
            'type'           => $type,
            'session_state'  => $session->state,
            'pending_action' => $session->pending_action,
            'borrower_id'    => $session->borrower_id,
        ]);

        BotDebugTracer::trace('session', 'Message received', [
            'channel'        => $channel->value,
            'type'           => $type,
            'state'          => $session->state ?? 'idle',
            'pending_action' => $session->pending_action,
            'borrower_id'    => $session->borrower_id ? '***' . substr((string) $session->borrower_id, -3) : null,
            'authenticated'  => (bool) $session->borrower_id,
        ]);

        // ── Load active workflow (authoritative step for bill/money actions) ──
        $workflow = $session->id ? $this->workflowService->findActive((int) $session->id) : null;

        BotDebugTracer::trace('session', $workflow ? 'Active workflow found' : 'No active workflow', $workflow ? [
            'action' => $workflow->action,
            'step'   => $workflow->step,
        ] : []);

        // ── Hard cancel (before OpenAI) ──────────────────────────────────────
        if ($text && $this->isCancelIntent($text)) {
            Log::info('BotEngine: cancel intent', ['identifier' => SensitiveLogSanitizer::maskPhone($identifier)]);
            BotDebugTracer::trace('fast_path', 'Cancel intent — hit', ['state_was' => $session->state]);
            if ($session->state === BotState::Registering->value) {
                $this->deleteAbandonedPreReg($identifier, $session);
            }
            if ($workflow) {
                $this->workflowService->cancel($workflow);
            }
            $this->stateMachine->forceIdle($session, 'user-cancel');
            $this->sessions->clear($session);
            $this->sendReply($identifier, $session, "No problem! I've cancelled that. Is there anything else I can help you with?");
            return;
        }

        // ── Login fast path ──────────────────────────────────────────────────
        BotDebugTracer::trace('fast_path', 'Cancel check — miss');
        if ($text && $this->isLoginIntent($text) && $session->state !== BotState::Registering->value) {
            BotDebugTracer::trace('fast_path', 'Login intent — hit', ['already_authed' => (bool) $session->borrower_id]);
            if ($session->borrower_id) {
                $this->sendReply($identifier, $session, "You're already verified! What would you like to do?");
            } else {
                $this->sessions->setState($session, BotState::AwaitingIdentity->value, $session->pending_action);
                $this->sendReply($identifier, $session, "Sure! Please reply with your *registered email address* to verify your identity.");
            }
            return;
        }

        // ── Auth-first gate (WhatsApp only) ──────────────────────────────────────
        // Intercept every unauthenticated WhatsApp message before any other routing.
        // Exceptions: already in AwaitingIdentity / Registering / AwaitingOtp flows,
        // and explicit register-intent text (let it fall through to RegisterAction).
        BotDebugTracer::trace('fast_path', 'Login check — miss');
        $authGateSkipStates = [
            BotState::AwaitingIdentity->value,
            BotState::Registering->value,
            BotState::AwaitingOtp->value,
        ];
        if ($channel === BotChannel::WhatsApp
            && ! $session->borrower_id
            && ! in_array($session->state, $authGateSkipStates, true)
            && ! ($text && $this->isRegisterKeyword($text))
        ) {
            BotDebugTracer::trace('fast_path', 'Auth-first gate — fired for unauthenticated WhatsApp user');
            $this->sessions->setState($session, BotState::AwaitingIdentity->value);
            $session->refresh();
            $this->sendReply(
                $identifier,
                $session,
                "Welcome to Rex MFBank! 👋\n\n"
                . "Please enter your *registered email address* to access your account.\n\n"
                . "New here? Type *register* to create an account."
            );
            return;
        }

        // ── Greeting fast path — show main menu when idle ────────────────────────
        $isIdle = $session->state === null || $session->state === BotState::Idle->value;
        if ($text && $isIdle && ! $workflow && $this->isGreetingIntent($text)) {
            BotDebugTracer::trace('fast_path', 'Greeting intent — hit, sending main menu');
            $this->sendMainMenu($identifier, $session);
            return;
        }

        // The limit prompt can be raised while a send_money workflow is still in
        // "collecting"; the user's next numeric reply is the limit, not a new
        // transfer amount.
        if ($session->state === BotState::SettingLimit->value && $text) {
            BotDebugTracer::trace('fast_path', 'State fast-path — SettingLimit hit');
            if ($this->tryAnswerFaq($identifier, $session, $text, $channel)) return;
            $this->handleSettingLimit($identifier, $session, $text, $channel);
            return;
        }

        // ── Workflow fast paths (bypass OpenAI for mid-flow bill/money actions) ─
        if ($workflow && $text) {
            BotDebugTracer::trace('fast_path', 'Workflow fast-path — hit', [
                'action' => $workflow->action,
                'step'   => $workflow->step,
            ]);
            // Account-selection overrides the 'collecting' step — the user is choosing
            // which savings to debit; handle it before handing off to the workflow.
            if ($session->state === BotState::AwaitingAccountSelection->value) {
                BotDebugTracer::trace('fast_path', 'State fast-path — AwaitingAccountSelection (in-workflow) hit');
                $this->handleAccountSelection($identifier, $session, $text, $channel);
                return;
            }
            if ($workflow->step === 'collecting') {
                $escapeIntent = $this->detectWorkflowEscapeIntent($text);
                if ($escapeIntent !== null) {
                    Log::info('BotEngine: workflow escape — user switched intent while collecting', [
                        'identifier'       => SensitiveLogSanitizer::maskPhone($identifier),
                        'abandoned_action' => $workflow->action,
                        'trigger_intent'   => $escapeIntent->value,
                    ]);
                    BotDebugTracer::trace('fast_path', 'Workflow escape — abandoning collecting workflow for new intent', [
                        'abandoned' => $workflow->action,
                        'trigger'   => $escapeIntent->value,
                    ]);
                    $this->workflowService->cancel($workflow);
                    $this->stateMachine->forceIdle($session, 'workflow-escape');
                    $this->sessions->clear($session);
                    $workflow = null; // prevent dispatchMoneyAction seeing the now-cancelled workflow
                    // Fall through to normal intent processing below
                } else {
                    $this->handleWorkflowCollecting($identifier, $session, $workflow, $text, $channel);
                    return;
                }
            } elseif ($workflow->step === 'awaiting_confirmation') {
                $this->handleWorkflowConfirmation($identifier, $session, $workflow, $text, $channel);
                return;
            } elseif ($workflow->step === 'awaiting_otp') {
                $this->handleWorkflowOtp($identifier, $session, $workflow, $text, $channel);
                return;
            }
        }

        // ── State-specific fast paths (bypass OpenAI) ────────────────────────
        BotDebugTracer::trace('fast_path', 'Workflow fast-path — miss (no active workflow or no step match)');
        if ($session->state === BotState::AwaitingIdentity->value && $type !== 'image') {
            BotDebugTracer::trace('fast_path', 'State fast-path — AwaitingIdentity hit');
            if ($session->borrower_id) {
                $this->resumeAfterIdentityVerified($identifier, $session);
                return;
            }
            if ($text) {
                if ($this->tryAnswerFaq($identifier, $session, $text, $channel)) return;
                $this->handleIdentityVerification($identifier, $session, $text, $channel);
                return;
            }
        }

        if ($session->state === BotState::Registering->value && $text && $type !== 'image') {
            BotDebugTracer::trace('fast_path', 'State fast-path — Registering hit');
            if ($this->tryAnswerFaq($identifier, $session, $text, $channel)) return;
            $this->handleRegistrationInput($identifier, $session, $text);
            return;
        }

        if ($session->state === BotState::AwaitingAccountSelection->value && $text) {
            BotDebugTracer::trace('fast_path', 'State fast-path — AwaitingAccountSelection hit');
            $this->handleAccountSelection($identifier, $session, $text, $channel);
            return;
        }

        // Confirmation fast-path — only for non-workflow sessions (e.g. future non-bill confirms)
        if ($session->state === BotState::AwaitingConfirmation->value && $text && ! $workflow) {
            BotDebugTracer::trace('fast_path', 'State fast-path — AwaitingConfirmation hit (non-workflow)');
            $this->handleAwaitingConfirmation($identifier, $session, $text, $channel);
            return;
        }

        // OTP fast-path — only for non-workflow OTPs (identity / registration)
        if ($session->state === BotState::AwaitingOtp->value && $text && ! $workflow) {
            BotDebugTracer::trace('fast_path', 'State fast-path — AwaitingOtp hit (non-workflow)');
            if ($this->tryAnswerFaq($identifier, $session, $text, $channel)) return;
            $this->handleOtpSubmission($identifier, $session, $text, $channel);
            return;
        }

        // ── Image messages ───────────────────────────────────────────────────
        if ($type === 'image' && $mediaId) {
            BotDebugTracer::trace('fast_path', 'Image message handler — hit');
            $this->handleImageMessage($identifier, $session, $mediaId, $text, $channel);
            return;
        }

        if (! $text) {
            $this->sendReply($identifier, $session, "Sorry, I can only understand text and image messages.");
            return;
        }

        // ── Language switch ──────────────────────────────────────────────────
        BotDebugTracer::trace('fast_path', 'All state fast-paths — miss, proceeding to language/FAQ/intent');
        $requestedLanguage = $this->replyRenderer->detectLanguageSwitch($text);
        if ($requestedLanguage !== null) {
            BotDebugTracer::trace('fast_path', 'Language switch detected', ['to' => $requestedLanguage]);
            $current = $session->pending_data['preferred_reply_style'] ?? 'english';
            $this->sessions->mergePendingData($session, ['preferred_reply_style' => $requestedLanguage]);
            $session->refresh();
            if ($requestedLanguage !== $current) {
                $ack = $requestedLanguage === 'pidgin'
                    ? "Okay! I go dey reply you for Pidgin from now on. How I fit help you?"
                    : "Got it! I'll reply in English from now on. How can I help you?";
                $this->sendReply($identifier, $session, $ack);
            }
            return;
        }

        // ── Auto-detect pidgin ───────────────────────────────────────────────
        if ($this->replyRenderer->detectPreferredStyle($text) === 'pidgin') {
            $this->sessions->mergePendingData($session, ['preferred_reply_style' => 'pidgin']);
            $session->refresh();
        }

        // ── FAQ / support ────────────────────────────────────────────────────
        BotDebugTracer::trace('fast_path', 'Checking FAQ library');
        if ($session->state !== BotState::Feedbacking->value
            && $this->tryAnswerFaq($identifier, $session, $text, $channel)) {
            BotDebugTracer::trace('fast_path', 'FAQ match — hit, answered without LLM');
            return;
        }
        BotDebugTracer::trace('fast_path', 'FAQ check — miss');

        // ── Feedback fast path ───────────────────────────────────────────────
        $intentPayload = null;
        if ($session->state === BotState::Feedbacking->value && trim($text) !== '') {
            $intentPayload = [
                'intent'       => BotIntent::Feedback->value,
                'reply'        => "Got it, I've noted that down. Is there anything else I can help you with?",
                'extracted'    => ['feedback_message' => trim($text)],
                'action_ready' => true,
                'cancel'       => false,
                'tokens_used'  => 0,
            ];
        } else {
            BotDebugTracer::trace('guards', 'Checking frustration patterns');
            if ($this->guard->isFrustration($text)) {
                BotDebugTracer::trace('guards', 'Frustration detected — sending empathetic reply, skipping LLM');
                $reply = $this->guard->frustrationReply();
                $this->sendReply($identifier, $session, $reply);
                $this->sessions->appendHistory($session, $text, $reply);
                return;
            }

            BotDebugTracer::trace('guards', 'Frustration check — miss');
            BotDebugTracer::trace('guards', 'Checking off-topic / drift patterns');
            if ($this->guard->isOffTopic($text)) {
                BotDebugTracer::trace('guards', 'Off-topic / drift detected — recording drift, skipping LLM');
                $driftReply = $this->guard->recordDrift($identifier);
                $this->sendReply($identifier, $session, $driftReply);
                $this->sessions->appendHistory($session, $text, $driftReply);
                return;
            }

            BotDebugTracer::trace('guards', 'Off-topic check — miss, proceeding to intent analysis');
            $builtContext  = $this->buildAiContext($session);
            BotDebugTracer::trace('intent', 'Calling OpenAIIntentService::analyse()', [
                'history_turns' => count($session->history ?? []),
                'message_len'   => strlen($text),
                'state'         => $session->state ?? 'idle',
            ]);
            $intentPayload = $this->ai->analyse($session->history ?? [], $text, $builtContext);

            if ($intentPayload['intent'] === 'smalltalk' && ! $intentPayload['cancel']) {
                if (! empty($intentPayload['tokens_used'])) {
                    $this->guard->recordTokens($identifier, (int) $intentPayload['tokens_used']);
                }
                $intentPayload['reply'] = $this->guard->recordDrift($identifier);
            }
        }

        Log::info('BotEngine: intent resolved', [
            'identifier'   => SensitiveLogSanitizer::maskPhone($identifier),
            'intent'       => $intentPayload['intent'],
            'action_ready' => $intentPayload['action_ready'],
        ]);

        BotDebugTracer::trace('intent', 'Intent resolved', [
            'intent'           => $intentPayload['intent'],
            'matched_by'       => $intentPayload['matched_by'] ?? 'unknown',
            'confidence_score' => $intentPayload['confidence_score'] ?? null,
            'action_ready'     => $intentPayload['action_ready'],
            'cancel'           => $intentPayload['cancel'] ?? false,
            'tokens_used'      => $intentPayload['tokens_used'] ?? 0,
            'extracted_keys'   => array_keys($intentPayload['extracted'] ?? []),
        ]);

        if ($intentPayload['cancel']) {
            if ($session->state === BotState::Registering->value) {
                $this->deleteAbandonedPreReg($identifier, $session);
            }
            $this->stateMachine->forceIdle($session, 'ai-cancel-flag');
            $this->sessions->clear($session);
            $this->sendReply($identifier, $session, $intentPayload['reply']);
            return;
        }

        if (! empty($intentPayload['extracted'])) {
            $this->sessions->mergePendingData($session, $intentPayload['extracted']);
            $session->refresh();
        }

        // Update state for recognised intents.
        // Skip the transition when the user is unauthenticated and the intent requires auth —
        // the auth gate inside dispatchMoneyAction / dispatchToAction owns that state change.
        // Letting the intent-update block set SendingMoney (etc.) first would block the
        // subsequent AwaitingIdentity override inside the auth gate.
        $resolvedIntent = BotIntent::fromStringOrUnknown($intentPayload['intent']);
        if (! $resolvedIntent->isInformational()) {
            $skipStateTransition = ! $session->borrower_id && $resolvedIntent->requiresAuth();

            if (! $skipStateTransition) {
                $newState     = $resolvedIntent->mapsToState();
                $currentState = BotState::fromStringOrIdle($session->state ?? 'idle');
                if ($currentState === BotState::Idle || $currentState !== $newState) {
                    if ($this->stateMachine->transition($session, $newState, $resolvedIntent->value, 'intent-update')) {
                        $this->sessions->setState($session, $newState->value);
                        $session->refresh();
                    }
                }
            }
        }

        // Dispatch if ready.
        // action_ready=true means OpenAI recognized the intent and wants to dispatch.
        // serverSideReadyCheck=true means all required fields are present server-side.
        //
        // When action_ready=true but serverSideReadyCheck=false, fields are still missing —
        // dispatch anyway so the action returns a collect() prompt for the next missing field.
        // This avoids dead-end replies like "Let me help you with that." with no follow-up.
        //
        // When action_ready=false, OpenAI is still gathering info (e.g. asking a clarifying
        // question). In that case, send the AI's reply — it contains useful guidance.
        $aiReady     = (bool) $intentPayload['action_ready'];
        $serverReady = $aiReady
            && $this->ai->serverSideReadyCheck($intentPayload['intent'], $session->pending_data ?? []);

        BotDebugTracer::trace('dispatch', 'Dispatch decision', [
            'ai_ready'     => $aiReady,
            'server_ready' => $serverReady,
            'is_money'     => $resolvedIntent->isMoneyMoving(),
            'informational'=> $resolvedIntent->isInformational(),
            'intent'       => $resolvedIntent->value,
        ]);

        if ($serverReady) {
            if ($resolvedIntent->isMoneyMoving()) {
                BotDebugTracer::trace('dispatch', 'Path: dispatchMoneyAction (server ready)', ['intent' => $resolvedIntent->value]);
                $this->dispatchMoneyAction($identifier, $session, $resolvedIntent, $intentPayload, $channel, $text, $workflow);
            } else {
                BotDebugTracer::trace('dispatch', 'Path: dispatchToAction (server ready)', ['intent' => $resolvedIntent->value]);
                $this->dispatchToAction($identifier, $session, $resolvedIntent, $intentPayload, $channel, $text);
            }
            return;
        }

        if ($aiReady && ! $serverReady && ! $resolvedIntent->isInformational()) {
            if ($resolvedIntent->isMoneyMoving()) {
                BotDebugTracer::trace('dispatch', 'Path: dispatchMoneyAction (ai ready, server missing fields)', ['intent' => $resolvedIntent->value]);
                $this->dispatchMoneyAction($identifier, $session, $resolvedIntent, $intentPayload, $channel, $text, $workflow);
            } else {
                BotDebugTracer::trace('dispatch', 'Path: dispatchToAction (ai ready, server missing fields)', ['intent' => $resolvedIntent->value]);
                $this->dispatchToAction($identifier, $session, $resolvedIntent, $intentPayload, $channel, $text);
            }
            return;
        }

        if ($resolvedIntent->isMoneyMoving() && $resolvedIntent !== BotIntent::Unknown) {
            BotDebugTracer::trace('dispatch', 'Path: dispatchMoneyAction (money intent, ai not ready)', ['intent' => $resolvedIntent->value]);
            $this->dispatchMoneyAction($identifier, $session, $resolvedIntent, $intentPayload, $channel, $text, $workflow);
            return;
        }

        BotDebugTracer::trace('dispatch', 'Path: AI reply forwarded as-is (informational / smalltalk)', [
            'intent'  => $resolvedIntent->value,
            'preview' => mb_substr($intentPayload['reply'] ?? '', 0, 100),
        ]);
        $this->sendReply($identifier, $session, $intentPayload['reply']);
        $this->sessions->appendHistory($session, $text, $intentPayload['reply']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // applyActionResult — single place where BotActionResult changes session
    // ─────────────────────────────────────────────────────────────────────────

    private function applyActionResult(
        string          $identifier,
        BotConversation $session,
        BotActionResult $result,
        ?BotWorkflow    $workflow = null,
    ): void {
        // 1. Merge pending data updates discovered by the action
        if (! empty($result->pendingDataUpdates)) {
            $this->sessions->mergePendingData($session, $result->pendingDataUpdates);
            if ($workflow) {
                $this->workflowService->mergePayload($workflow, $result->pendingDataUpdates);
            }
            $session->refresh();
        }

        // 2. Apply state transition if specified
        if ($result->nextState !== null) {
            if ($this->stateMachine->transition(
                $session,
                $result->nextState,
                $result->nextPendingAction,
                'action-result'
            )) {
                $this->sessions->setState($session, $result->nextState->value, $result->nextPendingAction);
                $session->refresh();

                Log::info('BotEngine: state transition applied', [
                    'identifier' => SensitiveLogSanitizer::maskPhone($identifier),
                    'next_state' => $result->nextState->value,
                    'action'     => $result->nextPendingAction,
                ]);
                BotDebugTracer::trace('dispatch', 'State transition applied', [
                    'from'   => $session->state,
                    'to'     => $result->nextState->value,
                    'action' => $result->nextPendingAction,
                ]);
            } else {
                Log::warning('BotEngine: state transition blocked by state machine', [
                    'identifier'     => SensitiveLogSanitizer::maskPhone($identifier),
                    'current_state'  => $session->state,
                    'requested_next' => $result->nextState->value,
                ]);
                BotDebugTracer::trace('dispatch', 'State transition BLOCKED', [
                    'current'   => $session->state,
                    'requested' => $result->nextState->value,
                ]);
            }

            // Advance workflow step to awaiting_confirmation regardless of whether the
            // session-state transition succeeded. A stale session state (e.g. get_account_number
            // left over from a prior flow) must not prevent the workflow from progressing;
            // subsequent fast-paths (handleWorkflowConfirmation / handleWorkflowOtp) route
            // on workflow->step, not on session->state, so they will work correctly.
            if ($workflow && $result->nextState === BotState::AwaitingConfirmation) {
                $this->workflowService->advance($workflow, 'awaiting_confirmation');
            }
        }

        // 3. Reset session if workflow complete
        if ($result->workflowComplete) {
            $this->stateMachine->forceIdle($session, 'workflow-complete');
            $this->sessions->reset($session);
            if ($workflow) {
                $this->workflowService->complete($workflow);
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Confirmation handler — no OpenAI, pure yes/no
    // ─────────────────────────────────────────────────────────────────────────

    private function handleAwaitingConfirmation(
        string          $identifier,
        BotConversation $session,
        string          $text,
        BotChannel      $channel,
    ): void {
        // Guard: borrower_id must be set before a confirmed money action executes.
        // This can happen if the Redis session cache expired between collect and confirm.
        if (! $session->borrower_id) {
            if ($this->stateMachine->transition($session, BotState::AwaitingIdentity, $session->pending_action, 'confirmation-without-borrower')) {
                $this->sessions->setState($session, BotState::AwaitingIdentity->value, $session->pending_action);
                $session->refresh();
            }
            $this->sendReply($identifier, $session, "I need to verify your identity first. Please reply with your *registered email address*.");
            return;
        }

        $lower = strtolower(trim($text));

        $isNo = $this->isCancelIntent($text)
            || in_array($lower, self::DENY_WORDS, true)
            || str_starts_with($lower, 'no ');

        $isYes = in_array($lower, self::CONFIRM_WORDS, true)
            || str_starts_with($lower, 'yes')
            || str_starts_with($lower, 'confirm')
            || str_starts_with($lower, 'proceed');

        if ($isNo) {
            $this->stateMachine->forceIdle($session, 'user-cancelled-confirmation');
            $this->sessions->reset($session);
            $this->sendReply($identifier, $session, "No problem! I've cancelled that. Is there anything else I can help you with?");
            $this->sessions->appendHistory($session, $text, 'Cancelled.');
            return;
        }

        if (! $isYes) {
            $this->sendButtons($identifier, BotButtonMessage::yesNo("Please confirm or cancel to abort."));
            return;
        }

        // User confirmed — dispatch the pending action in AwaitingConfirmation context
        $pendingAction = $session->pending_action;
        $intent        = BotIntent::fromStringOrUnknown($pendingAction ?? '');

        Log::info('BotEngine: confirmation received', [
            'identifier'     => SensitiveLogSanitizer::maskPhone($identifier),
            'pending_action' => $pendingAction,
        ]);

        $context = $this->buildContext($channel, $identifier, $session, $intent, [
            'intent'       => $pendingAction,
            'action_ready' => true,
            'extracted'    => [],
        ]);

        $result = $this->router->dispatch($intent, $context);
        $this->applyActionResult($identifier, $session, $result);
        $this->sendReply($identifier, $session, $result->reply);
        $this->sessions->appendHistory($session, 'yes [confirmed]', $result->reply);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Workflow collecting handler — routes in-progress data collection back
    // to the action without touching OpenAI, preventing double-confirmation.
    // ─────────────────────────────────────────────────────────────────────────

    private function handleWorkflowCollecting(
        string          $identifier,
        BotConversation $session,
        BotWorkflow     $workflow,
        string          $text,
        BotChannel      $channel,
    ): void {
        $pending = $session->pending_data ?? [];

        // List-selection fast-path: when an action showed a selectFrom() list, the
        // next user message is the chosen row ID — merge it directly, skip OpenAI.
        $awaitingListField = $pending['_awaiting_list'] ?? null;
        if ($awaitingListField !== null) {
            $merged = [$awaitingListField => $text, '_awaiting_list' => null];
            $this->sessions->mergePendingData($session, $merged);
            $session->refresh();
            $this->workflowService->mergePayload($workflow, $merged);

            BotDebugTracer::trace('fast_path', 'List-selection fast-path — merged field directly', [
                'field' => $awaitingListField,
                'value' => $text,
            ]);
        } else {
            // Normal: let OpenAI extract recognisable fields from free-text input.
            $extracted = $this->ai->extractForWorkflow($workflow->action, $text);
            if (! empty($extracted)) {
                // Strip nulls/empty — AI returns null for fields not mentioned in the
                // message. We must not let those nulls overwrite already-confirmed values
                // (e.g. amount: 3000 confirmed earlier should survive "IKEDC, meter123").
                // Intentional clears (e.g. _awaiting_list = null) go through the
                // _awaiting_list fast-path above, never through this branch.
                $toMerge = array_filter($extracted, fn($v) => $v !== null && $v !== '');
                if (! empty($toMerge)) {
                    $this->sessions->mergePendingData($session, $toMerge);
                    $session->refresh();
                    $this->workflowService->mergePayload($workflow, $toMerge);
                }
            }
        }

        $intent  = BotIntent::fromStringOrUnknown($workflow->action);
        $context = $this->buildContext($channel, $identifier, $session, $intent, [], 'text', $text, null, $workflow);
        $result  = $this->router->dispatch($intent, $context);

        $this->applyActionResult($identifier, $session, $result, $workflow);
        $this->sendResult($identifier, $session, $result);
        $this->sessions->appendHistory($session, $text, $result->reply ?? '');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Workflow confirmation handler — authoritative yes/no for bill/money flows
    // ─────────────────────────────────────────────────────────────────────────

    private function handleWorkflowConfirmation(
        string          $identifier,
        BotConversation $session,
        BotWorkflow     $workflow,
        string          $text,
        BotChannel      $channel,
    ): void {
        if (! $session->borrower_id) {
            $this->sessions->setState($session, BotState::AwaitingIdentity->value, $workflow->action);
            $this->sendReply($identifier, $session, "I need to verify your identity first. Please reply with your *registered email address*.");
            return;
        }

        $lower = strtolower(trim($text));

        $isNo = $this->isCancelIntent($text)
            || in_array($lower, self::DENY_WORDS, true)
            || str_starts_with($lower, 'no ');

        $isYes = in_array($lower, self::CONFIRM_WORDS, true)
            || str_starts_with($lower, 'yes')
            || str_starts_with($lower, 'confirm')
            || str_starts_with($lower, 'proceed');

        if ($isNo) {
            $this->workflowService->cancel($workflow);
            $this->stateMachine->forceIdle($session, 'user-cancelled-confirmation');
            $this->sessions->reset($session);
            $this->sendReply($identifier, $session, "No problem! I've cancelled that. Is there anything else I can help you with?");
            return;
        }

        if (! $isYes) {
            $this->sendButtons($identifier, BotButtonMessage::yesNo("Please confirm or cancel to abort."));
            return;
        }

        // Advance workflow step BEFORE dispatching — prevents re-confirmation loop on duplicate delivery
        $this->workflowService->advance($workflow, 'awaiting_otp');

        $intent  = BotIntent::fromStringOrUnknown($workflow->action);
        $context = $this->buildContext(
            $channel, $identifier, $session, $intent,
            ['intent' => $workflow->action, 'action_ready' => true, 'extracted' => []],
            'text', $text, null, $workflow,
        );

        Log::info('BotEngine: workflow confirmation received', [
            'identifier' => SensitiveLogSanitizer::maskPhone($identifier),
            'action'     => $workflow->action,
        ]);

        $result = $this->router->dispatch($intent, $context);
        $this->applyActionResult($identifier, $session, $result, $workflow);
        $this->sendReply($identifier, $session, $result->reply);
        $this->sessions->appendHistory($session, 'yes [workflow-confirmed]', $result->reply);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Workflow OTP handler — verifies OTP and advances to executing
    // ─────────────────────────────────────────────────────────────────────────

    private function handleWorkflowOtp(
        string          $identifier,
        BotConversation $session,
        BotWorkflow     $workflow,
        string          $text,
        BotChannel      $channel,
    ): void {
        if (! $session->borrower_id) {
            $this->workflowService->cancel($workflow);
            $this->sessions->reset($session);
            $this->sendReply($identifier, $session, "Your session has expired. Please start again.");
            return;
        }

        $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
        if (! $borrower) {
            $this->workflowService->cancel($workflow);
            $this->sessions->reset($session);
            $this->sendReply($identifier, $session, "Account not found. Please contact support.");
            return;
        }

        if ($this->isOtpResendIntent($text)) {
            $sent = $this->otpService->generateAndSend($borrower, $workflow->action);
            $maskedEmail = SensitiveLogSanitizer::maskEmail($borrower->email);

            Log::info('BotEngine: workflow OTP resent', [
                'identifier'  => SensitiveLogSanitizer::maskPhone($identifier),
                'action'      => $workflow->action,
                'borrower_id' => $borrower->id,
                'sent'        => $sent,
            ]);

            $reply = $sent
                ? "I've sent a new 6-digit code to *{$maskedEmail}*. Enter it here to continue, or type *cancel* to abort."
                : "I couldn't send a new code right now. Please try again in a moment.";

            $this->sendReply($identifier, $session, $reply);
            $this->sessions->appendHistory($session, '[workflow OTP resend requested]', $reply);
            return;
        }

        $code = trim(preg_replace('/\D/', '', $text));

        if (strlen($code) !== 6) {
            $this->sendReply($identifier, $session, "That doesn't look like a valid code. Please enter the 6-digit code I sent to your email, or type *resend* for a new code.");
            return;
        }

        try {
            $valid = $this->otpService->verify($borrower, $code);
        } catch (\RuntimeException $e) {
            $this->sendReply($identifier, $session, $e->getMessage() . " Type 'resend code' to get a new one.");
            return;
        }

        if (! $valid) {
            $this->sendReply($identifier, $session, "That code is incorrect. Please check and try again.");
            return;
        }

        // Idempotency guard: if execution_ref is already set, the API call was already
        // dispatched (e.g. duplicate OTP webhook delivery). Abort to prevent double-charge.
        $workflow->refresh();
        if (! empty($workflow->execution_ref)) {
            Log::warning('BotEngine: duplicate OTP execution blocked', [
                'identifier'    => SensitiveLogSanitizer::maskPhone($identifier),
                'action'        => $workflow->action,
                'execution_ref' => $workflow->execution_ref,
            ]);
            $this->sendReply($identifier, $session, "This transaction is already being processed. Please wait a moment.");
            return;
        }

        // Stamp execution_ref BEFORE advancing to 'executing' — marks that we are about
        // to hit the external API so any duplicate delivery is blocked above.
        $executionRef = 'WA-EXEC-' . $workflow->id . '-' . time();
        $this->workflowService->stampExecutionRef($workflow, $executionRef);

        // Advance workflow step to 'executing' BEFORE the API call
        $this->workflowService->advance($workflow, 'executing');

        $intent  = BotIntent::fromStringOrUnknown($workflow->action);
        $context = $this->buildContext($channel, $identifier, $session, $intent, [], 'text', $text, null, $workflow);

        Log::info('BotEngine: workflow OTP verified — executing', [
            'identifier' => SensitiveLogSanitizer::maskPhone($identifier),
            'action'     => $workflow->action,
            'borrower_id'=> $borrower->id,
        ]);

        $result = $this->router->dispatch($intent, $context);
        $this->applyActionResult($identifier, $session, $result, $workflow);
        $this->sendReply($identifier, $session, $result->reply);
        $this->sessions->appendHistory($session, '[workflow OTP submitted]', $result->reply);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Action dispatch — non-money path
    // ─────────────────────────────────────────────────────────────────────────

    private function dispatchToAction(
        string          $identifier,
        BotConversation $session,
        BotIntent       $intent,
        array           $intentPayload,
        BotChannel      $channel,
        ?string         $text = null,
    ): void {
        if ($intent === BotIntent::Register && $session->borrower_id) {
            $intent = BotIntent::OpenAccount;
        }

        // Registration is WhatsApp-only — block it silently on InApp channel.
        if ($intent === BotIntent::Register && $channel === BotChannel::InApp) {
            $reply = "Account registration is only available through WhatsApp. Please use the WhatsApp chatbot to create your account.";
            $this->sendReply($identifier, $session, $reply);
            $this->sessions->appendHistory($session, $intentPayload['reply'] ?? '', $reply);
            return;
        }

        $authRequired = [
            BotIntent::SendMoney, BotIntent::BuyAirtime, BotIntent::BuyData,
            BotIntent::BuyElectricity, BotIntent::BuyCableTv,
            BotIntent::ReceiveMoney, BotIntent::QrCode, BotIntent::AccountSummary,
            BotIntent::TransactionHistory, BotIntent::TransactionSearch,
            BotIntent::SetTransferLimit, BotIntent::OpenAccount,
        ];

        if (! $session->borrower_id && in_array($intent, $authRequired, true)) {
            // Force-set without going through the state machine — AwaitingIdentity is always
            // a valid override regardless of current state (it is a safety interrupt).
            $this->sessions->setState($session, BotState::AwaitingIdentity->value, $intent->value);
            $session->refresh();
            $reply = "I need to verify your identity first. Please reply with your *registered email address*.";
            $this->sendReply($identifier, $session, $reply);
            $this->sessions->appendHistory($session, $intentPayload['reply'] ?? '', $reply);
            return;
        }

        $context = $this->buildContext($channel, $identifier, $session, $intent, $intentPayload, 'text', $text);
        BotDebugTracer::trace('dispatch', 'Action dispatched (non-money)', ['intent' => $intent->value]);
        $result  = $this->router->dispatch($intent, $context);
        BotDebugTracer::trace('result', 'Action result received', [
            'reply_preview'     => mb_substr($result->reply ?? '', 0, 120),
            'next_state'        => $result->nextState?->value,
            'workflow_complete' => $result->workflowComplete ?? false,
            'pending_updates'   => array_keys($result->pendingDataUpdates ?? []),
        ]);

        $this->guard->resetDrift($identifier);
        $this->applyActionResult($identifier, $session, $result);
        $this->sendResult($identifier, $session, $result);
        $this->sessions->appendHistory($session, $intentPayload['reply'] ?? 'confirm', $result->reply ?? '');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Money action dispatch — always collects then confirms; never executes directly
    // ─────────────────────────────────────────────────────────────────────────

    private function dispatchMoneyAction(
        string          $identifier,
        BotConversation $session,
        BotIntent       $intent,
        array           $intentPayload,
        BotChannel      $channel,
        ?string         $text = null,
        ?BotWorkflow    $workflow = null,
    ): void {
        if (! $session->borrower_id) {
            // Force-set without state machine guard — same reasoning as dispatchToAction auth gate.
            $this->sessions->setState($session, BotState::AwaitingIdentity->value, $intent->value);
            $session->refresh();
            $reply = "I need to verify your identity first. Please reply with your *registered email address*.";
            $this->sendReply($identifier, $session, $reply);
            $this->sessions->appendHistory($session, $intentPayload['reply'] ?? '', $reply);
            return;
        }

        if (! $this->stateMachine->assertMoneyActionSafe($session, $intent->value)) {
            $this->sendReply($identifier, $session, "I need to verify your identity first. Please reply with your *registered email address*.");
            return;
        }

        if (! $session->id) {
            $context = $this->buildContext($channel, $identifier, $session, $intent, $intentPayload, 'text', $text);
            $result  = $this->router->dispatch($intent, $context);
            $this->guard->resetDrift($identifier);
            $this->applyActionResult($identifier, $session, $result);
            if ($result->reply) {
                $this->sendReply($identifier, $session, $result->reply);
            }
            $this->sessions->appendHistory($session, $intentPayload['reply'] ?? 'request', $result->reply ?? '');
            return;
        }

        // Conflict detection: active workflow for a different action
        BotDebugTracer::trace('workflow', 'Money action — auth and safety passed', ['intent' => $intent->value]);
        if ($workflow && $workflow->action !== $intent->value) {
            BotDebugTracer::trace('workflow', 'Workflow conflict — different action already active', [
                'active_action'     => $workflow->action,
                'requested_action'  => $intent->value,
            ]);
            $label = str_replace('_', ' ', $workflow->action);
            $this->sendReply($identifier, $session,
                "You have an active *{$label}* in progress. Reply *cancel* to stop it, or continue with that first."
            );
            return;
        }

        // Create or refresh workflow for this action
        if (! $workflow) {
            $workflow = $this->workflowService->createOrReplace(
                (int) $session->id,
                $intent->value,
                $session->pending_data ?? [],
            );
            BotDebugTracer::trace('workflow', 'Workflow created', ['action' => $intent->value, 'step' => $workflow->step ?? 'collecting']);
        } else {
            $this->workflowService->mergePayload($workflow, $session->pending_data ?? []);
            BotDebugTracer::trace('workflow', 'Workflow merged (same action)', ['action' => $workflow->action, 'step' => $workflow->step]);
        }

        $context = $this->buildContext($channel, $identifier, $session, $intent, $intentPayload, 'text', $text, null, $workflow);
        BotDebugTracer::trace('dispatch', 'Action dispatched (money/bill)', ['intent' => $intent->value]);
        $result  = $this->router->dispatch($intent, $context);
        BotDebugTracer::trace('result', 'Money action result received', [
            'reply_preview'     => mb_substr($result->reply ?? '', 0, 120),
            'next_state'        => $result->nextState?->value,
            'workflow_complete' => $result->workflowComplete ?? false,
            'pending_updates'   => array_keys($result->pendingDataUpdates ?? []),
        ]);

        $this->guard->resetDrift($identifier);
        $this->applyActionResult($identifier, $session, $result, $workflow);
        $this->sendResult($identifier, $session, $result);
        $this->sessions->appendHistory($session, $intentPayload['reply'] ?? 'request', $result->reply ?? '');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // OTP submission handler
    // ─────────────────────────────────────────────────────────────────────────

    private function handleOtpSubmission(
        string          $identifier,
        BotConversation $session,
        string          $text,
        BotChannel      $channel,
    ): void {
        if (! $session->borrower_id) {
            $this->sendReply($identifier, $session, "I can't find your account. Please start over by typing 'register'.");
            $this->sessions->reset($session);
            return;
        }

        $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
        if (! $borrower) {
            $this->sendReply($identifier, $session, "Account not found. Please type 'register' to start again.");
            $this->sessions->reset($session);
            return;
        }

        if ($this->isOtpResendIntent($text)) {
            $otpAction = $session->pending_action ?? 'verify_existing';
            $sent = $this->otpService->generateAndSend($borrower, $otpAction);
            $maskedEmail = SensitiveLogSanitizer::maskEmail($borrower->email);

            Log::info('BotEngine: OTP resent', [
                'identifier'     => SensitiveLogSanitizer::maskPhone($identifier),
                'pending_action' => $otpAction,
                'borrower_id'    => $borrower->id,
                'sent'           => $sent,
            ]);

            $reply = $sent
                ? "I've sent a new 6-digit code to *{$maskedEmail}*. Enter it here to continue, or type *cancel* to abort."
                : "I couldn't send a new code right now. Please try again in a moment.";

            $this->sendReply($identifier, $session, $reply);
            $this->sessions->appendHistory($session, '[OTP resend requested]', $reply);
            return;
        }

        $code = trim(preg_replace('/\D/', '', $text));

        if (strlen($code) !== 6) {
            $this->sendReply($identifier, $session, "That doesn't look like a valid code. Please enter the 6-digit code I sent to your email, or type *resend* for a new code.");
            return;
        }

        try {
            $valid = $this->otpService->verify($borrower, $code);
        } catch (\RuntimeException $e) {
            $this->sendReply($identifier, $session, $e->getMessage() . " Type 'resend code' to get a new one.");
            return;
        }

        if (! $valid) {
            $this->sendReply($identifier, $session, "That code is incorrect. Please check and try again.");
            return;
        }

        $pendingAction = $session->pending_action;
        $pending       = $session->pending_data ?? [];

        Log::info('BotEngine: OTP verified', [
            'identifier'     => SensitiveLogSanitizer::maskPhone($identifier),
            'pending_action' => $pendingAction,
            'borrower_id'    => $borrower->id,
        ]);

        // Determine the target state after OTP verification.
        //
        // Identity OTP — sent by handleIdentityVerification() when the user hadn't
        // auto-authenticated.  For send_money the name-enquiry hasn't run yet
        // (no recipient_code in pending_data), so we must resume the collect →
        // confirm phase before executing.  For bill actions all fields are already
        // in pending_data from OpenAI extraction, so we execute directly.
        //
        // Transaction OTP — sent by handlePostConfirmation() after the user confirmed
        // an above-limit transfer.  All transfer details are in pending_data.
        // Always goes straight to Executing.
        $isIdentityOtp = !empty($pending['_identity_otp']);

        if ($isIdentityOtp && $pendingAction === 'send_money' && empty($pending['recipient_code'])) {
            // Resume from the collect phase so collectAndConfirm() runs the name
            // enquiry, sets recipient_code, and shows a fresh confirmation.
            $targetState  = BotState::SendingMoney;
            $targetReason = 'identity-otp-verified-collect';
        } else {
            $targetState  = BotState::Executing;
            $targetReason = 'otp-verified';
        }

        if ($this->stateMachine->transition($session, $targetState, $pendingAction, $targetReason)) {
            $this->sessions->setState($session, $targetState->value, $pendingAction);
            $session->refresh();
        }

        $intent  = BotIntent::fromStringOrUnknown($pendingAction ?? '');
        $context = $this->buildContext($channel, $identifier, $session, $intent, []);

        $result = match ($pendingAction) {
            'complete_registration' => BotActionResult::reply($this->completeRegistration($identifier, $session, $borrower)),
            'verify_existing'       => BotActionResult::reply($this->returnExistingAccount($session, $borrower)),
            'send_money'            => $this->router->dispatch(BotIntent::SendMoney,      $context),
            'buy_airtime'           => $this->router->dispatch(BotIntent::BuyAirtime,     $context),
            'buy_data'              => $this->router->dispatch(BotIntent::BuyData,        $context),
            'buy_electricity'       => $this->router->dispatch(BotIntent::BuyElectricity, $context),
            'buy_cable_tv'          => $this->router->dispatch(BotIntent::BuyCableTv,     $context),
            default                 => BotActionResult::done("Verified! Is there anything else I can help you with?"),
        };

        $this->applyActionResult($identifier, $session, $result);
        $this->sendReply($identifier, $session, $result->reply);
        // OTP code NOT recorded in history
        $this->sessions->appendHistory($session, '[verification code submitted]', $result->reply);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // No-OTP limit setter
    // ─────────────────────────────────────────────────────────────────────────

    private function handleSettingLimit(
        string          $identifier,
        BotConversation $session,
        string          $text,
        BotChannel      $channel,
    ): void {
        $normalised = strtolower(str_replace([',', ' ', '*'], '', trim($text)));
        $amount     = null;

        if (preg_match('/^(\d+(?:\.\d+)?)(k|m)?$/', $normalised, $m)) {
            $amount = (float) $m[1];
            if (($m[2] ?? '') === 'k') $amount *= 1000;
            elseif (($m[2] ?? '') === 'm') $amount *= 1_000_000;
        }

        if (! $amount || $amount <= 0) {
            $this->sendReply($identifier, $session, "Please enter a valid amount, e.g. *5000* or *10k*.");
            return;
        }

        $ceiling = (float) config('services.whatsapp.transfer_limit_ceiling', 20_000);
        if ($amount > $ceiling) {
            $this->sendReply($identifier, $session,
                "That exceeds the maximum allowed instant transfer limit of *₦" . number_format($ceiling, 2) . "*.\n\n"
                . "Please enter an amount at or below *₦" . number_format($ceiling, 2) . "*."
            );
            return;
        }

        if ($session->borrower_id) {
            $savings = Savings::withoutGlobalScopes()
                ->where('borrower_id', $session->borrower_id)
                ->whereNotNull('account_number')
                ->latest()
                ->first();

            if ($savings) {
                $savings->whatsapp_no_otp_limit = $amount;
                $savings->save();

                Log::info('BotEngine: no-OTP limit saved', [
                    'identifier'  => SensitiveLogSanitizer::maskPhone($identifier),
                    'borrower_id' => $session->borrower_id,
                    'limit'       => $amount,
                ]);
            }
        }

        $pendingAction = $session->pending_action;
        $ack           = "✅ Instant transfer limit set to *₦" . number_format($amount, 2) . "*.\n";

        if ($pendingAction === 'send_money') {
            $pending        = $session->pending_data ?? [];
            $transferAmount = isset($pending['amount']) ? (float) $pending['amount'] : null;

            if ($transferAmount) {
                $ack .= "Resuming your transfer of *₦" . number_format($transferAmount, 2) . "*…";
                $this->sendReply($identifier, $session, $ack);

                if ($this->stateMachine->transition($session, BotState::SendingMoney, 'send_money', 'limit-set-resume')) {
                    $this->sessions->setState($session, BotState::SendingMoney->value, 'send_money');
                    $session->refresh();
                }

                $intent   = BotIntent::SendMoney;
                $workflow  = $session->id ? $this->workflowService->findActive((int) $session->id) : null;
                $context  = $this->buildContext($channel, $identifier, $session, $intent, [
                    'intent'       => 'send_money',
                    'action_ready' => true,
                    'extracted'    => [],
                ], 'text', null, null, $workflow);

                $result = $this->router->dispatch($intent, $context);
                $this->applyActionResult($identifier, $session, $result, $workflow);
                $this->sendReply($identifier, $session, $result->reply);
                return;
            }
        }

        $this->stateMachine->forceIdle($session, 'limit-set-no-resume');
        $this->sessions->reset($session);
        $ack .= "Transfers at or below this amount will go through instantly. How can I help you?";
        $this->sendReply($identifier, $session, $ack);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Account selection handler
    // ─────────────────────────────────────────────────────────────────────────

    private function handleAccountSelection(
        string          $identifier,
        BotConversation $session,
        string          $text,
        BotChannel      $channel,
    ): void {
        $pendingAction    = $session->pending_action;
        $requiredCurrency = $session->pending_data['_debit_currency'] ?? 'NGN';

        $accounts = Savings::withoutGlobalScopes()
            ->where('borrower_id', $session->borrower_id)
            ->whereNotNull('account_number')
            ->where('status', 'Active')
            ->where(function ($q) use ($requiredCurrency) {
                $q->where('currency', $requiredCurrency);
                if ($requiredCurrency === 'NGN') {
                    $q->orWhereNull('currency');
                }
            })
            ->get();

        $lower   = strtolower(trim($text));
        $matched = null;

        if (preg_match('/^\d+$/', $lower)) {
            $matched = $accounts[(int) $lower - 1] ?? null;
        }

        if (! $matched) {
            foreach ($accounts as $acc) {
                if (($acc->wa_label && $lower === strtolower($acc->wa_label))
                    || ($acc->account_type && $lower === strtolower($acc->account_type))) {
                    $matched = $acc;
                    break;
                }
            }
        }

        if (! $matched) {
            foreach ($accounts as $acc) {
                $label = strtolower($acc->wa_label ?? '');
                if ($label && str_contains($label, $lower)) {
                    $matched = $acc;
                    break;
                }
            }
        }

        if (! $matched) {
            $resolver = app(SavingsAccountResolver::class);
            $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
            $reply    = "I didn't recognise that. " . $resolver->disambiguateReply(
                (int) $session->borrower_id,
                $borrower?->first_name ?? 'there',
                $requiredCurrency
            );
            $this->sendReply($identifier, $session, $reply);
            return;
        }

        $this->sessions->mergePendingData($session, ['source_savings_id' => $matched->id]);
        $this->sessions->setState($session, BotState::Idle->value, $pendingAction);
        $session->refresh();

        $intent   = BotIntent::fromStringOrUnknown($pendingAction ?? '');
        $workflow  = $session->id ? $this->workflowService->findActive((int) $session->id) : null;
        $context  = $this->buildContext($channel, $identifier, $session, $intent, [
            'intent'       => $pendingAction,
            'action_ready' => true,
            'extracted'    => [],
        ], 'text', null, null, $workflow);

        $result = $this->router->dispatch($intent, $context);
        $this->applyActionResult($identifier, $session, $result, $workflow);
        $this->sendResult($identifier, $session, $result);
        $this->sessions->appendHistory($session, 'account selected', $result->reply ?? '');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Image message handler
    // ─────────────────────────────────────────────────────────────────────────

    private function handleImageMessage(
        string          $identifier,
        BotConversation $session,
        string          $mediaId,
        ?string         $caption,
        BotChannel      $channel,
    ): void {
        // ── Registration state: KYC selfie — do NOT attempt QR/OCR ─────────────
        // Check state first, before downloading binary, to avoid misidentifying a
        // selfie as a QR code or a payment account image.
        if ($session->state === BotState::Registering->value) {
            $context = $this->buildContext(
                $channel, $identifier, $session, BotIntent::Register,
                ['intent' => 'register', 'action_ready' => true, 'extracted' => []],
                'image', $caption, $mediaId
            );

            $result = $this->router->dispatch(BotIntent::Register, $context);
            $this->applyActionResult($identifier, $session, $result);

            if (! $result->workflowComplete) {
                $this->sessions->setState($session, BotState::Registering->value);
                $session->refresh();
            }

            $this->sendResult($identifier, $session, $result);
            $this->sessions->appendHistory($session, '[image sent]', $result->reply ?? '');
            return;
        }

        // ── Payment states: try QR decode first, then OCR ───────────────────────
        $imageBinary = $this->sender->downloadMedia($mediaId);

        if ($imageBinary) {
            $qrText = $this->qrDecoder->decodeFromBinary($imageBinary);
            if ($qrText) {
                $accountData = $this->qrCodeService->decodePayload($qrText);
                if ($accountData && ! empty($accountData['account_number'])) {
                    $this->handleQrPayment($identifier, $session, $accountData, $caption, 'qr', $channel);
                    return;
                }
            }

            $extracted = $this->imageExtractor->extractPaymentDetails($imageBinary, $caption);
            if ($extracted && ! empty($extracted['account_number'])) {
                $accountData = [
                    'account_number' => $extracted['account_number'],
                    'bank_name'      => $extracted['bank_name'] ?? null,
                    'account_name'   => null,
                ];
                $this->handleQrPayment($identifier, $session, $accountData, $caption, 'ocr', $channel);
                return;
            }

            // Partial extraction: bank/amount found but account number missing.
            // Save what we have and ask only for the missing piece.
            if ($extracted && (! empty($extracted['bank_name']) || ! empty($extracted['amount']))) {
                $data = array_filter([
                    'bank_name' => $extracted['bank_name'] ?? null,
                    'amount'    => $extracted['amount']    ?? null,
                ], fn($v) => $v !== null);
                $this->sessions->mergePendingData($session, $data);
                $this->sessions->setState($session, BotState::SendingMoney->value, 'send_money');

                $parts = [];
                if (! empty($extracted['bank_name'])) $parts[] = $extracted['bank_name'];
                if (! empty($extracted['amount']))    $parts[] = '₦' . number_format((float) $extracted['amount'], 2);
                $found = implode(' and ', $parts);

                $this->sendReply($identifier, $session,
                    "I found {$found} in the image, but couldn't read the 10-digit account number clearly.\n\n"
                    . "Please type the account number and I'll complete the transfer."
                );
                return;
            }
        }

        $this->sendReply($identifier, $session, "I couldn't find any account details in that image. Please send a clearer image showing the 10-digit account number, or scan a Rex QR code.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // QR / OCR payment flow
    // ─────────────────────────────────────────────────────────────────────────

    private function handleQrPayment(
        string          $identifier,
        BotConversation $session,
        array           $accountData,
        ?string         $caption,
        string          $source,
        BotChannel      $channel,
    ): void {
        $amount = null;
        if ($caption !== null && $caption !== '') {
            $normalised = str_replace([',', ' ', '*'], '', $caption);
            if (preg_match('/(\d+(?:\.\d+)?)/', $normalised, $m)) {
                $val = (float) $m[1];
                if ($val > 0) $amount = $val;
            }
        }

        $accountName  = $accountData['account_name'] ?? null;
        $bankName     = $accountData['bank_name'] ?? '';
        $accountNo    = $accountData['account_number'];
        $sourceLabel  = $source === 'ocr' ? 'I read the image' : 'I scanned the QR code';
        $displayName  = $accountName ?? $accountNo;

        if (! $session->borrower_id) {
            $data = array_filter([
                'account_number' => $accountNo,
                'bank_name'      => $bankName ?: null,
                'account_name'   => $accountName,
                'amount'         => $amount,
            ], fn($v) => $v !== null);

            $this->sessions->mergePendingData($session, $data);
            $this->sessions->setState($session, BotState::AwaitingIdentity->value, 'send_money');

            $amountLine      = $amount ? " *₦" . number_format($amount, 2) . "*" : '';
            $beneficiaryLine = $bankName !== ''
                ? "*{$displayName}* ({$bankName} — {$accountNo})"
                : "*{$displayName}* ({$accountNo})";

            $reply = "{$sourceLabel} and found account {$beneficiaryLine}.\n\n"
                   . "To send{$amountLine}, I need to verify your identity first. "
                   . "Please reply with your *registered email address*.";
            $this->sendReply($identifier, $session, $reply);
            return;
        }

        // For OCR source, attempt to resolve the extracted bank name to a bank code
        // so SendMoneyAction doesn't have to make a second getBanks() call.
        $resolvedBankCode = null;
        if ($source === 'ocr' && $bankName !== '') {
            $resolvedBankCode = $this->bankResolver->resolveCode($bankName);
        }

        $data = array_filter([
            'account_number' => $accountNo,
            'bank_name'      => $bankName ?: null,
            'bank_code'      => $resolvedBankCode,
            'account_name'   => $accountName,
            'amount'         => $amount,
        ], fn($v) => $v !== null);

        $this->sessions->mergePendingData($session, $data);
        $this->sessions->setState($session, BotState::SendingMoney->value, 'send_money');
        $session->refresh();

        if ($amount) {
            $context = $this->buildContext($channel, $identifier, $session, BotIntent::SendMoney, [
                'intent'       => 'send_money',
                'action_ready' => true,
                'extracted'    => [],
            ], 'image', $caption);

            $result = $this->router->dispatch(BotIntent::SendMoney, $context);
            $this->applyActionResult($identifier, $session, $result);
            $this->sendReply($identifier, $session, $result->reply);
        } else {
            $imageLabel = $source === 'ocr' ? 'Image read' : 'QR code scanned';
            $reply = "{$imageLabel}!\n\n"
                   . ($accountName ? "*{$accountName}*\n" : '')
                   . ($bankName !== '' ? "{$bankName} — {$accountNo}\n\n" : "{$accountNo}\n\n")
                   . "How much would you like to send?";
            $this->sendReply($identifier, $session, $reply);
            $this->sessions->appendHistory($session, '[image sent]', $reply);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Identity verification
    // ─────────────────────────────────────────────────────────────────────────

    private function handleIdentityVerification(
        string          $identifier,
        BotConversation $session,
        string          $text,
        BotChannel      $channel,
    ): void {
        $email        = strtolower(trim($text));
        $phoneVariants = ($channel === BotChannel::WhatsApp)
            ? $this->phoneVariants($identifier)
            : [];

        $borrower = ($channel === BotChannel::WhatsApp)
            ? Borrower::withoutGlobalScopes()
                ->whereIn('phone', $phoneVariants)
                ->where('email', $email)
                ->first()
            : Borrower::withoutGlobalScopes()
                ->where('email', $email)
                ->where('id', $channel->borrowerIdFromIdentifier($identifier))
                ->first();

        if (! $borrower) {
            // On WhatsApp, distinguish "wrong email for a registered number" from
            // "this number isn't registered at all" so the user gets a useful message.
            if ($channel === BotChannel::WhatsApp) {
                $byPhone = Borrower::withoutGlobalScopes()
                    ->whereIn('phone', $phoneVariants)
                    ->first();

                if ($byPhone) {
                    // Phone IS registered — only the email is wrong. Stay in AwaitingIdentity.
                    $this->sendReply($identifier, $session,
                        "That email address doesn't match what we have on file for this WhatsApp number.\n\n"
                        . "Please reply with your *registered email address* to continue, or type *cancel*."
                    );
                    return;
                }
            }

            // Phone not registered → ask first; do NOT auto-start registration.
            // If we transitioned to Registering here, the user's next message
            // (e.g. "no" or a typo) would be silently swallowed as a first-name answer.
            $this->stateMachine->forceIdle($session, 'identity-not-found-unregistered');
            $this->sessions->reset($session);

            $this->sendButtons($identifier, new BotButtonMessage(
                body:    "I couldn't find an account linked to that email address or WhatsApp number.\n\nWould you like to create a new account?",
                buttons: [
                    ['id' => 'register', 'title' => '✅ Register'],
                    ['id' => 'cancel',   'title' => '❌ Cancel'],
                ],
            ));
            return;
        }

        $this->sessions->attachBorrower($session, $borrower->id);
        $session->refresh();

        $otpAction   = $session->pending_action ?? 'verify_existing';
        $maskedEmail = $this->maskEmail($borrower->email ?? '');

        // Mark that this OTP is for identity verification so handleOtpSubmission()
        // knows to resume the collection phase (not jump straight to Executing).
        $this->sessions->mergePendingData($session, ['_identity_otp' => true]);

        $this->otpService->generateAndSend($borrower, $otpAction);

        if ($this->stateMachine->transition($session, BotState::AwaitingOtp, $otpAction, 'identity-verified')) {
            $this->sessions->setState($session, BotState::AwaitingOtp->value, $otpAction);
        }

        Log::info('BotEngine: identity verified — OTP sent', [
            'identifier'  => SensitiveLogSanitizer::maskPhone($identifier),
            'borrower_id' => $borrower->id,
            'otp_action'  => $otpAction,
        ]);

        $this->sendReply($identifier, $session,
            "Found your account! I've sent a 6-digit code to *{$maskedEmail}*.\n\n"
            . "Enter the code to continue, or type *cancel* to stop."
        );
    }

    private function resumeAfterIdentityVerified(string $identifier, BotConversation $session): void
    {
        $pendingAction = $session->pending_action;
        $borrower      = Borrower::withoutGlobalScopes()->find($session->borrower_id);
        $firstName     = $borrower?->first_name ?? 'there';

        if ($pendingAction) {
            $intent   = BotIntent::fromStringOrUnknown($pendingAction);
            $newState = $intent->mapsToState();
            $this->sessions->setState($session, $newState->value);
            $session->refresh();

            $channel  = BotChannel::fromIdentifier($identifier);
            $workflow  = $session->id ? $this->workflowService->findActive((int) $session->id) : null;
            $context  = $this->buildContext($channel, $identifier, $session, $intent, [
                'intent'       => $pendingAction,
                'action_ready' => true,
                'extracted'    => [],
            ], 'text', null, null, $workflow);

            $result = $this->router->dispatch($intent, $context);
            $this->applyActionResult($identifier, $session, $result, $workflow);
            $this->sendResult($identifier, $session, $result);
        } else {
            $this->sessions->setState($session, BotState::Idle->value);
            $this->sendReply($identifier, $session, "Welcome back, {$firstName}! How can I help you today?");
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Registration handlers
    // ─────────────────────────────────────────────────────────────────────────

    private function handleRegistrationInput(string $identifier, BotConversation $session, string $text): void
    {
        $channel = BotChannel::fromIdentifier($identifier);

        // Registration is WhatsApp-only — if an InApp session somehow ends up in
        // Registering state, clear it out gracefully.
        if ($channel !== BotChannel::WhatsApp) {
            $this->stateMachine->forceIdle($session, 'inapp-register-blocked');
            $this->sessions->reset($session);
            $this->sendReply($identifier, $session,
                "Account registration is only available through WhatsApp. Please use the WhatsApp chatbot to create your account."
            );
            return;
        }

        if (in_array(strtolower(trim($text)), ['cancel', 'stop', 'quit'], true)) {
            $this->stateMachine->forceIdle($session, 'registration-cancelled');
            $this->sessions->reset($session);
            $reply = "Registration cancelled. Type *register* whenever you'd like to try again.";
            $this->sendReply($identifier, $session, $reply);
            $this->sessions->appendHistory($session, $text, $reply);
            return;
        }

        $context = $this->buildContext(
            $channel, $identifier, $session, BotIntent::Register,
            ['intent' => 'register', 'action_ready' => true, 'extracted' => []],
            'text', $text
        );

        $result = $this->router->dispatch(BotIntent::Register, $context);
        $this->applyActionResult($identifier, $session, $result);

        // Keep the session firmly in Registering state for every intermediate result.
        // Without this, a result with nextState=null (collect/collectWithButtons) would
        // leave the session in whatever state applyActionResult last set, causing subsequent
        // messages to fall through to OpenAI instead of the registration fast-path.
        if (! $result->workflowComplete) {
            $this->sessions->setState($session, BotState::Registering->value);
            $session->refresh();
        }

        $this->sendResult($identifier, $session, $result);
        $this->sessions->appendHistory($session, $text, $result->reply ?? '');
    }

    private function completeRegistration(string $identifier, BotConversation $session, Borrower $borrower): string
    {
        $borrower->status            = 'active';
        $borrower->phone_verified_at = now();
        $borrower->save();

        $result = $this->savingsAccountService->createSavingsAccount([
            'borrower_id'  => $borrower->id,
            'first_name'   => $borrower->first_name,
            'last_name'    => $borrower->last_name,
            'account_name' => $borrower->first_name . ' ' . $borrower->last_name,
            'account_type' => 'individual',
            'company_id'   => (int) ($borrower->company_id ?? config('app.company_id', 9)),
            'branch_id'    => (int) ($borrower->branch_id ?? 1),
            'phone'        => $borrower->phone,
            'email'        => $borrower->email,
        ], true);

        $this->stateMachine->forceIdle($session, 'registration-complete');
        $this->sessions->reset($session);

        if ($result['ok'] ?? false) {
            $accountNumber = $result['data']['account_number'] ?? 'N/A';
            $bankName      = $result['data']['bank_name'] ?? 'Rex';
            return "Welcome to Rex, {$borrower->first_name}! 🎉\n\n"
                 . "Your account has been created successfully.\n\n"
                 . "Account Number: *{$accountNumber}*\n"
                 . "Bank: {$bankName}\n\n"
                 . "You can now send money, buy airtime, check your balance and more. How can I help you today?";
        }

        Log::error('BotEngine: savings account creation failed', ['borrower_id' => $borrower->id]);

        return "Your account has been verified, {$borrower->first_name}! "
             . "We're setting up your account number — it will be ready shortly. "
             . "Type 'my account' anytime to check. Is there anything else I can help you with?";
    }

    private function returnExistingAccount(BotConversation $session, Borrower $borrower): string
    {
        $savings = Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrower->id)
            ->whereNotNull('account_number')
            ->latest()
            ->first();

        $this->stateMachine->forceIdle($session, 'verify-existing-complete');
        $this->sessions->reset($session);

        if (! $savings) {
            return "Welcome back, {$borrower->first_name}! Your identity has been verified. "
                 . "It looks like you don't have an account number yet — type 'open account' and I'll set one up for you.";
        }

        return "Welcome back, {$borrower->first_name}! ✅ Identity verified.\n\n"
             . "Account Name:   *{$savings->account_name}*\n"
             . "Account Number: *" . SensitiveLogSanitizer::maskAccountNumber($savings->account_number) . "*\n"
             . "Bank:           *" . ($savings->bank_name ?? 'Rex MFBank') . "*\n"
             . "Balance:        *₦" . number_format((float) $savings->available_balance, 2) . "*\n\n"
             . "How can I help you today?";
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FAQ helper
    // ─────────────────────────────────────────────────────────────────────────

    private function tryAnswerFaq(string $identifier, BotConversation $session, string $text, BotChannel $channel): bool
    {
        $result = $this->faqAnswers->answer(
            $text,
            $channel->value,
            $this->companyIdForSession($session),
            $identifier,
            $session->borrower_id ? (int) $session->borrower_id : null,
            true
        );

        if (! ($result['handled'] ?? false) || empty($result['reply'])) {
            return false;
        }

        $reply = (string) $result['reply'];
        $hint  = $this->faqWorkflowHint($session);
        if ($hint !== null) {
            $reply .= "\n\n" . $hint;
        }

        $this->sendReply($identifier, $session, $reply);
        $this->sessions->appendHistory($session, $text, $reply);
        return true;
    }

    private function faqWorkflowHint(BotConversation $session): ?string
    {
        return match ($session->state) {
            BotState::AwaitingIdentity->value    => 'Your verification is still pending. Reply with your registered email to continue, or type cancel.',
            BotState::AwaitingOtp->value         => 'Your verification is still pending. Enter the 6-digit code to continue, or type cancel.',
            BotState::AwaitingConfirmation->value => 'Your request is waiting for your approval. Reply *yes* to confirm or *cancel* to abort.',
            BotState::SettingLimit->value        => 'Your transfer is still waiting for an instant transfer limit. Send the limit amount or type cancel.',
            BotState::Registering->value         => 'Your account setup is still in progress. Send the requested detail or type cancel.',
            BotState::SendingMoney->value, BotState::BuyingAirtime->value,
            BotState::BuyingData->value, BotState::BuyingElectricity->value,
            BotState::BuyingCableTv->value, BotState::OpeningAccount->value
                => 'Your previous request is still open. Send the requested detail or type cancel.',
            default => null,
        };
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Auto-authentication
    // ─────────────────────────────────────────────────────────────────────────

    private function tryAutoAuthenticate(BotChannel $channel, string $identifier, BotConversation $session): void
    {
        if ($channel === BotChannel::InApp) {
            $borrowerId = $channel->borrowerIdFromIdentifier($identifier);
            if ($borrowerId) {
                $exists = Borrower::withoutGlobalScopes()->where('id', $borrowerId)->exists();
                if (! $exists) {
                    Log::warning('BotEngine: auto-auth — in-app borrower_id not found', [
                        'identifier'  => $identifier,
                        'borrower_id' => $borrowerId,
                    ]);
                    BotDebugTracer::trace('session', 'Auto-auth — in-app borrower not found, skipping attach', ['borrower_id' => $borrowerId]);
                    return;
                }
                $this->sessions->attachBorrower($session, $borrowerId);
                Log::info('BotEngine: auto-auth from in-app session', [
                    'identifier'  => $identifier,
                    'borrower_id' => $borrowerId,
                ]);
                BotDebugTracer::trace('session', 'Auto-auth — in-app identifier matched', ['borrower_id' => '***' . substr((string) $borrowerId, -3)]);
            } else {
                BotDebugTracer::trace('session', 'Auto-auth — in-app, no borrower_id extracted');
            }
            return;
        }

        $borrower = Borrower::withoutGlobalScopes()
            ->whereIn('phone', $this->phoneVariants($identifier))
            ->first();

        if (!$borrower) {
            BotDebugTracer::trace('session', 'Auto-auth — phone lookup failed, unauthenticated');
            return;
        }

        $this->sessions->attachBorrower($session, $borrower->id);
        Log::info('BotEngine: auto-auth succeeded', [
            'identifier'  => SensitiveLogSanitizer::maskPhone($identifier),
            'borrower_id' => $borrower->id,
        ]);
        BotDebugTracer::trace('session', 'Auto-auth — phone lookup succeeded', ['borrower_id' => '***' . substr((string) $borrower->id, -3)]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Utilities
    // ─────────────────────────────────────────────────────────────────────────

    private function buildContext(
        BotChannel      $channel,
        string          $identifier,
        BotConversation $session,
        BotIntent       $intent,
        array           $intentPayload,
        string          $messageType = 'text',
        ?string         $text        = null,
        ?string         $mediaId     = null,
        ?BotWorkflow    $workflow    = null,
    ): BotActionContext {
        return new BotActionContext(
            channel:       $channel,
            identifier:    $identifier,
            borrowerId:    $session->borrower_id ? (int) $session->borrower_id : null,
            messageType:   $messageType,
            text:          $text,
            mediaId:       $mediaId,
            session:       $session,
            intent:        $intent,
            intentPayload: $intentPayload,
            workflow:      $workflow,
        );
    }

    /**
     * Route a BotActionResult to the appropriate send method:
     *   list    → interactive list sheet (WhatsApp) / bot_list socket event (InApp)
     *   buttons → interactive reply buttons (WhatsApp) / bot_buttons socket event (InApp)
     *   text    → plain text message
     */
    private function sendResult(string $identifier, BotConversation $session, BotActionResult $result): void
    {
        if ($result->list !== null) {
            $this->sender->sendList($identifier, $result->list);
            return;
        }
        if ($result->buttons !== null) {
            $this->sender->sendButtons($identifier, $result->buttons);
            return;
        }
        if ($result->reply) {
            $this->sendReply($identifier, $session, $result->reply);
        }
    }

    private function sendReply(string $identifier, BotConversation $session, string $reply): void
    {
        $this->sender->sendText($identifier, $this->replyRenderer->render($session, $reply));
    }

    private function sendButtons(string $identifier, BotButtonMessage $buttons): void
    {
        $this->sender->sendButtons($identifier, $buttons);
    }

    private function sendMainMenu(string $identifier, BotConversation $session): void
    {
        $list = new BotListMessage(
            body:       "👋 Hello! I'm Rex, your banking assistant.\n\nWhat would you like to do today?",
            buttonText: 'See Options',
            sections:   [
                [
                    'title' => 'Payments',
                    'rows'  => [
                        ['id' => 'send_money',    'title' => 'Send Money',    'description' => 'Transfer to any bank account'],
                        ['id' => 'receive_money', 'title' => 'Receive Money', 'description' => 'Get your account details'],
                    ],
                ],
                [
                    'title' => 'Bills & Airtime',
                    'rows'  => [
                        ['id' => 'buy_airtime',     'title' => 'Buy Airtime',     'description' => 'MTN, Airtel, Glo, 9mobile'],
                        ['id' => 'buy_data',        'title' => 'Buy Data',        'description' => 'Data bundles for any network'],
                        ['id' => 'buy_electricity', 'title' => 'Buy Electricity', 'description' => 'Recharge your electricity meter'],
                        ['id' => 'buy_cable_tv',    'title' => 'Buy Cable TV',    'description' => 'DSTV, GOtv, Startimes'],
                    ],
                ],
                [
                    'title' => 'Savings & Investments',
                    'rows'  => [
                        ['id' => 'target_savings', 'title' => 'Target Savings', 'description' => 'Save towards a goal'],
                        ['id' => 'invest',         'title' => 'Invest',         'description' => 'Grow your money'],
                    ],
                ],
                [
                    'title' => 'Account',
                    'rows'  => [
                        ['id' => 'account_summary',     'title' => 'Check Balance',  'description' => 'View your account balance'],
                        ['id' => 'transaction_history', 'title' => 'Transactions',   'description' => 'Recent transaction history'],
                    ],
                ],
            ],
        );

        $this->sender->sendList($identifier, $list);
    }

    private function buildAiContext(BotConversation $session): array
    {
        $context = [];

        if ($session->borrower_id) {
            $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
            if ($borrower) {
                $context['borrower_name'] = $borrower->first_name . ' ' . $borrower->last_name;
                $savings = Savings::withoutGlobalScopes()
                    ->where('borrower_id', $borrower->id)
                    ->first();
                if ($savings) {
                    $context['account_number'] = SensitiveLogSanitizer::maskAccountNumber((string) $savings->account_number);
                }
            }
        }

        $context['preferred_reply_style'] = $session->pending_data['preferred_reply_style'] ?? 'english';
        $context['current_state']         = $session->state ?? 'idle';

        return $context;
    }

    private function companyIdForSession(BotConversation $session): ?int
    {
        if ($session->borrower_id) {
            $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
            if ($borrower?->company_id) {
                return (int) $borrower->company_id;
            }
        }

        return config('app.company_id');
    }

    /**
     * Delete the pending pre-registration record for this identifier if — and
     * only if — it has not been completed and no borrower has been created from it.
     * Safe to call unconditionally; does nothing if no eligible record exists.
     */
    private function deleteAbandonedPreReg(string $identifier, BotConversation $session): void
    {
        // Normalise WhatsApp international number → local (234XXXXXXXXXX → 0XXXXXXXXXX)
        $digits = preg_replace('/\D/', '', $identifier);
        $phone  = (str_starts_with($digits, '234') && strlen($digits) === 13)
            ? '0' . substr($digits, 3)
            : $identifier;

        // completed_at IS NULL + borrower_id IS NULL are the safety guards —
        // we never touch a record that has already produced a borrower account.
        // We intentionally skip the company_id filter: it may be unavailable for
        // unregistered sessions and the phone + null guards are sufficient.
        $deleted = PreRegistrationOtp::where('phone', $phone)
            ->whereNull('completed_at')
            ->whereNull('borrower_id')
            ->delete();

        if ($deleted) {
            Log::info('BotEngine: deleted abandoned pre-registration(s) on cancel', [
                'count' => $deleted,
                'phone' => SensitiveLogSanitizer::maskPhone($phone),
            ]);
        }
    }

    private function detectWorkflowEscapeIntent(string $text): ?BotIntent
    {
        $lower = strtolower(trim(preg_replace('/\s+/', ' ', $text)));
        foreach (self::WORKFLOW_ESCAPE_KEYWORDS as $phrase => $intentValue) {
            if ($lower === $phrase || str_starts_with($lower, $phrase . ' ')) {
                return BotIntent::fromStringOrUnknown($intentValue);
            }
        }
        return null;
    }

    private function isCancelIntent(string $text): bool
    {
        $lower = strtolower(trim($text));
        foreach (self::CANCEL_KEYWORDS as $kw) {
            if ($lower === $kw || str_starts_with($lower, $kw . ' ')) return true;
        }
        return false;
    }

    private function isLoginIntent(string $text): bool
    {
        $lower = strtolower(trim($text));
        foreach (self::LOGIN_KEYWORDS as $kw) {
            if ($lower === $kw || str_starts_with($lower, $kw . ' ')) return true;
        }
        return false;
    }

    private function isGreetingIntent(string $text): bool
    {
        $lower = strtolower(trim($text));
        foreach (self::GREETING_KEYWORDS as $kw) {
            if ($lower === $kw || str_starts_with($lower, $kw . ' ')) return true;
        }
        return false;
    }

    private function isRegisterKeyword(string $text): bool
    {
        $lower    = strtolower(trim($text));
        $keywords = [
            'register', 'registration', 'new account', 'create account',
            'open account', 'sign up', 'signup', 'create new account',
        ];
        foreach ($keywords as $kw) {
            if ($lower === $kw || str_starts_with($lower, $kw . ' ')) {
                return true;
            }
        }
        return false;
    }

    private function isOtpResendIntent(string $text): bool
    {
        $lower = strtolower(trim(preg_replace('/\s+/', ' ', $text)));
        foreach (self::OTP_RESEND_KEYWORDS as $kw) {
            if ($lower === $kw || str_starts_with($lower, $kw . ' ')) return true;
        }
        return false;
    }

    private function registrationComplete(array $pending): bool
    {
        $required = ['first_name', 'last_name', 'email', 'dob', 'id_type', 'id_value', 'passport_media_id'];
        foreach ($required as $field) {
            if (empty($pending[$field])) return false;
        }
        return true;
    }

    private function maskEmail(string $email): string
    {
        return SensitiveLogSanitizer::maskEmail($email);
    }

    private function phoneVariants(string $phone): array
    {
        $digits   = preg_replace('/\D/', '', $phone);
        $variants = [$digits, '+' . $digits];

        if (str_starts_with($digits, '234') && strlen($digits) === 13) {
            $withLeadingZero    = '0' . substr($digits, 3);
            $withoutLeadingZero = substr($digits, 3);
            $variants[]         = $withLeadingZero;
            $variants[]         = $withoutLeadingZero;
            $variants[]         = '+234' . substr($digits, 3);
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $international = '234' . substr($digits, 1);
            $variants[]    = $international;
            $variants[]    = '+' . $international;
            $variants[]    = substr($digits, 1);
        }

        return array_unique($variants);
    }
}
