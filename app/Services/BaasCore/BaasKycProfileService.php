<?php

namespace App\Services\BaasCore;

use App\Services\ApiLoggerService;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pulls a customer's onboarding/KYC profile from the BaaScore onboarding API
 * (POST /onboarding/v2/kyc-profile, keyed by email) and normalises it into the
 * field names the borrower add/edit form uses.
 *
 * Read-only: nothing is persisted here. The controller returns the normalised
 * payload to the page, the admin reviews it in the form, and the existing Save
 * on add_borrower writes it — exactly like the "Pull from QoreID" button.
 */
class BaasKycProfileService
{
    public function __construct(private ApiLoggerService $logger) {}

    /**
     * @return array{ok: bool, message: string, customer: ?array, raw: array}
     */
    public function fetchByEmail(string $email): array
    {
        $config = config('services.baascore', []);

        if (! filter_var($config['kyc_pull_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
            return $this->fail('BaaScore KYC pull is disabled.');
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        if ($baseUrl === '') {
            return $this->fail('BaaScore is not configured.');
        }

        $email = strtolower(trim($email));
        $url = $baseUrl.'/onboarding/v2/kyc-profile';
        $payload = ['email' => $email];

        try {
            $response = Http::withHeaders([
                'x-client-id' => (string) ($config['x_client_id'] ?? ''),
                'x-client-secret' => (string) ($config['x_client_secret'] ?? ''),
                'x-source-code' => (string) ($config['x_source_code'] ?? ''),
                'lang' => 'en',
                'appversion' => '1.0',
            ])
                ->acceptJson()
                ->timeout((int) ($config['timeout'] ?? 20))
                ->post($url, $payload);
        } catch (\Throwable $e) {
            Log::warning('BaaScore kyc-profile call failed', ['email' => $email, 'error' => $e->getMessage()]);
            $this->logger->log($url, $payload, $e->getMessage(), 'POST', 0);

            return $this->fail('Could not reach BaaScore. Please try again.');
        }

        $body = $response->json() ?? [];
        $this->logger->log($url, $payload, $response->body(), 'POST', $response->status());

        if (! $response->successful()) {
            return $this->fail(
                (string) (Arr::get($body, 'responseMessage') ?: 'BaaScore returned an error (HTTP '.$response->status().').'),
                $body
            );
        }

        if ((string) Arr::get($body, 'responseCode') !== '00') {
            return $this->fail(
                (string) (Arr::get($body, 'responseMessage') ?: 'BaaScore could not complete the request.'),
                $body
            );
        }

        $customer = Arr::get($body, 'customers.0');
        if (! is_array($customer) || $customer === []) {
            return $this->fail('No BaaScore customer found for '.$email.'.', $body);
        }

        return [
            'ok' => true,
            'message' => (string) (Arr::get($body, 'responseMessage') ?: 'Profile retrieved.'),
            'customer' => $this->normalizeCustomer($customer),
            'raw' => $body,
        ];
    }

    /**
     * Flatten a BaaScore customer record onto the add_borrower form's field names,
     * collapsing the several address / phone / id aliases BaaScore can return.
     */
    private function normalizeCustomer(array $c): array
    {
        $identityType = strtoupper(trim((string) Arr::get($c, 'identityType', '')));
        $identityNo = $this->clean(Arr::get($c, 'identityNo'));
        $nin = $this->clean(Arr::get($c, 'nin')) ?: ($identityType === 'NIN' ? $identityNo : null);

        $nok = (array) Arr::get($c, 'nextOfKin', []);

        $documents = collect(Arr::get($c, 'documents', []))
            ->filter(fn ($d) => is_array($d) && $this->clean(Arr::get($d, 'documentPath')))
            ->map(fn ($d) => [
                'type' => (string) Arr::get($d, 'documentType', 'Document'),
                'url' => (string) Arr::get($d, 'documentPath'),
                'status' => (string) Arr::get($d, 'verifiedStatus', ''),
            ])
            ->values()
            ->all();

        return [
            'first_name' => $this->clean(Arr::get($c, 'firstName')),
            'middle_name' => $this->clean(Arr::get($c, 'middleName')),
            'last_name' => $this->clean(Arr::get($c, 'lastName')),
            'gender' => $this->normalizeGender(Arr::get($c, 'gender')),
            'email' => $this->clean(Arr::get($c, 'email')),
            'phone' => $this->normalizePhone(Arr::get($c, 'mobileNo')),
            'dob' => $this->normalizeDob(Arr::get($c, 'dob')),
            'bvn' => $this->clean(Arr::get($c, 'bvn')),
            'nin' => $nin,
            'id_type' => $identityType ?: null,
            'id_value' => $identityNo,
            'address' => $this->clean(
                Arr::get($c, 'updatedAddress')
                ?: Arr::get($c, 'residentialAddress')
                ?: Arr::get($c, 'address')
            ),
            'state' => $this->clean(Arr::get($c, 'state')),
            'lga' => $this->clean(Arr::get($c, 'lga')),
            'city' => $this->clean(Arr::get($c, 'city')),
            'country' => $this->clean(Arr::get($c, 'country')),
            'profile_picture_url' => $this->clean(Arr::get($c, 'profilePictureUrl')),
            'next_of_kin' => [
                'first_name' => $this->clean(Arr::get($nok, 'firstName')),
                'last_name' => $this->clean(Arr::get($nok, 'lastName')),
                'relationship' => $this->clean(Arr::get($nok, 'relationship')),
                'phone' => $this->normalizePhone(Arr::get($nok, 'mobile')),
                'email' => $this->clean(Arr::get($nok, 'email')),
                'address' => $this->clean(Arr::get($nok, 'homeAddress')),
                'dob' => $this->normalizeDob(Arr::get($nok, 'dob')),
            ],
            'documents' => $documents,
        ];
    }

    private function normalizeGender(mixed $value): ?string
    {
        $v = strtolower(trim((string) $value));

        return match (true) {
            in_array($v, ['m', 'male'], true) => 'Male',
            in_array($v, ['f', 'female'], true) => 'Female',
            default => null,
        };
    }

    private function normalizePhone(mixed $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if ($digits === '' || $digits === null) {
            return null;
        }
        if (str_starts_with($digits, '234') && strlen($digits) === 13) {
            return '0'.substr($digits, 3);
        }

        return $digits;
    }

    private function normalizeDob(mixed $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'd-M-Y', 'm/d/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $raw)->format('Y-m-d');
            } catch (\Throwable) {
                // try next
            }
        }

        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /** Trim, and treat empty / masked (contains "*") values as absent. */
    private function clean(mixed $value): ?string
    {
        $v = trim((string) $value);

        return ($v === '' || str_contains($v, '*')) ? null : $v;
    }

    private function fail(string $message, array $raw = []): array
    {
        return ['ok' => false, 'message' => $message, 'customer' => null, 'raw' => $raw];
    }
}
