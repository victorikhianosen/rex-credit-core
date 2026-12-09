<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Log;
use OpenAI;

/**
 * Uses GPT-4o Vision to extract payment-relevant text from images.
 *
 * Handles cases where users send a photo of an account slip, handwritten
 * note, or printed payment detail — rather than a QR code.
 */
class ImageTextExtractorService
{
    private \OpenAI\Client $client;
    private string $model;

    public function __construct()
    {
        $this->client = OpenAI::client(config('services.openai.key'));
        $this->model  = config('services.openai.model', 'gpt-4o');
    }

    /**
     * Analyse an image for payment details (account number, bank name, amount).
     *
     * @param  string      $imageBinary  Raw image bytes
     * @param  string|null $caption      Optional caption the user typed with the image
     * @return array{account_number: ?string, bank_name: ?string, amount: ?float}|null
     *         Returns null if no payment details were found.
     */
    public function extractPaymentDetails(string $imageBinary, ?string $caption = null): ?array
    {
        if (empty($imageBinary)) {
            return null;
        }

        // Detect MIME type from magic bytes
        $mimeType = $this->detectMimeType($imageBinary);
        $base64   = base64_encode($imageBinary);

        $captionLine = $caption
            ? "\n\nThe user also included this caption with the image: \"{$caption}\""
            : '';

        $prompt = <<<PROMPT
You are a payment detail extractor for a Nigerian banking WhatsApp bot.

Look at this image carefully. It may be a handwritten note, printed slip, billboard, phone screen,
or any photo containing Nigerian bank account information.{$captionLine}

Extract any payment-related details you can see. Return ONLY a JSON object with these fields:
- "account_number": any exactly 10-digit number visible in the image (Nigerian NUBAN format), or null if none found
- "bank_name": the bank name visible in the image, or null if not found
- "amount": a numeric amount to send (from caption or image), or null if not found

Rules:
- Extract ANY sequence of exactly 10 digits as the account_number — do NOT second-guess whether it looks like a typical account number. The system will validate it.
- If you see an 11-digit number starting with 0 (Nigerian phone number format like "08012345678"), do NOT return it as account_number
- Nigerian bank accounts can start with any digit (0, 1, 2, 3, etc.) — do not skip numbers just because they start with an unusual digit
- Return null for bank_name or amount only if truly not present in the image or caption
- Return ONLY the JSON object, no other text

Example response:
{"account_number": "1741044145", "bank_name": "Ecobank", "amount": 100}
PROMPT;

        try {
            $response = $this->client->chat()->create([
                'model'       => $this->model,
                'temperature' => 0.1,
                'messages'    => [
                    [
                        'role'    => 'user',
                        'content' => [
                            [
                                'type'      => 'image_url',
                                'image_url' => [
                                    'url'    => "data:{$mimeType};base64,{$base64}",
                                    'detail' => 'high',
                                ],
                            ],
                            [
                                'type' => 'text',
                                'text' => $prompt,
                            ],
                        ],
                    ],
                ],
            ]);

            $raw    = $response->choices[0]->message->content ?? '{}';
            $raw    = trim($raw);

            // Strip markdown code block if present
            $raw = preg_replace('/^```(?:json)?\s*/i', '', $raw) ?? $raw;
            $raw = preg_replace('/\s*```$/', '', $raw) ?? $raw;
            $raw = trim($raw);

            $result = json_decode($raw, true);

            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($result)) {
                Log::warning('ImageTextExtractorService: invalid JSON from vision API', ['raw' => $raw]);
                return null;
            }

            $accountNumber = isset($result['account_number']) && is_string($result['account_number'])
                ? preg_replace('/\D/', '', $result['account_number'])
                : null;

            // Validate NUBAN: exactly 10 digits
            if ($accountNumber !== null && strlen($accountNumber) !== 10) {
                Log::info('ImageTextExtractorService: rejected non-10-digit account', ['extracted' => $accountNumber]);
                $accountNumber = null;
            }

            $bankName = isset($result['bank_name']) && is_string($result['bank_name']) && trim($result['bank_name']) !== ''
                ? trim($result['bank_name'])
                : null;

            $amount = null;
            if (isset($result['amount']) && $result['amount'] !== null) {
                $val = (float) $result['amount'];
                if ($val > 0) {
                    $amount = $val;
                }
            }

            // Also try to extract amount from caption if vision didn't find one
            if ($amount === null && $caption !== null && $caption !== '') {
                $amount = $this->parseAmountFromCaption($caption);
            }

            Log::info('ImageTextExtractorService: extraction result', [
                'account_number' => $accountNumber,
                'bank_name'      => $bankName,
                'amount'         => $amount,
            ]);

            if ($accountNumber === null && $bankName === null && $amount === null) {
                return null;
            }

            return [
                'account_number' => $accountNumber,
                'bank_name'      => $bankName,
                'amount'         => $amount,
            ];
        } catch (\Throwable $e) {
            Log::error('ImageTextExtractorService: vision API call failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function parseAmountFromCaption(string $caption): ?float
    {
        $normalised = strtolower(str_replace([',', ' ', '*'], '', trim($caption)));

        if (preg_match('/(\d+(?:\.\d+)?)(k|m)?/', $normalised, $m)) {
            $val = (float) $m[1];
            $suffix = $m[2] ?? '';
            if ($suffix === 'k') {
                $val *= 1000;
            } elseif ($suffix === 'm') {
                $val *= 1_000_000;
            }
            return $val > 0 ? $val : null;
        }

        return null;
    }

    private function detectMimeType(string $binary): string
    {
        if (str_starts_with($binary, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($binary, "\x89PNG")) {
            return 'image/png';
        }
        if (str_starts_with($binary, 'RIFF') && substr($binary, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        return 'image/jpeg';
    }
}
