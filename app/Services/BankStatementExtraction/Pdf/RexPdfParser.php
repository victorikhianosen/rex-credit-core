<?php

namespace App\Services\BankStatementExtraction\Pdf;

class RexPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'rex microfinance bank',
        'account statement',
        'trans. date narration debit credit balance',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        $haystack = strtolower(implode(' ', array_map(fn ($line) => $this->normalizeLine($line), array_slice($context->lines, 0, 80))));

        foreach (self::HEADER_MARKERS as $marker) {
            if (!str_contains($haystack, $marker)) {
                return false;
            }
        }

        return true;
    }

    public function parse(PdfDocumentContext $context): array
    {
        $transactions = [];
        $skipped = [];
        $headerRowIndex = null;
        $headerLine = null;
        $inTransactionSection = false;
        $currentBlock = null;

        foreach ($context->lines as $lineIndex => $line) {
            $text = $this->normalizeLine($line);
            if ($text === '') {
                continue;
            }

            if ($this->isRexHeaderLine($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_rex_block',
                            'raw_row' => $currentBlock['raw_lines'],
                        ];
                    }
                    $currentBlock = null;
                }

                $inTransactionSection = true;
                $headerLine ??= $text;
                $headerRowIndex ??= $lineIndex + 1;
                continue;
            }

            if (!$inTransactionSection) {
                continue;
            }

            if ($this->isRexSectionNoise($text)) {
                continue;
            }

            if ($this->isRexTransactionStart($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_rex_block',
                            'raw_row' => $currentBlock['raw_lines'],
                        ];
                    }
                }

                $currentBlock = [
                    'lines' => [$text],
                    'raw_lines' => [$text],
                ];
                continue;
            }

            if ($currentBlock === null) {
                $skipped[] = [
                    'row' => $lineIndex + 1,
                    'reason' => 'orphan_rex_line',
                    'raw_row' => [$text],
                ];
                continue;
            }

            $currentBlock['lines'][] = $text;
            $currentBlock['raw_lines'][] = $text;
        }

        if ($currentBlock !== null) {
            $parsed = $this->finalizeBlock($currentBlock);
            if ($parsed !== null) {
                $transactions[] = $parsed;
            } else {
                $skipped[] = [
                    'row' => count($context->lines),
                    'reason' => 'unparseable_rex_block',
                    'raw_row' => $currentBlock['raw_lines'],
                ];
            }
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

    public function parseRexLines(array $lines): array
    {
        $file = new \Illuminate\Http\UploadedFile(__FILE__, 'rex-test.pdf', 'application/pdf', null, true);

        return $this->parse(new PdfDocumentContext($file, $lines, 1));
    }

    public function isRexHeaderLine(string $line): bool
    {
        return str_contains(strtolower($line), 'trans. date narration debit credit balance');
    }

    private function isRexSectionNoise(string $line): bool
    {
        $line = strtolower($line);

        foreach ([
            'rex microfinance bank',
            'account statement',
            'account name',
            'account number',
            'address',
            'account type',
            'current balance',
            'credit count',
            'debit count',
            'currency',
            'summary',
            'opening balance',
            'closing balance',
            'start date',
            'end date',
            'date printed',
        ] as $marker) {
            if (str_contains($line, $marker)) {
                return true;
            }
        }

        return false;
    }

    private function isRexTransactionStart(string $line): bool
    {
        return preg_match('/^[A-Za-z]{3}\s+\d{1,2},\s+\d{4}\s+.+\s-?[\d,]+\.\d{2}\s+[\d,]+\.\d{2}$/', $line) === 1
            || preg_match('/^[A-Za-z]{3}\s+\d{1,2},\s+\d{4}\s+.+$/', $line) === 1;
    }

    private function finalizeBlock(array $block): ?array
    {
        $fullText = preg_replace('/\s+/', ' ', trim(implode(' ', $block['lines'])));

        if (preg_match('/^(?<date>[A-Za-z]{3}\s+\d{1,2},\s+\d{4})\s+(?<rest>.+?)\s+(?<amount>-?[\d,]+\.\d{2})\s+(?<balance>[\d,]+\.\d{2})$/', $fullText, $matches) !== 1) {
            return null;
        }

        $date = $this->normalizer->normalizeDateValue($matches['date']);
        $movement = $this->normalizer->normalizeAmountValue($matches['amount']);
        $balance = $this->normalizer->normalizeAmountValue($matches['balance']);

        if ($date === null || $movement === null || $balance === null) {
            return null;
        }

        $narration = trim($matches['rest']);
        if ($narration === '') {
            return null;
        }

        $credit = $movement > 0 ? $movement : 0.0;
        $debit = $movement < 0 ? abs($movement) : 0.0;

        if ($credit === 0.0 && $debit === 0.0) {
            return null;
        }

        return [
            'date' => $date,
            'narration' => $narration,
            'credit' => $credit,
            'debit' => $debit,
            'balance' => (float) $balance,
        ];
    }
}
