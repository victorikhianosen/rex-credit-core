<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Mail\CscnAssigned;
use App\Models\OfferSubscription;
use App\Models\WebhookLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WebhookController extends Controller
{
    public function qoreId(Request $request)
    {
        $data = $request->all();
        Log::info('Paystack Webhook Data: ', $data);

        $verificationId = $data['id'] ?? null;
        WebhookLog::updateOrCreate(
            ['webhook_id' => $verificationId],
            [
                'source'     => 'qoreid',
                'payload'    => $data,
                'ip_address' => $request->ip() ?? null,
            ]
        );

        return response()->json(['message' => 'Webhook processed'], 200);
    }

    public function bridge(Request $request)
    {
        $data = $request->all();
        Log::info('Bridge Webhook Data: ', $data);
        return response()->json(['message' => 'Webhook processed'], 200);
    }

    public function ngx(Request $request)
    {
        $data  = $request->all();
        $event = $data['event'] ?? ($data['eventType'] ?? null);

        Log::info('NGX Webhook received', ['event' => $event, 'payload' => $data]);

        WebhookLog::create([
            'webhook_id' => $data['id'] ?? ($data['data']['subscriptionId'] ?? uniqid('ngx_')),
            'source'     => 'ngx',
            'payload'    => $data,
            'ip_address' => $request->ip(),
            'event_type' => $event ?? 'unknown',
        ]);

        if ($this->isCscnEvent($event, $data)) {
            $this->handleCscnAssigned($data);
        }

        return response()->json(['message' => 'Webhook processed'], 200);
    }

    private function isCscnEvent(?string $event, array $data): bool
    {
        $cscnEvents = [
            'investor.cscn_assigned',
            'investor.cscs_assigned',
            'cscn.assigned',
            'cscs.assigned',
        ];

        if ($event && in_array(strtolower($event), $cscnEvents, true)) {
            return true;
        }

        $payload = $data['data'] ?? $data;
        return !empty($payload['cscn']) || !empty($payload['cscsNumber']) || !empty($payload['cscs']);
    }

    private function handleCscnAssigned(array $data): void
    {
        $payload    = $data['data'] ?? $data;
        $investorId = $payload['investorId'] ?? ($payload['investor_id'] ?? null);
        $cscn       = $payload['cscn'] ?? ($payload['cscsNumber'] ?? ($payload['cscs'] ?? null));
        $reference  = $payload['transactionReference'] ?? ($payload['reference'] ?? null);

        Log::info('NGX CSCN assignment', [
            'investor_id' => $investorId,
            'cscn'        => $cscn,
            'reference'   => $reference,
        ]);

        if (!$cscn) {
            Log::warning('NGX CSCN webhook: no CSCN value found in payload', $data);
            return;
        }

        $subscription = null;

        if ($investorId) {
            $subscription = OfferSubscription::where('ngx_investor_id', $investorId)
                ->latest()
                ->first();
        }

        if (!$subscription && $reference) {
            $subscription = OfferSubscription::where('ngx_transaction_reference', $reference)
                ->orWhere('reference', $reference)
                ->latest()
                ->first();
        }

        if (!$subscription) {
            Log::warning('NGX CSCN webhook: no matching subscription found', [
                'investor_id' => $investorId,
                'reference'   => $reference,
            ]);
            return;
        }

        $subscription->update(['chn' => $cscn]);

        Log::info('NGX CSCN assigned and saved', [
            'subscription_id' => $subscription->id,
            'borrower_id'     => $subscription->borrower_id,
            'cscn'            => $cscn,
        ]);

        $borrower = $subscription->borrower;
        if (!$borrower) {
            return;
        }

        try {
            Mail::to($borrower->email)->send(new CscnAssigned($subscription, $borrower, $cscn));
        } catch (\Throwable $e) {
            Log::error('NGX CSCN email failed', [
                'borrower_id' => $borrower->id,
                'error'       => $e->getMessage(),
            ]);
        }
    }
}
