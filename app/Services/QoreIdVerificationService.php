<?php

namespace App\Services;

use App\Models\IdentityVerification;
use App\Scopes\CompanyScope;
use App\Support\TestBvns;
use Aws\Rekognition\RekognitionClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use App\Services\FileUploadService;

class QoreIdVerificationService
{
    public static function verifyNinFaceMatch(string $nin, string $photoBase64, array $metadata = [], ?int $companyId = null): array
    {
        return self::verifyFaceMatch('nin', $nin, $photoBase64, $metadata, $companyId);
    }

    public static function verifyBvnFaceMatch(string $bvn, string $photoBase64, array $metadata = [], ?int $companyId = null): array
    {
        return self::verifyFaceMatch('bvn', $bvn, $photoBase64, $metadata, $companyId);
    }

    public static function verifyNinWithNin(array $payload, string $nin, ?int $companyId = null): array
    {
        return self::verifyIdentity(
            'nin',
            '/v1/ng/identities/nin/',
            $nin,
            $payload,
            $companyId
        );
    }

    public static function verifyBvnBasic(array $payload, string $bvn, ?int $companyId = null): array
    {
        return self::verifyIdentity(
            'bvn',
            '/v1/ng/identities/bvn-basic/',
            $bvn,
            $payload,
            $companyId
        );
    }

    public static function verifyBvnPremium(array $payload, string $bvn, ?int $companyId = null): array
    {
        return self::verifyIdentity(
            'bvn',
            '/v1/ng/identities/bvn-premium/',
            $bvn,
            $payload,
            $companyId
        );
    }

    private static function verifyIdentity(string $type, string $pathPrefix, string $idNumber, array $payload, ?int $companyId): array
    {
        $config = config('services.qoreid', []);
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $timeout = (int) ($config['timeout'] ?? 20);
        $enabled = filter_var($config['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $cached = self::getCachedVerification($type, $idNumber, $payload, $companyId);
        if ($cached !== null) {
            return $cached;
        }

        // BVN verification does not call QoreID for now: only TestBvns::list() BVNs pass.
        if ($type === 'bvn') {
            $isTestBvn = in_array($idNumber, TestBvns::list(), true);
            $verification = self::storeVerificationRecord(
                $type,
                $idNumber,
                $companyId,
                $payload,
                null,
                $isTestBvn ? 'TEST_BVN' : 'NOT_TEST_BVN',
                $isTestBvn,
                $isTestBvn ? 'Verification successful (test BVN).' : 'This BVN is not in the approved test list.',
                'test_bvn'
            );

            return [
                'ok' => $isTestBvn,
                'message' => $isTestBvn ? 'Verification successful (test BVN).' : 'This BVN is not in the approved test list.',
                'response' => null,
                'verification_id' => $verification?->id,
            ];
        }

        if (!$enabled) {
            return [
                'ok' => true,
                'message' => 'QoreID validation is disabled.',
                'response' => null,
            ];
        }

        if ($baseUrl === '') {
            return [
                'ok' => false,
                'message' => 'Identity verification service is not configured.',
                'response' => null,
            ];
        }

        $accessToken = self::getAccessToken();
        \Log::info('QoreID verification attempt', [
            'type' => $type,
            'id_number' => $idNumber,
            'payload' => $payload,
            'accessToken' => $accessToken ? '***' : null,
        ]);
        if ($accessToken === null) {
            return [
                'ok' => false,
                'message' => 'Unable to authorize identity verification request.',
                'response' => null,
            ];
        }

        $filteredPayload = array_filter($payload, function ($value) {
            return $value !== null && $value !== '';
        });

        $url = $baseUrl . $pathPrefix . urlencode($idNumber);

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout($timeout)
            ->post($url, $filteredPayload);

        if (!$response->ok()) {
            $responseBody = $response->json();
            $apiMessage = (string) data_get($responseBody, 'message', '');
            $statusCode = $response->status();
            $userMessage = strtoupper($type) . ' verification could not be completed.';

            if ($statusCode === 403) {
                $userMessage = strtoupper($type) . ' verification is not enabled for this account.';
            } elseif ($apiMessage !== '') {
                $userMessage .= ' ' . $apiMessage;
            }

            Log::warning('QoreID verification failed now', [
                'type' => $type,
                'status' => $statusCode,
                'body' => $response->body(),
            ]);

            $verification = self::storeVerificationRecord(
                $type,
                $idNumber,
                $companyId,
                $filteredPayload,
                $responseBody,
                'FAILED_' . $statusCode,
                false,
                $userMessage
            );

            return [
                'ok' => false,
                'message' => $userMessage,
                'response' => $responseBody,
                'verification_id' => $verification?->id,
            ];
        }

        $data = $response->json();
        $checkKey = $type === 'bvn' ? 'bvn_check' : 'nin_check';
        $check = data_get($data, "summary.$checkKey", data_get($data, "summary.$checkKey", []));
        $statusRaw = (string) data_get($check, 'status');
        $status = strtoupper(str_replace([' ', '-'], '_', $statusRaw));
        $fieldMatches = (array) data_get($check, 'fieldMatches', []);
        $verified = strtolower((string) data_get($data, 'status.status')) === 'verified';

        $firstMatch = (bool) data_get($fieldMatches, 'firstname')
            || (bool) data_get($fieldMatches, 'firstName');
        $lastMatch = (bool) data_get($fieldMatches, 'lastname')
            || (bool) data_get($fieldMatches, 'lastName');

        $matches = $verified
            || $status === 'EXACT_MATCH'
            || ($firstMatch && $lastMatch);

        $message = $matches
            ? 'Verification successful.'
            : strtoupper($type) . ' verification failed. Details do not match.';

        $verification = self::storeVerificationRecord(
            $type,
            $idNumber,
            $companyId,
            $filteredPayload,
            $data,
            $status ?: null,
            $matches,
            $message
        );

        return [
            'ok' => $matches,
            'message' => $message,
            'response' => $data,
            'verification_id' => $verification?->id,
        ];
    }

    private static function verifyFaceMatch(string $idType, string $idNumber, string $photoBase64, array $metadata, ?int $companyId): array
    {
        if ($photoBase64 === '') {
            return [
                'ok'      => false,
                'message' => 'Selfie image is required for face match.',
                'response' => null,
            ];
        }

        // Pull the ID holder's photo from the already-stored QoreID identity record.
        $idQuery = IdentityVerification::query();
        if ($companyId !== null) {
            $idQuery->withoutGlobalScope(CompanyScope::class)->where('company_id', $companyId);
        }
        $idRecord = $idQuery
            ->where('type', $idType)
            ->where('id_number', $idNumber)
            ->where('verified', true)
            ->latest()
            ->first();

        if (! $idRecord) {
            return [
                'ok'      => false,
                'message' => 'Identity must be verified before face comparison.',
                'response' => null,
            ];
        }

        // Prefer the already-extracted photo file; fall back to decoding the
        // base64 photo out of response_payload for historical rows that predate
        // the id_photo_path column.
        $idPhotoBinary = null;

        if ($idRecord->id_photo_path) {
            try {
                $idPhotoBinary = app(FileUploadService::class)->get($idRecord->id_photo_path);
            } catch (\Throwable $e) {
                $idPhotoBinary = null;
            }
        }

        if (! $idPhotoBinary) {
            // QoreID stores the photo at response_payload.{idType}.photo
            $idPhotoBase64 = data_get($idRecord->response_payload, "{$idType}.photo")
                ?? data_get($idRecord->response_payload, 'applicant.photo')
                ?? null;

            if (! $idPhotoBase64) {
                return [
                    'ok'      => false,
                    'message' => 'No photo found in identity record for face comparison.',
                    'response' => null,
                ];
            }

            $idPhotoRaw    = str_contains($idPhotoBase64, ',') ? explode(',', $idPhotoBase64, 2)[1] : $idPhotoBase64;
            $idPhotoBinary = base64_decode($idPhotoRaw, true);
        }

        // Decode selfie — strip data-URI prefix if present
        $selfieRaw    = str_contains($photoBase64, ',') ? explode(',', $photoBase64, 2)[1] : $photoBase64;
        $selfieBinary = base64_decode($selfieRaw, true);

        if (! $selfieBinary || ! $idPhotoBinary) {
            return [
                'ok'      => false,
                'message' => 'Could not decode images for face comparison.',
                'response' => null,
            ];
        }

        $threshold = (float) config('services.rekognition.similarity_threshold', 85.0);

        try {
            $rekognition = new RekognitionClient([
                'region'      => config('services.rekognition.region', 'us-east-1'),
                'version'     => 'latest',
                'credentials' => [
                    'key'    => config('services.rekognition.key'),
                    'secret' => config('services.rekognition.secret'),
                ],
            ]);

            $result     = $rekognition->compareFaces([
                'SourceImage'         => ['Bytes' => $idPhotoBinary],
                'TargetImage'         => ['Bytes' => $selfieBinary],
                'SimilarityThreshold' => 0.0,
            ]);
            $rekResult  = $result->toArray();
            $matches    = $rekResult['FaceMatches'] ?? [];
            $similarity = ! empty($matches) ? (float) ($matches[0]['Similarity'] ?? 0.0) : 0.0;
            $ok         = $similarity >= $threshold;

        } catch (\Aws\Exception\AwsException $e) {
            Log::error('Rekognition face match failed', [
                'type'    => $idType,
                'message' => $e->getAwsErrorMessage() ?? $e->getMessage(),
            ]);
            return [
                'ok'      => false,
                'message' => 'Face comparison could not be completed. Please try again.',
                'response' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('Rekognition face match exception', [
                'type'    => $idType,
                'message' => $e->getMessage(),
            ]);
            return [
                'ok'      => false,
                'message' => 'Face comparison could not be completed. Please try again.',
                'response' => null,
            ];
        }

        $message = $ok
            ? 'Face verification successful.'
            : strtoupper($idType) . ' face verification failed. Selfie does not match the identity record.';

        return [
            'ok'                 => $ok,
            'message'            => $message,
            'match'              => $ok,
            'match_score'        => $similarity,
            'matching_threshold' => $threshold,
            'response'           => [
                'similarity'        => $similarity,
                'threshold'         => $threshold,
                'face_matches'      => count($matches),
                'rekognition_raw'   => $rekResult ?? [],
            ],
        ];
    }

    private static function getCachedVerification(string $type, string $idNumber, array $payload, ?int $companyId): ?array
    {
        $query = IdentityVerification::query();

        if ($companyId !== null) {
            $query->withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId);
        }

        $verification = $query
            ->where('type', $type)
            ->where('id_number', $idNumber)
            ->where('verified', true)
            ->latest()
            ->first();

        if (!$verification) {
            return null;
        }

        // Compare submitted names against the names that were originally verified
        $verifiedFirst  = strtolower(trim((string) data_get($verification->request_payload, 'firstname')));
        $verifiedLast   = strtolower(trim((string) data_get($verification->request_payload, 'lastname')));
        $submittedFirst = strtolower(trim((string) ($payload['firstname'] ?? '')));
        $submittedLast  = strtolower(trim((string) ($payload['lastname'] ?? '')));

        if (($submittedFirst !== '' || $submittedLast !== '') &&
            ($verifiedFirst !== $submittedFirst || $verifiedLast !== $submittedLast)
        ) {
            return [
                'ok'      => false,
                'message' => strtoupper($type) . ' details do not match the verified record.',
                'response' => null,
                'verification_id' => $verification->id,
                'cached'  => true,
            ];
        }

        $message = $verification->message ?? 'Verification successful.';

        return [
            'ok'              => true,
            'message'         => $message,
            'response'        => $verification->response_payload,
            'verification_id' => $verification->id,
            'cached'          => true,
        ];
    }

    /**
     * Decode the QoreID-embedded photo out of a response payload and write it
     * to a real file via the canonical upload service, instead of leaving it
     * sitting as base64 inside identity_verifications.response_payload.
     */
    private static function extractIdPhotoPath(string $type, ?array $responsePayload): ?string
    {
        if (!$responsePayload) {
            return null;
        }

        $photoBase64 = data_get($responsePayload, "{$type}.photo")
            ?? data_get($responsePayload, 'applicant.photo')
            ?? null;

        if (!$photoBase64) {
            return null;
        }

        $raw = str_contains($photoBase64, ',') ? explode(',', $photoBase64, 2)[1] : $photoBase64;
        $binary = base64_decode($raw, true);

        if ($binary === false) {
            return null;
        }

        $path = "identity_verifications/{$type}/" . uniqid() . '.jpg';

        try {
            return app(FileUploadService::class)->put($path, $binary);
        } catch (\Throwable $e) {
            Log::error('Failed to extract QoreID identity photo to file', [
                'type' => $type,
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private static function storeVerificationRecord(
        string $type,
        string $idNumber,
        ?int $companyId,
        array $requestPayload,
        ?array $responsePayload,
        ?string $status,
        bool $verified,
        string $message,
        string $source = 'qoreid',
    ): ?IdentityVerification {
        $query = IdentityVerification::query();

        if ($companyId !== null) {
            $query->withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId);
        }

        $attributes = [
            'request_payload' => $requestPayload,
            'response_payload' => $responsePayload,
            'status' => $status,
            'verified' => $verified,
            'message' => $message,
            'source' => $source,
            'verified_at' => $verified ? now() : null,
        ];

        // Only set id_photo_path when this call actually yielded a photo, so a
        // retry that doesn't return one doesn't clobber a previously-extracted file.
        $idPhotoPath = self::extractIdPhotoPath($type, $responsePayload);
        if ($idPhotoPath !== null) {
            $attributes['id_photo_path'] = $idPhotoPath;
        }

        return $query->updateOrCreate(
            [
                'company_id' => $companyId,
                'type' => $type,
                'id_number' => $idNumber,
            ],
            $attributes
        );
    }

    private static function getAccessToken(): ?string
    {
        $config = config('services.qoreid', []);
        $tokenUrl = (string) ($config['token_url'] ?? '');
        $clientId = (string) ($config['client_id'] ?? '');
        $clientSecret = (string) ($config['client_secret'] ?? '');
        $timeout = (int) ($config['timeout'] ?? 20);

        if ($tokenUrl === '' || $clientId === '' || $clientSecret === '') {
            Log::error('QoreID token request failed: Missing configuration');
            return null;
        }

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->timeout($timeout)
                ->post($tokenUrl, [
                    'clientId' => $clientId,
                    'secret' => $clientSecret,
                ]);

            if (!$response->successful()) {
                Log::error('QoreID token request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }
            $data = $response->json();
            return $data['accessToken'] ?? $data['access_token'] ?? null;
        } catch (\Exception $e) {
            Log::error('QoreID token request exception: ' . $e->getMessage());
            return null;
        }
    }
}
