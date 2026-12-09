<?php

namespace App\Console\Commands\CreditAi;

use App\Services\CreditAi\MonitoringReport;
use Illuminate\Console\Command;

class ReportCommand extends Command
{
    protected $signature = 'credit:report {--company= : Only this company} {--months=12 : Decisions from the last N months} {--json : Print the raw report}';

    protected $description = 'Monthly credit model report: bad rate by grade, Gini, drift, AI agreement and override outcomes';

    public function handle(MonitoringReport $report): int
    {
        $r = $report->build($this->option('company') ? (int) $this->option('company') : null, (int) $this->option('months'));
        if ($this->option('json')) {
            $this->line(json_encode($r, JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }

        $this->info('Model: '.($r['model']['version'] ?? $r['model']['kind']).'  |  Gini on matured: '.($r['gini'] ?? 'n/a').'  |  PSI (drift): '.($r['psi_recent_vs_training'] ?? 'n/a'));
        $this->table(['Grade', 'Assessed', 'Matured', 'Bad', 'Bad rate'], collect($r['by_grade'])->map(fn ($g, $grade) => [
            $grade, $g['assessed'], $g['matured'], $g['bad'], $g['bad_rate'] === null ? '-' : round($g['bad_rate'] * 100, 1).'%',
        ])->values()->all());
        if (! $r['grades_rank_risk']) {
            $this->warn('Bad rates do not rise from grade A to E — the model needs attention.');
        }
        $this->line(sprintf('Decisions %d · approval rate %s · agreement with AI %s',
            $r['decisions'], self::pct($r['approval_rate']), self::pct($r['agreement_rate'])));
        $this->line(sprintf('Approved against AI advice: %d loans, bad rate %s  |  approved in line with AI: %d loans, bad rate %s',
            $r['approved_against_ai']['loans'], self::pct($r['approved_against_ai']['bad_rate']),
            $r['approved_with_ai']['loans'], self::pct($r['approved_with_ai']['bad_rate'])));
        $this->line('Average AI cost per assessment: $'.$r['avg_cost_per_assessment_usd'].' · average section rating: '.($r['avg_section_rating'] ?? 'n/a'));

        return self::SUCCESS;
    }

    private static function pct(?float $v): string
    {
        return $v === null ? 'n/a' : round($v * 100, 1).'%';
    }
}
