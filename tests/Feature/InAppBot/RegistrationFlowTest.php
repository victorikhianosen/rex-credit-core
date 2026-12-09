<?php

namespace Tests\Feature\InAppBot;

use App\Models\Borrower;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\RegisterAction;
use App\Services\WhatsApp\ConversationSessionService;
use App\Services\WhatsApp\MediaDownloadService;
use App\Services\WhatsApp\OtpService;
use Illuminate\Support\Facades\Queue;

class RegistrationFlowTest extends InAppBotTestCase
{

    public function test_register_action_creates_borrower_via_inapp(): void
    {
        config(['services.qoreid.enabled' => false]);

        $this->mock(MediaDownloadService::class, fn ($m) => $m
            ->shouldReceive('downloadBinary')->andReturn(base64_decode('iVBORw0KGgo='))
            ->shouldReceive('saveBinary')->andReturn('/tmp/test-passport.jpg')
        );

        $this->mock(OtpService::class, fn ($m) =>
            $m->shouldReceive('generateAndSend')->once()->andReturn(true)
        );

        $this->mock(ConversationSessionService::class, fn ($m) =>
            $m->shouldReceive('attachBorrower')->andReturnNull()
        );

        $session = $this->makeSession(null, [
            'first_name'        => 'Chidi',
            'last_name'         => 'Okafor',
            'email'             => 'chidi.okafor@example.com',
            'dob'               => '1988-03-15',
            'id_type'           => 'bvn',
            'id_value'          => '22334455667',
            'passport_media_id' => 'media-inapp-001',
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register, 'app:100001');
        $result  = app(RegisterAction::class)->execute($context);

        $this->assertStringContainsString('6-digit', $result->reply);

        $this->assertDatabaseHas('borrowers', [
            'email'  => 'chidi.okafor@example.com',
            'status' => 'pending_otp',
        ]);
    }

    public function test_register_action_prompts_for_missing_fields_via_inapp(): void
    {
        $session = $this->makeSession(null, [
            'first_name' => 'Chidi',
            // last_name, email, dob, id_type, id_value, passport missing
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register);
        $result  = app(RegisterAction::class)->execute($context);

        $this->assertStringContainsStringIgnoringCase('last name', $result->reply);
    }

    public function test_register_action_rejects_unsupported_id_type_via_inapp(): void
    {
        $session = $this->makeSession(null, [
            'first_name'        => 'Chidi',
            'last_name'         => 'Okafor',
            'email'             => 'chidi@example.com',
            'dob'               => '1988-03-15',
            'id_type'           => 'voters_card',
            'id_value'          => 'VC12345',
            'passport_media_id' => 'media-001',
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register);
        $result  = app(RegisterAction::class)->execute($context);

        $this->assertStringContainsStringIgnoringCase('NIN', $result->reply);
    }

    public function test_register_action_fails_when_bvn_mismatch_via_inapp(): void
    {
        config(['services.qoreid.enabled' => true, 'services.qoreid.base_url' => '']);

        $this->mock(MediaDownloadService::class, fn ($m) => $m
            ->shouldReceive('downloadBinary')->andReturn(base64_decode('iVBORw0KGgo='))
            ->shouldReceive('saveBinary')->andReturn('/tmp/test-passport.jpg')
        );

        $session = $this->makeSession(null, [
            'first_name'        => 'Chidi',
            'last_name'         => 'Okafor',
            'email'             => 'chidi@example.com',
            'dob'               => '1988-03-15',
            'id_type'           => 'bvn',
            'id_value'          => '00000000000',
            'passport_media_id' => 'media-001',
        ], BotState::Registering);

        $context = $this->makeContext($session, BotIntent::Register);
        $result  = app(RegisterAction::class)->execute($context);

        $this->assertStringContainsStringIgnoringCase('verif', $result->reply);
    }

    public function test_register_action_does_not_create_duplicate_borrower_via_inapp(): void
    {
        $existing = $this->makeBorrower(['email' => 'chidi@example.com', 'status' => 'active']);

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
            'first_name'        => 'Chidi',
            'last_name'         => 'Okafor',
            'email'             => 'chidi@example.com',
            'dob'               => '1990-01-01',
            'id_type'           => 'bvn',
            'id_value'          => $existing->unique_number,
            'passport_media_id' => 'media-001',
        ], BotState::Registering);

        $before = Borrower::count();

        app(RegisterAction::class)->execute(
            $this->makeContext($session, BotIntent::Register, 'app:' . $existing->id)
        );

        $this->assertEquals($before, Borrower::count());
    }
}
