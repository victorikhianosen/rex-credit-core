<?php

namespace App\Services\BankStatementExtraction\Pdf;

class AccessBankPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'posted date',
        'value date',
        'description',
        'debit',
        'credit',
        'balance',
    ];

    private const BRAND_MARKERS = [
        'accessbankplc',
        'access bank',
    ];

    private const IGNORABLE_MARKERS = [
        'account statement',
        'generated on',
        'account details',
        'financial summary',
        'statement period',
        'account name',
        'account number',
        'account class',
        'account currency',
        'branch address',
        "customer's address",
        'opening balance',
        'closing balance',
        'cleared balance',
        'uncleared balance',
        'total withdrawals',
        'total deposits',
        'transactions',
        'automated transaction',
        'for enquiries',
        'contact centre',
        'contactcenter',
        'page ',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        $hasBrand = false;
        $hasHeader = false;

        foreach (array_slice($context->lines, 0, 300) as $line) {
            $text = strtolower($this->normalizeLine($line));

            if (!$hasBrand) {
                foreach (self::BRAND_MARKERS as $brand) {
                    if (str_contains($text, $brand)) {
                        $hasBrand = true;
                        break;
                    }
                }
            }

            if (!$hasHeader && $this->isAccessHeaderLine($text)) {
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
                if ($this->isAccessHeaderLine(strtolower($text))) {
                    $inTransactionSection = true;
                    $headerRowIndex ??= $lineIndex + 1;
                }
                continue;
            }

            if ($this->isIgnorableAccessLine($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock, $previousBalance);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                        $previousBalance = $parsed['balance'] ?? $previousBalance;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_access_block',
                            'raw_row' => $currentBlock['lines'],
                        ];
                    }
                    $currentBlock = null;
                }
                continue;
            }

            if ($this->startsAccessTransaction($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock, $previousBalance);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                        $previousBalance = $parsed['balance'] ?? $previousBalance;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_access_block',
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
                    'reason' => 'unparseable_access_block',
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

    private function isAccessHeaderLine(string $line): bool
    {
        $found = 0;
        foreach (self::HEADER_MARKERS as $marker) {
            if (str_contains($line, $marker)) {
                $found++;
            }
        }

        return $found >= 4;
    }

    private function isIgnorableAccessLine(string $line): bool
    {
        $lower = strtolower($line);

        foreach (self::IGNORABLE_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        if ($this->isAccessHeaderLine($lower)) {
            return true;
        }

        return $this->isIgnorablePdfLine($line);
    }

    private function startsAccessTransaction(string $line): bool
    {
        return preg_match('/^\d{1,2}-[A-Za-z]{3}-\d{2,4}\b/', $line) === 1;
    }

    private function finalizeBlock(array $block, ?float $previousBalance): ?array
    {
        $firstLine = $block['lines'][0];

        if (preg_match('/^(?<date>\d{1,2}-[A-Za-z]{3}-\d{2,4})\b/', $firstLine, $m) !== 1) {
            return null;
        }

        $date = $this->normalizer->normalizeDateValue($m['date']);
        if ($date === null) {
            return null;
        }

        $fullText = implode(' ', $block['lines']);
        $amounts = $this->extractAmounts($fullText);

        if (count($amounts) < 2) {
            return null;
        }

        $balance = (float) array_pop($amounts);
        $movement = (float) array_pop($amounts);

        if ($movement === 0.0) {
            return null;
        }

        [$credit, $debit] = $this->inferDebitCredit($previousBalance, $balance, $movement);

        if ($credit === 0.0 && $debit === 0.0) {
            return null;
        }

        $narration = $this->buildNarration($fullText, $balance, $movement);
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

    private function inferDebitCredit(?float $previousBalance, float $balance, float $movement): array
    {
        if ($previousBalance !== null) {
            $delta = round($balance - $previousBalance, 2);
            if (abs(abs($delta) - $movement) <= 1.0) {
                return $delta >= 0 ? [$movement, 0.0] : [0.0, $movement];
            }

            return $balance >= $previousBalance ? [$movement, 0.0] : [0.0, $movement];
        }

        return [0.0, 0.0];
    }

    private function buildNarration(string $text, float $balance, float $movement): string
    {
        // Remove both dates (posted date + value date)
        $text = preg_replace('/\d{1,2}-[A-Za-z]{3}-\d{2,4}\s*/i', '', $text, 2);

        // Remove movement and balance amounts
        $movementPattern = preg_quote(number_format($movement, 2, '.', ','), '/');
        $balancePattern = preg_quote(number_format($balance, 2, '.', ','), '/');
        $text = (string) preg_replace('/\b' . $movementPattern . '\b/', ' ', $text, 1);
        $text = (string) preg_replace('/\b' . $balancePattern . '\b/', ' ', $text, 1);

        // Remove isolated column-placeholder dashes
        $text = (string) preg_replace('/(?<!\w)\s*-\s*(?!\w)/', ' ', $text);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
