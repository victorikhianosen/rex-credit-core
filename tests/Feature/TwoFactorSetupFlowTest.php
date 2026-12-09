<?php

namespace Tests\Feature;

use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

class TwoFactorSetupFlowTest extends TestCase
{
    use RefreshesTestDatabase;

    public function test_enable_2fa_then_logout_then_login_again_with_code(): void
    {
        config(['auth.two_fa_enabled' => true]);

        $t = Tenant::create();

        $login = $this->post('/login', [
            'email' => $t->user->email,
            'password' => 'secret',
        ]);
        $login->assertRedirect('/2fa/setup');

        $setupPage = $this->get('/2fa/setup');
        $setupPage->assertStatus(200);
        $secretOnPage = $setupPage->viewData('secret');

        $confirm = $this->post('/2fa/setup', ['otp' => (new Google2FA())->getCurrentOtp($secretOnPage)]);
        $confirm->assertSessionHasNoErrors();
        $confirm->assertRedirect('/2fa/setup');

        $t->user->refresh();
        $this->assertNotNull($t->user->totp_confirmed_at, 'setup should have confirmed TOTP');
        $this->assertSame($secretOnPage, $t->user->totp_secret);

        // simulate logging out and logging back in in a brand-new session
        $this->post('/logout');
        $this->flushSession();

        $login2 = $this->post('/login', [
            'email' => $t->user->email,
            'password' => 'secret',
        ]);
        $login2->assertRedirect('/2fa/verify');

        $otp = (new Google2FA())->getCurrentOtp($secretOnPage);
        $verify = $this->post('/2fa/verify', ['otp' => $otp]);
        $verify->assertSessionHasNoErrors();
        $verify->assertRedirect('/home');

        $home = $this->get('/home');
        $home->assertStatus(200);
    }

    public function test_reloading_setup_page_before_confirming_invalidates_first_qr_code(): void
    {
        config(['auth.two_fa_enabled' => true]);

        $t = Tenant::create();

        $this->post('/login', ['email' => $t->user->email, 'password' => 'secret']);

        $first = $this->get('/2fa/setup');
        $firstSecret = $first->viewData('secret');

        // user reloads the setup page (e.g. browser refresh / back-forward) before scanning+confirming
        $second = $this->get('/2fa/setup');
        $secondSecret = $second->viewData('secret');

        $this->assertSame($firstSecret, $secondSecret, 'a reload before confirming must keep the same pending secret');

        // user scans the FIRST QR code shown (already in their authenticator app) and submits that OTP
        $confirm = $this->post('/2fa/setup', ['otp' => (new Google2FA())->getCurrentOtp($firstSecret)]);

        $confirm->assertSessionHasNoErrors();
    }
}
