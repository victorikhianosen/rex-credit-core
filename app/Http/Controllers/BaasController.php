<?php

namespace App\Http\Controllers;

use App\Models\Savings;
use App\Services\Baas\WebhookProcessor;
use App\Services\Baas\WebhookVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BaasController extends Controller
{
    /**
     * /api/webhooks/baas — the real inbound receiver: signature-checked (WebhookVerifier,
     * BAAS_WEBHOOK_SECRET must match what's configured on BaaS's side), replay-guarded, then
     * routed to WebhookProcessor -> InboundCreditPoster, which books the double-entry and
     * credits the customer's savings balance. Idempotent on (event, reference).
     */
    public function webhook(Request $request, WebhookVerifier $verifier, WebhookProcessor $processor): JsonResponse
    {
        $raw = $request->getContent();
        $payload = (array) $request->json()->all();

        Log::channel('external')->info('<== BaaS webhook received', [
            'headers' => $request->headers->all(),
            'body' => $payload,
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
        ]);

        $check = $verifier->check($raw, $request->header('X-Baas-Signature'));
        if ($check !== WebhookVerifier::OK) {
            Log::warning('BaaS webhook rejected', ['reason' => $check, 'ip' => $request->ip()]);

            return match ($check) {
                WebhookVerifier::NOT_CONFIGURED => response()->json(['ok' => false, 'message' => 'Webhook receiver is not configured.'], 503),
                WebhookVerifier::BAD_SIGNATURE => response()->json(['ok' => false, 'message' => 'Invalid signature.'], 401),
                default => response()->json(['ok' => false, 'message' => 'Rejected.'], 400),
            };
        }

        $account = trim((string) ($payload['beneficiary_account_number'] ?? $payload['account_number'] ?? ''));
        $exists = $account !== '' && Savings::withoutGlobalScopes()->where('account_number', $account)->exists();

        if (! $exists) {
            Log::warning('BaaS webhook: customer to credit does not exist', ['account_number' => $account, 'payload' => $payload]);

            return response()->json(['ok' => false, 'message' => 'No customer with that account number.'], 404);
        }

        $result = $processor->handle($payload);

        return response()->json(['ok' => $result['status'] !== 'failed', 'status' => $result['status']], $result['status'] === 'failed' ? 500 : 200);
    }
}
