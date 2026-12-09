<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWhatsAppInboundMessageJob;
use App\Models\WhatsAppInboundMessage;
use App\Support\SensitiveLogSanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /**
     * GET /webhook/whatsapp
     * Meta sends this to verify the webhook endpoint ownership.
     */
    public function verify(Request $request): mixed
    {
        $mode      = $request->query('hub_mode');
        $token     = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === config('services.whatsapp.verify_token')) {
            Log::info('WhatsApp webhook verified successfully.');
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        Log::warning('WhatsApp webhook verification failed.', [
            'mode'  => $mode,
            'token' => $token,
        ]);

        return response()->json(['error' => 'Forbidden'], 403);
    }

    /**
     * POST /webhook/whatsapp
     * Receives all incoming WhatsApp messages and status updates.
     */
    public function receive(Request $request): JsonResponse
    {
        // Always acknowledge immediately — Meta retries if we don't respond fast
        if (! $this->verifySignature($request)) {
            Log::warning('WhatsApp webhook: invalid signature', ['ip' => $request->ip()]);
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $payload = $request->json()->all();
        Log::info('WhatsApp webhook received', SensitiveLogSanitizer::webhookSummary($payload));

        $entry = $payload['entry'][0] ?? null;
        if (! $entry) {
            return response()->json(['status' => 'ok']);
        }

        $change  = $entry['changes'][0] ?? null;
        $value   = $change['value'] ?? null;

        if (! $value || ! isset($value['messages'])) {
            // Status update or other event — ignore for now
            return response()->json(['status' => 'ok']);
        }

        $message = $value['messages'][0];
        $from    = $message['from'];          // Sender phone (E.164, no +)
        $msgId   = $message['id'];
        $type    = $message['type'];          // text | image | audio | etc.

        $text = null;
        $mediaId = null;

        if ($type === 'text') {
            $text = trim($message['text']['body'] ?? '');
        } elseif ($type === 'image') {
            $mediaId = $message['image']['id'] ?? null;
            $text    = $message['image']['caption'] ?? null;
        } elseif ($type === 'audio') {
            $mediaId = $message['audio']['id'] ?? null;
        } elseif ($type === 'interactive') {
            // Normalise interactive replies to plain text so the bot engine handles
            // list selections and button presses identically to typed messages.
            // list_reply.id   → the row ID the user tapped (e.g. "mtn", "aedc")
            // button_reply.id → the button ID the user tapped (e.g. "yes", "cancel")
            $interactiveType = $message['interactive']['type'] ?? null;
            if ($interactiveType === 'list_reply') {
                $text = $message['interactive']['list_reply']['id'] ?? null;
            } elseif ($interactiveType === 'button_reply') {
                $text = $message['interactive']['button_reply']['id'] ?? null;
            }
            $type = 'text';
        }

        try {
            $inbound = WhatsAppInboundMessage::firstOrCreate(
                ['message_id' => $msgId],
                [
                    'phone' => $from,
                    'message_type' => $type,
                    'text' => $text,
                    'media_id' => $mediaId,
                    'payload' => $message,
                    'status' => 'queued',
                ]
            );

            if ($inbound->wasRecentlyCreated || in_array($inbound->status, ['queued', 'failed'], true)) {
                ProcessWhatsAppInboundMessageJob::dispatch($inbound->id);
            }
        } catch (\Throwable $e) {
            Log::error('WhatsApp inbound queue handoff failed', [
                'error' => $e->getMessage(),
                'phone' => $from,
                'message_id' => $msgId,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Validate the X-Hub-Signature-256 header using the app secret.
     */
    private function verifySignature(Request $request): bool
    {
        $appSecret = config('services.whatsapp.app_secret');

        // If no secret configured, skip (dev mode)
        if (empty($appSecret)) {
            if (app()->environment('local')) {
                return true; //allow through in dev mode
            }
            \Log::warning('WhatsApp webhook: no app secret configured, rejecting all messages in production!');
            return false; //fail closed in production
        }

        $signature = $request->header('X-Hub-Signature-256');
        if (! $signature) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);

        return hash_equals($expected, $signature);
    }
}
