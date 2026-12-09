<?php


namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\IdentityVerification;
use App\Models\PreRegistrationOtp;
use App\Services\PreRegistrationService;
use Illuminate\Http\Request;
use Aws\Rekognition\RekognitionClient;
use App\Traits\ApiResponse;
use App\Support\SensitiveLogSanitizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\FileUploadService;
use App\Scopes\CompanyScope;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Throwable;

class FaceVerificationController extends Controller
{

    use ApiResponse; 

    public function compare(Request $request)
    {
        $request->validate([
            'selfie_image' => 'required|file|mimes:jpg,jpeg,png|max:5120',
            'email'        => 'required|email',
        ]);

        //
        $borrower = Borrower::where('email', $request->input('email'))->first();
        if (!$borrower) {
            return $this->error('Borrower not found', 404);
        }

        //if id_type is empty or id_value is empty, return error
        if (!$borrower->id_type || !$borrower->id_value) {
            return $this->error('Borrower has no valid identity record for verification', 400);
        }

        // dd($borrower);
        // Resolve which identity to use: prefer id_type/id_value, fall back to bvn field
        $idType  = null;
        $idValue = null;

        if ($borrower->id_type === 'nin' && $borrower->id_value) {
            $idType  = 'nin';
            $idValue = $borrower->id_value;
        } elseif ($borrower->id_type === 'bvn' && $borrower->id_value) {
            $idType  = 'bvn';
            $idValue = $borrower->id_value;
        } elseif ($borrower->bvn) {
            $idType  = 'bvn';
            $idValue = $borrower->bvn;
        }

        if (!$idValue) {
            return $this->error('Borrower has no BVN or NIN on record', 404);
        }

        // Override with test value in non-production environments
        // dd(env('APP_ENV'));
        if (app()->environment('local', 'testing')) {
            $idValue = $idType === 'nin' ? '12345678901' : '22222222222';
        }

        $uploads = app(FileUploadService::class);

        // Store selfie on the upload disk (private)
        $selfiePath = $uploads->store($request->file('selfie_image'), 'selfies');


        $borrower->update(
            [
                'kyc_status' => 'under_review',
                'passport_photo' => $selfiePath,
                'photo' => $selfiePath, // save selfie even if we can't do face match, so kyc_review can at least show the photo
            ],
        );

        // dd($idType, $idValue, $borrower->id, $selfiePath);

        // Use the identity record saved at register time. Only call QoreID API if no photo is cached.
        $savedIdentity = IdentityVerification::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $borrower->company_id)
            ->where('type', $idType)
            ->where('id_number', $idValue)
            ->where('verified', true)
            ->latest()
            ->first();

        // dd($savedIdentity);

        $photo  = $savedIdentity
            ? (data_get($savedIdentity->response_payload, "{$idType}.photo")
               ?? data_get($savedIdentity->response_payload, 'applicant.photo'))
            : null;
        $idData = $savedIdentity?->response_payload ?? [];

        if (empty($photo)) {
            Log::info('QoreID photo not found', [
                'borrower_id' => $borrower->id,
                'id_type' => $idType,
            ]);

            return $this->success([
                'status'         => 'pending_id_image',
                'similarity'     => 0,
                'id_type'        => $idType,
                'id_status'      => 'pending',
                'firstname'      => $borrower->first_name,
                'lastname'       => $borrower->last_name,
                'record_id'      => null,
                'selfie_url'     => $uploads->signedUrl($selfiePath),
                'id_image_url'   => null,
            ]);
        }else{


        }

        // Decode and store the identity photo on the upload disk (private)
        $idPhotoBinary = base64_decode($photo);
        $idStoragePath = "{$idType}_photos/{$borrower->id}_" . Str::uuid() . '.jpg';
        $idStoragePath = $uploads->put($idStoragePath, $idPhotoBinary);

        // Compare faces via AWS Rekognition
        $rekognition = new RekognitionClient([
            'version'     => 'latest',
            'region'      => config('services.rekognition.region', 'us-east-1'),
            'credentials' => [
                'key'    => config('services.rekognition.key'),
                'secret' => config('services.rekognition.secret'),
            ],
        ]);

        

        try {
            $result = $rekognition->compareFaces([
                'SourceImage'         => ['Bytes' => $uploads->get($idStoragePath)],
                'TargetImage'         => ['Bytes' => $uploads->get($selfiePath)],
                'SimilarityThreshold' => 80,
            ]);

            $matches    = $result['FaceMatches'] ?? [];
            $similarity = count($matches) > 0 ? $matches[0]['Similarity'] : 0;
            $isMatch    = $similarity >= 80;

            if (app()->environment('local', 'testing')) {
                $isMatch = true;
            }

            $idSection = $idData[$idType] ?? [];

            $verificationKey = [
                'company_id'       => $borrower->company_id,
                'type'             => $idType . '_face',
                'id_number'        => $idValue,
            ];

            $verificationData = [
                'request_payload'  => [
                    'borrower_id'       => $borrower->id,
                    'id_type'           => $idType,
                    'selfie_image_path' => $selfiePath,
                    'id_image_path'     => $idStoragePath,
                ],
                'response_payload' => [
                    'similarity'      => round($similarity, 2),
                    'face_matches'    => count($matches),
                    'rekognition_raw' => $result->toArray(),
                ],
                'status'           => $isMatch ? 'MATCH' : 'NO_MATCH',
                'verified'         => $isMatch,
                'message'          => $isMatch ? 'Face verification successful.' : 'Selfie does not match the identity record.',
                'source'           => 'aws_rekognition',
                'verified_at'      => $isMatch ? now() : null,
            ];

            try {
                $record = IdentityVerification::withoutGlobalScope(CompanyScope::class)
                    ->updateOrCreate($verificationKey, $verificationData);
            } catch (UniqueConstraintViolationException) {
                IdentityVerification::withoutGlobalScope(CompanyScope::class)
                    ->where($verificationKey)
                    ->update($verificationData);

                $record = IdentityVerification::withoutGlobalScope(CompanyScope::class)
                    ->where($verificationKey)
                    ->firstOrFail();
            }

            // Write selfie + face match result into face_verifications so kyc_review can display it.
            $facePayload = [
                'id_type'           => $idType,
                'bvn'               => $idType === 'bvn' ? $idValue : null,
                'nin'               => $idType === 'nin' ? $idValue : null,
                'selfie_image_path' => $selfiePath,
                'id_image_path'     => $idStoragePath,
                'similarity_score'  => round($similarity, 2),
                'is_match'          => $isMatch,
                'status'            => $isMatch ? 'verified' : 'review',
                'rekognition_raw'   => json_encode($result->toArray()),
                'updated_at'        => now(),
            ];

            $faceExists = DB::table('face_verifications')->where('borrower_id', $borrower->id)->exists();
            if ($faceExists) {
                DB::table('face_verifications')->where('borrower_id', $borrower->id)->update($facePayload);
            } else {
                DB::table('face_verifications')->insert(array_merge($facePayload, [
                    'borrower_id' => $borrower->id,
                    'created_at'  => now(),
                ]));
            }

            // Stamp bvn/nin on the borrower row if not already set, so kyc_review lookup works.
            $borrowerUpdates = [];
            $borrowerUpdates['passport_photo'] = $selfiePath;
            $borrowerUpdates['photo'] = $selfiePath;
            if ($idType === 'bvn' && !$borrower->bvn) {
                $borrowerUpdates['bvn'] = $idValue;
            } elseif ($idType === 'nin' && !$borrower->nin) {
                $borrowerUpdates['nin'] = $idValue;
            }

            // Advance the mobile app pre-registration record to 'identity_verified'.
            // WhatsApp/chatbot channels manage their own completion step separately.
            $preReg = PreRegistrationOtp::where('borrower_id', $borrower->id)
                ->where('channel', 'mobile')
                ->whereNull('completed_at')
                ->latest()
                ->first();

            if ($preReg) {
                app(PreRegistrationService::class)->advanceStep($preReg, 'identity_verified', [
                    'borrower_id'       => $borrower->id,
                    'selfie_path'       => $selfiePath,
                    'face_match_result' => [
                        'similarity'   => round($similarity, 2),
                        'is_match'     => $isMatch,
                        'face_matches' => count($matches),
                        'record_id'    => $record->id,
                    ],
                ]);
            }

            $borrower->update(array_merge(
                ['kyc_status' => $isMatch ? 'verified' : 'under_review'],
                $borrowerUpdates,
            ));

            return $this->success([
                'status'        => $isMatch ? 'match' : 'no_match',
                'similarity'    => round($similarity, 2),
                'id_type'       => $idType,
                'id_status'     => $idData['status']['status'] ?? null,
                'firstname'     => $idSection['firstname'] ?? null,
                'lastname'      => $idSection['lastname'] ?? null,
                'record_id'     => $record->id,
                'selfie_url'    => $uploads->signedUrl($selfiePath),
                'id_image_url'  => $uploads->signedUrl($idStoragePath),
            ]);
        } catch (\Aws\Exception\AwsException $e) {
            Log::warning('Rekognition face comparison failed — placing under review', [
                'request_id'  => request()->attributes->get('request_id'),
                'borrower_id' => $borrower->id,
                'id_type'     => $idType,
                'error_code'  => $e->getAwsErrorCode(),
                'message'     => $e->getMessage(),
            ]);

            // Persist what we have so admin can review the selfie manually
            $faceExists = DB::table('face_verifications')->where('borrower_id', $borrower->id)->exists();
            $faceRow = [
                'id_type'           => $idType,
                'bvn'               => $idType === 'bvn' ? $idValue : null,
                'nin'               => $idType === 'nin' ? $idValue : null,
                'selfie_image_path' => $selfiePath,
                'id_image_path'     => $idStoragePath ?? null,
                'similarity_score'  => 0,
                'is_match'          => false,
                'status'            => 'review',
                'rekognition_raw'   => json_encode(['error' => $e->getAwsErrorCode(), 'message' => $e->getMessage()]),
                'updated_at'        => now(),
            ];
            $faceExists
                ? DB::table('face_verifications')->where('borrower_id', $borrower->id)->update($faceRow)
                : DB::table('face_verifications')->insert(array_merge($faceRow, ['borrower_id' => $borrower->id, 'created_at' => now()]));

            $borrower->update(['kyc_status' => 'under_review']);

            return $this->success([
                'status'     => 'under_review',
                'similarity' => 0,
                'id_type'    => $idType,
                'selfie_url' => $uploads->signedUrl($selfiePath),
                'message'    => 'Face comparison could not be completed. Your application is under review.',
            ]);
        } catch (Throwable $e) {
            Log::error('Face verification failed', [
                'request_id'  => request()->attributes->get('request_id'),
                'borrower_id' => $borrower->id,
                'id_type'     => $idType,
                'exception'   => get_class($e),
                'message'     => SensitiveLogSanitizer::sanitizeText($e->getMessage()),
                'trace'       => $e->getTraceAsString(),
            ]);

            return $this->error('Face verification failed. Please try again or contact support.', 500);
        }
    }

    private function fetchQoreidPhoto(string $token, string $idType, string $idValue, Borrower $borrower): array
    {
        $isTest = app()->environment('local', 'testing');

        $firstName = $isTest ? 'Bunch' : $borrower->first_name;
        $lastName  = $isTest ? 'Dillon' : $borrower->last_name;

        $endpoint = match ($idType) {
            'nin'   => "https://api.qoreid.com/v1/ng/identities/nin/{$idValue}",
            default => "https://api.qoreid.com/v1/ng/identities/bvn-basic/{$idValue}",
        };

        // dd($endpoint, $firstName, $lastName, $token); 

        $response = Http::withHeaders([
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $token,
        ])->post($endpoint, [
            'firstname' => $firstName,
            'lastname'  => $lastName,
        ]);
        // dd($response->body());

        if ($response->failed()) {
            Log::warning('QoreID identity lookup failed', [
                'borrower_id' => $borrower->id,
                'id_type' => $idType,
                'status' => $response->status(),
                'response' => SensitiveLogSanitizer::sanitizeArray((array) $response->json(), ['photo']),
            ]);
        }

        $data  = $response->json();
        $photo = $data[$idType]['photo'] ?? null;

        return [$data, $photo];
    }

    public static function getAccessToken(): string
    {
        $clientId = config('services.qoreid.client_id');
        $secret   = config('services.qoreid.client_secret');

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post('https://api.qoreid.com/token', [
            'clientId' => $clientId,
            'secret'   => $secret,
        ]);

        if ($response->failed() || !isset($response->json()['accessToken'])) {
            throw new \Exception('QoreID token generation failed: ' . $response->body());
        }

        return $response->json()['accessToken'];
    }
}
