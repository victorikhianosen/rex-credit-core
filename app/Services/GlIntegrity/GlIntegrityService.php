<?php

namespace App\Services\GlIntegrity;

use App\Services\GlIntegrity\Checks\ControlGlBalanceCheck;
use App\Services\GlIntegrity\Checks\CrossCompanyPostingCheck;
use App\Services\GlIntegrity\Checks\DeletedSavingsResidueCheck;
use App\Services\GlIntegrity\Checks\DepositPrincipalParityCheck;
use App\Services\GlIntegrity\Checks\GlMappingIntegrityCheck;
use App\Services\GlIntegrity\Checks\GlSnapshotDriftCheck;
use App\Services\GlIntegrity\Checks\IntegrityCheck;
use App\Services\GlIntegrity\Checks\SavingsStatementParityCheck;
use App\Services\GlIntegrity\Checks\TrialBalanceCheck;
use App\Services\GlIntegrity\Checks\UnbalancedBatchCheck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Runs every integrity check for one company, stores the run and its
 * findings, and marks each finding new or already accepted (baseline).
 *
 * Run status:
 *   passed     — no finding outside the accepted baseline
 *   exceptions — at least one new finding
 *   error      — a check could not run (its error is stored on the run)
 *
 * Only reads the ledger; writes go to the gl_integrity_* tables.
 */
final class GlIntegrityService
{
    public const STATUS_PASSED = 'passed';
    public const STATUS_EXCEPTIONS = 'exceptions';
    public const STATUS_ERROR = 'error';

    /** @var list<class-string<IntegrityCheck>> */
    public const CHECKS = [
        UnbalancedBatchCheck::class,
        TrialBalanceCheck::class,
        CrossCompanyPostingCheck::class,
        GlSnapshotDriftCheck::class,
        SavingsStatementParityCheck::class,
        ControlGlBalanceCheck::class,
        DepositPrincipalParityCheck::class,
        DeletedSavingsResidueCheck::class,
        GlMappingIntegrityCheck::class,
    ];

    public function run(int $companyId, string $asOfDate, string $trigger = 'manual', string $mode = 'report'): object
    {
        $startedAt = now();
        $runId = DB::table('gl_integrity_runs')->insertGetId([
            'company_id' => $companyId,
            'business_date' => $asOfDate,
            'trigger' => $trigger,
            'mode' => $mode,
            'status' => 'running',
            'started_at' => $startedAt,
            'created_at' => $startedAt,
            'updated_at' => $startedAt,
        ]);

        $baseline = DB::table('gl_integrity_baseline')
            ->where('company_id', $companyId)
            ->pluck('fingerprint')
            ->flip();

        $maxStored = max(1, (int) config('eod.gl_integrity.max_findings_per_check', 500));
        $summary = [];
        $errors = [];
        $total = 0;
        $totalNew = 0;

        foreach (self::CHECKS as $class) {
            /** @var IntegrityCheck $check */
            $check = app($class);
            $code = $check->code();

            try {
                $findings = is_array($found = $check->run($companyId, $asOfDate)) ? $found : iterator_to_array($found, false);
            } catch (\Throwable $e) {
                Log::error("GlIntegrityService: check {$code} failed for company_id={$companyId}", ['error' => $e->getMessage()]);
                $errors[] = "{$code}: {$e->getMessage()}";
                $summary[$code] = ['error' => $e->getMessage()];
                continue;
            }

            $rows = [];
            $newCount = 0;
            $amount = 0.0;
            foreach ($findings as $finding) {
                $fingerprint = $finding->fingerprint();
                $isNew = ! $baseline->has($fingerprint);
                $newCount += $isNew ? 1 : 0;
                $amount += abs($finding->difference);

                if (count($rows) < $maxStored) {
                    $rows[] = [
                        'run_id' => $runId,
                        'company_id' => $companyId,
                        'check_code' => $code,
                        'subject_type' => $finding->subjectType,
                        'subject_id' => $finding->subjectId,
                        'subject_ref' => $finding->subjectRef === null ? null : mb_substr($finding->subjectRef, 0, 191),
                        'coa_id' => $finding->coaId,
                        'expected' => $finding->expected,
                        'actual' => $finding->actual,
                        'difference' => $finding->difference,
                        'details' => empty($finding->details) ? null : json_encode($finding->details),
                        'fingerprint' => $fingerprint,
                        'is_new' => $isNew,
                        'created_at' => now(),
                    ];
                }
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('gl_integrity_findings')->insert($chunk);
            }

            $summary[$code] = [
                'findings' => count($findings),
                'new' => $newCount,
                'stored' => count($rows),
                'abs_difference' => round($amount, 2),
            ];
            $total += count($findings);
            $totalNew += $newCount;
        }

        $status = ! empty($errors) ? self::STATUS_ERROR
            : ($totalNew > 0 ? self::STATUS_EXCEPTIONS : self::STATUS_PASSED);

        DB::table('gl_integrity_runs')->where('id', $runId)->update([
            'status' => $status,
            'checks' => json_encode($summary),
            'findings_count' => $total,
            'new_findings_count' => $totalNew,
            'error' => empty($errors) ? null : implode("\n", $errors),
            'finished_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('gl_integrity_runs')->where('id', $runId)->first();
    }

    /**
     * Accept every finding of a run into the company's baseline, so later runs
     * stop reporting them as new. A break whose amount later changes gets a new
     * fingerprint and is reported again.
     *
     * Only findings that were stored are accepted; raise
     * eod.gl_integrity.max_findings_per_check if a check had more.
     */
    public function acceptBaseline(int $runId, ?string $acceptedBy = null, ?string $reason = null): int
    {
        $run = DB::table('gl_integrity_runs')->where('id', $runId)->first();
        if (! $run) {
            throw new \InvalidArgumentException("GL integrity run #{$runId} not found.");
        }

        $accepted = 0;
        DB::table('gl_integrity_findings')
            ->where('run_id', $runId)
            ->where('is_new', true)
            ->orderBy('id')
            ->chunkById(500, function ($findings) use ($run, $acceptedBy, $reason, &$accepted) {
                $rows = $findings->unique('fingerprint')->map(fn ($f) => [
                    'company_id' => $run->company_id,
                    'fingerprint' => $f->fingerprint,
                    'check_code' => $f->check_code,
                    'accepted_by' => $acceptedBy,
                    'reason' => $reason === null ? null : mb_substr($reason, 0, 500),
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->values()->all();

                $accepted += DB::table('gl_integrity_baseline')->insertOrIgnore($rows);
            });

        return $accepted;
    }
}
