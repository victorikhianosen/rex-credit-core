<?php

namespace Tests\Feature\InAppBot;

use App\Models\AccountGlMapping;
use App\Models\BillProvider;
use App\Models\BotConversation;
use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Bills\BillProviderBalanceService;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Enums\BotChannel;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\SavingsLedgerService;
use App\Services\WhatsApp\OtpService;
use App\Services\WhatsApp\SavingsAccountResolver;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

abstract class InAppBotTestCase extends TestCase
{
    use RefreshesTestDatabase;

    protected static int $seq = 0;

    protected string $botSecret = 'test-inapp-bot-secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.bot_socket.secret' => $this->botSecret]);
    }

    protected function makeBorrower(array $overrides = []): Borrower
    {
        self::$seq++;
        $n = self::$seq;

        return Borrower::create(array_merge([
            'first_name'      => 'InApp',
            'last_name'       => "User{$n}",
            'phone'           => '090' . str_pad($n, 8, '0', STR_PAD_LEFT),
            'email'           => "inapp-test-{$n}@example.com",
            'unique_number'   => "IAUID{$n}",
            'company_id'      => 1,
            'branch_id'       => 1,
            'status'          => 'active',
            'password'        => Hash::make('secret123'),
            'gender'          => 'Male',
            'title'           => 'Mr',
            'dob'             => '1990-01-01',
            'address'         => '1 Test Street',
            'city'            => 'Lagos',
            'state'           => 'Lagos',
            'zipcode'         => '100001',
            'working_status'  => 'employed',
            'credit_score'    => 'good',
            'photo'           => 'n/a',
            'description'     => 'inapp test borrower',
            'loan_officer_id' => 1,
        ], $overrides));
    }

    protected function makeSavings(Borrower $borrower, float $balance = 10000.0): Savings
    {
        return Savings::withoutBalanceGuard(fn () => Savings::create([
            'borrower_id'           => $borrower->id,
            'company_id'            => 1,
            'branch_id'             => 1,
            'account_number'        => '9999' . str_pad($borrower->id, 6, '0', STR_PAD_LEFT),
            'account_name'          => $borrower->first_name . ' ' . $borrower->last_name,
            'savings_product_id'    => 1,
            'available_balance'     => $balance,
            'ledger_balance'        => $balance,
            'status'                => 'active',
            'currency'              => 'NGN',
            'whatsapp_no_otp_limit' => 10000.0,
        ]));
    }

    protected function makeSession(
        ?int     $borrowerId,
        array    $pendingData   = [],
        BotState $state         = BotState::Idle,
        string   $pendingAction = '',
    ): BotConversation {
        $session                 = new BotConversation();
        $session->borrower_id    = $borrowerId;
        $session->state          = $state->value;
        $session->pending_data   = $pendingData;
        $session->pending_action = $pendingAction;

        return $session;
    }

    protected function makeContext(
        BotConversation $session,
        BotIntent       $intent     = BotIntent::BuyAirtime,
        string          $identifier = 'app:100001',
        string          $text       = 'test',
    ): BotActionContext {
        return new BotActionContext(
            channel:       BotChannel::InApp,
            identifier:    $identifier,
            borrowerId:    $session->borrower_id,
            messageType:   'text',
            text:          $text,
            mediaId:       null,
            session:       $session,
            intent:        $intent,
            intentPayload: [],
        );
    }

    protected function mockOtpService(): \Mockery\MockInterface
    {
        return $this->mock(OtpService::class, fn ($m) =>
            $m->shouldReceive('generateAndSend')->andReturn(true)
        );
    }

    protected function mockResolver(?Savings $savings): \Mockery\MockInterface
    {
        return $this->mock(SavingsAccountResolver::class, fn ($m) =>
            $m->shouldReceive('resolveForDebit')->andReturn($savings)
              ->shouldReceive('disambiguateReply')->andReturn('Which account would you like to use?')
        );
    }

    protected function mockLedger(): \Mockery\MockInterface
    {
        return $this->mock(SavingsLedgerService::class, fn ($m) => $m
            ->shouldReceive('postBatch')->andReturnNull()
            ->shouldReceive('postBatchWithExternalRows')->andReturnNull()
        );
    }

    protected function mockProviderBalance(): \Mockery\MockInterface
    {
        return $this->mock(BillProviderBalanceService::class, fn ($m) =>
            $m->shouldReceive('recordSuccessfulPurchase')->andReturnNull()
        );
    }

    protected function makeBillProvider(float $balance = 500000.0): BillProvider
    {
        return BillProvider::create([
            'name'         => config('bills.default', 'buypower'),
            'display_name' => 'BuyPower Test',
            'status'       => 'active',
            'balance'      => $balance,
            'type'         => 'airtime,data,electricity,cable',
        ]);
    }

    protected function makeProviderAndMapping(float $balance = 500000.0): array
    {
        $provider = $this->makeBillProvider($balance);
        $mapping  = AccountGlMapping::create([
            'product_type' => 'bills_payment',
            'product_id'   => $provider->id,
            'control_gl'   => 9999,
            'company_id'   => 1,
            'branch_id'    => 1,
        ]);
        return [$provider, $mapping];
    }

    // sendBotMessage() removed — the /api/bot/message route moved to the
    // rexmobileapp backend. In-app bot flow tests drive actions via makeContext().
}
