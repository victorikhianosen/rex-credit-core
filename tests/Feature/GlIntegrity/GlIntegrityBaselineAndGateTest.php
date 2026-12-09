<?php

namespace Tests\Feature\GlIntegrity;

use App\Jobs\EndOfDayCompletionJob;
use App\Jobs\EndOfDayJob;
use App\Jobs\ProcessLoanEodJob;
use App\Jobs\RunGlIntegrityCheckJob;
use App\Services\GlIntegrity\Checks\IntegrityCheck;
use App\Services\GlIntegrity\Checks\UnbalancedBatchCheck;
use App\Services\GlIntegrity\GlIntegrityService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Group;

/**
 * Baseline (accepted breaks stop being "new"), the EOD stage in its three
 * modes, the artisan command, and the "completed with exceptions" notice.
 */
#[Group('money')]
class GlIntegrityBaselineAndGateTest extends GlIntegrityTestCase
{
    private function breakTheBooks(float $amount = 100): void
    {
        $this->journal(['batch_ref' => 'ONE-SIDED', 'coa_id' => $this->tenant->gl['10100001'], 'debit_amount' => $amount]);
    }

    private function eodRuns()
    {
        return DB::table('gl_integrity_runs')->where('company_id', $this->tenant->companyId)->where('trigger', 'eod')->get();
    }

    public function test_accepted_findings_stop_being_new_until_their_amount_changes(): void
    {
        $this->breakTheBooks(100);
        $service = app(GlIntegrityService::class);

        $first = $this->runChecks();
        $this->assertSame(GlIntegrityService::STATUS_EXCEPTIONS, $first->status);
        $this->assertSame(2, (int) $first->new_findings_count); // the batch, and the TB it unbalances

        $this->assertSame(2, $service->acceptBaseline($first->id, 'tester', 'pre-existing'));

        $second = $this->runChecks();
        $this->assertSame(GlIntegrityService::STATUS_PASSED, $second->status);
        $this->assertSame(2, (int) $second->findings_count);
        $this->assertSame(0, (int) $second->new_findings_count);
        $this->assertTrue($this->findings($second)->every(fn ($f) => ! $f->is_new));

        // The same break grows: it is a new break.
        $this->journal(['batch_ref' => 'ONE-SIDED', 'coa_id' => $this->tenant->gl['10100001'], 'debit_amount' => 1]);
        $third = $this->runChecks();
        $this->assertSame(GlIntegrityService::STATUS_EXCEPTIONS, $third->status);
        $this->assertSame(2, (int) $third->new_findings_count);
    }

    public function test_a_baseline_belongs_to_its_company(): void
    {
        $this->breakTheBooks();
        app(GlIntegrityService::class)->acceptBaseline($this->runChecks()->id);

        $this->assertSame(2, DB::table('gl_integrity_baseline')->where('company_id', $this->tenant->companyId)->count());
        $this->assertSame(0, DB::table('gl_integrity_baseline')->where('company_id', '<>', $this->tenant->companyId)->count());
    }

    public function test_report_mode_records_findings_and_never_blocks_eod(): void
    {
        config(['eod.gl_integrity.mode' => 'report']);
        $this->breakTheBooks();

        (new RunGlIntegrityCheckJob($this->tenant->companyId, $this->tenant->businessDate))->handle(app(GlIntegrityService::class));

        $run = $this->eodRuns()->sole();
        $this->assertSame(GlIntegrityService::STATUS_EXCEPTIONS, $run->status);
        $this->assertSame('report', $run->mode);
        $this->assertSame($this->tenant->businessDate, $run->business_date);
    }

    public function test_report_mode_swallows_a_check_that_crashes(): void
    {
        config(['eod.gl_integrity.mode' => 'report']);
        $this->app->bind(UnbalancedBatchCheck::class, fn () => new class implements IntegrityCheck {
            public function code(): string { return 'unbalanced_batch'; }
            public function run(int $companyId, string $asOfDate): iterable { throw new \RuntimeException('boom'); }
        });

        (new RunGlIntegrityCheckJob($this->tenant->companyId, $this->tenant->businessDate))->handle(app(GlIntegrityService::class));

        $run = $this->eodRuns()->sole();
        $this->assertSame(GlIntegrityService::STATUS_ERROR, $run->status);
        $this->assertStringContainsString('unbalanced_batch: boom', $run->error);
    }

    public function test_gate_mode_stops_eod_on_a_new_finding(): void
    {
        config(['eod.gl_integrity.mode' => 'gate']);
        $this->breakTheBooks();

        try {
            (new RunGlIntegrityCheckJob($this->tenant->companyId, $this->tenant->businessDate))->handle(app(GlIntegrityService::class));
            $this->fail('The gate should have stopped EOD.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('business date not advanced', $e->getMessage());
        }

        $this->assertSame('gate', $this->eodRuns()->sole()->mode);
    }

    public function test_gate_mode_lets_eod_through_once_the_breaks_are_accepted(): void
    {
        config(['eod.gl_integrity.mode' => 'gate']);
        $this->breakTheBooks();
        app(GlIntegrityService::class)->acceptBaseline($this->runChecks()->id, 'tester', 'reviewed');

        (new RunGlIntegrityCheckJob($this->tenant->companyId, $this->tenant->businessDate))->handle(app(GlIntegrityService::class));

        $this->assertSame(GlIntegrityService::STATUS_PASSED, $this->eodRuns()->sole()->status);
    }

    public function test_gate_mode_stops_eod_when_a_check_crashes(): void
    {
        config(['eod.gl_integrity.mode' => 'gate']);
        $this->app->bind(UnbalancedBatchCheck::class, fn () => new class implements IntegrityCheck {
            public function code(): string { return 'unbalanced_batch'; }
            public function run(int $companyId, string $asOfDate): iterable { throw new \RuntimeException('boom'); }
        });

        $this->expectException(\RuntimeException::class);
        (new RunGlIntegrityCheckJob($this->tenant->companyId, $this->tenant->businessDate))->handle(app(GlIntegrityService::class));
    }

    public function test_off_mode_does_nothing(): void
    {
        config(['eod.gl_integrity.mode' => 'off']);
        $this->breakTheBooks();

        (new RunGlIntegrityCheckJob($this->tenant->companyId, $this->tenant->businessDate))->handle(app(GlIntegrityService::class));

        $this->assertCount(0, $this->eodRuns());
    }

    public function test_eod_runs_the_integrity_stage_after_the_gl_snapshot_and_right_before_completion(): void
    {
        Bus::fake();

        (new EndOfDayJob($this->tenant->companyId))->handle();

        $loanStage = null;
        Bus::assertChained([
            \App\Jobs\BackupFactoryResetJob::class,
            \App\Jobs\ProcessSavingsAccrualsJob::class,
            function (ProcessLoanEodJob $job) use (&$loanStage) {
                $loanStage = $job;

                return true;
            },
        ]);

        $tail = array_map('get_class', (fn () => $this->tailChain)->call($loanStage));
        $integrity = array_search(RunGlIntegrityCheckJob::class, $tail, true);

        $this->assertNotFalse($integrity, 'RunGlIntegrityCheckJob is not in the EOD tail chain');
        $this->assertSame(EndOfDayCompletionJob::class, $tail[$integrity + 1]);
        $this->assertGreaterThan(array_search(\App\Jobs\CaptureGlDailyBalanceSnapshotJob::class, $tail, true), $integrity);
    }

    public function test_eod_completion_advances_the_date_and_reports_the_exceptions(): void
    {
        config(['eod.gl_integrity.mode' => 'report']);
        $this->breakTheBooks();
        (new RunGlIntegrityCheckJob($this->tenant->companyId, $this->tenant->businessDate))->handle(app(GlIntegrityService::class));
        Log::spy();

        (new EndOfDayCompletionJob($this->tenant->companyId, $this->tenant->businessDate, now()->toDateTimeString()))->handle();

        $this->assertSame(
            Carbon::parse($this->tenant->businessDate)->addDay()->toDateString(),
            DB::table('companies')->where('id', $this->tenant->companyId)->value('business_date')
        );
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context = []) => str_contains($message, 'completed with GL integrity exceptions')
            && $context['new_findings'] === 2)->once();
    }

    public function test_command_fails_on_new_findings_then_passes_after_accepting_them(): void
    {
        $this->breakTheBooks();
        $company = (string) $this->tenant->companyId;

        $this->artisan('gl:integrity-check', ['--company' => [$company], '--date' => $this->tenant->businessDate])
            ->expectsOutputToContain('EXCEPTIONS')
            ->assertExitCode(1);

        $this->artisan('gl:integrity-check', ['--company' => [$company], '--date' => $this->tenant->businessDate, '--accept-baseline' => true, '--reason' => 'reviewed'])
            ->expectsOutputToContain('Accepted 2 finding(s)')
            ->assertExitCode(0);

        $this->assertSame('reviewed', DB::table('gl_integrity_baseline')->where('company_id', $company)->value('reason'));

        $this->artisan('gl:integrity-check', ['--company' => [$company], '--date' => $this->tenant->businessDate])
            ->expectsOutputToContain('PASSED')
            ->assertExitCode(0);
    }

    public function test_command_shows_a_stored_run(): void
    {
        $this->breakTheBooks(42);
        $run = $this->runChecks();

        $this->artisan('gl:integrity-check', ['--run' => $run->id])
            ->expectsOutputToContain("Run #{$run->id}")
            ->expectsOutputToContain('ONE-SIDED')
            ->assertExitCode(1);
    }
}
