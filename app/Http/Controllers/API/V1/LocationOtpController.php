<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\BuildsLoginResponse;
use App\Services\AuditLogService;
use App\Services\LocationService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocationOtpController extends Controller
{
    use ApiResponse, BuildsLoginResponse;

    public function verify(Request $request)
    {
        $request->validate([
            'otp_token' => 'required|uuid',
            'otp'       => 'required|digits:6',
        ]);

        $locationService = app(LocationService::class);

        $result = $locationService->verifyLocationOtp(
            $request->input('otp_token'),
            $request->input('otp')
        );

        if (!$result) {
            return $this->error('Invalid or expired OTP.', 400);
        }

        /** @var \App\Models\Borrower $borrower */
        $borrower = $result['borrower'];

        $locationService->logLoginLocation($borrower, $result['lat'], $result['lon'], $request);

        app(AuditLogService::class)->log([
            'action'      => 'location_otp_verified',
            'category'    => 'auth',
            'message'     => 'Borrower verified new-location OTP and logged in',
            'user_type'   => 'borrower',
            'status_code' => 200,
        ], $request);

        $token = Auth::guard('borrower')
            ->claims(['device_verified' => true])
            ->fromUser($borrower);

        return $this->respondWithToken($token, 'Login successful', $borrower);
    }
}
