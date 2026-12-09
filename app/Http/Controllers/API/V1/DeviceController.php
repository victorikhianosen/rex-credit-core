<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\BuildsLoginResponse;
use App\Services\DeviceBindingService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeviceController extends Controller
{
    use ApiResponse, BuildsLoginResponse;

    public function __construct(private readonly DeviceBindingService $deviceBinding) {}

    /**
     * POST /api/v1/verify-device
     * Verifies the OTP sent to email when a new device is detected.
     * Accepts the pre-auth token (device_verified: false) and returns a full JWT.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'otp'       => 'required|string|size:6',
            'device_id' => 'required|string',
        ]);

        $borrower = auth('borrower')->user();

        if (! $this->deviceBinding->verifyChangeOtp($borrower, $request->otp, $request->device_id)) {
            return $this->error('Invalid or expired OTP. Please request a new one.', 422);
        }

        // Issue full JWT with device_verified claim
        $token = Auth::guard('borrower')
            ->claims(['device_verified' => true])
            ->fromUser($borrower);

        return $this->respondWithToken($token, 'Device verified. Login successful.', $borrower);
    }

    /**
     * POST /api/v1/verify-device/resend
     * Re-sends the device change OTP.
     */
    public function resend(Request $request)
    {
        $request->validate([
            'device_id' => 'required|string',
        ]);

        $borrower   = auth('borrower')->user();
        $platform   = $request->header('x-platform');

        $this->deviceBinding->issueChangeOtp($borrower, $request->device_id, $platform);

        return $this->success(null, 'A new verification code has been sent to your email.');
    }
}
