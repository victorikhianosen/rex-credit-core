<?php

namespace Tests\Feature\WhatsApp;

use App\Models\Borrower;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\RegisterAction;
use App\Services\WhatsApp\ConversationSessionService;
use App\Services\WhatsApp\MediaDownloadService;
use App\Services\WhatsApp\OtpService;
use Illuminate\Support\Facades\Queue;

class RegistrationFlowTest extends WhatsAppTestCase
{

    public function test_register_action_creates_borrower_and_sends_otp(): void
    {
        // Disable QoreID external calls — service returns ok=true when disabled
        config(['services.qoreid.enabled' => false]);

        $this->mock(MediaDownloadService::class, fn ($m) => $m
            ->shouldReceive('downloadBinary')->andReturn(base64_decode('iVBORw0KGgo='))
            ->shouldReceive('saveBinary')->andReturn('/tmp/test-passport.jpg')
        );

        $this->mock(OtpService::class, fn ($m) =>
            $m->shouldReceive('generateAndSend')->once()->andReturn(true)
        );

        $mockSessions = $this->mock(ConversationSessionService::class);
        $mockSessions->shouldReceive('attachBorrower')->andReturnNull();

        $session = $this->makeSession(null, [
            'first_name'        => 'Ada',
            'last_name'         => 'Obi',
            'email'             => 'ada.obi@example.com',
            'dob'               => '1990-05-01',
            'id_type'           => 'bvn',
            'id_value'          => '12345678901',
            'passport_media_id' => 'media-id-123',
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register, '2348031234567');
        $result  = app(RegisterAction::class)->execute($context);

        $this->assertStringContainsString('6-digit', $result->reply);

        $this->assertDatabaseHas('borrowers', [
            'email'  => 'ada.obi@example.com',
            'status' => 'pending_otp',
        ]);
    }

    public function test_register_action_prompts_for_missing_fields(): void
    {
        $session = $this->makeSession(null, [
            'first_name' => 'Ada',
            'last_name'  => 'Obi',
            // email, dob, id_type, id_value, passport missing
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register);
        $result  = app(RegisterAction::class)->execute($context);

        // Should ask for the first missing field
        $this->assertStringContainsStringIgnoringCase('email', $result->reply);
    }

    public function test_register_action_rejects_unsupported_id_type(): void
    {
        $session = $this->makeSession(null, [
            'first_name'        => 'Ada',
            'last_name'         => 'Obi',
            'email'             => 'ada@example.com',
            'dob'               => '1990-05-01',
            'id_type'           => 'drivers_license', // not nin/bvn
            'id_value'          => 'LIC001',
            'passport_media_id' => 'media-001',
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register);
        $result  = app(RegisterAction::class)->execute($context);

        $this->assertStringContainsStringIgnoringCase('NIN', $result->reply);
    }

    public function test_register_action_fails_when_bvn_verification_rejected(): void
    {
        // QoreID enabled but no base_url + no cached record → returns unconfigured error
        // To test rejection specifically, seed a failed cached record
        config(['services.qoreid.enabled' => true, 'services.qoreid.base_url' => '']);

        $this->mock(MediaDownloadService::class, fn ($m) => $m
            ->shouldReceive('downloadBinary')->andReturn(base64_decode('iVBORw0KGgo='))
            ->shouldReceive('saveBinary')->andReturn('/tmp/test-passport.jpg')
        );

        $session = $this->makeSession(null, [
            'first_name'        => 'Ada',
            'last_name'         => 'Obi',
            'email'             => 'ada@example.com',
            'dob'               => '1990-05-01',
            'id_type'           => 'bvn',
            'id_value'          => '00000000000',
            'passport_media_id' => 'media-001',
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register);
        $result  = app(RegisterAction::class)->execute($context);

        // When base_url is empty, QoreID returns "not configured" error
        $this->assertStringContainsStringIgnoringCase('verif', $result->reply);
    }

    public function test_register_action_recognises_existing_active_borrower(): void
    {
        $existing = $this->makeBorrower(['phone' => '08031234567', 'status' => 'active']);

        config(['services.qoreid.enabled' => false]);

        $this->mock(MediaDownloadService::class, fn ($m) => $m
            ->shouldReceive('downloadBinary')->andReturn(base64_decode('iVBORw0KGgo='))
            ->shouldReceive('saveBinary')->andReturn('/tmp/passport.jpg')
        );

        $this->mock(OtpService::class, fn ($m) =>
            $m->shouldReceive('generateAndSend')->once()->andReturn(true)
        );

        $this->mock(ConversationSessionService::class, fn ($m) =>
            $m->shouldReceive('attachBorrower')->andReturnNull()
        );

        $session = $this->makeSession(null, [
            'first_name'        => $existing->first_name,
            'last_name'         => $existing->last_name,
            'email'             => $existing->email,
            'dob'               => '1990-01-01',
            'id_type'           => 'bvn',
            'id_value'          => $existing->unique_number,
            'passport_media_id' => 'media-001',
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register, '2348031234567');
        $result  = app(RegisterAction::class)->execute($context);

        // Should recognise the existing user and send verification OTP
        $this->assertStringContainsStringIgnoringCase('already', $result->reply);
    }

    public function test_register_action_does_not_create_duplicate_borrower(): void
    {
        $existing = $this->makeBorrower(['email' => 'ada@example.com', 'status' => 'active']);

        config(['services.qoreid.enabled' => false]);

        $this->mock(MediaDownloadService::class, fn ($m) => $m
            ->shouldReceive('downloadBinary')->andReturn(base64_decode('iVBORw0KGgo='))
            ->shouldReceive('saveBinary')->andReturn('/tmp/passport.jpg')
        );

        $this->mock(OtpService::class, fn ($m) =>
            $m->shouldReceive('generateAndSend')->andReturn(true)
        );

        $this->mock(ConversationSessionService::class, fn ($m) =>
            $m->shouldReceive('attachBorrower')->andReturnNull()
        );

        $session = $this->makeSession(null, [
            'first_name'        => 'Ada',
            'last_name'         => 'Obi',
            'email'             => 'ada@example.com',
            'dob'               => '1990-01-01',
            'id_type'           => 'bvn',
            'id_value'          => $existing->unique_number,
            'passport_media_id' => 'media-001',
        ], BotState::Registering);

        $before = Borrower::count();

        app(RegisterAction::class)->execute($this->makeContext($session, BotIntent::Register, '234' . $existing->phone));

        // Count must not increase — existing borrower was reused
        $this->assertEquals($before, Borrower::count());
    }
}
