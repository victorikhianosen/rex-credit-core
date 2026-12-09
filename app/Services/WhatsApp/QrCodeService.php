<?php

namespace App\Services\WhatsApp;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QrCodeService
{
    private const DISK      = 'public';
    private const DIRECTORY = 'qrcodes';
    private const CIPHER    = 'aes-256-cbc';
    private const PREFIX    = 'REXQR:';

    /**
     * Generate an encrypted QR code PNG for a given account number.
     *
     * The QR payload is AES-256-CBC encrypted so the account details
     * are not readable by anyone who scans it without the app key.
     *
     * @return array{ png: string, path: string, url: string }
     */
    public function generateForAccount(
        string $accountNumber,
        string $accountName,
        string $bankName = 'Rex MFBank'
    ): array {
        $payload  = $this->encryptPayload($accountNumber, $accountName, $bankName);
        $filename = self::DIRECTORY . '/' . Str::slug($accountNumber) . '.png';

        $options = new QROptions([
            'outputType'    => QRCode::OUTPUT_IMAGE_PNG,
            'outputBase64'  => false,
            'eccLevel'      => EccLevel::H,
            'scale'         => 12,
            'addQuietzone'  => true,
            'quietzoneSize' => 4,
            'bgColor'       => [255, 255, 255],
            'imageTransparent' => false,
        ]);

        $png = (new QRCode($options))->render($payload);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk(self::DISK);
        $disk->put($filename, $png);

        return [
            'png'  => $png,
            'path' => $filename,
            'url'  => $disk->url($filename),
        ];
    }

    /**
     * Encrypt account details into a compact QR payload string.
     *
     * Format before encryption: ACCOUNT:{number}|BANK:{bank}|NAME:{name}
     * Output: REXQR:{url-safe-base64(iv + ciphertext)}
     */
    public function encryptPayload(string $accountNumber, string $accountName, string $bankName): string
    {
        $raw = "ACCOUNT:{$accountNumber}|BANK:{$bankName}|NAME:{$accountName}";
        $key = $this->derivedKey();

        $iv        = random_bytes(16);
        $encrypted = openssl_encrypt($raw, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);

        // Prefix + URL-safe base64 (no padding)
        return self::PREFIX . rtrim(strtr(base64_encode($iv . $encrypted), '+/', '-_'), '=');
    }

    /**
     * Decrypt a QR payload string back into account fields.
     *
     * Returns null if the payload is not a Rex QR code or decryption fails.
     *
     * @return array{account_number: string, bank_name: string, account_name: string}|null
     */
    public function decryptPayload(string $qrText): ?array
    {
        $qrText = trim($qrText);

        if (! str_starts_with($qrText, self::PREFIX)) {
            return null;
        }

        $encoded = substr($qrText, strlen(self::PREFIX));

        // Restore standard base64 and decode
        $padded  = $encoded . str_repeat('=', (4 - strlen($encoded) % 4) % 4);
        $binary  = base64_decode(strtr($padded, '-_', '+/'), true);

        if ($binary === false || strlen($binary) <= 16) {
            return null;
        }

        $iv        = substr($binary, 0, 16);
        $ciphertext = substr($binary, 16);
        $key       = $this->derivedKey();

        $raw = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);

        if ($raw === false) {
            return null;
        }

        // Parse ACCOUNT:{n}|BANK:{b}|NAME:{name}
        $parts = [];
        foreach (explode('|', $raw) as $segment) {
            $colonPos = strpos($segment, ':');
            if ($colonPos === false) {
                continue;
            }
            $k = strtolower(substr($segment, 0, $colonPos));
            $v = substr($segment, $colonPos + 1);
            $parts[$k] = $v;
        }

        if (empty($parts['account'])) {
            return null;
        }

        return [
            'account_number' => $parts['account'],
            'bank_name'      => $parts['bank']    ?? 'Rex MFBank',
            'account_name'   => $parts['name']    ?? '',
        ];
    }

    /**
     * Decode a QR payload into transfer-ready fields.
     *
     * Supports:
     * - Rex encrypted QR payloads (REXQR:...)
     * - Plain ACCOUNT:/BANK:/NAME: strings
     * - JSON payloads with account/bank/name fields
     * - Query-string / URI payloads
     * - Basic EMVCo / merchant-presented payment QR strings
     *
     * @return array{account_number: string, bank_name?: string, account_name?: string}|null
     */
    public function decodePayload(string $qrText): ?array
    {
        $qrText = trim($qrText);

        if ($qrText === '') {
            return null;
        }

        return $this->decryptPayload($qrText)
            ?? $this->parsePlainAccountPayload($qrText)
            ?? $this->parseJsonPayload($qrText)
            ?? $this->parseQueryPayload($qrText)
            ?? $this->parseEmvPayload($qrText)
            ?? $this->parseLooseTextPayload($qrText);
    }

    /**
     * Delete a previously generated QR code file (cleanup after sending).
     */
    public function delete(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    // ── Private ──────────────────────────────────────────────────────────────

    /**
     * Derive a 32-byte binary key from the configured base64 value.
     * Falls back to a hash of the app key so local dev still works,
     * but production MUST set WHATSAPP_QR_KEY.
     */
    private function derivedKey(): string
    {
        $b64 = config('services.whatsapp.qr_key', '');

        if ($b64 !== '') {
            $key = base64_decode($b64, true);
            if ($key !== false && strlen($key) >= 32) {
                return substr($key, 0, 32);
            }
        }

        // Fallback: derive from APP_KEY (dev only — not safe for production)
        return substr(hash('sha256', config('app.key', 'fallback'), true), 0, 32);
    }

    private function parsePlainAccountPayload(string $qrText): ?array
    {
        if (! str_contains($qrText, 'ACCOUNT:')) {
            return null;
        }

        $parts = [];
        foreach (explode('|', $qrText) as $segment) {
            $colonPos = strpos($segment, ':');
            if ($colonPos === false) {
                continue;
            }

            $key = strtolower(trim(substr($segment, 0, $colonPos)));
            $value = trim(substr($segment, $colonPos + 1));
            $parts[$key] = $value;
        }

        return $this->buildDecodedAccount(
            $parts['account'] ?? null,
            $parts['bank'] ?? null,
            $parts['name'] ?? null,
        );
    }

    private function parseJsonPayload(string $qrText): ?array
    {
        if (! str_starts_with($qrText, '{')) {
            return null;
        }

        $decoded = json_decode($qrText, true);
        if (! is_array($decoded)) {
            return null;
        }

        return $this->buildDecodedAccount(
            $decoded['account_number'] ?? $decoded['account'] ?? $decoded['accountNo'] ?? $decoded['acct_no'] ?? null,
            $decoded['bank_name'] ?? $decoded['bank'] ?? $decoded['bankName'] ?? null,
            $decoded['account_name'] ?? $decoded['name'] ?? $decoded['accountName'] ?? null,
        );
    }

    private function parseQueryPayload(string $qrText): ?array
    {
        $query = null;

        if (str_contains($qrText, '://')) {
            $query = parse_url($qrText, PHP_URL_QUERY);
        } elseif (str_contains($qrText, '=')) {
            $query = $qrText;
        }

        if (! is_string($query) || $query === '') {
            return null;
        }

        parse_str($query, $params);
        if (! is_array($params) || $params === []) {
            return null;
        }

        return $this->buildDecodedAccount(
            $params['account_number'] ?? $params['account'] ?? $params['accountNo'] ?? $params['acct'] ?? null,
            $params['bank_name'] ?? $params['bank'] ?? $params['bankName'] ?? null,
            $params['account_name'] ?? $params['name'] ?? $params['accountName'] ?? null,
        );
    }

    private function parseEmvPayload(string $qrText): ?array
    {
        if (! preg_match('/^\d{20,}$/', $qrText)) {
            return null;
        }

        $topLevel = $this->parseTlv($qrText);
        if ($topLevel === null) {
            return null;
        }

        $merchantName = $topLevel['59'] ?? null;
        $bankName = null;
        $accountNumber = null;

        foreach ($topLevel as $tag => $value) {
            if ((int) $tag < 26 || (int) $tag > 51) {
                continue;
            }

            $nested = $this->parseTlv($value);
            if ($nested === null) {
                continue;
            }

            foreach ($nested as $nestedTag => $nestedValue) {
                $candidate = $this->extractAccountNumber($nestedValue);
                if ($candidate && ! $accountNumber) {
                    $accountNumber = $candidate;
                }

                if (! $bankName && in_array($nestedTag, ['00', '01', '02', '03'], true)) {
                    $maybeBank = $this->extractBankName($nestedValue);
                    if ($maybeBank) {
                        $bankName = $maybeBank;
                    }
                }
            }
        }

        return $this->buildDecodedAccount(
            $accountNumber,
            $bankName,
            $merchantName,
        );
    }

    private function parseLooseTextPayload(string $qrText): ?array
    {
        $accountNumber = $this->extractAccountNumber($qrText);
        if (! $accountNumber) {
            return null;
        }

        $bankName = null;
        if (preg_match('/(?:bank|institution|beneficiary bank|bank name)\s*[:\-]\s*([^\|\n\r]+)/i', $qrText, $matches)) {
            $bankName = trim($matches[1]);
        } else {
            $bankName = $this->extractBankName($qrText);
        }

        $accountName = null;
        if (preg_match('/(?:name|account name|beneficiary)\s*[:\-]\s*([^\|\n\r]+)/i', $qrText, $matches)) {
            $accountName = trim($matches[1]);
        }

        return $this->buildDecodedAccount($accountNumber, $bankName, $accountName);
    }

    private function parseTlv(string $payload): ?array
    {
        $result = [];
        $cursor = 0;
        $length = strlen($payload);

        while ($cursor + 4 <= $length) {
            $tag = substr($payload, $cursor, 2);
            $cursor += 2;

            $lenRaw = substr($payload, $cursor, 2);
            if (! ctype_digit($lenRaw)) {
                return null;
            }

            $valueLength = (int) $lenRaw;
            $cursor += 2;

            if ($cursor + $valueLength > $length) {
                return null;
            }

            $result[$tag] = substr($payload, $cursor, $valueLength);
            $cursor += $valueLength;
        }

        return $result === [] ? null : $result;
    }

    private function buildDecodedAccount(?string $accountNumber, ?string $bankName = null, ?string $accountName = null): ?array
    {
        $accountNumber = $this->extractAccountNumber((string) $accountNumber);
        if (! $accountNumber) {
            return null;
        }

        $decoded = [
            'account_number' => $accountNumber,
        ];

        $bankName = $this->cleanValue($bankName);
        $accountName = $this->cleanValue($accountName);

        if ($bankName !== null) {
            $decoded['bank_name'] = $bankName;
        }

        if ($accountName !== null) {
            $decoded['account_name'] = $accountName;
        }

        return $decoded;
    }

    private function extractAccountNumber(?string $text): ?string
    {
        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        if (preg_match('/(?<!\d)(\d{10})(?!\d)/', $text, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function extractBankName(?string $text): ?string
    {
        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        if (preg_match('/\b(gtbank|guaranty trust bank|access bank|first bank|zenith bank|uba|union bank|sterling bank|wema bank|moniepoint|opay|palmpay|rex mfbank|rex mfbank|rex bank|keystone bank|fidelity bank|fcmb|eco ?bank|stanbic|polaris bank|providus bank)\b/i', $text, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    private function cleanValue(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value, " \t\n\r\0\x0B\"'");

        return $value === '' ? null : $value;
    }
}
