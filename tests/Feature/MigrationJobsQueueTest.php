<?php

namespace Tests\Feature;

use App\Jobs\FinalizeMifosMigrationJob;
use App\Jobs\ProcessBusinessApplicationMigrationJob;
use App\Jobs\ProcessBusinessDirectorsMigrationJob;
use App\Jobs\ProcessMifosDocumentMigrationJob;
use App\Jobs\ProcessMifosFixedDepositMigrationJob;
use App\Jobs\ProcessMifosKycBackfillJob;
use App\Jobs\ProcessMifosMigrationJob;
use App\Jobs\ProcessMifosTransactionMigrationJob;
use App\Jobs\ProcessTargetSavingsMigrationJob;
use App\Jobs\ProcessTerminalSubAccountMigrationJob;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

/**
 * rexmobileapp's worker shares the jobs table and polls `default`, so every migration job
 * must be pinned to the rexcore queue.
 */
class MigrationJobsQueueTest extends TestCase
{
    public function test_every_migration_job_is_on_the_rexcore_queue(): void
    {
        $jobs = [
            new ProcessMifosMigrationJob('f.csv', 1, 'run', 0, 2, 3),
            new FinalizeMifosMigrationJob('run', 1),
            new ProcessMifosKycBackfillJob('a.csv', 'b.csv', 1),
            new ProcessMifosDocumentMigrationJob('f.csv', 1),
            new ProcessBusinessApplicationMigrationJob('f.csv', 1),
            new ProcessTerminalSubAccountMigrationJob('f.csv', 1),
            new ProcessBusinessDirectorsMigrationJob('f.csv', 1),
            new ProcessTargetSavingsMigrationJob('f.csv', 1),
            new ProcessMifosTransactionMigrationJob('f.csv', 1),
            new ProcessMifosFixedDepositMigrationJob('f.csv', 1),
        ];

        $this->assertSame('rexcore', config('queue.migration_queue'));

        foreach ($jobs as $job) {
            $this->assertSame('rexcore', $job->queue, class_basename($job) . ' is not on the rexcore queue');
        }
    }

    public function test_mifos_batch_is_dispatched_on_the_rexcore_queue(): void
    {
        Bus::fake();

        ProcessMifosMigrationJob::dispatchPasses([[new ProcessMifosMigrationJob('f.csv', 1, 'run', 0, 2, 3)]], 'run', 1);

        Bus::assertBatched(fn ($batch) => $batch->queue() === 'rexcore'
            && $batch->jobs->every(fn ($j) => $j->queue === 'rexcore'));
    }
}
