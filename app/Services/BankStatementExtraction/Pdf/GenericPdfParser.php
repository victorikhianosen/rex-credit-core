<?php

namespace App\Services\BankStatementExtraction\Pdf;

class GenericPdfParser extends AbstractPdfBankStatementParser
{
    public function supports(PdfDocumentContext $context): bool
    {
        return true;
    }

    public function parse(PdfDocumentContext $context): array
    {
        $headerLine = null;
        $headerRowIndex = null;
        $transactions = [];
        $skipped = [];
        $currentLine = null;

        foreach ($context->lines as $lineIndex => $line) {
            $text = $this->normalizeLine($line);
            if ($text === '') {
                continue;
            }

            if ($headerLine === null && $this->looksLikeHeaderLine($text)) {
                $headerLine = $text;
                $headerRowIndex = $lineIndex + 1;
            }

            if ($this->looksLikeHeaderLine($text) || $this->isIgnorablePdfLine($text)) {
                $skipped[] = [
                    'row' => $lineIndex + 1,
                    'reason' => 'header_or_non_transaction_line',
                    'raw_row' => [$text],
                ];
                continue;
            }

            if ($this->startsWithDate($text)) {
                if ($currentLine !== null) {
                    $parsed = $this->parseMergedTransactionLine($currentLine);
                    if ($parsed === null) {
                        $skipped[] = [
                            'row' => $lineIndex,
                            'reason' => 'unparseable_pdf_transaction_line',
                            'raw_row' => [$currentLine],
                        ];
                    } else {
                        $transactions[] = $parsed;
                    }
                }

                $currentLine = $text;
                continue;
            }

            if ($currentLine !== null) {
                $currentLine .= ' ' . $text;
                continue;
            }

            $skipped[] = [
                'row' => $lineIndex + 1,
                'reason' => 'orphan_pdf_line',
                'raw_row' => [$text],
            ];
        }

        if ($currentLine !== null) {
            $parsed = $this->parseMergedTransactionLine($currentLine);
            if ($parsed === null) {
                $skipped[] = [
                    'row' => count($context->lines),
                    'reason' => 'unparseable_pdf_transaction_line',
                    'raw_row' => [$currentLine],
                ];
            } else {
                $transactions[] = $parsed;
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

    public function parseMergedTransactionLine(string $line): ?array
    {
        $line = preg_replace('/\s+/', ' ', trim($line));
        if ($line === '') {
            return null;
        }

        if (preg_match('/^(?<date>\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}|\d{1,2}-[A-Za-z]{3}-\d{2,4}|\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2})\s+(?<rest>.+)$/', $line, $matches) !== 1) {
            return null;
        }

        $date = $this->normalizer->normalizeDateValue($matches['date']);
        if ($date === null) {
            return null;
        }

        preg_match_all('/\(?-?[\d,]+\.\d{2}\)?/', $matches['rest'], $amountMatches);
        $amountStrings = $amountMatches[0] ?? [];
        if (count($amountStrings) < 2) {
            return null;
        }

        $positions = [];
        $offset = 0;
        foreach ($amountStrings as $amountString) {
            $position = strpos($matches['rest'], $amountString, $offset);
            if ($position === false) {
                continue;
            }
            $positions[] = $position;
            $offset = $position + strlen($amountString);
        }

        if ($positions === []) {
            return null;
        }

        $narration = trim(substr($matches['rest'], 0, $positions[0]));
        if ($narration === '') {
            return null;
        }

        $amounts = $this->extractAmounts($matches['rest']);
        if (count($amounts) < 2) {
            return null;
        }

        $balance = $amounts[count($amounts) - 1];
        $debit = 0.0;
        $credit = 0.0;

        if (count($amounts) >= 3) {
            $debit = max(0.0, (float) $amounts[count($amounts) - 3]);
            $credit = max(0.0, (float) $amounts[count($amounts) - 2]);
        } else {
            $amount = (float) $amounts[0];
            if ($this->looksLikeDebitNarration($narration)) {
                $debit = max(0.0, $amount);
            } else {
                $credit = max(0.0, $amount);
            }
        }

        if ($debit === 0.0 && $credit === 0.0) {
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

    public function looksLikeHeaderLine(string $line): bool
    {
        $line = strtolower($line);

        return str_contains($line, 'date')
            && (str_contains($line, 'narration') || str_contains($line, 'description') || str_contains($line, 'details'))
            && (
                str_contains($line, 'debit')
                || preg_match('/\bdr\b/', $line) === 1
                || str_contains($line, 'credit')
                || preg_match('/\bcr\b/', $line) === 1
                || str_contains($line, 'pay in')
                || str_contains($line, 'pay out')
            );
    }

    private function looksLikeDebitNarration(string $narration): bool
    {
        $narration = strtolower($narration);
        foreach (['transfer to', 'withdrawal', 'atm', 'pos', 'charge', 'fee', 'debit', 'payment to', 'purchase'] as $marker) {
            if (str_contains($narration, $marker)) {
                return true;
            }
        }

        return false;
    }
}
