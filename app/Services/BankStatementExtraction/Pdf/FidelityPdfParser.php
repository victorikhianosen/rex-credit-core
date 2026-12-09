<?php

namespace App\Services\BankStatementExtraction\Pdf;

class FidelityPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'value date',
        'channel',
        'details',
        'pay in',
        'pay out',
        'balance',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        foreach ($context->lines as $line) {
            if ($this->isFidelityHeaderLine($this->normalizeLine($line))) {
                return true;
            }
        }

        return false;
    }

    public function parse(PdfDocumentContext $context): array
    {
        $transactions = [];
        $skipped = [];
        $currentBlock = null;
        $currentBalance = null;
        $openingBalance = null;
        $headerRowIndex = null;
        $headerLine = null;
        $inTransactionSection = false;

        foreach ($context->lines as $lineIndex => $line) {
            $text = $this->normalizeLine($line);
            if ($text === '') {
                continue;
            }

            if ($this->isFidelityHeaderLine($text)) {
                $inTransactionSection = true;
                $headerLine ??= $text;
                $headerRowIndex ??= $lineIndex + 1;
                continue;
            }

            if (!$inTransactionSection) {
                continue;
            }

            if (($parsedOpeningBalance = $this->parseOpeningBalanceLine($text)) !== null) {
                $openingBalance = $parsedOpeningBalance;
                $currentBalance = $parsedOpeningBalance;
                continue;
            }

            if ($this->isIgnorableFidelityLine($text)) {
                continue;
            }

            $blockHeader = $this->parseFidelityBlockHeader($text);
            if ($blockHeader !== null) {
                if ($currentBlock !== null) {
                    $parsedBlock = $this->finalizeFidelityBlock($currentBlock, $currentBalance);
                    if ($parsedBlock === null) {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_fidelity_block',
                            'raw_row' => $currentBlock['raw_lines'],
                        ];
                    } else {
                        $transactions[] = $parsedBlock;
                        $currentBalance = $parsedBlock['balance'] ?? $currentBalance;
                    }
                }

                if ($currentBalance === null && $openingBalance !== null) {
                    $currentBalance = $openingBalance;
                }

                $currentBlock = [
                    'date' => $blockHeader['transaction_date'],
                    'value_date' => $blockHeader['value_date'],
                    'channel' => $blockHeader['channel'],
                    'detail_lines' => [],
                    'amounts_line' => null,
                    'raw_lines' => [$text],
                ];

                $this->consumeFidelityBlockRemainder($currentBlock, $blockHeader['remainder'] ?? '');
                continue;
            }

            if ($currentBlock === null) {
                $skipped[] = [
                    'row' => $lineIndex + 1,
                    'reason' => 'orphan_fidelity_line',
                    'raw_row' => [$text],
                ];
                continue;
            }

            $currentBlock['raw_lines'][] = $text;

            if ($this->looksLikeAmountAndBalanceLine($text)) {
                $currentBlock['amounts_line'] = $text;
                continue;
            }

            $currentBlock['detail_lines'][] = $text;
        }

        if ($currentBlock !== null) {
            $parsedBlock = $this->finalizeFidelityBlock($currentBlock, $currentBalance);
            if ($parsedBlock === null) {
                $skipped[] = [
                    'row' => count($context->lines),
                    'reason' => 'unparseable_fidelity_block',
                    'raw_row' => $currentBlock['raw_lines'],
                ];
            } else {
                $transactions[] = $parsedBlock;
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

    public function parseFidelityLines(array $lines): array
    {
        $file = new \Illuminate\Http\UploadedFile(__FILE__, 'fidelity-test.pdf', 'application/pdf', null, true);
        return $this->parse(new PdfDocumentContext($file, $lines, 1));
    }

    public function isFidelityHeaderLine(string $line): bool
    {
        $line = strtolower($line);

        foreach (self::HEADER_MARKERS as $marker) {
            if (!str_contains($line, $marker)) {
                return false;
            }
        }

        return true;
    }

    private function isIgnorableFidelityLine(string $line): bool
    {
        $line = strtolower(trim($line));

        if ($line === 'transaction' || $line === 'date' || $line === 'transactions') {
            return true;
        }

        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $line) === 1) {
            return true;
        }

        if (preg_match('/^\d+\s+of\s+\d+$/', $line) === 1) {
            return true;
        }

        return $this->isIgnorablePdfLine($line);
    }

    private function parseOpeningBalanceLine(string $line): ?float
    {
        if (preg_match('/^Opening Balance\s+(?<balance>[\d,]+\.\d{2})$/i', $line, $matches) !== 1) {
            return null;
        }

        return $this->normalizer->normalizeAmountValue($matches['balance']);
    }

    private function parseFidelityBlockHeader(string $line): ?array
    {
        if (preg_match(
            '/^(?<transaction_date>\d{1,2}-[A-Za-z]{3}-\d{2,4})\s+(?<value_date>\d{1,2}-[A-Za-z]{3}-\d{2,4})\s+(?<channel>\S+)(?:\s+(?<remainder>.+))?$/',
            $line,
            $matches
        ) !== 1) {
            return null;
        }

        return [
            'transaction_date' => $matches['transaction_date'],
            'value_date' => $matches['value_date'],
            'channel' => trim($matches['channel']),
            'remainder' => trim((string) ($matches['remainder'] ?? '')),
        ];
    }

    private function looksLikeAmountAndBalanceLine(string $line): bool
    {
        return count($this->extractAmounts($line)) >= 2;
    }

    private function finalizeFidelityBlock(array $block, ?float $previousBalance): ?array
    {
        if (empty($block['amounts_line'])) {
            return null;
        }

        $date = $this->normalizer->normalizeDateValue($block['date'] ?? null);
        if ($date === null) {
            return null;
        }

        $amounts = $this->extractAmounts((string) $block['amounts_line']);
        if (count($amounts) < 2) {
            return null;
        }

        $balance = (float) $amounts[count($amounts) - 1];
        $movement = (float) $amounts[count($amounts) - 2];

        $detailLines = array_values(array_filter(array_map('trim', $block['detail_lines'] ?? []), fn ($line) => $line !== ''));
        $narration = trim(implode(' ', $detailLines));
        if ($narration === '') {
            $narration = trim((string) ($block['channel'] ?? ''));
        }

        if ($narration === '') {
            return null;
        }

        [$credit, $debit] = $this->inferDebitCredit($previousBalance, $balance, $movement, $detailLines, (string) ($block['channel'] ?? ''));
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

    private function consumeFidelityBlockRemainder(array &$block, string $remainder): void
    {
        if ($remainder === '') {
            return;
        }

        if ($this->looksLikeAmountAndBalanceLine($remainder)) {
            if (preg_match('/^(?<details>.*?)(?<amounts>\(?-?[\d,]+\.\d{2}\)?\s+\(?-?[\d,]+\.\d{2}\)?(?:\s+\(?-?[\d,]+\.\d{2}\)?)*)$/', $remainder, $matches) === 1) {
                $details = trim((string) ($matches['details'] ?? ''));
                if ($details !== '') {
                    $block['detail_lines'][] = $details;
                }
                $block['amounts_line'] = trim((string) $matches['amounts']);
                return;
            }

            $block['amounts_line'] = $remainder;
            return;
        }

        $block['detail_lines'][] = $remainder;
    }

    private function inferDebitCredit(?float $previousBalance, float $balance, float $movement, array $detailLines, string $channel): array
    {
        if ($previousBalance !== null) {
            $delta = round($balance - $previousBalance, 2);
            if (abs(abs($delta) - $movement) <= 1.0) {
                return $delta > 0 ? [$movement, 0.0] : [0.0, $movement];
            }
        }

        $joined = strtolower(trim($channel . ' ' . implode(' ', $detailLines)));
        foreach (['transfer from', 'rev ', 'refund', 'reversal', 'paystack/', 'bulk'] as $creditMarker) {
            if (str_contains($joined, $creditMarker)) {
                return [$movement, 0.0];
            }
        }

        foreach (['trf to', 'transfer to', 'charges', 'charge', 'levy', 'sms alert', 'withdrawal'] as $debitMarker) {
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
