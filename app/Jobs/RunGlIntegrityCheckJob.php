<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\User;
use App\Services\GlIntegrity\GlIntegrityService;
use App\Services\Notifications\NotificationSocketService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Last EOD stage before EndOfDayCompletionJob: runs the GL integrity checks
 * for the business date being closed (config eod.gl_integrity.mode).
 *
 *   off    — does nothing
 *   report — stores the run; never fails, so it can never hold EOD back
 *   gate   — throws when the run has new findings or a check errored, which
 *            fails the EOD chain: the business date is not advanced
 */
class RunGlIntegrityCheckJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;
    public int $tries = 1;

    public function __construct(
        protected int $companyId,
        protected string $businessDate,
    ) {
    }

    public function handle(GlIntegrityService $service): void
    {
        $mode = (string) config('eod.gl_integrity.mode', 'report');
        if ($mode === 'off') {
            return;
        }
        $gate = $mode === 'gate';

        try {
            if (! Schema::hasTable('gl_integrity_runs')) {
                throw new \RuntimeException('gl_integrity_* tables are missing — run the migrations.');
            }

            $run = $service->run($this->companyId, $this->businessDate, 'eod', $gate ? 'gate' : 'report');
        } catch (\Throwable $e) {
            Log::error("RunGlIntegrityCheckJob: could not run for company_id={$this->companyId}", ['error' => $e->getMessage()]);
            if ($gate) {
                $this->notifyBlocked("GL integrity checks could not run: {$e->getMessage()}");
                throw $e;
            }

            return;
        }

        if ($run->status === GlIntegrityService::STATUS_PASSED) {
            Log::info("RunGlIntegrityCheckJob: passed for company_id={$this->companyId}, business_date={$this->businessDate}", [
                'run_id' => $run->id,
                'accepted_findings' => $run->findings_count,
            ]);

            return;
        }

        Log::warning("RunGlIntegrityCheckJob: {$run->status} for company_id={$this->companyId}, business_date={$this->businessDate}", [
            'run_id' => $run->id,
            'new_findings' => $run->new_findings_count,
            'findings' => $run->findings_count,
            'error' => $run->error,
        ]);

        if ($gate) {
            $message = sprintf(
                'GL integrity gate: run #%d is "%s" with %d new finding(s) — business date not advanced. Review with: php artisan gl:integrity-check --run=%d',
                $run->id, $run->status, $run->new_findings_count, $run->id
            );
            $this->notifyBlocked($message);

            throw new \RuntimeException($message);
        }
    }

    /**
     * The tail of the EOD chain has no catch handler, so a gate failure here
     * would otherwise only reach the log: tell the company admin the same way
     * EndOfDayJob reports a failed chain.
     */
    private function notifyBlocked(string $message): void
    {
        $company = Company::withoutGlobalScopes()->find($this->companyId);
        $user = $company && $company->user_id ? User::find($company->user_id) : null;
        if (! $user) {
            return;
        }
        $companyName = $company->company_name;

        try {
            app(NotificationSocketService::class)->emit(
                'eod-completed',
                [
                    'success' => false,
                    'message' => "EOD stopped for {$companyName}: {$message}",
                    'new_business_date' => '',
                    'duration' => '',
                    'user_id' => $user->id,
                ],
                'admin-user-'.$user->id,
            );
        } catch (\Throwable $e) {
            Log::warning('RunGlIntegrityCheckJob: socket notify failed', ['error' => $e->getMessage()]);
        }

        if ($user->email) {
            try {
                tribearcSendMail(
                    "EOD STOPPED (GL integrity) - {$companyName}",
                    "<p>EOD for <strong>{$companyName}</strong> ({$this->businessDate}) stopped at the GL integrity gate.</p>"
                        ."<p>{$message}</p>"
                        .'<p>The business date has <strong>not</strong> been advanced. Fix the breaks, or review and accept them '
                        .'(<code>php artisan gl:integrity-check --run=&lt;id&gt; --accept-baseline --reason="…"</code>), then re-run EOD.</p>',
                    $user->email
                );
            } catch (\Throwable $e) {
                Log::warning('RunGlIntegrityCheckJob: email notify failed', ['error' => $e->getMessage()]);
            }
        }
    }
}
