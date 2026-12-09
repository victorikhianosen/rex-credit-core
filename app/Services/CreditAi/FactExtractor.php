<?php

namespace App\Services\CreditAi;

use Illuminate\Support\Facades\Log;

/**
 * Pulls verifiable facts out of the application data, the bureau report and
 * the uploaded documents (LPOs, invoices, valuation reports, offer letters):
 * the inputs every calculation and policy rule needs. One structured LLM call
 * at temperature 0; each fact comes back with where it was found.
 *
 * Officers can correct these facts on the memo page; corrected facts are what
 * the evaluation set measures extraction against.
 */
class FactExtractor
{
    /** fact => [type, description]. type: number | integer | string | boolean | list */
    public const FACTS = [
        'company_name' => ['string', 'Registered name of the obligor'],
        'rc_number' => ['string', 'CAC registration (RC/BN) number'],
        'sector' => ['string', 'Industry / sector, one or two words (e.g. FMCG distribution, construction)'],
        'years_in_business' => ['number', 'Years the business has operated'],
        'financing_type' => ['string', 'lpo, invoice or other'],
        'contract_counterparties' => ['list', 'Names of the companies that issued the LPOs / owe the invoices'],
        'contract_items' => ['list', 'Each LPO or invoice as {"description","counterparty","amount"}'],
        'contract_total' => ['number', 'Total naira value of the LPOs / invoices being financed'],
        'expected_revenue' => ['number', 'Total revenue expected within the tenor from the financed contracts'],
        'loan_amount_requested' => ['number', 'Loan amount requested in naira'],
        'tenor_months' => ['number', 'Tenor in months'],
        'monthly_rate_pct' => ['number', 'Interest rate in % flat per month'],
        'processing_fee_pct' => ['number', 'Processing / management fee in %'],
        'equity_contribution_pct' => ['number', 'Equity contribution required from the obligor in %'],
        'collateral_items' => ['list', 'Each collateral as {"type","description","market_value","fsv"}'],
        'collateral_fsv' => ['number', 'Total forced-sale value of physical collateral in naira'],
        'domiciliation_confirmed' => ['boolean', 'Whether contract proceeds are domiciled / a joint account with RexCredit is confirmed'],
        'running_liabilities_rex' => ['number', 'Outstanding RexCredit liability (principal + interest) in naira'],
        'running_liabilities_other' => ['number', 'Outstanding liabilities with other lenders in naira'],
        'bureau_open_facilities' => ['integer', 'Open credit facilities on the bureau report'],
        'bureau_delinquent_facilities' => ['integer', 'Facilities on the bureau report that are past due, classified or written off'],
        'bureau_total_outstanding' => ['number', 'Total outstanding balance on the bureau report in naira'],
        'guarantors' => ['list', 'Names of personal / corporate guarantors'],
        'reference_letters_verified' => ['boolean', 'Whether reference letters were provided and verified'],
    ];

    public function __construct(private OpenRouterClient $client, private PiiMasker $masker)
    {
    }

    /**
     * @param  array  $applicationData  prepared application data (no document images)
     * @param  array|null  $bureau  credit bureau report
     * @param  array  $documents  document payloads (label, mime, data_url)
     * @return array{facts: array, sources: array, model: ?string, call_id: ?int, cost_usd: ?float}
     */
    public function extract(array $applicationData, ?array $bureau, array $documents, array $context = [], ?array $models = null): array
    {
        $schema = collect(self::FACTS)->map(fn ($f, $k) => "- \"{$k}\" ({$f[0]}): {$f[1]}")->implode("\n");

        $bureauJson = $bureau ? mb_substr(json_encode($this->masker->mask($bureau), JSON_UNESCAPED_SLASHES), 0, 60000) : null;

        $prompt = "Extract the following facts for a credit assessment. Use ONLY what is stated in the application data, the credit bureau report or the attached documents. Never estimate: if a fact is not stated, return null.\n\n"
            ."FACTS:\n{$schema}\n\n"
            ."Return a JSON object: {\"facts\": {<fact>: <value or null>}, \"sources\": {<fact>: {\"source\": \"application_data\" | \"bureau\" | \"document:<document label>\", \"confidence\": \"high\" | \"medium\" | \"low\"}}}.\n"
            ."Naira amounts are plain numbers (no symbols, no commas). Percentages are numbers (5 means 5%).\n\n"
            ."APPLICATION DATA:\n".json_encode($this->masker->mask($applicationData), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            .($bureauJson ? "\n\nCREDIT BUREAU REPORT (".($bureau['source'] ?? 'bureau')."):\n".$bureauJson : "\n\nCREDIT BUREAU REPORT: not available")
            ."\n\nATTACHED DOCUMENTS: ".(empty($documents) ? 'none' : collect($documents)->pluck('label')->implode(', '));

        $content = [OpenRouterClient::text($prompt)];
        foreach ($documents as $document) {
            if ($part = OpenRouterClient::document($document)) {
                $content[] = $part;
            }
        }

        $result = $this->client->complete('fact_extraction', [
            ['role' => 'system', 'content' => 'You extract facts from credit application documents for a Nigerian lender. You return only JSON. You never invent values.'],
            ['role' => 'user', 'content' => $content],
        ], $context, $models, json: true);

        $parsed = $result->json() ?? [];
        if (empty($parsed)) {
            Log::warning('Credit AI: fact extraction returned no JSON', ['model' => $result->model]);
        }

        return [
            'facts' => $this->normalise((array) ($parsed['facts'] ?? [])),
            'sources' => (array) ($parsed['sources'] ?? []),
            'model' => $result->model,
            'call_id' => $result->callId,
            'cost_usd' => $result->costUsd,
        ];
    }

    /** Coerce each fact to its declared type; unknown keys are dropped. */
    public function normalise(array $facts): array
    {
        $out = [];
        foreach (self::FACTS as $key => [$type]) {
            $value = $facts[$key] ?? null;
            $out[$key] = match ($type) {
                'number' => self::number($value),
                'integer' => ($n = self::number($value)) === null ? null : (int) round($n),
                'boolean' => self::boolean($value),
                'list' => is_array($value) ? array_values($value) : (($value === null || $value === '') ? [] : [$value]),
                default => ($value === null || trim((string) $value) === '') ? null : trim((string) $value),
            };
        }

        return $out;
    }

    public static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return null;
        }
        $clean = preg_replace('/[^\d.\-]/', '', $value);

        return is_numeric($clean) ? (float) $clean : null;
    }

    private static function boolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return match (strtolower(trim($value))) {
                'true', 'yes', 'y', '1', 'confirmed' => true,
                'false', 'no', 'n', '0', 'not confirmed' => false,
                default => null,
            };
        }

        return is_int($value) ? $value === 1 : null;
    }
}
