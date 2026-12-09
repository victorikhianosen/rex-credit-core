<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\Schedule;
use App\Scopes\CompanyScope;
use App\Services\LoanProvisioningReportService;
use App\Traits\CalculatesScheduleDueAmount;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BulkScheduleMergeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, CalculatesScheduleDueAmount;

    public int $timeout = 3600;
    public int $tries   = 1;

    public function __construct(
        protected string $filePath,
        protected int    $companyId,
        protected string $cacheKey,
    ) {}

    public function handle(): void
    {
        DB::reconnect();

        $path = storage_path("app/{$this->filePath}");

        if (!file_exists($path)) {
            Cache::put($this->cacheKey, [
                'status'  => 'failed',
                'message' => 'Uploaded file not found on server.',
                'rows'    => [],
            ], now()->addHours(2));
            return;
        }

        $file = fopen($path, 'r');

        $rawHeaders = fgetcsv($file);
        if ($rawHeaders === false) {
            fclose($file);
            Cache::put($this->cacheKey, [
                'status'  => 'failed',
                'message' => 'Empty or invalid CSV file.',
                'rows'    => [],
            ], now()->addHours(2));
            return;
        }

        $headers  = array_map(fn($h) => strtolower(trim((string) $h)), $rawHeaders);
        $loanCol  = array_search('loan_account_number', $headers, true);
        $dateCol  = array_search('repayment_start_date', $headers, true);

        if ($loanCol === false || $dateCol === false) {
            fclose($file);
            Cache::put($this->cacheKey, [
                'status'  => 'failed',
                'message' => 'CSV must have columns: loan_account_number, repayment_start_date',
                'rows'    => [],
            ], now()->addHours(2));
            return;
        }

        $results       = [];
        $mergedLoanIds = [];

        while (($row = fgetcsv($file, 1000, ',')) !== false) {
            $accountNumber = trim((string) ($row[$loanCol] ?? ''));
            $rawDate       = trim((string) ($row[$dateCol] ?? ''));

            if ($accountNumber === '' || $rawDate === '') {
                $results[] = ['account' => $accountNumber ?: '(blank)', 'status' => 'skipped', 'reason' => 'Missing loan_account_number or repayment_start_date'];
                continue;
            }

            try {
                $startDate = Carbon::parse($rawDate)->startOfDay();
            } catch (\Throwable) {
                $results[] = ['account' => $accountNumber, 'status' => 'error', 'reason' => "Invalid date: $rawDate"];
                continue;
            }

            $loan = Loan::withoutGlobalScope(CompanyScope::class)
                ->with('schedules')
                ->where('loan_account_number', $accountNumber)
                ->where('company_id', $this->companyId)
                ->first();

            if (!$loan) {
                $results[] = ['account' => $accountNumber, 'status' => 'error', 'reason' => 'Loan not found'];
                continue;
            }

            $allSchedules = $loan->schedules->sortBy('repayment_date')->values();

            if ($allSchedules->isEmpty()) {
                $results[] = ['account' => $accountNumber, 'status' => 'skipped', 'reason' => 'No schedules on this loan'];
                continue;
            }

            // Target: last installment (highest repayment_date), regardless of start date
            $target = $allSchedules->sortByDesc('repayment_date')->first();

            if (strtolower((string) $target->status) === 'completed') {
                $results[] = ['account' => $accountNumber, 'status' => 'error', 'reason' => 'Last schedule is already completed — cannot merge into it'];
                continue;
            }

            // Sources: all schedules (any status) before start date, excluding the target
            $sources = $allSchedules->filter(
                fn($s) => Carbon::parse($s->repayment_date)->lt($startDate) && $s->id !== $target->id
            )->values();

            if ($sources->isEmpty()) {
                $results[] = ['account' => $accountNumber, 'status' => 'skipped', 'reason' => 'No schedules before the repayment start date to merge'];
                continue;
            }

            // Live schedules: on/after start date, excluding the target
            $live = $allSchedules->filter(
                fn($s) => !Carbon::parse($s->repayment_date)->lt($startDate) && $s->id !== $target->id
            )->values();

            $canonicalTotalInterest = round(
                (float) Schedule::where('loan_id', $loan->id)->sum('interest_repayment'), 2
            );

            $loanPrincipal    = round((float) $loan->loan_amount, 2);
            $livePrincipalSum = round((float) $live->sum('loan_amount'), 2);
            $liveInterestSum  = round((float) $live->sum('interest_repayment'), 2);

            // Subtractive: target absorbs whatever is left after live schedules
            $correctTargetPrincipal = round($loanPrincipal - $livePrincipalSum, 2);
            $correctTargetInterest  = round($canonicalTotalInterest - $liveInterestSum, 2);

            $mergeError = null;
            try {
                DB::transaction(function () use (
                    $sources, $target, $loan,
                    $correctTargetPrincipal, $correctTargetInterest,
                    $loanPrincipal, &$mergeError
                ): void {
                    $target->loan_amount        = $correctTargetPrincipal;
                    $target->interest_repayment = $correctTargetInterest;
                    $target->due_amount         = $this->calculateScheduleDueAmount($target);
                    $target->save();

                    foreach ($sources as $source) {
                        $source->loan_amount        = 0;
                        $source->interest_repayment = 0;
                        $source->due_amount         = 0;
                        $source->status             = 'completed';
                        $source->save();
                    }

                    // Recompute running principal_balance in date order
                    $ordered        = Schedule::where('loan_id', $loan->id)->orderBy('repayment_date')->orderBy('id')->get();
                    $totalPrincipal = round((float) $ordered->sum('loan_amount'), 2);
                    $running        = 0.0;
                    foreach ($ordered as $schedule) {
                        $running                     = round($running + (float) $schedule->loan_amount, 2);
                        $schedule->principal_balance = round(max(0, $totalPrincipal - $running), 2);
                        $schedule->save();
                    }

                    // Integrity check
                    $principalAfter = round((float) Schedule::where('loan_id', $loan->id)->sum('loan_amount'), 2);
                    if ($principalAfter !== $loanPrincipal) {
                        $mergeError = sprintf(
                            'Integrity check failed — schedule sum %s ≠ loan_amount %s. Rolled back.',
                            $principalAfter, $loanPrincipal
                        );
                        throw new \RuntimeException($mergeError);
                    }
                });
            } catch (\Throwable $e) {
                $results[] = [
                    'account' => $accountNumber,
                    'status'  => 'error',
                    'reason'  => $mergeError ?? $e->getMessage(),
                ];
                continue;
            }

            $mergedLoanIds[] = $loan->id;

            $results[] = [
                'account'        => $accountNumber,
                'status'         => 'success',
                'reason'         => "Merged {$sources->count()} schedule(s) into last installment (principal set to ₦" . number_format($correctTargetPrincipal, 2) . ')',
                'sources_merged' => $sources->count(),
            ];
        }

        fclose($file);
        Storage::delete($this->filePath);

        if (!empty($mergedLoanIds)) {
            try {
                app(LoanProvisioningReportService::class)->getComputedMap($this->companyId, true, true);
            } catch (\Throwable $e) {
                Log::warning('BulkScheduleMergeJob: provisioning refresh failed — ' . $e->getMessage());
            }
        }

        Cache::put($this->cacheKey, [
            'status' => 'done',
            'rows'   => $results,
        ], now()->addHours(2));
    }
}
