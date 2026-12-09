<?php

namespace App\Services\BankStatementExtraction\Pdf;

class GtbankPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'trans. date',
        'value. date',
        'reference',
        'debits',
        'credits',
        'balance',
        'remarks',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        foreach ($context->lines as $line) {
            if ($this->isGtbankHeaderLine($this->normalizeLine($line))) {
                return true;
            }
        }

        return false;
    }

    public function parse(PdfDocumentContext $context): array
    {
        $transactions = [];
        $skipped = [];
        $blocks = [];
        $headerLine = null;
        $headerRowIndex = null;
        $openingBalance = null;
        $inTransactionSection = false;
        $currentBlock = null;

        foreach ($context->lines as $lineIndex => $line) {
            $text = $this->normalizeLine($line);
            if ($text === '') {
                continue;
            }

            if ($this->isGtbankHeaderLine($text)) {
                $inTransactionSection = true;
                $headerLine ??= $text;
                $headerRowIndex ??= $lineIndex + 1;
                continue;
            }

            if (!$inTransactionSection) {
                if (($parsedOpening = $this->parseOpeningBalanceLine($text)) !== null) {
                    $openingBalance = $parsedOpening;
                }
                continue;
            }

            if ($this->isIgnorableGtbankLine($text)) {
                continue;
            }

            if ($this->isGtbankBlockHeader($text)) {
                if ($currentBlock !== null) {
                    $blocks[] = $currentBlock;
                }

                $currentBlock = [
                    'header_line' => $text,
                    'detail_lines' => [],
                    'raw_lines' => [$text],
                ];
                continue;
            }

            if ($currentBlock === null) {
                $skipped[] = [
                    'row' => $lineIndex + 1,
                    'reason' => 'orphan_gtbank_line',
                    'raw_row' => [$text],
                ];
                continue;
            }

            $currentBlock['detail_lines'][] = $text;
            $currentBlock['raw_lines'][] = $text;
        }

        if ($currentBlock !== null) {
            $blocks[] = $currentBlock;
        }

        $previousBalance = $openingBalance;
        foreach ($blocks as $blockIndex => $block) {
            $parsed = $this->finalizeBlock($block, $previousBalance);
            if ($parsed === null) {
                $skipped[] = [
                    'row' => $blockIndex + 1,
                    'reason' => 'unparseable_gtbank_block',
                    'raw_row' => $block['raw_lines'],
                ];
                continue;
            }

            $transactions[] = $parsed;
            $previousBalance = $parsed['balance'] ?? $previousBalance;
        }

        return $this->buildResponse($context, $transactions, [
            'detected_header_row_index' => $headerRowIndex,
            'matched_columns' => $headerLine !== null ? ['pdf_header_line' => $headerLine] : [],
            'total_rows_scanned' => count($context->lines),
            'total_transactions_returned' => count($transactions),
            'skipped_row_count' => count($skipped),
            'skipped_row_reasons_sample' => array_slice($skipped, 0, 10),
        ]);
    }

    public function parseGtbankLines(array $lines): array
    {
        $file = new \Illuminate\Http\UploadedFile(__FILE__, 'gtbank-test.pdf', 'application/pdf', null, true);
        return $this->parse(new PdfDocumentContext($file, $lines, 1));
    }

    public function isGtbankHeaderLine(string $line): bool
    {
        $line = strtolower($line);

        foreach (self::HEADER_MARKERS as $marker) {
            if (!str_contains($line, $marker)) {
                return false;
            }
        }

        return true;
    }

    private function parseOpeningBalanceLine(string $line): ?float
    {
        if (preg_match('/^Opening Balance\s+(?<balance>[\d,]+\.\d{2})$/i', $line, $matches) !== 1) {
            return null;
        }

        return $this->normalizer->normalizeAmountValue($matches['balance']);
    }

    private function isIgnorableGtbankLine(string $line): bool
    {
        $line = strtolower($line);

        if (str_contains($line, 'this is a computer generated email') || str_contains($line, 'fax 01-2694276')) {
            return true;
        }

        return false;
    }

    private function isGtbankBlockHeader(string $line): bool
    {
        return preg_match('/^\d{1,2}-[A-Za-z]{3}-\d{4}\s+\d{1,2}-[A-Za-z]{3}-\d{4}\b/', $line) === 1;
    }

    private function finalizeBlock(array $block, ?float $previousBalance): ?array
    {
        if (preg_match('/^(?<date>\d{1,2}-[A-Za-z]{3}-\d{4})\s+(?<value_date>\d{1,2}-[A-Za-z]{3}-\d{4})\s+(?<rest>.+)$/', $block['header_line'], $matches) !== 1) {
            return null;
        }

        $date = $this->normalizer->normalizeDateValue($matches['date']);
        if ($date === null) {
            return null;
        }

        $joined = trim($matches['rest'] . ' ' . implode(' ', $block['detail_lines']));
        $amounts = $this->extractAmounts($joined);
        if (count($amounts) < 2) {
            return null;
        }

        $balance = (float) $amounts[count($amounts) - 1];
        $movement = (float) $amounts[count($amounts) - 2];

        $narration = $this->buildNarration($joined, $balance, $movement);
        if ($narration === '') {
            return null;
        }

        [$credit, $debit] = $this->inferDebitCredit($previousBalance, $balance, $movement, $narration);
        if ($credit === 0.0 && $debit === 0.0) {
            return null;
        }

        return [
            'date' => $date,
            'narration' => $narration,
            'credit' => $credit,
            'debit' => $debit,
            'balance' => $balance,
        ];
    }

    private function buildNarration(string $joined, float $balance, float $movement): string
    {
        $text = preg_replace('/\s+/', ' ', trim($joined));
        $balancePattern = preg_quote(number_format($balance, 2, '.', ','), '/');
        $movementPattern = preg_quote(number_format($movement, 2, '.', ','), '/');

        $text = preg_replace('/\b' . $movementPattern . '\b/', ' ', $text, 1);
        $text = preg_replace('/\b' . $balancePattern . '\b/', ' ', $text, 1);

        $text = preg_replace("/^'?[A-Z0-9\-]+(?:\s+[A-Z0-9\-]+){0,2}\s*/", '', trim($text));
        $text = preg_replace('/\b\d{3}\s+[A-Z][A-Z\s\-]+(?=\s+(TRANSFER|NIBSS|Commission|VAT|VATCHARGES|Stamp|Airtime|VALUE|INTEREST|WTax|SMS))/i', ' ', $text, 1);
        $text = preg_replace('/^[A-Z][A-Z\s\-]+(?=\s+(TRANSFER|NIBSS|Commission|VAT|VATCHARGES|Stamp|Airtime|VALUE|INTEREST|WTax|SMS))/i', ' ', $text, 1);
        $text = preg_replace('/\s+/', ' ', trim($text));

        return trim($text, " .");
    }

    private function inferDebitCredit(?float $previousBalance, float $balance, float $movement, string $narration): array
    {
        if ($previousBalance !== null) {
            $delta = round($balance - $previousBalance, 2);
            if (abs(abs($delta) - $movement) <= 1.0) {
                return $delta > 0 ? [$movement, 0.0] : [0.0, $movement];
            }
        }

        $joined = strtolower($narration);
        foreach (['transfer between customers', 'interest capitalised', 'refund', 'reversal'] as $creditMarker) {
            if (str_contains($joined, $creditMarker)) {
                return [$movement, 0.0];
            }
        }

        foreach (['outward', 'charges', 'vatcharges', 'stamp duties', 'levy', 'airtime purchase'] as $debitMarker) {
            if (str_contains($joined, $debitMarker)) {
                return [0.0, $movement];
            }
        }

        if ($previousBalance !== null) {
            return $balance > $previousBalance ? [$movement, 0.0] : [0.0, $movement];
        }

        return [0.0, 0.0];
    }
}
