<?php

namespace App\Services\BankStatementExtraction\Pdf;

class KudaPdfParser extends AbstractPdfBankStatementParser
{
    private const HEADER_MARKERS = [
        'date/time',
        'money in',
        'money out',
        'description',
        'balance',
    ];

    private const IGNORABLE_MARKERS = [
        'kuda mf bank',
        'kuda microfinance',
        'account name',
        'account number',
        'account statement',
        'statement period',
        'opening balance',
        'closing balance',
        'money in total',
        'money out total',
        'total transactions',
        'generated',
        'all rights reserved',
        'licensed by',
        'central bank',
        'finsbury',
    ];

    public function supports(PdfDocumentContext $context): bool
    {
        $hasKuda = false;
        $headerFound = false;

        foreach (array_slice($context->lines, 0, 150) as $line) {
            $text = strtolower($this->normalizeLine($line));

            if (str_contains($text, 'kuda')) {
                $hasKuda = true;
            }

            if ($this->isKudaColumnHeaderLine($text)) {
                $headerFound = true;
            }

            if ($hasKuda && $headerFound) {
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
            // Use raw text (with leading whitespace) for position-aware detection,
            // but also prepare a normalized version for content matching.
            $raw = is_array($line) ? (string) ($line['text'] ?? '') : (string) $line;
            $text = $this->normalizeLine($line);

            if ($text === '') {
                continue;
            }

            if (!$inTransactionSection) {
                if ($this->isKudaColumnHeaderLine(strtolower($text))) {
                    $inTransactionSection = true;
                    $headerRowIndex ??= $lineIndex + 1;
                }
                continue;
            }

            if ($this->isIgnorableKudaLine($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_kuda_block',
                            'raw_row' => $currentBlock['raw'],
                        ];
                    }
                    $currentBlock = null;
                }
                continue;
            }

            // A new transaction starts at a line whose trimmed content begins with
            // a date in DD/MM/YY format (not a time HH:MM:SS — those use colons).
            if ($this->startsKudaTransaction($text)) {
                if ($currentBlock !== null) {
                    $parsed = $this->finalizeBlock($currentBlock);
                    if ($parsed !== null) {
                        $transactions[] = $parsed;
                    } else {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_kuda_block',
                            'raw_row' => $currentBlock['raw'],
                        ];
                    }
                }
                $currentBlock = ['lines' => [$text], 'raw' => [$raw]];
                continue;
            }

            if ($currentBlock !== null) {
                $currentBlock['lines'][] = $text;
                $currentBlock['raw'][] = $raw;
            }
        }

        if ($currentBlock !== null) {
            $parsed = $this->finalizeBlock($currentBlock);
            if ($parsed !== null) {
                $transactions[] = $parsed;
            } else {
                $skipped[] = [
                    'row' => count($context->lines),
                    'reason' => 'unparseable_kuda_block',
                    'raw_row' => $currentBlock['raw'],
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

    private function isKudaColumnHeaderLine(string $line): bool
    {
        $found = 0;
        foreach (self::HEADER_MARKERS as $marker) {
            if (str_contains($line, $marker)) {
                $found++;
            }
        }

        return $found >= 4;
    }

    private function isIgnorableKudaLine(string $line): bool
    {
        $lower = strtolower($line);

        foreach (self::IGNORABLE_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        if ($this->isKudaColumnHeaderLine($lower)) {
            return true;
        }

        // Page indicator e.g. "1 of 88"
        if (preg_match('/^\d+\s+of\s+\d+$/', trim($line)) === 1) {
            return true;
        }

        return $this->isIgnorablePdfLine($line);
    }

    /**
     * A Kuda transaction block starts at a line beginning with a date in DD/MM/YY
     * format (slashes). Time lines (HH:MM:SS with colons) are continuation lines.
     *
     * In the pdftotext layout output, each transaction spans 2–3 lines:
     *   Line 1:  DD/MM/YY   [category text start]   [to/from text start]
     *   Line 2:  [₦amount]                                                 ₦balance
     *   Line 3:  HH:MM:SS   [category continuation] [to/from continuation]
     */
    private function startsKudaTransaction(string $line): bool
    {
        // Must begin with DD/MM/YY (2-digit year, slash-separated)
        return preg_match('/^\d{2}\/\d{2}\/\d{2}\b/', $line) === 1;
    }

    private function finalizeBlock(array $block): ?array
    {
        // Date is at the start of the first line
        $firstLine = $block['lines'][0];
        if (preg_match('/^(?<date>\d{2}\/\d{2}\/\d{2})\b/', $firstLine, $m) !== 1) {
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

        // Last amount is always the closing balance for this transaction
        $balance = (float) array_pop($amounts);
        // Remaining last amount is the transaction movement
        $movement = (float) array_pop($amounts);

        if ($movement === 0.0) {
            return null;
        }

        // Kuda uses "inward transfer" for credits and "outward transfer" for debits
        $lower = strtolower($fullText);
        if (str_contains($lower, 'inward')) {
            $credit = $movement;
            $debit = 0.0;
        } elseif (str_contains($lower, 'outward')) {
            $credit = 0.0;
            $debit = $movement;
        } else {
            // Fallback keyword check
            $isCredit = str_contains($lower, 'transfer from')
                || str_contains($lower, 'received')
                || str_contains($lower, 'refund')
                || str_contains($lower, 'reversal');
            $credit = $isCredit ? $movement : 0.0;
            $debit = $isCredit ? 0.0 : $movement;
        }

        $narration = $this->buildNarration($fullText, $m['date']);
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
            'balance' => $balance,
        ];
    }

    private function buildNarration(string $text, string $date): string
    {
        // Remove the date
        $text = str_replace($date, '', $text);
        // Remove time patterns (HH:MM:SS)
        $text = preg_replace('/\b\d{2}:\d{2}:\d{2}\b/', '', $text);
        // Remove ₦-prefixed or plain numeric amounts
        $text = preg_replace('/[\x{20A6}#]?\s*[\d,]+\.\d{2}/u', '', $text);
        // Remove the direction keywords that go into credit/debit classification
        $text = preg_replace('/\b(inward|outward)\s+(transfer|withdrawal|deposit)\b/i', '', $text);
        // Remove standalone dashes (empty-column placeholders)
        $text = preg_replace('/(?<!\w)-(?!\w)/', ' ', (string) $text);

        return trim(preg_replace('/\s+/', ' ', (string) $text));
    }
}
