<?php

namespace Tests\Feature;

use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

class TwoFactorLoginTest extends TestCase
{
    use RefreshesTestDatabase;

    public function test_full_login_with_2fa_already_enabled_reaches_home(): void
    {
        $t = Tenant::create();

        $secret = (new Google2FA())->generateSecretKey();
        $t->user->two_factors_auth = true;
        $t->user->totp_secret = $secret;
        $t->user->totp_confirmed_at = now();
        $t->user->save();

        $login = $this->post('/login', [
            'email' => $t->user->email,
            'password' => 'secret',
        ]);
        $login->assertRedirect('/2fa/verify');
        $this->assertTrue(auth()->check(), 'user should already be authenticated after credentials accepted');

        $otp = (new Google2FA())->getCurrentOtp($secret);

        $verify = $this->post('/2fa/verify', ['otp' => $otp]);

        $verify->assertSessionHasNoErrors();
        $verify->assertRedirect('/home');

        $home = $this->get('/home');
        $home->assertStatus(200);
    }
}
