<?php

namespace Tests\Unit;

use App\Services\Sls\BalanceEnquiryService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * SLS balance enquiry → integer kobo. Sub-kobo precision is dropped, not rounded, and
 * available/current count as equal when they differ by less than one kobo, so extra decimals
 * on one side don't fail the check the Mifos migration relies on.
 */
class BalanceEnquiryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.sls_esb.token' => 'test-token',
            'services.sls_esb.base_url' => 'https://sls.test',
        ]);
    }

    private function enquire($available, $current): array
    {
        Http::fake(['sls.test/*' => Http::response([
            'balance' => ['availableBalance' => $available, 'currentBalance' => $current],
        ])]);

        return app(BalanceEnquiryService::class)->fetchMany(['1234567890'])['1234567890'];
    }

    public function test_half_kobo_on_available_balance_is_not_a_mismatch(): void
    {
        $result = $this->enquire(387.255, 387.25);

        $this->assertSame('ok', $result['status']);
        $this->assertSame(38725, $result['available_kobo']);
        $this->assertSame(38725, $result['current_kobo']);
    }

    public function test_sub_kobo_is_truncated_never_rounded_up(): void
    {
        $result = $this->enquire(100.999, 100.999);

        $this->assertSame('ok', $result['status']);
        $this->assertSame(10099, $result['available_kobo']);
    }

    public function test_float_noise_does_not_lose_a_kobo(): void
    {
        // 0.29 * 100 is 28.999… as a float — plain truncation would read 28.
        $this->assertSame(29, $this->enquire(0.29, 0.29)['available_kobo']);
    }

    public function test_numeric_string_balances_are_accepted(): void
    {
        $result = $this->enquire('387.255', '387.25');

        $this->assertSame('ok', $result['status']);
        $this->assertSame(38725, $result['current_kobo']);
    }

    public function test_a_real_whole_kobo_difference_is_still_a_mismatch(): void
    {
        $result = $this->enquire(387.24, 387.25);

        $this->assertSame('mismatch', $result['status']);
        $this->assertSame(38724, $result['available_kobo']);
        $this->assertSame(38725, $result['current_kobo']);
    }

    public function test_available_that_rounds_up_to_current_is_not_a_mismatch(): void
    {
        $result = $this->enquire(1337585.605226, 1337585.61);

        $this->assertSame('ok', $result['status']);
        $this->assertSame(133758561, $result['current_kobo']);
    }

    /** One request per test: Http::fake() keeps the first stub registered for a URL. */
    #[\PHPUnit\Framework\Attributes\DataProvider('kobo_boundary_pairs')]
    public function test_difference_under_a_kobo_is_ok_but_a_kobo_or_more_is_not(float $available, float $current, string $status): void
    {
        $this->assertSame($status, $this->enquire($available, $current)['status']);
    }

    public static function kobo_boundary_pairs(): array
    {
        return [
            'available above, under a kobo' => [387.254, 387.25, 'ok'],
            'available below, under a kobo' => [387.245, 387.25, 'ok'],
            'exactly a kobo above' => [387.26, 387.25, 'mismatch'],
            'a hair over a kobo below' => [387.2399, 387.25, 'mismatch'],
        ];
    }
}
