<?php

namespace App\Services\CreditAi;

/**
 * The memo prompt (prompt_version in config). Same 11-section memo as before,
 * with one change of role: figures, policy results, risk grade and the
 * recommendation are computed in code and handed over; the model writes the
 * analysis around them and may not alter them.
 */
final class MemoPrompt
{
    public const SYSTEM = 'You are a senior credit analyst at a Nigerian lender writing a credit assessment memo for the credit committee. Professional, analytical, data-driven; clear markdown with tables. You never invent or re-calculate figures: every number comes from the COMPUTED FIGURES, FACTS or BANK STATEMENT ANALYTICS you are given, and anything missing is written as "Not provided".';

    /** @return array{0: string, 1: string} [system, user] */
    public static function build(array $ctx): array
    {
        $facilityType = str_contains(strtolower((string) ($ctx['features']['loan_type'] ?? '')), 'invoice') ? 'Invoice Discounting' : 'LPO';
        $contract = $facilityType === 'Invoice Discounting' ? 'invoice' : 'LPO';
        $risk = $ctx['risk'];
        $json = fn ($v) => json_encode($v, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        $conditions = $risk['conditions'] ? implode("\n", array_map(fn ($c) => "- {$c}", $risk['conditions'])) : '- none';
        $knockouts = $risk['knockouts'] ? implode("\n", array_map(fn ($c) => "- {$c}", $risk['knockouts'])) : '- none';
        $reasons = $risk['reasons'] ? implode(', ', $risk['reasons']) : 'none';

        $comparables = empty($ctx['comparables']) ? 'None on record yet.' : implode("\n", array_map(
            fn ($c) => sprintf('- %s (%s, ₦%s, %s): decided %s; outcome: %s', $c['name'] ?: 'Applicant #'.$c['loan_application_id'], $c['loan_type'] ?? 'facility', number_format($c['amount']), $c['sector'] ?? 'sector n/a', $c['decided'] ?? 'n/a', $c['outcome']),
            $ctx['comparables']
        ));

        $knowledge = empty($ctx['knowledge']) ? 'None.' : implode("\n\n", array_map(
            fn ($k) => "[{$k->kind}] {$k->title}\n{$k->body}",
            $ctx['knowledge']
        ));

        $user = <<<PROMPT
Write the Credit Assessment Memo for this {$facilityType} facility.

## SYSTEM ASSESSMENT (computed in code — do not change)
- Recommendation: **{$risk['recommendation']}**
- Basis: {$json($risk['basis'])}
- Risk grade: **{$risk['grade']}** — probability of default {$ctx['pd_pct']}% ({$risk['model']['kind']} model {$risk['model']['version']})
- Main risk drivers: {$reasons}
- Policy knockouts:
{$knockouts}
- Policy conditions (each must appear as a Condition Precedent):
{$conditions}

## COMPUTED FIGURES (use exactly; null = cannot be computed — say why)
{$json($ctx['calc'])}

## FACTS (extracted from the application, bureau report and documents)
{$json($ctx['facts'])}

## BANK STATEMENT ANALYTICS
{$json($ctx['statement'] ?? 'Not provided')}

## APPLICATION DATA
{$json($ctx['application'])}

## COMPARABLE PAST APPLICATIONS AND HOW THEY PERFORMED
{$comparables}

## CREDIT KNOWLEDGE BASE (policy, sector and counterparty notes, lessons from past defaults)
{$knowledge}

---

## MEMO STRUCTURE
### 1. DESCRIPTION OF OBLIGOR
Narrative: registered name, CAC status, address, directors, core business.

### 2. INVESTMENT PLAN
Table of the {$contract}s being financed with naira values, the total, and the loan amount. State the loan-to-{$contract} percentage from COMPUTED FIGURES; if above 80%, write **⚠️ INCONSISTENCY**.

### 3. PROJECTED CASH FLOW (next tenor period — use the actual tenor)
Expected revenue table, then RexCredit liability table: running liability, new liability (P+I), total, income buffer — all from COMPUTED FIGURES. If new liability is null write **"Cannot compute — pricing not provided"**.

### 4. LOAN PARAMETERS
Loan amount (figures and words), facility type ({$facilityType}), purpose, tenor, pricing, disbursement conditions. Missing pricing: **⚠️ CRITICAL GAP**.

### 5. REPAYMENT SOURCES

### 6. CREDIT BUREAU REPORT
Summarise; flag negatives. If not available: **⚠️ Credit bureau report not provided.**

### 7. BANK STATEMENT ANALYSIS
Monthly inflow table (one column per account provided), average monthly cash flow, top depositors, other lenders' disbursements, returned cheques, account sweeps — from BANK STATEMENT ANALYTICS only.

### 8. SECURITY / COLLATERAL
Numbered list; collateral coverage ratio from COMPUTED FIGURES (flag below 125% or missing FSV).

### 9. LEGAL OPINION

### 10. RISK ASSESSMENT & MITIGATION
Table of Market, Default, Diversion and Performance risk with mitigants. Draw on the main risk drivers, comparable cases and knowledge base where relevant, and say so.

### 11. RECOMMENDATION
State the SYSTEM ASSESSMENT recommendation exactly. Then: numbered supporting rationale; a numbered **Conditions Precedent to Disbursement** list containing every policy condition plus any you add. If your analysis points the other way, add an **Analyst note** explaining why — do not change the recommendation; the committee decides.

---

After the memo, output one fenced ```json block:
{"recommendation": "...", "strengths": ["..."], "key_risks": ["..."], "conditions_precedent": ["..."], "data_gaps": ["..."], "analyst_disagrees": false}
PROMPT;

        return [self::SYSTEM, $user];
    }

    /** The memo without its trailing structured JSON block. */
    public static function stripJsonBlock(string $content): string
    {
        return trim((string) preg_replace('/```json\s*\{.*\}\s*```\s*$/s', '', $content));
    }
}
