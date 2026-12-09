<?php

namespace App\Services\BankStatementExtraction\Pdf;

class SterlingPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'trans date value date',
        'reference/session',
        'channelnarration money in',
        'money',
        'out',
        'balance',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        $markers = [];

        foreach (array_slice($context->lines, 0, 80) as $line) {
            $text = strtolower($this->normalizeLine($line));
            foreach (self::HEADER_MARKERS as $marker) {
                if (str_contains($text, $marker)) {
                    $markers[$marker] = true;
                }
            }

            if (str_contains($text, 'sterling.ng') || str_contains($text, 'sterling bank limited')) {
                $markers['sterling'] = true;
            }
        }

        return isset($markers['sterling']) && count($markers) >= 5;
    }

    public function parse(PdfDocumentContext $context): array
    {
        $transactions = [];
        $skipped = [];
        $headerRowIndex = null;
        $headerLines = [];
        $inTransactionSection = false;
        $currentBlock = null;

        foreach ($context->lines as $lineIndex => $line) {
            $text = $this->normalizeLine($line);
            if ($text === '') {
                continue;
            }

            if ($this->isSterlingHeaderLine($text)) {
                $inTransactionSection = true;
                $headerRowIndex ??= $lineIndex + 1;
                $headerLines[] = $text;
                continue;
            }

            if (!$inTransactionSection) {
                continue;
            }

            if ($this->isIgnorableSterlingLine($text)) {
                continue;
            }

            $blockHeader = $this->parseSterlingBlockHeader($text);
            if ($blockHeader !== null) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_sterling_block',
                            'raw_row' => $currentBlock['raw_lines'],
                        ];
                    }
                }

                $currentBlock = [
                    'transaction_date' => $blockHeader['transaction_date'],
                    'value_date' => $blockHeader['value_date'],
                    'reference_parts' => [],
                    'narration_parts' => [],
                    'amount_line' => null,
                    'raw_lines' => [$text],
                ];

                $this->consumeBlockRemainder($currentBlock, $blockHeader['remainder']);
                continue;
            }

            if ($currentBlock === null) {
                $skipped[] = [
                    'row' => $lineIndex + 1,
                    'reason' => 'orphan_sterling_line',
                    'raw_row' => [$text],
                ];
                continue;
            }

            $currentBlock['raw_lines'][] = $text;

            if ($currentBlock['amount_line'] === null && $this->isSterlingAmountLine($text)) {
                $currentBlock['amount_line'] = $text;
                continue;
            }

            if ($currentBlock['amount_line'] === null) {
                $this->appendContentLine($currentBlock, $text);
            }
        }

        if ($currentBlock !== null) {
            $parsed = $this->finalizeBlock($currentBlock);
            if ($parsed !== null) {
                $transactions[] = $parsed;
            } else {
                $skipped[] = [
                    'row' => count($context->lines),
                    'reason' => 'unparseable_sterling_block',
                    'raw_row' => $currentBlock['raw_lines'],
                ];
            }
        }

        return $this->buildResponse($context, $transactions, [
            'detected_header_row_index' => $headerRowIndex,
            'matched_columns' => $headerLines !== [] ? ['pdf_header_lines' => $headerLines] : [],
            'total_rows_scanned' => count($context->lines),
            'total_transactions_returned' => count($transactions),
            'skipped_row_count' => count($skipped),
            'skipped_row_reasons_sample' => array_slice($skipped, 0, 10),
        ]);
    }

    public function parseSterlingLines(array $lines): array
    {
        $file = new \Illuminate\Http\UploadedFile(__FILE__, 'sterling-test.pdf', 'application/pdf', null, true);

        return $this->parse(new PdfDocumentContext($file, $lines, 1));
    }

    public function isSterlingHeaderLine(string $line): bool
    {
        $line = strtolower($line);

        return str_contains($line, 'trans date value date')
            || str_contains($line, 'reference/session')
            || str_contains($line, 'channelnarration money in')
            || $line === 'money'
            || $line === 'out'
            || $line === 'balance';
    }

    private function parseSterlingBlockHeader(string $line): ?array
    {
        if (preg_match(
            '/^(?<transaction_date>\d{1,2}\/[A-Za-z]{3}\/\d{4})(?<value_date>\d{1,2}\/[A-Za-z]{3}\/\d{4})\s*(?<remainder>.*)$/',
            $line,
            $matches
        ) !== 1) {
            return null;
        }

        return [
            'transaction_date' => trim($matches['transaction_date']),
            'value_date' => trim($matches['value_date']),
            'remainder' => trim((string) ($matches['remainder'] ?? '')),
        ];
    }

    private function isIgnorableSterlingLine(string $line): bool
    {
        $line = strtolower(trim($line));

        if (preg_match('/^page \d+ of \d+$/', $line) === 1) {
            return true;
        }

        if (preg_match('/^\d{2}\s+[A-Za-z]{3}\s+\d{4}$/', $line) === 1) {
            return true;
        }

        foreach ([
            'sterling bank limited',
            'head office branch',
            'sterling.ng',
            'opening balance:',
            'closing balance:',
            'available balance:',
            'account type:',
            'total credit',
            'total debit',
            'date range:',
            'customercare@sterling.ng',
            'www.sterling.ng',
        ] as $marker) {
            if (str_contains($line, $marker)) {
                return true;
            }
        }

        return false;
    }

    private function isSterlingReferenceLine(string $line): bool
    {
        return preg_match('/^[\d\/]+$/', $line) === 1 || preg_match('/^\d{3,6}$/', $line) === 1;
    }

    private function isSterlingAmountLine(string $line): bool
    {
        return preg_match('/^[\d,]+\.\d{2}\s*-\s*[\d,]+\.\d{2}$/', $line) === 1
            || preg_match('/^-\s*[\d,]+\.\d{2}\s*[\d,]+\.\d{2}$/', $line) === 1;
    }

    private function consumeBlockRemainder(array &$block, string $remainder): void
    {
        if ($remainder === '') {
            return;
        }

        if ($this->isSterlingAmountLine($remainder)) {
            $block['amount_line'] = $remainder;
            return;
        }

        if (preg_match('/^(?<reference>[A-Z0-9\/]+)\s+-\s+(?<narration>.+)$/i', $remainder, $matches) === 1) {
            $block['reference_parts'][] = trim($matches['reference']);
            $block['narration_parts'][] = trim($matches['narration']);
            return;
        }

        $this->appendContentLine($block, $remainder);
    }

    private function appendContentLine(array &$block, string $line): void
    {
        if ($line === '') {
            return;
        }

        if ($this->isSterlingReferenceLine($line)) {
            $block['reference_parts'][] = $line;
            return;
        }

        $block['narration_parts'][] = $line;
    }

    private function finalizeBlock(array $block): ?array
    {
        $date = $this->normalizer->normalizeDateValue($block['transaction_date'] ?? null);
        if ($date === null || empty($block['amount_line'])) {
            return null;
        }

        [$credit, $debit, $balance] = $this->parseAmountLine($block['amount_line']);
        if ($balance === null || ($credit === 0.0 && $debit === 0.0)) {
            return null;
        }

        $narrationParts = array_values(array_filter(array_map(
            fn ($line) => trim((string) $line),
            $block['narration_parts'] ?? []
        ), fn ($line) => $line !== ''));

        $narration = trim(preg_replace('/^\-\s*/', '', implode(' ', $narrationParts)));
        $narration = preg_replace('/\s+/', ' ', $narration ?? '');

        if ($narration === '') {
            return null;
        }

        return [
            'date' => $date,
            'narration' => $narration,
            'credit' => $credit,
            'debit' => $debit,
            'balance' => $balance,
            'raw_row' => [
                'reference' => trim(implode(' ', $block['reference_parts'] ?? [])),
                'value_date' => $this->normalizer->normalizeDateValue($block['value_date'] ?? null),
            ],
        ];
    }

    private function parseAmountLine(string $line): array
    {
        if (preg_match('/^(?<credit>[\d,]+\.\d{2})\s*-\s*(?<balance>[\d,]+\.\d{2})$/', $line, $matches) === 1) {
            return [
                (float) ($this->normalizer->normalizeAmountValue($matches['credit']) ?? 0.0),
                0.0,
                (float) ($this->normalizer->normalizeAmountValue($matches['balance']) ?? 0.0),
            ];
        }

        if (preg_match('/^-\s*(?<debit>[\d,]+\.\d{2})\s*(?<balance>[\d,]+\.\d{2})$/', $line, $matches) === 1) {
            return [
                0.0,
                (float) ($this->normalizer->normalizeAmountValue($matches['debit']) ?? 0.0),
                (float) ($this->normalizer->normalizeAmountValue($matches['balance']) ?? 0.0),
            ];
        }

        return [0.0, 0.0, null];
    }
}
