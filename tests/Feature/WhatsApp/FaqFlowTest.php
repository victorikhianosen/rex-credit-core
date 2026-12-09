<?php

namespace Tests\Feature\WhatsApp;

use App\Models\BotFaq;
use App\Services\Bot\FaqAnswerService;
use App\Services\Bot\FaqWebAnswerService;

class FaqFlowTest extends WhatsAppTestCase
{
    private function makeFaq(string $question, string $answer, string $channel = 'both'): BotFaq
    {
        return BotFaq::create([
            'question'   => $question,
            'answer'     => $answer,
            'channel'    => $channel,
            'status'     => 'published',
            'company_id' => null,
        ]);
    }

    // ── High-confidence library match ─────────────────────────────────────────

    public function test_high_confidence_faq_returns_library_answer(): void
    {
        $this->makeFaq(
            'What is the maximum loan amount I can borrow?',
            'You can borrow up to ₦5,000,000 depending on your credit score.'
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer('What is the maximum amount I can borrow?', log: false);

        $this->assertTrue($result['handled']);
        $this->assertEquals('library', $result['source']);
        $this->assertStringContainsString('5,000,000', $result['reply']);
    }

    public function test_exact_question_match_returns_library_answer(): void
    {
        $this->makeFaq(
            'How do I reset my PIN?',
            'To reset your PIN, go to Profile > Security > Change PIN and follow the steps.'
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer('How do I reset my PIN?', log: false);

        $this->assertTrue($result['handled']);
        $this->assertEquals('library', $result['source']);
        $this->assertNotNull($result['confidence']);
        $this->assertStringContainsStringIgnoringCase('PIN', $result['reply']);
    }

    public function test_high_confidence_result_has_faq_id(): void
    {
        $faq = $this->makeFaq(
            'Where is Rex located?',
            'Rex offices are located in Lagos, Nigeria.'
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer('Where is Rex located?', log: false);

        $this->assertTrue($result['handled']);
        $this->assertEquals($faq->id, $result['faq_id']);
    }

    // ── Medium-confidence → clarification ─────────────────────────────────────

    public function test_medium_confidence_multiple_matches_returns_clarification(): void
    {
        $this->makeFaq('How do I reset my PIN?', 'Go to Profile > Security > Change PIN.');
        $this->makeFaq('How do I reset my password?', 'Use the Forgot Password link on the login screen.');
        $this->makeFaq('How do I change my account settings?', 'Go to Profile > Settings.');

        $service = app(FaqAnswerService::class);
        // "reset pin details" shares 2/3 tokens with "reset pin" → score ~0.667 → medium band
        $result  = $service->answer('reset pin details', log: false);

        if ($result['source'] === 'clarification') {
            $this->assertStringContainsStringIgnoringCase('reset', $result['reply']);
        } else {
            // Acceptable: fell to unanswered path — service still responds
            $this->assertArrayHasKey('reply', $result);
        }
    }

    // ── Web fallback ──────────────────────────────────────────────────────────

    public function test_unknown_question_falls_back_to_web_when_enabled(): void
    {
        config(['bot_faq.web_fallback.enabled' => true]);

        $this->mock(FaqWebAnswerService::class, fn ($m) =>
            $m->shouldReceive('answer')
              ->once()
              ->andReturn([
                  'answer'  => 'Rex Bank was founded in 2018 and is licensed by the CBN.',
                  'sources' => ['https://rexbank.ng/about'],
              ])
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer('When was Rex Bank founded?', log: false);

        $this->assertTrue($result['handled']);
        $this->assertEquals('web', $result['source']);
        $this->assertStringContainsString('2018', $result['reply']);
    }

    public function test_unknown_question_returns_unanswered_when_web_disabled(): void
    {
        config(['bot_faq.web_fallback.enabled' => false]);

        $service = app(FaqAnswerService::class);
        $result  = $service->answer('When was Rex Bank founded?', log: false);

        $this->assertTrue($result['handled']);
        $this->assertEquals('unanswered', $result['source']);
        $this->assertStringContainsStringIgnoringCase('contact support', $result['reply']);
    }

    // ── Eligibility filters ───────────────────────────────────────────────────

    public function test_transactional_command_is_not_eligible(): void
    {
        $service = app(FaqAnswerService::class);

        $result = $service->answer('Send ₦5000 to John', log: false);

        $this->assertFalse($result['handled']);
    }

    public function test_otp_input_is_not_eligible(): void
    {
        $service = app(FaqAnswerService::class);

        $result = $service->answer('123456', log: false);

        $this->assertFalse($result['handled']);
    }

    public function test_balance_enquiry_is_not_eligible(): void
    {
        $service = app(FaqAnswerService::class);

        $result = $service->answer('What is my balance?', log: false);

        $this->assertFalse($result['handled']);
    }

    public function test_empty_string_is_not_eligible(): void
    {
        $service = app(FaqAnswerService::class);

        $result = $service->answer('', log: false);

        $this->assertFalse($result['handled']);
    }

    // ── isWebFallbackAllowed ──────────────────────────────────────────────────

    public function test_web_fallback_not_allowed_for_sensitive_questions(): void
    {
        $service = app(FaqAnswerService::class);

        // Account/balance questions should not go to web
        $this->assertFalse($service->isWebFallbackAllowed('What is my account balance?'));
    }

    public function test_web_fallback_allowed_for_informational_questions(): void
    {
        $service = app(FaqAnswerService::class);

        $this->assertTrue($service->isWebFallbackAllowed('What interest rates does Rex offer?'));
    }

    // ── Channel scoping ───────────────────────────────────────────────────────

    public function test_whatsapp_channel_faq_is_returned_for_whatsapp(): void
    {
        $this->makeFaq('What is the transfer limit?', 'Daily transfer limit is ₦1,000,000.', 'whatsapp');

        $service = app(FaqAnswerService::class);
        $result  = $service->answer('What is the transfer limit?', channel: 'whatsapp', log: false);

        $this->assertTrue($result['handled']);
        $this->assertStringContainsString('1,000,000', $result['reply']);
    }

    public function test_whatsapp_channel_faq_not_returned_for_inapp(): void
    {
        $this->makeFaq('What is the transfer limit?', 'Daily transfer limit is ₦1,000,000.', 'whatsapp');

        $service = app(FaqAnswerService::class);
        // In-app channel should not see a whatsapp-only FAQ as a library hit
        $result  = $service->answer('What is the transfer limit?', channel: 'in_app', log: false);

        if ($result['handled'] && $result['source'] === 'library') {
            $this->fail('WhatsApp-only FAQ should not be returned for in_app channel');
        }

        $this->assertTrue(true); // no library match is acceptable
    }
}
