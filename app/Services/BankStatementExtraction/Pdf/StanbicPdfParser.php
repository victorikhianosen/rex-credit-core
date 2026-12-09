<?php

namespace App\Services\BankStatementExtraction\Pdf;

class StanbicPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'tran. date',
        'value date',
        'transaction details',
        'debit',
        'credit',
        'balance',
    ];

    private const IGNORABLE_MARKERS = [
        'stanbic ibtc',
        'mybankstatement',
        'rc no.',
        'summary info',
        'account name',
        'account number',
        'account no.',
        'available balance',
        'book balance',
        'total debit',
        'total credit',
        'transaction summary',
        'year',
        'opening balance',
        'closing balance',
        'generated on',
        'page ',
        'applicant',
        'tenor',
        'period',
        'address',
        'signatories',
        'currency',
        'category',
        'type',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        $hasStanbic = false;
        $headerFound = false;

        foreach (array_slice($context->lines, 0, 200) as $line) {
            $text = strtolower($this->normalizeLine($line));

            if (str_contains($text, 'stanbic')) {
                $hasStanbic = true;
            }

            if ($this->isStanbicHeaderLine($text)) {
                $headerFound = true;
            }

            if ($hasStanbic && $headerFound) {
                return true;
            }
        }

        return false;
    }

    public function parse(PdfDocumentContext $context): array
    {
        $transactions = [];
        $skipped = [];
        $headerRowIndex = null;
        $inTransactionSection = false;
        $currentBlock = null;

        foreach ($context->lines as $lineIndex => $line) {
            $text = $this->normalizeLine($line);

            if ($text === '') {
                continue;
            }

            if (!$inTransactionSection) {
                if ($this->isStanbicHeaderLine(strtolower($text))) {
                    $inTransactionSection = true;
                    $headerRowIndex ??= $lineIndex + 1;
                }
                continue;
            }

            if ($this->isIgnorableStanbicLine($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_stanbic_block',
                            'raw_row' => $currentBlock['lines'],
                        ];
                    }
                    $currentBlock = null;
                }
                continue;
            }

            if ($this->startsStanbicTransaction($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_stanbic_block',
                            'raw_row' => $currentBlock['lines'],
                        ];
                    }
                }
                $currentBlock = ['lines' => [$text]];
                continue;
            }

            if ($currentBlock !== null) {
                $currentBlock['lines'][] = $text;
            }
        }

        if ($currentBlock !== null) {
            $parsed = $this->finalizeBlock($currentBlock);
            if ($parsed !== null) {
                $transactions[] = $parsed;
            } else {
                $skipped[] = [
                    'row' => count($context->lines),
                    'reason' => 'unparseable_stanbic_block',
                    'raw_row' => $currentBlock['lines'],
                ];
            }
        }

        return $this->buildResponse($context, $transactions, [
            'detected_header_row_index' => $headerRowIndex,
            'matched_columns' => $headerRowIndex !== null ? ['pdf_header_detected' => true] : [],
            'total_rows_scanned' => count($context->lines),
            'total_transactions_returned' => count($transactions),
            'skipped_row_count' => count($skipped),
            'skipped_row_reasons_sample' => array_slice($skipped, 0, 10),
        ]);
    }

    private function isStanbicHeaderLine(string $line): bool
    {
        $found = 0;
        foreach (self::HEADER_MARKERS as $marker) {
            if (str_contains($line, $marker)) {
                $found++;
            }
        }

        return $found >= 5;
    }

    private function isIgnorableStanbicLine(string $line): bool
    {
        $lower = strtolower($line);

        foreach (self::IGNORABLE_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        if ($this->isStanbicHeaderLine($lower)) {
            return true;
        }

        // Transaction summary table rows: "2026 Jan 55.00 11.00" (year + month + amounts)
        if (preg_match('/^\d{4}\s+(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\b/i', $line) === 1) {
            return true;
        }

        return $this->isIgnorablePdfLine($line);
    }

    /**
     * Stanbic transactions start with two dates in DD-Mon-YYYY format:
     * e.g. "09-Apr-2026 09-Apr-2026 Transfer to PROSPER MADU OMAIBI 0.00 1,000.00 4,618.24"
     */
    private function startsStanbicTransaction(string $line): bool
    {
        return preg_match('/^\d{1,2}-[A-Za-z]{3}-\d{4}\b/', $line) === 1;
    }

    private function finalizeBlock(array $block): ?array
    {
        $firstLine = $block['lines'][0];

        // Extract the transaction date (first date)
        if (preg_match('/^(?<date>\d{1,2}-[A-Za-z]{3}-\d{4})\b/', $firstLine, $m) !== 1) {
            return null;
        }

        $date = $this->normalizer->normalizeDateValue($m['date']);
        if ($date === null) {
            return null;
        }

        $fullText = implode(' ', $block['lines']);
        $amounts = $this->extractAmounts($fullText);

        // Need at least debit, credit, balance (3 values)
        if (count($amounts) < 3) {
            return null;
        }

        // Last three amounts are: debit, credit, balance
        $balance = (float) array_pop($amounts);
        $credit  = (float) array_pop($amounts);
        $debit   = (float) array_pop($amounts);

        if ($credit === 0.0 && $debit === 0.0) {
            return null;
        }

        $narration = $this->buildNarration($fullText, $debit, $credit, $balance);
        if ($narration === '') {
            return null;
        }

        return [
            'date'      => $date,
            'narration' => $narration,
            'credit'    => $credit,
            'debit'     => $debit,
            'balance'   => $balance,
        ];
    }

    private function buildNarration(string $text, float $debit, float $credit, float $balance): string
    {
        // Remove both date occurrences (tran date + value date)
        $text = preg_replace('/\d{1,2}-[A-Za-z]{3}-\d{4}\s*/i', '', $text, 2);

        // Remove the trailing three amounts (debit, credit, balance)
        foreach ([$debit, $credit, $balance] as $amount) {
            $pattern = '/\b' . preg_quote(number_format($amount, 2, '.', ','), '/') . '\b/';
            $text = preg_replace($pattern, ' ', $text, 1);
        }

        return trim(preg_replace('/\s+/', ' ', (string) $text));
    }
}
