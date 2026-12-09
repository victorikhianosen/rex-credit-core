<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Jobs\SendMailJob;
use App\Models\BusinessApplication;
use App\Models\Director;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TransactionPinController extends Controller
{
    public function show(): View
    {
        $business = BusinessApplication::where('borrower_id', auth()->id())->latest('id')->first();

        return view('portal.auth.transaction-pin', [
            'verified' => session('transaction_pin_otp_verified', false),
            'business' => $business,
            'hasDirectors' => $business ? Director::where('business_application_id', $business->id)->exists() : false,
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $borrower = auth()->user();

        if (! filled($borrower->email)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'There is no email address on your account to receive an OTP.'], 422);
            }

            return back()->withErrors(['otp' => 'There is no email address on your account to receive an OTP.']);
        }

        $otp = (string) random_int(100000, 999999);
        $borrower->forceFill([
            'email_otp' => base64_encode($otp),
            'email_otp_expires_at' => now()->addMinutes(5),
        ])->save();

        $html = view('emails.otp', [
            'title'     => 'Transaction PIN Verification',
            'code'      => $otp,
            'message'   => 'Use the code below to verify your transaction PIN setup.',
            'expiresIn' => 5,
        ])->render();

        SendMailJob::dispatch(
            'Transaction PIN verification code',
            $html,
            [$borrower->email],
            [],
            config('mail.from.address', 'noreply@rexcredit.com'),
            config('mail.from.name', 'Rex Credit'),
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => 'An OTP has been sent to your registered email address.']);
        }

        return back()->with('status', 'An OTP has been sent to your registered email address.');
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate(['otp' => ['required', 'digits:6']]);
        $borrower = auth()->user();

        if (!$borrower->email_otp || !$borrower->email_otp_expires_at || now()->greaterThan($borrower->email_otp_expires_at) || $request->string('otp')->toString() !== base64_decode($borrower->email_otp)) {
            return back()->withErrors(['otp' => 'The OTP is invalid or has expired.']);
        }

        $borrower->forceFill(['email_otp' => null, 'email_otp_expires_at' => null])->save();

        session()->put('transaction_pin_otp_verified', true);

        return back()->with('status', 'OTP verified. You can now set your transaction PIN.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
            'pin' => ['required', 'digits:4'],
            'pin_confirmation' => ['required', 'same:pin'],
        ], [
            'pin_confirmation.same' => 'The PIN confirmation does not match.',
        ]);

        $borrower = auth()->user();
        if (!$borrower->email_otp || !$borrower->email_otp_expires_at || now()->greaterThan($borrower->email_otp_expires_at) || $data['otp'] !== base64_decode($borrower->email_otp)) {
            return back()->withErrors(['otp' => 'The OTP is invalid or has expired.'])->withInput();
        }

        $borrower->forceFill([
            'pin' => Hash::make($data['pin']),
            'pin_created' => true,
            'email_otp' => null,
            'email_otp_expires_at' => null,
        ])->save();

        session()->forget('transaction_pin_otp_verified');

        return redirect()->route('portal.dashboard')->with('status', 'Your transaction PIN has been updated.');
    }
}
