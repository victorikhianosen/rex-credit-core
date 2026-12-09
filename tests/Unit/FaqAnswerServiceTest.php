<?php

namespace Tests\Unit;

use App\Models\BotFaq;
use App\Services\Bot\FaqAnswerService;
use App\Services\Bot\FaqWebAnswerService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FaqAnswerServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('bot_faq_answer_logs');
        Schema::dropIfExists('bot_faqs');

        Schema::create('bot_faqs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('category', 100)->nullable();
            $table->text('question');
            $table->longText('answer');
            $table->json('alternative_questions')->nullable();
            $table->json('tags')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('channel', 30)->default('both');
            $table->unsignedSmallInteger('priority')->default(0);
            $table->string('source_url', 1000)->nullable();
            $table->unsignedBigInteger('created_by_staff_id')->nullable();
            $table->unsignedBigInteger('updated_by_staff_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bot_faq_answer_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->unsignedBigInteger('bot_faq_id')->nullable();
            $table->string('identifier', 100)->nullable();
            $table->string('channel', 30)->default('whatsapp');
            $table->text('question');
            $table->string('source', 30)->default('library');
            $table->decimal('confidence', 5, 4)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function test_it_answers_from_published_library(): void
    {
        BotFaq::create([
            'company_id' => 1,
            'question' => 'Where is your office located?',
            'answer' => 'Our office is at 1 Test Street.',
            'alternative_questions' => ['What is your address?'],
            'tags' => ['office', 'address'],
            'status' => 'published',
            'channel' => 'both',
            'priority' => 10,
        ]);

        $this->mock(FaqWebAnswerService::class, function ($mock) {
            $mock->shouldNotReceive('answer');
        });

        $result = app(FaqAnswerService::class)->answer(
            'what is your address',
            'whatsapp',
            1,
            'test-phone'
        );

        $this->assertTrue($result['handled']);
        $this->assertSame('library', $result['source']);
        $this->assertSame('Our office is at 1 Test Street.', $result['reply']);
    }

    public function test_it_does_not_intercept_personal_balance_requests(): void
    {
        $result = app(FaqAnswerService::class)->answer(
            'what is my balance',
            'whatsapp',
            1,
            'test-phone'
        );

        $this->assertFalse($result['handled']);
    }

    public function test_unanswered_informational_questions_are_handled_without_actions(): void
    {
        $this->mock(FaqWebAnswerService::class, function ($mock) {
            $mock->shouldReceive('answer')->once()->andReturn(null);
        });

        $result = app(FaqAnswerService::class)->answer(
            'who is Rex',
            'whatsapp',
            1,
            'test-phone'
        );

        $this->assertTrue($result['handled']);
        $this->assertSame('unanswered', $result['source']);
        $this->assertStringContainsString('approved FAQ answer', $result['reply']);
    }
}
