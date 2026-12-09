<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use App\Traits\ApiResponse;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TwoFactorController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly TwoFactorService $twoFactor) {}

    /**
     * GET /api/v1/auth/2fa/setup
     * Returns the TOTP secret + QR code SVG for the authenticated borrower.
     * Requires pre-auth token (purpose: 2fa_setup or 2fa).
     */
    public function setup(Request $request)
    {
        $borrower = auth('borrower')->user();

        if ($borrower->hasTotpEnabled()) {
            return $this->error('2FA is already enabled on this account.', 422);
        }

        // Generate (or reuse pending) secret — stored unconfirmed until confirm() is called
        $secret = $this->twoFactor->generateSecret();

        // Persist temporarily on the borrower (not yet "enabled")
        $borrower->update(['totp_secret' => $secret]);

        $otpauthUrl = $this->twoFactor->getQrCodeUrl($borrower, $secret);
        $svg        = $this->buildQrSvg($otpauthUrl);

        return $this->success([
            'secret'     => $secret,
            'qr_code'    => $svg,
            'otpauth_url' => $otpauthUrl,
        ], 'Scan the QR code with Google Authenticator, then confirm with a code.');
    }

    /**
     * POST /api/v1/auth/2fa/setup/confirm
     * Confirms the first TOTP code, marks 2FA as enabled, and issues the full JWT.
     */
    public function setupConfirm(Request $request)
    {
        $request->validate(['code' => 'required|string|size:6']);

        $borrower = auth('borrower')->user();

        if ($borrower->hasTotpEnabled()) {
            return $this->error('2FA is already enabled.', 422);
        }

        if (! $borrower->totp_secret) {
            return $this->error('No pending 2FA setup found. Please start setup again.', 422);
        }

        $lastUsed = null;
        if (! $this->twoFactor->verifyCode($borrower->totp_secret, $request->code, $lastUsed)) {
            return $this->error('Invalid code. Please try again.', 422);
        }

        $this->twoFactor->enable($borrower, $borrower->totp_secret);

        $recoveryCodes = $this->twoFactor->generateRecoveryCodes($borrower);

        // Issue full JWT — TOTP is now verified
        $token = Auth::guard('borrower')
            ->claims(['totp_verified' => true])
            ->fromUser($borrower);

        return $this->success([
            'access_token'   => $token,
            'token_type'     => 'bearer',
            'recovery_codes' => $recoveryCodes,
            'message'        => 'Save these recovery codes somewhere safe — they will not be shown again.',
        ], '2FA enabled successfully.');
    }

    /**
     * POST /api/v1/auth/2fa/verify
     * Verifies a TOTP code during login (pre-auth token → full JWT).
     */
    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|string|size:6']);

        $borrower = auth('borrower')->user();

        if (! $borrower->hasTotpEnabled()) {
            return $this->error('2FA is not enabled on this account.', 422);
        }

        $lastUsed = $borrower->totp_last_used_at ? (string) $borrower->totp_last_used_at->timestamp : null;

        if (! $this->twoFactor->verifyCode($borrower->totp_secret, $request->code, $lastUsed)) {
            return $this->error('Invalid or expired code.', 422);
        }

        $borrower->update(['totp_last_used_at' => now()]);

        $token = Auth::guard('borrower')
            ->claims(['totp_verified' => true])
            ->fromUser($borrower);

        return $this->success([
            'access_token' => $token,
            'token_type'   => 'bearer',
        ], 'Login successful.');
    }

    /**
     * POST /api/v1/auth/2fa/recover
     * Verifies a single-use recovery code, issues full JWT.
     */
    public function recover(Request $request)
    {
        $request->validate(['recovery_code' => 'required|string']);

        $borrower = auth('borrower')->user();

        if (! $this->twoFactor->consumeRecoveryCode($borrower, $request->recovery_code)) {
            return $this->error('Invalid or already-used recovery code.', 422);
        }

        // Disable TOTP so the user is forced to re-setup
        $this->twoFactor->disable($borrower);

        $token = Auth::guard('borrower')
            ->claims(['totp_verified' => true])
            ->fromUser($borrower);

        return $this->success([
            'access_token' => $token,
            'token_type'   => 'bearer',
            'warning'      => '2FA has been disabled. Please re-enable it from your security settings.',
        ], 'Recovery successful.');
    }

    /**
     * POST /api/v1/auth/2fa/disable
     * Disables TOTP (requires full JWT, i.e. behind BorrowerSecondFactor).
     */
    public function disable(Request $request)
    {
        $request->validate([
            'code'     => 'required_without:recovery_code|string|size:6|nullable',
            'recovery_code' => 'required_without:code|string|nullable',
        ]);

        $borrower = auth('borrower')->user();

        if (! $borrower->hasTotpEnabled()) {
            return $this->error('2FA is not enabled.', 422);
        }

        $verified = false;

        if ($request->filled('code')) {
            $lastUsed = null;
            $verified = $this->twoFactor->verifyCode($borrower->totp_secret, $request->code, $lastUsed);
        } elseif ($request->filled('recovery_code')) {
            $verified = $this->twoFactor->consumeRecoveryCode($borrower, $request->recovery_code);
        }

        if (! $verified) {
            return $this->error('Could not verify identity. Provide a valid 2FA code or recovery code.', 422);
        }

        $this->twoFactor->disable($borrower);

        return $this->success(null, '2FA disabled.');
    }

    /**
     * POST /api/v1/auth/2fa/regenerate-recovery-codes
     * Regenerates recovery codes (requires full JWT).
     */
    public function regenerateRecoveryCodes(Request $request)
    {
        $request->validate(['code' => 'required|string|size:6']);

        $borrower = auth('borrower')->user();

        if (! $borrower->hasTotpEnabled()) {
            return $this->error('2FA is not enabled.', 422);
        }

        $lastUsed = null;
        if (! $this->twoFactor->verifyCode($borrower->totp_secret, $request->code, $lastUsed)) {
            return $this->error('Invalid code.', 422);
        }

        $codes = $this->twoFactor->generateRecoveryCodes($borrower);

        return $this->success([
            'recovery_codes' => $codes,
            'message'        => 'Save these codes somewhere safe — they will not be shown again.',
        ], 'Recovery codes regenerated.');
    }

    private function buildQrSvg(string $url): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd(),
        );

        return (new Writer($renderer))->writeString($url);
    }
}
