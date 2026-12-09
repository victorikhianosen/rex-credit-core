<?php

namespace App\Http\Traits;

use App\Models\Borrower;
use App\Services\FileUploadService;
use Illuminate\Support\Facades\DB;

trait BuildsLoginResponse
{
    protected function respondWithToken($token, $message = 'Success', ?Borrower $borrower = null)
    {
        $borrower = $borrower ?? auth()->guard('borrower')->user();
        $uploads  = app(FileUploadService::class);

        $data = [
            'company_id'    => $borrower->company_id,
            'branch_id'     => $borrower->branch_id ?? 1,
            'borrower_id'   => $borrower->id,
            'phone'         => $borrower->phone,
            'status'        => $borrower->status,
            'first_name'    => $borrower->first_name,
            'last_name'     => $borrower->last_name,
            'email'         => $borrower->email,
            'id_type'       => $borrower->id_type,
            'id_value'      => $borrower->id_value,
            'kyc_tier'      => $borrower->kyc_tier,
            'customer_type' => $borrower->customer_type,
            ...(strtolower((string) $borrower->customer_type) === 'business'
                ? (function () use ($borrower, $uploads) {
                    $business = \App\Models\BusinessApplication::withoutGlobalScope(\App\Scopes\CompanyScope::class)
                        ->where('borrower_id', $borrower->id)
                        ->select(['id', 'business_type', 'logo'])
                        ->first();
                    return [
                        'business_id'        => $business?->id,
                        'business_type'      => $business?->business_type,
                        'business_logo'      => $uploads->displayUrl($business?->logo),
                        'business_logo_url'  => $uploads->displayUrl($business?->logo),
                        'business_logo_path' => $business?->logo,
                    ];
                })()
                : []
            ),
            $token ? 'access_token' : 'error' => $token ?: 'Login failed, check credentials',
            'token_type'  => 'bearer',
            'expires_in'  => config('jwt.ttl') * 60,
            'kyc_status'  => $borrower->kyc_status,
            'photo'       => $uploads->displayUrl($borrower->photo),
            'pin_set'            => !empty($borrower->pin),
            'totp_enabled'       => $borrower->hasTotpEnabled(),
            'device_bound'       => $borrower->isDeviceBound(),
            'registration_step'  => DB::table('pre_registration_otps')
                ->where('borrower_id', $borrower->id)
                ->where('channel', 'mobile')
                ->latest('updated_at')
                ->value('step'),
        ];

        $fcmToken = request()->header('fcm_token');
        if ($fcmToken && $fcmToken !== $borrower->fcm_token) {
            $borrower->fcm_token = $fcmToken;
            $borrower->save();
        }

        return $this->success($data, $message);
    }
}
