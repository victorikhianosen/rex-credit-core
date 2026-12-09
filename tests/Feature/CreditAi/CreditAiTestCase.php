<?php

namespace Tests\Feature\CreditAi;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Fixtures for the credit AI tests: a tenant, loan applications, loans with
 * repayment history, and a fake OpenRouter that answers in sequence. No test
 * reaches a real model, bureau or bank.
 */
abstract class CreditAiTestCase extends TestCase
{
    use RefreshesTestDatabase;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'credit_ai.enabled' => true,
            'credit_ai.openrouter.key' => 'test-key',
            'credit_ai.routing.retry_sleep_ms' => 0,
            'credit_ai.routing.strategy' => 'best_value',
        ]);
        $this->tenant = Tenant::create();
        $this->actingAs($this->tenant->user);
    }

    /** A statement analytics summary like BankStatementAnalyticsService produces. */
    protected function statement(float $avgMonthly = 6_000_000): array
    {
        return [
            'net_monthly_deposits' => [
                'average_monthly_turnover' => $avgMonthly,
                'total_over_period' => $avgMonthly * 6,
                'months' => array_map(fn ($m) => ['month' => "2026-0{$m}", 'total' => $avgMonthly * (0.9 + $m / 50), 'count' => 40], range(1, 6)),
            ],
            'loan_disbursements' => [],
            'returned_cheques' => ['total_value' => 0, 'count' => 0, 'transactions' => []],
            'account_sweep_details' => [],
        ];
    }

    protected function application(array $overrides = []): int
    {
        return DB::table('loan_applications')->insertGetId(array_merge([
            'first_name' => 'ACME TRADING',
            'last_name' => 'LIMITED',
            'company_id' => $this->tenant->companyId,
            'branch_id' => $this->tenant->branchId,
            'borrower_id' => $this->tenant->borrower(),
            'loan_amount' => 5_000_000,
            'tenor' => 3,
            'loan_type' => 'LPO Financing',
            'purpose' => 'Working capital for Lafarge LPO',
            'status' => 'pending',
            'data' => json_encode(['industry' => 'Construction supplies']),
            'bank_statement_summary' => json_encode($this->statement()),
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    protected function goodFacts(array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'Acme Trading Limited',
            'rc_number' => 'RC123456',
            'sector' => 'construction',
            'years_in_business' => 5,
            'financing_type' => 'lpo',
            'contract_counterparties' => ['Lafarge Africa'],
            'contract_items' => [['description' => 'Cement bags', 'counterparty' => 'Lafarge Africa', 'amount' => 8_000_000]],
            'contract_total' => 8_000_000,
            'expected_revenue' => 8_000_000,
            'loan_amount_requested' => 5_000_000,
            'tenor_months' => 3,
            'monthly_rate_pct' => 5,
            'collateral_fsv' => 7_000_000,
            'domiciliation_confirmed' => true,
            'running_liabilities_rex' => 0,
            'bureau_open_facilities' => 1,
            'bureau_delinquent_facilities' => 0,
        ], $overrides);
    }

    /** An OpenRouter chat completion body. */
    protected function reply(string $content, string $model = 'openai/gpt-4o', float $cost = 0.01): array
    {
        return [
            'id' => 'gen-'.Str::random(8),
            'model' => $model,
            'choices' => [['message' => ['role' => 'assistant', 'content' => $content]]],
            'usage' => ['prompt_tokens' => 1000, 'completion_tokens' => 400, 'cost' => $cost],
        ];
    }

    protected function factsReply(array $facts): array
    {
        return $this->reply(json_encode(['facts' => $facts, 'sources' => ['contract_total' => ['source' => 'document:LPO', 'confidence' => 'high']]]), cost: 0.004);
    }

    protected function memoReply(string $recommendation, array $conditions = []): array
    {
        $cp = implode("\n", array_map(fn ($c, $i) => ($i + 1).'. '.$c, $conditions, array_keys($conditions)));

        return $this->reply("## 1. DESCRIPTION OF OBLIGOR\nAcme Trading Limited supplies cement.\n\n## 11. RECOMMENDATION\n**{$recommendation}**\n\n**Conditions Precedent to Disbursement**\n{$cp}\n\n```json\n"
            .json_encode(['recommendation' => $recommendation, 'strengths' => ['Strong counterparty'], 'key_risks' => ['Payment delay'], 'conditions_precedent' => $conditions, 'data_gaps' => [], 'analyst_disagrees' => false])
            ."\n```", cost: 0.02);
    }

    private ?\Illuminate\Http\Client\ResponseSequence $openRouter = null;

    /**
     * Fake OpenRouter: each call gets the next reply (an int is an HTTP error
     * status). Calling it again appends to the same queue — a second
     * Http::fake for the same URL would never be reached.
     */
    protected function fakeOpenRouter(array $replies): void
    {
        if ($this->openRouter === null) {
            $this->openRouter = Http::sequence();
            Http::fake(['openrouter.ai/*' => $this->openRouter]);
        }
        foreach ($replies as $reply) {
            is_int($reply) ? $this->openRouter->push(['error' => 'upstream'], $reply) : $this->openRouter->push($reply, 200);
        }
    }

    /** A disbursed loan for an application, with one snapshot per entry in $dpdByMonth. */
    protected function loan(int $applicationId, string $disbursed, array $dpdByMonth = [], string $status = 'Open'): int
    {
        $loanId = DB::table('loans')->insertGetId([
            'loan_account_number' => 'LN'.Str::random(8),
            'application_id' => $applicationId,
            'borrower_id' => DB::table('loan_applications')->where('id', $applicationId)->value('borrower_id') ?? 0,
            'loan_amount' => 1_000_000,
            'last_payment_amount' => 0,
            'disbursement_date' => $disbursed,
            'loan_status_name' => $status,
            'days_past_due' => end($dpdByMonth) ?: 0,
            'company_id' => $this->tenant->companyId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach (array_values($dpdByMonth) as $i => $dpd) {
            DB::table('loan_daily_snapshots')->insert([
                'loan_id' => $loanId,
                'company_id' => $this->tenant->companyId,
                'snapshot_date' => now()->parse($disbursed)->addMonths($i + 1)->toDateString(),
                'days_past_due' => $dpd,
                'loan_status_name' => $status,
                'outstanding_balance' => 500_000,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $loanId;
    }
}
