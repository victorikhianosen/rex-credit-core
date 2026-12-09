<?php

namespace Tests\Feature\GlIntegrity;

use App\Jobs\ProcessMifosFixedDepositMigrationJob;
use App\Jobs\ProcessTargetSavingsMigrationJob;
use App\Services\GlIntegrity\Checks\DepositPrincipalParityCheck;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Tenant;

/**
 * The migration importers book what they import into the right company's GL:
 *  - Mifos FD migration posts an active deposit's principal (Dr Migration GL,
 *    Cr FD control GL, linked to the deposit) — it used to post none (MIFOS-FD-18);
 *  - Target Savings migration never picks another tenant's product or GL mapping
 *    from a queue worker (it did: company 7's plans posted to company 9's mapping).
 */
#[Group('money')]
class MifosMigrationGlPostingTest extends GlIntegrityTestCase
{
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Both jobs open with DB::reconnect(), which would abandon the test's
        // transaction and commit their writes for real: keep the connection.
        DB::swap(new class(DB::getFacadeRoot()) {
            public function __construct(private $db)
            {
            }

            public function reconnect($name = null)
            {
                return $this->db->connection($name);
            }

            public function __call($method, $arguments)
            {
                return $this->db->{$method}(...$arguments);
            }
        });
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink(storage_path('app/'.$file));
        }
        parent::tearDown();
    }

    private function csv(array $rows): string
    {
        $path = 'gl-integrity-test-'.Str::random(8).'.csv';
        $handle = fopen(storage_path('app/'.$path), 'w');
        fputcsv($handle, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);
        $this->files[] = $path;

        return $path;
    }

    private function mifosRow(string $id, string $sourceAccount, string $status, float $amount): array
    {
        $start = Carbon::parse($this->tenant->businessDate)->subDays(10);

        return [
            'id' => $id,
            'source_account' => $sourceAccount,
            'status' => $status,
            'amount' => (string) $amount,
            'created_date' => $start->toDateString(),
            'maturity_date' => $start->copy()->addDays(90)->toDateString(),
            'interest_rate' => '12',
            'duration' => '90',
            'interest_type' => 'end_of_tenure',
            'rollover' => 'no_rollover',
            'withholding_tax' => '10',
            'interest_accrued' => '0',
            'last_accrued_interest' => '',
        ];
    }

    public function test_mifos_fd_migration_books_the_principal_of_active_deposits_only(): void
    {
        $accountNumber = DB::table('savings')->where('id', $this->tenant->savings($this->tenant->borrower()))->value('account_number');
        $this->app['auth']->forgetGuards(); // run as a queue worker does

        (new ProcessMifosFixedDepositMigrationJob($this->csv([
            $this->mifosRow('18', $accountNumber, 'Active', 520000),
            $this->mifosRow('19', $accountNumber, 'Completed', 300000),
            $this->mifosRow('20', $accountNumber, 'Waiting Approval', 75000),
        ]), $this->tenant->user->id, null, true))->handle();

        $deposits = DB::table('fixed_deposits')->where('company_id', $this->tenant->companyId)->get()->keyBy('fd_account_no');
        $this->assertCount(3, $deposits);

        $active = $deposits['MIFOS-FD-18'];
        $principal = DB::table('journals')->where('link_type', 'FixedDeposit')->where('link_id', $active->id)
            ->where('batch_ref', 'MIFOS-FD-PRINCIPAL-'.$active->id)->get()->keyBy('coa_id');
        $this->assertEquals(520000, (float) $principal[$this->tenant->gl['99999999']]->debit_amount);
        $this->assertEquals(520000, (float) $principal[$this->tenant->controlGlFor('Fixed Deposit')]->credit_amount);

        foreach (['MIFOS-FD-19', 'MIFOS-FD-20'] as $notBooked) {
            $this->assertFalse(DB::table('journals')->where('batch_ref', 'MIFOS-FD-PRINCIPAL-'.$deposits[$notBooked]->id)->exists(), $notBooked);
        }

        $this->assertCount(0, $this->findings($this->runChecks(), DepositPrincipalParityCheck::CODE));
        $this->assertBatchBalanced('MIFOS-FD-PRINCIPAL-'.$active->id);
    }

    public function test_mifos_fd_migration_stops_before_creating_anything_without_a_migration_gl(): void
    {
        DB::table('chart_of_accounts')->where('id', $this->tenant->gl['99999999'])->update(['code' => '99999998']);
        $accountNumber = DB::table('savings')->where('id', $this->tenant->savings($this->tenant->borrower()))->value('account_number');

        (new ProcessMifosFixedDepositMigrationJob($this->csv([
            $this->mifosRow('18', $accountNumber, 'Active', 520000),
        ]), $this->tenant->user->id, null, true))->handle();

        $this->assertSame(0, DB::table('fixed_deposits')->where('company_id', $this->tenant->companyId)->count());
    }

    public function test_target_savings_migration_never_uses_another_tenants_product_or_mapping(): void
    {
        // Our tenant has no target savings product; another tenant does.
        DB::table('savings_products')->where('id', $this->tenant->products['Target Savings'])->update(['account_type' => 'savings']);
        $other = Tenant::create();

        $accountNumber = DB::table('savings')->where('id', $this->tenant->savings($this->tenant->borrower()))->value('account_number');
        // A queue worker has no logged-in user, so CompanyScope filters nothing.
        $this->app['auth']->forgetGuards();
        (new ProcessTargetSavingsMigrationJob($this->csv([[
            'source_account' => $accountNumber,
            'plan_name' => 'Vault',
            'status' => 'Active',
            'account_no' => 'REXVAULT0000000067',
            'created_date' => Carbon::parse($this->tenant->businessDate)->subDays(20)->toDateString(),
            'maturity_date' => Carbon::parse($this->tenant->businessDate)->addDays(100)->toDateString(),
            'total_amount' => '600000',
            'interest_rate' => '10',
            'interest_accrued' => '0',
        ]]), $this->tenant->user->id, null, true))->handle();

        // Stops with "product not found" instead of booking our plan on the other tenant's product and GLs.
        $this->assertSame(0, DB::table('fixed_deposits')->where('company_id', $this->tenant->companyId)->count());
        $this->assertSame(0, DB::table('fixed_deposits')->where('savings_product_id', $other->products['Target Savings'])->count());
        $this->assertSame(0, DB::table('journals')->whereIn('coa_id', array_values($other->gl))->count());
    }
}
