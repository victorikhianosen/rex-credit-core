<?php

namespace App\Console\Commands;

use App\Services\GlIntegrity\GlIntegrityService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Run the GL integrity checks on demand, show a stored run, or accept a run's
 * findings into the baseline.
 *
 *   php artisan gl:integrity-check --company=7
 *   php artisan gl:integrity-check --all --date=2026-09-30
 *   php artisan gl:integrity-check --run=42 --show=50
 *   php artisan gl:integrity-check --company=7 --accept-baseline --reason="Pre-existing breaks, reviewed 2026-10-05"
 *
 * Exits non-zero when any run is not "passed", so it can gate a script or CI.
 */
class GlIntegrityCheckCommand extends Command
{
    protected $signature = 'gl:integrity-check
                            {--company=* : Company id (repeatable)}
                            {--all : Every company that has journals}
                            {--date= : As-of date (Y-m-d). Defaults to each company\'s business date}
                            {--run= : Show a stored run instead of running the checks}
                            {--accept-baseline : Accept the new findings of this run (or of --run) into the baseline}
                            {--reason= : Why the findings are accepted (stored with the baseline)}
                            {--show=20 : Findings to list per run}';

    protected $description = 'Check that the GL agrees with itself and with the savings / deposit sub-ledgers';

    public function handle(GlIntegrityService $service): int
    {
        if ($this->option('run')) {
            $run = DB::table('gl_integrity_runs')->where('id', (int) $this->option('run'))->first();
            if (! $run) {
                $this->error('Run not found.');

                return self::FAILURE;
            }
            $this->report($run);
            if ($this->option('accept-baseline')) {
                $this->accept($service, $run);
            }

            return $run->status === GlIntegrityService::STATUS_PASSED ? self::SUCCESS : self::FAILURE;
        }

        $companyIds = $this->option('all')
            ? DB::table('journals')->distinct()->orderBy('company_id')->pluck('company_id')->filter()->map(fn ($id) => (int) $id)->all()
            : array_map('intval', (array) $this->option('company'));

        if (empty($companyIds)) {
            $this->error('Pass --company=<id> (repeatable) or --all.');

            return self::FAILURE;
        }

        $allPassed = true;
        foreach ($companyIds as $companyId) {
            $date = $this->option('date') ?: (business_date($companyId) ?? now()->toDateString());
            $run = $service->run($companyId, (string) $date, 'manual', 'report');
            $this->report($run);

            if ($this->option('accept-baseline')) {
                $this->accept($service, $run);
            } elseif ($run->status !== GlIntegrityService::STATUS_PASSED) {
                $allPassed = false;
            }
        }

        return $allPassed ? self::SUCCESS : self::FAILURE;
    }

    private function report(object $run): void
    {
        $this->newLine();
        $this->line(sprintf(
            '<options=bold>Run #%d — company %d, as of %s: %s</> (%d finding(s), %d new)',
            $run->id, $run->company_id, $run->business_date, strtoupper($run->status), $run->findings_count, $run->new_findings_count
        ));

        $checks = json_decode((string) $run->checks, true) ?: [];
        $this->table(
            ['Check', 'Findings', 'New', 'Σ |difference|', 'Error'],
            collect($checks)->map(fn ($c, $code) => [
                $code,
                $c['findings'] ?? '-',
                $c['new'] ?? '-',
                isset($c['abs_difference']) ? number_format($c['abs_difference'], 2) : '-',
                $c['error'] ?? '',
            ])->values()->all()
        );

        $findings = DB::table('gl_integrity_findings')
            ->where('run_id', $run->id)
            ->orderByDesc('is_new')
            ->orderByRaw('ABS(difference) DESC')
            ->limit(max(0, (int) $this->option('show')))
            ->get();

        if ($findings->isNotEmpty()) {
            $this->table(
                ['New', 'Check', 'Subject', 'GL', 'Expected', 'Actual', 'Difference'],
                $findings->map(fn ($f) => [
                    $f->is_new ? 'yes' : '',
                    $f->check_code,
                    trim("{$f->subject_type} ".($f->subject_id ?? '').' '.($f->subject_ref ?? '')),
                    $f->coa_id ?? '',
                    $f->expected === null ? '' : number_format((float) $f->expected, 2),
                    $f->actual === null ? '' : number_format((float) $f->actual, 2),
                    number_format((float) $f->difference, 2),
                ])->all()
            );
        }
    }

    private function accept(GlIntegrityService $service, object $run): void
    {
        $count = $service->acceptBaseline((int) $run->id, 'cli:'.get_current_user(), $this->option('reason') ?: null);
        $this->info("Accepted {$count} finding(s) of run #{$run->id} into the baseline for company {$run->company_id}.");
    }
}
