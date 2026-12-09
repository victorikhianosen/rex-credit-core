<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class TwoFactorController extends Controller
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    public function showSetup()
    {
        if (!config('auth.two_fa_enabled', true)) {
            return redirect('/home')->with('info', 'Two-factor authentication is disabled in this environment.');
        }

        $user = auth()->user();

        // Reuse a secret already pending in this session instead of generating a
        // new one on every page load — otherwise a reload/back-forward between
        // scanning the QR code and confirming it silently invalidates the QR the
        // user already scanned, making every correctly-entered code "invalid".
        $secret = session('totp_pending_secret');
        if (!$secret) {
            $secret = $this->google2fa->generateSecretKey();
            session(['totp_pending_secret' => $secret]);
        }

        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        $svg = $this->renderQrSvg($qrCodeUrl);

        return view('auth.2fa_setup', [
            'secret' => $secret,
            'qrSvg'  => $svg,
        ]);
    }

    public function confirmSetup(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Please enter the 6-digit code from your authenticator app.',
            'otp.digits'   => 'The code must be exactly 6 digits.',
        ]);

        $secret = session('totp_pending_secret');
        if (!$secret) {
            return redirect('/2fa/setup')->withErrors(['otp' => 'Session expired. Please scan the QR code again.']);
        }

        $valid = $this->google2fa->verifyKey($secret, $request->otp, 3);

        if (!$valid) {
            return back()->withErrors(['otp' => 'Invalid code. Please try again.']);
        }

        /** @var \App\Models\User $user */
        $user = auth()->user();
        $user->totp_secret       = $secret;
        $user->totp_confirmed_at = now();
        $user->two_factors_auth  = true;
        $user->save();

        session()->forget('totp_pending_secret');
        session(['2fa_verified' => true]);

        app(AuditLogService::class)->log([
            'action'   => '2fa_setup',
            'category' => 'auth',
            'severity' => 'high',
            'message'  => 'Staff completed Google Authenticator 2FA setup.',
        ], $request);

        return redirect('/2fa/setup')->with('2fa_setup_complete', true);
    }

    public function showVerify()
    {
        return view('auth.2fa_verify');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Please enter the 6-digit code from your authenticator app.',
            'otp.digits'   => 'The code must be exactly 6 digits.',
        ]);

        // Throttle: max 5 failed attempts per session, then force logout
        $attempts = session('2fa_attempts', 0);
        if ($attempts >= 5) {
            auth()->logout();
            $request->session()->invalidate();
            return redirect('/login')->withErrors(['email' => 'Too many failed 2FA attempts. Please log in again.']);
        }

        $user   = auth()->user();

        $secret = $user->totp_secret;
        if (!$secret) {
            return redirect('/2fa/setup');
        }

        $valid  = $this->google2fa->verifyKey($secret, $request->otp, 3);

        if (!$valid) {
            session(['2fa_attempts' => $attempts + 1]);
            return back()->withErrors(['otp' => 'Invalid code. Please try again.']);
        }

        session()->forget('2fa_attempts');
        session(['2fa_verified' => true]);

        app(AuditLogService::class)->log([
            'action'   => 'login',
            'category' => 'auth',
            'severity' => 'critical',
            'message'  => 'Staff login completed (2FA verified).',
        ], $request);

        // Not redirect()->intended(): 'url.intended' is a single session key shared
        // with the borrower portal's guest redirect (PortalAuthenticate), so a stray
        // /portal/* URL stashed there would bounce a verified admin back out to
        // /portal/login instead of the dashboard.
        return redirect('/home');
    }

    public function resetStaffTotp(int $staffUserId, Request $request)
    {
        $this->authorize('admin'); // only super-admins; adjust to your permission system

        $user = \App\Models\User::findOrFail($staffUserId);

        if ((int) $user->company_id !== (int) auth()->user()->company_id) {
            abort(403);
        }

        $user->totp_secret       = null;
        $user->totp_confirmed_at = null;
        $user->two_factors_auth  = false;
        $user->save();

        app(AuditLogService::class)->log([
            'action'     => '2fa_reset',
            'category'   => 'auth',
            'severity'   => 'critical',
            'message'    => "Admin reset 2FA for user ID {$staffUserId}.",
            'subject_type' => 'user',
            'subject_id'   => $staffUserId,
        ], $request);

        return back()->with('success', '2FA has been reset. The staff member will be required to set it up again on next login.');
    }

    private function renderQrSvg(string $url): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        return $writer->writeString($url);
    }
}
