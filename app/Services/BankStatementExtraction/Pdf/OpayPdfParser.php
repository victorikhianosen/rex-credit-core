<?php

namespace App\Services\BankStatementExtraction\Pdf;

class OpayPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'trans. time',
        'value date',
        'description',
        'debit',
        'credit',
        'balance after',
        'channel',
        'transaction reference',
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
        }

        return count($markers) >= 6;
    }

    public function parse(PdfDocumentContext $context): array
    {
        $transactions = [];
        $skipped = [];
        $headerRowIndex = null;
        $headerLines = [];
        $inWalletSection = false;
        $currentBlock = null;

        foreach ($context->lines as $lineIndex => $line) {
            $text = $this->normalizeLine($line);
            if ($text === '') {
                continue;
            }

            if (!$inWalletSection && str_contains(strtolower($text), 'wallet account')) {
                $inWalletSection = true;
            }

            if ($this->isOpayHeaderLine($text)) {
                $headerRowIndex ??= $lineIndex + 1;
                $headerLines[] = $text;
                continue;
            }

            if (!$inWalletSection) {
                continue;
            }

            if ($this->isOpaySectionNoise($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_opay_block',
                            'raw_row' => $currentBlock['raw_lines'],
                        ];
                    }
                    $currentBlock = null;
                }

                continue;
            }

            if ($this->isOpayTransactionHeader($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_opay_block',
                            'raw_row' => $currentBlock['raw_lines'],
                        ];
                    }
                }

                $currentBlock = [
                    'header_line' => $text,
                    'description_lines' => [],
                    'amount_line' => null,
                    'reference_lines' => [],
                    'raw_lines' => [$text],
                ];
                continue;
            }

            if ($currentBlock === null) {
                continue;
            }

            $currentBlock['raw_lines'][] = $text;

            if ($currentBlock['amount_line'] === null && $this->isOpayAmountLine($text)) {
                $currentBlock['amount_line'] = $text;
                continue;
            }

            if ($currentBlock['amount_line'] === null) {
                $currentBlock['description_lines'][] = $text;
                continue;
            }

            $currentBlock['reference_lines'][] = $text;
        }

        if ($currentBlock !== null) {
            $parsed = $this->finalizeBlock($currentBlock);
            if ($parsed !== null) {
                $transactions[] = $parsed;
            } else {
                $skipped[] = [
                    'row' => count($context->lines),
                    'reason' => 'unparseable_opay_block',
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

    public function parseOpayLines(array $lines): array
    {
        $file = new \Illuminate\Http\UploadedFile(__FILE__, 'opay-test.pdf', 'application/pdf', null, true);

        return $this->parse(new PdfDocumentContext($file, $lines, 1));
    }

    public function isOpayHeaderLine(string $line): bool
    {
        $line = strtolower($line);

        return str_contains($line, 'trans. time')
            || str_contains($line, 'balance after')
            || str_contains($line, 'channel transaction reference');
    }

    private function isOpaySectionNoise(string $line): bool
    {
        $line = strtolower($line);

        if (str_contains($line, 'no transaction records')) {
            return true;
        }

        if (preg_match('/^\d{2}\s+[A-Za-z]{3}\s+\d{4}$/', trim($line)) === 1) {
            return true;
        }

        foreach ([
            'credit count',
            'total credit',
            'closing balance',
            'debit count',
            'total debit',
            'opening balance',
            'period:',
            'wallet account',
            'savings account',
            'account number',
            'account name',
            'account statement',
            'generated on',
        ] as $marker) {
            if (str_contains($line, $marker)) {
                return true;
            }
        }

        return false;
    }

    private function isOpayTransactionHeader(string $line): bool
    {
        return preg_match('/^\d{1,2}\s+[A-Za-z]{3}\s+\d{4}\s+\d{2}:\d{2}:\d{2}\s+\d{1,2}\s+[A-Za-z]{3}\s+\d{4}$/', $line) === 1;
    }

    private function isOpayAmountLine(string $line): bool
    {
        return preg_match('/^(--|[\d,]+\.\d{2})\s+(--|[\d,]+\.\d{2})\s+[\d,]+\.\d{2}\s+\S+.*$/', $line) === 1;
    }

    private function finalizeBlock(array $block): ?array
    {
        if (preg_match('/^(?<trans_date>\d{1,2}\s+[A-Za-z]{3}\s+\d{4})\s+\d{2}:\d{2}:\d{2}\s+(?<value_date>\d{1,2}\s+[A-Za-z]{3}\s+\d{4})$/', $block['header_line'], $matches) !== 1) {
            return null;
        }

        $date = $this->normalizer->normalizeDateValue($matches['value_date']);
        if ($date === null || empty($block['amount_line'])) {
            return null;
        }

        if (preg_match('/^(?<debit>--|[\d,]+\.\d{2})\s+(?<credit>--|[\d,]+\.\d{2})\s+(?<balance>[\d,]+\.\d{2})\s+(?<channel>\S+)(?:\s+(?<reference>.+))?$/', $block['amount_line'], $amountMatches) !== 1) {
            return null;
        }

        $debit = $amountMatches['debit'] === '--' ? 0.0 : (float) $this->normalizer->normalizeAmountValue($amountMatches['debit']);
        $credit = $amountMatches['credit'] === '--' ? 0.0 : (float) $this->normalizer->normalizeAmountValue($amountMatches['credit']);
        $balance = $this->normalizer->normalizeAmountValue($amountMatches['balance']);
        if ($balance === null) {
            return null;
        }

        $description = trim(implode(' ', array_filter($block['description_lines'], fn ($line) => trim($line) !== '')));
        $reference = trim(implode(' ', array_filter(array_merge(
            [trim((string) ($amountMatches['reference'] ?? ''))],
            $block['reference_lines']
        ), fn ($line) => trim($line) !== '')));

        $narration = trim($description);
        if ($narration === '') {
            return null;
        }

        if ($credit === 0.0 && $debit === 0.0) {
            return null;
        }

        return [
            'date' => $date,
            'narration' => $narration,
            'credit' => $credit,
            'debit' => $debit,
            'balance' => (float) $balance,
            'raw_row' => [
                'channel' => trim((string) $amountMatches['channel']),
                'reference' => $reference,
            ],
        ];
    }
}
