<?php

namespace App\Http\Controllers;

use App\Models\BotConversation;
use App\Models\BotWorkflow;
use App\Services\Bot\BotDebugTracer;
use App\Services\Bot\BotEngine;
use App\Services\Bot\CapturingSender;
use App\Services\WhatsApp\ConversationSessionService;
use App\Services\WhatsApp\OtpService;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BotDebugController extends Controller
{
    public function __construct(
        private ConversationSessionService $sessions,
    ) {}

    public function page(): \Illuminate\View\View
    {
        return view('admin.bot.simulate');
    }

    public function simulate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier'    => 'nullable|string|max:100',
            'message'       => 'required|string|max:2000',
            'type'          => 'nullable|in:text,image',
            'reset_session' => 'nullable|boolean',
        ]);

        $identifier   = trim($data['identifier'] ?? 'debug_test');
        $message      = $data['message'];
        $type         = $data['type'] ?? 'text';
        $resetSession = (bool) ($data['reset_session'] ?? false);

        // Optionally wipe session before simulating
        if ($resetSession) {
            $conv = BotConversation::where('phone', $identifier)->first();
            if ($conv) {
                $this->sessions->clear($conv);
            }
        }

        // Snapshot state BEFORE
        $before = $this->snapshotSession($identifier);

        // Suppress OTP email: override OtpService so generateAndSend saves to DB
        // but does not dispatch the email. The generated OTP is included in the response.
        $debugOtp = null;
        $otpCapture = new class($debugOtp) extends OtpService {
            public ?int $lastOtp = null;

            public function generateAndSend(\App\Models\Borrower $borrower, string $purpose = 'transaction'): bool
            {
                $otp = random_int(100000, 999999);
                $borrower->otp            = base64_encode($otp);
                $borrower->otp_expires_at = now()->addMinutes(5);
                $borrower->save();
                $this->lastOtp = $otp;
                return true;
            }
        };

        // Swap WhatsAppSender for CapturingSender so no real messages are sent
        $capturingSender = new CapturingSender();
        app()->instance(WhatsAppSender::class, $capturingSender);
        app()->instance(OtpService::class, $otpCapture);

        $tracerEnabled = (bool) env('BOT_DEBUG_TRACER', false);
        if ($tracerEnabled) {
            BotDebugTracer::enable();
        }

        try {
            $engine = app(BotEngine::class);
            $engine->handle($identifier, 'debug-' . uniqid(), $type, $message, null);
        } catch (\Throwable $e) {
            $trace = $tracerEnabled ? BotDebugTracer::flush() : [];
            return response()->json([
                'error'          => $e->getMessage(),
                'session_before' => $before,
                'session_after'  => $this->snapshotSession($identifier),
                'replies'        => $capturingSender->getCaptured(),
                'trace'          => $trace,
            ], 500);
        } finally {
            // Always release the overrides so they don't leak into other requests
            app()->forgetInstance(WhatsAppSender::class);
            app()->forgetInstance(OtpService::class);
        }

        $trace = $tracerEnabled ? BotDebugTracer::flush() : [];

        // Snapshot state AFTER
        $after = $this->snapshotSession($identifier);

        return response()->json([
            'reply'          => $capturingSender->firstReply(),
            'all_sends'      => $capturingSender->getCaptured(),
            'otp_generated'  => $otpCapture->lastOtp,
            'session_before' => $before,
            'session_after'  => $after,
            'trace'          => $trace,
        ]);
    }

    private function snapshotSession(string $identifier): array
    {
        $conv     = BotConversation::where('phone', $identifier)->first();
        $workflow = $conv
            ? BotWorkflow::where('bot_conversation_id', $conv->id)
                ->whereNotIn('step', ['done', 'cancelled', 'failed'])
                ->latest()
                ->first()
            : null;

        return [
            'state'          => $conv?->state ?? 'idle',
            'pending_action' => $conv?->pending_action,
            'pending_data'   => $conv?->pending_data ?? [],
            'borrower_id'    => $conv?->borrower_id,
            'workflow'       => $workflow ? [
                'action' => $workflow->action,
                'step'   => $workflow->step,
                'payload'=> $workflow->payload ?? [],
            ] : null,
        ];
    }
}
