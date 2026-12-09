<?php

namespace App\Services\BankStatementExtraction\Pdf;

class PolarisPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'trans.',
        'ref.',
        'transaction details',
        'withdrawal',
        'balance',
    ];

    private const BRAND_MARKERS = [
        'polaris',
        'vulte',
    ];

    private const IGNORABLE_MARKERS = [
        'page ',
        'autogenerate document',
        'account number',
        'account name',
        'account type',
        'account currency',
        'opening balance',
        'closing balance',
        'total credit',
        'total debit',
        'statement period',
        'for enquiries',
        'yescenter',
        'please report',
        'failure to do so',
        'polarisbanklimited',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        $hasBrand        = false;
        $hasTransactions = false;

        foreach (array_slice($context->lines, 0, 300) as $line) {
            $text = strtolower($this->normalizeLine($line));

            if (!$hasBrand) {
                foreach (self::BRAND_MARKERS as $brand) {
                    if ($this->containsSpaced($text, $brand)) {
                        $hasBrand = true;
                        break;
                    }
                }
            }

            // Detect a transaction date line (M/D/YYYY ref-number …) instead of relying
            // on the garbled column-header row which may be split across many PDF lines.
            if (!$hasTransactions && $this->startsPolarisTransaction($this->normalizeLine($line))) {
                $hasTransactions = true;
            }

            if ($hasBrand && $hasTransactions) {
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
                if ($this->isPolarisHeaderLine(strtolower($text))) {
                    $inTransactionSection = true;
                    $headerRowIndex ??= $lineIndex + 1;
                    continue; // skip the header row itself
                }
                // Polaris PDFs are character-spaced and the header is often split across
                // multiple lines that individually don't pass isPolarisHeaderLine. Fall back
                // to the first transaction date line as the section entry point.
                if (!$this->startsPolarisTransaction($text)) {
                    continue;
                }
                $inTransactionSection = true;
                $headerRowIndex ??= $lineIndex;
                // Fall through to process this first transaction line below.
            }

            if ($this->isIgnorablePolarisLine($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock, $previousBalance);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                        $previousBalance = $parsed['balance'] ?? $previousBalance;
                    } else {
                        $skipped[] = [
                            'row'     => $lineIndex,
                            'reason'  => 'unparseable_polaris_block',
                            'raw_row' => $currentBlock['lines'],
                        ];
                    }
                    $currentBlock = null;
                }
                continue;
            }

            if ($this->startsPolarisTransaction($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock, $previousBalance);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                        $previousBalance = $parsed['balance'] ?? $previousBalance;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_polaris_block',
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
                    'reason' => 'unparseable_polaris_block',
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
        foreach (array_slice($lines, 0, 50) as $line) {
            // Use the compact form to handle character-spaced PDFs ("O p e n i n g  B a l a n c e")
            $compact = preg_replace('/\s+/', '', $this->normalizeLine($line));
            if (preg_match('/openingbalance[:\s]*([\d,]+\.\d{2})/i', $compact, $m) === 1) {
                return $this->normalizer->normalizeAmountValue($m[1]);
            }
        }

        return null;
    }

    /**
     * Parse a Polaris date string (M/D/YYYY) into Y-m-d.
     * The generic normalizer tries d/m/Y first, which mis-parses dates where
     * the day part is ≤ 12 (e.g. 1/6/2026 → June 1 instead of January 6).
     */
    private function parsePolarisDate(string $raw): ?string
    {
        $parts = explode('/', $raw);
        if (count($parts) !== 3) {
            return null;
        }

        $month = (int) $parts[0];
        $day   = (int) $parts[1];
        $year  = (int) $parts[2];

        if ($month < 1 || $month > 12 || $day < 1 || $day > 31 || $year < 2000 || $year > 2100) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-n-j', "{$year}-{$month}-{$day}");

        return $date !== false ? $date->format('Y-m-d') : null;
    }

    private function isPolarisHeaderLine(string $line): bool
    {
        $found = 0;
        foreach (self::HEADER_MARKERS as $marker) {
            if ($this->containsSpaced($line, $marker)) {
                $found++;
            }
        }

        return $found >= 4;
    }

    private function isIgnorablePolarisLine(string $line): bool
    {
        $lower = strtolower($line);

        foreach (self::IGNORABLE_MARKERS as $marker) {
            if ($this->containsSpaced($lower, $marker)) {
                return true;
            }
        }

        if ($this->isPolarisHeaderLine($lower)) {
            return true;
        }

        return false;
    }

    /**
     * Check whether $haystack contains $needle, tolerating intra-word spaces
     * that PDF character-spaced fonts produce (e.g. "VUL TE" for "VULTE").
     * Fast path: exact substring match first; slow path: strip all whitespace.
     */
    private function containsSpaced(string $haystack, string $needle): bool
    {
        if (str_contains($haystack, $needle)) {
            return true;
        }

        $compactHaystack = preg_replace('/\s+/', '', $haystack);
        $compactNeedle   = preg_replace('/\s+/', '', $needle);

        return $compactNeedle !== '' && str_contains($compactHaystack, $compactNeedle);
    }

    private function startsPolarisTransaction(string $line): bool
    {
        return preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}\b/', $line) === 1;
    }

    private function finalizeBlock(array $block, ?float $previousBalance): ?array
    {
        $firstLine = $block['lines'][0];

        if (preg_match('/^(?<date>\d{1,2}\/\d{1,2}\/\d{4})\b/', $firstLine, $m) !== 1) {
            return null;
        }

        // Polaris uses M/D/YYYY. Parse directly to avoid the generic normalizer
        // picking d/m/Y first (e.g. 1/6/2026 → June 1 instead of January 6).
        $date = $this->parsePolarisDate($m['date']);
        if ($date === null) {
            return null;
        }

        $fullText = implode(' ', $block['lines']);
        $amounts = $this->extractAmounts($fullText);

        if (count($amounts) < 2) {
            return null;
        }

        $balance = (float) array_pop($amounts);
        $movement = abs((float) array_pop($amounts));

        if ($movement === 0.0) {
            return null;
        }

        [$credit, $debit] = $this->inferDebitCredit($previousBalance, $balance, $movement, $fullText);

        if ($credit === 0.0 && $debit === 0.0) {
            return null;
        }

        $narration = $this->buildNarration($fullText, $m['date'], $balance, $movement);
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

    private function inferDebitCredit(?float $previousBalance, float $balance, float $movement, string $rawText): array
    {
        if ($previousBalance !== null) {
            $delta = round($balance - $previousBalance, 2);
            if (abs(abs($delta) - $movement) <= 1.0) {
                return $delta >= 0 ? [$movement, 0.0] : [0.0, $movement];
            }
        }

        // Fall back to checking for a negative sign in the raw text before the movement amount
        $movementPattern = preg_quote(number_format($movement, 2, '.', ','), '/');
        if (preg_match('/-' . $movementPattern . '\b/', $rawText) === 1) {
            return [0.0, $movement];
        }

        if ($previousBalance !== null) {
            return $balance >= $previousBalance ? [$movement, 0.0] : [0.0, $movement];
        }

        return [0.0, 0.0];
    }

    private function buildNarration(string $text, string $rawDate, float $balance, float $movement): string
    {
        // Remove transaction date
        $text = preg_replace('/\b' . preg_quote($rawDate, '/') . '\b\s*/', '', $text, 1);

        // Remove ref number (first long alphanumeric token, e.g. 397ZSTM260020teA)
        $text = (string) preg_replace('/\b[A-Z0-9]{8,}\b\s*/i', '', $text, 1);

        // Remove the movement and balance amounts (handle negative sign prefix)
        $movementPattern = preg_quote(number_format($movement, 2, '.', ','), '/');
        $balancePattern = preg_quote(number_format($balance, 2, '.', ','), '/');
        $text = (string) preg_replace('/-?' . $movementPattern . '\b/', ' ', $text, 1);
        $text = (string) preg_replace('/\b' . $balancePattern . '\b/', ' ', $text, 1);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
