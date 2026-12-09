<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\User;
use App\Services\GlIntegrity\GlIntegrityService;
use App\Services\Notifications\NotificationSocketService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class EndOfDayCompletionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;
    public int $tries = 1;

    protected int $companyId;
    protected string $businessDate;
    protected string $startedAt;

    public function __construct(int $companyId, string $businessDate, string $startedAt)
    {
        $this->companyId   = $companyId;
        $this->businessDate = $businessDate;
        $this->startedAt   = $startedAt;
    }

    public function handle(): void
    {

        Log::info("EndOfDayCompletionJob: started for company_id={$this->companyId}, business_date={$this->businessDate}");

        $company = Company::withoutGlobalScopes()->find($this->companyId);
        if (!$company) {
            Log::error("EndOfDayCompletionJob: company_id={$this->companyId} not found — business date NOT advanced.");
            return;
        }

        $businessDate    = Carbon::parse($this->businessDate);
        $nextBusinessDate = $businessDate->copy()->addDay();

        $company->update([
            'is_business_open' => true,
            'business_date'    => $nextBusinessDate->toDateString(),
        ]);

        $endedAt         = now();
        $durationSeconds = (int) Carbon::parse($this->startedAt)->diffInSeconds($endedAt, true);
        $durationMins    = intdiv($durationSeconds, 60);
        $durationSecs    = $durationSeconds % 60;
        $durationHuman   = "{$durationMins}mins:{$durationSecs}secs";

        Log::info("EndOfDayCompletionJob: EOD complete for {$company->company_name} (company_id={$this->companyId})", [
            'previous_date' => $businessDate->toDateString(),
            'new_date'      => $nextBusinessDate->toDateString(),
            'duration'      => $durationHuman,
        ]);

        $user    = $company->user_id ? User::find($company->user_id) : null;
        $message = "EOD completed for {$company->company_name}. New business date: {$nextBusinessDate->toDateString()}. Duration: {$durationHuman}.";

        $integrity = $this->integrityExceptions();
        if ($integrity) {
            $message .= " GL integrity: {$integrity->new_findings_count} new exception(s) — run #{$integrity->id} ({$integrity->status}).";
            Log::warning("EndOfDayCompletionJob: EOD completed with GL integrity exceptions for company_id={$this->companyId}", [
                'run_id'       => $integrity->id,
                'status'       => $integrity->status,
                'new_findings' => $integrity->new_findings_count,
            ]);
        }

        // Socket popup — EOD completed
        if ($user) {
            try {
                app(NotificationSocketService::class)->emit(
                    'eod-completed',
                    [
                        'success'           => true,
                        'message'           => $integrity
                            ? "EOD completed with {$integrity->new_findings_count} GL integrity exception(s) for {$company->company_name}."
                            : "EOD completed successfully for {$company->company_name}.",
                        'new_business_date' => $nextBusinessDate->toDateString(),
                        'duration'          => $durationHuman,
                        'integrity_run_id'  => $integrity->id ?? null,
                        'user_id'           => $user->id,
                    ],
                    'admin-user-' . $user->id,
                );
            } catch (\Throwable $e) {
                Log::warning("EndOfDayCompletionJob: socket notify failed", ['error' => $e->getMessage()]);
            }
        }

        // Email notification (queued — non-blocking)
        if ($user && $user->email) {
            $subject = $integrity
                ? "EOD Completed with exceptions - {$company->company_name}"
                : "EOD Completed - {$company->company_name}";
            $content = "<p>EOD completed for <strong>{$company->company_name}</strong>.</p>"
                . "<p>Previous business date: {$businessDate->toDateString()}</p>"
                . "<p>New business date: {$nextBusinessDate->toDateString()}</p>"
                . "<p>Started at: {$this->startedAt}</p>"
                . "<p>Completed at: {$endedAt->toDateTimeString()}</p>"
                . "<p>Duration: {$durationHuman}</p>"
                . ($integrity
                    ? "<p><strong>GL integrity: {$integrity->new_findings_count} new exception(s)</strong> (run #{$integrity->id}, {$integrity->status}). "
                        . "Review with <code>php artisan gl:integrity-check --run={$integrity->id}</code>.</p>"
                    : '');
            tribearcSendMail($subject, $content, $user->email);
        }
    }

    /** Today's EOD integrity run, when it did not pass; null when it passed, was skipped or the tables are missing. */
    private function integrityExceptions(): ?object
    {
        try {
            if (! Schema::hasTable('gl_integrity_runs')) {
                return null;
            }

            $run = DB::table('gl_integrity_runs')
                ->where('company_id', $this->companyId)
                ->where('business_date', $this->businessDate)
                ->where('trigger', 'eod')
                ->orderByDesc('id')
                ->first();

            return $run && $run->status !== GlIntegrityService::STATUS_PASSED ? $run : null;
        } catch (\Throwable $e) {
            Log::warning('EndOfDayCompletionJob: could not read GL integrity run', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error("EndOfDayCompletionJob: failed for company_id={$this->companyId}", [
            'error' => $e->getMessage(),
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
        ]);
    }
}
