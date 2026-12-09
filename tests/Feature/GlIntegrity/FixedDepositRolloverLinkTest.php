<?php

namespace Tests\Feature\GlIntegrity;

use App\Jobs\ProcessFixedDepositEODJob;
use App\Services\GlIntegrity\Checks\DepositPrincipalParityCheck;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * FD EOD rollover: the amount rolled into the new deposit must be posted to
 * the FD control GL linked to the NEW deposit. It used to be linked to the old
 * one — the GL total stayed right, but the matured deposit kept a balance and
 * the new active deposit had none (banker2: deposits #1948–1950, ₦246m).
 */
#[Group('money')]
class FixedDepositRolloverLinkTest extends GlIntegrityTestCase
{
    public static function rolloverOptions(): array
    {
        return [
            'principal with interest' => ['roll_over_with_interest'],
            'principal only' => ['only_principal'],
        ];
    }

    #[DataProvider('rolloverOptions')]
    public function test_rollover_principal_is_linked_to_the_new_deposit(string $option): void
    {
        $borrowerId = $this->tenant->borrower();
        $this->tenant->savings($borrowerId);
        $today = Carbon::parse($this->tenant->businessDate);

        $oldId = $this->fixedDeposit(100000, true, [
            'owner_id' => $borrowerId,
            'start_date' => $today->copy()->subDays(30)->toDateString(),
            'maturity_date' => $today->copy()->addDay()->toDateString(),
            'duration_days' => 31,
            'roll_over_option' => $option,
            'interest_payment_type' => 'end_of_contract',
            'withholding_tax_rate' => 10,
        ]);

        (new ProcessFixedDepositEODJob($this->tenant->companyId))->handle();

        $this->assertSame('matured', DB::table('fixed_deposits')->where('id', $oldId)->value('status'));
        $new = DB::table('fixed_deposits')
            ->where('company_id', $this->tenant->companyId)
            ->where('id', '<>', $oldId)
            ->where('status', 'active')
            ->sole();

        $controlGl = $this->tenant->controlGlFor('Fixed Deposit');
        $netFor = fn (int $depositId) => (float) DB::table('journals')
            ->where('coa_id', $controlGl)->where('link_type', 'FixedDeposit')->where('link_id', $depositId)
            ->selectRaw('COALESCE(SUM(credit_amount), 0) - COALESCE(SUM(debit_amount), 0) AS net')->value('net');

        $this->assertEquals((float) $new->amount, $netFor($new->id), 'The new deposit must carry its principal on the FD control GL');
        $this->assertEquals(0.0, $netFor($oldId), 'The matured deposit must not keep a balance on the FD control GL');

        $run = $this->runChecks();
        $this->assertCount(0, $this->findings($run, DepositPrincipalParityCheck::CODE));
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }
}
