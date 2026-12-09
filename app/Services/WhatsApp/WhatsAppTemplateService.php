<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;

class WhatsAppTemplateService
{
    /**
     * Fetch all message templates from Meta for this WABA.
     * Returns an array of template objects (name, status, language, components).
     */
    public function listTemplates(): array
    {
        $accessToken       = config('services.whatsapp.access_token');
        $businessAccountId = config('services.whatsapp.business_account_id');
        $version           = config('services.whatsapp.api_version', 'v19.0');

        if (empty($accessToken) || empty($businessAccountId)) {
            return [];
        }

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->get("https://graph.facebook.com/{$version}/{$businessAccountId}/message_templates", [
                    'fields' => 'name,status,language,components',
                    'limit'  => 200,
                ]);

            if (! $response->ok()) {
                return [];
            }

            return $response->json('data') ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function createTemplate(array $payload): array
    {
        $accessToken = config('services.whatsapp.access_token');
        $businessAccountId = config('services.whatsapp.business_account_id');
        $version = config('services.whatsapp.api_version', 'v19.0');

        if (empty($accessToken)) {
            return [
                'ok' => false,
                'message' => 'WHATSAPP_ACCESS_TOKEN is not configured.',
            ];
        }

        if (empty($businessAccountId)) {
            return [
                'ok' => false,
                'message' => 'WHATSAPP_BUSINESS_ACCOUNT_ID is not configured.',
            ];
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->post("https://graph.facebook.com/{$version}/{$businessAccountId}/message_templates", $payload);

        if (! $response->ok()) {
            return [
                'ok' => false,
                'message' => $response->json('error.message')
                    ?? $response->json('message')
                    ?? 'WhatsApp template creation failed.',
                'status' => $response->status(),
                'response' => $response->json() ?: $response->body(),
            ];
        }

        return [
            'ok' => true,
            'message' => 'Template submitted successfully.',
            'status' => $response->status(),
            'response' => $response->json(),
        ];
    }
}
