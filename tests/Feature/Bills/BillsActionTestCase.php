<?php

namespace Tests\Feature\Bills;

use App\Models\AccountGlMapping;
use App\Models\BillProvider;
use App\Models\BotConversation;
use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Bills\BillProviderBalanceService;
use App\Services\Bills\BillsService;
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

abstract class BillsActionTestCase extends TestCase
{
    use RefreshesTestDatabase;

    protected static int $borrowerSeq = 0;

    protected function makeBorrower(array $overrides = []): Borrower
    {
        self::$borrowerSeq++;
        $n = self::$borrowerSeq;

        return Borrower::create(array_merge([
            'first_name'      => 'Test',
            'last_name'       => "User{$n}",
            'phone'           => '080' . str_pad($n, 8, '0', STR_PAD_LEFT),
            'email'           => "bills-test-{$n}@example.com",
            'unique_number'   => "BUID{$n}",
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
            'description'     => 'test borrower',
            'loan_officer_id' => 1,
        ], $overrides));
    }

    protected function makeSavings(Borrower $borrower, float $balance = 10000.0): Savings
    {
        return Savings::withoutBalanceGuard(fn () => Savings::create([
            'borrower_id'       => $borrower->id,
            'company_id'        => $borrower->company_id ?? 1,
            'branch_id'         => $borrower->branch_id  ?? 1,
            'account_number'    => '12345' . str_pad($borrower->id, 5, '0', STR_PAD_LEFT),
            'account_name'      => $borrower->first_name . ' ' . $borrower->last_name,
            'savings_product_id'=> 1,
            'available_balance' => $balance,
            'ledger_balance'    => $balance,
            'status'            => 'active',
            'currency'          => 'NGN',
        ]));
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

    protected function makeGlMapping(int $providerId): AccountGlMapping
    {
        return AccountGlMapping::create([
            'product_type' => 'bills_payment',
            'product_id'   => $providerId,
            'control_gl'   => 9999,
            'company_id'   => 1,
            'branch_id'    => 1,
        ]);
    }

    /** Convenience: create provider + mapping together. */
    protected function makeProviderAndMapping(float $balance = 500000.0): array
    {
        $provider = $this->makeBillProvider($balance);
        $mapping  = $this->makeGlMapping($provider->id);
        return [$provider, $mapping];
    }

    protected function makeSession(
        Borrower $borrower,
        array    $pendingData   = [],
        BotState $state         = BotState::Executing,
        string   $pendingAction = '',
    ): BotConversation {
        $session                 = new BotConversation();
        $session->borrower_id    = $borrower->id;
        $session->state          = $state->value;
        $session->pending_data   = $pendingData;
        $session->pending_action = $pendingAction;

        return $session;
    }

    protected function makeContext(
        BotConversation $session,
        BotIntent       $intent     = BotIntent::BuyAirtime,
        string          $identifier = '2348031234567',
        BotChannel      $channel    = BotChannel::WhatsApp,
    ): BotActionContext {
        return new BotActionContext(
            channel:       $channel,
            identifier:    $identifier,
            borrowerId:    $session->borrower_id,
            messageType:   'text',
            text:          'test',
            mediaId:       null,
            session:       $session,
            intent:        $intent,
            intentPayload: [],
        );
    }

    /**
     * Returns a test instance with tenant headers pre-set, so auth:borrower
     * can fire before resolve.tenant blocks with a 400.
     */
    protected function withTenant(int $companyId = 1, int $branchId = 1): static
    {
        return $this->withHeaders([
            'X-Company-ID' => $companyId,
            'X-Branch-ID'  => $branchId,
        ]);
    }

    protected function mockBillsService(string $method, array $response): \Mockery\MockInterface
    {
        return $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive($method)->once()->andReturn($response)
        );
    }

    protected function mockOtpService(): \Mockery\MockInterface
    {
        return $this->mock(OtpService::class, fn ($m) =>
            $m->shouldReceive('generateAndSend')->andReturn(true)
        );
    }

    protected function mockProviderBalance(): \Mockery\MockInterface
    {
        return $this->mock(BillProviderBalanceService::class, fn ($m) =>
            $m->shouldReceive('recordSuccessfulPurchase')->andReturnNull()
        );
    }

    protected function mockResolver(Savings $savings): \Mockery\MockInterface
    {
        return $this->mock(SavingsAccountResolver::class, fn ($m) =>
            $m->shouldReceive('resolveForDebit')->andReturn($savings)
        );
    }

    protected function mockLedger(): \Mockery\MockInterface
    {
        return $this->mock(SavingsLedgerService::class, fn ($m) =>
            $m->shouldReceive('postBatch')->andReturnNull()
        );
    }

    protected function airtimeSuccessResponse(): array
    {
        return [
            'status'          => '2000',
            'response'        => 'Success',
            'message'         => 'Successful transaction',
            'referenceNumber' => 'BP-TEST-AIR-001',
        ];
    }

    protected function dataSuccessResponse(): array
    {
        return [
            'status'          => '2000',
            'response'        => 'Success',
            'message'         => 'Successful transaction',
            'referenceNumber' => 'BP-TEST-DAT-001',
        ];
    }

    protected function cableSuccessResponse(): array
    {
        return [
            'status'          => '2000',
            'response'        => 'Success',
            'message'         => 'Successful transaction',
            'referenceNumber' => 'BP-TEST-CAB-001',
        ];
    }

    protected function electricitySuccessResponse(): array
    {
        return [
            'status'  => 'success',
            'message' => 'Electricity purchase successful',
            'data'    => [
                'transaction_reference' => 'BP-TEST-ELC-001',
                'order_id'              => 'WA-ELC-TEST',
                'token'                 => '1234-5678-9012-3456',
                'units'                 => '12.50',
            ],
        ];
    }

    protected function meterLookupSuccessResponse(): array
    {
        return [
            'status' => 'Success',
            'data'   => [
                'customerName'    => 'Jane Doe',
                'customerAddress' => '5 Eko Street, Lagos',
                'meterNumber'     => '45671234001',
                'minimumAmount'   => 100,
            ],
        ];
    }

    protected function providerFailedResponse(string $msg = 'Transaction failed'): array
    {
        return [
            'status'   => 'error',
            'response' => 'Failed',
            'message'  => $msg,
        ];
    }
}
