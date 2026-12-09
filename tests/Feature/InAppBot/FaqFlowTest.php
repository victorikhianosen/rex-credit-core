<?php

namespace Tests\Feature\InAppBot;

use App\Models\BotFaq;
use App\Services\Bot\Enums\BotChannel;
use App\Services\Bot\FaqAnswerService;
use App\Services\Bot\FaqWebAnswerService;

class FaqFlowTest extends InAppBotTestCase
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

    public function test_high_confidence_faq_returns_library_answer_via_inapp(): void
    {
        $this->makeFaq(
            'How do I open a savings account?',
            'To open a savings account, tap the "Open Account" button on your dashboard and follow the steps.'
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer(
            'How can I open a savings account?',
            channel: BotChannel::InApp->value,
            log: false
        );

        $this->assertTrue($result['handled']);
        $this->assertEquals('library', $result['source']);
        $this->assertStringContainsStringIgnoringCase('savings', $result['reply']);
    }

    public function test_exact_question_match_returns_correct_answer(): void
    {
        $this->makeFaq(
            'What are Rex loan interest rates?',
            'Rex offers loan interest rates starting from 2% per month, depending on your credit profile.'
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer(
            'What are Rex loan interest rates?',
            channel: BotChannel::InApp->value,
            log: false
        );

        $this->assertTrue($result['handled']);
        $this->assertEquals('library', $result['source']);
        $this->assertStringContainsString('2%', $result['reply']);
    }

    // ── Web fallback ──────────────────────────────────────────────────────────

    public function test_unknown_question_falls_back_to_web_via_inapp(): void
    {
        config(['bot_faq.web_fallback.enabled' => true]);

        $this->mock(FaqWebAnswerService::class, fn ($m) =>
            $m->shouldReceive('answer')
              ->once()
              ->andReturn([
                  'answer'  => 'Rex is regulated by the Central Bank of Nigeria (CBN).',
                  'sources' => ['https://cbn.gov.ng'],
              ])
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer(
            'Is Rex Bank regulated by the CBN?',
            channel: BotChannel::InApp->value,
            log: false
        );

        $this->assertTrue($result['handled']);
        $this->assertEquals('web', $result['source']);
        $this->assertStringContainsString('CBN', $result['reply']);
    }

    public function test_unanswered_question_returns_support_message(): void
    {
        config(['bot_faq.web_fallback.enabled' => false]);

        $service = app(FaqAnswerService::class);
        $result  = $service->answer(
            'What is the meaning of life?',
            channel: BotChannel::InApp->value,
            log: false
        );

        $this->assertTrue($result['handled']);
        $this->assertEquals('unanswered', $result['source']);
        $this->assertStringContainsStringIgnoringCase('contact support', $result['reply']);
    }

    // ── Eligibility filters ───────────────────────────────────────────────────

    public function test_transactional_command_not_eligible_via_inapp(): void
    {
        $service = app(FaqAnswerService::class);

        $result = $service->answer('Buy ₦500 airtime for 09031234567', log: false);

        $this->assertFalse($result['handled']);
    }

    public function test_otp_digits_not_eligible_via_inapp(): void
    {
        $service = app(FaqAnswerService::class);

        $result = $service->answer('987654', log: false);

        $this->assertFalse($result['handled']);
    }

    public function test_my_balance_question_not_eligible_via_inapp(): void
    {
        $service = app(FaqAnswerService::class);

        $result = $service->answer('What is my balance?', log: false);

        $this->assertFalse($result['handled']);
    }

    // ── Channel scoping ───────────────────────────────────────────────────────

    public function test_both_channel_faq_visible_via_inapp(): void
    {
        $this->makeFaq(
            'How do I contact Rex support?',
            'You can reach Rex support at support@rexbank.ng or call 0800-REX-HELP.',
            'both'
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer(
            'How do I contact Rex support?',
            channel: BotChannel::InApp->value,
            log: false
        );

        $this->assertTrue($result['handled']);
        $this->assertEquals('library', $result['source']);
    }

    public function test_inapp_only_faq_not_visible_via_whatsapp(): void
    {
        $this->makeFaq(
            'How do I use the in-app chat?',
            'Tap the chat bubble on the home screen to start a conversation.',
            'in_app'
        );

        $service = app(FaqAnswerService::class);
        $result  = $service->answer(
            'How do I use the in-app chat?',
            channel: 'whatsapp',
            log: false
        );

        // Should NOT return a library match for the wrong channel
        if ($result['handled'] && $result['source'] === 'library') {
            $this->fail('in_app-only FAQ should not be returned for whatsapp channel');
        }

        $this->assertTrue(true);
    }
}
