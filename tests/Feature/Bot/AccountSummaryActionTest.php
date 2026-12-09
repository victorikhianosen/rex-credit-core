<?php

namespace Tests\Feature\Bot;

use App\Models\BotConversation;
use App\Models\Borrower;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Enums\BotChannel;
use App\Services\Bot\Enums\BotIntent;
use App\Services\WhatsApp\Actions\AccountSummaryAction;
use App\Services\WhatsApp\ConversationSessionService;
use App\Services\WhatsApp\SavingsAccountResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountSummaryActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // reset() calls cacheKey(session->phone) — stub it out so tests don't need a real phone
        $this->mock(ConversationSessionService::class, function ($mock) {
            $mock->shouldReceive('reset')->andReturnNull();
        });

        $this->setUpSchema();
    }

    private function setUpSchema(): void
    {
        Schema::dropIfExists('savings');
        Schema::dropIfExists('borrowers');

        Schema::create('borrowers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('status')->default('active');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('savings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('savings_product_id')->default(1);
            $table->string('account_number')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_type')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('currency')->nullable();
            $table->string('wa_label')->nullable();
            $table->decimal('available_balance', 20, 2)->nullable()->default(0);
            $table->nullableTimestamps();
            $table->softDeletes();
        });
    }

    // ── No borrower_id in session ─────────────────────────────────────────────

    public function test_returns_identity_prompt_when_session_has_no_borrower(): void
    {
        $action  = $this->makeAction();
        $context = $this->makeContext(borrowerId: null);

        $result = $action->execute($context);

        $this->assertStringContainsString('registered', $result->reply);
    }

    // ── Borrower not found in DB ──────────────────────────────────────────────

    public function test_returns_support_message_when_borrower_missing_from_db(): void
    {
        $action  = $this->makeAction();
        $context = $this->makeContext(borrowerId: 9999);

        $result = $action->execute($context);

        $this->assertStringContainsString("couldn't find", $result->reply);
    }

    // ── No accounts ───────────────────────────────────────────────────────────

    public function test_returns_open_account_prompt_when_no_savings_exist(): void
    {
        $borrower = Borrower::create(['first_name' => 'Ada', 'last_name' => 'Obi', 'status' => 'active']);

        $this->mockResolver(function ($mock) {
            $mock->shouldReceive('allBalancesReply')->andReturn("Ada, you have no accounts.");
            $mock->shouldReceive('allSavingsIds')->andReturn([]);
        });

        $context = $this->makeContext(borrowerId: $borrower->id);
        $result  = $this->makeAction()->execute($context);

        $this->assertStringContainsString('open account', $result->reply);
    }

    // ── Balance query for all accounts ───────────────────────────────────────

    public function test_balance_query_with_no_account_ref_shows_all_accounts(): void
    {
        $borrower = Borrower::create(['first_name' => 'Ada', 'last_name' => 'Obi', 'status' => 'active']);

        $this->mockResolver(function ($mock) {
            $mock->shouldReceive('allBalancesReply')
                ->once()
                ->andReturn("Ada, your NGN balance is ₦50,000.00.");
        });

        $context = $this->makeContext(
            borrowerId:    $borrower->id,
            intentPayload: ['reply' => 'what is my balance']
        );

        $result = $this->makeAction()->execute($context);

        $this->assertStringContainsString('₦50,000.00', $result->reply);
    }

    // ── Channel agnosticism ───────────────────────────────────────────────────

    public function test_works_for_inapp_channel_identifier(): void
    {
        $borrower = Borrower::create(['first_name' => 'Tunde', 'last_name' => 'Bello', 'status' => 'active']);

        $this->mockResolver(function ($mock) {
            $mock->shouldReceive('allBalancesReply')
                ->once()
                ->andReturn("Tunde, your balance is ₦0.00.");
        });

        $context = $this->makeContext(
            borrowerId:  $borrower->id,
            channel:     BotChannel::InApp,
            identifier:  "app:{$borrower->id}",
            intentPayload: ['reply' => 'balance']
        );

        $result = $this->makeAction()->execute($context);

        $this->assertStringContainsString('₦0.00', $result->reply);
    }

    // ── Specific account reference ────────────────────────────────────────────

    public function test_returns_specific_account_balance_when_currency_extracted(): void
    {
        $borrower = Borrower::create(['first_name' => 'Ada', 'last_name' => 'Obi', 'status' => 'active']);

        $savings            = new \App\Models\Savings();
        $savings->id        = 1;
        $savings->currency  = 'NGN';
        $savings->available_balance = 75000.00;
        $savings->wa_label  = 'personal';

        $this->mockResolver(function ($mock) use ($savings) {
            $mock->shouldReceive('resolveForDebit')->once()->andReturn($savings);
            $mock->shouldNotReceive('allSavingsIds');
        });

        $context = $this->makeContext(
            borrowerId:    $borrower->id,
            intentPayload: [
                'extracted' => ['currency' => 'NGN', 'query' => 'what is my balance'],
                'reply'     => 'balance',
            ]
        );

        $result = $this->makeAction()->execute($context);

        $this->assertStringContainsString('75,000.00', $result->reply);
        $this->assertStringContainsString('personal', $result->reply);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function makeAction(): AccountSummaryAction
    {
        return app(AccountSummaryAction::class);
    }

    private function makeContext(
        ?int       $borrowerId,
        BotChannel $channel       = BotChannel::WhatsApp,
        string     $identifier    = '2348012345678',
        array      $intentPayload = [],
    ): BotActionContext {
        $session              = new BotConversation();
        $session->borrower_id = $borrowerId;
        $session->state       = 'idle';
        $session->pending_data = [];

        return new BotActionContext(
            channel:       $channel,
            identifier:    $identifier,
            borrowerId:    $borrowerId,
            messageType:   'text',
            text:          'what is my balance',
            mediaId:       null,
            session:       $session,
            intent:        BotIntent::AccountSummary,
            intentPayload: $intentPayload,
        );
    }

    private function mockResolver(\Closure $configure): void
    {
        $this->mock(SavingsAccountResolver::class, $configure);
    }
}
