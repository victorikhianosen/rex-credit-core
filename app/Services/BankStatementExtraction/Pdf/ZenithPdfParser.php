<?php

namespace App\Services\BankStatementExtraction\Pdf;

class ZenithPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'date',
        'description',
        'debit',
        'credit',
        'value date',
        'balance',
    ];

    private const BRAND_MARKERS = [
        'zenith bank',
        'zenithbank',
        'zenith',
    ];

    private const IGNORABLE_MARKERS = [
        'account statement',
        'account name',
        'account no',
        'account number',
        'currency',
        'opening balance',
        'closing balance',
        'total (cleared',
        'totals',
        'alertz',
        'verify',
        'how to verify',
        'text \'verify',
        'to avoid',
        'we implore',
        'please pay',
        'www.zenithbank',
        'page ',
        'period:',
        'branch',
        'tel:',
        'fax:',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        $hasBrand = false;
        $hasHeader = false;

        foreach (array_slice($context->lines, 0, 200) as $line) {
            $text = strtolower($this->normalizeLine($line));

            if (!$hasBrand) {
                foreach (self::BRAND_MARKERS as $brand) {
                    if (str_contains($text, $brand)) {
                        $hasBrand = true;
                        break;
                    }
                }
            }

            if (!$hasHeader && $this->isZenithHeaderLine($text)) {
                $hasHeader = true;
            }

            if ($hasBrand && $hasHeader) {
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
        $previousBalance = $this->parseOpeningBalance($context->lines);

        foreach ($context->lines as $lineIndex => $line) {
            $text = $this->normalizeLine($line);

            if ($text === '') {
                continue;
            }

            if (!$inTransactionSection) {
                if ($this->isZenithHeaderLine(strtolower($text))) {
                    $inTransactionSection = true;
                    $headerRowIndex ??= $lineIndex + 1;
                }
                continue;
            }

            if ($this->isIgnorableZenithLine($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock, $previousBalance);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                        $previousBalance = $parsed['balance'] ?? $previousBalance;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_zenith_block',
                            'raw_row' => $currentBlock['lines'],
                        ];
                    }
                    $currentBlock = null;
                }
                continue;
            }

            if ($this->startsZenithTransaction($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock, $previousBalance);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                        $previousBalance = $parsed['balance'] ?? $previousBalance;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_zenith_block',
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
            $parsed = $this->finalizeBlock($currentBlock, $previousBalance);
            if ($parsed !== null) {
                $transactions[] = $parsed;
            } else {
                $skipped[] = [
                    'row' => count($context->lines),
                    'reason' => 'unparseable_zenith_block',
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

    private function parseOpeningBalance(array $lines): ?float
    {
        foreach (array_slice($lines, 0, 100) as $line) {
            $text = $this->normalizeLine($line);
            if (preg_match('/opening\s+balance[:\s]+(?<balance>[\d,]+\.\d{2})/i', $text, $m) === 1) {
                return $this->normalizer->normalizeAmountValue($m['balance']);
            }
        }

        return null;
    }

    private function isZenithHeaderLine(string $line): bool
    {
        $found = 0;
        foreach (self::HEADER_MARKERS as $marker) {
            if (str_contains($line, $marker)) {
                $found++;
            }
        }

        return $found >= 4;
    }

    private function isIgnorableZenithLine(string $line): bool
    {
        $lower = strtolower($line);

        foreach (self::IGNORABLE_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        if ($this->isZenithHeaderLine($lower)) {
            return true;
        }

        return false;
    }

    private function startsZenithTransaction(string $line): bool
    {
        return preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}\b/', $line) === 1;
    }

    private function finalizeBlock(array $block, ?float $previousBalance): ?array
    {
        $firstLine = $block['lines'][0];

        if (preg_match('/^(?<date>\d{1,2}\/\d{1,2}\/\d{4})\b/', $firstLine, $m) !== 1) {
            return null;
        }

        $date = $this->normalizer->normalizeDateValue($m['date']);
        if ($date === null) {
            return null;
        }

        $fullText = implode(' ', $block['lines']);
        $amounts = $this->extractAmounts($fullText);

        // Zenith columns: DEBIT | CREDIT | VALUE DATE | BALANCE
        // Value date is not an amount, so we expect at least 3 amounts: debit, credit, balance
        if (count($amounts) < 3) {
            return null;
        }

        $balance = (float) array_pop($amounts);
        $credit  = (float) array_pop($amounts);
        $debit   = (float) array_pop($amounts);

        if ($credit === 0.0 && $debit === 0.0) {
            return null;
        }

        $narration = $this->buildNarration($fullText, $m['date'], $debit, $credit, $balance);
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

    private function buildNarration(string $text, string $rawDate, float $debit, float $credit, float $balance): string
    {
        // Remove both date occurrences (transaction date + value date)
        $datePattern = preg_quote($rawDate, '/');
        $text = (string) preg_replace('/\b' . $datePattern . '\b\s*/', '', $text, 2);

        // Remove debit, credit, balance amounts
        foreach ([$debit, $credit, $balance] as $amount) {
            $amountPattern = preg_quote(number_format($amount, 2, '.', ','), '/');
            $text = (string) preg_replace('/\b' . $amountPattern . '\b/', ' ', $text, 1);
        }

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
